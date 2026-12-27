#!/usr/bin/env bash
# Tests api/scores.php and api/beheer.php with PHP's built-in server and a temporary data folder (runs on GitHub before every upload).
set -euo pipefail
for f in api/*.php; do php -l "$f"; done
php -r 'exit(extension_loaded("pdo_sqlite") ? 0 : 1);' || { echo "::error::pdo_sqlite ontbreekt op de runner"; exit 1; }
tmp=$(mktemp -d); mkdir -p "$tmp/www/test/api" "$tmp/data"
cp api/*.php "$tmp/www/test/api/"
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
check "naam mag"            "$(curl -s "$u?check=Fiona")" '"ok":true'
check "naam mag niet"       "$(curl -s "$u?check=k4nker")" 'andere naam'
check "alleen leestekens"   "$(curl -s "$u?check=...")" 'kies een naam'

check "dagelijkse back-up"  "$(curl -s "$u?health=1")" "\"backup\":\"$(date -u +%F)\""
bk=$(ls "$tmp"/data/backup/scores-test-*.sqlite)
check "back-up is leesbaar" "$(php -r '$d = new PDO("sqlite:" . $argv[1]); echo $d->query("PRAGMA integrity_check")->fetchColumn(), " ", $d->query("SELECT name FROM scores")->fetchColumn();' "$bk")" '^ok Milou$'
rm "$bk"; for i in $(seq 100 140); do cp "$db" "$tmp/data/backup/scores-test-2020-$i.sqlite"; done; curl -s "$u" >/dev/null
check "oude back-ups weg"   "$(ls "$tmp"/data/backup | wc -l | tr -d ' ')" '^30$'
check "nieuwste blijft"     "$(ls "$tmp"/data/backup | tail -1)" "$(date -u +%F)"

# ---- admin page ----
a=http://127.0.0.1:8765/test/api/beheer.php
adm() { curl -s -b "$tmp/jar" -c "$tmp/jar" -X POST -H 'X-Milou: beheer' -H 'Content-Type: application/json' -d "$1" "$a"; }
check "geen wachtwoord ingesteld" "$(adm '{"action":"status"}')" 'nog geen beheerwachtwoord'
BEHEER='goed-wachtwoord-123' php -r 'echo password_hash(getenv("BEHEER"), PASSWORD_BCRYPT);' > "$tmp/data/beheer-wachtwoord.txt"
check "niet ingelogd"       "$(adm '{"action":"status"}')" 'log eerst in'
check "verwijderen zonder login" "$(adm '{"action":"delete","name":"Milou"}')" 'log eerst in'
check "zonder eigen header" "$(curl -s -X POST -d '{"action":"login","password":"goed-wachtwoord-123"}' "$a")" 'niet toegestaan'
check "fout wachtwoord"     "$(adm '{"action":"login","password":"fout"}')" 'niet het goede'
check "inloggen"            "$(adm '{"action":"login","password":"goed-wachtwoord-123"}')" '"ok":true.*"name":"Milou","time":245.3,"games":2'
check "back-up zonder login" "$(curl -s -X POST -H 'X-Milou: beheer' -d '{"action":"export"}' "$a")" 'log eerst in'
check "back-up downloaden"  "$(adm '{"action":"export"}')" '"scores":\[\{"name":"Milou","time":245.3,'
check "hernoemen bestaat al" "$(adm '{"action":"rename","name":"Milou","to":"ölaf 2"}')" 'staat al op'
check "hernoemen met html"  "$(adm '{"action":"rename","name":"Milou","to":"<b>"}')" 'kies een naam'
check "hernoemen"           "$(adm '{"action":"rename","name":"Milou","to":"Poes","block":true}')" '"name":"Poes","time":245.3,"games":2.*"blocked":\["Milou"\]'
check "nieuwe naam in lijst" "$(curl -s "$u")" '"name":"Poes"'
nowait
check "geblokkeerd"         "$(post '{"name":"M1-lou","time":300}')" 'andere naam'
check "deblokkeren"         "$(adm '{"action":"unblock","name":"Milou"}')" '"blocked":\[\]'
check "naam mag weer"       "$(curl -s "$u?check=Milou")" '"ok":true'
check "verwijderen"         "$(adm '{"action":"delete","name":"ÖLAF 2"}')" '"list":\[\{"name":"Poes"[^]]*\],"blocked":\[\]'
check "uit openbare lijst"  "$(curl -s "$u" | grep -c 'laf 2' || true)" '^0$'
check "uitloggen"           "$(adm '{"action":"logout"}')" '"ok":true'
check "weer niet ingelogd"  "$(adm '{"action":"status"}')" 'log eerst in'
for i in 1 2 3 4 5; do adm '{"action":"login","password":"fout"}' >/dev/null; done
check "te veel pogingen"    "$(adm '{"action":"login","password":"goed-wachtwoord-123"}')" 'te vaak'
check "geen PHP-fouten"     "$(grep -ci 'fatal\|warning' "$tmp/server.log" || true)" '^0$'
exit $fail
