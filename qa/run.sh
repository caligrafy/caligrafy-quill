#!/bin/sh
# Caligrafy Quill QA suite.
#
#   qa/run.sh          build the isolated stack, run all tests, tear everything down
#   qa/run.sh --keep   leave the stack and the generated files in place (debugging)
#
# Phases: database scripts, framework (CLI), unit tests (PHPUnit), HTTP, doctor, FileInfo hosts, tooling.
# Requires Docker, PHP >= 8.1 with curl on the host, Composer dependencies installed (vendor/) and Node.js.
# The stack uses its own compose project (quillqa) and ports: QA_WEB_PORT and QA_DB_PORT, else the first free ones
# from 8090 and 3316.
# QA_NO_BUILD=1 skips the image build and reuses the existing quillqa-web image.
# It refuses to run if application/ or .env exist and were not created by a previous QA run.

set -u
cd "$(dirname "$0")/.."
ROOT=$(pwd)
COMPOSE="docker compose -f qa/docker-compose.yml"
KEEP=0
[ "${1:-}" = "--keep" ] && KEEP=1
# the first free port from the default up (other projects' servers often hold 8090 or 3316): a port is taken when
# something answers on it
port_taken() {
    if command -v nc >/dev/null 2>&1; then nc -z 127.0.0.1 "$1" >/dev/null 2>&1
    elif command -v lsof >/dev/null 2>&1; then lsof -nP -iTCP:"$1" -sTCP:LISTEN >/dev/null 2>&1
    else return 1; fi
}
free_port() {
    p=$1
    while port_taken "$p"; do p=$((p + 1)); done
    echo "$p"
}
export QA_WEB_PORT=${QA_WEB_PORT:-$(free_port 8090)}
export QA_DB_PORT=${QA_DB_PORT:-$(free_port 3316)}
export QA_BASE="http://localhost:$QA_WEB_PORT"

fail() { echo "qa: $*" >&2; exit 2; }

# --- guard the developer's own files ------------------------------------------------
[ -d vendor ] || fail "run 'composer install' first"
if [ -d application ] && [ ! -f application/.qa-generated ]; then fail "application/ exists and is not QA-generated; run the suite on a clean checkout"; fi
if [ -f .env ] && ! grep -q '^# QA-GENERATED' .env; then fail ".env exists and is not QA-generated; move it aside first"; fi
# the suite runs in the framework's own repository: mark it (git-ignored), so that its plugin source stays "caligrafy"
# while a plain clone gets its own name (PluginSource::isFramework); a source renamed before the mark is named back
grep -q '"name": *"caligrafy"' .claude-plugin/marketplace.json || fail ".claude-plugin/marketplace.json is not named caligrafy (renamed in a clone?): run php caligrafer.php plugin --framework"
mkdir -p .caligrafy && [ -f .caligrafy/framework-repository ] || echo "The framework's own repository: its Claude Code plugin source stays \"caligrafy\" (php caligrafer.php plugin --framework)" > .caligrafy/framework-repository

