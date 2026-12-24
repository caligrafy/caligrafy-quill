# Caligrafy Quill instructions for AI coding agents

Caligrafy Quill is an open-source PHP framework that bridges the server and the client. You write each feature once in
PHP as a capability, and the framework serves it to Pug pages, to JavaScript and Vue code through a generated client,
to iOS and Android apps, to a REST API and to AI agents over MCP.

This file is for any coding agent (Cursor, Codex, Copilot, Gemini CLI, Claude Code...). Claude Code also gets the
`caligrafy-quill` plugin from `.claude/settings.json`. The other agents get the same knowledge as Agent Skills in
`.agents/skills/caligrafy-quill*` (Codex, Cursor and Copilot read that folder), and their own files point here:
`.cursor/rules/caligrafy.mdc`, `.github/copilot-instructions.md` and `GEMINI.md`.

## What this project is
A Caligrafy Quill PHP MVC project (PHP 8.3+, MySQL via PDO, Pug views, GUMP validation, Vue 3 client apps).
Your code goes in `application/` (routes in `application/config/routing/web.php`, services, models, Pug views) and `public/<app>/` (client apps). `framework/` is the framework itself, so change it only when asked.

## Read before writing code
- `claude-plugin/skills/caligrafy/SKILL.md` is the index of the framework knowledge and the workflow rules.
- `claude-plugin/skills/caligrafy/reference/api-reference.md` has the exact signatures, verified against the source.
- `claude-plugin/skills/caligrafy/reference/gotchas.md` lists the verified pitfalls G1-G207 (read the relevant ones).
- `claude-plugin/skills/caligrafy/reference/13-build-once-services-capabilities-mcp.md` covers capabilities, tokens and MCP.
- `claude-plugin/skills/caligrafy/reference/ui-guidelines.md` says how every new page and client app looks (page components).
- `ARCHITECTURE.md` explains how a request runs and the build-once design.
- `claude-plugin/skills/caligrafy/reference/59-snap-cards-and-the-assistant.md` covers Snap Cards and the assistant (`Route::snap()`).
- Step-by-step procedures are in `claude-plugin/skills/<idea | new-resource | new-capability | new-app | assistant | mobile | server | db | design | ship | deploy | update | marketplace>/SKILL.md`.

## Build once, experience everywhere
A project that was never set up starts with `.bin/caligrafer quickstart` (database, framework tables, `/capabilities`
and `/mcp`; `--example` adds the Tasks example). It asks before `initialize` deletes `.git`.

A feature that more than one channel needs (Pug pages, a Vue app, a REST API, AI agents) is a **capability**.
`php caligrafer.php service <Folder>/<Name> --scope <resource:action>` creates a `Caligrafy\Service` with
`#[Capability]` in `application/services/`. Declare every input in `$rules`, return data from `handle()` and refuse with
`ServiceError`. Never render, redirect, print or read the session there. Read data with the query builder
(`Book::where(...)->with('author')->paginate(20, $input['page'] ?? 1)`, `Database::table()`, 2.19.0+). Expose it with
`Route::page` (pages), `Route::form` (form posts), `Route::download` (CSV/JSON exports), `Route::webhook` (a
service's events), `Route::action` with a `webOnly: true` capability for custom HTTP (2.21.0, no controller),
`Route::capability()` (REST), `Route::capabilities()` + `php caligrafer.php client` (Vue apps), `Route::mobile()` +
`php caligrafer.php mobile <name>` (iOS and Android apps that sign in through the site, 2.27.0+), `Route::mcp()`
(agents) and `Route::snap()` (2.23.0+, every capability as a card and an assistant that answers with them; `php caligrafer.php snap`
checks it). `php caligrafer.php capabilities` lists them.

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

## Working on the framework itself
This applies only in the framework repository (`github.com/caligrafy/caligrafy-quill`, no `application/` folder), never in a project.
- `CONTRIBUTING.md` has the setup, with `composer install`, `vendor/bin/phpunit` (unit tests) and `./qa/run.sh` (the whole QA
  suite, with Docker; `QA_WIKI=../caligrafy-quill.wiki` also checks the wiki).
- A change reaches the plugin, the README, the wiki, the version and the changelog, and `.claude/skills/caligrafy-contributor/SKILL.md`
  lists every step. `framework/settings/application` is the template that `initialize` copies to `application/`.
- `llms.txt` (written by hand), `llms-medium.txt` and `llms-full.txt` (`php qa/build-llms-full.php ../caligrafy-quill.wiki`) describe the
  framework to agents, and `context7.json` tells Context7 what to index. `initialize` removes them from a project.
- `php qa/build-agent-files.php` writes `.agents/skills/`, `.cursor/rules/caligrafy.mdc`, `.github/copilot-instructions.md`
  and `GEMINI.md` from this file's rules and the plugin's skills (`--check` in QA). Never edit those by hand.
