#!/bin/bash
# Fresh disposable deployment of app/growmind at http://127.0.0.1:8765/growmind/
set -e
W=${W:-/home/claude/gmw}; APP=${APP:-$W/GrowMind_Claude_Build/app/growmind}
pkill -f "php -S 127.0.0.1:8765" 2>/dev/null || true
rm -rf $W/www $W/growmind-private-*
mkdir -p $W/www && cp -r $APP $W/www/growmind && cp ${1:-$W/config.test.php} $W/www/growmind/config.php
cd $W/www && (php -S 127.0.0.1:8765 -t $W/www > $W/php.log 2>&1 &) && sleep 1 && echo serving
