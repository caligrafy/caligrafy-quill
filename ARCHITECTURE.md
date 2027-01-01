# Caligrafy Quill architecture

This page describes the architecture of the Caligrafy Quill framework, for contributors and coding agents. Caligrafy is
an open-source framework that bridges the server and the client. The server side is PHP. It holds the tables, the
models and the capabilities, which are the features of an application. The client side is everything people use. It
includes the Pug pages rendered on the server, JavaScript and Vue code that calls a client generated from the PHP, and
the iOS and Android apps. Capabilities are the bridge between the two, because every client, and also a REST API and
AI agents over MCP, calls the same capability under the same rules.

The page explains how a request runs, where the code lives, how data is stored and which tools surround the framework.
It describes the current release of Caligrafy Quill (2.36), from the source. (The audit of 2.0.0 that led to this design is in the git history
of this file, commit `67ea265`.)

## Build once, experience everywhere

A **capability** (list the tasks, create a book) is written once as a **service**. A service is plain PHP that
validates its input, checks who is asking, does the work and returns data. It never renders a page, redirects or
prints. Every way that people and programs reach the application is an adapter around the same capabilities:

| Experience | Adapter | Who is acting |
| --- | --- | --- |
| Web pages (Pug) | `Route::page()`, whose page controller calls read-only capabilities for the page's data. The declarative routes (2.19.0) call a capability for a form post (`Route::form`), an export (`Route::download`) and sign-in (`Route::auth`), and `Route::action` serves a web-only capability for the rest (2.21.0). No new application needs a controller | the signed-in person (session) |
| Other services' events | `Route::webhook()`, which checks the signature (`'stripe'` or a function) and then runs the capability (2.19.0) | the system (`Context::system('webhook', $path)`) |
| Vue apps, the Vite SPA, installable mobile pages | the generated JS client (`php caligrafer.php client`), which calls `/capabilities` | the signed-in person (cookie + `X-CSRF-Token`) |
| iOS and Android apps | `Route::mobile()` (2.27.0, `Caligrafy\Mobile`). The app (`php caligrafer.php mobile`, Vue and Capacitor) opens `/mobile/authorize` in the system browser, the person signs in on the site and allows it, and `/mobile/token` trades the one-use code and its PKCE verifier for a personal access token. The app then calls `/capabilities` with it, across origins (CORS) | the signed-in person, through that token |
| REST | `Route::capability()` routes and `POST /capabilities/{name}` | a personal access token, the legacy key, or the session |
| AI agents | MCP, with `Route::mcp('/mcp')` over HTTP and `php caligrafer.php mcp` over stdio. Since 2.43.0 Claude and ChatGPT connect with the person's sign-in and an Allow (`Mcp\OAuth`: OAuth with PKCE, the way the phone apps sign in), which gives them a personal access token | a personal access token |
| Snap Cards and the assistant | `Route::snap()` (2.23.0). `Caligrafy\Snap` builds a card from each capability's declaration, the shell (`/assistant`) shows the cards and its planner (Claude) chooses them. A change runs only from its Confirm token (`Snap\Consent`) | the signed-in person (session) |
| Scripts and the command line | `php caligrafer.php call <capability>`, `Capabilities::call()` | the CLI (full access, audited as `cli`) |

A rule written once (validation, permission, audit) behaves the same whichever way it is called, and the QA suite
proves it with cross-channel tests.

**One rule keeps this true. Only capabilities touch models.** Pages, controllers, scripts and the JS client get and
change data by calling capabilities, never with `new Model(...)`. The framework follows the rule too, and since 2.5.0
the user administration pages and sign-up call the user capabilities. The one exception is signing in and out
(`AuthController`, or `AuthRoutes` behind `Route::auth`, 2.19.0), because that is the web session itself. Capabilities
never touch the session, except those declared `webOnly: true` (2.21.0), which only `Route::action` reaches.

## Where the code lives

