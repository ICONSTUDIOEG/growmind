#!/bin/bash
# Password change and client lock, against a fresh disposable deployment. Prints PASS/FAIL per check.
D=$(cd "$(dirname "$0")" && pwd)
APP=${APP:-$D/../app/growmind} bash $D/serve.sh $D/config.test.php >/dev/null
B=http://127.0.0.1:8765/growmind; T=$(mktemp -d); fails=0
check(){ if [ "$2" == "$3" ]; then echo "PASS  $1"; else echo "FAIL  $1 (got '$2', want '$3')"; fails=$((fails+1)); fi; }
login(){ rm -f $T/$1; curl -s -c $T/$1 -b $T/$1 -o $T/login.html -w "%{redirect_url}" --data-urlencode "name=$2" --data-urlencode "password=$3" $B/; }
code(){ curl -s -b $T/$1 -o /dev/null -w "%{http_code}" "$B/$2"; }
csrf(){ curl -s -b $T/$1 $B/settings.php | grep -o 'name="csrf" value="[^"]*"' | head -1 | cut -d'"' -f4; }
act(){ local who=$1; shift; local args=(--data-urlencode "csrf=$(csrf $who)"); for kv in "$@"; do args+=(--data-urlencode "$kv"); done; curl -s -b $T/$who -o $T/out.html "${args[@]}" $B/settings.php; }
has(){ grep -q "$1" $T/out.html && echo yes || echo no; }
S0=studio-pass-0123456789; C0=client-pass-0123456789

login s Studio $S0 >/dev/null
login c Client $C0 >/dev/null
check "studio opens settings"                "$(code s settings.php)" 200
check "client cannot open settings"          "$(code c settings.php)" 302
check "client reaches review API"            "$(code c 'review_api.php?action=state')" 200
curl -s -b $T/s -o $T/out.html --data "action=lock&csrf=bad" $B/settings.php
check "action without CSRF token refused"    "$(has 'انتهت صلاحية')" yes

act s action=lock
check "lock confirmed"                       "$(has 'تم إيقاف')" yes
check "open client session cut off"          "$(code c 'review_api.php?action=state')" 401
check "client login refused while locked"    "$(login c Client $C0)" ""
check "lock message shown on login"          "$(grep -q 'موقوف' $T/login.html && echo yes || echo no)" yes
check "studio still works while locked"      "$(code s 'review_api.php?action=state')" 200
act s action=unlock
case "$(login c Client $C0)" in *review.php) r=ok;; *) r=no;; esac; check "client back in after unlock" $r ok

act s action=client_password new=short confirm=short
check "short client password refused"        "$(has '12 حرفًا')" yes
act s action=client_password new=$S0 confirm=$S0
check "client password = studio refused"     "$(has 'تختلف')" yes
C1=New-Client-Key-2026
act s action=client_password new=$C1 confirm=$C1
check "client password saved"                "$(has 'تم تغيير كلمة مرور العميل')" yes
check "old client session signed out"        "$(code c 'review_api.php?action=state')" 401
check "old client password refused"          "$(login x Client $C0)" ""
case "$(login c Client $C1)" in *review.php) r=ok;; *) r=no;; esac; check "new client password works" $r ok
act s action=client_reset
case "$(login x Client $C0)" in *review.php) r=ok;; *) r=no;; esac; check "reset returns to server password" $r ok

login s2 Other $S0 >/dev/null
act s action=studio_password current=wrong-one-123456 new=New-Studio-Key-2026 confirm=New-Studio-Key-2026
check "wrong current studio password refused" "$(has 'غير صحيحة')" yes
act s action=studio_password current=$S0 new=New-Studio-Key-2026 confirm=New-Studio-Key-2026
check "studio password saved"                "$(has 'تم تغيير كلمة مرور الاستوديو')" yes
check "changer stays signed in"              "$(code s settings.php)" 200
check "other studio session signed out"      "$(code s2 'api.php')" 401
check "old studio password refused"          "$(login x Studio $S0)" ""
case "$(login s Studio New-Studio-Key-2026)" in *growmind/) r=ok;; *) r=no;; esac; check "new studio password works" $r ok
check "no password stored in plain text"     "$(strings $(ls -d /home/claude/gmw/growmind-private-*)/missions.sqlite | grep -c -e New-Studio-Key-2026 -e $C1)" 0
echo "---- $fails failed"
