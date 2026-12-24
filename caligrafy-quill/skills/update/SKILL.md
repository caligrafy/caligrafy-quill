---
name: update
description: Update a Caligrafy Quill project to the latest release (or a given one) and apply every change - php caligrafer.php update replaces the framework, the release files the project never changed, merges composer.json, .gitignore and the new .env settings, runs upgrade --apply; then Claude merges each .caligrafy-new file into the project's own version and checks the project.
when_to_use: The user asks to update, upgrade or bring a Caligrafy project to the latest version or to a given version ("upgrade to 2.9.0", "update caligrafy", "get the latest framework"), or php caligrafer.php version is behind the latest release.
argument-hint: "[version]"
metadata:
  internal: true
---

# Update a Caligrafy project

Target: `$ARGUMENTS` (a version such as `2.9.0`; empty means the latest release). Read
[18-caligrafer.md](../caligrafy/reference/18-caligrafer.md) (`update`, `upgrade`) and G94 in
[gotchas.md](../caligrafy/reference/gotchas.md). Run `php caligrafer.php` on this computer when PHP 8.3+ is here, else
in the Docker server (`docker compose exec -T dev-box php caligrafer.php ...`).

## 1. Before

```bash
php caligrafer.php version
git status --short
```
+ Uncommitted changes: commit them first with the user's OK (a clear message), so the update is one reviewable change.
  Never pass `--yes` to skip that check without the user's OK.
+ **Before 2.9.0** the project has no `update` command. Get it once (G94):
  ```bash
  curl -fsSL https://raw.githubusercontent.com/caligrafy/caligrafy-quill/master/framework/core/Updater.php -o framework/core/Updater.php
  ```
  and in the steps below replace `php caligrafer.php update [--check]` with
  `php -r "require 'framework/core/Updater.php'; exit((new Caligrafy\Updater('.'))->run(<'version' or null>, <true for --check>));"`.

## 2. See, then apply

Since 2.10.0 `php caligrafer.php upgrade` checks for a newer release too and then does what `update` does
(`upgrade --apply` = `update`); `update` also takes a version. Use either.

```bash
php caligrafer.php update --check [version]
php caligrafer.php update [version]
```
Show the user the check in a few lines (what is replaced, added, kept, the `.caligrafy-new` files, the new settings and
packages), then apply it: the user asked for the update. Run it whole, never through `| tail` (G89): it exits 1 when
something did not finish, and its last lines run `upgrade --apply` for `application/`. `composer update` runs for
new or changed packages; in Docker without Composer in the container, run it as the output says.

## 3. Merge every `.caligrafy-new`

```bash
find . -name '*.caligrafy-new' -not -path './vendor/*' -not -path './backups/*'
```
For each one: `diff <file> <file>.caligrafy-new`. Keep the project's own changes and take the release's: a new block, a
fixed line, a new setting. Write the merged result into `<file>` and delete the `.caligrafy-new`. When the two
cannot be combined (the project rewrote the same lines), keep the project's version, apply the release's fix by hand
if it is a fix, and tell the user what you chose. Views and controllers under `application/` follow the same rule
(written by `upgrade`). Never edit `framework/`: it is the release's.

## 4. Check

```bash
php caligrafer.php version
php caligrafer.php doctor
php caligrafer.php doctor --only packages   # 2.35.0+: libraries with security advisories (G193)
php caligrafer.php check                    # 2.37.0+: the framework's rules in the project's own code (G196)
php caligrafer.php upgrade --local  # should report nothing outdated in application/
php caligrafer.php platform install # the framework tables of the new release (2.18.0: jobs, cache, migrations; 2.23.0: Snap); safe to run again
```
+ 2.42.1: nothing to change; the plugin is 1.54.1. A page that wrote its own words for `Notify.guide({ text })`
  can add the new keys (`more`, `other`, `webapp`, `inapp`, `copy`, `copied`).
+ 2.42.0: the plugin is 1.54.0. `php caligrafer.php check` may warn `manifest-missing` on a layout of the project's own:
  add `!= manifest_link()` to its head (G208). A page that shows its own message when `Notify.enable()` returns
  `install-needed`, or disables its alerts button then, lets the new iPhone steps show instead (`Notify.guide()`).
+ 2.41.1: nothing to change; the plugin is 1.53.1. Emails are UTF-8 (curly quotes, accents and Arabic arrive as
  written), and `Notify::html()` also takes the button as `['label' => ..., 'url' => ...]` (G207).