cleanup() {
    if [ "$KEEP" = 1 ]; then echo "qa: --keep: stack and generated files left in place"; return; fi
    $COMPOSE down -v >/dev/null 2>&1
    restore_composer
    rm -rf application public/qaapp public/qabot public/qaspa public/qafacelogin public/qafacedetect .env qa/tmp public/uploads/qa-zip
    for f in public/uploads/*; do
        [ -e "$f" ] || continue
        echo "$UPLOADS_BEFORE" | grep -qxF "$f" || rm -f "$f"
    done
}
UPLOADS_BEFORE=$(ls -d public/uploads/* 2>/dev/null)
# the optional SDKs (2.26.0: not in composer.json, php caligrafer.php add <feature>): the suite covers every feature, so
# they are added for the run; composer.json, composer.lock and vendor/ come back as they were at the end
restore_composer() {
    [ -f qa/composer.json.qa-backup ] || return 0
    mv qa/composer.json.qa-backup composer.json
    mv qa/composer.lock.qa-backup composer.lock
    composer install --no-interaction --quiet >/dev/null 2>&1 || echo "qa: composer install did not restore vendor/: run it"
}
restore_composer   # a run that was stopped before its cleanup
trap cleanup EXIT
cp composer.json qa/composer.json.qa-backup && cp composer.lock qa/composer.lock.qa-backup || fail "could not save composer.json"
SDKS=$(php -r 'require "framework/core/Features.php"; echo Caligrafy\Features::requireCommand(array_keys(Caligrafy\Features::FEATURES));')
echo "== Optional SDKs for the suite: $SDKS"
eval "$SDKS --quiet" || fail "could not install the optional SDKs"

# --- .env -----------------------------------------------------------------------------
KEYS=$(php caligrafer.php generatekeys 2>/dev/null)
APP_KEY=$(echo "$KEYS" | sed -n 's/^ *APP_KEY=//p')
API_KEY=$(echo "$KEYS" | sed -n 's/^ *API_KEY=//p')
[ -n "$APP_KEY" ] || fail "could not generate keys"
# the phone push of the HTTP tests (2.27.0): an Apple key (P-256) and a Firebase service account (RSA) made for the run,
# both sent to the push mock (qa/fixtures/push_mock.php) instead of Apple and Google
APNS_TEST_KEY=$(openssl genpkey -algorithm EC -pkeyopt ec_paramgen_curve:P-256 2>/dev/null | base64 | tr -d '\n')
FCM_TEST_KEY=$(openssl genpkey -algorithm RSA -pkeyopt rsa_keygen_bits:2048 2>/dev/null)
FCM_TEST_ACCOUNT=$(FCM_TEST_KEY="$FCM_TEST_KEY" php -r 'echo base64_encode(json_encode(array("type" => "service_account", "project_id" => "quillqa", "client_email" => "push@quillqa.iam.gserviceaccount.com", "private_key" => getenv("FCM_TEST_KEY"), "token_uri" => "http://127.0.0.1:8770/token")));')
[ -n "$APNS_TEST_KEY" ] && [ -n "$FCM_TEST_ACCOUNT" ] || fail "could not make the push test keys (openssl)"
{
    echo "# QA-GENERATED by qa/run.sh - safe to delete"
    echo "APP_KEY=$APP_KEY"
    echo "API_KEY=$API_KEY"
    echo "APP_ROOT="
    echo "WATSON_URL=http://127.0.0.1:8769/instances/qa-instance"
    echo "QA_STRIPE_WEBHOOK_SECRET=whsec_qa_http_secret"
    echo "APNS_KEY=$APNS_TEST_KEY"
    echo "APNS_KEY_ID=QAKEY12345"
    echo "APNS_TEAM_ID=QATEAM1234"
    echo "APNS_TOPIC=com.caligrafy.qa"
    echo "APNS_URL=http://127.0.0.1:8770"
    echo "FCM_SERVICE_ACCOUNT=$FCM_TEST_ACCOUNT"
    echo "FCM_URL=http://127.0.0.1:8770"
    sed -e 's/^DB_ACTIVATE=.*/DB_ACTIVATE=true/' -e 's/^DB_HOST=.*/DB_HOST=mysql/' \
        -e 's/^DB_DATABASE=.*/DB_DATABASE=quillqa/' -e '/^WATSON_URL=/d' framework/settings/.env.example
} > .env

