# caligrafy-quill, the Claude Code plugin

![Caligrafy: Describe it. Approve it. Ship it.](https://github.com/caligrafy/caligrafy-quill/blob/master/public/images/resources/describe-approve-ship-banner.png)

This plugin gives Claude Code full knowledge of [Caligrafy Quill](https://github.com/caligrafy/caligrafy-quill), an
AI-native, open-source framework that turns your idea into a real app for the web, phones and tablets, with code that
is easy to learn, change and write yourself. Under the hood it is a PHP framework that bridges the server and the
client. The plugin is a way to build with the framework, and
it follows the framework's three steps, **Describe it. Approve it. Ship it.** The user describes an idea and approves
the plan, and Claude turns it into a complete app online (`/caligrafy-quill:idea`). Claude writes every feature once as
a capability, which the framework serves to web pages, Vue apps, phone apps, Snap Cards and the assistant, REST and AI
agents (build once, experience everywhere).

| Component | Name | What it does |
| - | - | - |
| Skill (auto) | `caligrafy` | Indexes the complete Caligrafy wiki (its 90 mirrored pages in `skills/caligrafy/reference/`). It also holds UI guidelines for every new page, a source-verified API reference, a list of verified gotchas and wiki errata (G1-G197) and end-to-end recipes (OpenAI/Groq chat apps, face login). It loads whenever Claude works in a Quill project |
| Skill | `/caligrafy-quill:new-resource <Entity> [field:type ...]` | Writes the SQL `create_db.sql`, the Model, the CRUD capabilities, the REST routes, pages with `Route::page` and forms with `Route::form` (no controller) |
| Skill | `/caligrafy-quill:idea <your idea>` | The Quickstart with Claude, which turns your idea into a complete app online with one confirmation. It plans the app with the user and builds every feature once (tables, capabilities, sign-in, a page, REST, MCP and a token page for agents). Then it checks every experience and ships the app with the `ship` skill |
| Skill | `/caligrafy-quill:ship [app-name] [--public]` | Puts the project online without handing work to the user. It commits, creates the GitHub repository and pushes (SSH first, then HTTPS, then a browser approval of the GitHub CLI). It signs in to Caligrafy Cloud by a browser approval, creates the app, adds its deploy key, deploys and checks it. It asks only before spending credits (`scripts/github.sh`) |
| Skill | `/caligrafy-quill:new-capability <name> [scope]` | Writes a capability once (service + `#[Capability]`) and serves it to Pug pages, REST, the JS client and AI agents over MCP, with a token and a check of every channel. It uses `Route::action` and a web-only capability for what only a browser can do |
| Skill | `/caligrafy-quill:assistant [what the app is about]` | Sets up Snap Cards and the assistant (2.23.0). It adds `Route::snap();`, runs `php caligrafer.php snap install` and writes `application/config/snap.php` hints from the app's capabilities (titles, columns, the assistant's lines, Home's insights, alerts and things to browse, when an action applies). It marks slow capabilities `async: true`, adds the queue and routines jobs, asks before setting an Anthropic API key, and checks `/assistant` and `/snap` |
| Skill | `/caligrafy-quill:new-app <app\|create\|bot\|facedetect\|ml> <name>` | Scaffolds a client app with caligrafer and wires its page and data routes |
| Skill | `/caligrafy-quill:mobile [name] [publish]` | Gives the project an iOS and Android app (2.27.0). It runs `php caligrafer.php mobile <name>` (Vue + Capacitor 8) and adds `Route::mobile`, so people sign in through the site and the app calls the capabilities as them. It sends push to phones through `Notify`, runs the app on a simulator, and sends the store builds to TestFlight and Google Play (fastlane on a Mac or GitHub Actions). It also walks the owner through the Apple and Google accounts, keys and secrets |
| Skill | `/caligrafy-quill:design [style\|off]` | Restyles every page to match a design style. It reads the selected `DESIGN.md` (in `framework/design/`, with 84 vendored styles from VoltAgent/awesome-design-md and local ones such as `interstellar`, or the project's own in `application/design/`). It writes one override stylesheet, `public/css/designs/<style>.css`, loaded after the Caligrafy ones, sets `DESIGN_STYLE`, and checks the pages in a browser at desktop and phone width. `off` brings the Caligrafy look back. Worked light and dark examples are in `examples/` |
| Skill | `/caligrafy-quill:server <start\|stop\|status>` | Runs the Docker dev server through `.bin/caligrafer`, with port-clash and `.env` checks, and troubleshooting (port overrides, corporate TLS proxies) |
| Skill | `/caligrafy-quill:db <script.sql\|tables\|query "...">` | Runs SQL scripts and migrations in the `mysql` container (or local MySQL), with safety checks for destructive scripts. A change to a table that has data becomes a migration |
| Skill | `/caligrafy-quill:deploy [app-name] [--own-server]` | Puts the project online. It checks that the project is ready (Dockerfile, `composer.lock`, no secrets in git, `create_db.sql` safe to run again, pushed), then deploys it to Caligrafy Cloud (`https://<name>.caligrafy.com`) or prepares it for Coolify or Docker |
| Skill | `/caligrafy-quill:marketplace [app-name]` | Packages an app hosted on Caligrafy Cloud for the marketplace of caligrafy.com. It reads the whole code and writes one private file, `.caligrafy/marketplace.json`, with the title, the description, the key pages to screenshot, the prompt that recreates the app and an estimated price window from a market study. Then `php caligrafer.php cloud submit` sends it to Caligrafy and redeploys the app. The maker earns 25% of every sale |
| Skill | `/caligrafy-quill:update [version]` | Updates the project to the latest release, or to the one given. It runs `php caligrafer.php update --check`, then `update` (framework, untouched release files, `composer.json`, `.gitignore`, new `.env` settings, `upgrade --apply`). It merges every `.caligrafy-new` file into the project's own version, and checks the project with `doctor`, `check` (2.37.0+) and the release notes |
| Agent | `caligrafy-reviewer` | Reviews Caligrafy code against the framework's real behavior |
| Hook | PostToolUse `php -l` | Syntax-checks every `.php` file Claude writes or edits (skipped when PHP is not installed) |

## Install

It installs itself: the Quill repository ships `.claude/settings.json`, which registers this folder's marketplace
(`.claude-plugin/marketplace.json` at the repo root) and enables `caligrafy-quill@caligrafy`; `initialize` gives a project's source its own name, `caligrafy-<folder>-<4 hex>`, and `php caligrafer.php plugin` registers it (G97). Open the project in
Claude Code and accept the folder trust prompt.

Manual install from GitHub:
```
/plugin marketplace add caligrafy/caligrafy-quill
/plugin install caligrafy-quill@caligrafy
```
or from a shell: `claude plugin marketplace add caligrafy/caligrafy-quill && claude plugin install caligrafy-quill@caligrafy`.

Local development: `claude --plugin-dir ./claude-plugin`, and `claude plugin validate ./claude-plugin --strict`.

## Updating the knowledge

The numbered files of `skills/caligrafy/reference/` (`NN-*.md`) and `wiki-sidebar.md` mirror the wiki
(https://github.com/caligrafy/caligrafy-quill/wiki) with a source link at the top of each. Refresh them from a wiki clone:
```
git clone https://github.com/caligrafy/caligrafy-quill.wiki.git ../caligrafy-quill.wiki
python3 claude-plugin/scripts/sync-wiki.py ../caligrafy-quill.wiki            # rewrite the mirrors
python3 claude-plugin/scripts/sync-wiki.py ../caligrafy-quill.wiki --check    # exit 1 when a mirror is stale
```
The script keeps each mirror's "Verified against framework source" note. `api-reference.md` and `gotchas.md` are
written from the framework source: update them when `framework/` changes (and run `./qa/run.sh`), then bump
`version` in `.claude-plugin/plugin.json`.

## Changelog
- **1.55.3** - Caligrafy Quill 2.43.3: `check` reports a cast in a Pug attribute only where it breaks the page, directly in the attribute list, not inside a call or parentheses of its own (G211).
- **1.55.2** - Caligrafy Quill 2.43.2: Caligrafy on MAMP (tokens through FastCGI, the JS client in a folder, the `mod_rewrite` warning, G212), `check` reports a cast inside a Pug attribute (G211), Stripe 24 and Guzzle 8 for the add-ons.
- **1.55.1** - Caligrafy Quill 2.43.1: a Snap card for a record with no title field no longer prints a PHP deprecation in `php caligrafer.php test`.
- **1.55.0** - Caligrafy Quill 2.43.0: Snap cards inside Claude, ChatGPT and VS Code chats through MCP Apps, in the agent's own look (opt-out `['cards' => false]`, `card: false`), MCP 2026-07-28 next to 2025-11-25 on the same address (G209), and agents connect with the person's sign-in and Allow (OAuth, `Mcp\OAuth`, G210).
- **1.54.1** - Caligrafy Quill 2.42.1: the iPhone steps of `Notify.guide()` follow the browser (Safari 26, older Safari, Chrome, an app's own browser) with Apple's icons (G208).
- **1.54.0** - Caligrafy Quill 2.42.0: `manifest_link()` and the `manifest-missing` check, so layouts of their own can be installed; `Notify.guide()`, the iPhone steps to the Home Screen that `Notify.enable()` shows (G208).
- **1.53.1** - Caligrafy Quill 2.41.1: emails are UTF-8, and `Notify::html()` takes the button as `[label, url]` or `['label', 'url']`, in the API reference and the reviewer (G207).
- **1.53.0** - Caligrafy Quill 2.41.0: `SESSION_DOMAIN`, one sign-in across the subdomains of an app, in the API reference, the security defaults, the update skill and the reviewer (G206).
- **1.52.5** - The production image's response cache keeps only the app's own answers: a stale copy of a file Apache served could come back empty to every visitor (G205). Caligrafy Cloud lets everyone join a game of a marketplace app free (`/join`, `/play`, `/results`), G172.
- **1.52.4** - Behind a proxy (Caligrafy Cloud, Coolify), the production image gives every visitor their own address: limits per address no longer count everyone as one (G204).
- **1.52.3** - Caligrafy Cloud lets through what a page asks of its own address: a trial of the marketplace counts the pages opened, and a game already open plays to its end (G203).
- **1.52.2** - Caligrafy Quill 2.40.2: every page follows a gate that refuses its calls (`X-Caligrafy-Location`): a trial of the marketplace that ends while a game is open says so (G203).
- **1.52.1** - Caligrafy Quill 2.40.1: a SessionStart hook (`scripts/plugin-source.sh`) gives a fresh clone of the framework its own plugin source name at once, so it never takes `caligrafy` from the framework's own repository; `plugin --framework` and `--if-needed` in the API reference, the gotchas (G202) and the contributor steps.
- **1.52.0** - Caligrafy Quill 2.40.0: lists of records (`Caligrafy\DataList` and `+datalist`): past 20 records a search, quick filters with their counts and pages of 20, in the API reference, the UI guidelines, the idea, new-resource and new-capability skills and the reviewer (G201).
- **1.51.2** - Caligrafy Quill 2.39.2: the check of `Auth::accounts` no longer starts itself again when its own code asks whether someone is signed in (G200).
- **1.51.1** - Caligrafy Quill 2.39.1: `update` keeps the users files out of a project with `Auth::accounts` (G200).
- **1.51.0** - Caligrafy Quill 2.39.0: sign-in with accounts that live on another site (`Auth::accounts`, G200): no users table and no copy of anyone; caligrafy.com now keeps its accounts on Caligrafy Cloud only.
- **1.50.2** - Caligrafy Quill 2.38.2: an app on the marketplace can give people free access by email (its page under Listings on caligrafy.com, Free access, an optional end date), so its own users skip the 15-minute trial; G172 and the marketplace skill say so.
- **1.50.1** - Caligrafy Quill 2.38.1: the plugin added from GitHub for the whole computer is the other way in. In an empty folder, `/caligrafy-quill:idea` gets the framework first and then builds; inside a project it is turned off, so only the project's own copy runs. The Claude plugin directory reads a guidance-only edition on the branch `claude-plugin` (`qa/build-directory-plugin.py`: the caligrafy, plan and review skills in plain prose, which run nothing).
- **1.50.0** - Caligrafy Quill 2.38.0: public pages handed out from memory by the async server (the `cache` option with `ASYNC=on`, experimental, off by default), `ASYNC_CAPABILITIES`, `ASYNC_RENEW`, G198-G199. The Docker images run PHP 8.6 (`mbstring` is installed in them, G44).
- **1.49.4** - Caligrafy Quill 2.37.4: the idea skill looks at what the computer has before it asks for Docker. It uses Docker when it runs, or a local server (MAMP, XAMPP, LAMP) with PHP 8.3+, asks the person to start one that is installed, and offers Docker Desktop or MAMP, which the person installs, when there is neither. Its commands run wherever the project's server is.
- **1.49.3** - Caligrafy Quill 2.37.3: the plugin describes Caligrafy the way the site, the README and the course now do, as an AI-native framework that turns an idea into a real app for the web, phones and tablets, with code that is easy to learn, change and write yourself.
- **1.49.2** - Caligrafy Quill 2.37.2, for the Claude plugin directory and skills.sh: a short description, front matter that every YAML parser reads (the assistant, caligrafy and deploy skills and the reviewer agent quote their descriptions), and `metadata.internal` on the plugin's skills so that `npx skills add caligrafy/caligrafy-quill` offers the Agent Skills of `.agents/skills` once each. The Claude plugin directory reads a directory edition on the branch `claude-plugin` (`qa/build-directory-plugin.py`: the skills and the reviewer agent, no hook, scripts, reference pages, nor the idea, new-app, ship, update and marketplace skills, which download, run or send something as they work and which every project still carries; it fetches nothing, and names the project's own files by their `claude-plugin/` path); the new-capability skill's description is quoted, as its ` #` cut it short in YAML.
- **1.49.1** - Caligrafy Quill 2.37.1: the errors reference (65-errors.md, every code and message with its cause and fix) and G197 (only the framework's errors show their message in production).
- **1.49.0** - Caligrafy Quill 2.37.0: `php caligrafer.php check` in the CLI table of the API reference, G195 and G196; the idea, new-capability, new-resource, new-app, assistant, mobile, ship and deploy skills run it before they finish, the reviewer agent starts from its findings, and the update skill has the steps of 2.37.0.
- **1.48.2** - Caligrafy Quill 2.36.2: the update skill has the steps of every release from 2.24.0 (and 2.36.2's import map for client apps); the reviewer checks G154 to G192; the Snap SDK is added with `add snap` (G156); G66 and G190 updated; the API reference names `rate-limited`, the template versions, `snap views` and the 2.26 doctor checks; the skills cover `human: true` from page scripts, SPAs and phone apps, and the `'person'` test caller.
- **1.48.1** - Caligrafy Quill 2.36.1: the version lines and the release notes of the patch release (template and test library patches).
- **1.48.0** - Caligrafy Quill 2.36.0: G194 (a public form that sends email needs `human: true` and `=human()`, Turnstile for browsers driven by programs, `Human::once()` for one email per address); the API reference describes `Caligrafy\Human`, the `human` parameter of `#[Capability]`, `Route::auth`'s `human` option, the `human()` helper, `HttpCache::keepPrivate()`, the `HUMAN_*` and `TURNSTILE_*` settings and the test caller `'person'`; the idea, new-capability, update, deploy and marketplace skills and the reviewer apply the rule.
- **1.47.2** - Caligrafy Quill 2.35.2: the update skill updates the lock of an app in `public/<app>` (`npm update`, `npm audit`), since a release does not change an existing app's lock.
- **1.47.1** - Caligrafy Quill 2.35.1: the update skill rebuilds the dev server so that `doctor` can run `composer audit` inside Docker (G193 says so).
- **1.47.0** - Caligrafy Quill 2.35.0: G193 (`update` refreshes only the libraries a release changes; `doctor --only packages` runs `composer audit` and names the rest); the API reference describes the `packages` check; the update, deploy and ship skills run it before a project is called up to date or put online.
- **1.46.3** - Caligrafy Quill 2.34.3: the API reference says `Caligrafy\Mail` needs PHPMailer 7.4 or later, which fixes eight security advisories; `update` raises the requirement and runs `composer update phpmailer/phpmailer`.
- **1.46.2** - Caligrafy Quill 2.34.2: G192 (an arrow function in a Pug view works only on a `-` code line, elsewhere a fatal `unexpected token "isset"`); the API reference says `createCheckout()`'s `$payment_intent_data` is merged at the top level of the session (`line_items`) and `chargeSavedCard()`'s `$transfer` into the PaymentIntent (`receipt_email`).
- **1.46.1** - Caligrafy Quill 2.34.1: `createCheckout()`'s `$paymentType` sent as `allowed_payment_method_types` (G191, the payments page).
- **1.46.0** - Caligrafy Quill 2.34.0: saved cards in `Caligrafy\Payment` (`createCustomer`, `createSetupCheckout`, `savedCard`, `chargeSavedCard` with `requires_action`, `removeSavedCard`; `new Payment($client)` for tests), the payments page and the API reference, G191.
- **1.45.1** - Caligrafy Quill 2.33.1: `importmap(['three' => ...])`, a page's own import-map entries in the same map (G190, the views page).
- **1.45.0** - Caligrafy Quill 2.33.0: `importmap()` (every script under `public/js` at a versioned address, so a page never imports an old cached copy) in the API reference, the views page and the skills that write layouts; G190.
- **1.44.0** - Caligrafy Quill 2.32.0: Notify's in-app inbox (`Notify::inbox`, `unread`, `read`, `'inbox' => false`, the `notify_inbox` and `notify_read` capabilities, `Notify.inbox()` and `Notify.read()`) in the API reference and the notifications page; G189.
- **1.43.0** - Caligrafy Quill 2.31.0: Route::mobile's `view` (the consent page in the site's own look) in the API reference, the phone apps page and the mobile skill; G188.
- **1.42.0** - Caligrafy Quill 2.30.0: `MAIL_RATE_PER_HOUR` (the hourly email limit, `Mail::limited()`, `rate()`, `sentThisHour()`) in the API reference and the notifications page; G186 (a sign-in page shows a waiting message once), G187.
- **1.41.1** - Email works out of the box on Caligrafy Cloud: an app without its own `MAIL_HOST` sends from `<name>-app@caligrafy.com` (ship, deploy, notifications, G110).
- **1.41.0** - Caligrafy Quill 2.29.0: Stripe Connect transfers, `Payment::createTransfer()` (with an idempotency key), `retrieveTransfer()` and `reverseTransfer()`, in the API reference and the payments page.
- **1.40.1** - Caligrafy Quill 2.28.1: one `APP_LOCALE` in the template (`en_US` is read as `en`), the sign-up's password mismatch in the app's language, the JS client's `not_json` error.
- **1.40.0** - Caligrafy Quill 2.28.0: languages (`APP_LOCALES`, `application/lang/<code>.json`, `t()`, right to left, form messages per language, `Lang::money()`); the reference page Languages; G184-G185.
- **1.39.2** - Caligrafy Quill 2.27.2: `Route::mobile` in a project without accounts (CORS only, the apps call the public capabilities); the JS client's `X-CSRF-Token` allowed by the preflight; G183 (a phone app made of the site's own pages).
- **1.39.1** - Caligrafy Quill 2.27.1: `mobile` in the Docker server needs `--id` and `--url` when the project's name is unknown; the phone app's start and notification set-up as the template now does them; the course has 18 lessons (lesson 18: Bookshelf's iOS and Android app).
- **1.39.0** - Caligrafy Quill 2.27.0: phone and tablet apps. The `mobile` skill (`php caligrafer.php mobile`, `Route::mobile`, push to phones, store builds and the owner's accounts); the `ship` skill sends the store builds; the API reference's Phone and tablet apps section and Notify's phones; G175-G182 (what the iPhone simulator and the Android emulator showed).
- **1.38.3** - Caligrafy Quill 2.26.3: vlucas/phpdotenv 5.8.1 and PHPUnit 12.5.45; test outputs in the docs show PHPUnit 12.5.45.
- **1.38.2** - Caligrafy Quill 2.26.2: `SESSION_NAME` (G173), doctor's Google tag and session cookie warnings (G174), 15-minute trials on marketplace apps in the marketplace skill (G172).
- **1.38.1** - Caligrafy Quill 2.26.1: capability calls read a cached registry (1.75-1.9x faster on the web server); G171.
- **1.38.0** - Caligrafy Quill 2.26.0: the production image sized to its container (`PHP_PROCESSES`, persistent connections, preloading, `optimize`), the response cache (`cache:`), optional SDKs (`php caligrafer.php add <feature>`), N+1 prevention and token scopes on by default, the experimental async server (`ASYNC=on`, `async check`); the reference's Performance section, G164-G170.
- **1.37.0** - Caligrafy Quill 2.25.0: card views (`application/views/snap/<capability>.pug`): the `assistant` skill writes one for each main list and record from the app's pages and look; `snap views`, the `card` hint, G163.
- **1.36.1** - Caligrafy Quill 2.24.1: tests that fake the planner no longer feed the card designer (`Snap\Designer::$transport` fakes it; G162).
- **1.36.0** - Caligrafy Quill 2.24.0: a Snap card shows the page made for its capability (a part of it with `data-snap`), else a card designed for its data in the app's design system: the `assistant` skill marks views and writes `view` and `design` hints, the API reference and G161; `server` and `quickstart` print the ports this computer uses (`docker-compose.override.yml` included) and `php caligrafer.php server` works by hand: the server skill, the API reference, G78 fixed and G160.
- **1.35.0** - Caligrafy Quill 2.23.0: Snap Cards and the assistant (`Route::snap()`, `php caligrafer.php snap`, hints in `application/config/snap.php`, `#[Capability(async: true)]`): the new `/caligrafy-quill:assistant` skill sets it up end to end; Snap in the API reference and the idea, new-capability and update skills; gotchas G153-G159.
- **1.34.1** - Caligrafy Quill 2.22.1: builds without the useless npm step of a Composer plugin (G152); `update` carries `allow-plugins`.
- **1.34.0** - Caligrafy Quill 2.22.0: `Route::download` with `'as' => 'zip'` (many files as one archive, under a `root` folder), Vue 3.5.45, axios 1.21.1, Bootstrap 5.3.9, stripe-php 23; gotcha G151.
- **1.33.9** - Caligrafy Quill 2.21.9: `cloud create` finds the repository in Docker, `cloud extend` is right on an account with no limit, `running` in job history, and the secret check of `ship` and `deploy` prints nothing on a clean project.
- **1.33.8** - Caligrafy Quill 2.21.8: what the course walk found: quickstart stops when it fails, `app` and `create` refuse a folder that exists, number fields refuse lists and booleans.
- **1.33.7** - Caligrafy Quill 2.21.7: a full read of the wiki and the references against the code; route variables in `Route`; `signsInWith`; no key in the SPA template.
- **1.33.6** - Caligrafy Quill 2.21.6: new client apps load `app.js` with a version too.
- **1.33.5** - Caligrafy Quill 2.21.5: `loadVue()` loads a client app's scripts with a version that changes at each deploy. G147.
- **1.33.4** - Caligrafy Quill 2.21.4: UI guidelines for a top bar that never moves; how a session signed in, in the authentication reference.
- **1.33.3** - Caligrafy Quill 2.21.3: `AuthRoutes::signedInBy()`; the face login recipe no longer lets a face-only session change the face or add a passkey. G146.
- **1.33.2** - Caligrafy Quill 2.21.2: every skill, reference and the reviewer teach and generate the declared way (`Route::action`, no new controller); `client` leaves out web-only capabilities; G145.
- **1.33.1** - Caligrafy Quill 2.21.1: a JSON call to `Route::action` needs the page's CSRF token or an API token, signed in or not. Gotcha G144.
- **1.33.0** - Caligrafy Quill 2.21.0: `Route::action` and web-only capabilities (`webOnly: true`, `Caligrafy\Web`) for what a page or a form cannot say; `Route::bots`; `Route::page` `query` takes defaults. Gotcha G143.
- **1.32.0** - Caligrafy Quill 2.20.0: `Route::page` has `visitorsOnly`, `comeBack` and `query`; `Route::form` has `visitorsOnly`, `same`, `accepted`, `inputs` and `signsIn`; `Route::redirect` has `keepQuery`; `Route::auth` honors `?return=`.
- **1.31.8** - Caligrafy Quill 2.19.8: the session cookie is HttpOnly, and Secure on HTTPS.
- **1.31.7** - Caligrafy Quill 2.19.7: `upgrade` matches the whole controller name when it holds unused sign-in controllers.
- **1.31.6** - Caligrafy Quill 2.19.6: `Route::auth`'s `attemptsPerUser`, no sign-up link when there is no sign-up,
  `upgrade` holding unused sign-in controllers.
- **1.31.5** - Caligrafy Quill 2.19.5: `Route::auth`'s `level` option, `Route::download`'s `columns` option and its 422
  on inputs to fix.
- **1.31.4** - Caligrafy Quill 2.19.4: the sign-up page's human words and their `messages` keys (`mismatch`,
  `register_invalid`, `register_taken`, `registered`).
- **1.31.3** - Caligrafy Quill 2.19.3: `Route::auth`'s human sign-in messages and its `messages` option, the
  typed username kept, the user capabilities on the query builder, `upgrade` holding `AuthController` with Route::auth.
- **1.31.2** - Caligrafy Quill 2.19.2: face detection drawings on the faces with 16:9 cameras (`mediaSize()`),
  gotcha G142.
- **1.31.1** - Caligrafy Quill 2.19.1: gotchas G136-G141 (the client page's session cookie, the webhook
  capability guard, `select()` on models, GUMP's `;` parameters, tokens and `level`, custom validators outside
  `config.php`), the 2.19.1 fixes in the API reference, the AI recipes and the new-app AI chat as capabilities, the Vue
  SPA template without a key, the `db` and `server` skills corrected, the reviewer's 2.19.1 checks, and the wiki
  rewritten for 2.19 mirrored in the reference.
- **1.31.0** - Caligrafy Quill 2.19.0: skills build with declarative routes (`Route::form`, `auth`, `webhook`, `download`) and the
  query builder instead of controllers; the reviewer checks them; G122-G135.
- **1.30.2** - Caligrafy Quill 2.18.2: every skill, the reviewer agent and the references read again against 2.17 and 2.18:
  `db` writes migrations, `update` installs the new tables and fixes `tests/.gitignore`, `ship`, `idea`, `marketplace`
  and the reviewer check tests, migrations and background jobs.
- **1.30.1** - Caligrafy Quill 2.18.1: the reference pages without the banner image (only the wiki Home has it).
- **1.30.0** - Caligrafy Quill 2.18.0: migrations, background jobs, the cache, tests for apps, dependency
  injection and the class map; G118-G121; `new-capability`, `new-resource`, `idea` and `deploy` use them.
- **1.29.0** - Caligrafy Quill 2.17.0: compiled Pug views are cached between requests (`VIEW_CACHE=false` turns
  it off); G117 (a view copied with an old modification time).
- **1.28.5** - Caligrafy Quill 2.16.5: `ship` pushes and publishes over SSH on macOS's bash 3.2 (`github.sh` stopped
  with no message on an empty array); G116.
- **1.28.4** - Caligrafy Quill 2.16.4: going live with Stripe. `deploy` checks the live payment keys and webhooks; a
  test-mode webhook left on the production address fails (G115).
- **1.28.3** - Caligrafy Quill 2.16.3: password-protected apps on Caligrafy Cloud. `ship` and `deploy` take a locked
  app for an app online, `marketplace` says offering removes the password, `cloud apps` and `cloud status` print
  `[password protected]` (G114).
- **1.28.2** - Caligrafy Quill 2.16.2: the social card of every page, the footer one screen down, black icons; the
  `idea` skill writes the card of every new app (G112, G113).
- **1.28.1** - Caligrafy Quill 2.16.1: worked examples of a scheduled job and a notification; the `idea` skill plans
  and builds jobs and alerts, `design` checks the emails, `deploy` sets up notifications on an own server; G111.
- **1.28.0** - Caligrafy Quill 2.16.0: an unknown address answers 404, a wrong method 405 (G4, Routing, Helpers).
- **1.27.0** - Caligrafy Quill 2.15.0, notifications: `Notify::user()` to web push and confirmed email (in the design
  style), `notify.js`, the `notify_*` capabilities, `Route::notifications()`, `notify keys`; the Notifications page,
  the API reference, G109-G110; the `new-capability` skill writes alerts.
- **1.26.1** - Caligrafy Quill 2.14.1: Caligrafy Cloud runs the scheduled jobs; `cloud jobs` (list, run, history) and
  `cloud logs --jobs`; the `ship` skill checks the jobs of a shipped app.
- **1.26.0** - Caligrafy Quill 2.14.0, scheduled jobs: capabilities on a timer (`application/config/schedule.php`,
  `schedule` commands, `Context::system`, `caligrafy_job_runs`, the `scheduler` container); the `new-capability` skill
  writes jobs, the `deploy` skill runs them on an own server; Scheduled jobs page, API reference, G108; the 2.13.5 and
  2.13.6 release notes mirrored.
- **1.25.6** - Caligrafy Quill 2.13.6: the QA suite takes the first free ports from 8090 and 3316 (G38, Testing
  Caligrafy, Security and upgrading).
- **1.25.5** - Caligrafy Quill 2.13.5: a changed `create_db.sql` keeps its `ALTER TABLE ... ADD` lines (G68),
  `redirect()` to a full address (G107), Pug's vanishing `$40` and one-line `- if` (G105, G106, doctor warns), buttons
  of a page's own colored section (UI guidelines); caligrafy.com's Listings, Earnings, Tasks, Library, the three ways to
  get an app and Submit your idea (the `marketplace` skill, Putting it online, home); G1-G107.
- **1.25.4** - Caligrafy Quill 2.13.4: the `ship` skill knows Caligrafy's accounts: email as the username, signing in
  once the email is confirmed (the link again from the sign-in page), *Forgot your password?* with a 6-digit code.
- **1.25.3** - Caligrafy Quill 2.13.3: every form has `method='POST'`, also when a script sends it (gotcha G104, UI
  guidelines, the `idea`, `new-capability` and `new-resource` skills); field errors under their own field; G1-G104.
- **1.25.2** - Caligrafy Quill 2.13.2, Describe it. Approve it. Ship it.: the plugin, the `idea` skill and the
  `caligrafy` skill lead with the three steps; `idea` stops for a review before shipping when asked, puts each field's
  message under its field and signs in after signing up in its check; new banner; wiki mirrors synced.
- **1.25.1** - Caligrafy Quill 2.13.1: the Claude Code Plugin and Caligrafer mirrors say that `update` and `plugin`
  refresh Claude Code's copy of the plugin; G103 (a new skill missing after an update); the update skill restarts claude.
- **1.25.0** - Caligrafy Quill 2.13.0, selling an app: the new `marketplace` skill (reads the whole code, runs the app as
  a separate Docker project and walks it with `scripts/journey.sh` for 5 screenshots of its key features, a fake camera
  for camera apps, writes `.caligrafy/marketplace.json` with the title, description, the prompt that recreates the app
  and an estimated price window, then `php caligrafer.php cloud submit`); the Caligrafer, Putting it online and 2.13.0
  release notes mirrors; G102 (computed Pug attribute values).
- **1.24.4** - Caligrafy Quill 2.12.4: ui-guidelines and the Views mirror say that the top bar's Sign in / Sign out follow
  the session (`authorized()`), whatever the page's controller passes.
- **1.24.3** - Caligrafy Quill 2.12.3: the Caligrafer mirror says how `cloud account` and `cloud apps` show an unlimited
  Caligrafy Cloud account ("unlimited", "no end").
- **1.24.2** - Caligrafy Quill 2.12.2: the Testing Caligrafy mirror describes the `caligrafy-contributor` skill of the
  framework repository and the release notes page of each fix release.
- **1.24.1** - Caligrafy Quill 2.12.1: the offline page, the bot template and the modules of the older masters in
  Caligrafy's look (no skill change).
- **1.24.0** - Caligrafy Quill 2.12.0: a list and its detail side by side (`.cq-split > section.cq-split-main +
  aside.cq-split-detail`) in `ui-guidelines.md` (a part, a section with its markup, the checklist), the Views mirror
  (and its `.cq-split` example without `+` between strings), the 2.12.0 release notes.
- **1.23.0** - Caligrafy Quill 2.11.0: Caligrafy's new look. `ui-guidelines.md` builds every new page on the master
  `site.pug` with the classes of `layout.css` and `look.css` (title band, bands, `.cq-field`, `.cq-rows`, `.cq-tiles`,
  the account area), camera apps full screen with `camera.css`, the older card components for existing pages; the
  `idea`, `new-app`, `new-capability` and `new-resource` skills follow it; the `design` skill restyles the new look
  through its `--design-*` tokens; gotchas G98-G101 (no `+` between strings in Pug, `site.pug` for new pages, find
  elements by id under the top bar, versioned assets) and G73 (Checkout on new Stripe accounts); the Views, Design
  styles, Stripe, Face detection and Machine learning mirrors, and the 2.11.0 release notes.
- **1.22.2** - Caligrafy Quill 2.10.2: G97 says that `plugin` also removes a `caligrafy` registration made from the
  project's folder before `quickstart` renamed it.
- **1.22.1** - Caligrafy Quill 2.10.1: each project's plugin source has its own name (gotcha G97: one shared
  `caligrafy` name gave every project the first one's plugin); `php caligrafer.php plugin` in the API reference, the
  Caligrafer and plugin mirrors, and the Quickstart with Claude troubleshooting.
- **1.22.0** - Caligrafy Quill 2.10.0: `upgrade` checks for a newer release first and applies it like `update`
  (`--local`: this release's templates only); the `update` skill, the API reference and the Caligrafer, Security and
  upgrading mirrors say so; gotcha G96.
- **1.21.1** - Caligrafy Quill 2.9.2: gotcha G95 (the launcher passes arguments as typed and never initializes on its
  own; `initialize` keeps `.git` without `--yes`); the `server` skill and the Caligrafer mirror say so.
- **1.21.0** - Caligrafy Quill 2.9.0: the new `update` skill (`php caligrafer.php update`, then Claude merges the
  `.caligrafy-new` files); `update` in the API reference and the Caligrafer, Security and upgrading and plugin wiki
  mirrors; gotcha G94 (projects before 2.9.0 get the command once; what update never touches).
- **1.20.0** - Caligrafy Quill 2.8.0, design styles: the new `design` skill (`reference/surfaces.md`, the
  worked `examples/claude.css` and `examples/linear.app.css`); `ui-guidelines.md` on restyling; gotchas G92 (a style
  changes nothing until its stylesheet exists, never edit the Caligrafy stylesheets) and G93 (specificity, the sign-in
  button, SPAs, online); wiki mirror `26-design-styles.md`, and `design` in the Caligrafer and plugin mirrors.
- **1.19.1** - Caligrafy Quill 2.7.1: `Tokens::create()` takes the expiry as a Unix time (`Tokens::expiresAt()`,
  G91) in the API reference and the `idea` skill's token page; gotchas G1-G91.
- **1.19.0** - Caligrafy Quill 2.7.0, from an idea to online without hand-offs: the new `ship` skill and its
  `scripts/github.sh` (publish, push, deploy-key, login: SSH, then HTTPS with the GitHub CLI, then its browser
  approval, opened for the user); `idea` asks once, at the plan, and ships by itself; `deploy` points to `ship` and the
  browser-approved `cloud login`; pages call their routes with `apiHeaders()` in the recipes, `caligrafy` and
  `new-app` (G1, G27 updated); gotchas G87 (pages and the key that is off online), G88 (`cloud login` approved in the
  browser), G89 (a pipe hides the exit code), G90 (30 free minutes per new app, the deploy key file); reviewer check 3
  flags `'Bearer ' + apiKey` in pages.
- **1.18.0** - Caligrafy Quill 2.6.0: the quickstart from Composer on MAMP, XAMPP, LAMP or Docker (`composer
  create-project`, `created`, the launcher's choice of server, local addresses and MySQL settings) in the `server` skill,
  the API reference and the wiki mirrors; G86 (a local server's real web folder and ports, a Docker MySQL holding 3306).
- **1.17.1** - `ARCHITECTURE.md` rewritten for Caligrafy Quill 2.5.0 (the request lifecycle, `Capabilities::call`, the
  `Context`, each experience's adapter, the user capabilities, data and deployment, the design decisions); the
  `caligrafy` skill points to it for questions about how the framework itself is built.
- **1.17.0** - Caligrafy Quill 2.5.0, only capabilities touch models: `Route::page` and the page controller in the API
  reference, the main skill (map row, CRUD recipe and conventions capabilities-first) and the UI guidelines; the user
  capabilities (`list_users`, `get_user`, `update_user`, `delete_user`, `register_user`, `CaligrafyUsers::ADMIN_LEVEL`)
  and the controllers on them; error codes 1005 and 1006; `/caligrafy-quill:new-resource` rewritten capabilities-first
  (no controller on the model); `idea` and `new-capability` build pages with `Route::page`; G74 updated, gotchas
  G80-G85 (upgrade holds the user capabilities, `register_user` web and cli only, `ADMIN_LEVEL`, `Route::page` data and
  `notFound`, auth for `signedIn`/`level`, the legacy key and ownerless tokens never manage users); reviewer check 20; wiki mirrors, including the 2.5.0 release notes.
- **1.16.1** - What building an application with `/caligrafy-quill:idea` showed: gotchas G74-G79 (views on closure
  routes need `authorized` passed, sign-up usernames are letters and digits only, `service` without `--scope` writes
  an empty scope, `token revoke` takes the bare number, `quickstart` prints port 8080 even when remapped, tokens for an
  application online come from a page); the `idea`, `new-capability` and `server` skills refer to them; reviewer
  check 19 for applications built from an idea and put online.
- **1.16.0** - The Quickstart with Claude: the new `/caligrafy-quill:idea` skill takes an idea to an application
  online (plan, tables, capabilities, sign-in, a page on the page components, REST, MCP and a token page so agents
  can use the app online, checks of every experience, GitHub, Caligrafy Cloud); the `caligrafy` skill points to it;
  wiki mirrors, including Quickstart with Claude.
- **1.15.0** - Caligrafy Quill 2.4.0, putting a project online: the new `/caligrafy-quill:deploy` skill (readiness
  checks, then Caligrafy Cloud or an own server); `php caligrafer.php deploy` and `cloud` in the API reference and the
  `caligrafy` skill; gotchas G67-G73 (`.env` as a file only, `create_db.sql` run again when changed, `composer.lock`,
  sessions and uploads volumes, MySQL 8.4 memory, `cloud login` in a terminal, Stripe Managed Payments tax codes);
  G60 and the UI guidelines follow the page components' sign-in look; wiki mirrors, including Putting it online and
  the 2.4.0 release notes.
- **1.14.0** - Caligrafy Quill 2.3.0: `php caligrafer.php call` (try a capability in one line) in the API reference,
  the `caligrafy` skill and `new-capability`; the new `upgrade` reports (settings, Bootstrap 3) and `--keep`, the
  doctor warnings (`APP_DEBUG` over HTTPS, `CRYPTO_PAY_KEY`) and `DB_TIMEZONE`; G61, G62 and G65 updated for the
  fixes; the `new-app` skill knows the app template uses the JS client; wiki mirrors, including the 2.3.0 release notes.
- **1.13.2** - The `npm install` vulnerabilities of Vite apps (G66): the `minimatch` override that the template now
  has, and the warning never to run `npm audit fix --force`; the `new-app` skill and the wiki mirror of 9.8.1.
- **1.13.1** - What building the Caligrafy course on 2.2.0 uncovered: one card per page (`ui-guidelines.md`, G61); the
  `new-app` skill now builds Vue apps and the Vite SPA on the generated JS client instead of the template's axios +
  shared key (refused once `LEGACY_API_KEY=false`), with the SPA's dev proxy for `/capabilities`, hash history and
  `<router-view :key="$route.fullPath">` (G63), and says that `caligrafer create` in Docker does not install the
  packages (G62); `fetch()` versus `parameters()` in controllers (G64) and audit versus MySQL times (G65); the skill
  map points to the Caligrafy course; wiki mirrors of Views, SPA routing and Getting Started.
- **1.13.0** - Caligrafy Quill 2.2.0: `.bin/caligrafer quickstart` (one command from a fresh project to a working
  build-once application, optional Tasks example) and `php caligrafer.php sql` in the API reference, the `caligrafy`
  skill, the `server` skill and `new-capability`; wiki mirrors of the new Start here pages (Quickstart, How
  Caligrafy works, Your first capability), of the new Caligrafer page (every command in one place) and of the rewritten
  Home, sidebar and pages.
- **1.12.0** - Caligrafy Quill 2.1.3: UI guidelines (`reference/ui-guidelines.md`): every new page or client app is
  built with the page components of `tokens.css` (`main.cq-page > .cq-card`, `.cq-form`, `.cq-tabs`, `.cq-list`),
  with a worked example and a checklist (desktop and phone check). Used by the `caligrafy` skill (workflow rule 8),
  `new-resource`, `new-capability`, `new-app`, the reviewer (check 18) and `AGENTS.md`; gotchas G59 (fixed header),
  G60 (theme overrides on `.card` and `w-100`).
- **1.11.2** - Caligrafy Quill 2.1.2: `framework/interfaces/` (Rest, Client, Mcp) in the API reference and the
  project layout; gotcha G58 (old copies of the moved files are skipped, doctor warns); G1-G58.
- **1.11.1** - Caligrafy Quill 2.1.1: `application/services/` in the project layout (shipped empty by the template,
  added by `upgrade --apply`) and in the API reference; the plugin, marketplace and wiki descriptions present
  Caligrafy as the "Build Once, Experience Everywhere" framework, with its banner; wiki mirrors synced.
- **1.11.0** - Build once (Caligrafy Quill 2.1.0): new `/caligrafy-quill:new-capability` skill; wiki mirrors of
  "11. Build Once: Services, Capabilities and MCP" and "Release notes: 2.1.0"; API reference of `Service`,
  `#[Capability]`, `Capabilities`, `Context`, `Tokens`, `Audit`, `Rest`, `Mcp\Server`/`Http`, `Client` and the new
  Caligrafer commands; gotchas G50-G57 (the public legacy key, closure routes, service inputs, scopes vs levels,
  the CSRF header, whole-row session check, MCP, connect on first use); reviewer check 17; SKILL.md workflow rule.
- **1.10.0** - Caligrafy Quill v2.0.0, the first tagged release: `Caligrafy\Framework::VERSION`, `php caligrafer.php version`
  (works without `vendor/` or `.env`), the version on the first line of `doctor` (`"version"` in `--json`), `CHANGELOG.md`
  and semantic versioning; `composer create-project` without `-s dev`. API reference, SKILL.md and the wiki mirrors updated.
- **1.9.3** - Face login: the `blink` liveness challenge is removed (unreliable on real cameras; `liveness()` refuses it);
  the server picks 2 of `turn-left`, `turn-right`, `smile` in a random order (`FaceLogin::$count` 2) and `liveness()`
  passes only with the 3 prints `FaceLogin::verify()` needs. New face login UI in the recipe and the QA fixture, in the
  Caligrafy black and white look: Sign in / Enrol tabs, oval face guide with placement hints, prompts on the video,
  liveness started when the face is in the oval, password sign-in and account creation on the page
  (`/facelogin/password`, `/facelogin/register`, with the lockout). Recipe, API reference, G42, new-app skill, wiki
  9.9.2 and the October 2026 release notes updated.
- **1.9.2** - Fast Docker server: `server start` no longer forces a rebuild (`docker compose up -d`), new `server rebuild`,
  slim Dockerfile (5 system libraries over HTTPS with HTTP fallback, `--no-install-recommends`, no rebuilt built-in
  extensions), `.dockerignore`; `initialize` stops when the application template cannot be copied. Server skill,
  API reference and Getting Started updated.
- **1.9.1** - Documentation of the October 2026 changes: new wiki pages "Release notes: October 2026" (upgrade
  checklist, every change with what to do in new and existing projects, compatibility summary) and "Testing Caligrafy"
  (QA phases, `qa/unit`, mocks, adding tests, release process), mirrored as `11-release-notes-october-2026.md` and
  `12-testing-caligrafy.md` and listed in the skill index. Wiki pages reviewed against the source (installation commands,
  Vue 3 examples, AI method signatures, error status codes, payments, authentication paths) and mirrors synced.
  G25: `initialize` always rewrites `APP_ROOT`; server skill: `APP_ROOT=` for dev-box. Skill: PHP >= 8.3.
- **1.9.0** - Install to home screen: web app manifest, optional offline service worker (`PWA_SERVICE_WORKER`),
  `modules/install.pug` (Chrome/Edge/Android install button, iOS hint), doctor web app check. Face login security:
  `FaceDetector.liveness()` challenges, `Caligrafy\FaceLogin` single-use nonces and anti-replay checks, passkeys
  (`Caligrafy\Passkey` on lbuchs/webauthn, `public/js/services/passkey.js`); recipe rewritten. Agent providers:
  Groq, Together, Fireworks, OpenRouter, Ollama and custom OpenAI-compatible endpoints (`AGENT_PROVIDER`,
  `AGENT_MODEL`...), `Agent::models()`, doctor `agent` check; Llama examples. G40, G42, G17/G33, API reference,
  recipes, new-app skill and reviewer updated.
  G38 `QA_NO_BUILD=1`; G49 `.env` comments on their own line; server skill: image build killed during apt-get.
- **1.8.1** - G38: the QA suite runs the new PHPUnit unit tests of the framework core (`qa/unit`, `vendor/bin/phpunit`).
- **1.8.0** - `php caligrafer.php doctor` (`.bin/caligrafer doctor`): read-only health check of the project and of the
  services in `.env` (database, OpenAI and Groq keys and models, Stripe mode, Coinbase, Watson, SMTP EHLO) with masked
  secrets, key-format warnings, TLS/DNS/timeout hints, `--only`, `--json` and `--env`. Documented in the api-reference
  Caligrafer CLI table, the server skill troubleshooting (run doctor first), the caligrafy workflow rules and the AI recipe.
  Troubleshooting (gotchas), db and new-app skills point to `doctor`.
- **1.7.1** - The signed-in header keeps the Bootstrap 3 column padding and the title next to the menu icon on phones
  (`theme.css`, QA check); G40 and the Views page document it.
- **1.7.0** - Explicit layout classes: the Pug layout body is `body(id='gesturize' class='caligrafy-layout')` and the
  Bootstrap 5 compatibility layer of `theme.css` scopes its heading margins to `body:where(#gesturize, .caligrafy-layout)`
  (the id stays an alias for older layouts). Client apps that reuse the Caligrafy header add `header.caligrafy-header`
  instead of a custom title margin (G40, new-app). Compat rules that override a same-selector Bootstrap rule are
  prefixed with `html`, so they no longer depend on the stylesheet order; the look is unchanged (measured).
- **1.6.0** - Namespaced controllers: G47 is fixed. The example controllers of `application/controllers/core/` are in
  `Caligrafy\Controllers`, routes accept fully qualified controllers (`'Shop\OrderController@show'`), and a short name that
  is not a declared class falls back to `Caligrafy\Controllers` so old routes keep working; relationships with namespaced
  models use the short name for default foreign keys. API reference (Route, Controller), G19, reviewer item 15,
  new-resource, new-app and the recipes updated; wiki 2, 8 and 9.5 updated.
- **1.5.0** - `php caligrafer.php upgrade [--apply] [--force <path>]`: API reference Caligrafer CLI section (statuses,
  manifest `application/.caligrafy-manifest.json`, `framework/settings/template-history.json`, backups, routes `catch`
  patch, client app report), G39 and the skill workflow recommend it for older projects; wiki 9.5 and 1 updated.
- **1.4.1** - Framework errors use real HTTP status codes: G48 is fixed (401 for 1004, 403 for 3000, 404 for 1001,
  405 for 1000, 500 for other errors, PHP fatals and uncaught exceptions with the message only when `APP_DEBUG=true`;
  JSON body `{"error": {"code", "message"}}` for API calls, unchanged `[ERROR ...]` text for HTML). API reference
  error section (`Errors::handle()`, `Errors::status()`, `Errors::raise()`), AI chat recipe and reviewer item 15
  updated; upgrade note for the `catch` of older `web.php` files.
- **1.4.0** - End-to-end recipes: `reference/recipes-ai-apps.md` (OpenAI chat with filtered and capped history,
  OpenAI errors returned as `response['error']` with `api_success` true, live OpenAI and Groq model lists validated
  by regex, gpt-image images as data URLs and the 30 s `httpRequest()` timeout, Groq chat and vision from a validated
  data URL, Vue chat UI in the Caligrafy look) and `reference/recipes-face-login.md` (encrypted face prints,
  enrolment checks, server-side matching, lockout in UTC, `Auth::authorize`, FaceDetector client, security limits),
  linked from the caligrafy and new-app skills. server skill: troubleshooting for port clashes
  (`docker-compose.override.yml` with `ports: !override`) and corporate TLS inspection proxies (corporate root CA
  mounted into the container). new-app description names @vladmandic/face-api 1.7.15 instead of face-api.js.
- **1.3.0** - `FaceDetector` camera control and face prints (`autoStart: false`, `startStream()` with camera errors,
  `streamError`, `stopStream()`, `faceprint()`) documented in G42 and the API reference; Bootstrap 5 buttons in the
  Caligrafy black and white look and the 150px form buttons (G40); new gotchas G47 (controller names that collide with
  the framework examples) and G48 (framework errors served with HTTP 200); reviewer item 15. Bootstrap 5 layout compatibility in G40 (full-width container, header title, grid breakpoints,
  card borders and colors), SPA template on Bootstrap 5. new-app skill: FaceDetect camera errors and face prints, Caligrafy
  black and white look for client apps. FaceDetector streams into the live video element (`resolveMedia()`).
- **1.2.0** - Follows the library upgrade: gotchas G40-G46 (Bootstrap 5 without jQuery, ML Core 2.0 on ml5 1.4 / p5 2.3,
  @vladmandic/face-api, Coinbase Business, PHP 8.3+ / Docker PHP 8.5, Pinia, integration `.env` keys) and updated
  G16, G22, G31-G33, G36, G37; API reference updated (Assistant 2.0 on Responses + Conversations, OpenAI GPT-6 and
  gpt-image-2, CryptoPayment 2.0, Payment Element and checkout `url`, Groq defaults, watsonx `WATSON_URL`, Docker
  images, pinned front-end libraries); new-app skill uses Node 20.19+ and Pinia; reviewer checks for Bootstrap 3
  classes, jQuery, Vuex and retired APIs; all changed wiki pages mirrored.
- **1.1.0** - Follows the framework security release: gotchas G34-G39 (server-file protection, client-app template,
  Watson bot on Vue 2, payments, QA suite, upgrading old projects), fixed items marked **Fixed**, API reference
  updated (Model bindings, `Database::dsn`, `uploadFile` allow-list, `OpenAI::command/type`, Assistant polling),
  wiki pages 9.5 Security and Upgrading and 10 Claude Code Plugin mirrored, `scripts/sync-wiki.py`, reviewer checks
  for uploads, `constant()` on user input, outdated templates and Vue 2 syntax.
- **1.0.0** - Initial release.