+ 2.41.0: nothing to change; the plugin is 1.53.0. An app reached at several subdomains (example.com and
  shop.example.com) shares one sign-in with `SESSION_DOMAIN=<domain>` and a new `SESSION_NAME` (G206).
+ 2.38.2: nothing to change in the project's code; the plugin is 1.50.2 (free access on the marketplace, G172).
+ 2.39.0: nothing to change for a project with `Auth::authentication`; the plugin is 1.51.0. A site that keeps a copy of another site's accounts (a `users` row per account and a link table) can move to `Auth::accounts` (G200): ask the owner first, since it drops that table.
+ 2.39.1: nothing to change; the plugin is 1.51.1. With `Auth::accounts`, `update` lists the users files as `held` and adds none of them.
+ 2.39.2: nothing to change; the plugin is 1.51.2. A project on `Auth::accounts` whose check calls code that asks `authorized()` no longer loops.
+ 2.38.1: nothing to change in the project's code; the plugin is 1.50.1, and the update turns off the plugin added from
  GitHub for the whole computer in the project's `.claude/settings.json` (`caligrafy-quill@caligrafy: false`), so only the
  project's own copy runs.
+ 2.38.0: nothing to change in the project's code; the plugin is 1.50.0 (restart `claude` in the folder to load it).
  Public pages from memory (`cache` with `ASYNC=on`, G198) are optional and off: offer them, never turn them on unasked. A
  project that already has `ASYNC=on` needs `ASYNC_CAPABILITIES=on` to keep running capabilities there (G199) and
  `composer require workerman/workerman:^5.2.4`. A project whose own `docker/Dockerfile` was kept needs `mbstring` (gone from the PHP 8.6 image, G44) and `pcntl` in its
  extensions to run `async start` locally.
+ 2.37.4: nothing to change in the project's code; the plugin is 1.49.4 (restart `claude` in the folder to load it).
+ 2.37.3: nothing to change in the project's code; the plugin is 1.49.3 (restart `claude` in the folder to load it).
+ 2.37.2: nothing to change in the project's code; the plugin is 1.49.2 (restart `claude` in the folder to load it).
+ 2.37.1: nothing to change. In production an error now shows its message only when it is the framework's or a
  `ServiceError` (G197): a page that relied on an exception's text reaching visitors refuses with `ServiceError` instead.
+ 2.37.0: `php caligrafer.php check` reads the project's own code for the framework's rules and lists what to fix
  (G196). Run it after the update and fix its errors; its warnings (N+1 loops, `paginate()` without a page, new
  controllers) are worth fixing when the user agrees. The project gets `.agents/skills`, `.cursor/rules`, `GEMINI.md` and
  `.github/copilot-instructions.md` for other coding agents. An update from a release before 2.37.0 runs the project's
  old updater, which leaves out `.github/copilot-instructions.md`; when it is missing, take it from the release:
  `curl -fsSL https://raw.githubusercontent.com/caligrafy/caligrafy-quill/v2.37.0/.github/copilot-instructions.md -o .github/copilot-instructions.md`.
+ 2.36.2: a client app made with `php caligrafer.php app` before 2.36.2 imports `public/js/capabilities.js` without the
  import map, so a browser can run an old copy after a release (G190). `grep -l "public/js/capabilities.js"
  public/*/scripts/*.js public/*/index.php` lists them; each `public/<app>/index.php` without `importmap()` gets
  `<?php echo importmap(); ?>` after its `<title>` (`update` never touches `public/<app>/`).
