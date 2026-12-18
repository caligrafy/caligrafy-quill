---
name: caligrafy
description: "Expert knowledge of the Caligrafy Quill PHP MVC framework (Caligrafy\\Controller, Caligrafy\\Model, Route, Request, Auth, Pug/Phug views, GUMP validation, caligrafer CLI, Docker dev server, Vue client apps, Stripe/Coinbase payments, OpenAI/Groq/Watson AI, open models (Llama) through Together, Fireworks, OpenRouter or Ollama, FaceDetect, ML, and the build-once layer: services and capabilities served to web pages, REST, the JS client and AI agents over MCP, with personal access tokens and an audit log, the query builder (Database::table, Book::where), the declarative routes (Route::form, Route::auth, Route::webhook, Route::download, Route::action with web-only capabilities and Caligrafy\\Web), Snap Cards and the assistant (Route::snap(): every capability as a card, an assistant that answers with them), and the page components every new UI is built with). Use whenever code touches a Caligrafy Quill project - application/config/routing/web.php, application/controllers, application/models, application/views/*.pug, public/<app>/, .env, caligrafer.php or .bin/caligrafer."
when_to_use: The working directory contains caligrafer.php, framework/core/Controller.php or application/config/routing/web.php; the user mentions Caligrafy, Quill, caligrafer, Phug/pug views, Caligrafy Vue apps, FaceDetect or MlCore; or asks to add routes, controllers, models, REST APIs, capabilities, MCP tools for agents, tokens, auth, payments, AI features, an assistant or Snap Cards, or to debug [ERROR 1001/1004/2003/3000] messages.
metadata:
  internal: true
---

> Directory edition of the Caligrafy Quill plugin. Every Caligrafy project carries the full plugin in `claude-plugin/`: the files named below by a `claude-plugin/` path are read there, in the project. This edition never fetches instructions from a server.

# Caligrafy Quill

Caligrafy Quill is "Describe it. Approve it. Ship it.": an idea turned into a complete app, built once and experienced everywhere. It is a PHP MVC framework (PHP >= 8.3, MySQL via PDO) with Pug templates (Phug), GUMP validation,
a REST API built into every route, and Vue 3 client apps. It covers the whole way from zero to one in one project:
start (`quickstart`), data, capabilities written once, every experience (pages, Vue apps, iOS and Android apps, REST, MCP agents),
people and trust, ship (tests, `doctor`, review), online (`Dockerfile`, `caligrafer cloud deploy`). When a user
describes an idea, take it along these steps (the `idea` skill does all of them); when a feature works locally, the next step is the `deploy` skill. This skill is an index: read the reference file
for the topic before writing code, and check `claude-plugin/skills/caligrafy/reference/gotchas.md` whenever behavior surprises you.
Signatures in `claude-plugin/skills/caligrafy/reference/api-reference.md` are copied from the source and win over the wiki.

## Reference map

