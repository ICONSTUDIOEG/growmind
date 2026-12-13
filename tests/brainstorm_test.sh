#!/bin/bash
# Brainstorming sessions and the Arabic/English switch, against a fresh disposable deployment.
D=$(cd "$(dirname "$0")" && pwd)
APP=${APP:-$D/../app/growmind} bash $D/serve.sh $D/config.test.php >/dev/null
B=http://127.0.0.1:8765/growmind; T=$(mktemp -d); fails=0
check(){ if [ "$2" == "$3" ]; then echo "PASS  $1"; else echo "FAIL  $1 (got '$2', want '$3')"; fails=$((fails+1)); fi; }
login(){ rm -f $T/$1; curl -s -c $T/$1 -b $T/$1 -o /dev/null --data-urlencode "name=$2" --data-urlencode "password=$3" $B/; }
tok(){ curl -s -b $T/$1 $B/brainstorm.php | grep -o 'name="gm-token" content="[^"]*"' | cut -d'"' -f4; }
post(){ curl -s -b $T/$1 -o $T/out.json -w "%{http_code}" -H "Content-Type: application/json" -H "X-GrowMind-Token: $(tok $1)" -d "$3" "$B/brainstorm_api.php?action=$2"; }
get(){ curl -s -b $T/$1 "$B/brainstorm_api.php?action=$2"; }
js(){ EXPR="$1" python3 -c 'import json,sys,os; d=json.load(open(sys.argv[1])) if len(sys.argv)<3 else json.loads(sys.argv[2]); print(eval(os.environ["EXPR"]))' "$T/out.json" "${@:2}"; }
S=studio-pass-0123456789; C=client-pass-0123456789

login c Client $C; login c2 Client2 $C; login s Studio $S
check "anonymous API refused"            "$(curl -s -o /dev/null -w '%{http_code}' "$B/brainstorm_api.php?action=list")" 401
check "client opens brainstorm page"     "$(curl -s -b $T/c -o /dev/null -w '%{http_code}' $B/brainstorm.php)" 200
check "POST without token refused"       "$(curl -s -b $T/c -o /dev/null -w '%{http_code}' -H 'Content-Type: application/json' -d '{"title":"x"}' "$B/brainstorm_api.php?action=create")" 403
check "empty title refused"              "$(post c create '{"title":"  ","question":""}')" 400
check "unknown mission refused"          "$(post c create '{"title":"t","mission":"M99"}')" 400
check "client starts a session"          "$(post c create '{"title":"دور الطلاب","question":"What must the kids decide?","mission":"M02"}')" 200
SID=$(js "d['id']")
check "client adds an idea (Arabic)"     "$(post c add "{\"session\":$SID,\"kind\":\"idea\",\"body\":\"الأطفال يختاروا نقطة الرؤية\"}")" 200
I1=$(js "d['id']")
check "second client adds a question"    "$(post c2 add "{\"session\":$SID,\"kind\":\"question\",\"body\":\"Can AELOS point?\"}")" 200
I2=$(js "d['id']")
check "bad kind refused"                 "$(post c add "{\"session\":$SID,\"kind\":\"rant\",\"body\":\"x\"}")" 400
check "over-long card refused"           "$(post c add "{\"session\":$SID,\"kind\":\"idea\",\"body\":\"$(head -c 2100 /dev/zero | tr '\0' a)\"}")" 400
check "client cannot edit others' card"  "$(post c edit "{\"id\":$I2,\"body\":\"hijack\"}")" 403
check "client edits own card"            "$(post c edit "{\"id\":$I1,\"body\":\"الأطفال يختاروا نقطة الرؤية وترتيب الأدلة\"}")" 200
post c vote "{\"id\":$I2,\"on\":true}" >/dev/null; post c vote "{\"id\":$I2,\"on\":true}" >/dev/null; post s vote "{\"id\":$I2,\"on\":true}" >/dev/null
R=$(get c "session&id=$SID")
check "votes counted once per person"    "$(js "[c['votes'] for c in d['cards'] if c['id']==$I2][0]" "$R")" 2
check "my vote flagged"                  "$(js "[c['voted'] for c in d['cards'] if c['id']==$I2][0]" "$R")" True
check "ownership flagged"                "$(js "[c['mine'] for c in d['cards'] if c['id']==$I1][0]" "$R")" True
check "client cannot triage"             "$(post c triage "{\"id\":$I1,\"status\":\"adopted\",\"reply\":\"x\"}")" 403
check "studio triages with a reply"      "$(post s triage "{\"id\":$I1,\"status\":\"adopted\",\"reply\":\"هنضيفها في M02\"}")" 200
R=$(get c "session&id=$SID")
check "client sees status and reply"     "$(js "[(c['status'],c['reply_by']) for c in d['cards'] if c['id']==$I1][0]" "$R")" "('adopted', 'Studio')"
check "other client cannot close"        "$(post c2 close "{\"id\":$SID}")" 403
check "creator closes the session"       "$(post c close "{\"id\":$SID}")" 200
check "no new cards once closed"         "$(post c2 add "{\"session\":$SID,\"kind\":\"idea\",\"body\":\"late\"}")" 409
check "no votes once closed"             "$(post c2 vote "{\"id\":$I1,\"on\":true}")" 409
check "client cannot reopen"             "$(post c reopen "{\"id\":$SID}")" 403
check "studio reopens"                   "$(post s reopen "{\"id\":$SID}")" 200
check "client cannot remove others' card" "$(post c remove "{\"id\":$I2}")" 403
check "studio removes a card"            "$(post s remove "{\"id\":$I2}")" 200
check "removed card gone"                "$(js "len(d['cards'])" "$(get c "session&id=$SID")")" 1
curl -s -b $T/c -D $T/h -o $T/export.md "$B/brainstorm_api.php?action=export&id=$SID"
check "export is Markdown"               "$(grep -ci 'content-type: text/markdown' $T/h)" 1
check "export filename follows pattern"  "$(grep -o '_GMC_BRAINSTORM_S[0-9]*_v001_DRAFT.md' $T/h | head -1)" "_GMC_BRAINSTORM_S$(printf %03d $SID)_v001_DRAFT.md"
check "export holds card and reply"      "$(grep -c -e 'وترتيب الأدلة' -e 'هنضيفها' $T/export.md)" 2
check "list shows the session"           "$(js "[s['cards'] for s in d['sessions'] if s['id']==$SID][0]" "$(get c list)")" 1

# language switch
check "default interface is Arabic"      "$(curl -s -b $T/c $B/review.php | grep -c 'lang="ar" dir="rtl"')" 1
curl -s -b $T/c -c $T/c -o /dev/null "$B/review.php?lang=en"
check "switch sets English + LTR"        "$(curl -s -b $T/c $B/review.php | grep -c 'lang="en" dir="ltr"')" 1
check "English mission text served"      "$(curl -s -b $T/c $B/review.php | grep -c 'draft_unreviewed')" 1
check "brainstorm page in English"       "$(curl -s -b $T/c $B/brainstorm.php | grep -c 'Brainstorming sessions')" 1
check "login page follows the cookie"    "$(curl -s -b "gm_lang=en" $B/ | grep -c 'Project review space')" 1
check "bad lang value ignored"           "$(curl -s -o /dev/null -w '%{http_code}' "$B/?lang=fr")" 200
echo "---- $fails failed"