```
framework/
├── core/          Framework, Route, Request, Controller, PageController, Model, View, Auth, Errors
│                  capabilities: Service, ServiceError, Capability, Capabilities, Context, Tokens, Audit
│                  tools: Caligrafer, Quickstart, Doctor, Upgrader, Deployer, CloudClient
│                  services the apps use: Payment, OpenAI, Assistant, Agent, Watson, FaceLogin, Passkey, Mail...
│                  the site: Human (bots on public forms), HttpCache (the response cache), Lang (languages), Modules (importmap),
│                  Mobile and MobileApp (the phone apps), Notify, Features (the optional SDKs of `add`)
│                  Snap/: Snap Cards and the assistant (Cards, Flow, Consent, Conversation, Planner, Tasks, Offers...)
│                  Async/: the experimental async server (ASYNC=on)
├── services/      the framework's own capabilities: Notify (notify_*), Snap (snap_*), Queue (queue_work)
├── views/         snap/: the pages of Route::snap() (they extend the app's own site.pug); mobile/: the consent page of Route::mobile
├── testing/       Caligrafy\Testing\TestCase, the base of an application's tests
├── design/        the design styles of DESIGN_STYLE (vendor/ and local/)
├── interfaces/    how the world reaches a capability: Rest, Mcp/ (Server, Http), Client (the JS client generator)
├── database/      Database (PDO, bound parameters)
├── helpers/       initialize.php (session, CSRF token, URLs), corehelpers.php (view, api, redirect, guard...)
├── settings/      application/ (the project template), platform.sql, .env templates, template-history.json,
│                  examples/tasks (quickstart --example), service.php.template
├── librairies/    app/ (the Vite SPA template), mobile/ (the iOS and Android template)
├── plugins/       the client app templates (app, bot, facedetect, ml)
application/       (a project: copied from framework/settings/application by initialize, updated by upgrade)
├── services/      capabilities, one class per feature; Users/ holds the user capabilities (2.5.0)
├── models/        one model per table, and the table's create_db.sql
├── migrations/    changes to tables that have data: numbered SQL files, each run once (2.18.0)
├── views/         Pug pages on the master default/master/site, built with the page components of public/css/layout.css
├── controllers/   the older way, still working; core/ holds the framework's (Auth, Admin, AI, Client, Watson)
└── config/        config.php, routing/web.php (every route of the project), schedule.php (jobs), container.php (bindings)
tests/             the application's own tests (php caligrafer.php test, Caligrafy\Testing\TestCase); never loaded on a page
public/            css/ (tokens.css, layout.css, look.css, camera.css: the look), js/capabilities.js (the generated client), snap/ (Snap's scripts and styles), <app>/ (client apps)
Dockerfile         the production image; docker/Dockerfile is the development image of docker-compose.yaml
claude-plugin/     the Claude Code plugin: the documentation, skills, a reviewer agent
```
Agent tools are generated from the capabilities, so there is no separate tools folder and a feature is never written
twice. Classes load when they are first used, from a class map of `framework/` and `application/` that is kept between
requests (`ClassMap`, 2.18.0, so no PSR-4 is needed). A file that declares functions or runs top-level code is loaded
at start, and `CLASS_MAP=false` restores loading every file. Application classes are global or namespaced by hand, so
their names must be unique (the user capabilities are named `Caligrafy...` for that reason).

## How a request runs

1. `index.php` loads Composer's autoloader and `.env`. Only the file is read, never plain environment variables. The
   values come from `.env.php` when `php caligrafer.php env cache` or the deploy step compiled it and `.env` still has
   the content it was compiled from (its sha1). Otherwise `.env` is parsed (2.19.0). Then `index.php` calls
   `Framework::run()`.
2. `Framework::run()` buffers the output (with no fixed chunk size since 2.19.0), registers the error handlers and
   calls `init()`. In `init()`, `initialize.php` starts the PHP session when the request has a session cookie, is a
   POST, PUT or DELETE, or `SESSION_LAZY=false` (the cookie is named by `SESSION_NAME` and, since 2.41.0, shared by a
   domain and its subdomains with `SESSION_DOMAIN`). Otherwise (a GET or HEAD without a cookie) `$_SESSION` is kept in
   memory, and the session starts only when the CSRF token is read (`session('token')`), when the session is written
   after `config.php` (`caligrafySessionSnapshot()`), or at shutdown when the page carries the token (2.19.0).
   `initialize.php` also creates the CSRF token (`$_SESSION['token']`) and writes the application URLs into the
   session. Then `corehelpers.php` defines the global helpers, every `.env` value becomes a constant, and
   `coresettings.php` runs.
3. `autoload()` registers the class map (`ClassMap::register()`). Each class of `framework/core`, `framework/database`,
   `framework/interfaces` and `application/` (not `config/` or `views/`) is loaded when first used, and files with
   functions or top-level code are loaded now. `tests/` is never loaded.
