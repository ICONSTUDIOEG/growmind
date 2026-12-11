#!/bin/bash
# 1) 10 simultaneous saves on the same revision: exactly one wins.  2) Legacy one-string config keeps working.
B=http://127.0.0.1:8765/growmind; T=$(mktemp -d); fails=0
check(){ if [ "$2" == "$3" ]; then echo "PASS  $1"; else echo "FAIL  $1 (got '$2', want '$3')"; fails=$((fails+1)); fi; }
/home/claude/gmw/tests/serve.sh >/dev/null
for i in $(seq 1 10); do curl -s -c $T/c$i -b $T/c$i -o /dev/null --data-urlencode "name=User$i" --data-urlencode "password=client-pass-0123456789" $B/; done
for i in $(seq 1 10); do tok=$(curl -s -b $T/c$i $B/review.php | grep -o 'name="gm-token" content="[^"]*"' | cut -d'"' -f4); echo "$tok" > $T/t$i; done
for i in $(seq 1 10); do (curl -s -b $T/c$i -o /dev/null -w "%{http_code}\n" -H "Content-Type: application/json" -H "X-GrowMind-Token: $(cat $T/t$i)" --data "{\"mission\":\"M07\",\"revision\":0,\"notes\":\"from $i\",\"status\":\"pending\"}" "$B/review_api.php?action=save" >> $T/codes) & done; wait
check "10 parallel saves: one 200"  "$(grep -c 200 $T/codes)" 1
check "10 parallel saves: nine 409" "$(grep -c 409 $T/codes)" 9
printf "<?php\nreturn 'legacy-shared-pass-0123456789';\n" > $T/legacy.php
/home/claude/gmw/tests/serve.sh $T/legacy.php >/dev/null
r=$(curl -s -c $T/l -b $T/l -o /dev/null -w "%{redirect_url}" --data-urlencode "name=Old" --data-urlencode "password=legacy-shared-pass-0123456789" $B/)
case "$r" in */growmind/) r=studio;; esac; check "legacy password still opens studio" "$r" studio
check "legacy studio session reaches review API" "$(curl -s -b $T/l -o /dev/null -w '%{http_code}' "$B/review_api.php?action=state")" 200
printf "<?php\n// Set a long, unique passphrase inside the single quotes before first use.\nreturn '';\n" > $T/empty.php
/home/claude/gmw/tests/serve.sh $T/empty.php >/dev/null
check "unset config refuses empty password" "$(curl -s -o /dev/null -w '%{redirect_url}' --data-urlencode 'name=X' --data-urlencode 'password=' $B/)" ""
echo "---- $fails failed"; rm -rf $T; exit $fails
