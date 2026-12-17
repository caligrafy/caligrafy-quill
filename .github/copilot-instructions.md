<!-- Written by the Caligrafy Quill release from AGENTS.md and claude-plugin/ (qa/build-agent-files.php in the framework repository): change those, not this file. -->

# Caligrafy Quill

This is a Caligrafy Quill project, a PHP framework that bridges the server and the client: each feature is written once
in PHP as a capability and served to pages, REST, a JS client, phones and AI agents over MCP. `AGENTS.md` explains it,
and `.agents/skills/caligrafy-quill*` hold the knowledge and the procedures (a new resource, a capability, shipping).
After you change code, run `php caligrafer.php check` and `php caligrafer.php test`.

## Rules

- Only capabilities touch models. Pages use `Route::page` (with `data` from capabilities), forms `Route::form`, sign-in `Route::auth` (2.19.0+), webhooks `Route::webhook`, exports `Route::download`, and anything else `Route::action` on a `webOnly: true` capability (2.21.0). Write no new controller (existing ones call `$this->call()`), never a model in a controller, a route or a view, and never data work in a closure route.
- Use the query builder or bound queries only (`?` placeholders and `'bindings'`). Never concatenate request data into SQL, and load related rows with `with()`, never a query per row.
- Every new page extends `../default/master/site` and uses the page components of `public/css/layout.css` (`section.cq-hero.cq-hero--page`,
  `section.cq-band`, `.cq-field`, `ul.cq-rows`, `.cq-tiles`), and every client app uses the same classes. See `ui-guidelines.md`, and check it at desktop and phone width. In Pug, strings join with `.`, never `+`.
- A JSON call to `Route::action` needs the page's `X-CSRF-Token` or an API token that grants `*`, signed in or not (2.21.1). A route variable wins over the query string (2.21.2).
- To sign in with an email, keep the lower-cased address in the `username` column (wiki `9.1-Authentication#emailsignin`). A session opened with a face alone must not change how the account signs in (`AuthRoutes::signedInBy()`, 2.21.3).
- Another look is a design style (`DESIGN_STYLE` in `.env`, `php caligrafer.php design`). Restyle only in
  `public/css/designs/<name>.css`, written from its `DESIGN.md` (`framework/design/`, or the project's own in
  `application/design/<name>/`). Never edit `tokens.css`, `theme.css`, `styles.css` or the views for it, so that an
  empty `DESIGN_STYLE` gives the Caligrafy look back.
- Never put an API key or a personal access token in a page, a `VITE_` variable or a bundle. Browser clients use the
  session through the generated JS client, and programs and agents use tokens (`php caligrafer.php token create`).
- Never print or commit secrets from `.env`. `php caligrafer.php initialize --yes` deletes `.git` (since 2.9.2 it keeps it without `--yes`), so ask before running it.
- "Describe it. Approve it. Ship it." turns an idea into a complete app in three steps. Describe it (start, data,
  capabilities), approve it (experiences, people and trust, checks; the user approves the plan once), and ship it
  (online). Claude Code users run `/caligrafy-quill:idea`.
- Putting it online (2.4.0+) uses the root `Dockerfile`, the production image, which runs `php caligrafer.php deploy` at
  start (new or changed `create_db.sql`, so keep them safe to run again, then the pending migrations). `php caligrafer.php cloud` deploys to
  `https://<name>.caligrafy.com`. The user approves `cloud login` (2.7.0+) in the browser page it opens, so never
  handle the token. Claude Code users run `/caligrafy-quill:ship`.
- Pages call their own JSON routes with the session, through `apiHeaders()` (`X-CSRF-Token`) or the JS client, never the
  legacy API key, which is off online (`LEGACY_API_KEY=false` on Caligrafy Cloud).
- To move a project to a newer release, run `php caligrafer.php update --check`, then `update` (2.9.0+, which updates the framework, untouched
  release files, merged settings and runs `upgrade --apply`), and merge each `<file>.caligrafy-new` into the project's version.
- A change to a table that already has data is a migration (2.18.0+). Run `php caligrafer.php migrate make <name>`, then
  `migrate`, and never edit a migration that ran. Slow work goes through `Caligrafy\Queue::push()` (a `queue_work` job in
  `application/config/schedule.php` runs it), and what a capability uses comes through its constructor (`Caligrafy\Container`).
- A public form that sends email or creates accounts (sign-up, password reset, a waitlist) is declared `human: true` in its `#[Capability]`, with `=human()` next to `=csrf()` in its form, and the sign-up page uses `Route::auth(['human' => true])` (2.36.0+). Send one email per address per window with `Caligrafy\Human::once()`. Otherwise bots use the form to email strangers. Online, `TURNSTILE_SITE_KEY` and `TURNSTILE_SECRET_KEY` add Cloudflare Turnstile, the only check that stops browsers driven by programs (G194).
- Optional SDKs (2.26.0+) are added to the project before their code: `php caligrafer.php add <payments|ai|push|passkeys|snap|async|facedetect>`, then commit `composer.json` and `composer.lock`. A class used without its SDK throws `FeatureMissing`, which names the command.
- A project's own layout prints `!= importmap()` in its head, before any `script(type='module')` (2.33.0+, G190).
- An app in several languages (2.28.0+) lists them in `APP_LOCALES`, keeps its text in `application/lang/<code>.json` and prints it with `t()`, and its layout opens with `html(lang=locale(), dir=lang_dir())` so Arabic reads right to left.
- Alerts are one call, `Caligrafy\Notify::user($userId, [...])`, which reaches browsers, phones, email and the in-app inbox (`Route::notifications()`).
- Sessions start only when used (2.19.0+). Read the CSRF token with `session('token')`, and every form carries `=csrf()`. `.env.php` (compiled by `php caligrafer.php env cache` and the deploy step) is never committed.
- After changing code, run `php caligrafer.php check` (2.37.0+, read-only: the rules of this file read from the code,
  each finding with its gotcha, `file:line` and fix, `--json` for agents) and fix every error. Run `php -l <file>` on
  changed PHP, the app's tests with `php caligrafer.php test` (`tests/`, `Caligrafy\Testing\TestCase`), and check the
  project with `php caligrafer.php doctor` (read-only; since 2.35.0 it also audits the libraries of `composer.lock`).
- Framework changes need the QA suite, `vendor/bin/phpunit` and `./qa/run.sh` (see `CONTRIBUTING.md`).
