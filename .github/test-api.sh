#!/usr/bin/env bash
# Tests api/scores.php with PHP's built-in server and a temporary data folder (runs on GitHub before every upload).
set -euo pipefail
php -l api/scores.php
php -r 'exit(extension_loaded("pdo_sqlite") ? 0 : 1);' || { echo "::error::pdo_sqlite ontbreekt op de runner"; exit 1; }
tmp=$(mktemp -d); mkdir -p "$tmp/www/test/api" "$tmp/data"
cp api/scores.php "$tmp/www/test/api/"
MILOU_SCORES_DIR="$tmp/data" php -S 127.0.0.1:8765 -t "$tmp/www" >"$tmp/server.log" 2>&1 &
pid=$!; trap 'kill $pid' EXIT; sleep 1
u=http://127.0.0.1:8765/test/api/scores.php
db="$tmp/data/scores-test.sqlite"
fail=0
check() { if printf '%s' "$2" | grep -qE "$3"; then echo "ok   $1"; else echo "FOUT $1: $2"; fail=1; fi; }
post() { curl -s -X POST -H 'Content-Type: application/json' -d "$1" "$u"; }
nowait() { php -r '$d = new PDO("sqlite:" . $argv[1]); $d->exec("DELETE FROM submits");' "$db"; }

check "health"              "$(curl -s "$u?health=1")" '"ok":true'
check "lege lijst"          "$(curl -s "$u")" '"top":\[\]'
check "score opslaan"       "$(post '{"name":"Milou","time":245.31,"version":"3.7.0"}')" '"rank":1'
check "te snel na elkaar"   "$(post '{"name":"Ander","time":250}')" 'even wachten'
[ -f "$db" ] && echo "ok   databasebestand" || { echo "FOUT geen databasebestand"; fail=1; }
nowait
check "te snelle tijd"      "$(post '{"name":"Snelle","time":60}')" 'telt niet mee'
check "lelijke naam"        "$(post '{"name":"k4nker","time":300}')" 'andere naam'
check "te lange naam"       "$(post '{"name":"abcdefghijklmnopq","time":300}')" 'kies een naam'
check "html in naam"        "$(post '{"name":"<b>x</b>","time":300}')" 'kies een naam'
check "geen json"           "$(curl -s -X POST -d 'x' "$u")" 'ongeldige aanvraag'
nowait
check "tweede speler"       "$(post '{"name":"Ölaf 2","time":230}')" '"rank":1'
nowait
check "slechtere tijd"      "$(post '{"name":"milou","time":400}')" '"improved":false'
check "beste per naam"      "$(curl -s "$u")" '"top":\[\{"name":"Ölaf 2","time":230,[^}]*\},\{"name":"Milou","time":245.3,'
check "geen dubbele milou"  "$(curl -s "$u" | grep -oi '"name":"milou"' | wc -l | tr -d ' ')" '^1$'
check "geen PHP-fouten"     "$(grep -ci 'fatal\|warning' "$tmp/server.log" || true)" '^0$'
exit $fail