4. `dispatch()` includes `application/config/config.php`, loads the container's bindings
   (`application/config/container.php` when it exists) and loads `application/config/routing/web.php`. The routes end
   with `Route::run()`.
5. `Route::run()` ages the flash data of the previous request (`Flash::age()`, 2.19.0) and builds the `Request` from
   the headers and parameters. For POST, PUT and DELETE it checks the CSRF token, unless the request asks for JSON,
   carries a bearer token or the session's token in `X-CSRF-Token`, has a user agent listed in `APPROVED_AGENTS`, or
   posts to a `Route::webhook` or `Route::mcp` address. It keeps the routes with the same method and segment count,
   matches the path and binds the route variables (`{id}`). For GET the query string is merged in `currentBind`, but
   `Route::page`, `Route::form`, `Route::action` and `Route::capability` keep the route variable (2.21.2). What happens
   next depends on the route:
   - **When no route matches**, the answer is 404 (`[ERROR 1005]`, or JSON to an API call), or 405 with `Allow` when
     the address exists with another method (2.16.0).
   - **A `'Controller@action'` route** raises 1001 (404) when the class or method is missing. A JSON request needs the
     session's CSRF token in `X-CSRF-Token` (a page, 2.7.0+) or, with `Auth::activateAPI()`, a bearer, which is either
     a token granting `*` or the legacy key (else 1004, 401, with the reason). Then the router runs
     `new Controller()` and the action.
   - **A closure** is called as is. `Route::page`, `Route::capability`, `Route::capabilities`, `Route::mcp` and the
     declarative routes (`Route::form` -> `Form`, `Route::auth` -> `AuthRoutes`, `Route::webhook` -> `Webhook`,
     `Route::download` -> `Download`, 2.19.0; `Route::action` -> `Action`, 2.21.0) register closures that hand the
     request to the page controller, `Rest`, `Mcp\Http` or those classes.
6. The answer is a view, JSON or a redirect. `view()` renders the Pug file, which is compiled once and kept in a private
   folder of the temporary directory until it or a file it includes changes (2.17.0; `VIEW_CACHE=false` turns this
   off). Since 2.19.0 a compiled, up-to-date view runs through Phug's Optimizer without the compiler
   (`VIEW_OPTIMIZER=false`), and Phug's debug mode is on only with `APP_DEBUG=true`, with its views kept apart. JSON
   comes from `api()` and from the REST and MCP adapters. Errors go through `Errors::handle()`, which answers with the
   HTTP status of the error code, as HTML text or as `{"error": {...}}`.

## Calling a capability

`Capabilities::call($name, $input, $context)` is the single path that every experience takes:

1. It finds the capability. `Capabilities::all()` reads the `#[Capability]` attribute of every `Service` of
   `application/services` and of `framework/services` (notifications, Snap, `queue_work`), and two services with the
   same name stop the application. Since 2.26.1 `Capabilities::get()` reads a registry of the declarations that is
   kept between requests, so one call does not read every service.
2. A capability declared `human: true` (2.36.0) refuses a guest's call, from any channel but the command line,
   unless it carries the fields of `=human()` from a page of the site (`Caligrafy\Human`: a signed and timed token, an
   empty trap field, Cloudflare Turnstile when it is set up). `Context::fromRequest()` takes those fields and
   `Rest::input()` strips them, so the service never sees them. The refusal is `invalid` (422) with one message, and
   the audit records the outcome `human`.
3. Unless the capability is `public`, it refuses a guest (`unauthenticated`, 401), then asks the context whether it
   `allows` the capability's `scope` and `level` (`forbidden`, 403).
4. It runs `validate()` on the input with the service's `$rules` and `$filters` (GUMP; `invalid`, 422, with field
   messages).
5. The container builds the service (`Container::make()` gives its constructor what it asks for, 2.18.0), then calls
   `handle($input, $context)`. The result is turned into plain arrays (`Capabilities::plain()`).
6. It writes the **audit** (`caligrafy_audit`) for every refusal and error, and for every success of a capability that
   is not `readOnly`.