# --- application/ and client apps -------------------------------------------------------
rm -rf application public/qaapp public/qabot public/qafacelogin public/qafacedetect public/uploads/qa-zip
cp -r framework/settings/application ./application
touch application/.qa-generated
cp -r qa/fixtures/application/. application/
# face login app of the recipe (recipes-face-login.md): controllers, tables, client app; and the facedetect scaffold
cp -r qa/fixtures/facelogin/controllers/. application/controllers/
cp -r qa/fixtures/facelogin/app public/qafacelogin
cp -r framework/plugins/facedetect public/qafacedetect
php -r '
$f = "application/config/routing/web.php";
$s = file_get_contents($f);
$s = preg_replace("#^(\s*)// (Auth::authentication|Route::)#m", "$1$2", $s);
$qa = "    Route::get(\"/qa/books/{id}\", \"QaController@books\");\n    Route::get(\"/qa/bare\", \"QaController@bare\");\n"
    . "    Route::get(\"/qa/missing\", \"QaController@nope\");\n    Route::get(\"/qa/fatal\", \"QaController@fatal\");\n    Route::get(\"/qa/boom\", \"QaController@boom\");\n"
    . "    Route::post(\"/qa/upload\", \"QaController@upload\");\n"
    . "    Route::get(\"/qa/install\", \"QaController@install\");\n"
    . "    Route::get(\"/qa/own-ai\", \"AIController@mine\");\n    Route::get(\"/qa/old-apps/{appName}\", \"ClientController\");\n"
    . "    Route::get(\"/qa/shop/{id}\", \"Shop\\\\OrderController@show\");\n    Route::get(\"/qa/shop-root/{id}\", \"\\\\Shop\\\\OrderController@show\");\n"
    . "    Route::get(\"/qa/shop-missing\", \"Shop\\\\MissingController@show\");\n"
    . "    Route::get(\"/books\", \"BookController@readAll\");\n    Route::post(\"/books\", \"BookController@create\");\n"
    . "    Route::put(\"/books/{id}\", \"BookController@update\");\n    Route::delete(\"/books/{id}\", \"BookController@remove\");\n"
    . "    Route::get(\"/books/{id}/publisher\", \"BookController@publisher\");\n"
    . "    Route::post(\"/facelogin/password\", \"FaceLoginController@password\");\n    Route::post(\"/facelogin/register\", \"FaceLoginController@register\");\n"
    . "    Route::post(\"/facelogin/start\", \"FaceLoginController@start\");\n    Route::post(\"/facelogin/enroll\", \"FaceLoginController@enroll\");\n"
    . "    Route::post(\"/facelogin/login\", \"FaceLoginController@login\");\n    Route::get(\"/facelogin/me\", \"FaceLoginController@me\");\n"
    . "    Route::post(\"/facelogin/logout\", \"FaceLoginController@signout\");\n"
    . "    Route::post(\"/passkey/register/options\", \"PasskeyController@registerOptions\");\n    Route::post(\"/passkey/register\", \"PasskeyController@register\");\n"
    . "    Route::post(\"/passkey/login/options\", \"PasskeyController@loginOptions\");\n    Route::post(\"/passkey/login\", \"PasskeyController@login\");\n"
    . "    Route::page(\"/qa/page/{id}\", \"Qa/page\", [\"data\" => [\"book\" => \"get_book\"]]);\n"
    . "    Route::page(\"/qa/friendly/{id}\", \"Qa/page\", [\"data\" => [\"book\" => \"get_book\"], \"notFound\" => \"Qa/missing\"]);\n"
    . "    Route::page(\"/qa/members\", \"Qa/page\", [\"signedIn\" => true]);\n    Route::page(\"/qa/admins\", \"Qa/page\", [\"level\" => 1]);\n"
    . "    Route::page(\"/qa/visitors\", \"Qa/page\", [\"visitorsOnly\" => \"/qa/members\", \"query\" => [\"show\"]]);\n    Route::page(\"/qa/back\", \"Qa/page\", [\"signedIn\" => true, \"comeBack\" => true]);\n    Route::redirect(\"/qa/old\", \"/qa/visitors\", 302, [\"keepQuery\" => true]);\n"
    . "    Route::action(\"/qa/action\", \"qa_action\");\n    Route::action(\"/qa/action/members\", \"qa_action\", [\"signedIn\" => true, \"comeBack\" => true]);\n    Route::page(\"/qa/client/{appName}\", \"Qa/page\", [\"query\" => [\"show\" => \"fallback\"]]);\n"
    . "    Route::capabilities(\"/capabilities\");\n    Route::mcp(\"/mcp\");\n    Route::notifications();\n"
    . "    Route::mobile([\"scheme\" => \"com.caligrafy.qa\", \"days\" => 30, \"origins\" => [\"https://app.quillqa.example\"]]);\n"
    . "    Route::capability(\"GET\", \"/v2/books\", \"list_books\");\n    Route::capability(\"GET\", \"/v2/books/{id}\", \"get_book\");\n"
    . "    Route::capability(\"POST\", \"/v2/books\", \"create_book\");\n    Route::capability(\"PUT\", \"/v2/books/{id}\", \"update_book\");\n"
    . "    Route::capability(\"DELETE\", \"/v2/books/{id}\", \"delete_book\");\n    Route::post(\"/bookshelf/books\", \"BookPageController@store\");\n"
    . "    Route::page(\"/qa/forms/new\", \"Qa/form\");\n"
    . "    Route::form(\"/qa/forms/books\", \"create_book\", [\"success\" => \"/v2/books/{id}\", \"flash\" => \"Added {title}\", \"back\" => \"/qa/forms/new\"]);\n"
    . "    Route::form(\"/qa/forms/books/{id}\", \"update_book\", [\"method\" => \"PUT\", \"success\" => \"/v2/books/{id}\"]);\n"
    . "    Route::form(\"/qa/forms/cover\", \"qa_set_cover\", [\"success\" => \"/qa/forms/new\", \"flash\" => \"Cover {cover}\", \"back\" => \"/qa/forms/new\"]);\n"
    . "    Route::capability(\"POST\", \"/v2/covers\", \"qa_set_cover\");\n"
    . "    Route::auth([\"prefix\" => \"/qa/auth\", \"home\" => \"/qa/bare\", \"logout\" => \"/qa/bare\", \"attempts\" => 3, \"lock\" => 60, \"passkeys\" => true]);\n"
    . "    Route::auth([\"prefix\" => \"/qa/closed\", \"home\" => \"/qa/bare\", \"register\" => false]);\n"
    . "    Route::webhook(\"/qa/hooks/stripe\", \"qa_record_stripe\", [\"verify\" => \"stripe\", \"secret_env\" => \"QA_STRIPE_WEBHOOK_SECRET\"]);\n"
    . "    Route::download(\"/qa/books.csv\", \"list_books\", [\"filename\" => \"books.csv\", \"bom\" => true]);\n"
    . "    Route::download(\"/qa/books.json\", \"list_books\", [\"as\" => \"json\", \"filename\" => \"books.json\"]);\n"
    . "    Route::download(\"/qa/book.csv\", \"get_book\", [\"columns\" => [\"title\", \"id\"]]);\n"
    . "    Route::download(\"/qa/files.zip\", \"qa_zip_files\", [\"as\" => \"zip\", \"root\" => \"public/uploads/qa-zip\", \"filename\" => \"files.zip\"]);\n"
    . "    require __DIR__ . \"/../../../qa/fixtures/kept/routes.php\";\n";
