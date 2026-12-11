#!/bin/bash
# API acceptance checks against a disposable database. Prints PASS/FAIL per check.
B=http://127.0.0.1:8765/growmind; T=$(mktemp -d); fails=0
check(){ if [ "$2" == "$3" ]; then echo "PASS  $1"; else echo "FAIL  $1 (got '$2', want '$3')"; fails=$((fails+1)); fi; }
login(){ curl -s -c $T/$1 -b $T/$1 -o /dev/null -w "%{redirect_url}" --data-urlencode "name=$2" --data-urlencode "password=$3" $B/; }
token(){ curl -s -b $T/$1 $B/review.php | grep -o 'name="gm-token" content="[^"]*"' | cut -d'"' -f4; }
post(){ curl -s -b $T/$1 -o $T/out -w "%{http_code}" -H "Content-Type: application/json" -H "X-GrowMind-Token: $(token $1)" --data "$3" "$B/review_api.php?action=$2"; }
j(){ python3 -c "import json,sys;d=json.load(open('$T/out'));print(eval(sys.argv[1]))" "$1"; }

check "anonymous API refused"            "$(curl -s -o /dev/null -w '%{http_code}' $B/review_api.php?action=state)" 401
check "anonymous review page redirects"  "$(curl -s -o /dev/null -w '%{http_code}' $B/review.php)" 302
check "wrong password refused"           "$(login x 'Someone' 'wrong-password-123456')" ""
check "client login needs a name"        "$(login x '' client-pass-0123456789)" ""
case "$(login a 'منى' client-pass-0123456789)" in *review.php) r=ok;; *) r=no;; esac; check "client login lands on review page" $r ok
case "$(login b 'Karim' client-pass-0123456789)" in *review.php) r=ok;; *) r=no;; esac; check "second client login" $r ok
login s 'Studio Ashraf' studio-pass-0123456789 >/dev/null
check "client cannot use studio API"     "$(curl -s -b $T/a -o /dev/null -w '%{http_code}' $B/api.php)" 401
check "client cannot open studio PDFs"   "$(curl -s -b $T/a -o /dev/null -w '%{http_code}' "$B/file.php?id=script")" 401
check "studio still opens studio API"    "$(curl -s -b $T/s -o /dev/null -w '%{http_code}' $B/api.php)" 200
check "studio can read review API"       "$(curl -s -b $T/s -o /dev/null -w '%{http_code}' "$B/review_api.php?action=state")" 200

curl -s -b $T/a -o $T/out "$B/review_api.php?action=state"
check "state lists intro + 11 missions"  "$(j 'len(d["notes"])')" 12
check "fresh mission is revision 0"      "$(j 'd["notes"]["M02"]["revision"]')" 0
check "save without CSRF token refused"  "$(curl -s -b $T/a -o /dev/null -w '%{http_code}' -H 'Content-Type: application/json' --data '{"mission":"M02","revision":0,"notes":"x","status":"pending"}' "$B/review_api.php?action=save")" 403
check "bad status refused"               "$(post a save '{"mission":"M02","revision":0,"notes":"x","status":"hacked"}')" 422
check "unknown mission refused"          "$(post a save '{"mission":"M99","revision":0,"notes":"x","status":"pending"}')" 422

check "A saves M02 on revision 0"        "$(post a save '{"mission":"M02","revision":0,"notes":"ملاحظة منى الأولى\nسطر تاني","status":"changes"}')" 200
check "saved as revision 1 by A"         "$(j 'd["saved"]["revision"],d["saved"]["updated_by"]')" "(1, 'منى')"
check "B saving on stale revision 0 -> conflict" "$(post b save '{"mission":"M02","revision":0,"notes":"Karim overwrite","status":"approved"}')" 409
check "conflict returns A's saved copy"  "$(j 'd["current"]["notes"].splitlines()[0],d["current"]["updated_by"],d["current"]["revision"]')" "('ملاحظة منى الأولى', 'منى', 1)"
curl -s -b $T/b -o $T/out "$B/review_api.php?action=state"
check "A's note survives B's attempt"    "$(j 'd["notes"]["M02"]["notes"].splitlines()[0]')" "ملاحظة منى الأولى"
check "B saves deliberately on revision 1" "$(post b save '{"mission":"M02","revision":1,"notes":"ملاحظة منى الأولى\n— Karim: agreed","status":"approved"}')" 200
check "other missions unaffected (M05 rev 0 save ok)" "$(post a save '{"mission":"M05","revision":0,"notes":"M05 note","status":"question"}')" 200
curl -s -b $T/a -o $T/out "$B/review_api.php?action=history&mission=M02"
check "history keeps both saves"         "$(j '[(h["revision"],h["saved_by"]) for h in d["history"]]')" "[(2, 'Karim'), (1, 'منى')]"

check "B announces editing M02"          "$(post b presence '{"mission":"M02","editing":true}')" 200
curl -s -b $T/a -o $T/out "$B/review_api.php?action=state"
check "A sees B editing M02"             "$(j '[(p["name"],p["mission"],p["editing"]) for p in d["presence"] if not p["me"]]')" "[('Karim', 'M02', True)]"
post b presence '{"mission":null}' >/dev/null
curl -s -b $T/a -o $T/out "$B/review_api.php?action=state"
check "presence cleared on leave"        "$(j 'len([p for p in d["presence"] if not p["me"]])')" 0

big=$(python3 -c "print('{\"mission\":\"M03\",\"revision\":0,\"status\":\"pending\",\"notes\":\"' + 'ب'*40000 + '\"}')")
check "oversized notes refused"          "$(post a save "$big")" 422
curl -s -o /dev/null -b $T/a $B/?logout=1
check "logout ends session"              "$(curl -s -b $T/a -o /dev/null -w '%{http_code}' "$B/review_api.php?action=state")" 401
echo "---- $fails failed"; rm -rf $T; exit $fails