A service refuses with `ServiceError::invalid()`, `unauthenticated()`, `forbidden()`, `notFound()` or `conflict()`.
Each adapter turns the refusal into its own answer. REST answers with a status and `{"error": {code, message, fields}}`,
MCP with `isError`, and `Route::page` with a redirect or a 403 or 404 page. A controller catches the `ServiceError` to
show a form again.

## Who is acting (the Context)

`Context` says who acts and through which channel, and it answers `allows($scope, $level)`. The actor (`actorType()`)
is a user, a token, the CLI, the key, a guest, or the system of a job or an event (schedule, queue, webhook). The
channel is `web`, `rest`, `mcp` or `cli`.

| Actor | Scopes | Level |
| --- | --- | --- |
| a signed-in person (session) | every scope | their `permissions` column (`Context::$levelAttribute`) |
| a token with an owner (`--user`) | the token's scopes (`books:read`, `books:*`, `*`) | the owner's level, refused if the owner no longer exists |
| a token without an owner | the token's scopes | passes any level as an application token. It is not someone, so it never manages users |
| the legacy API key (`LEGACY_API_KEY=true`) | full access | full. It is public by design (client app pages), so the user capabilities refuse it |
| the command line (`php caligrafer.php call`, `mcp` without a token) | full access | full, audited as `cli` |
| the scheduler, the queue, a webhook (`Context::system()`) | full access | full, audited under `schedule`, `queue` or `webhook` |
| a guest | public capabilities only | 0 |

`Context::fromRequest()` builds the context for HTTP from a bearer token, else the legacy key, else the session, else
a guest. Personal access tokens (`Tokens`) look like `cq_<id>_<secret>` and are stored as a SHA-256 hash in
`caligrafy_tokens`, with a name, an owner, scopes, an expiry, the last use and a revocation date. They are made with
`php caligrafer.php token`, or by a capability that calls `Tokens::create()` for the signed-in person, which is how an
application online gives tokens to agents.

## The experiences

- **Pages, with `Route::page($route, $view, $options)`** (`PageController`). Every page gets `authorized`, the
  signed-in `user` (id, username, level) and its route variables. `signedIn` and `level` protect a page
  (`Auth::guard`), with a redirect to `/login` or `/notAuthorized`. `data` names read-only capabilities, which are
  called as the person who opens the page, with the query string and the route variables as inputs (route variables
  win). A refusal sends a visitor to sign in, or answers 403 (1006), 404 (1005) or the `notFound` view. The view never
  receives the query string, and `authorized` and `user` are reserved. A page without data does not connect to the
  database.
- **Declarative routes** (2.19.0) need no controller.
  - `Route::form` (`Form`) sends the form's fields, its files and the route variables to a capability, as the person
    who sent it. Success redirects with a flash message. `invalid` and `conflict` go back with `errors()`, `old()` and
    `flash('error')`, which `Flash` keeps for one request. JSON requests get the REST answer and need `X-CSRF-Token`
    with the session.
  - `Route::auth` (`AuthRoutes`) serves `/login`, `/logout`, `/register`, `/notAuthorized` and passkeys. `Throttle`
    counts failed sign-ins, sign-in and sign-out give a new session id and CSRF token, and `?return=` leads to a page
    of this site (2.20.0).
  - `Auth::accounts` (2.39.0) replaces the users table for a site whose people sign in with another site's accounts:
    the encrypted session is the person, and a `check` asks that site every few minutes whether the account exists.
  - `Route::webhook` (`Webhook`) needs no CSRF token. It checks the signature before the capability runs as the
    system.
  - `Route::download` (`Download`) serves a read-only capability as CSV or JSON. `Route::redirect` redirects.
  - The `file` rule of a capability (`Uploads`) saves an uploaded file after the access check and gives `handle()` its
    URL.
- **`Route::action`** (`Action`, 2.21.0) covers the HTTP that none of these routes covers, such as a sign-in between
  two sites, a gate, or a page that decides where to go. A capability declared `webOnly: true` answers with a
  `Caligrafy\Web`, and nothing else reaches it. A JSON call needs the page's CSRF token or an API token that grants
  `*`, signed in or not (2.21.1).
- **How a session signed in** (`AuthRoutes::signedInBy()`, 2.21.3) is `password` or `passkey` through `Route::auth`,
  or what the application recorded otherwise. A face alone must not change how the account signs in.
