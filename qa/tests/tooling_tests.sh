#!/bin/sh
# Tooling tests: caligrafer, client-app scaffolds, the Vue SPA template and the Claude plugin.
# Called by qa/run.sh from the project root. Works in qa/tmp (removed by run.sh).

cd "$(dirname "$0")/../.."
ROOT=$(pwd)
TMP="$ROOT/qa/tmp"
rm -rf "$TMP" && mkdir -p "$TMP"
PASS=0; FAIL=0
ok()  { PASS=$((PASS + 1)); echo "  PASS $1"; }
ko()  { FAIL=$((FAIL + 1)); echo "  FAIL $1"; [ -n "${2:-}" ] && echo "$2" | sed 's/^/       /'; }

# --- PHP syntax of every framework/template PHP file -------------------------------------
BAD=$(find framework caligrafer.php index.php -name '*.php' -not -path '*/node_modules/*' -exec php -l {} \; 2>&1 | grep -v '^No syntax errors')
[ -z "$BAD" ] && ok "php -l on framework/, caligrafer.php and index.php" || ko "php -l" "$BAD"

# --- caligrafer version: read-only, works before composer install and initialize ---------------
mkdir -p "$TMP/version" && cd "$TMP/version"
cp -r "$ROOT/framework" "$ROOT/caligrafer.php" .
OUT=$(php caligrafer.php version 2>&1)
WANT=$(sed -n "s/.*const VERSION = '\(.*\)';.*/\1/p" framework/core/Framework.php)
TAG=$(git -C "$ROOT" describe --tags --exact-match 2>/dev/null)
if [ -n "$WANT" ] && [ "$OUT" = "Caligrafy Quill $WANT" ] && [ ! -e .env ] && grep -q "^## \[$WANT\]" "$ROOT/CHANGELOG.md" \
    && { [ -z "$TAG" ] || [ "$TAG" = "v$WANT" ]; }; then
    ok "caligrafer version prints $WANT without vendor/ or .env (CHANGELOG.md and the git tag agree)"
else
    ko "caligrafer version" "output: $OUT; Framework::VERSION: $WANT; tag: ${TAG:-none}; .env created: $([ -e .env ] && echo yes || echo no)"
fi
cd "$ROOT"

# --- .bin/caligrafer passes a command's arguments as typed (it used to keep one word and add "off") --------------
if command -v composer >/dev/null 2>&1 && [ -d vendor ] && [ -f .env ] && [ -d application ]; then
    OUT=$(.bin/caligrafer design show linear.app 2>&1)
    if echo "$OUT" | grep -q "linear.app (vendor/awesome-design-md)" && ! echo "$OUT" | grep -q "unknown style"; then
        ok ".bin/caligrafer passes every argument as typed (design show linear.app)"
    else
        ko ".bin/caligrafer passes every argument as typed" "$(echo "$OUT" | tail -3)"
    fi
fi