| Topic | Read |
| - | - |
| **Start here**: set up a project in one command (`.bin/caligrafer quickstart`), the ideas, a complete first feature | `claude-plugin/skills/caligrafy/reference/15-quickstart.md`, `claude-plugin/skills/caligrafy/reference/16-how-caligrafy-works.md`, `claude-plugin/skills/caligrafy/reference/17-your-first-capability.md` |
| Learning Caligrafy from zero (a user asks for a tutorial or course): the Caligrafy course builds Bookshelf capabilities first in 18 lessons, up to putting it online and in the app stores (lesson 18: its iOS and Android app), each with a manual track and a With Claude track (point the user to it; its lessons match these docs) | https://github.com/caligrafy/caligrafy-quill-course/wiki |
| Every Caligrafer command for a user (what it does, options, examples): quickstart, initialize, server, service, client, apps, sql, token, mcp, audit, doctor, check, upgrade, deploy, cloud | `claude-plugin/skills/caligrafy/reference/18-caligrafer.md` (exact behavior: the CLI table of api-reference.md) |
| Exact class/helper signatures, lifecycle, CLI, Docker | `claude-plugin/skills/caligrafy/reference/api-reference.md` |
| Verified pitfalls and wiki errata (G1-G197) | `claude-plugin/skills/caligrafy/reference/gotchas.md` |
| An error code or message (`[ERROR 1004]`, `This needs the scope`, `Lazy loading prevented`, `FeatureMissing`): its cause and its fix | `claude-plugin/skills/caligrafy/reference/65-errors.md` |
| Overview / README | `claude-plugin/skills/caligrafy/reference/00-home-overview.md` |
| Install, MVC concepts, naming conventions, file structure, caligrafer | `claude-plugin/skills/caligrafy/reference/01-getting-started.md` |
| Routes, params, `Route::page` options, method spoofing | `claude-plugin/skills/caligrafy/reference/02-routing.md` |
| Request object | `claude-plugin/skills/caligrafy/reference/03-request.md` |
| Database activation, SQL schemas, models, CRUD | `claude-plugin/skills/caligrafy/reference/04-models.md` |
| hasOne / hasMany / belongsToMany, pivots | `claude-plugin/skills/caligrafy/reference/05-relationships.md` |
| GUMP validators and filters, check/validate/filter | `claude-plugin/skills/caligrafy/reference/06-validation.md` |
| Pug views | `claude-plugin/skills/caligrafy/reference/07-views.md` |
| Existing controllers, moving one to `Route::action`, associate(), built-in CRUD | `claude-plugin/skills/caligrafy/reference/08-controllers.md` |
| Helpers, HTML forms, CSRF, REST API + Postman | `claude-plugin/skills/caligrafy/reference/09-helpers-forms-rest-api.md` |
| Authentication module | `claude-plugin/skills/caligrafy/reference/09.1-authentication.md` |
| Production checklist, server-file protection, upgrading old projects, behavior changes | `claude-plugin/skills/caligrafy/reference/09.5-security-and-upgrading.md` |
| Build once: services, `#[Capability]`, REST (`Route::capability`), the JS client, personal access tokens, MCP for agents, audit log, design tokens | `claude-plugin/skills/caligrafy/reference/13-build-once-services-capabilities-mcp.md`, `claude-plugin/skills/caligrafy/reference/api-reference.md` (Build once section), G50-G58 |
| Phone and tablet apps (2.27.0): `php caligrafer.php mobile <name>` (iOS and Android with Capacitor), `Route::mobile` (signing in through the site, a token, CORS), push to phones through `Notify`, store builds (fastlane, GitHub Actions); the `mobile` skill does it all | `claude-plugin/skills/caligrafy/reference/09.9.7-phone-and-tablet-apps.md`, `claude-plugin/skills/caligrafy/reference/api-reference.md` (Phone and tablet apps, Notify), G175-G183, G188 (the consent page in the site's look), the `mobile` skill |
| Languages (2.28.0): `APP_LOCALES`, `application/lang/<code>.json`, `t()`, `lang_dir()`, right to left, form messages per language, `Lang::money()` | `claude-plugin/skills/caligrafy/reference/09.9.8-languages.md`, G184-G185 |
| This Claude Code plugin (commands, agent, install) | `claude-plugin/skills/caligrafy/reference/10-claude-code-plugin.md` |
| Upgrading a project to 2.1 (build once): checklist, what is new, behavior changes, the legacy API key | `claude-plugin/skills/caligrafy/reference/14-release-notes-2.1.0.md` |
| **A user describes an application to build** (an idea, "build me an app that..."): describe it, approve it, ship it with the `idea` skill (the Quickstart with Claude) | `claude-plugin/skills/caligrafy/reference/22-quickstart-with-claude.md`, the `idea` skill |
| **Putting a project online**: the production `Dockerfile`, `caligrafer deploy` (database at every start), Caligrafy Cloud (`caligrafer cloud`, https://<name>.caligrafy.com, trial and credits), own server (Coolify, Docker); use the `deploy` skill | `claude-plugin/skills/caligrafy/reference/20-putting-it-online.md`, G67-G73 |
| What 2.4.0 changed: production image, `deploy`, `cloud`, sessions volume, the sign-in look of the page components, upgrading from 2.3.0 | `claude-plugin/skills/caligrafy/reference/21-release-notes-2.4.0.md` |
| What 2.3.0 changed: `caligrafer call`, the upgrade reports and `--keep`, doctor warnings, fixed templates, one time zone, upgrading from 2.2.0 | `claude-plugin/skills/caligrafy/reference/19-release-notes-2.3.0.md` |
| Every change of October 2026: upgrade checklist for existing projects, what can break, `.env` settings | `claude-plugin/skills/caligrafy/reference/11-release-notes-october-2026.md` |
| How the framework itself is built: the request lifecycle, `Capabilities::call`, the `Context` (actors, scopes, levels), each experience's adapter, the design decisions | `ARCHITECTURE.md` at the root of the framework (and of every project) |
| Changing the framework itself: QA suite phases, PHPUnit tests in `qa/unit`, mocks, adding a test, release process | `claude-plugin/skills/caligrafy/reference/12-testing-caligrafy.md` |
| Stripe and Coinbase payments, saved cards charged later (2.34.0) and Stripe Connect transfers (2.29.0) | `claude-plugin/skills/caligrafy/reference/09.2-stripe-crypto-payment.md`, `claude-plugin/skills/caligrafy/reference/api-reference.md`, G191 |
| Metadata, rich cards, SEO, analytics | `claude-plugin/skills/caligrafy/reference/09.3-metadata-rich-cards.md`, `claude-plugin/skills/caligrafy/reference/09.4-search-referencing-analytics.md` |
| Vue as a library (`caligrafer app`): setup, flow, structure, routes, requests, forms, validation, components | 09.7.0 (`claude-plugin/skills/caligrafy/reference/09.7.0-vue-as-library-setup.md`), 09.7 (`claude-plugin/skills/caligrafy/reference/09.7-vue-flow-of-information.md`), 09.7.1 (`claude-plugin/skills/caligrafy/reference/09.7.1-vue-structure.md`), 09.7.2 (`claude-plugin/skills/caligrafy/reference/09.7.2-vue-routes.md`), 09.7.3 (`claude-plugin/skills/caligrafy/reference/09.7.3-vue-requests.md`), 09.7.4 (`claude-plugin/skills/caligrafy/reference/09.7.4-vue-forms.md`), 09.7.5 (`claude-plugin/skills/caligrafy/reference/09.7.5-vue-validations.md`), 09.7.6 (`claude-plugin/skills/caligrafy/reference/09.7.6-vue-components.md`) |
| Vue SPA (`caligrafer create`): Vite 8 setup, Vue Router 5, SFC, Pinia | 09.8.1 (`claude-plugin/skills/caligrafy/reference/09.8.1-vue-spa-setup.md`), 09.8.2 (`claude-plugin/skills/caligrafy/reference/09.8.2-vue-spa-routing.md`), 09.8.3 (`claude-plugin/skills/caligrafy/reference/09.8.3-vue-single-file-components.md`), 09.8.4 (`claude-plugin/skills/caligrafy/reference/09.8.4-vue-state-management.md`) |
| Watson bots | `claude-plugin/skills/caligrafy/reference/09.9.1-ai-watson-bots.md` |
| FaceDetect (@vladmandic/face-api) | `claude-plugin/skills/caligrafy/reference/09.9.2-ai-face-detection.md` |
| ML Core (ml5 + p5) | `claude-plugin/skills/caligrafy/reference/09.9.3-ai-machine-learning.md` |
| OpenAI chat/images, Assistants, open source agents (Groq, Together, Fireworks, OpenRouter, Ollama) | 09.9.4 (`claude-plugin/skills/caligrafy/reference/09.9.4-ai-openai-chatgpt-dalle.md`), 09.9.5 (`claude-plugin/skills/caligrafy/reference/09.9.5-ai-openai-assistants.md`), 09.9.6 (`claude-plugin/skills/caligrafy/reference/09.9.6-ai-open-source-agents-groq.md`) |
| Recipe: OpenAI/open model chat app (history, live model list, images, vision, Llama on OpenRouter/Ollama, Vue chat UI) | `claude-plugin/skills/caligrafy/reference/recipes-ai-apps.md` |
| Recipe: face login (liveness challenges, single-use nonce, anti-replay, encrypted prints, lockout, passkeys / WebAuthn step-up) | `claude-plugin/skills/caligrafy/reference/recipes-face-login.md` |
| What 2.6.0 changed: the quickstart from Composer on MAMP, XAMPP, LAMP or Docker (`composer create-project`, `created`, `.bin/caligrafer quickstart --local/--docker`, local addresses and MySQL settings) | `claude-plugin/skills/caligrafy/reference/24-release-notes-2.6.0.md`, G86 |
| What 2.7.0 changed: pages call their routes with the session (`apiHeaders()`, `X-CSRF-Token`), `cloud login` approved in the browser, `cloud key`, 30 free minutes per new app, the `ship` skill | `claude-plugin/skills/caligrafy/reference/25-release-notes-2.7.0.md`, G87-G90 |
| What 2.8.0 changed: design styles (`framework/design/`, `DESIGN_STYLE`, `php caligrafer.php design`, the `design` skill) | `claude-plugin/skills/caligrafy/reference/27-release-notes-2.8.0.md`, G92-G93 |
| What 2.9.0 changed: `php caligrafer.php update` (one command to the latest release, keeping what the project changed), the `update` skill | `claude-plugin/skills/caligrafy/reference/28-release-notes-2.9.0.md`, G94 |
| What 2.10.0 changed: `php caligrafer.php upgrade` checks for a newer release first and applies it like `update` (`--local`: templates only) | `claude-plugin/skills/caligrafy/reference/29-release-notes-2.10.0.md`, G96 |
| What 2.11.0 changed: Caligrafy's new look on every out-of-the-box page (`site.pug`, `layout.css`, `look.css`, `camera.css`, the Caligrafy mark), full-screen camera apps, the SPA template, Stripe Checkout on new accounts, the Payment Element in the page's colors | `claude-plugin/skills/caligrafy/reference/30-release-notes-2.11.0.md`, G73, G98-G101 |
| What 2.12.0 changed: a list and its detail side by side (`.cq-split > section.cq-split-main + aside.cq-split-detail`), used by the course's finder and SPA | `claude-plugin/skills/caligrafy/reference/31-release-notes-2.12.0.md`, `claude-plugin/skills/caligrafy/reference/ui-guidelines.md` |
| What 2.13.0 changed: selling an app on the marketplace of caligrafy.com: the `marketplace` skill (reads the code, walks the app for its screenshots, writes `.caligrafy/marketplace.json`), `php caligrafer.php cloud submit <name>` | `claude-plugin/skills/caligrafy/reference/32-release-notes-2.13.0.md`, `claude-plugin/skills/caligrafy/reference/20-putting-it-online.md`, G102 |
| What 2.13.1 fixed: `update` and `plugin` refresh Claude Code's copy of the plugin (a new skill was missing after an update), `doctor` warns while it is older | `claude-plugin/skills/caligrafy/reference/33-release-notes-2.13.1.md`, G103 |
| What 2.13.2 changed: Describe it. Approve it. Ship it. in the plugin, `CLAUDE.md` and `AGENTS.md`; the `idea` skill stops for a review before shipping when asked, field messages under their fields | `claude-plugin/skills/caligrafy/reference/34-release-notes-2.13.2.md` |
| What 2.13.3 fixed: a form with no method leaks its fields into the address when its script does not run; `doctor` warns | `claude-plugin/skills/caligrafy/reference/35-release-notes-2.13.3.md`, G104 |
| What 2.13.4 changed: Caligrafy accounts sign in with a confirmed email, *Forgot your password?* sends a 6-digit code; the `ship` skill guides the user | `claude-plugin/skills/caligrafy/reference/36-release-notes-2.13.4.md`, the `ship` skill |
| What 2.13.5 fixed: a changed `create_db.sql` keeps its `ALTER TABLE ... ADD` lines, `redirect()` to a full address, `doctor` warns about Pug's vanishing `$40` and one-line `- if` | `claude-plugin/skills/caligrafy/reference/37-release-notes-2.13.5.md`, G68, G105-G107 |
| What 2.13.6 changed: the QA suite takes the first free ports | `claude-plugin/skills/caligrafy/reference/38-release-notes-2.13.6.md`, G38 |
| **Scheduled jobs** (2.14.0): capabilities on a timer declared in `application/config/schedule.php` (`every` or `cron`, timezone, timeout), `php caligrafer.php schedule list/run/due/work/history`, `Context::system`, `caligrafy_job_runs`, the `scheduler` container, Caligrafy Cloud | `claude-plugin/skills/caligrafy/reference/39-scheduled-jobs.md`, `claude-plugin/skills/caligrafy/reference/40-release-notes-2.14.0.md`, `claude-plugin/skills/caligrafy/reference/41-release-notes-2.14.1.md` (Caligrafy Cloud runs them: `cloud jobs`), `claude-plugin/skills/caligrafy/reference/api-reference.md`, G108 |
| **Notifications** (2.15.0): `Caligrafy\Notify::user($userId, $message)` to web push and confirmed email, `public/js/notify.js` (`Notify.enable()` from a click), the `notify_*` capabilities, `Route::notifications()`, `php caligrafer.php notify keys`, emails in the design style, Caligrafy Cloud's keys and `APP_URL`, the inbox inside the app (2.32.0: `Notify.inbox()`, `notify_inbox`), `MAIL_RATE_PER_HOUR` (2.30.0) | `claude-plugin/skills/caligrafy/reference/42-notifications.md`, `claude-plugin/skills/caligrafy/reference/43-release-notes-2.15.0.md`, `claude-plugin/skills/caligrafy/reference/api-reference.md`, G109-G111, G187, G189 |
| **Migrations** (2.18.0): numbered SQL files of `application/migrations`, run once in order, `php caligrafer.php migrate [status | make <name>]`, the deploy step, `caligrafy_migrations`, doctor | `claude-plugin/skills/caligrafy/reference/46-migrations.md`, `claude-plugin/skills/caligrafy/reference/api-reference.md`, G120 |
| **Background jobs** (2.18.0): `Caligrafy\Queue::push($capability, $input, $options)`, workers (`queue_work` in `schedule.php`, `php caligrafer.php queue work`), retries, `queue status/list/failed/retry` | `claude-plugin/skills/caligrafy/reference/47-background-jobs.md`, `claude-plugin/skills/caligrafy/reference/api-reference.md`, G121 |
| **The cache** (2.18.0): `Caligrafy\Cache::remember/get/put/forget`, `CACHE_STORE` (database by default with a database, file, off), `cache clear` | `claude-plugin/skills/caligrafy/reference/48-caching.md`, `claude-plugin/skills/caligrafy/reference/api-reference.md`, G119 |
| **Testing an app** (2.18.0): `Caligrafy\Testing\TestCase` (`call`, `user`, `assertCapabilityFails`, `render`, `fake`, `assertQueued`), `php caligrafer.php test [make <Name>]`, rolled-back transactions, `DB_TEST_DATABASE` | `claude-plugin/skills/caligrafy/reference/49-testing-your-app.md`, `claude-plugin/skills/caligrafy/reference/api-reference.md`, G121 |
| **Queries** (2.19.0): `Database::table('books')` and `Book::query()` / `Book::where()` / `Book::find()`: bound values, validated names, `paginate`, `chunk`, `insert/update/delete`, eager loading `with('author', 'tags', 'author.country')` / `withCount`, `Database::transaction()`, the N+1 warning of development; when to keep SQL | `claude-plugin/skills/caligrafy/reference/53-queries.md`, `claude-plugin/skills/caligrafy/reference/api-reference.md`, G122-G128 |
| **Declarative routes** (2.19.0): `Route::form` (a form's POST calls a capability, redirects, `errors()`/`old()`/`flash()`), `Route::auth` (sign-in pages, throttled, passkeys), `Route::webhook` (Stripe signature), `Route::download` (CSV/JSON; 2.22.0 a ZIP of the files a capability lists), `Route::redirect`, `Route::action` (web-only capabilities), the `file` rule of capabilities, the `exists`/`unique`/`current_year` rules; every request declared, no controller | `claude-plugin/skills/caligrafy/reference/54-declarative-routes.md`, `claude-plugin/skills/caligrafy/reference/api-reference.md`, G129-G135 |
| 2.21.1-2.21.6: JSON calls to `Route::action` need a token; route variables win over the query string; `AuthRoutes::signedInBy()` (a face alone never changes how the account signs in); a stable top bar; versioned client scripts. To sign in with an email, keep it in `username` | `claude-plugin/skills/caligrafy/reference/09.1-authentication.md`, `claude-plugin/skills/caligrafy/reference/gotchas.md` |
| **Snap Cards and the assistant** (2.23.0): `Route::snap()` (every capability as a card: an Ask card: Form, Choice or Confirm, a Show card: Answer or List, a Go card: Shortcut, a Track card: Task, an Offer card: Suggestion or Routine; `/assistant`: Home and a conversation that answers with cards), `php caligrafer.php snap [install \| status]`, hints in `application/config/snap.php`, `#[Capability(async: true)]`, the `caligrafy_snap_*` tables, `ANTHROPIC_API_KEY`; since 2.25.0 a card shows its card view (`application/views/snap/<capability>.pug`, the app's own markup made for the card; `snap views`), else the part of a page marked `data-snap`, else a card designed for its data (hints `card`, `view`, `design`); set it up with the `assistant` skill | `claude-plugin/skills/caligrafy/reference/59-snap-cards-and-the-assistant.md`, `claude-plugin/skills/caligrafy/reference/api-reference.md`, G153-G163 |
| What 2.22.0 added: `Route::download` with `'as' => 'zip'` (the files a capability lists, as one archive, under `root`); Vue 3.5.45, axios 1.21.1, Bootstrap 5.3.9, stripe-php 23 | `reference/58-release-notes-2.22.0.md` |
| What 2.21.0 added: `Route::action` and web-only capabilities (`webOnly: true`, `Caligrafy\Web`) for what `Route::page` and `Route::form` cannot say, `Route::bots`: no application controller is needed any more | `claude-plugin/skills/caligrafy/reference/57-release-notes-2.21.0.md`, `claude-plugin/skills/caligrafy/reference/54-declarative-routes.md` |
| What 2.20.0 added: `Route::page` `visitorsOnly`, `comeBack`, `query`; `Route::form` `visitorsOnly`, `same`, `accepted`, `inputs`, `signsIn`; `Route::redirect` `keepQuery`; `Route::auth` `?return=` | `claude-plugin/skills/caligrafy/reference/56-release-notes-2.20.0.md`, `claude-plugin/skills/caligrafy/reference/54-declarative-routes.md` |
| What 2.19.0 changed: Phug debug only with `APP_DEBUG=true`, the Optimizer (`VIEW_OPTIMIZER=false`), no 1 MB output buffer, sessions only when used (`SESSION_LAZY=false`), rows fetched as arrays, `.env` compiled to `.env.php` (`env cache|clear`), `Model::find()` through `__call`/`__callStatic`, the benchmark (16/16 against Symfony and Laravel), what to check after updating | `claude-plugin/skills/caligrafy/reference/55-release-notes-2.19.0.md`, G122 |
| **Dependency injection** (2.18.0): capabilities' constructors, `Caligrafy\Container` (`bind`, `singleton`, `instance`, `make`), `application/config/container.php` | `claude-plugin/skills/caligrafy/reference/50-dependency-injection.md`, `claude-plugin/skills/caligrafy/reference/api-reference.md` |
| What 2.17.0 changed: compiled Pug views are cached between requests (`VIEW_CACHE=false`) | `claude-plugin/skills/caligrafy/reference/52-release-notes-2.17.0.md`, `claude-plugin/skills/caligrafy/reference/api-reference.md`, G117 |
| What 2.18.0 changed: the class map (classes load when used; eager files; `CLASS_MAP=false`), `tests/` no longer loaded, the five features above | `claude-plugin/skills/caligrafy/reference/51-release-notes-2.18.0.md`, `claude-plugin/skills/caligrafy/reference/api-reference.md`, G118 |
| What 2.16.1 changed: worked examples of a job and a notification; the idea, design and deploy skills cover jobs, alerts and emails | `claude-plugin/skills/caligrafy/reference/45-release-notes-2.16.1.md`, G111 |
| What 2.16.0 changed: an unknown address answers 404 (405 with `Allow` for a wrong method), not the first route | `claude-plugin/skills/caligrafy/reference/44-release-notes-2.16.0.md`, G4 |
| **Pages and the rule "only capabilities touch models"** (2.5.0): `Route::page` (options, what the view gets, refusals), what replaces a controller, the user capabilities | `claude-plugin/skills/caligrafy/reference/02-routing.md`, `claude-plugin/skills/caligrafy/reference/08-controllers.md`, `claude-plugin/skills/caligrafy/reference/09.1-authentication.md`, `claude-plugin/skills/caligrafy/reference/23-release-notes-2.5.0.md`, G80-G85 |
| **Another look for every page**: a design style (`DESIGN_STYLE`, `php caligrafer.php design`, a `DESIGN.md` of `framework/design/` (vendored VoltAgent/awesome-design-md, local styles) or `application/design/`), one override stylesheet `public/css/designs/<name>.css`; use the `design` skill | `claude-plugin/skills/caligrafy/reference/26-design-styles.md`, `claude-plugin/skills/caligrafy/reference/ui-guidelines.md`, G92-G93 |
| **Any new page or client app UI**: Caligrafy's look (2.11.0+): `extends ../default/master/site`, the classes of `layout.css` (`.cq-hero`, `.cq-band`, `.cq-auth`, `.cq-form-grid`, `.cq-rows`, `.cq-split`, `.cq-tiles`, `.cq-account`...), `look.css`, full-screen camera pages (`camera.css`), a worked example, the checklist | `claude-plugin/skills/caligrafy/reference/ui-guidelines.md`, G98-G101 |
| **Production and performance** (2.26.0): `PHP_PROCESSES` (follows the app), `DB_PERSISTENT`, preloading, `optimize`, the response cache (`cache:`), optional SDKs (`php caligrafer.php add`), the async server (`ASYNC=on`, `async check`) | `claude-plugin/skills/caligrafy/reference/60-performance-and-deployment.md`, `claude-plugin/skills/caligrafy/reference/api-reference.md`, `claude-plugin/skills/caligrafy/reference/62-release-notes-2.26.0.md`, G164-G170 |
| **Security defaults**: what is on with no code, token scopes and N+1 prevention by default (2.26.0) | `claude-plugin/skills/caligrafy/reference/61-security-defaults.md`, G164-G165 |
| **Why Caligrafy** (what to tell a developer who asks why: the benefits, the measurements, what it is not yet) | `claude-plugin/skills/caligrafy/reference/63-why-caligrafy.md` |
| Wiki table of contents | `claude-plugin/skills/caligrafy/reference/wiki-sidebar.md` |

Online docs: https://github.com/caligrafy/caligrafy-quill/wiki

## Project layout (after `caligrafer initialize`)

```
application/                 # YOUR server code - each class is loaded when first used (class map; global namespace, unique class names)
  config/config.php          # app-wide config (keywords(), copyright(), ...)
  config/routing/web.php     # ALL routes; ends with Route::run()
  controllers/               # the example controllers (core/Auth, core/AI) and older code; a new request never needs one
  models/                    # Model classes + create_db.sql scripts (models/Auth/User.php, models/Auth/create_db.sql)
  services/                  # capabilities: Service classes with #[Capability] (php caligrafer.php service <Folder/Name>); Users/ ships the user capabilities (2.5.0)
  views/                     # .pug templates (default/, Auth/, AI/, Client/app.pug)
public/                      # browser-facing: css, js, images, uploads, client apps public/<appName>/
framework/                   # rarely edited: core/ (framework + Service, Capability, Context...), interfaces/ (Rest, Mcp/, Client), database/; framework/settings/application is the template for application/
.env                         # every key becomes a PHP constant
caligrafer.php, .bin/        # CLI
docker-compose.yaml, docker/ # dev server (8080), phpmyadmin (8077), mysql (3306)
```
`application/` and `.env` do not exist in a fresh clone until `php caligrafer.php initialize` (or `.bin/caligrafer`) runs.

## Conventions that matter

- Every table has primary key `id`. Foreign keys are `<lowercase model name>_id` (model name, not table name).
- One model class per entity, `use Caligrafy\Model;`, one `public $column;` per column, table given explicitly (`new Book('books')`, `associate()`); only the query builder (`Book::query()`, 2.19.0) guesses it: the class name lower-cased + plural, unless `protected static $tableName` (G123).
- **Only capabilities touch models** (2.5.0): pages get their data with `Route::page(..., ['data' => [...]])`. Form posts are `Route::form`, sign-in `Route::auth`, webhooks `Route::webhook`, exports `Route::download`, and since 2.21.0 what a page or a form cannot say (a choice between a view and a redirect, the session, a sign-in of your own, a payment page) is `Route::action` on a capability declared `webOnly: true` that returns a `Caligrafy\Web`. Every request is declared: **never write a new controller**. A web-only capability is still a capability; it alone may read the session and the request, sign people in and change data on a GET, and nothing but `Route::action` reaches it (G143), so work other channels need stays in plain capabilities that it calls with `$this->capability($name, $input, $context)`. Existing controllers keep working: they call `$this->call('<capability>')`; `associate()`/`save()`/`all()` in one is legacy MVC.
- Schema is written by hand in SQL: tables start in `application/models/<Entity>/create_db.sql`; a change to a table that has data goes in a migration (`application/migrations/<n>_<name>.sql`, `php caligrafer.php migrate make <name>`, then `migrate`; the deploy step runs them, G120).
- A many-to-many pivot is a table of its own in `create_db.sql` (`books_tags`, read by `with(['tags' => ['pivot' => true]])`, G124); older code's `belongsToMany()` creates it (typed like the referenced ids, unique constraint names, G10). Name your own FK constraints `fk_<table>_<column>`.
- Model writes save `0`, `''` and `false`; only `null` is skipped (G7). `all()` clauses are raw SQL: use `'bindings'` for values (G8). Filters, sorting, paging and related rows: the query builder (`Book::where(...)->with('author')->paginate(20, $input['page'] ?? 1)`, 2.19.0, G122-G128), never a `where` string built from input or a query per row.
- Pages: `Route::page('/books/{id}', 'Books/show', ['data' => ['book' => 'get_book'], 'signedIn' => true])` gives the view `authorized`, `user`, the route variables and the data (G74, G83, G84); prefer it to closures returning `view()`.
- One route file: `application/config/routing/web.php`. Keep `Route::run()` last; an address no route declares answers 404 (2.16.0, G4).
- The same route serves HTML and JSON: `view('tpl', $data)` returns JSON automatically for API calls; `api($data)` always returns JSON.

## Canonical recipes

### CRUD resource (model + capabilities + routes)
```php
// application/models/Book/Book.php
use Caligrafy\Model;
class Book extends Model {
    public $id; public $title; public $author; public $publisher_id; public $created_at;   // one public property per column
}
// queries (2.19.0), in capabilities: Book::where('title', $title)->get(), Book::with('publisher')->paginate(20, $input['page'] ?? 1)
```
```php
// application/services/Books/CreateBook.php  (php caligrafer.php service Books/CreateBook --scope books:write)
use Caligrafy\Capability; use Caligrafy\Context; use Caligrafy\Service; use Caligrafy\ServiceError;
#[Capability(name: 'create_book', description: 'Adds a book to the catalog and returns it with its id.', scope: 'books:write')]
class CreateBook extends Service {
    public $rules = ['title' => 'required|max_len,255', 'author' => 'required|max_len,255'];
    public $filters = ['title' => 'trim', 'author' => 'trim'];
    public function handle(array $input, Context $context) { $id = Book::insert($input); return Book::find($id); }
}
// list_books, get_book (ServiceError::notFound), update_book, delete_book (destructive: true) the same way
```
```php
// application/config/routing/web.php (inside the try, before Route::run())
Route::capability('GET', '/api/books', 'list_books');          // REST
Route::capability('GET', '/api/books/{id}', 'get_book');
Route::capability('POST', '/api/books', 'create_book');
Route::capability('PUT', '/api/books/{id}', 'update_book');
Route::capability('DELETE', '/api/books/{id}', 'delete_book');
Route::page('/books', 'Books/index', ['data' => ['books' => 'list_books']]);      // pages: data from capabilities
Route::page('/books/{id}', 'Books/show', ['data' => ['book' => 'get_book']]);
Route::capabilities('/capabilities'); Route::mcp('/mcp');                          // JS client and AI agents
```
```php
// forms of the pages (2.19.0)
Route::form('/books', 'create_book', ['success' => '/books/{id}', 'flash' => 'Book added']);   // view: =csrf(), old('title'), errors('title'), flash('success')
Route::form('/books/{id}', 'update_book', ['method' => 'PUT', 'success' => '/books/{id}']);
Route::download('/books.csv', 'list_books_export');                                         // a read-only capability returning rows
Route::download('/photos.zip', 'list_photo_files', ['as' => 'zip', 'root' => 'public/uploads/photos']);  // 2.22.0: its files as one ZIP
```
**Only capabilities touch models**: no controller reads or writes `Book`, and no controller is written. Use the `/caligrafy-quill:new-resource` skill to scaffold this including the SQL script and the capabilities.

### A request no page or form can say (2.21.0)
```php
// application/services/Books/OpenAuthorBooks.php
use Caligrafy\Capability; use Caligrafy\Context; use Caligrafy\Service; use Caligrafy\Web;
#[Capability(name: 'open_author_books', description: 'Opens the books of an author.', readOnly: true, public: true, webOnly: true)]
class OpenAuthorBooks extends Service {
    public $rules = ['author_id' => 'required|integer'];
    public function handle(array $input, Context $context) {
        $books = $this->capability('list_books', ['author_id' => $input['author_id']], $context);   // as the same person
        return $books['total'] == 1 ? Web::redirect('/books/' . $books['data'][0]['id']) : Web::view('Books/index', ['books' => $books]);
    }
}
// web.php: Route::action('/authors/{author_id}/books', 'open_author_books', ['back' => '/books']);   // 'method' => 'POST', 'signedIn', 'level', 'comeBack', 'visitorsOnly'
// a test: $this->action('open_author_books', ['author_id' => 3])->describe()   // ['type' => 'redirect', 'target' => ..., 'status' => 302, ...]
```
`Web::view($view, $data, $status)`, `Web::redirect($to, $status)`, `Web::json($data, $status)`, `Web::text($body, $status)`, `->header($name, $value)`; plain data goes out as JSON. A `ServiceError` it throws is answered as in `Route::form`. A JSON call needs `X-CSRF-Token` or a token granting `*`, signed in or not. `claude-plugin/skills/caligrafy/reference/54-declarative-routes.md`, G143-G145.

### Calling the API
```bash
TOKEN=$(php caligrafer.php token create "my script" --scopes books:read,books:write | grep -o 'cq_[^ ]*')
curl -H "Accept: application/json" -H "Authorization: Bearer YOUR_TOKEN" http://localhost:8080/api/books
curl -X POST -H "Accept: application/json" -H "Authorization: Bearer YOUR_TOKEN" -H "Content-Type: application/json" \
     -d '{"title":"Dune","author":"Herbert"}' http://localhost:8080/api/books
```
Browser forms instead need `=csrf()` (and `=methodField('PUT')` for PUT/DELETE) - see G1.

### Pug view with data
```pug
//- application/views/Books/index.pug  -> Route::page('/books', 'Books/index', ['data' => ['books' => 'list_books']])
extends ../default/master/site

block content
    section.cq-hero.cq-hero--page
        h1.cq-display Books
    section.cq-band.cq-band--tight
        .cq-inner.cq-inner--narrow
            ul.cq-rows
                each $book in $books['data']
                    li.cq-row= $book['title'] . ' by ' . $book['author']
            form(method='POST', action=$home . 'books')
                =csrf()
                .cq-field
                    label(for='title') Title
                    input#title.form-control(type='text', name='title', value=old('title'))
                    if errors('title')
                        p.cq-field-error= errors('title')
                button.btn.btn-primary(type='submit') Add
```
Pug variables are PHP variables, and a capability's answer is a plain array (`$book['title']`); strings join with `.`, never `+` (G98); `$home` is set by the master `default/master/site`, whose blocks are
`title`, `brand`, `nav_links`, `content`, `footer`, `additional_css`, `additional_scripts`. A `::` on an `if` line can be read as a filter: put the value in a `-` line first (G148). An arrow function (`fn ($x) => ...`) works only on a `-` line, never in `p= ...`, an attribute or `#{...}` (G192).
`Route::page` passes `authorized` and `user`; `'with' => ['install' => true]` invites visitors to install the app
(Install button / iOS Share hint; the master always links `public/manifest.webmanifest`; offline page with `PWA_SERVICE_WORKER=true`).

### Vue client app with a page route and data routes
```bash
php caligrafer.php app shop          # or bot | facedetect | ml ; 'create' for a Vite SPA
```
```php
Route::page('/shop', 'Client/app', ['with' => ['appName' => 'shop', 'app' => 'index'], 'data' => ['products' => 'list_products']]);   // path ends with the folder name; data in env
Route::capabilities('/capabilities');   // the capabilities for the JS client (php caligrafer.php client)
```
In `public/shop/scripts/main.js` use the generated client; a call to a JSON `Route::action` sends `{ headers: apiHeaders() }` (the session and its `X-CSRF-Token`, 2.7.0+; never the API key, which is off online, G87); read server data from `env` (`env.home`, `env.csrf`, your own view vars). See G15, G16, G27.

### Authentication
Uncomment `Auth::authentication('User', 'users');` and, 2.19.0+, add `Route::auth(['home' => '/books']);` below it (`/login`, `/logout`, `/register`, `/notAuthorized`, throttled, new session id at sign-in; `'passkeys' => true`; follows `/login?return=<a page of this site>`, which `Route::page` builds with `'comeBack' => true`). Not in it: password reset (`Route::page` and `Route::form` on two capabilities, `claude-plugin/skills/caligrafy/reference/09.1-authentication.md`). A public sign-up: `Route::auth(['human' => true])` and `=human()` in the register view (2.36.0, G194) and face sign-in or a sign-in through another site (web-only capabilities with `Route::action`, `claude-plugin/skills/caligrafy/reference/recipes-face-login.md`). A sign-up form of your own: `Route::form` with `same`, `accepted`, `signsIn`, `visitorsOnly`. To sign in with an email, the `username` column holds the lower-cased address (wider column, `valid_email` and `lower_case` in `register_user`, labels of the two forms; `claude-plugin/skills/caligrafy/reference/09.1-authentication.md`, G75). A sign-in of your own says how it signed in (`AuthRoutes::signIn($user, null, 'face')`, `AuthRoutes::signedInBy()`, 2.21.3, G146). Or before 2.19.0 uncomment the auth routes in web.php, create the `users` table from `application/models/Auth/create_db.sql` (safe to re-run in current templates; old copies start with `DROP TABLE` - G13), then use `authorized()`, `user()`, `guard('permissions', 1)`, `authorize($user)`, `logout('/')`. Passwords are `password_hash()`ed by `User::hashPassword()`; admin pages need `permissions >= 1` (promote in SQL). Read `claude-plugin/skills/caligrafy/reference/09.1-authentication.md` and G14.

### File uploads
In a capability (2.19.0): `'cover' => 'required|file|extension,png;jpg|max_size,2mb'` in `$rules`; web pages (`Route::form`) and REST save the file and `handle()` gets its URL; MCP/CLI send a URL or path (G131). `Route::action` passes files the same way.
`uploadFile()` refuses scripts/html/svg whatever the list; `public/uploads/.htaccess` blocks script execution (G34).

## Workflow rules for Claude

1. Before editing, confirm it is a Quill project and whether `application/` and `.env` exist (a project that was never set up: offer `.bin/caligrafer quickstart`, which asks before deleting `.git`) (if not, `php caligrafer.php initialize` or `.bin/caligrafer` is needed - it deletes `.git`, so ask first when the folder is a git repo the user cares about).
2. Read the relevant reference file; prefer the source in `framework/core/` when in doubt.
3. New server code goes in `application/` (never `framework/` unless the user asks to change the framework). Client code goes in `public/`.
4. Read and write with the query builder (2.19.0: `Database::table()`, `Book::where()`, `with()`, `paginate()`) and keep bound `Database::execute()` queries for SQL it cannot write; never build SQL from user input (G2, G8). Filter then validate (G6).
5. After editing PHP, `php -l <file>`; after writing application code, `php caligrafer.php check` (2.37.0+, G196) and fix each error it reports; after changing routes, hit them with curl (JSON + Bearer) or the browser. When you change `framework/` or `framework/settings/application`, run `./qa/run.sh` (G38) and add a test for the change.
6. In a project initialized with an older framework, run `php caligrafer.php upgrade` (dry run, safe) to see which `application/` copies are outdated or customized before assuming the current behavior; read its settings and Bootstrap 3 reports, propose `--keep` for any default page that is really the site's own (an old home page), and apply with `--apply` only when the user agrees (G39). To try a capability you wrote, use `php caligrafer.php call <name> key=value` (2.3.0+).
7. A feature that more than one channel needs (pages and a Vue app, an API, an AI agent) is a capability: a `Service` in `application/services/` with `#[Capability]`, called by `Route::page`, `Route::form`, `Route::capability()`, the JS client and MCP (`/caligrafy-quill:new-capability`). Never put an API key or a token in a page or a bundle (G50): browser clients use the session through the generated client.
8. Every page or client app UI you create follows `claude-plugin/skills/caligrafy/reference/ui-guidelines.md`: `extends ../default/master/site` with the classes of `layout.css` (title band, bands, `.cq-field`, `.cq-rows`, `.cq-tiles`), labeled fields, black primary button, no cards, no Bootstrap colors, no page `style` block. Open it in a browser at desktop and phone width before calling it done. A layout of the project's own (not `default/master/site`) prints `!= importmap()` in its head, before any `script(type='module')`, so a release never leaves a page importing an old cached `capabilities.js` (2.33.0, G190).
9. To know which framework version a project runs, use `php caligrafer.php version` (or `Caligrafy\Framework::VERSION`; releases are git tags `v<version>`, changes in `CHANGELOG.md`). Releases start at v2.0.0; a project with no `version` command predates it.
10. When something fails at runtime (AI calls returning errors or null, database, payments, mail), run `php caligrafer.php doctor` (read-only; in the container with Docker) before reading code: it checks `.env`, keys (masked), models allowed for the key, retired Groq models, the Agent provider (Ollama reachable, models pulled), the database and the services, with a fix per line. Since 2.35.0 its `packages` check runs `composer audit` on `composer.lock` and names the `composer update` that fixes a library with an advisory (G193); in Docker it needs the dev image of 2.35.1 (`docker compose up -d --build dev-box`).
11. Run SQL scripts with the `/caligrafy-quill:db` skill, start/stop Docker with `/caligrafy-quill:server`, scaffold client apps with `/caligrafy-quill:new-app`.
12. Never print or commit the values of `APP_KEY`, `API_KEY` or other secrets from `.env`; refer to them by name.
13. For a review of Caligrafy code, delegate to the `caligrafy-reviewer` agent.
14. 2.18.0+: run `php caligrafer.php test` after changing capabilities (write tests with `test make <Name>`, `Caligrafy\Testing\TestCase`); a schema change after the first deploy is a migration (`migrate make <name>`), never an edit of a `create_db.sql` or of a migration that ran (G120); slow work (AI calls, emails to many, reports) goes through `Caligrafy\Queue::push()` with a `queue_work` job in `schedule.php` (G121); what a capability uses comes through its constructor (`Caligrafy\Container`); slow reads that change rarely use `Caligrafy\Cache::remember()` (database store by default, G119).
15. 2.19.0+: generate `Route::page` for pages, `Route::form` for form posts, `Route::download` for exports, `Route::webhook` for a service's events, `Route::auth` for sign-in, and the query builder for lists, filters, paging and relations (`with()`, `paginate()`); since 2.21.0, `Route::action` and a `webOnly: true` capability for the rest, **never a new controller**, and never data work in a closure route (G130). Use `comeBack`, `visitorsOnly`, `query`, `same`, `accepted`, `inputs`, `signsIn` and `keepQuery` where they say it (2.20.0); keep existing controllers unless the user asks to move them. Read the CSRF token with `session('token')` (sessions start only when used). After updating a project to 2.19, check its sign-in flows and its forms from a fresh session; production compiles `.env` by itself (`env cache` in the deploy step).
16. 2.36.0+: a public form that sends email or creates accounts (sign-up, "forgot your password", a waitlist, an invitation, a contact form that answers by email) is declared `#[Capability(..., public: true, human: true)]` with `=human()` next to `=csrf()` in its form, and the sign-up page `Route::auth(['human' => true])`; such a capability also sends one email per address per window with `Caligrafy\Human::once($scope, $email, 3600)`. Bots post these forms with strangers' addresses, so the app mails people who never asked (email bombing). A REST or MCP visitor is refused by a `human: true` capability (it has no page). Online, add Cloudflare Turnstile (`TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY`): it is the only layer that stops a browser driven by a program (G194, `claude-plugin/skills/caligrafy/reference/api-reference.md`).