- **Controllers** still work, and no application needs one since 2.21.0. They call capabilities with `$this->call()`
  (the inputs default to the request parameters and the route variables) and catch `ServiceError` to show the form
  again. The framework's own controllers are `AuthController` (sign-in, and sign-up through `register_user`),
  `AdminController` (the user capabilities), `ClientController` (client app pages), `AIController` and
  `WatsonController`.
- **REST** (`Rest`). `Route::capability('POST', '/api/books', 'create_book')` maps a route to a capability, and its
  route variables become inputs that win over the body and the query string (2.21.2).
  `Route::capabilities('/capabilities')` lists what the caller may use (`GET`) and calls one
  (`POST /capabilities/{name}`). A session caller must send the CSRF token (`X-CSRF-Token`). A bearer token does not
  need it, because a browser cannot send one on its own.
- **The JS client** (`Client`, `php caligrafer.php client`) is the bridge to JavaScript and Vue. It has one function
  per capability (`createBook({ title })`), which calls `/capabilities` with the session cookie and the CSRF token and
  throws `CapabilityError` with the same fields as REST. Vue apps, the SPA and plain page scripts use it, and no key
  ever reaches a page.
- **MCP** (`Mcp\Server`, `Mcp\Http`) speaks JSON-RPC 2.0 over Streamable HTTP at `/mcp` (POST with JSON answers; GET
  and DELETE answer 405) and over stdio (`php caligrafer.php mcp`). Its tools are the capabilities the token may use,
  with their JSON Schema (from the GUMP rules) and read-only and destructive hints. A tool the token may not use is
  unknown to it. MCP needs a personal access token (never the legacy key) and refuses a browser `Origin` from another
  site, unless `MCP_ALLOWED_ORIGINS` allows it. Since 2.43.0 it speaks two eras of the protocol on the same address:
  2026-07-28 (stateless, the version and capabilities in each request's `_meta`, headers checked against the body) and
  2025-11-25 and older (`initialize` first). Each answer also carries its Snap card, drawn in the agent's chat by one
  card view (`ui://caligrafy/card`, MCP Apps) in the agent's own look; `Route::mcp('/mcp', ['cards' => false])` or
  `card: false` on a capability leaves it out.

## The user capabilities (2.5.0)

`application/services/Users` holds `list_users`, `get_user`, `update_user`, `delete_user` and `register_user`, with
their shared code in `CaligrafyUsers`. Only the command line or a real person at `CaligrafyUsers::ADMIN_LEVEL` manages
users, never the legacy key or a token without an owner. No one manages someone above their own level or grants more
than it. An administrator cannot delete their own account, deleting a user revokes their tokens, and passwords are
hashed and never returned. `register_user` is public but answers only the web (the sign-up page) and the command line,
so accounts cannot be created in bulk over REST or MCP.

## Data

- **Models** (`Caligrafy\Model`) are an active-record layer over PDO (`create`, `update`, `delete`, `find`, `all`,
  `search`, relationships). They hold no rules, because the rules live in the capabilities that use them.
  `Database::execute()` binds parameters and fetches rows as arrays (2.19.0). `Database::connection()` gives the PDO,
  whose transactions the app tests use.
- **Queries** (2.19.0, `Query`) come from `Database::table('books')`, which returns arrays, and from `Book::query()`,
  `Book::where()` and `Book::find()`, which return models (forwarded by `Model::__callStatic`, and `$book->find()` by
  `__call`). Each builds one statement with validated, quoted names and bound values. The builder offers filters,
  `paginate`, `chunk`, `insert`/`update`/`delete` (a `where` is required), eager loading (`with()`, `withCount()`, one
  query per relation with `WHERE key IN (...)`) and `Database::transaction()`. In development, the same SELECT shape
  run 10 times in a request is logged as a probable N+1. Since 2.26.0 a relation called on one of several rows the
  builder read (one query per row) throws `[ERROR 2004] Lazy loading prevented` in development and logs a warning in
  production. `$book->lazy()->author()`, `#[Caligrafy\Lazy]` on the relation or `STRICT_RELATIONS=false` allow it.
- **Tables** are written as `application/models/<Folder>/create_db.sql`, safe to run again (`CREATE TABLE IF NOT
  EXISTS`). Locally, `php caligrafer.php sql <file>` runs one. The framework tables come from
  `framework/settings/platform.sql` (`platform install`, `quickstart`). They are `caligrafy_tokens`, `caligrafy_audit`,
  `caligrafy_job_runs`, `caligrafy_jobs`, `caligrafy_cache` and `caligrafy_migrations`, the notifications tables
  (`caligrafy_notifications`, `caligrafy_inbox`, `caligrafy_push_subscriptions`, `caligrafy_push_devices`,
  `caligrafy_notify_emails`, `caligrafy_notify_prefs`), the phone apps' sign-in codes (`caligrafy_mobile_codes`) and
  Snap's tables (`caligrafy_snap_*`).
- **Migrations** (2.18.0, `Migrations`) handle a change to a table that has data. Each one is a numbered SQL file of
  `application/migrations`, run once and in order, and recorded in `caligrafy_migrations`
  (`php caligrafer.php migrate`).
- **Background jobs** (`Queue`, `caligrafy_jobs`) run a capability and its input later, in a child process, with
  retries. The scheduler runs them through the framework capability `queue_work`, or `php caligrafer.php queue work`
  does.
- **Cache** (`Cache`) uses the `caligrafy_cache` table by default when there is a database, so every process shares it,
  and files otherwise.
- **In production**, `php caligrafer.php deploy` (`Deployer`) runs at every start. It waits for the database, runs
  `platform.sql`, then every `create_db.sql` that is new or changed (recorded with its hash in `caligrafy_scripts`),
  then the pending migrations. A changed script that drops, deletes or truncates is never run again on its own, and
  `seed.sql` is never run.
- **Times** follow `SERVER_TIMEZONE` in the MySQL session, like PHP (`DB_TIMEZONE=server` keeps MySQL's own zone).

## Production and deployment

- `Dockerfile` is the production image. It holds PHP 8.6 and Apache, the extensions Caligrafy uses, `composer.lock`
  without the development packages, the production `php.ini`, and PHP sessions in `/var/lib/php/sessions`.
  Behind a proxy (Traefik on Caligrafy Cloud and Coolify), Apache takes the visitor's address from `X-Forwarded-For`
  when the connection comes from a private network (`docker/production/remoteip.conf`, 2.40.3), so `REMOTE_ADDR` is
  the visitor's.
  `Dockerfile.dockerignore` keeps `.env`, `.git`, tests and backups out. The container gets its `.env` as a mounted
  file and starts with `docker/production/start.sh` (2.26.0). The script sizes Apache to the machine
  (`PHP_PROCESSES`), runs `php caligrafer.php deploy` (which first compiles `.env` to `.env.php`), compiles the views
  with `php caligrafer.php optimize`, then serves. Volumes at `/var/www/html/public/uploads` and
  `/var/lib/php/sessions` keep uploads and sign-ins across deploys.
- **Performance** (2.26.0). The image keeps database connections (`DB_PERSISTENT`), preloads the framework
  (`framework/preload.php`) and keeps public answers in memory (`HttpCache`, the `cache` option of `Route::page` and
  of a capability, `CACHE=off`; only the app's answers, never the files Apache serves from `public/`, 2.40.4). The experimental async server (`ASYNC=on`, `framework/core/Async/`, added with
  `php caligrafer.php add async`) stands in front of Apache. It hands out
  finished public answers from memory without running the application's code (`Answers`, 2.38.0), and with
  `ASYNC_CAPABILITIES=on` it also runs the capabilities channel (`Kernel`). Everything else goes to Apache.
- **Optional SDKs** (2.26.0, `Features`). Stripe, Groq, web push, passkeys, Claude for Snap, the async server and the
  face models are added to a project with `php caligrafer.php add <payments|ai|push|passkeys|snap|async|facedetect>`.
  A class used without its SDK throws `FeatureMissing`, which names that command.
- **Caligrafy Cloud** (https://deploy.caligrafy.com, `php caligrafer.php cloud`, `CloudClient`) is a hosting service
  for applications built with the framework. It builds a project from its GitHub repository with that image, and gives
  it a MySQL database and `https://<name>.caligrafy.com`. It is itself a Caligrafy application, so its dashboard, the
  `cloud` commands and AI agents call the same capabilities.
- Any host that builds a Dockerfile and mounts a file runs the same image (Coolify, Docker).

## Tools around the framework

- `php caligrafer.php` creates and checks each part of a project. Its commands are `quickstart` (a project in one
  command), `initialize`, `create` (a client app), `service` (a capability skeleton), `capabilities`, `call`,
  `client`, `sql`, `migrate`, `platform install`, `token`, `mcp`, `audit`, `schedule`, `queue`, `cache clear`,
  `env cache | clear` (2.19.0), `test`, `notify`, `design`, `snap` (2.23.0), `add` (an optional SDK, 2.26.0),
  `optimize` and `async` (2.26.0), `mobile` (a phone app, 2.27.0), `server`, `plugin`, `doctor` (a read-only health
  check, which also audits `composer.lock` since 2.35.0), `check` (the framework's rules in the project's
  own code, read without running it, `Checker`, 2.37.0), `update`, `upgrade`, `deploy`, `cloud` and `version`. `update` (`Updater`) moves a project to another release. `upgrade` (`Upgrader`) compares
  `application/` with the templates and `template-history.json`. It replaces untouched copies, keeps customized ones
  with a `.caligrafy-new` next to them, never replaces `web.php`, and holds the user capabilities when the project
  manages users its own way.
- The Claude Code plugin (`claude-plugin/`) is a way to build with the framework. It holds the documentation, a
  source-verified API reference and gotchas, skills that build features capabilities first (`idea`, `new-capability`,
  `new-resource`, `new-app`, `assistant`, `mobile`, `design`, `db`, `server`, `ship`, `deploy`, `update`,
  `marketplace`), and a reviewer agent that checks the rules of this file.
- Other coding agents read the same knowledge from `AGENTS.md` and files written from it and the plugin by
  `qa/build-agent-files.php`: Agent Skills in `.agents/skills` (Codex, Cursor, GitHub Copilot), `.cursor/rules`,
  `.github/copilot-instructions.md` and `GEMINI.md` (2.37.0). `qa/agent-eval` measures how well an agent builds a
  spec application with them, with no human help.

## What existing projects depend on (must keep working)

- `web.php` with `Route::get/post/put/delete`, `'Controller@action'` and closures, `Auth::activateAPI()`,
  `Auth::authentication()`, `Route::run()`, `Errors::handle()`.
- Controllers extending `Caligrafy\Controller` (`associate`, `all`, `find`, `save`, `delete`, `search`, `check`,
  `validate`, `view`, `api`), models extending `Caligrafy\Model`, the global helpers (`view`, `api`, `session`, `csrf`,
  `methodField`, `authorized`, `user`, `guard`, `redirect`...).
- The legacy API key (`generatekeys`, `generateapikey`) while `LEGACY_API_KEY` is not `false`, and
  `$_SESSION['base']` and the other URLs that views read.
- Customized `application/` files, which `upgrade` never overwrites.

## Design decisions

1. **Additive, not a rewrite.** Capabilities, tokens, MCP, `Route::page` and the user capabilities sit beside the MVC
   layer. A project adopts them one feature at a time, and nothing existing changes behavior unless a setting or a new
   route turns it on. They were released as 2.x, with semantic versioning (`Framework::VERSION`, the `v<version>` tag,
   `CHANGELOG.md`).
2. **Services return data.** A service declares its rules and permission, implements `handle(array $input, Context
   $context)` and returns data or throws `ServiceError`. It never renders, redirects, prints or reads the request or
   the session, and that is what lets every experience use it.
3. **Only capabilities touch models.** Pages and controllers call capabilities, so rules exist once.
4. **Pages go through one controller** (`Route::page`), so every page learns who is signed in the same way, and page
   data comes from read-only capabilities (opening a page never changes data).
5. **Identity is explicit** (`Context`). Tokens replace the shared key for programs and agents, browsers use the
   session with a CSRF token, and the shared key and tokens without an owner are never treated as a person.
6. **Audit by default** for every change and every refusal.
7. **MCP tools are the capabilities**, called directly, never through the REST routes.
8. **One look** for every page and device. The master `site.pug` and the page components of `public/css/layout.css`
   and `look.css` give it, and a design style (`DESIGN_STYLE`) restyles it. Every page speaks the visitor's language
   (2.28.0, `Lang`, `t()`), and `html(lang=locale(), dir=lang_dir())` turns the layout right to left.
9. **The database follows the code.** The `create_db.sql` scripts are safe to run again and run at every start in
   production.
10. **Upgrades respect the project.** Untouched templates are replaced, customized ones are kept, routes are never
    touched, and new framework pieces that could clash with the project are held with an explanation.