+ 2.36.0+: public forms can refuse programs (`Caligrafy\Human`, G194). Nothing changes until the project opts in, so
  offer it, never do it unasked, when the app has public forms that send email or create accounts: `'human' => true`
  in `Route::auth` (an untouched `Auth/register.pug` gets `=human()` from the update; a customized one gets a
  `register.pug.caligrafy-new`: merge its `=human()` line, or every sign-up is refused), `human: true` in the
  `#[Capability]` of each public form that sends email (password reset, waitlist, invitation) with `=human()` next to
  `=csrf()` in its form, and `Human::once()` around the email it sends. Online, Cloudflare Turnstile
  (`TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY` in `.env` or the app's settings) is the only layer that stops browsers
  driven by programs. Check: the sign-up page from a fresh session, after a few seconds, still signs up.
+ 2.35.2+: an app in `public/<app>` keeps the `package-lock.json` it was created with. For each one with a lock,
  run `npm audit` in its folder and, when it reports advisories, `npm update` (no major version), then build it again
  and commit the lock.
+ 2.35.1+: `docker/Dockerfile` puts composer in the dev server, so `doctor` can run `composer audit` there. An existing
  dev server gets it only once rebuilt: `docker compose up -d --build dev-box` (the data stays in the MySQL volume).
  Until then the Packages line is a SKIP inside Docker (`composer is not installed here`).
+ 2.35.0+: `doctor`'s Packages line must be OK. A WARN names the libraries with advisories, which `update` leaves as
  they are when the release does not change them (G193): run the `composer update ... --with-dependencies` it gives,
  check the pages that use them, commit `composer.lock`. Without 2.35.0, run `composer audit` instead.
+ 2.34.3: `update` raises `phpmailer/phpmailer` to `^7.4` and runs `composer update phpmailer/phpmailer` itself.
  Commit `composer.json` and `composer.lock`. `Caligrafy\Mail` works as before.
+ 2.34.0-2.34.1: saved cards in `Caligrafy\Payment` (G191). A `createCheckout()` with `$paymentType` failed on 2.34.0
  and works from 2.34.1. Code that charges a saved card handles `requires_action` and sends an idempotency key.
+ 2.33.0-2.33.1: a project's own layout (`application/views/**/layout.pug` or its own master) adds `!= importmap()` in
  its head, before any `script(type='module')`, or a release can stop its pages (G190). A page with its own
  `script(type='importmap')` moves its entries into `!= importmap([...])` and removes that script.
+ 2.32.0: `Notify::user()` returns `inbox` beside `push`, `email` and `skipped` (G189). Code or tests comparing the
  whole result read the keys they need, and test messages send `'inbox' => false`. `platform install` adds
  `caligrafy_inbox`.
+ 2.30.0: `MAIL_RATE_PER_HOUR` (empty means no limit). When it is set, `sendMail()` returns `false` over the limit
  and nothing is sent later: a password reset or another email that matters tells the person to try again (G187).
+ 2.28.1: a `.env` made from the 2.28.0 template can hold `APP_LOCALE` twice: keep one line, `APP_LOCALE=en`. A
  value with a region (`en_US`) is read as its language.
+ 2.28.0: a project made earlier keeps its own `site.pug`: change `html(lang="en")` to
  `html(lang=locale(), dir=lang_dir())` there and in any other master (G185). Nothing else changes without
  `APP_LOCALES`.
+ 2.27.0: `platform install` adds `caligrafy_push_devices` and `caligrafy_mobile_codes` (online the deploy step does
  it). Nothing changes without `Route::mobile`.
+ 2.26.2: two apps on one host sign each other out: give each its own `SESSION_NAME` (G173). `doctor` warns about a
  `UA-` `GOOGLE_ANALYTICS_ID`, and the Google tag prints only with `APP_ENV=production` (G174).
+ 2.26.0: open the main pages in development. `[ERROR 2004] Lazy loading prevented` means a relation read in a loop:
  add `with('<relation>')` to the query (G165), with `STRICT_RELATIONS=false` meanwhile. A write capability without
  a scope needs a token with the scope named after it (G164): give it `scope: '<resource>:write'` (`doctor` lists
  them). The SDKs are optional (G166): `update` keeps the packages the project had, and when `doctor` reports a
  feature used without its SDK (Optional SDK), run `php caligrafer.php add <feature>` and commit `composer.json` and
  `composer.lock`. `doctor` also checks the production image's PHP processes and MySQL connections.
+ 2.24.0: `server start` and `quickstart` print the ports Docker really published (G78, G160). Nothing to change.
+ 2.18.0+: `doctor`'s Framework tables line must be OK (else `platform install`). If `tests/.gitignore` holds `*`
  (projects made before 2.18.0; `update` never touches `tests/`), replace it with the line
  `# Your tests: php caligrafer.php test (make <Name> writes one). Never served: the production image leaves tests/ out.`
  so that git keeps the tests. When `tests/` has tests: `php caligrafer.php test`. When `application/migrations` has
  files: `php caligrafer.php migrate status`. Classes now load when used (G118): open the pages; a page that breaks
  because a file relied on another being loaded first gets a direct reference to the class (`CLASS_MAP=false` restores
  the old loader meanwhile).
+ 2.19.0+ (no new tables: `platform install` changes nothing): sessions start only when used, so check the sign-in
  flows (sign in, sign out, sign up, a page that needs someone) and each page with a form from a fresh session (`curl`
  without a cookie, or a private window): the post must not be refused with 3000. Code that reads `$_SESSION['token']`
  on a GET reads `session('token')` instead. `grep -rn "function find(" application/models`: a model with its own
  `find()` keeps it for `$book->find()`, but `Book::find()` fails (G122); `method_exists($m, 'find')` is now false.
  Pug errors show their line only with `APP_DEBUG=true` (set it locally). `.env.php` is in `.gitignore`; production
  needs nothing (the deploy step runs `env cache`); an own server without the image runs `php caligrafer.php env cache`
  after each `.env` change. Escape hatches, to name only when something breaks: `SESSION_LAZY=false`,
  `VIEW_OPTIMIZER=false`. Moving controllers to `Route::form` / `Route::auth` / `Route::webhook` / `Route::action` is optional: offer
  it, never do it unasked (08-controllers.md shows how).
+ 2.23.0: Snap Cards and the assistant, off until `Route::snap();` is added (nothing to change otherwise). `composer
  install` brings the `anthropic-ai/sdk` package of the 2.23 `composer.json`; since 2.26.0 it is optional and
  `php caligrafer.php add snap` adds it (G156, G166) and `platform install` the
  `caligrafy_snap_*` tables (G153). Offer, never do unasked, to turn it on with the `assistant` skill. A file with
  top-level code that was deleted no longer stops every request (G159).
+ 2.21.6: in a client app made earlier, load `app.js` with a version: `APP_SERVICE_ROOT.'app.js?v='.@filemtime(PUBLIC_PATH.'js/services/app.js')`.
+ 2.21.5: `loadVue()` versions a client app's scripts. Nothing to change.
+ 2.21.3: a face sign-in without a liveness check must not change the face or add a passkey: check `AuthRoutes::signedInBy()` (G146), and record the sign-in with `AuthRoutes::signIn($user, null, 'face')`.
+ 2.21.2: on a `GET`, a route variable now wins over the query string in `Route::action` and `Route::capability`.
+ 2.21.1: a JSON call to `Route::action` needs the page's `X-CSRF-Token` or a token granting `*`, signed in or not. Nothing to
  change when pages send `apiHeaders()`.
+ 2.20.0-2.21.0: nothing to change. New: `Route::page` `visitorsOnly`, `comeBack`, `query`; `Route::form` `visitorsOnly`, `same`,
  `accepted`, `inputs`, `signsIn`; `Route::redirect` `keepQuery`; `Route::auth` `?return=`; `Route::action`, `webOnly: true`,
  `Route::bots()`. Existing controllers keep working.
+ 2.19.1+: `upgrade --apply` must replace `application/views/Client/app.pug` (its `env.request` no longer carries the
  session cookie or the `Authorization` header, G136); a customized copy gets `app.pug.caligrafy-new`: merge its
  `'request' => request()->forClient()` line. Check that the root `.htaccess` denies `backups` and `.gitignore` has
  `/.env.*` + `!/.env.example` (G34; `update` adds the new `.gitignore` lines). Vite SPAs made with `caligrafer create`
  before 2.19.1 are the project's code (`update` never touches `public/<name>/`): offer, never do unasked, to move
  them to the 2.19.1 template's session calls (`src/common/app.js` `apiHeaders()`, no `VITE_API_KEY`),
  `createWebHashHistory()`, `base: './'` and a committed `dist/` (G22, G50). A `Route::webhook` capability without
  the `actorType()` guard (G137), `select()` lists without `->arrays()` (G138), `word_count,min,...` rules (G139) and
  validators added in `config.php` (G141) are worth a look with the `caligrafy-reviewer` agent.
+ The release notes of every version passed (`https://github.com/caligrafy/caligrafy-quill/wiki/Release-notes:-<version>`):
  do what they ask of projects (for example 2.7.0: client apps call their routes with `apiHeaders()`; `doctor` lists
  the scripts that still send the key).
+ The plugin: `doctor`'s "Claude Code plugin" line must be OK. Claude Code runs its own copy of the plugin (G103):
  when the update ran in Docker, or `doctor` says "Claude Code runs caligrafy-quill X, this project has Y", run
  `php caligrafer.php plugin` on this computer (not in Docker). Then tell the user to restart `claude` in the folder: the
  new skills of this session are only there after a restart.
+ Open the main pages (or curl them) and try one capability (`php caligrafer.php call <name> ...`).
+ Commit with the user's OK: "Caligrafy Quill <from> to <to>". The backups are in `backups/` (git-ignored).
+ Online: redeploy (`php caligrafer.php cloud deploy <name>`, or the ship skill).

Report: from and to, what was replaced, what you merged and how, the settings added, anything left for the user.