$s = str_replace("    Route::run();", $qa . "    Route::run();", $s);
file_put_contents($f, $s);
'
cp -r framework/plugins/app public/qaapp
mkdir -p public/uploads/qa-zip && printf 'QA-ZIP-ONE' > public/uploads/qa-zip/one.txt && printf 'QA-ZIP-TWO' > public/uploads/qa-zip/two.jpg
printf '<?php echo "QA-SECOND-PAGE";\n' > public/qaapp/second.php
cp qa/fixtures/docs/components.php public/qaapp/components.php
cp qa/fixtures/docs/components.js public/qaapp/scripts/components.js
cp -r framework/plugins/bot public/qabot

# --- stack --------------------------------------------------------------------------------
echo "qa: starting the stack (web :$QA_WEB_PORT, mysql :$QA_DB_PORT)"
# QA_NO_BUILD=1 reuses an existing quillqa-web image instead of rebuilding it (for networks where the image build fails)
BUILD="--build"; [ "${QA_NO_BUILD:-0}" = "1" ] && BUILD="--no-build"
$COMPOSE up -d $BUILD --wait >/dev/null 2>&1 || { $COMPOSE up -d $BUILD; fail "docker compose up failed"; }
i=0
until [ "$(curl -s -o /dev/null -w '%{http_code}' "$QA_BASE/helloworld")" = "200" ]; do
    i=$((i + 1)); [ $i -gt 60 ] && fail "web container did not answer on $QA_BASE"; sleep 1
done
$COMPOSE exec -T mysql mysql -uroot -proot quillqa < framework/settings/application/models/Auth/create_db.sql 2>/dev/null \
    || fail "could not create the users table"