# --- design tokens: tokens.css defines every value of tokens.json -----------------------------
OUT=$(php -r '
$t = json_decode(file_get_contents("public/css/tokens.json"), true); $css = file_get_contents("public/css/tokens.css"); $bad = [];
foreach ($t as $g => $vals) { if (!is_array($vals)) continue; foreach ($vals as $k => $v) { if (strpos($css, "--cq-$g-$k: $v;") === false) $bad[] = "--cq-$g-$k: $v"; } }
echo implode(", ", $bad);')
[ -z "$OUT" ] && ok "public/css/tokens.css matches tokens.json" || ko "design tokens disagree" "$OUT"

# --- quickstart without a database: project, routes, Tasks example; a second run changes nothing; .git needs --yes ----
mkdir -p "$TMP/quick/.git" && cd "$TMP/quick"
cp -r "$ROOT/framework" "$ROOT/caligrafer.php" . && ln -s "$ROOT/vendor" vendor && mkdir -p public/uploads public/js public/css
STOP=$(php caligrafer.php quickstart --example 2>&1); STOPCODE=$?
OUT=$(php caligrafer.php quickstart --example --yes 2>&1)
cp application/config/routing/web.php "$TMP/quick-web.php"
AGAIN=$(php caligrafer.php quickstart --example 2>&1)
if [ "$STOPCODE" = 1 ] && echo "$STOP" | grep -q "deletes the .git folder" \
    && echo "$OUT" | grep -q "SKIP  Database" && echo "$OUT" | grep -q "Example: 9 file(s) added" \
    && [ -f application/services/Tasks/CreateTask.php ] && [ -f public/js/tasks.js ] && grep -q "export const createTask" public/js/capabilities.js \
    && grep -q "Route::mcp('/mcp');" application/config/routing/web.php && grep -q "Route::capability('POST', '/api/tasks', 'create_task');" application/config/routing/web.php \
    && cmp -s application/config/routing/web.php "$TMP/quick-web.php" && echo "$AGAIN" | grep -q "0 file(s) added, 9 already there"; then
    ok "quickstart: asks before deleting .git, sets up routes and the Tasks example, and a second run changes nothing"
else
    ko "quickstart" "stop ($STOPCODE): $STOP
first: $OUT
again: $AGAIN"
fi
cd "$ROOT"

# --- caligrafer call: the JSON of a capability, its refusals, and a visitor (--guest) who is refused a non-public one ----
cd "$TMP/quick"
mkdir -p application/services/QaCall
printf '%s\n' '<?php' 'use Caligrafy\Capability; use Caligrafy\Context; use Caligrafy\Service;' \
  "#[Capability(name: 'qa_greet', description: 'Greets someone.', scope: 'qa:read', readOnly: true)]" \
  "class QaGreet extends Service { public \$rules = array('name' => 'required|max_len,20'); public function handle(array \$input, Context \$context) { return array('hello' => \$input['name']); } }" \
  > application/services/QaCall/QaGreet.php
OK=$(php caligrafer.php call qa_greet name=Ada 2>&1); OKCODE=$?
JSONIN=$(php caligrafer.php call qa_greet '{"name": "Grace"}' 2>&1)
BAD=$(php caligrafer.php call qa_greet 2>&1); BADCODE=$?
GUEST=$(php caligrafer.php call qa_greet name=Ada --guest 2>&1)
NONE=$(php caligrafer.php call no_such_thing 2>&1)
if [ "$OKCODE" = 0 ] && echo "$OK" | grep -q '"hello": "Ada"' && echo "$JSONIN" | grep -q '"hello": "Grace"' \
    && [ "$BADCODE" = 1 ] && echo "$BAD" | grep -q '"code": "invalid"' && echo "$GUEST" | grep -q '"code": "unauthenticated"' \
    && echo "$NONE" | grep -q '"code": "not_found"'; then
    ok "caligrafer call: key=value and JSON inputs, 422/404 answers as JSON, --guest is refused a non-public capability"
else
    ko "caligrafer call" "ok ($OKCODE): $OK
json: $JSONIN
bad ($BADCODE): $BAD
guest: $GUEST
none: $NONE"
fi
rm -rf application/services/QaCall
cd "$ROOT"

# --- design styles: design list / use / off write DESIGN_STYLE, doctor follows, the skill examples restyle the surfaces ----
cd "$TMP/quick"
LIST=$(php caligrafer.php design list 2>&1)
SHOW=$(php caligrafer.php design show linear.app 2>&1)
EXTRA=$(php caligrafer.php design show interstellar 2>&1)
USE=$(php caligrafer.php design use claude 2>&1); SET=$(grep '^DESIGN_STYLE=' .env)
DOC1=$(php caligrafer.php doctor --only project 2>&1)
mkdir -p public/css/designs && cp "$ROOT/claude-plugin/skills/design/examples/claude.css" public/css/designs/
DOC2=$(php caligrafer.php doctor --only project 2>&1)
BAD=$(php caligrafer.php design use no-such-style 2>&1); BADCODE=$?
OFF=$(php caligrafer.php design off 2>&1); UNSET=$(grep '^DESIGN_STYLE=' .env)
DOC3=$(php caligrafer.php doctor --only project 2>&1)
COUNT=$(echo "$LIST" | sed -n 's/^ \([0-9]*\) styles.*/\1/p')
if [ "${COUNT:-0}" -ge 80 ] && echo "$LIST" | grep -q 'vendor/awesome-design-md' && echo "$SHOW" | grep -q 'framework/design/vendor/awesome-design-md/linear.app/DESIGN.md' \
    && echo "$EXTRA" | grep -q 'framework/design/local/interstellar/DESIGN.md' && echo "$LIST" | grep -q ' interstellar ' \
    && [ "$SET" = "DESIGN_STYLE=claude" ] && echo "$USE" | grep -q 'not written yet' \
    && echo "$DOC1" | grep -q "WARN  Design style: claude selected, but public/css/designs/claude.css is not written yet" \
    && echo "$DOC2" | grep -q "OK    Design style: claude: public/css/designs/claude.css loaded after the Caligrafy stylesheets" \
    && [ "$BADCODE" = 1 ] && echo "$BAD" | grep -q "unknown style 'no-such-style'" \
    && [ "$UNSET" = "DESIGN_STYLE=" ] && [ -f public/css/designs/claude.css ] && echo "$DOC3" | grep -q "OK    Design style: Caligrafy's own look"; then
    ok "design: list ($COUNT styles), show, use, off write DESIGN_STYLE only; doctor reports the style and its stylesheet"
else
    ko "design command" "list: $(echo "$LIST" | head -3)
show: $SHOW
extra: $EXTRA
use: $USE ($SET)
doctor before/after the stylesheet: $(echo "$DOC1" | grep Design) / $(echo "$DOC2" | grep Design)
bad ($BADCODE): $BAD
off: $OFF ($UNSET); doctor: $(echo "$DOC3" | grep Design)"
fi
rm -rf public/css/designs
cd "$ROOT"
OUT=$(php -r '
$bad = [];
foreach (glob("claude-plugin/skills/design/examples/*.css") as $f) {
    $css = file_get_contents($f);
    if (strpos($css, "!important") !== false) $bad[] = "$f uses !important";
    foreach ([".btn-primary.btn-secondary", ".btn-secondary", ".form-control", ".card", "header", ".cq-card", ".cq-title", ".cq-tabs button.active", ".cq-count", ".cq-item", ".cq-check", ".cq-empty", ".cq-foot", "--cq-color-ink", "--cq-color-paper", "--cq-color-page", "max-width: 575px"] as $s) {
        if (strpos($css, $s) === false) $bad[] = basename($f) . " misses $s";
    }
    $name = basename($f, ".css");
    if (!is_file("framework/design/vendor/awesome-design-md/$name/DESIGN.md")) $bad[] = "$name is not a style of framework/design/vendor/awesome-design-md";
}
if (count(glob("claude-plugin/skills/design/examples/*.css")) < 2) $bad[] = "fewer than two examples";
foreach (["css/tokens.css", "css/theme.css", "css/styles.css"] as $c) { if (strpos(file_get_contents("public/$c"), "designs/") !== false) $bad[] = "public/$c mentions a design style"; }
echo implode("; ", $bad);')
[ -z "$OUT" ] && ok "design skill examples: one override stylesheet per style, every Caligrafy surface, no !important; the Caligrafy stylesheets untouched" || ko "design skill examples" "$OUT"

# --- page components: every .cq- class the UI guidelines teach exists in Caligrafy's stylesheets ------------------
OUT=$(php -r '
preg_match_all("/\\.(cq-[a-z0-9-]+)/", file_get_contents("claude-plugin/skills/caligrafy/reference/ui-guidelines.md"), $m);
$css = ""; foreach (["tokens", "layout", "look", "camera"] as $f) { $css .= file_get_contents("public/css/$f.css"); } $bad = [];
foreach (array_unique($m[1]) as $c) { if (!preg_match("/\\." . preg_quote($c, "/") . "(?![a-z0-9-])/", $css)) $bad[] = $c; }
echo implode(", ", $bad);')
[ -z "$OUT" ] && ok "every class of ui-guidelines.md is defined in tokens.css, layout.css, look.css or camera.css" || ko "classes of ui-guidelines.md missing from the stylesheets" "$OUT"

# --- a framework copied over 2.1.0/2.1.1 keeps old copies of the files that moved to framework/interfaces --------
mkdir -p "$TMP/moved" && cd "$TMP/moved"
cp -r "$ROOT/framework" "$ROOT/caligrafer.php" . && ln -s "$ROOT/vendor" vendor && mkdir -p public/uploads
cp framework/settings/.env.example .env && php caligrafer.php initialize off >/dev/null 2>&1
mkdir -p framework/core/Mcp && cp framework/interfaces/Rest.php framework/interfaces/Client.php framework/core/ && cp framework/interfaces/Mcp/*.php framework/core/Mcp/
OUT=$(printf '%s\n' '{"jsonrpc":"2.0","id":1,"method":"ping"}' | php caligrafer.php mcp 2>&1)
DOC=$(php caligrafer.php doctor --only project 2>&1)
if echo "$OUT" | grep -q '"result":{}' && echo "$DOC" | grep -q "WARN  Framework files: old copies" && echo "$DOC" | grep -q "rm framework/core/Rest.php"; then
    ok "old copies of the moved files are never loaded (no class declared twice) and doctor asks to delete them"
else
    ko "moved framework files" "mcp: $OUT
doctor: $DOC"
fi
cd "$ROOT"

# --- migrate takes --env anywhere (2.19.1: migrate --env .env.testing printed the usage) --------------------------
mkdir -p "$TMP/migrate" && cd "$TMP/migrate"
cp -r "$ROOT/framework" "$ROOT/caligrafer.php" . && ln -s "$ROOT/vendor" vendor && mkdir -p public/uploads application/migrations
cp framework/settings/.env.example .env && php caligrafer.php initialize off >/dev/null 2>&1
sed -e 's/^DB_ACTIVATE=.*/DB_ACTIVATE=true/' -e 's/^DB_HOST=.*/DB_HOST=127.0.0.1/' -e "s/^DB_PORT=.*/DB_PORT=${QA_DB_PORT:-3316}/" \
    -e 's/^DB_DATABASE=.*/DB_DATABASE=quillqa/' -e 's/^DB_USERNAME=.*/DB_USERNAME=root/' -e 's/^DB_PASSWORD=.*/DB_PASSWORD=root/' .env > .env.testing
BOGUS=$(php caligrafer.php migrate --bogus --env .env.testing 2>&1); BOGUSCODE=$?
if [ -n "${QA_DB_PORT:-}" ]; then
    printf 'CREATE TABLE qa_migrate_env (id INT PRIMARY KEY);\n' > application/migrations/001_qa_migrate_env.sql
    RUN=$(php caligrafer.php migrate --env .env.testing 2>&1); RUNCODE=$?
    STATUS=$(php caligrafer.php migrate status --env .env.testing 2>&1)
    EMPTY=$(php caligrafer.php migrate "" --env .env.testing 2>&1)
    php -r '$p = new PDO("mysql:host=127.0.0.1;port=" . getenv("QA_DB_PORT") . ";dbname=quillqa", "root", "root"); $p->exec("DELETE FROM caligrafy_migrations WHERE name = \"001_qa_migrate_env.sql\""); $p->exec("DROP TABLE IF EXISTS qa_migrate_env");' >/dev/null 2>&1
    if [ $RUNCODE = 0 ] && echo "$RUN" | grep -q '001_qa_migrate_env.sql' && echo "$STATUS" | grep -q 'ran .*001_qa_migrate_env.sql' \
        && echo "$EMPTY" | grep -q 'Nothing to migrate' && [ $BOGUSCODE = 1 ] && echo "$BOGUS" | grep -q 'Usage: php caligrafer.php migrate'; then
        ok "migrate --env <file>, migrate status --env <file> and migrate \"\" --env <file> use that file; another option shows the usage"
    else
        ko "migrate --env" "run ($RUNCODE): $RUN
status: $STATUS
empty: $EMPTY
bogus ($BOGUSCODE): $BOGUS"
    fi
else
    [ $BOGUSCODE = 1 ] && echo "$BOGUS" | grep -q 'Usage' && ok "migrate --bogus --env <file> shows the usage (no QA database: the --env run is skipped)" || ko "migrate usage" "$BOGUS"
fi
cd "$ROOT"

# --- .gitignore keeps every .env file of the project out of git but .env.example (2.19.1: .env.testing was not ignored)
IGN=$(cd "$ROOT" && git check-ignore --no-index .env .env.testing .env.production .env.php 2>/dev/null | wc -l | tr -d ' ')
KEPT=$(cd "$ROOT" && git check-ignore --no-index .env.example framework/settings/.env.example framework/settings/.env.docker framework/settings/.env.vue 2>&1)
if [ "$IGN" = 4 ] && [ -z "$KEPT" ]; then
    ok ".gitignore ignores .env, .env.testing, .env.production, .env.php and keeps .env.example and framework/settings/.env.*"
else
    ko ".gitignore and the .env files" "ignored: $IGN of 4; ignored but kept in git: $KEPT"
fi

# --- initialize keeps a .git folder unless --yes (it used to delete it without asking) ---------------------------
mkdir -p "$TMP/initgit" && cd "$TMP/initgit"
cp -r "$ROOT/framework" "$ROOT/caligrafer.php" . && ln -s "$ROOT/vendor" vendor && mkdir -p public/uploads .git
cp -r "$ROOT/.claude" "$ROOT/.claude-plugin" "$ROOT/llms.txt" "$ROOT/llms-medium.txt" "$ROOT/context7.json" .
cp framework/settings/.env.example .env
php caligrafer.php initialize < /dev/null >/dev/null 2>&1
KEPT=$([ -d .git ] && echo yes || echo no)
INDEX=$([ -e llms.txt ] || [ -e llms-medium.txt ] || [ -e context7.json ] && echo kept || echo removed)
printf '# My app\n\n> What my app does.\n' > llms.txt
php caligrafer.php initialize --yes < /dev/null >/dev/null 2>&1
if [ "$KEPT" = yes ] && [ ! -d .git ] && [ -d application ]; then
    ok "caligrafer initialize keeps .git without --yes, and deletes it with --yes"
else
    ko "caligrafer initialize and .git" "kept without --yes: $KEPT; after --yes: $([ -d .git ] && echo still there || echo deleted)"
fi
if [ -f framework/librairies/app/.env ] && ! grep -qE 'VITE_(API|APP)_KEY|KEY=.+' framework/librairies/app/.env; then
    ok "caligrafer initialize writes no key in the Vue SPA template's .env (its build is public, 2.19.1)"
else
    ko "initialize and the SPA template .env" "$(sed 's/=.*/=.../' framework/librairies/app/.env 2>/dev/null || echo missing)"
fi
SOURCE=$(sed -n 's/^ *"name": *"\([^"]*\)".*/\1/p' .claude-plugin/marketplace.json | head -1)
if echo "$SOURCE" | grep -qE '^caligrafy-initgit-[0-9a-f]{4}$' && grep -q "\"caligrafy-quill@$SOURCE\": true" .claude/settings.json \
    && grep -q "\"$SOURCE\": {" .claude/settings.json && grep -q '"name": "caligrafy"' "$ROOT/.claude-plugin/marketplace.json"; then
    ok "caligrafer initialize gives the project's Claude Code plugin source its own name (the framework's stays caligrafy)"
else
    ko "initialize and the plugin source" "source: $SOURCE; settings: $(tr -d '\n ' < .claude/settings.json)"
fi
# a plain clone of the framework, opened in Claude Code: the plugin's SessionStart hook gives it its own source name at
# once (it would otherwise take "caligrafy", the framework's own source, for its folder), and says so in one line
mkdir -p "$TMP/plainclone/qa" "$TMP/plainclone/home/.claude/plugins" "$TMP/plainclone/bin" && cd "$TMP/plainclone"
cp -r "$ROOT/framework" "$ROOT/caligrafer.php" "$ROOT/.claude" "$ROOT/.claude-plugin" "$ROOT/claude-plugin" . && ln -s "$ROOT/vendor" vendor && touch qa/run.sh
ln -s "$(command -v php)" bin/php    # PHP only: no claude command, so the test never touches this computer's Claude Code
HOOKOUT=$(HOME="$TMP/plainclone/home" PATH="$TMP/plainclone/bin:/usr/bin:/bin" CLAUDE_PROJECT_DIR="$TMP/plainclone" sh claude-plugin/scripts/plugin-source.sh 2>&1)
SOURCE=$(sed -n 's/^ *"name": *"\([^"]*\)".*/\1/p' .claude-plugin/marketplace.json | head -1)
mkdir -p .caligrafy && touch .caligrafy/framework-repository && cp "$ROOT/.claude-plugin/marketplace.json" .claude-plugin/ && cp "$ROOT/.claude/settings.json" .claude/
QUIET=$(HOME="$TMP/plainclone/home" PATH="$TMP/plainclone/bin:/usr/bin:/bin" php caligrafer.php plugin --if-needed 2>&1; echo "exit $?")
KEPT=$(sed -n 's/^ *"name": *"\([^"]*\)".*/\1/p' .claude-plugin/marketplace.json | head -1)
if echo "$SOURCE" | grep -qE '^caligrafy-plainclone-[0-9a-f]{4}$' && echo "$HOOKOUT" | grep -q "renamed from the shared" && [ "$KEPT" = caligrafy ] \
    && echo "$QUIET" | grep -q 'Plugin source: caligrafy,'; then
    ok "a plain clone gets its own plugin source name from the SessionStart hook; a marked framework repository keeps caligrafy"
else
    ko "the plugin source of a plain clone" "source: $SOURCE; hook: $HOOKOUT; marked: $KEPT $QUIET"
fi
cd "$TMP/initgit"
# the contributor skill stays in the framework repository and out of projects: initialize deletes it, archives leave it out
if [ -f "$ROOT/.claude/skills/caligrafy-contributor/SKILL.md" ] && [ ! -e .claude/skills/caligrafy-contributor ] && [ -f .claude/settings.json ] \
    && grep -q '^/.claude/skills/caligrafy-contributor export-ignore$' "$ROOT/.gitattributes"; then
    ok "caligrafer initialize deletes the contributor skill (.claude/skills/caligrafy-contributor), releases leave it out"
else
    ko "the contributor skill reached a project" "in the project: $([ -e .claude/skills/caligrafy-contributor ] && echo yes || echo no)"
fi
# the framework's index for coding agents describes Caligrafy, not a project: initialize removes it, archives and update
# leave it out, and a project's own llms.txt survives initialize
if [ "$INDEX" = removed ] && grep -q '^# My app' llms.txt 2>/dev/null && grep -q '^/llms.txt export-ignore$' "$ROOT/.gitattributes" \
    && grep -q '^/context7.json export-ignore$' "$ROOT/.gitattributes" && grep -q '^/llms-medium.txt export-ignore$' "$ROOT/.gitattributes" \
    && grep -q 'llms(-full|-medium)?' "$ROOT/framework/core/Updater.php"; then
    ok "caligrafer initialize removes the framework's llms.txt and context7.json, keeps a project's own; releases leave them out"
else
    ko "the framework's index for agents and projects" "after initialize: $INDEX; project's own llms.txt: $(head -1 llms.txt 2>/dev/null || echo gone)"
fi
cd "$ROOT"

# --- caligrafer initialize is idempotent for the keys ---------------------------------------
mkdir -p "$TMP/init" && cd "$TMP/init"
cp -r "$ROOT/framework" "$ROOT/caligrafer.php" . && ln -s "$ROOT/vendor" vendor && mkdir -p public/uploads
cp framework/settings/.env.example .env
php caligrafer.php initialize >/dev/null 2>&1
FIRST=$(grep -c '^APP_KEY=' .env); KEY1=$(grep '^APP_KEY=' .env | head -1)
php caligrafer.php initialize >/dev/null 2>&1
SECOND=$(grep -c '^APP_KEY=' .env); KEY2=$(grep '^APP_KEY=' .env | head -1)
if [ "$FIRST" = 1 ] && [ "$SECOND" = 1 ] && [ "$KEY1" = "$KEY2" ] && [ -d application ] && [ -d application/services ]; then
    ok "caligrafer initialize keeps existing APP_KEY/API_KEY when re-run, and creates application/services/"
else
    ko "caligrafer initialize re-run" "APP_KEY lines: $FIRST then $SECOND; key kept: $([ "$KEY1" = "$KEY2" ] && echo yes || echo no)"
fi
php caligrafer.php initialize off >/dev/null 2>&1
ROOTS=$(grep -c '^APP_ROOT=' .env); ROOTV=$(grep '^APP_ROOT=' .env)
if [ "$ROOTS" = 1 ] && [ "$ROOTV" = "APP_ROOT=" ]; then ok "caligrafer initialize updates APP_ROOT (root install argument)"
else ko "caligrafer initialize APP_ROOT" "$ROOTS line(s): $ROOTV"; fi
cd "$ROOT"

# --- caligrafer upgrade on an older project ------------------------------------------------
[ -f "$TMP/init/application/.caligrafy-manifest.json" ] && ok "caligrafer initialize writes application/.caligrafy-manifest.json" || ko "initialize does not write the upgrade manifest"
MISSINGHIST=$(php -r '$h = json_decode(file_get_contents("framework/settings/template-history.json"), true); require "framework/core/Upgrader.php";
    foreach (Caligrafy\Upgrader::hashes("framework/settings/application") as $p => $x) if (!in_array($x, $h[$p] ?? [])) echo "$p\n";')
[ -z "$MISSINGHIST" ] && ok "template-history.json knows every current template (php qa/build-template-history.php)" || ko "template-history.json is stale: run php qa/build-template-history.php" "$MISSINGHIST"
mkdir -p "$TMP/upgrade" && cd "$TMP/upgrade"
cp -r "$ROOT/framework" "$ROOT/caligrafer.php" . && ln -s "$ROOT/vendor" vendor && mkdir -p public/uploads
cp framework/settings/.env.example .env
php caligrafer.php initialize >/dev/null 2>&1
P=framework/settings/application
# an older project: no manifest, an untouched old view, a customized view, a missing file, the old routes catch block
rm application/.caligrafy-manifest.json application/models/Auth/create_db.sql
git -C "$ROOT" show edc90af:$P/views/Auth/login.pug > application/views/Auth/login.pug
echo "// my change" >> application/views/default/index.pug
git -C "$ROOT" show b16b3ca^:$P/config/routing/web.php > application/config/routing/web.php
echo "mine" > application/views/default/qa-mine.pug
# ... the global example controllers of 1.5 (before Caligrafy\Controllers) and a project controller named like one of them
for c in AI/AIController AI/ClientController AI/WatsonController Auth/AuthController Auth/AdminController; do
    git -C "$ROOT" show c6eaec4:$P/controllers/core/$c.php > application/controllers/core/$c.php
done
printf '<?php\nclass AIController extends Caligrafy\\Controller { public function mine() {} }\n' > application/controllers/AIController.php
echo "QA_SECRET=keep" >> .env; ENVSUM=$(cksum < .env)
DRY=$(php caligrafer.php upgrade --local 2>&1)
if echo "$DRY" | grep -q '^  missing     application/models/Auth/create_db.sql' && echo "$DRY" | grep -q '^  outdated    application/views/Auth/login.pug' \
    && echo "$DRY" | grep -q '^  customized  application/views/default/index.pug' && echo "$DRY" | grep -q 'echo \$e->getMessage();' \
    && [ ! -f application/models/Auth/create_db.sql ] && [ ! -d backups ] && [ ! -f application/.caligrafy-manifest.json ]; then
    ok "caligrafer upgrade dry run lists missing, outdated (untouched), customized files and the routes patch without changing anything"
else ko "caligrafer upgrade dry run" "$DRY"; fi
php caligrafer.php upgrade --apply --local >"$TMP/upgrade.log" 2>&1
B=$(ls -d backups/caligrafy-upgrade-* 2>/dev/null | head -1)
cmp -s application/models/Auth/create_db.sql $P/models/Auth/create_db.sql && cmp -s application/views/Auth/login.pug $P/views/Auth/login.pug \
    && [ -n "$B" ] && [ -f "$B/application/views/Auth/login.pug" ] && ! cmp -s "$B/application/views/Auth/login.pug" $P/views/Auth/login.pug \
    && ok "caligrafer upgrade --apply adds missing files and replaces untouched ones after a backup" || ko "upgrade --apply (missing/outdated)" "$(cat "$TMP/upgrade.log")"
grep -q '// my change' application/views/default/index.pug && cmp -s application/views/default/index.pug.caligrafy-new $P/views/default/index.pug \
    && ok "caligrafer upgrade --apply keeps customized files and writes <file>.caligrafy-new" || ko "upgrade --apply (customized)"
grep -q 'Errors::handle(\$e);' application/config/routing/web.php && grep -q '^use Caligrafy\\Errors;' application/config/routing/web.php \
    && ! grep -q 'echo \$e->getMessage' application/config/routing/web.php && php -l application/config/routing/web.php >/dev/null 2>&1 \
    && [ -f "$B/application/config/routing/web.php" ] && grep -q 'echo \$e->getMessage' "$B/application/config/routing/web.php" \
    && ok "caligrafer upgrade --apply patches the routes catch block to Errors::handle(\$e) after a backup" || ko "upgrade --apply (routes patch)"
CTRL=$(php -r '
    spl_autoload_register(function ($c) { if ($c === "Caligrafy\\Controller") require "framework/core/Controller.php"; });
    require "framework/core/Route.php";
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("application/controllers", FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) if (substr($f, -4) === ".php") require_once $f;
    preg_match_all("#^\s*Route::\w+\(\s*\x27[^\x27]*\x27\s*,\s*\x27([A-Za-z\\\\]+)(?:@(\w+))?\x27#m", file_get_contents("application/config/routing/web.php"), $m, PREG_SET_ORDER);
    foreach ($m as $r) { $c = Caligrafy\Route::resolveController($r[1]); echo $r[1], " -> ", $c && method_exists($c, ($r[2] ?? "") ?: "index") ? $c : "UNRESOLVED", "\n"; }
    echo "own: ", Caligrafy\Route::resolveController("AIController"), "\n";' 2>&1)
grep -q '^namespace Caligrafy\\Controllers;' application/controllers/core/AI/AIController.php && grep -q "'ClientController'" application/config/routing/web.php \
    && echo "$CTRL" | grep -q '^ClientController -> Caligrafy\\Controllers\\ClientController$' && echo "$CTRL" | grep -q '^WatsonController -> Caligrafy\\Controllers\\WatsonController$' \
    && ! echo "$CTRL" | grep -q 'UNRESOLVED\|Fatal\|Error' && echo "$CTRL" | grep -q '^own: AIController$' \
    && ok "caligrafer upgrade --apply namespaces the 1.5 example controllers; old short routes resolve and a project AIController no longer collides" \
    || ko "upgrade --apply (namespaced example controllers)" "$CTRL"
SUMS1=$(find application -type f -not -name .caligrafy-manifest.json -exec cksum {} \; | sort)
AGAIN=$(php caligrafer.php upgrade --apply --local 2>&1)
SUMS2=$(find application -type f -not -name .caligrafy-manifest.json -exec cksum {} \; | sort)
[ "$SUMS1" = "$SUMS2" ] && [ "$(ls -d backups/caligrafy-upgrade-* | wc -l | tr -d ' ')" = 1 ] && ! echo "$AGAIN" | grep -qE '^  (missing|outdated) ' \
    && [ "$(cat application/views/default/qa-mine.pug)" = mine ] && [ "$(cksum < .env)" = "$ENVSUM" ] && [ -f application/.caligrafy-manifest.json ] \
    && ok "caligrafer upgrade --apply is idempotent and leaves .env and user files alone" || ko "upgrade --apply second run" "$AGAIN"
sleep 1; php caligrafer.php upgrade --force application/views/default/index.pug >/dev/null 2>&1
cmp -s application/views/default/index.pug $P/views/default/index.pug && [ ! -f application/views/default/index.pug.caligrafy-new ] \
    && [ "$(ls -d backups/caligrafy-upgrade-* | wc -l | tr -d ' ')" = 2 ] \
    && ok "caligrafer upgrade --force replaces one customized file after a backup" || ko "upgrade --force"
cd "$ROOT"

# --- scaffolded client apps ----------------------------------------------------------------
if node --check framework/plugins/facedetect/scripts/main.js 2>/dev/null && grep -q 'Vue.markRaw(new FaceDetector' framework/plugins/facedetect/scripts/main.js; then
    ok "facedetect scaffold wraps FaceDetector in Vue.markRaw and parses"
else
    ko "facedetect scaffold (markRaw / syntax)"
fi
OUT=$(node qa/tests/liveness_tests.js 2>&1) && grep -q 'async liveness' public/js/services/detect.js \
    && ok "FaceDetector liveness logic (head yaw, smile, challenge order, no blink) and passkey encoding (node qa/tests/liveness_tests.js)" \
    || ko "FaceDetector liveness / passkey client tests" "$OUT"
if grep -q "scripts('vue')" framework/plugins/bot/index.php && ! grep -rqi 'botui\|vue@2' framework/plugins/bot public/js/services 2>/dev/null; then ok "bot scaffold uses Vue 3 without BotUI"; else ko "bot scaffold still references Vue 2 or BotUI"; fi

# --- front-end libraries --------------------------------------------------------------------
BADJQ=$(grep -n '\$(\|jQuery(\|jQuery\.' public/js/script.js public/js/picture_uploader.js framework/settings/application/views/default/master/*.pug 2>/dev/null)
[ -z "$BADJQ" ] && ok "layout scripts do not need jQuery" || ko "jQuery is still used" "$BADJQ"
grep -q 'vladmandic/face-api' public/js/services/face-api.min.js && ! ls public/resources/models | grep -q mtcnn && ! grep -q 'nets.mtcnn' public/js/services/detect.js \
    && ok "face-api is @vladmandic/face-api with its own models (no MTCNN)" || ko "face-api library or models are outdated"
node --check public/js/services/detect.js 2>/dev/null && grep -q 'async startStream' public/js/services/detect.js && grep -q 'this.streamError = error' public/js/services/detect.js \
    && grep -q 'async faceprint' public/js/services/detect.js && grep -q 'isConnected' public/js/services/detect.js && grep -q 'autoStart' public/js/services/detect.js && ! grep -q 'return Promise.reject(new Error(error))' public/js/services/detect.js \
    && ok "FaceDetector reports camera errors (startStream/streamError) and computes face prints" || ko "FaceDetector camera control or faceprint is missing"
grep -q -- '--bs-btn-color: #000' public/css/theme.css && grep -q -- '--bs-btn-disabled-bg: #000' public/css/theme.css && grep -q 'a.btn-primary:link' public/css/theme.css \
    && ok "theme.css keeps Bootstrap 5 buttons black and white (readable btn-secondary)" || ko "theme.css lets Bootstrap 5 recolor the buttons (white on white btn-secondary)"
if grep -q 'ml5.bodyPose' public/js/services/mlcore.js && ! grep -q 'ml5.poseNet\|ml5.uNet' public/js/services/mlcore.js && ! grep -rq 'p5.dom\|p5.js/0\.' framework/plugins/ml; then
    ok "ML scaffold uses ml5 1.x APIs and p5 2.x"
else ko "ML scaffold still uses ml5 0.x or p5 0.x"; fi
UNPINNED=$(grep -rhoE "https://(unpkg\.com|cdn\.jsdelivr\.net/npm|cdnjs\.cloudflare\.com/ajax/libs)/[^\"' )]+" framework public/js 2>/dev/null | grep -v node_modules | grep -vE '@[0-9]+\.[0-9]+\.[0-9]+|/[0-9]+\.[0-9]+\.[0-9]+/' | sort -u)
[ -z "$UNPINNED" ] && ok "every CDN library has an exact version" || ko "unpinned CDN libraries" "$UNPINNED"
DEAD=""
for url in $(grep -rhoE "https://(unpkg\.com|cdn\.jsdelivr\.net|cdnjs\.cloudflare\.com)/[^\"' )]+" framework/settings/coresettings.php framework/plugins framework/librairies/app/index.html 2>/dev/null | sort -u); do
    code=$(curl -s -o /dev/null -L -w '%{http_code}' --max-time 20 "$url"); [ "$code" = 200 ] || DEAD="$DEAD $url=$code"
done
[ -z "$DEAD" ] && ok "every CDN library URL answers 200" || ko "CDN URLs not reachable" "$DEAD"
OLDLIBS=$(grep -rnE "maxcdn\.bootstrapcdn|bootstrap(@|/)3\.|ajax\.googleapis\.com/ajax/libs/jquery|jquery/1\.|col-xs-|hidden-xs|visible-xs" framework/librairies/app/index.html framework/librairies/app/src framework/settings/application/views framework/plugins 2>/dev/null | grep -v node_modules)
[ -z "$OLDLIBS" ] && ok "no Bootstrap 3 / jQuery 1 links or Bootstrap 3 grid classes (views, plugins, SPA template)" || ko "Bootstrap 3 or jQuery 1 is still referenced" "$OLDLIBS"
grep -q 'body .container' public/css/theme.css && grep -q 'max-width: none' public/css/theme.css \
    && grep -qF 'body:where(#gesturize, .caligrafy-layout) h1' public/css/theme.css \
    && grep -qF 'body:where(#gesturize, .caligrafy-layout) header .row > h1' public/css/theme.css \
    && grep -qF 'body header:where(.caligrafy-header) h1' public/css/theme.css \
    && grep -qF 'html .btn-primary' public/css/theme.css && grep -qF 'html:root' public/css/theme.css \
    && grep -qF "body(id='gesturize' class='caligrafy-layout')" framework/settings/application/views/default/master/layout.pug \
    && grep -q -- '--bs-gutter-x: 30px' public/css/theme.css && grep -q -- '--bs-card-border-color: #d9d9d9' public/css/theme.css \
    && ! grep -q 'content-section.row' framework/settings/application/views/default/index.pug \
    && ok "theme.css keeps the Bootstrap 3 layout on Bootstrap 5 (full-width container, body.caligrafy-layout and header.caligrafy-header titles, centered grid, card borders)" \
    || ko "theme.css or the home view lost the Bootstrap 3 layout compatibility"
grep -qF "nav(class='horizontal row g-0')" framework/settings/application/views/default/master/layoutblocks.pug \
    && grep -qF 'body:where(#gesturize, .caligrafy-layout) header nav.horizontal.row > [class*="col-"]' public/css/theme.css \
    && grep -qF 'body:where(#gesturize, .caligrafy-layout) header nav.horizontal.row > h1' public/css/theme.css \
    && ok "theme.css gives the signed-in header columns the Bootstrap 3 15px padding and keeps the title next to the menu icon" \
    || ko "the signed-in header lost its Bootstrap 3 column padding or title position in theme.css"
grep -q -- '--no-install-recommends' docker/Dockerfile && grep -q 'https://deb.debian.org' docker/Dockerfile && [ -f .dockerignore ] && grep -qx 'vendor' .dockerignore && grep -qx '.git' .dockerignore \
    && ! grep -q "up --build -d dev-box" caligrafer.php \
    && ok "server image builds fast (slim Dockerfile over HTTPS, .dockerignore) and 'server start' does not force a rebuild" \
    || ko "server start or the Docker build is slow again (Dockerfile, .dockerignore or --build in caligrafer.php)"
BADENV=""
for f in framework/settings/.env.example .env.example framework/settings/.env.docker; do
    [ -f "$f" ] && ! php -r 'exit(@parse_ini_file($argv[1]) === false ? 1 : 0);' "$f" && BADENV="$BADENV $f"
done
[ -z "$BADENV" ] && ok ".env templates parse (no text after true/false values, no parentheses in unquoted values)" || ko ".env templates do not parse with parse_ini_file" "$BADENV"
BADJS=""
for f in framework/plugins/*/scripts/*.js public/js/services/app.js; do node --check "$f" 2>/dev/null || BADJS="$BADJS $f"; done
[ -z "$BADJS" ] && ok "client scaffold scripts parse (node --check)" || ko "node --check" "$BADJS"

# --- install to home screen (web app manifest, service worker, install module) -------------------
OUT=$(php -r '
$m = json_decode(file_get_contents("public/manifest.webmanifest"), true);
if (!is_array($m)) { echo "public/manifest.webmanifest is not valid JSON: " . json_last_error_msg(); exit(1); }
foreach (["name", "short_name", "start_url", "scope", "display", "theme_color", "background_color"] as $k) if (empty($m[$k])) echo "no $k\n";
if (($m["start_url"] ?? "") !== "../" || ($m["scope"] ?? "") !== "../") echo "start_url and scope must be ../ (the application root, whatever APP_ROOT is)\n";
$sizes = [];
foreach ($m["icons"] ?? [] as $icon) {
    $file = "public/" . $icon["src"];
    if (!is_file($file)) { echo "icon not found: $file\n"; continue; }
    [$w, $h] = getimagesize($file);
    if ("{$w}x{$h}" !== $icon["sizes"]) echo "$file is {$w}x{$h}, the manifest says {$icon["sizes"]}\n";
    $sizes[] = $icon["sizes"];
}
foreach (["192x192", "512x512"] as $s) if (!in_array($s, $sizes)) echo "no $s icon\n";
preg_match_all("#public/images/resources/[^\"\x27?]+\.png#", file_get_contents("framework/settings/application/views/default/modules/touchicons.pug"), $t);
foreach ($t[0] as $f) if (!is_file($f)) echo "touch icon not found: $f\n";
' 2>&1)
[ -z "$OUT" ] && ok "public/manifest.webmanifest is valid JSON, its icons exist with the declared sizes (192, 512) and the touch icons exist" || ko "web app manifest" "$OUT"
L=framework/settings/application/views/default/master/layoutblocks.pug
grep -qF '!= manifest_link()' $L && grep -qF '!= manifest_link()' framework/settings/application/views/default/master/site.pug \
    && grep -qF '!= manifest_link()' framework/settings/application/views/default/modules/metadata.pug && grep -qF 'include ../modules/serviceworker' $L \
    && grep -qF 'include ../modules/install' $L && [ -f framework/settings/application/views/default/modules/install.pug ] \
    && ok "the layout links the manifest and includes the service worker and install modules" || ko "layoutblocks.pug does not link the manifest or the PWA modules"
SW=public/sw.js
node --check $SW 2>/dev/null && grep -qF "request.method !== 'GET' || request.mode !== 'navigate'" $SW && ! grep -q 'cache\.put\|\.addAll' $SW \
    && [ -f public/offline.html ] && grep -q '^PWA_SERVICE_WORKER=' framework/settings/.env.example \
    && ok "public/sw.js parses, only answers GET navigations and caches nothing but offline.html (PWA_SERVICE_WORKER in .env.example)" \
    || ko "public/sw.js caches more than the offline page, or PWA_SERVICE_WORKER is not documented"
grep -qF 'AddType application/manifest+json .webmanifest' .htaccess && grep -qF 'Header set Service-Worker-Allowed "/" env=CALIGRAFY_SW' .htaccess \
    && ok ".htaccess serves the manifest type and allows the service worker the site scope" || ko ".htaccess misses the manifest type or Service-Worker-Allowed"
INSTALL=framework/settings/application/views/default/modules/install.pug
grep -q 'beforeinstallprompt' $INSTALL && grep -q 'localStorage' $INSTALL && grep -q 'btn btn-primary' $INSTALL && grep -q 'btn btn-secondary' $INSTALL \
    && ! grep -q 'addToHomescreen\|add_to_home' $INSTALL framework/settings/coresettings.php \
    && ok "install module uses beforeinstallprompt, remembers dismissal and Caligrafy buttons (no add-to-homescreen.js)" || ko "install module"

# --- Vue SPA template builds, including common/app.js ---------------------------------------
if [ "${QA_SKIP_SPA:-0}" = 1 ]; then
    echo "  SKIP Vue SPA build (QA_SKIP_SPA=1)"
else
    rm -rf public/qaspa && cp -r framework/librairies/app public/qaspa && cd public/qaspa
    # an older project .env still holds VITE_API_KEY: the bundle must never contain it (2.19.1; initialize writes no key)
    printf 'VITE_APP_KEY=qa\nVITE_API_KEY=qa-api-key\n' > .env
    printf "import { config as qaConfig, apiConfig as qaApiConfig, apiHeaders as qaApiHeaders, callApi } from './common/app.js'\nconsole.log('QA-CONFIG', qaConfig.capabilities, qaApiConfig.withCredentials, typeof qaApiHeaders, typeof callApi)\n" >> src/main.js
    if npm install --no-audit --no-fund --loglevel=error >"$TMP/npm.log" 2>&1 && npx vite build >"$TMP/build.log" 2>&1; then
        # common/app.js must not keep Vue CLI code (require(), process.env.VUE_APP_*) that breaks at runtime in Vite
        if grep -rqE "VUE_APP_API_KEY|require\(['\"]axios['\"]\)" dist/assets/*.js; then
            ko "Vue SPA bundle still contains Vue CLI code from common/app.js (require/process.env)"
        elif grep -rqE 'qa-api-key|Bearer ' dist/assets/*.js; then
            ko "Vue SPA bundle contains the API key or a Bearer header (public): use the session and X-CSRF-Token"
        elif ! grep -q 'QA-CONFIG' dist/assets/*.js || ! grep -q 'X-CSRF-Token' dist/assets/*.js; then
            ko "Vue SPA bundle misses common/app.js (apiHeaders with X-CSRF-Token)"
        elif ! grep -qE '(src|href)="\./assets/' dist/index.html || grep -qE '(src|href)="/assets/' dist/index.html; then
            ko "Vue SPA dist/index.html does not use relative paths (base: './' in vite.config.js)" "$(cat dist/index.html)"
        elif [ "$(grep -o 'id="app"' dist/index.html | wc -l | tr -d ' ')" != 1 ] || grep -q "id='app'" src/App.vue; then
            ko "Vue SPA mounts a nested #app (App.vue must not repeat <div id='app'>)"
        else ok "Vue SPA template builds with Vite, relative paths, hash history, no API key in the bundle"
            grep -q 'createWebHashHistory()' src/router/index.js && ok "Vue SPA router uses hash history" || ko "Vue SPA router does not use createWebHashHistory"
            (git -C "$ROOT" check-ignore -q framework/librairies/app/dist/index.html) && ko "Vue SPA template ignores dist/ (the production image does not run npm)" || ok "Vue SPA template keeps dist/ in git"
            OUT=$(npx eslint . 2>&1) && ok "Vue SPA template passes ESLint (flat config)" || ko "Vue SPA ESLint" "$OUT"
            OUT=$(npm audit --omit=dev 2>&1) && ok "Vue SPA template has no known vulnerabilities" || ko "npm audit" "$(echo "$OUT" | tail -5)"
        fi
    else
        ko "Vue SPA build failed" "$(tail -20 "$TMP/build.log" 2>/dev/null; tail -5 "$TMP/npm.log")"
    fi
    cd "$ROOT" && rm -rf public/qaspa
fi

# --- Claude plugin -------------------------------------------------------------------------
if command -v claude >/dev/null 2>&1; then
    OUT=$(claude plugin validate ./claude-plugin --strict 2>&1) && ok "claude plugin validate --strict" || ko "claude plugin validate" "$OUT"
    OUT=$(claude plugin validate . --strict 2>&1) && ok "claude plugin validate (marketplace)" || ko "marketplace validate" "$OUT"
    # Claude Code runs its own copy of the plugin: in this repository it must be the version being released
    HAVE=$(php -r 'require "framework/core/PluginSource.php"; echo Caligrafy\PluginSource::installedVersion("caligrafy", ".") ?? "";')
    WANT=$(php -r 'require "framework/core/PluginSource.php"; echo Caligrafy\PluginSource::projectVersion(".") ?? "";')
    if [ -z "$HAVE" ]; then echo "  SKIP Claude Code's copy of the plugin (not installed here: php caligrafer.php plugin)"
    elif [ "$HAVE" = "$WANT" ]; then ok "Claude Code runs this repository's plugin ($WANT)"
    else ko "Claude Code runs caligrafy-quill $HAVE here, the repository has $WANT" "php caligrafer.php plugin, then restart claude here"; fi
else
    echo "  SKIP claude plugin validate (claude CLI not installed)"
fi
if [ -n "${QA_WIKI:-}" ]; then
    OUT=$(python3 claude-plugin/scripts/sync-wiki.py "$QA_WIKI" --check 2>&1) && ok "plugin wiki mirrors are up to date with $QA_WIKI" || ko "plugin wiki mirrors are stale" "$OUT"
else
    echo "  SKIP plugin wiki mirror check (set QA_WIKI=<wiki clone>)"
fi
# the index for coding agents (llms.txt, AGENTS.md, context7.json) names every gotcha, and llms-full.txt is the wiki
LAST=$(grep -oE '^\*\*G[0-9]+' claude-plugin/skills/caligrafy/reference/gotchas.md | tr -dc '0-9\n' | sort -n | tail -1)
# Context7 refuses the whole file when a rule is over 255 characters or the description over 500 (its schema)
C7='$d = json_decode(file_get_contents("context7.json"), true); exit(is_array($d) && max(array_map("strlen", $d["rules"] ?? array(""))) <= 255 && strlen($d["description"] ?? "") <= 500 ? 0 : 1);'
if grep -q "G1-G$LAST" llms.txt && grep -q "G1-G$LAST" AGENTS.md && php -r "$C7"; then
    ok "llms.txt and AGENTS.md name the gotchas G1-G$LAST, context7.json is valid JSON"
else
    ko "the index for coding agents is stale" "gotchas end at G$LAST: llms.txt and AGENTS.md must say G1-G$LAST; context7.json must be JSON, each rule at most 255 characters, the description 500"
fi
# the directory edition of the plugin (branch claude-plugin, Anthropic's directory): skills and the reviewer only,
# Markdown and JSON, no hook, no credential read from the computer, under the 500 KiB of a plugin that is not Verified
ED=$(mktemp -d)
if EDOUT=$(python3 qa/build-directory-plugin.py "$ED/plugin" 2>&1); then
    ok "the directory edition of the plugin builds within the directory's rules ($(echo "$EDOUT" | tail -1 | grep -oE '[0-9]+ bytes'))"
else
    ko "the directory edition of the plugin breaks the directory's rules" "$EDOUT"
fi
rm -rf "$ED"
if [ -n "${QA_WIKI:-}" ]; then
    OUT=$(php qa/build-llms-full.php "$QA_WIKI" --check 2>&1) && ok "$OUT" || ko "llms-full.txt or llms-medium.txt is stale" "$OUT"
fi
# each coding agent's own files (.agents/skills, Cursor, Copilot, Gemini CLI) are what AGENTS.md and the plugin give
OUT=$(php qa/build-agent-files.php --check 2>&1) && ok "$OUT" || ko "the agent files are stale" "$OUT"
# php caligrafer.php check: a fresh project has no finding, and --rules names every rule
mkdir -p "$TMP/checkproj/framework/settings" && cp -R framework/settings/application "$TMP/checkproj/application" && cp -R framework/settings/application "$TMP/checkproj/framework/settings/application"
OUT=$(php -r 'require "framework/core/Framework.php"; require "framework/core/Checker.php"; $f = (new Caligrafy\Checker($argv[1]))->run(); echo count($f); exit($f ? 1 : 0);' "$TMP/checkproj" 2>&1) && ok "check: a new project has no finding" || ko "check finds something in a new project" "$OUT"
OUT=$(sh -n claude-plugin/scripts/php-lint.sh 2>&1) && ok "php-lint hook script syntax" || ko "php-lint hook" "$OUT"
echo '{"tool_input":{"file_path":"'"$ROOT"'/qa/fixtures/outside/marker.php"}}' | sh claude-plugin/scripts/php-lint.sh >/dev/null 2>&1 && ok "php-lint hook passes a valid file" || ko "php-lint hook rejects a valid file"
printf '<?php echo ;\n' > "$TMP/broken.php"
echo '{"tool_input":{"file_path":"'"$TMP"'/broken.php"}}' | sh claude-plugin/scripts/php-lint.sh >/dev/null 2>&1
[ $? = 2 ] && ok "php-lint hook blocks a broken file (exit 2)" || ko "php-lint hook does not block a broken file"

# --- ship: github.sh over SSH, offline, with the computer's own bash (macOS's 3.2 stops on an empty array, G116) -------
GH="$TMP/github"; mkdir -p "$GH/bin"
printf '#!/bin/sh\necho "Hi tester! You have successfully authenticated"\n' > "$GH/bin/ssh"
printf '#!/bin/sh\nexit 1\n' > "$GH/bin/gh"
chmod +x "$GH/bin/ssh" "$GH/bin/gh"
git init -q --bare "$GH/remote.git"
git init -q "$GH/work"
git -C "$GH/work" -c user.name=qa -c user.email=qa@example.test commit -q --allow-empty -m one
printf '[url "%s"]\n\tinsteadOf = git@github.com:tester/app.git\n[protocol "file"]\n\tallow = always\n' "$GH/remote.git" > "$GH/gitconfig"
SHELL_BIN=/bin/bash; [ -x "$SHELL_BIN" ] || SHELL_BIN=bash
OUT=$(cd "$GH/work" && PATH="$GH/bin:$PATH" GIT_CONFIG_GLOBAL="$GH/gitconfig" CALIGRAFY_NO_BROWSER=1 "$SHELL_BIN" "$ROOT/claude-plugin/skills/ship/scripts/github.sh" publish app 2>&1)
case "$OUT" in *"PROTOCOL ssh CREATED existing"*) ok "github.sh publish over SSH, with $SHELL_BIN" ;; *) ko "github.sh publish over SSH" "$OUT" ;; esac
git -C "$GH/work" -c user.name=qa -c user.email=qa@example.test commit -q --allow-empty -m two
OUT=$(cd "$GH/work" && PATH="$GH/bin:$PATH" GIT_CONFIG_GLOBAL="$GH/gitconfig" "$SHELL_BIN" "$ROOT/claude-plugin/skills/ship/scripts/github.sh" push 2>&1)
if [ "$(git -C "$GH/remote.git" rev-list --all --count)" = 2 ]; then ok "github.sh push over SSH, with $SHELL_BIN"; else ko "github.sh push over SSH" "$OUT"; fi

echo
echo "$PASS passed, $FAIL failed"
[ "$FAIL" = 0 ]
