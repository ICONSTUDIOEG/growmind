#!/bin/bash
# Script workspace (scenes.php), brainstorm-to-scene links and the first-visit language gate.
D=$(cd "$(dirname "$0")" && pwd)
APP=${APP:-$D/../app/growmind} bash $D/serve.sh $D/config.test.php >/dev/null
B=http://127.0.0.1:8765/growmind; T=$(mktemp -d); fails=0
check(){ if [ "$2" == "$3" ]; then echo "PASS  $1"; else echo "FAIL  $1 (got '$2', want '$3')"; fails=$((fails+1)); fi; }
login(){ rm -f $T/$1; curl -s -c $T/$1 -b $T/$1 -o /dev/null --data-urlencode "name=$2" --data-urlencode "password=$3" $B/; }
tok(){ curl -s -b $T/$1 $B/scenes.php | grep -o 'name="gm-token" content="[^"]*"' | cut -d'"' -f4; }
post(){ curl -s -b $T/$1 -o $T/out.json -w "%{http_code}" -H "Content-Type: application/json" -H "X-GrowMind-Token: $(tok $1)" -d "$3" "$B/$2"; }
js(){ EXPR="$1" python3 -c 'import json,sys,os; d=json.load(open(sys.argv[1])) if len(sys.argv)<3 else json.loads(sys.argv[2]); print(eval(os.environ["EXPR"]))' "$T/out.json" "${@:2}"; }
S=studio-pass-0123456789; C=client-pass-0123456789

# language gate
check "first visit shows only the language choice" "$(curl -s $B/ | grep -c 'class="gate"')" 1
check "gate hides the sign-in form"        "$(curl -s $B/ | grep -c 'name="password"')" 0
check "after choosing, the form shows"     "$(curl -s -b 'gm_lang=en' $B/ | grep -c 'name="password"')" 1
check "choosing sets the cookie"           "$(curl -s -o /dev/null -D - "$B/?lang=en" | grep -ci 'set-cookie: gm_lang=en')" 1
check "sign-in still works without a choice" "$(curl -s -o /dev/null -w '%{redirect_url}' --data-urlencode name=X --data-urlencode password=$C $B/ | grep -c review.php)" 1

login c Client $C; login c2 Client2 $C; login s Studio $S
check "anonymous scenes API refused"       "$(curl -s -o /dev/null -w '%{http_code}' "$B/scenes_api.php?action=state")" 401
check "client opens the script page"       "$(curl -s -b $T/c -o /dev/null -w '%{http_code}' $B/scenes.php)" 200
check "PDF endpoint unchanged (studio only)" "$(curl -s -b $T/c -o /dev/null -w '%{http_code}' $B/script.php)" 401
R=$(curl -s -b $T/c "$B/scenes_api.php?action=state")
check "eight scenes from scenes.json"      "$(js "len(d['scenes'])" "$R")" 8
check "untouched scene shows the original" "$(js "d['scenes'][4]['text']==d['scenes'][4]['original'] and d['scenes'][4]['status']" "$R")" original
ORIG=$(js "d['scenes'][4]['original']" "$R")
NEW="$ORIG
The children point: the camera goes on the left shelf."
BODY=$(python3 -c 'import json,sys;print(json.dumps({"id":"S05","text":sys.argv[1],"base":0,"note":"from brainstorm"}))' "$NEW")
check "client saves version 1"             "$(post c scenes_api.php?action=save "$BODY")" 200
check "saved as edited, revision 1"        "$(js "(d['saved']['revision'], d['saved']['status'])")" "(1, 'edited')"
check "stale base is a conflict"           "$(post c2 scenes_api.php?action=save "$BODY")" 409
check "conflict returns the newer version" "$(js "d['conflict']['updated_by']")" Client
check "client cannot approve"              "$(post c scenes_api.php?action=approve '{"id":"S05","revision":1}')" 403
check "studio cannot approve a stale revision" "$(post s scenes_api.php?action=approve '{"id":"S05","revision":0}')" 409
check "studio approves version 1"          "$(post s scenes_api.php?action=approve '{"id":"S05","revision":1}')" 200
check "status approved"                    "$(js "(d['saved']['status'], d['saved']['approved_by'])")" "('approved', 'Studio')"
BODY2=$(python3 -c 'import json,sys;print(json.dumps({"id":"S05","text":sys.argv[1]+" Again.","base":1}))' "$NEW")
check "edit after approval saves"          "$(post c scenes_api.php?action=save "$BODY2")" 200
check "edit after approval resets status"  "$(js "d['saved']['status']")" edited
check "history keeps both versions"        "$(js "[h['revision'] for h in d['history']]" "$(curl -s -b $T/c "$B/scenes_api.php?action=history&id=S05")")" "[2, 1]"
check "original text never changes"        "$(js "d['scenes'][4]['original']==sys.argv[3]" "$(curl -s -b $T/c "$B/scenes_api.php?action=state")" "$ORIG")" True
check "empty text refused"                 "$(post c scenes_api.php?action=save '{"id":"S05","text":"   ","base":2}')" 400
check "unknown scene refused"              "$(post c scenes_api.php?action=save '{"id":"S99","text":"x","base":0}')" 404

# brainstorm card pinned to a scene
post c brainstorm_api.php?action=create '{"title":"Museum ideas"}' >/dev/null; SID=$(js "d['id']")
post c brainstorm_api.php?action=add "{\"session\":$SID,\"kind\":\"idea\",\"body\":\"الحارس يكون مضحك\"}" >/dev/null; CID=$(js "d['id']")
check "other client cannot pin my card"    "$(post c2 brainstorm_api.php?action=link "{\"id\":$CID,\"scene\":\"S05\"}")" 403
check "unknown scene refused for pin"      "$(post c brainstorm_api.php?action=link "{\"id\":$CID,\"scene\":\"S99\"}")" 400
check "author pins card to S05"            "$(post c brainstorm_api.php?action=link "{\"id\":$CID,\"scene\":\"S05\"}")" 200
R=$(curl -s -b $T/c "$B/scenes_api.php?action=state")
check "idea appears beside scene S05"      "$(js "[i['body'] for i in d['scenes'][4]['ideas']]" "$R")" "['الحارس يكون مضحك']"
check "card reports its scene"             "$(js "d['cards'][0]['scene']" "$(curl -s -b $T/c "$B/brainstorm_api.php?action=session&id=$SID")")" S05
check "studio can unpin"                   "$(post s brainstorm_api.php?action=link "{\"id\":$CID,\"scene\":null}")" 200
check "unpinned idea leaves the scene"     "$(js "len(d['scenes'][4]['ideas'])" "$(curl -s -b $T/c "$B/scenes_api.php?action=state")")" 0
check "no API key or AI call on the server" "$(grep -lE 'api\.anthropic|openai|x-api-key' $D/../app/growmind/*_api.php | wc -l)" 0
echo "---- $fails failed"