$COMPOSE exec -T mysql mysql -uroot -proot quillqa < qa/fixtures/books.sql 2>/dev/null || fail "could not create the books tables"
$COMPOSE exec -T mysql mysql -uroot -proot quillqa < qa/fixtures/facelogin/create_db.sql 2>/dev/null || fail "could not create the face login tables"
$COMPOSE exec -T web php caligrafer.php platform install >/dev/null 2>&1 || fail "php caligrafer.php platform install failed"
# Watson mock inside the web container, used by WatsonController in the HTTP tests
$COMPOSE exec -d web php -S 127.0.0.1:8769 qa/fixtures/watson_mock.php
# push service mock inside the web container, used by the notifications tests
$COMPOSE exec -d web php -S 127.0.0.1:8770 qa/fixtures/push_mock.php

STATUS=0

echo
echo "== Database scripts"
$COMPOSE exec -T mysql mysql -uroot -proot quillqa -e "INSERT INTO users (username, passcode) VALUES ('keepme', 'x')" 2>/dev/null
$COMPOSE exec -T mysql mysql -uroot -proot quillqa < framework/settings/application/models/Auth/create_db.sql 2>/dev/null
KEPT=$($COMPOSE exec -T mysql mysql -uroot -proot quillqa -N -e "SELECT COUNT(*) FROM users WHERE username = 'keepme'" 2>/dev/null)
if [ "$KEPT" = "1" ]; then echo "  PASS Auth create_db.sql can be re-run without deleting users"; else echo "  FAIL Auth create_db.sql deleted the users table"; STATUS=1; fi
$COMPOSE exec -T mysql mysql -uroot -proot quillqa -e "DELETE FROM users" 2>/dev/null
if $COMPOSE exec -T web php caligrafer.php platform install >/dev/null 2>&1; then echo "  PASS platform install can be re-run (framework tables)"; else echo "  FAIL platform install cannot be re-run"; STATUS=1; fi

echo
echo "== Framework tests (inside the web container)"
$COMPOSE exec -T web php qa/tests/cli_tests.php || STATUS=1

echo
echo "== Unit tests (PHPUnit inside the web container)"
[ -x vendor/bin/phpunit ] || $COMPOSE exec -T web composer install --no-interaction --quiet || STATUS=1
$COMPOSE exec -T web vendor/bin/phpunit --colors=never --do-not-cache-result || STATUS=1

echo
echo "== HTTP tests"
php qa/tests/http_tests.php || STATUS=1

echo
echo "== Async server: no visitor may see another's values"
$COMPOSE exec -T web php qa/tests/leak_tests.php || STATUS=1

echo
echo "== Doctor tests (caligrafer doctor inside the web container, against the mocks)"
sh qa/tests/doctor_tests.sh || STATUS=1

echo
echo "== Hosts that only allow 'AllowOverride FileInfo' (mod_rewrite, no AuthConfig/Options)"
$COMPOSE exec -T web sh -c "sed -i 's/AllowOverride All/AllowOverride FileInfo/' /etc/apache2/conf-enabled/docker-php.conf && apachectl -k graceful" >/dev/null 2>&1
sleep 2
printf '<?php echo "EXEC" . "UTED";' > public/uploads/qa_probe.php
for check in "/helloworld 200" "/ 200" "/public/css/styles.css 200" "/.env 403" "/composer.json 403" "/Composer.json 403" "/public/uploads/qa_probe.php 403" "/public/uploads/qa_probe.PHP 403"; do
    set -- $check
    CODE=$(curl -s -o /dev/null -w '%{http_code}' "$QA_BASE$1")
    if [ "$CODE" = "$2" ]; then echo "  PASS $1 -> $CODE"; else echo "  FAIL $1 -> $CODE (expected $2)"; STATUS=1; fi
done
rm -f public/uploads/qa_probe.php
if curl -sI "$QA_BASE/public/sw.js" | grep -qi '^Service-Worker-Allowed: /' && curl -sI "$QA_BASE/public/manifest.webmanifest" | grep -qi '^Content-Type: application/manifest+json'; then
    echo "  PASS public/sw.js keeps Service-Worker-Allowed and the manifest its type"
else echo "  FAIL public/sw.js Service-Worker-Allowed or the manifest type is lost"; STATUS=1; fi
$COMPOSE exec -T web sh -c "sed -i 's/AllowOverride FileInfo/AllowOverride All/' /etc/apache2/conf-enabled/docker-php.conf && apachectl -k graceful" >/dev/null 2>&1
sleep 2

echo
echo "== Tooling tests"
sh qa/tests/tooling_tests.sh || STATUS=1

exit $STATUS
