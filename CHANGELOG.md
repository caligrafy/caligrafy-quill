# Changelog

Every release of Caligrafy Quill is listed here. The project follows [semantic versioning](https://semver.org): a
major version can break existing projects, a minor version adds features, a patch version only fixes bugs. Each
release is a git tag `v<version>` (on [GitHub](https://github.com/caligrafy/caligrafy-quill/tags) and
[Packagist](https://packagist.org/packages/caligrafy/caligrafy-quill)), and `Caligrafy\Framework::VERSION` holds the
same number. Check the version of a project with `php caligrafer.php version`.

## [2.43.3] - 2027-01-01

### Fixed
- `php caligrafer.php check` reported every cast inside a Pug tag's attributes (`pug-cast`, G211), also those that
  compile: a cast inside a call or parentheses of its own, such as `value=number_format((int) $p / 100, 2)` or
  `selected=((int) $n === 1)`. It now reports only a cast directly in the attribute list, the one that breaks the
  page. Found when the apps moved to 2.43.2: caligrafy.com, Call the Table and YumHour had four such lines, all working.

## [2.43.2] - 2027-01-01

### Fixed
- MAMP and other setups that run PHP as CGI or FastCGI: personal access tokens, phone apps and AI agents were refused with 401 because PHP never received the `Authorization` header. The root `.htaccess` now hands it over (`RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]`), and `Request` reads `HTTP_AUTHORIZATION` or `REDIRECT_HTTP_AUTHORIZATION` when `getallheaders()` has none. `Request::headers()` builds the headers from `$_SERVER` where `getallheaders()` does not exist (G212).
- The JS client of an app served from a folder (`APP_ROOT`, such as MAMP's `http://localhost:8888/myapp`) called `/capabilities` at the root of the host. Its `baseUrl` now defaults to the application's root, read from the module's own address (everything before `/public/`); at the root of a site it stays `''`, and `configure({ baseUrl })` still wins. Run `php caligrafer.php client` after updating (G212).
- `quickstart --local` on MAMP warns when Apache does not load `mod_rewrite`, `mod_headers` or `mod_mime` (MAMP 7 ships with `mod_rewrite` off, so every page but the home page answered 404) and names the line to uncomment (`Quickstart::modulesOff()`, G212).

### Added
- `php caligrafer.php check` reports a cast such as `(string)` or `(int)` inside a Pug tag's attributes, which Phug cannot compile (`pug-cast`, error, G211).

### Changed
- `add payments` installs stripe/stripe-php ^24.0 (Stripe API 2026-12-16.endive; only additive changes since 2026-09-30.endive), and `push` and `snap` accept guzzlehttp/guzzle ^7.9 || ^8.0 (Guzzle 8; an app that also uses `add ai` stays on Guzzle 7, which lucianotonet/groq-php needs). `update` leaves a project's installed add-ons as they are (G193): the release notes give the `composer require` lines.
- Checked on MAMP 7.6 with PHP 8.5.12 (install, quickstart, pages, REST, MCP with a token, sign-up and sign-in) and on PHP 8.6.1. Phug 1.x still prints PHP 8.5 and 8.6 deprecations while compiling a view; pages hide them (`error_reporting` in `index.php`).

## [2.43.1] - 2026-12-31

### Fixed
- A Snap card designed for a record with no title field (a loan, a row of numbers) no longer raises PHP 8.5's "Using null as an array offset is deprecated", which showed in `php caligrafer.php test` as `OK, but there were issues!` (`Snap\Designer`, the same fix 2.43.0 made for the subtitle). Apps never showed it. `qa/unit/SnapTest.php` covers it.

## [2.43.0] - 2026-12-31

### Added
- Snap cards inside AI agents' chats (MCP Apps, `io.modelcontextprotocol/ui`). Every tool of `Route::mcp()` names one card view, `ui://caligrafy/card` (`resources/list`, `resources/read`, `text/html;profile=mcp-app`, `framework/views/mcp/card.html`), and every `tools/call` answer carries its Snap card in `_meta["caligrafy/card"]`. Claude, ChatGPT and VS Code draw it in the conversation with their own colors, fonts and theme (the host's CSS variables): a list whose rows open their record, a record with Change and Delete, a form to fill when an input is missing or invalid, choices and pages. What the card does goes back through the agent as a tool call, with the same token, scopes, validation and audit log, and the agent is told what the person did. Destructive actions ask once more in the card. The card loads nothing from elsewhere and opens no connection of its own. The text and `structuredContent` of the answers are unchanged, so agents without MCP Apps see no difference (G209).
- The tool `caligrafy_card` (`visibility: ["app"]`, read-only): the form of a capability the token may call, for the card's Change and Add buttons.
- `Route::mcp($route, ['cards' => false])` turns the cards off for an endpoint, and `#[Capability(..., card: false)]` for one capability. `Mcp\Server` takes the same option.
- MCP 2026-07-28, the stateless version, next to 2025-11-25 and older on the same endpoint. A request with `io.modelcontextprotocol/protocolVersion` in its `params._meta` is answered statelessly: `server/discover`, `tools/list`, `tools/call`, `resources/list` and `resources/read`, with `resultType`, the server's name in `_meta`, and cache hints (`ttlMs`, `cacheScope`) on lists and reads. Over HTTP the `MCP-Protocol-Version`, `Mcp-Method` and `Mcp-Name` headers must match the body (`-32020`, 400), an unknown version answers `-32022` with the supported ones (400), and a method of the older era answers 404. Every other request keeps the `initialize` flow, which also gains `resources/list` and `resources/read` (G209).
- `Cards::$structureOnly`: cards without the app's own card views or page parts, for a screen that gives them its own look.
- People connect Claude, ChatGPT and other agents to an app with their own sign-in (`Caligrafy\Mcp\OAuth`, MCP authorization with OAuth 2.1 and PKCE). In an application with accounts, `Route::mcp('/mcp')` answers the discovery addresses (`/.well-known/oauth-protected-resource/mcp`, `/.well-known/oauth-authorization-server`), lets agents register themselves (`/oauth/register`), shows the sign-in and an Allow page that names the agent and the site it goes back to (`/oauth/authorize`), and trades the code once, with its PKCE verifier, for a personal access token of that person, "Agent: <name>" (`/oauth/token`). ChatGPT accepts no other way, and Claude's connectors take a pasted token only for some accounts. `['oauth' => false]` keeps tokens only; `['oauth' => ['scopes' => [...], 'days' => 30, 'view' => 'Auth/agent']]` narrows it. New tables `caligrafy_oauth_clients` and `caligrafy_oauth_codes` (`php caligrafer.php platform install`, run by every deploy). `qa/unit/McpOAuthTest.php` and the QA suite's HTTP tests cover it (G210).
- `qa/unit/McpAppsTest.php`.

### Changed
- `Mcp\Http` passes the request headers to the server and answers with the HTTP status it sets.
- `Mcp\Http`'s 401 names the resource metadata (`WWW-Authenticate: Bearer resource_metadata="..."`) when agents can sign in, and its description says to sign in or send a token.
- The capability cache is version 2 (the new `card` flag): it is built again once after the update.
- PHPMailer 7.5.3.

### Fixed
- `curl_close()` calls are gone (deprecated since PHP 8.5, no effect since 8.0), and a card built from an answer without a subtitle no longer uses null as an array key (deprecated since PHP 8.5). Pages never showed these notices (`index.php` leaves deprecations out).
- The agent eval's router for PHP's built-in server gives the address in the query string, as Apache's rewrite does, which the framework reads since 2.38.0: every address had answered the home page there. Its acceptance scripts no longer let PHP's deprecation notices spoil their JSON.

## [2.42.1] - 2026-12-24

### Fixed
- The iPhone steps of `Notify.guide()` follow the browser they run in. Safari on iOS 26 hides Share under the round ⋯ button next to the address and asks whether to open the site as a web app (which alerts need), older Safari shows Share in its bar, Chrome, Edge and Firefox have their own Share, and the browser inside another app (Gmail, Instagram) cannot add to the Home Screen at all: the page has to be opened in Safari first, with a Copy the link button. Add to Home Screen can hide behind + or View More. The icons are Apple's (the ⋯ button, Share, the square with +), the title says iPhone or iPad, and the words take `{device}`; new text keys `more`, `other`, `webapp`, `inapp`, `copy`, `copied`, and `browser` shows one case (G208).

## [2.42.0] - 2026-12-24

### Added
- `manifest_link()`: the link to the web app manifest (`public/manifest.webmanifest`), printed once per page whatever prints it. `site.pug` and `layoutblocks.pug` use it, and the shared module `modules/metadata.pug` (the social card) prints it too, so a layout of the project's own that includes it can be installed and, on an iPhone, added to the Home Screen, where web push works. `qa/unit/ManifestLinkTest.php` tests it (G208).
- `php caligrafer.php check` warns `manifest-missing` about a layout of the project's own (a view starting with `doctype`) that neither prints `manifest_link()`, links `rel='manifest'` nor includes the metadata module (G208).
- `Notify.guide({ name, text })` in `public/js/notify.js`: a dialog with the three steps to add the site to the Home Screen of an iPhone or iPad, the only place Apple lets a site send alerts. `Notify.enable()` shows it when the status is `install-needed`; `Notify.enable({ guide: false })` keeps the page's own message (G208).

### Changed
- The templates `site.pug` and `layoutblocks.pug` print `!= manifest_link()` instead of their own `link(rel='manifest')`. A project that changed them keeps its version (`update` writes a `.caligrafy-new` next to it); its own link still works, and the metadata module then adds a second one, which browsers ignore: replace the line with `!= manifest_link()` to keep one.

## [2.41.1] - 2026-12-24

### Fixed
- Emails are UTF-8. `Caligrafy\Mail` left PHPMailer's default, ISO-8859-1, while every page and template is UTF-8: mail apps showed a curly apostrophe as `â€™` ("Karimâ€™s table") and broke accents and Arabic, in the subject and the body of every email an app sent (notifications, sign-up and password emails, `sendMail()`). The mailer now sends UTF-8, quoted-printable. Nothing to change in the code: update, then deploy again (G207).
- `Notify::html($title, $paragraphs, $button, $footer)` also takes the button as `['label' => ..., 'url' => ...]`, besides `[label, url]`. Given the first shape, it drew an empty colored button and a blank "Or open this address" line; it now draws the button, and draws none when the label or the address is empty. Its doc comment says what each parameter takes. `qa/unit/MailUtf8Test.php` tests both (G207).

## [2.41.0] - 2026-12-23

### Added
- `SESSION_DOMAIN`: one sign-in for an app reached at several subdomains. With `SESSION_DOMAIN=example.com`, the session cookie belongs to `example.com` and all its subdomains, so signing in at `example.com` also signs in at `shop.example.com` (same accounts, same session, signing out signs out of both). It is used only when the request's host is that domain or one of its subdomains: a copy of the app at another address (`localhost`, `<app>.caligrafy.com`) keeps a cookie of its own host. Empty, the default, changes nothing. `doctor` warns when the value is not a domain name (Session cookie). The `.env` template has it, `framework/helpers/session.php` holds the rule (`caligrafySessionDomain()`), and `qa/unit/DoctorSettingsTrapsTest.php` tests it (G206).

## [2.40.4] - 2026-12-23

### Fixed
- The response cache of the production image could serve an empty file to every visitor. A file Apache serves itself (a stylesheet, a script, an image) carries a `Last-Modified`, so `mod_cache` kept it for a lifetime it guessed from that date; once that copy was stale, the next request checked it again with the file, the check answered `304`, and the cache stored an empty body in its place, which every visitor then got until it expired again (a page without its stylesheet). `docker/production/cache.conf` now keeps only the app's own answers (the ones Caligrafy marks public, as it always meant to): `CacheDisable /public`, `/favicon.ico` and `/robots.txt`, and a request for part of an answer (`Range`) never stores one. Files are served straight from disk, which is as fast. Nothing to change in the code: `update` replaces the file, then deploy again; a `Dockerfile` changed by hand copies the same file and needs nothing more (G205).
- `qa/tests/cache_tests.sh <image>` runs the production image and asks for a file the ways browsers do (whole, part of it, compressed, revalidated) across several expiries of its cached copy: every answer must be whole.

## [2.40.3] - 2026-12-23

### Fixed
- Behind a proxy, every visitor had the same address. Caligrafy Cloud, Coolify and most hosts put Traefik in front of the app, so `REMOTE_ADDR` (and `$context->ip`, `AuthRoutes::ip()`) was the proxy's, and every limit per address counted all visitors as one: a game's limit of seats or new rounds per address stopped everyone at once, and sign-in's failure count was shared. The production image now turns on Apache's `mod_remoteip` (`docker/production/remoteip.conf`): the address comes from `X-Forwarded-For` when the connection comes from a private network, where the proxy runs, so a visitor who reaches the app directly cannot choose it. Nothing to change in the code: `update` adds the file and the new `Dockerfile` (a `Dockerfile` changed by hand gets `Dockerfile.caligrafy-new`: add `remoteip` to its `a2enmod` line and the two lines that copy and enable the file), then deploy again (G204).

## [2.40.2] - 2026-12-22

### Fixed
- A page whose calls a gate in front of the app refuses now says so. Caligrafy Cloud lets people try an app of its marketplace for 15 minutes; when a trial ended while a page was open (a game), its calls got a bare `401` and the app stopped with no message. Every page `view()` prints now starts with a small script (`View::GATE_SCRIPT`, `View::withGate()`): a `401` with the header `X-Caligrafy-Location` sends the page there, which Caligrafy Cloud uses to renew an owner's pass or to open the app's Buy panel on caligrafy.com. A `401` without that header is left to the page (G203).

## [2.40.1] - 2026-12-22

### Fixed
- A fresh clone of the framework no longer takes the Claude Code plugin source of the framework's own repository. A clone has the same files, so opening it in Claude Code pointed the name `caligrafy` at the clone, and the framework's repository (and a plugin added from GitHub) was read from it until the clone was set up or deleted. `PluginSource::isFramework()` now also needs the git-ignored mark `.caligrafy/framework-repository`, written by `php caligrafer.php plugin --framework` and by the QA suite; a plain clone gets its own name.
- The plugin runs `php caligrafer.php plugin --if-needed` each time Claude Code starts in a Caligrafy folder (a SessionStart hook): it gives a clone its own name, gives `caligrafy` back, refreshes an older copy of the plugin, and prints nothing when all is right.
- `doctor` warns in the framework's own repository when `caligrafy-quill@caligrafy` is read from another folder, and in a plain clone whose source is still `caligrafy`.

## [2.40.0] - 2026-12-22

### Added
- Lists of records: `Caligrafy\DataList::of($rowsOrQuery, $input, $options)` turns the records of a page (rows in hand, or a query of the query builder) into what the page shows. Up to 20 records, all of them. Past 20, a search that keeps the records holding every word typed, quick filters with the number each one holds among what the search found, and pages of 20. Filters are named (`filters`) or found in the rows (`group`), can show at any size (`always`), and an odd address shows the first page rather than an error. `DataList::link()` and `DataList::count()` help the view.
- `application/views/default/modules/datalist.pug`: the mixin `+datalist($list, $address)` shows it around the page's own rows: the search behind its icon, the filters on one row with their counts (an empty one greyed out), the line of what the search found with Clear the search, an empty state that leads to the filters where the search did find records, and the pages. `update` adds it to every project.
- `public/js/datalist.js`: the filters that do not fit on one row go in a More menu, and the list follows the typing without leaving the page. Without it, the search is a form and the filters scroll sideways.
- `public/css/layout.css`: the styles of the lists (`.cq-list`, `.cq-list-tools`, `.cq-list-search`, `.cq-filter-bar`, `.cq-filter-more`, `.cq-list-result`, `.cq-list-empty`, `.cq-pager`), and links in `.cq-segments`.

## [2.39.2] - 2026-12-22

### Fixed
- `Auth::accounts`: a `check` whose own code asks whether someone is signed in (an API client that signs out when the other site refuses it, for instance) no longer starts the check again in a loop. While the check runs, `authorized()` does not start another one.

## [2.39.1] - 2026-12-22

### Fixed
- `update` no longer adds the users table script, the user capabilities, or the sign-in and user administration views and controllers back to a project with `Auth::accounts`, which keeps no users. They show as `held`, and `--force` adds one anyway.

## [2.39.0] - 2026-12-22

### Added
- **Sign-in with accounts that live on another site.** `Auth::accounts('User', ['check' => ...])` in `web.php`, instead of `Auth::authentication('User', 'users')`, is for a site whose people sign in with their account on another site, such as a site next to Caligrafy Cloud. The site keeps no users table and no copy of anyone: `Auth::authorize($person)` takes the account as the other site gives it (an array with `id`, `username` and `permissions`), the encrypted session keeps it, and every 5 minutes (`every`) the `check` function asks the other site whether the account still exists. An account deleted there is signed out at its next page; when the other site cannot answer, the person stays signed in and it is asked again. `signedIn`, `level` and `comeBack` work as before. A token or a phone app of a person needs `find`. `Auth::external()` says whether it is on, and `Route::auth()` is refused with it, since it keeps passwords on the site.
- caligrafy.com now uses it: one Caligrafy account, kept on Caligrafy Cloud only. Deleting someone on caligrafy.com's Users page deletes their account everywhere, after a confirmation.

### Fixed
- A person deleted on a site that kept a copy of another site's account could still sign in, and was sent back and forth between the sign-in and the first page. With `Auth::accounts` there is no copy to get out of step (G200).

## [2.38.2] - 2026-12-22

### Changed
- **Free access on the marketplace (Caligrafy Cloud and caligrafy.com).** The owner and the maker of a listed app give people free access by email on its page under Listings (Free access), with an optional end date: they use the app with no 15-minute trial, its prompt, code and managed copy staying paid, and removing someone ends it at their next page. The plugin (G172, the marketplace skill) and the wiki (Putting it online, Deploying to Caligrafy Cloud) now say so, instead of only warning that an app's own users meet the trial. Nothing in the framework's code changed.

## [2.38.1] - 2026-12-21

### Added
- **Another way in for Claude Code users.** Add the plugin once for the whole computer (`claude plugin marketplace add caligrafy/caligrafy-quill`, then `claude plugin install caligrafy-quill@caligrafy`) and give `/caligrafy-quill:idea` your idea in any empty folder: Claude gets the framework into that folder first, then builds. Cloning the framework first still works as before.

### Fixed
- Inside a project, the plugin added from GitHub for the whole computer is turned off (`caligrafy-quill@caligrafy` set to `false` in the project's `.claude/settings.json`), so it is never loaded next to the project's own copy. `initialize`, `update` and `php caligrafer.php plugin` do it.

### Changed
- The edition of the plugin for Anthropic's Claude plugin directory (the branch `claude-plugin`, built by `qa/build-directory-plugin.py`) is now guidance only: three skills in plain prose (caligrafy, plan, review) that run nothing, so the directory's automated check can accept it without a review by a person. Projects keep the full plugin.

## [2.38.0] - 2026-12-18

### Added
- **Public pages from memory (experimental, off by default).** With `ASYNC=on`, the async server in front of Apache hands out the answers declared public for some seconds (`'cache' => 10` on a page, `cache: 10` on a capability) from memory. It runs none of the application's code for them, so nothing can pass from one visitor to the next. It keeps only a copy it asked Apache for itself, without any header of a visitor, and hands it only to a `GET` with no cookie, no token and no body. A signed-in person always goes to Apache. An answer from memory has the header `X-Caligrafy: kept`.
- `ASYNC_RENEW` sets after how many requests a process of the async server is replaced (about a million by default).

### Changed
- **The Docker images run PHP 8.6.** The development server and the production image are built on `php:8.6-apache`. Caligrafy still runs on PHP 8.3 or later. The PHP 8.6 image no longer includes the extension `mbstring`, so both images install it. A project that keeps its own `Dockerfile` adds it too when it moves to PHP 8.6 (G44).
- `ASYNC=on` no longer runs capabilities in processes that keep the application in memory. Add `ASYNC_CAPABILITIES=on` for that. It is a separate choice because a class that a capability calls can keep one caller's value for the next.
- The async server needs Workerman 5.2.4 or later (`composer require workerman/workerman:^5.2.4`). Older releases could read a `Content-Length` written in an address. It runs at least two processes.

### Fixed
- The product data of a page says a rating only when `ratingValue` and `reviewCount` are both set. Before, search engines were told of a rating of 0 from 1 review that nobody gave.
- No constructor of the framework returns a value any more, which PHP 8.6 deprecates.
- A process of the async server that is replaced no longer cuts off the visitors it is serving. It takes no new connection, finishes the open ones, then ends.
- The async server no longer removes a line starting with `Connection:` from the body of an upload.
- The async server answers requests sent together on one connection in order and whole, and drops a visitor who asks and never reads.
- With `ASYNC=on`, the addresses and redirects that Apache writes no longer carry its internal port `:8080`.
- A process that stays running (the async server, the queue) opens its database connection again when the database closed it. Before, every later query of that process failed. A transaction that was open still fails, and a write that may have run is not sent twice.
- A public answer whose language was chosen from the visitor's browser is kept once per `Accept-Language` by shared caches. Before, the first visitor's language could be shown to everyone for the length of `cache`.
- A query string or a form field named `uri` (`/books?uri=login`) no longer changes which page answers, and addresses are compared as text (`/2024.0` is not `/2024`).

### Development
- A unit test compiles every PHP file of the framework and fails on any warning of the PHP that runs it.
- `qa/tests/leak_tests.php` sends thousands of different visitors at once through the async server, to pages that print everything they know of who asks, and looks for anyone's value in someone else's answer. It runs before every release, and it also breaks the server on purpose and checks that it then finds the leak.
- The development image has the PHP extension `pcntl`, which the async server needs.

## [2.37.4] - 2026-12-18

### Changed
- **The idea skill no longer requires Docker.** Before it sets a project up, Claude looks at what the computer already has. It uses Docker when it runs, or a local server (MAMP, XAMPP or LAMP) with PHP 8.3 or later, and it moves the project into that server's web folder when the person agrees. When Docker Desktop or MAMP is installed but not started, it asks the person to start it. When there is neither, it explains in plain words that the app needs a place to run, offers Docker Desktop or MAMP, and opens the page of the one the person picks for them to install. Every Caligrafy command of the skill runs wherever the project's server is. The Claude Code plugin is 1.49.4.

### Documentation
- The README, the wiki's Home and the course open with two short paragraphs, what Caligrafy is and why to pick it, and go straight to getting started. What Caligrafy is, why and how it works follow further down.

## [2.37.3] - 2026-12-18

### Changed
- **Caligrafy says what it is in plain words.** The README, the wiki's Home and Why Caligrafy pages, `llms.txt`, `composer.json` and the Claude Code plugin 1.49.3 open with the same message as caligrafy.com and the course: Caligrafy is an AI-native framework that turns your idea into a real app for the web, phones and tablets, with code that is easy to learn, change and write yourself. They say who it is for (people new to coding, entrepreneurs and developers) and why, before how it works.

### Development
- The agent eval's round 3 ran the lending library on Haiku 5.5, 5 runs with the plugin and 5 without: all 5 with the plugin passed 36 of 36 against 4 of 5 without, and the plugin's runs cost 14% less.
- The directory edition of the plugin, for Anthropic's Claude plugin directory, fetches, installs and sends nothing. It names the project's own reference pages by their path, and it leaves out the idea, new-app, ship, update and marketplace skills, which every project keeps.

## [2.37.2] - 2026-12-17

### Changed
- **The Claude Code plugin 1.49.2.** Its description is two short sentences, and the front matter of every skill and of the reviewer agent reads the same in every YAML parser: the descriptions that held `: ` or ` #` are quoted (the new-capability skill's description was cut short at its `#[Capability]`). The plugin's skills carry `metadata.internal`, so `npx skills add caligrafy/caligrafy-quill` offers the 14 Agent Skills of `.agents/skills` once each, and the README names that command.

### Documentation
- `context7.json` indexes the framework's reference only (the API reference, the gotchas, the core pages and the README), under the size Context7 refreshes by itself.
- Anthropic's Claude plugin directory reads a directory edition of the plugin on the branch `claude-plugin`: the skills and the reviewer agent, without the hook, the scripts or the reference pages, which every project keeps in its own `claude-plugin/`.

### Development
- The agent eval has a harder spec, a lending library with 36 acceptance checks (`php qa/agent-eval/run.php --spec library`). Its round 2 ran 5 runs with the plugin and 5 without on Sonnet 5.5: every run passed 36 of 36, and the plugin's runs cost 15% less and took 17% less time.
- `qa/build-directory-plugin.py` writes the directory edition and commits it on the branch `claude-plugin`; the release process runs it at every release, and a tooling test checks that the edition stays within the directory's rules.

## [2.37.1] - 2026-12-17

### Security
- **An error shows its message in production only when it is the framework's.** The catch block of `web.php` calls `Errors::handle($e)`, and until now it showed the message of any exception thrown while routing, even with `APP_DEBUG=false`. A database connection error is a `PDOException` whose MySQL codes 2002 and 2003 are also framework codes, so it could print the database's host and user. `Errors::handle()` now answers the framework's codes and the codes an application registers with `Errors::set()` with their text, a `ServiceError` with its own status and message, and anything else with `[ERROR 500] Internal Server Error`, whose real message shows only when `APP_DEBUG=true` (G197). Projects get the fix with `php caligrafer.php update`: their `web.php` does not change.

### Added
- `php caligrafer.php token create <name> --scopes <scopes> --user <id or username>`: `--user` also takes the username (an email), so a script can make a token for a person without looking up the id.

### Documentation
- A wiki page, [Errors](https://github.com/caligrafy/caligrafy-quill/wiki/Errors), lists every error code and common message with its cause and its fix, and the plugin mirrors it.
- `llms-medium.txt` holds the core pages of the wiki in one file (about 200 KB), for coding agents that cannot read all of `llms-full.txt`. `llms.txt` links it.

## [2.37.0] - 2026-12-17

### Added
- **`php caligrafer.php check` reads the project's own code for the framework's rules.** It never runs the code and never writes a file. It reads the PHP and Pug of `application/` and the client apps of `public/`, leaves out the files the release wrote and the project never changed, and reports each finding with its file, its line, the fix and the gotcha and wiki page that explain it. Its errors are request data written into SQL (G2), a model used in a view or in `web.php` (G52), a capability that renders, redirects or reads the session without `webOnly: true` (G52), a public form that sends email or a sign-up page without `human: true` (G194), a layout without the import map (G190), `+` between strings in Pug (G98), a key or a token in client code (G50) and PHP that does not compile. Its warnings are a query for each row of a loop (G165), `paginate()` in a capability without the page (G195), a model used in a controller and a new controller (G143). `--json` gives the findings to a program or an agent, `--only` runs some rules, `--rules` lists them, and the exit code is 1 when there is an error, so it can stop a build. `doctor` checks the setup, `check` checks the code (G196).
- **Every coding agent finds its own instructions.** A project now has `.agents/skills/caligrafy-quill*/SKILL.md`, the Agent Skills that Codex, Cursor and GitHub Copilot read, `.cursor/rules/caligrafy.mdc`, `.github/copilot-instructions.md` and `GEMINI.md`. They are written from `AGENTS.md` and the Claude Code plugin, so every agent follows the same rules and procedures. `php caligrafer.php update` adds `.agents/skills`, `.cursor/rules/caligrafy.mdc` and `GEMINI.md` to an existing project. An update from an earlier release runs the project's old updater, which never copies `.github/`: take `.github/copilot-instructions.md` from the release once (`curl -fsSL https://raw.githubusercontent.com/caligrafy/caligrafy-quill/v2.37.0/.github/copilot-instructions.md -o .github/copilot-instructions.md`); updates from 2.37.0 on bring it.

### Changed
- `composer.json` describes the framework for Packagist and the agents that read it: the slogan, what it is made for, its home page, its support links and keywords. The README and `llms.txt` say when to choose Caligrafy Quill and how a coding agent works in it.

### Development
- `qa/build-agent-files.php` writes the agent files (`--check` in QA). `qa/agent-eval` measures how well a coding agent builds a small application from a spec with no human help: a fresh project, one agent, 21 acceptance tests over HTTP and MCP, `check`, `php -l`, the agent's cost and time. `docs/ai-native-plan.md` is the plan these come from.

## [2.36.2] - 2026-12-17

### Fixed
- **A client app's page never runs an old copy of the JS client after a release.** The page of a client app made with `php caligrafer.php app` (`public/<app>/index.php`) loads `public/js/capabilities.js` from its script, and nothing gave that file a version, so a browser could keep the copy of the previous release and stop the page with "does not provide an export named ..." (G190). The template now prints `<?php echo importmap(); ?>` in its head, as the Pug layouts have since 2.33.0. An app made earlier adds that line after its `<title>`.

### Documentation
- The Claude Code plugin, the wiki, the README and the files for coding agents describe every release since 2.23.0: the update skill has the steps of each release from 2.24.0, the reviewer checks G154 to G192, the Snap SDK is added with `add snap`, a write capability without a scope needs the capability's own scope from a token, the production image's start, the `cache` options, `GET /capabilities/{name}`, the `add`, `optimize`, `async` and `mobile` commands, the inbox capabilities, the language helpers, the audit outcome `human` and the upgrade notes from 2.26.0 to 2.36.2.

## [2.36.1] - 2026-12-17

### Changed
- **The Vue and mobile app templates install the latest patches.** Their `package-lock.json` move to vue-router 5.7.3 and vite 8.4.4, and the Vue template to pinia 4.1.1; Capacitor stays at 8.7.1. The Vue template has no advisory. The mobile template still reports four moderate advisories in css-what, which only `@capacitor/assets` uses to draw the app icons, and which has no fixed version yet. An app created earlier keeps its own lock: run `npm update` in its folder.
- The test libraries get their latest patches: PHPUnit 12.5.50, phpunit/php-code-coverage 12.5.10 and sebastian/complexity 5.0.1.

## [2.36.0] - 2026-12-15

### Added
- **Public forms answer people, not programs (`Caligrafy\Human`).** Bots were filling a live app's public forms (sign-up, "forgot your password", a waitlist) with real people's email addresses, so the app sent email to strangers. This is called email bombing or subscription bombing, and it also reaches phones through SMS gateway addresses. A capability declared `human: true` now answers a visitor only when a person sent it from a page of the site. In the form, `=human()` next to `=csrf()` prints a token signed with `APP_KEY` that records when the page was shown, and a hidden trap field that people never see. The call is refused when the trap is filled, or when the token is missing, forged, younger than `HUMAN_MIN_SECONDS` (3), older than `HUMAN_MAX_SECONDS` (7200) or already used three times (`Human::USES`, counted in the Cache). Three uses let a person correct a field and send the form again from a page that sends it with JavaScript. With `TURNSTILE_SITE_KEY` and `TURNSTILE_SECRET_KEY` set, the form also shows Cloudflare Turnstile and its answer is checked with Cloudflare. A Turnstile answer serves only once, so a page that sends the form with JavaScript calls `turnstile.reset()` after each answer. Turnstile is the only layer that stops a real browser driven by a program or an AI agent.
- **Tests call as a person.** `$this->call($capability, $input, 'person')` in a `Caligrafy\Testing\TestCase` calls as a visitor who sent the site's form, with the fields of `=human()`, for capabilities declared `human: true` (`'guest'` is refused by them).
- **`#[Capability(..., human: true)]`** checks visitors on every way in: `Route::form`, the JS client through `/capabilities`, and REST. Signed-in people, personal access tokens, the command line, jobs and queues are never asked. REST and MCP visitors have no page, so a capability declared `human: true` refuses them. `human` and `cache` cannot be combined.
- **`Route::auth(['human' => true])`** checks the sign-up page the same way. The `Auth/register.pug` template now has `=human()` in its form.
- **`Human::once($scope, $email, $seconds)`** is true the first time an address is seen in a scope within the window and false after, so an app sends one email per address per hour whichever form asks for it.
- **`HttpCache::keepPrivate()`** marks an answer as this visitor's alone, so no shared cache keeps it. `Human::fields()` calls it, which means a page that prints `=human()` is never kept by the production image's cache or a CDN, even with `Route::page`'s `'cache'` option, because its token belongs to one visitor.
- The refusal reads `Human::message()`, which is the application's lang key `human.refused` when it has one and an English sentence otherwise. It is the same whatever failed, so a program learns nothing. Every refusal is written to the audit log with the outcome `human` and the reason (`trap`, `token`, `fast`, `expired`, `reused` or `challenge`). Gotcha G194.

### Limits
- Without Turnstile, a real browser driven by a program that waits a few seconds passes the checks. Behind a proxy `REMOTE_ADDR` is the proxy's address, so the checks never depend on the address.

### How to update
`php caligrafer.php update`. Nothing changes until you opt in. Add `human: true` to the `#[Capability]` of every public form that sends email or creates accounts, and `=human()` next to `=csrf()` in its form. For the sign-up page, write `Route::auth(['human' => true])`. An untouched `Auth/register.pug` already has `=human()`, and a customized one needs it added by hand (compare it with the `.caligrafy-new` file that `update` writes next to it). To stop browsers driven by programs too, create a Turnstile widget in Cloudflare and set `TURNSTILE_SITE_KEY` and `TURNSTILE_SECRET_KEY` in `.env`. Claude Code plugin 1.48.0: G194.

## [2.35.2] - 2026-12-14

### Security
- **The build tools of the Vue and mobile app templates are up to date.** The `package-lock.json` of `framework/librairies/app` and `framework/librairies/mobile` installed versions of cross-spawn, tar and minimatch with security advisories. These tools run while an app is built and are not part of the app itself. The locks now install the fixed versions, and the mobile template moves to Capacitor 8.7.1, whose command line tool uses the fixed tar. Three moderate advisories remain in `@capacitor/assets`, which has no fixed version yet. An app created earlier keeps its own lock: run `npm update` in its folder.

### Changed
- The development libraries get their latest patches: sebastian/comparator 7.1.9, symfony/var-dumper 7.4.26, symfony/deprecation-contracts 3.8.1 and symfony/polyfill-mbstring 1.44.1.

## [2.35.1] - 2026-12-09

### Fixed
- **`doctor`'s `packages` check now works in the Docker dev server.** The dev image had no composer, so the check always reported `SKIP` there, which is where the documentation tells you to run `doctor`. `docker/Dockerfile` now copies composer into the dev image, as the production stage already did. An existing dev server gets it once you rebuild it with `docker compose up -d --build dev-box`. Your data stays in the MySQL volume.

## [2.35.0] - 2026-12-09

### Added
- **`doctor` checks your libraries for security advisories.** A new `packages` check runs `composer audit` on the project's `composer.lock`. When a library has a known advisory, it gives a `WARN` that names the library and the `composer update` command that fixes it. `php caligrafer.php update` only updates the packages a release changes, so this is how a library your project added itself (web push, payments, an AI SDK, passkeys) stays safe. The check asks Packagist, so it is a `SKIP` when composer is missing or there is no answer, and `doctor --only project` stays offline. Gotcha G193.

### Changed
- PHPUnit 12.5.48 for the framework's own tests.

## [2.34.3] - 2026-12-07

### Security
- **PHPMailer 7.4 or later.** Caligrafy now requires `phpmailer/phpmailer` `^7.4` and locks 7.5.0. PHPMailer 7.4.0 fixes eight security advisories published on 2026-12-04, among them header injection through `Priority`, the DKIM settings and an attachment's MIME type, address injection with SMTPUTF8 when mail is not sent over SMTP, data read in the clear after STARTTLS, and a slow regular expression in `html2text()`. `Caligrafy\Mail` sends over SMTP and keeps working as before. `php caligrafer.php update` raises the requirement in your `composer.json` and runs `composer update phpmailer/phpmailer` for you.

### Changed
- PHPUnit 12.5.47 for the framework's own tests.

## [2.34.2] - 2026-12-03

### Changed
- **The documentation teaches.** The README, the wiki, the plugin's mirrored pages, caligrafy.com and Caligrafy Cloud are rewritten in one instructive voice, with whole sentences instead of chains of colons and dashes. Each introduction now explains that Caligrafy Quill is a framework that bridges the server and the client. You write the tables, models and capabilities in PHP, and Caligrafy carries each capability to Pug pages, JavaScript and Vue code, phone apps, a REST API and AI agents. `CONTRIBUTING.md` describes this voice for future pages.
- **Payment's doc comments** now say that `createCheckout()` merges `$payment_intent_data` at the top level of the Checkout Session, so it can replace `line_items` with several lines, and that `chargeSavedCard()` merges `$transfer` into the PaymentIntent, so it can carry `receipt_email`. The code is unchanged.
- **Claude Code plugin 1.46.2** adds gotcha G192. In a Pug view, an arrow function works only on a `-` code line. Anywhere else it stops the page with a misleading `unexpected token "isset"`.

## [2.34.1] - 2026-11-28

### Fixed
- **`Payment::createCheckout()` with `$paymentType`**: current Stripe API versions refuse `payment_method_types` on a Checkout Session, so a checkout narrowed to some payment methods (`array('card')`) failed. It is now sent as `allowed_payment_method_types`, like `createSetupCheckout()`; without `$paymentType` the dashboard still decides (G191).

## [2.34.0] - 2026-11-28

### Added
- **Saved cards in `Caligrafy\Payment`**: a customer saves a card once on a Stripe page and is charged later without being on the page (a meal approved after it is eaten, a renewal). `createCustomer($email, $name, $metadata)`; `createSetupCheckout($customerId, $successUrl, $cancelUrl, $currency, $locale, $metadata, $paymentTypes)`, Checkout in setup mode (nothing charged; `array('card')` keeps bank debits out); `savedCard($session)`, the card a finished setup saved, with a label to show ("Visa •••• 4242", "04/31"); `chargeSavedCard($amount, $currency, $customerId, $paymentMethodId, $metadata, $description, $transfer, $idempotencyKey)`, an off-session charge with Stripe Connect's fee and destination and an idempotency key, which says `requires_action` when the bank wants the cardholder (take the payment on a page then) and gives Stripe's `code` on a decline; `removeSavedCard($paymentMethodId)` (G191).
- `new Payment($client)` takes a stand-in for Stripe's client, so a project's tests run without Stripe (stripe-php is not needed then).

## [2.33.1] - 2026-11-27

### Fixed
- **One import map per page**: a page that already had an import map of its own (a bare name such as `three` for a library it bundles) got a second one from `importmap()`, and browsers that do not merge import maps ignore the second, so its library was not found. `importmap()` now takes the page's own entries, `importmap(['three' => $home . 'public/js/vendor/three/three.module.js'])`, and prints one map with both; the page removes its own `script(type='importmap')` (G190). `Caligrafy\Modules::map()` and `tag()` take them as a third argument.

### How to update
`php caligrafer.php update`. A page with its own `script(type='importmap')` moves its entries into `importmap([...])`. Claude Code plugin 1.45.1.

## [2.33.0] - 2026-11-27

### Added
- **Script modules at versioned addresses (the import map)**: `importmap()` prints, in a layout's head, an import map that gives every `.js` file under `public/js` an address versioned by its modification time (`node_modules`, `dist` and `vendor` folders left out). What a page's script imports (`./app.js`, `../capabilities.js`) is then never an old copy a browser kept: after a release, an old `capabilities.js` without a capability the new page script imports used to stop that script with "does not provide an export named ..." (a page whose buttons and tabs do nothing until a hard refresh). Caligrafy's layouts (`site.pug`, `layoutblocks.pug`) print it; a project with its own layout adds `!= importmap()` to its head, before any module script (G190). `Caligrafy\Modules::map()` and `tag()` build it.
- Found on an app whose admin page stopped answering after a release that added two capabilities: the page script was new, its cached `capabilities.js` was not.

### How to update
`php caligrafer.php update`. Caligrafy's layouts have it; a project's own layout (`application/views/**/layout.pug` or a master of its own) adds `!= importmap()` in its head, before any `script(type='module')`. Claude Code plugin 1.45.0: G190.

## [2.32.0] - 2026-11-26

### Added
- **Notifications inside the app (the inbox)**: every `Notify::user()` message is also kept for the user to read inside the app, whatever channels they turned on (table `caligrafy_inbox`, with `platform install`; the newest 200 per user, 90 days). `Notify::inbox($userId, $limit, $before)` lists them newest first with the unread count, `Notify::unread($userId)` counts them, `Notify::read($userId, $ids)` marks them read (every one without ids). Two capabilities in every project, `notify_inbox` and `notify_read` (not MCP tools), and `notify.js` gains `Notify.inbox()` and `Notify.read()`. A message sent with `'inbox' => false` is not kept (`notify_test` sends that way). The page draws its own bell and list.

### Changed
- `Notify::user()` returns `inbox` (the id kept, or null) beside `push`, `email` and `skipped` (G189). `Notify::forget()` deletes the inbox too.
- The documentation of `Route::mobile`'s `view` option (2.31.0) in the README and the API reference.

## [2.31.0] - 2026-11-25

### Added
- **The consent page of a phone app in the site's own look**: `Route::mobile(['scheme' => ..., 'view' => 'Auth/mobile'])` shows the page that asks "Sign in on this phone?" (`/mobile/authorize`) with the site's own view, a copy of `framework/views/mobile/authorize.pug` that extends the site's layout. It gets the same `$mobile` and `$user`; its form must keep `=csrf()`, the five hidden fields and the two `decision` buttons (G188). A name outside `application/views` (`..`, an extension) is refused. Without `view`, the framework's page, as before.
- Asked for by an app with its own design system, whose phone app showed Caligrafy's page at the moment it asks for trust.

### How to update
`php caligrafer.php update`. Nothing changes until `view` is set. Claude Code plugin 1.43.0: G188.

## [2.30.0] - 2026-11-25

### Added
- **`MAIL_RATE_PER_HOUR`**: the most emails an app sends in an hour. Every email goes through `Mail::sendMail()` (sign-up confirmations, password resets, notifications, an app's own), which counts them per clock hour in the cache (shared by the web server, the queue and the scheduler). Over the limit nothing is sent, the log says so and `sendMail()` returns `false`; `Mail::limited()` says the last email was held back, `Mail::rate()` and `Mail::sentThisHour()` read the limit and the count. Notifications report the email as `rate-limited` and still send the push. Empty or 0 (the default): no limit, as before. With `CACHE_STORE=off` there is nowhere to count and nothing is held back.
- Asked for so that apps sharing a mail account cannot stop email for each other: Caligrafy Cloud now gives every hosted app without its own `MAIL_HOST` its mail, from `<name>-app@caligrafy.com`, and sets this limit with it.

### Fixed
- **`new Mail()`** in a command, a job or a test that did not load the settings no longer stops with *Undefined constant MAIL_HOST*: it reads `MAIL_*` from the environment.

### How to update
`php caligrafer.php update`. Nothing changes until `MAIL_RATE_PER_HOUR` is set. Claude Code plugin 1.42.0: G186 (a sign-in page shows a waiting message once), G187 (the hourly limit).

## [2.29.0] - 2026-11-25

### Added
- **Stripe Connect transfers** (`Caligrafy\Payment`): `createTransfer($amount, $currency, $destination, $metadata = array(), $transferGroup = null, $description = null, $idempotencyKey = null)` sends money from the platform's Stripe balance to a connected account (`acct_...`), the amount in the smallest currency unit like the other methods; `$idempotencyKey` is sent as Stripe's `Idempotency-Key`, so a payout run can be retried without paying anyone twice. `retrieveTransfer($transferId)` reads one back and `reverseTransfer($transferId, $amount = null)` takes all or part of it back. Each returns `array('action_success' => true, 'data' => <Stripe object>)` or `array('action_success' => false, 'error' => <message>)`, like the rest of the class.
- Asked for to pay an app's ambassadors their monthly commission share. Claude Code plugin 1.41.0: the API reference and the payments page.

### How to update
`php caligrafer.php update`. Nothing changes for an app that does not call the new methods.

## [2.28.1] - 2026-11-25

### Fixed
- **`APP_LOCALE`**: the `.env` template had it twice (its old, unused `en_US` and a new empty line); it now has one, `APP_LOCALE=en`, documented. A value with a region (`en_US`, `fr_CA`) is read as its language (`en`, `fr`), by `Lang` and by `doctor`.
- **Sign-up in other languages**: when the two passwords differ, the message under the password field is `Route::auth`'s `mismatch` message (translatable with `t()`), not an English sentence.
- **The JS client** (`php caligrafer.php client`): a successful answer that is not JSON (a PHP warning printed before it while developing, a proxy's page) is a `CapabilityError` with the code `not_json` and the start of the answer, instead of a `TypeError` (*Cannot read properties of null*).
- Found while building an app in English, French and Arabic. Plugin 1.40.1.

## [2.28.0] - 2026-11-25

### Added
- **Languages** (`Caligrafy\Lang`): an app's pages, form messages, numbers, dates and amounts follow each visitor's language. `APP_LOCALES=en,fr,ar` lists the languages, `APP_LOCALE` the default; the words are in `application/lang/<code>.json` (nested objects, `{name}` variables, `"one|other"` or `"zero|one|other"` picked by a `count`). The visitor's language comes from `?lang=<code>` (remembered in the cookie `lang` for a year), the cookie, the browser's `Accept-Language` (`fr-CA` matches `fr`), then `APP_LOCALE`; only the app's languages are used. A missing word falls back to the default language, then to its key.
- **Helpers for views**: `t('home.title', ['count' => 3])`, `locale()`, `locales()`, `lang_dir()` (`rtl` for Arabic, Hebrew, Persian, Urdu and a few others), `lang_url('fr')` (this page in another language) and `lang_json('app')` (the words a script needs, safe inside a `script` tag); each is defined only when the app has no function of that name. `Lang::money()`, `Lang::number()` and `Lang::date()` format in each language's way with `intl`.
- **Right to left**: the master layouts set `html(lang=locale(), dir=lang_dir())`, and Caligrafy's stylesheets (`tokens.css`, `layout.css`, `look.css`) use logical properties (`margin-inline-start`...), so an Arabic page mirrors by itself.
- **Form messages in the visitor's language**: the capabilities' validator uses GUMP's messages in that language when GUMP has it; the file's `validation` object (keyed by rule) replaces any of them, which is how Arabic gets its messages, and `fields` names the fields.
- **`doctor`**: a *Languages* line when `APP_LOCALES` is set: a missing or broken file, a default that is not one of the languages, words missing in a language.
- **Claude Code plugin 1.40.0**: the API reference, the wiki page *Languages*, G184-G185.

### How to update
`php caligrafer.php update`. Nothing changes for an app without `APP_LOCALES`: English, left to right, the same messages. A project made before 2.28.0 keeps its own `site.pug`: change `html(lang="en")` to `html(lang=locale(), dir=lang_dir())` there.

## [2.27.2] - 2026-11-24

### Fixed
- **`Route::mobile` in a project without accounts**: it threw unless `Auth::authentication(...)` was set up, so an app whose capabilities are public (a game, a catalog) could not have a phone app. Without accounts it now declares no sign-in address and only lets the project's phone apps call it (CORS): they call the public capabilities with no sign-in and no token. With accounts nothing changes.
- **Phone apps that use the JS client** (`public/js/capabilities.js`): it sends `X-CSRF-Token`, which the CORS answer to the browser's preflight did not allow, so every call from the app failed ("Could not reach the site"). The preflight now allows it, with `Authorization`, `Content-Type` and `Accept`.
- Found while turning Holiday Bingo into an iOS and Android app (its own pages bundled in the app, tested in one game hosted on an iPhone simulator and played on an Android emulator): G183. Plugin 1.39.2.

## [2.27.1] - 2026-11-24

### Fixed
- **`php caligrafer.php mobile` in the Docker server**: the project's folder there is `/var/www/html`, so the default app id and address came out as `com.html.<name>` and `https://html.caligrafy.com`. The defaults now use the project's database name (`DB_DATABASE`) when it is the project's own, and otherwise the command asks for `--id` and `--url` and says why. On the computer nothing changes.
- **Phone apps start at once**: the app drew nothing until the site had confirmed its session; it now opens on the session kept on the phone and asks the site in the background (a revoked token still signs it out).
- **Notifications on phones**: *Turn on notifications* first asks the site whether it sends to iPhones (Apple) or Android phones (Firebase): when it does not, the app says *This app does not send notifications to iPhones yet* instead of asking the person's permission for nothing; when Apple or Google does not answer, it says which.
- **The template**: `npm run lint` passes on a new app (three values were assigned and never read); `npm run native` names each file it changed once.
- **Documentation**: a *Phone and tablet apps* section in the README, and the course's lesson 18, *Bookshelf in the stores*: the Bookshelf app built, checked in a browser, on an iPhone simulator and on an Android emulator, step by step. Plugin 1.39.1.

## [2.27.0] - 2026-11-24

### Added
- **Phone and tablet apps** (`php caligrafer.php mobile <name> [--id com.example.books] [--display "Books"] [--url https://...]`): an iOS and Android app of the project in `public/<name>`, from the new template `framework/librairies/mobile`: the Vite Vue app of `create`, wrapped by Capacitor 8 into the native `ios/` and `android/` projects (with Node.js 22+ it installs the packages, adds both, sets them up and makes the icons; without it, it says what to run). The app signs its user in through the site, calls the capabilities as that person (`call('list_books', { page: 1 })`), turns notifications on, and is styled by Caligrafy's look and the design style, bundled so it works offline. `npm run dev` (a browser), `npm run ios` (Xcode), `npm run android` (Android Studio).
- **`Route::mobile(['scheme' => '<app id>'])`** (`Caligrafy\Mobile`): signing in from an app without a password in the app. The app opens `/mobile/authorize` in the system browser with a PKCE challenge; the person signs in on the site's own page (or creates an account), then allows the device on a consent page; the site sends them back to the app (`<app id>://auth?code=...`) with a one-time code (5 minutes, only its hash kept) that `/mobile/token` trades, with the verifier, for a personal access token of that person ("Mobile: <device>", the `scopes` and `days` of the route: `['*']` and 90 by default). `/mobile/session` says who the token signs in, `/mobile/signout` revokes it. CORS for the app's own origins (`capacitor://localhost`, `https://localhost`, this computer while developing) and the `origins` option, never with credentials: the session cookie never leaves the site. While the site runs on this computer, `npm run dev` signs in the same way, the code coming back to the browser.
- **Push notifications on phones**: `Notify::user()` now reaches the person's iPhones and iPads through Apple (`APNS_KEY`, `APNS_KEY_ID`, `APNS_TEAM_ID`, `APNS_TOPIC`, `APNS_ENVIRONMENT=sandbox` for builds run from Xcode) and their Android devices through Firebase Cloud Messaging (`FCM_SERVICE_ACCOUNT`), alongside the browsers and email, with no new dependency (the ES256 and RS256 signatures with PHP's openssl, Apple over HTTP/2 with curl). The capabilities `notify_register_device` and `notify_forget_device`; `notify_status` counts the phones. A device Apple or Firebase says is gone is forgotten, and so are the phones of a sign-in when the app signs out. The table `caligrafy_push_devices` (and `caligrafy_mobile_codes`) come with `php caligrafer.php platform install` and the deploy step.
- **Store builds**: each app has `fastlane/Fastfile` (`ios beta`: TestFlight, signed by Xcode with an App Store Connect API key, no certificate to keep; `android beta`: the internal testing track of Google Play, signed with the upload key) and `.github/workflows/mobile-<name>.yml`, which runs them on GitHub's Mac and Linux runners from the repository's secrets. The version is the app's `package.json`; the build numbers follow the stores'.
- **Tested on devices**: an iPhone simulator (iOS 27.2) and an Android emulator (Android 16) ran the whole path: the site's sign-in in the phone's browser, Allow, back in the app, a restart, notifications turned on (iOS: permission, Apple token, registered on the site, shown, opening the app) and sign-out (token revoked, phone forgotten). What they showed is built in: development builds (`npm run ios`, `npm run android`, `npm run sync`) call the local site over http, the Android emulator at `10.0.2.2` and its web view allowed to (`--dev` only), plain http to this computer's addresses only; the store builds are `npm run release:ios` and `release:android`; the top bar keeps clear of the notch and the Dynamic Island (G181, G182).
- **Claude Code plugin 1.39.0**: the `mobile` skill (creates the app, wires `Route::mobile`, checks it in a browser and a simulator, sets up push, and walks the owner through the Apple and Google accounts, keys and secrets the stores need); the `ship` skill sends the store builds once the site is online; G175-G182.

### How to update
`php caligrafer.php update`, then `php caligrafer.php platform install` (locally; online the deploy step creates the two new tables). Nothing changes for a project without `Route::mobile`: no CORS header is sent and `Notify` only adds the phones a person registered.

## [2.26.3] - 2026-11-23

### Fixed
- **Dependencies**: vlucas/phpdotenv 5.8.1 (reads `.env` faster: nested variables resolved without repeated copying, multi-line values collected in linear time; values are read the same way), PHPUnit 12.5.45 (fixes to baselines and to JUnit output on the standard output), and symfony/polyfill-mbstring 1.43.3 with them. `composer audit` finds no advisory.

## [2.26.2] - 2026-11-17

### Fixed
- **Two apps on one host no longer sign each other out**: `SESSION_NAME` names the session cookie (letters, digits and underscores, with at least one letter; empty keeps `PHPSESSID`, so nothing changes for a project that does not set it). Browsers share cookies between the ports of a host: with two Caligrafy apps on `localhost`, signing in to one replaced the other's session, and a sign-in through another app (caligrafy.com through Caligrafy Cloud) came back with "This sign-in expired or did not start here" (G173).
- **`doctor` warns about settings that silently do nothing**: a `SESSION_NAME` PHP refuses (the cookie stays `PHPSESSID`), a `GOOGLE_ANALYTICS_ID` that is an old Universal Analytics id (`UA-`, which Google stopped collecting in 2023), and a `GOOGLE_ANALYTICS_ID` set while `APP_ENV` is not `production`, where the layout never prints the tag (G174). Nothing is printed when these settings are fine.
- **Documentation**: an app on the marketplace now gives its visitors 15-minute trials on Caligrafy Cloud, its own users included; its owner, maker, buyers and the administrators are never limited (G172). The marketplace skill, the wiki pages "Putting it Online" and "Deploying to Caligrafy Cloud" and the gotchas say so.

## [2.26.1] - 2026-11-15

### Fixed
- **Capability calls are 1.75 to 1.9 times faster** on the web server (2 CPUs: a capability returning 20 items went from 2,816 to 4,948 requests per second, 20 database rows from 2,319 to 4,398). Each call rebuilt the whole registry of capabilities: it sorted every declared class (719 with preloading), checked each for a `Service` and read the attributes of every one, about 160 µs of the 180 µs a call cost more than a plain route. `Capabilities::get()` now reads a cached copy of the registry kept next to the class map and loads only the capability it calls; the cache is out of date whenever the class map changes (a file added, removed or edited) or the framework's own service files change, and a name it does not know, a class registered by hand or `CLASS_MAP=false` builds the registry as before. `Capabilities::all()` sorts only the services. Answers are unchanged.

## [2.26.0] - 2026-11-15

### Added
- **Production image sized to its container** (`docker/production/start.sh`, the Dockerfile's start): Apache runs `PHP_PROCESSES` PHP processes instead of Apache's default of up to 150; by default it follows the app: 2 per CPU the container may use (its cgroup quota, at least 4), the fastest for pages and the database, or 6 per CPU (at least 16) when an AI key is set (`OPEN_AI_KEY`, `GROQ_API_KEY`, `ANTHROPIC_API_KEY`...), because a request waiting on an AI answer holds its process; keep-alive is off (`KEEP_ALIVE=on` keeps it: the proxy in front keeps visitors' connections open). `doctor` says which default applies, warns when an app that calls an AI service sets fewer than 16 processes, and when MySQL allows fewer connections than the processes need.
- **Persistent database connections** (`DB_PERSISTENT`, on by default for MySQL and PostgreSQL in a web server, never on the command line): each process keeps its connection between requests; a transaction a request left open is rolled back and the session time zone set again first. `DB_PERSISTENT=false` connects on every request as before. Controllers reuse the request's connection instead of opening a second one.
- **Faster start of every request and of every container**: OPcache settings for production (no file checks, more memory), OPcache preloading of the framework's classes and the libraries every request uses (`framework/preload.php`, `PRELOAD=off`), and `php caligrafer.php optimize` (compiles every Pug view and builds the class map; the image runs it at start as the web server's user). The AI model constants of `Agent`, `Assistant` and `OpenAI` moved to `framework/settings/models.php`: those three classes and `Doctor` are no longer loaded by every request.
- **Response cache**: `#[Capability(..., readOnly: true, public: true, cache: 30)]` and `Route::page('/about', 'about', ['cache' => 30])` mark an answer to a visitor (a GET with no session cookie and no token) `Cache-Control: public`; the production image's Apache keeps it in memory and answers the next visitors without PHP (`docker/production/cache.conf`, `CACHE=off`). An answer that sets a cookie (a form's CSRF token), goes to a signed-in person or a token, or is not a 200 is never kept (`Caligrafy\HttpCache::guard`). `Route::capabilities()` also answers GET for read-only capabilities (405 for the others).
- **Async server** (experimental, `Caligrafy\Async`): `php caligrafer.php add async` (Workerman), then `ASYNC=on` in the production image or `php caligrafer.php async start`. Processes that keep the application in memory answer the capabilities channel (`GET /capabilities`, `/capabilities/{name}`) and pass every other request to Apache. Only capabilities that pass `Async\Eligibility` run there (no session, no superglobals, no output, no `exit`, no static state, not `webOnly`, no file input: `php caligrafer.php async check` lists them and why); everything a request leaves in memory is forgotten after it (`Async\Kernel::endRequest`). `Rest::answer()` returns a capability's answer without printing it.
- **Optional SDKs** (`php caligrafer.php add <payments | ai | push | passkeys | snap | async | facedetect>`): Stripe, Groq, web push, passkeys, the Anthropic SDK and Workerman are no longer installed in every project; a class that needs one says which command adds it (`Caligrafy\FeatureMissing`), and `doctor` reports a feature configured in `.env` or used in `application/` without its SDK. FaceDetect's models and example pictures are downloaded (pinned versions, SHA-256 checked) when a FaceDetect app is created. A new project installs 13 packages and 15 MB instead of 44 packages and 72 MB; `update` keeps the packages a project uses.
- **An index for coding agents**: `llms.txt`, `llms-full.txt` (`qa/build-llms-full.php`), `context7.json` and `AGENTS.md`; and a generated API reference of every class and method in the wiki (`qa/build-api-reference.php`).

### Changed
- **N+1 prevention is on by default**: calling a relation method on one of several rows a query read throws `[ERROR 2004] Lazy loading prevented` in development, with the `with('<relation>')` fix; production logs a warning instead. `->lazy()`, `#[Caligrafy\Lazy]` or `STRICT_RELATIONS=false` allow it.
- **A write capability declared without a scope needs a token with the scope named after it** (or `*`); signed-in pages and the command line are unaffected. `doctor` lists such capabilities; `TOKEN_DEFAULT_SCOPES=false` (deprecated) restores the old behavior.
- `pug-php/pug` is no longer a dependency (only Phug was used).

## [2.25.0] - 2026-11-15

### Added
- **Card views** (`application/views/snap/<capability>.pug`): a Show card (a list, a record) shows its card view, a small Pug view made for the card in the app's own markup and classes, rendered by the server inside the card (`Snap\Views::card()`). It gets `$rows` and `$page` for a list, `$record` for one record, `$result`, `$input`, `$card`, `$home`, `$authorized` and `$user`; a link with `data-snap-open="<capability>"` and `data-snap-input` opens that card in the conversation. A card view that fails to render is logged and the card is designed instead. The hint `'card' => 'snap/list_books'` gives a capability another card view (the same rows for a search), `'card' => false` none.
  - Its first line names the page it was made from and that page's fingerprint (`//- snap card of list_books, from Bookshelf/books.pug 5fb9e0cf`): `php caligrafer.php snap views` lists each card that shows data with its card view, the stale ones (exit 1) and the designed ones; `doctor` warns about stale card views.
  - The `assistant` skill of the Claude Code plugin writes them from the app's pages and the scripts that draw them, keeping only what a card needs, with the app's classes only.

### Changed
- A card never shows a whole page: without a card view, it shows the part of a page marked `data-snap="<capability>"`, else a card designed from its data. A page without a mark is used whole only when the hint `view` names it.
- A card is named by its record's own title, name, label, subject, headline or code before a related record, and by the people around it (owner, author, borrower...) only when nothing else names it: a case is "Pediatric Brain Cancer", not its owner's name.

## [2.24.1] - 2026-11-14

### Fixed
- An app's tests that fake the assistant's model with `Snap\Planner::$transport` pass again: the designer of Snap cards sent its own requests to that fake (and its answers were not a design), so the planner's last request and the cards were not what the test expected. The designer has its own fake, `Snap\Designer::$transport`, and otherwise asks Claude only when `ANTHROPIC_API_KEY` is set.

## [2.24.0] - 2026-11-14

### Added
- **A Snap card shows the page made for its capability** (`Caligrafy\Snap\Views`): a capability that is the first data of a `Route::page` is shown through that page, the real view with its design, scripts and data, in the card (`?snap-embed=<capability>`, rendered as the person): without the site's frame (any layout: the bars, menus and side rails around `main`), unrolled when the layout scrolls inside the screen, its links opening in the page around the card, sized to its height (760px at most, then it scrolls). The route variables are filled from the card's inputs (`/books/{id}` with `id`), and the inputs the page reads from its address are added (`query`).
  - A view marks the part that shows one capability with `data-snap="<capability>"` (`section(data-snap='get_book')`): the card shows that part alone. Without a mark, the card of a capability that only reads shows the page without its forms that change things (those are the card's actions).
  - A page made to create or change something (`/new`, `/create`, `/add`, `/edit`, `/bulk`, `/import`, `/upload`, `/compose`, `/setup`) and a page that only also reads a capability are not used. The hint `'view' => 'Books/index'` picks a page, `'view' => false` keeps a capability out of it.
  - `Route::pages()` lists the pages `Route::page` declared.
- **A capability without a page gets a card designed for its data** (`Caligrafy\Snap\Designer`), in the app's design system (the `--design-*` tokens of `DESIGN_STYLE`, else Caligrafy's): a record becomes a hero (title, eyebrow, subtitle, badges with tones, image), stats, details, longer text and tags; a list becomes rows with a title, a line under it, a side with up to three short facts and a badge. Ids, keys, secrets and technical fields stay out; dates, amounts, shares, emails and links are formatted.
  - With `ANTHROPIC_API_KEY`, Claude designs it from a sample of the data (a structured output that can only name the data's own fields, known formats and tones), once per data shape: it is kept 30 days in the cache. Without a key, or `Designer::$model = false`, rules from the names and values of the fields design it.
  - The hint `'design' => ['title' => 'name', 'subtitle' => 'role', 'meta' => [...], 'badge' => [...]]` designs it by hand.

### Fixed
- `server start`, `server rebuild`, `quickstart` and `.bin/server` print the ports this computer really uses: the ones Docker published (`docker compose port`), else the compose files with their `docker-compose.override.yml` (a project moved to 8170, 8171 and 3416 because another one holds 8080, 8077 and 3306), else 8080, 8077 and 3306. They printed 8080 and 8077 whatever the override said, `rebuild` always 8080 and `.bin/server` `http://localhost:8080/caligrafy-quill`. `server start` also prints the MySQL port.
- `php caligrafer.php server start`, `stop` and `rebuild` work when run by hand: they waited for a last word only `.bin/caligrafer` adds, so `start` did nothing and `stop` answered "You are using a local Apache server". `.bin/caligrafer` now says `local` only when a local web server (MAMP, XAMPP, LAMP) runs.
- `doctor` names the real phpMyAdmin port when the database is missing.

## [2.23.0] - 2026-11-14

### Added
- **Snap Cards and the assistant** (`Caligrafy\Snap`, `Route::snap()`): every capability a person may use becomes a card, built from what it declares (rules, descriptions, `readOnly`, `destructive`), in five families and nine types: Ask (Form, Choice, Confirm), Show (Answer, List), Go (Shortcut), Track (Task), Offer (Suggestion, Routine). `Route::snap();` declares `/assistant` (Home and the task space), `/assistant/ask`, `/assistant/noticed`, `/snap` (every card), `/snap/c/{capability}` (a card at its own address), `/snap/run` and `/snap/call/{snap_*}`; `Route::snap(['assistant' => ..., 'cards' => ...])` moves them.
  - Home orchestrates what to concentrate on: what needs the person (alerts, tasks waiting, changes to confirm), insights that come with the action they call for, offers, work in progress, things to browse (more like what they looked at, new, available by the app's rule), just done, shortcuts; at most two lines from the assistant; one card template per kind of card (banner, offer, progress, object, update, shortcut, insight) and every row full.
  - The task space is a conversation: the assistant's line names what the card is about, suggestions say what comes next (never a dead end), empty answers lead somewhere, the context is kept (focus, screen, selections, earlier turns), "delete it" works at once; history, rating, a different answer, keyboard shortcuts (Alt+K, Alt+M, /), file attachments, a compact bar on scroll, thinking and progress moments.
  - The assistant uses Claude when `ANTHROPIC_API_KEY` is set (`SNAP_MODEL`, default `claude-opus-5-5`; `SNAP_EFFORT`, default `low`), through `anthropic-ai/sdk` (now a dependency): it looks things up with the read-only capabilities the person may call, as them, and answers with cards; without a key it answers the names of cards and shortcuts.
  - A change only ever runs from its Confirm: a one-time token tied to the person, the capability and its exact inputs, which the model never sees; Undo right after when it can be undone.
  - Opt-in noticing (per person) offers Suggestions at the usual moment and Routines on a rhythm (remind, prepare to confirm, do and tell); `/assistant/noticed` shows and forgets everything.
  - Optional hints in `application/config/snap.php` (`about`, and per capability: title, columns, done, insight, discover, applies, alert, empty_next, working...); `php caligrafer.php snap [install | status]` creates the tables and a starter file and says what is ready.
  - 23 `snap_*` capabilities ship with the framework (`framework/services/Snap`), none an MCP tool nor a function of the generated JS client; tables `caligrafy_snap_*` in `framework/settings/platform.sql` (`platform install`, every deploy).
- `#[Capability(..., async: true)]`: Snap runs the capability in the background as a Track card: Task (the queue, as the person); other channels call it as before.

### Fixed
- The class map no longer stops every request when a file it loads at start was deleted: it checks the folder again and loads only what exists.

## [2.22.1] - 2026-11-13

### Fixed
- Production builds no longer log `Installation failed after 3 tries`: the `Dockerfile` runs `composer install` and `composer dump-autoload` with `--no-plugins`, and `composer.json` turns off `nodejs-php-fallback` (from `pug-php/pug`), which tried to install `pug-cli` with npm on every build. No view uses Node; the build is shorter and its log shows only real failures.
- `php caligrafer.php update` merges `config.allow-plugins` of `composer.json` as it merges packages (the release's value unless the project changed it), for the releases after 2.22.1. The update to 2.22.1 itself runs the updater of the release a project comes from, so it does not turn the plugin off in `composer.json`: set `"nodejs-php-fallback/nodejs-php-fallback": false` by hand to stop it locally too (builds skip it either way).

## [2.22.0] - 2026-11-13

### Added
- `Route::download(..., ['as' => 'zip'])`: the files a read-only capability lists, in one ZIP archive streamed from a temporary file (with its `Content-Length`, then removed). Each item is a path or `['file' => ..., 'name' => 'folder/name']`, relative to the `root` option (a folder of the project, `public/uploads` by default; a `root` with `..` stops when `web.php` runs). A file outside the root, a folder or a missing file is left out; names are cleaned and made unique; images, video, audio and archives are stored, other files compressed; no file answers 404. `Download::archive()` builds the same archive in a test.

### Changed
- Vue 3.5.45, axios 1.21.1 and Bootstrap 5.3.9 in `scripts()` and the single page app template (Vite 8.3.8, `@vitejs/plugin-vue` 6.0.11, Vue Router 5.5.1).
- stripe-php 23 (`^23.0`): Stripe objects no longer keep their API key through PHP serialization, and `StripeClient` no longer takes the global `Stripe::setAccountId()`. Caligrafy uses neither; `Payment` passes `stripe_account` with each request as before.
- PHPMailer 7.2, PHPUnit 12.5.44.

## [2.21.9] - 2026-11-08

### Fixed
- `cloud create` without `--repo` reads the `origin` remote from `.git/config` when there is no `git` command, as in the Docker `dev-box`, and says what is missing when there is no GitHub remote: it printed only `Usage:`.
- `cloud extend` on an account with no limit says the app has no end date and no credit was spent: it printed a date in 1969 and an empty credit count.
- The secret check of the `ship` and `deploy` skills and the docs leaves out `framework/settings/`, whose two templates hold no secret: documented as "must print nothing", it always printed them.

### Documentation
- `cloud jobs <name> history` documents `running` (a run that has not ended) and `skipped` (the same job was still going). Caligrafy Cloud now shows `running` instead of `error` for a run in progress.

## [2.21.8] - 2026-11-08

### Fixed
- `quickstart` stops when `initialize` fails, and exits with an error: it went on, leaving a project still tied to the framework's own repository.
- `app`, `create`, `bot`, `ml` and `facedetect` refuse a folder that already exists: they copied the template inside it and reported success.
- A field with a number rule refuses a list or true/false (422): a list gave a 500, and `true` was read as 1.
- A JSON body that is neither an object nor a list counts as no input: it gave a 500.
- `token create --user` refuses a user that does not exist.
- `upgrade --local` prints the matching `--apply` command.
- `quickstart` and `server start` print the port of `docker-compose.yaml`.
- A signed-in person on `/notAuthorized` sees the refusal, not the sign-in form.
- The `app` template no longer flashes "No capability yet" while it loads.

## [2.21.7] - 2026-11-08

### Security
- On a `GET`, the query string no longer replaces a route variable anywhere: `fetch('id')` and `$this->call()` are safe too.
- The SPA template no longer holds an API key.

### Fixed
- `Route::form` with `signsIn` records how the person signed in: `password`, or `signsInWith`.

### Documentation
- The wiki, the README and the plugin were read in full against the code and corrected.

## [2.21.6] - 2026-11-08

### Fixed
- The starter pages of client apps (app, bot, face detection, machine learning) load `app.js` with a version: without it,
  a browser holding the old `app.js` never received the script versions of 2.21.5.

## [2.21.5] - 2026-11-08

### Fixed
- `loadVue()` adds a version to a client app's scripts, which changes at each deploy: a browser no longer keeps the
  scripts of the deploy before.

## [2.21.4] - 2026-11-08

### Fixed
- The top bar no longer shifts between a short page and a long one: `layout.css` reserves the scrollbar's room.

### Documentation
- How a session signed in (`AuthRoutes::signedInBy()`), in the wiki, the plugin and the course.

## [2.21.3] - 2026-11-08

### Added
- `AuthRoutes::signedInBy()` says how this session signed in; `AuthRoutes::signIn($user, null, $how)` and
  `AuthRoutes::rememberSignIn($how)` record it. `Route::auth` records `password` and `passkey`.

### Security
- The face login recipe: a session opened with a face alone can no longer change the enrolled face or register a passkey.

## [2.21.2] - 2026-11-08

### Security
- On a `GET`, `Route::action` and `Route::capability` keep the route variable when the query string has the same name:
  `/books/3?id=9` is the book 3.

### Fixed
- A passkey sign-in follows `Route::auth`'s `level` (it read a value that was not in scope).
- `php caligrafer.php client` leaves out web-only capabilities.
- The refusal of a scoped token no longer speaks of controller routes.

### Documentation
- The wiki, README and plugin teach 2.20 and 2.21: every request declared, no new controller.

## [2.21.1] - 2026-11-08

### Security
- A JSON call to `Route::action` needs the page's CSRF token or an API token, signed in or not, as on a controller
  route (`[ERROR 1004]`, 401). In 2.21.0 only signed-in, non-GET calls were checked.

## [2.21.0] - 2026-11-08

### Added
- `Route::action($route, $capability, $options)`: a request answered by a capability declared `webOnly: true`, for what
  `Route::page` and `Route::form` cannot say: a sign-in between two sites, a gate, a page that decides where to go, a
  payment page. It takes the access options of `Route::page`; a `GET` may change data.
- `#[Capability(..., webOnly: true)]`: reachable through `Route::action` only, never REST, MCP, the JS client, the CLI,
  `Route::page`, `Route::form` or `$this->call()`.
- `Caligrafy\Web`: what such a capability answers with: `Web::view()`, `Web::redirect()`, `Web::json()`, `Web::text()`,
  `->header()`. `Service::capability()` calls another capability as the same person; `TestCase::action()` tests one.
- `Route::bots()`: the data routes of the Watson bot apps.
- `Route::page` `query` takes defaults: `'query' => ['app' => 'index']`.

## [2.20.0] - 2026-11-08

### Added
- `Route::page`: `visitorsOnly` (a path: signed-in people are sent there), `comeBack` (a visitor goes to
  `/login?return=<this page>`) and `query` (the names of the query string the view gets, as strings).
- `Route::form`: `visitorsOnly`, `same` (two fields that must match), `accepted` (a box that must be ticked), `inputs`
  (values only the server sets: an array or a callable) and `signsIn` (the field of the capability's answer that holds
  the id of the person to sign in). `success` can already be a full address: a payment page.
- `Route::redirect`: a fourth argument, `['keepQuery' => true]`, takes the query string along.
- `Route::auth` goes back to `/login?return=<a page of this site>` after signing in. Any other address is ignored.

## [2.19.8] - 2026-11-08

### Security
- The session cookie is `HttpOnly` (the JavaScript of a page cannot read it) and, when the site is on HTTPS, directly or
  behind a load balancer that sends `X-Forwarded-Proto: https`, `Secure`.

## [2.19.7] - 2026-11-08

### Fixed
- `upgrade` and `update` match the whole controller name in the routes: a route to `FaceAuthController` or
  `ServicesAdminController` counted as a use of `AuthController` or `AdminController` in 2.19.6, which added those unused
  files back to the project.

## [2.19.6] - 2026-11-08

### Added
- `Route::auth(['attemptsPerUser' => 20])`: the failed sign-ins of one username, from any address, before it is locked
  (0, off, by default), against guessing spread over many machines. `attempts` still counts per address and username.

### Changed
- `upgrade` and `update` do not add back `AuthController` or `AdminController` to a project that removed them when no
  line of code of its routes names them (only with `Route::auth` before): an app with its own sign-in keeps them out.
- With `Route::auth(['register' => false])` the sign-in page and the top bar of the pages do not link to a sign-up page
  that does not exist (`AuthRoutes::signUpOpen()`).

### Documentation
- Plugin 1.31.6; the wiki (Authentication, Declarative routes) documents `attemptsPerUser`.

## [2.19.5] - 2026-11-08

### Added
- `Route::auth(['level' => 1])`: the lowest permission level that may sign in (0 by default). Below it, a sign-in is
  refused exactly like a wrong password and counted toward the lock; a passkey sign-in answers 401, and
  `signInAfterRegister` does not sign that person in (`AuthRoutes::mayEnter()`).
- `Route::download(..., ['columns' => [...]])`: the header row and its order, written even when the result has no row.

### Changed
- A `Route::download` whose capability refuses its inputs (`invalid`: a wrong date, a bad filter) answers 422 with
  the error as JSON, as REST does; it answered 404.

### Documentation
- Plugin 1.31.5; the wiki (Authentication, Declarative routes) documents both options.

## [2.19.4] - 2026-11-08

### Changed
- The sign-up page of `Route::auth` speaks plainly too: "The two passwords don't match. Type the same password in both
  fields.", "A few details need a fix: see the notes under the fields.", "An account already exists with these details.
  Sign in instead, or use other details." and, on the sign-in page after signing up, "Your account is ready. Sign in to
  start." The `messages` option sets each of them (`mismatch`, `register_invalid`, `register_taken`, `registered`),
  like the sign-in ones (`AuthRoutes::MESSAGES`). The template `AuthController` uses the same words.

### Documentation
- Plugin 1.31.4; the wiki (Authentication, Declarative routes) lists the new keys.

## [2.19.3] - 2026-11-08

### Changed
- A failed sign-in of `Route::auth` speaks plainly: "We couldn't sign you in with those details. Check them and try
  again." and, after too many tries, "Too many tries in a row. For your security, wait 15 minutes, then try again."
  (`AuthRoutes::MESSAGES`). The new `messages` option (`['invalid' => ..., 'locked' => ...]`, `{minutes}` is the wait)
  sets an app's own words. The sign-in page shows again with what the person typed in the username (or identifier)
  field, never the password: `Route::auth` gives it in `$user`, and the template `login.pug` and `AuthController` keep it.
- The user capabilities of the template (`services/Users`: sign up, list, get, update and delete a user) use the query
  builder (`User::find()`, `User::where()`, `User::insert()`, `User::query()`), with every value bound, as 2.19 teaches.
- `upgrade` (and `update`) no longer add back `controllers/core/Auth/AuthController.php` to a project whose routes sign
  people in with `Route::auth`: it is held, with the reason (`--force` adds it).

### Documentation
- Plugin 1.31.3; the wiki (Authentication, Declarative routes) and the course (lesson 11) quote the new words.

## [2.19.2] - 2026-11-08

### Fixed
- Face detection drawings sat off the faces with most cameras: `FaceDetector` sized its canvas from the `<video>`'s
  `width`/`height` attributes (640 x 480, 4:3) while cameras usually send 16:9 (1280 x 720), so boxes, landmarks and
  labels were squeezed (about 25% too narrow) and slid off the face away from the center. The canvas now takes the
  picture's size (`detector.mediaSize()`: `videoWidth` x `videoHeight`), follows a change of resolution while the
  camera streams and copies the media's `object-fit`; `fetchImage()` draws the whole picture at the canvas's size.
- The FaceDetect scaffold loads `detect.js?v=<file time>`, so browsers that kept the old script get the new one.
  Existing client apps keep their own `public/<app>/index.php`: add the same `?v=` there.

### Documentation
- Plugin 1.31.2: gotcha G142 (camera overlays: size them from the picture, not the element), `mediaSize()` in the
  API reference and the wiki.

## [2.19.1] - 2026-11-08

### Security
- Client app pages no longer put the request's Cookie (the session id, which defeated HttpOnly) or Authorization
  header in `env.request`: `views/Client/app.pug` passes `request()->forClient()` (method, host, uri, fullUri,
  uriComponents, uriParameters, parameters, parsedURI, currentRoute, fetch, acceptLanguage; the query string only,
  never a POST body or `_token`). `php caligrafer.php update` gives existing projects the new view.
- The root `.htaccess` refuses `backups/` (the copies made by `caligrafer update` and `upgrade`) like the other
  server folders.
- The Vue SPA template (`caligrafer create`) no longer builds `'Bearer ' + VITE_API_KEY` into its public bundle:
  `src/common/app.js` calls the application with the session and an `X-CSRF-Token` header (`apiHeaders()`, the token
  read once from `GET /capabilities`), as client apps do. `initialize` writes no key into the template's `.env`.
- `.gitignore` ignores every `.env.*` file of the project (`.env.testing`, `.env.production`...) except `.env.example`.

### Fixed
- The sign-out form of `Route::auth` (POST `/logout` with the page's `_token`) answered `[ERROR 3000]` after signing
  out; it signs out and redirects.
- `required_file` (and `required|file`) in a capability's rules makes the file input required on every channel: no
  file (web, REST) or no URL/path (MCP, command line) is an `invalid` error, "The <Field> field needs a file"; the
  JSON Schema of the capability lists the field as required, with the file description.
- `POST /mcp` without a token answered the session CSRF check (403, plain text) instead of the JSON-RPC 401 with
  `WWW-Authenticate: Bearer`: MCP posts skip the session check (they authenticate with personal access tokens only
  and never act as the session's user).
- `php caligrafer.php migrate --env <file>` printed the usage: `--env` works anywhere (`migrate --env X`,
  `migrate status --env X`, `migrate "" --env X`).
- The Vue SPA template builds to files that work from `public/<name>/dist/`: hash history (`createWebHashHistory`),
  `base: './'` in `vite.config.js`, no nested `#app` in `App.vue`, and `dist/` is no longer git-ignored (the
  production image does not run npm).

### Documentation
- The README, the wiki and the course are rewritten for 2.19, each topic both with Claude and by hand (one
  prescriptive way, every example run). Plugin 1.31.1: gotchas G136-G141, the AI recipes as capabilities, the
  webhook capability guard.

## [2.19.0] - 2026-11-08

### Performance
- Faster than Symfony 8.1 and Laravel 13 on all 16 measures of the benchmark (requests per second, median, slowest
  1%, memory; plain text, JSON, a database query, an HTML page), more than twice the requests per second of 2.18.2.
- Phug's debug mode only with `APP_DEBUG=true`; cached views run through Phug's Optimizer (`VIEW_OPTIMIZER=false`
  turns it off); views compiled in debug mode are kept apart.
- No 1 MB output buffer per request.
- Sessions only when used: a read (GET, HEAD) without a session cookie gets its session when it reads the CSRF
  token, writes to the session after the settings ran, or its page carries the token; POST, PUT and DELETE always
  start it. `SESSION_LAZY=false` starts every session at once, as before.
- Database rows fetched as arrays, no longer encoded to JSON and back.
- `.env` compiled to `.env.php` (`php caligrafer.php env cache | clear`; the deploy step does it), used while `.env`
  keeps the content it was compiled from.
- The class map is checked by one request at a time in production.

### Added
- Queries: `Database::table('books')` and `Book::query()` / `Book::where()` / `Book::find()`: bound values and
  validated names, `paginate`, `count`, `pluck`, `chunk`, `search`, `insert` / `update` / `delete` (a where required),
  eager loading `with()` / `withCount()` by naming convention or explicit settings, `Database::transaction()`, an N+1
  warning in development.
- Declarative routes: `Route::form` (a form's post calls a capability, then redirects, or goes back with
  `errors()`, `old()` and `flash()`), `Route::auth` (sign-in, sign-out, sign-up, throttled, passkeys, `identifier`,
  `signInAfterRegister`), `Route::webhook` (Stripe signatures), `Route::download` (CSV or JSON), `Route::redirect`,
  and the `file` rule of capabilities.
- Validation rules `exists,<table>.<column>`, `unique,<table>.<column>` and `current_year` in `min_numeric` /
  `max_numeric`.

### Changed
- `Model` provides `find()` through `__call` (an instance: as before) and `__callStatic` (`Book::find()`: the query
  builder) (G122).
- The sign-in page uses `Route::auth`'s identifier.

### Fixed
- An empty argument in a rule (`max_numeric,`) no longer stops the capability schema.

### Documentation
- The wiki pages Queries, Declarative routes and the 2.19.0 release notes; every page revisited; the elegance
  benchmark (the same app in Caligrafy, Laravel and Symfony).
- Claude Code plugin 1.31.0: skills build with declarative routes and queries instead of controllers, the reviewer
  checks them, API reference and gotchas G122-G135.

## [2.18.2] - 2026-11-07

### Fixed
- `php caligrafer.php doctor` checks every framework table (tokens, audit log, job runs, jobs, cache, migrations):
  a project updated to 2.18 without `platform install` is told so. `quickstart` and the `platform install` help name
  the tables 2.18.0 added.

### Documentation
- Every wiki page and the Claude Code plugin read again against 2.17.0 and 2.18.0: the class map replaces "every file
  is loaded on each request" (Getting started, Controllers, Models, Testing Caligrafy, `ARCHITECTURE.md`), `tests/`
  holds the app's tests (`CONTRIBUTING.md`, `phpunit.xml.dist`), migrations wherever a table changes (Models,
  Relationships, Authentication, Security and upgrading, How Caligrafy works, Quickstart with Claude), the new commands
  and tables in every list, the behavior changes of 2.17 and 2.18 in Security and upgrading, Home's features and links.
- Claude Code plugin 1.30.2: the `db` skill writes and runs migrations; `update` installs the new tables, fixes
  `tests/.gitignore` and checks tests and migrations; `ship` and `idea` check tests, migrations and background jobs;
  `marketplace` reads migrations and jobs; the `caligrafy-reviewer` agent checks the 2.18 rules; the skill's workflow,
  the API reference (autoloading, capability discovery, the CLI table) and gotchas G19 and G68 are current.

## [2.18.1] - 2026-11-07

### Documentation
- The banner image is only on the README and the wiki's Home: removed from the other wiki pages and from the Claude
  Code plugin's copies of them (plugin 1.30.1).

## [2.18.0] - 2026-11-07

### Added
- Migrations (`Caligrafy\Migrations`): each database change in a numbered SQL file of `application/migrations`,
  run once, in order, recorded in `caligrafy_migrations`; `php caligrafer.php migrate [status | make <name>]`. The
  deploy step runs the pending ones after the `create_db.sql` scripts; `doctor` reports pending ones and ones edited
  after they ran. Statements are split outside quotes and comments.
- Background jobs (`Caligrafy\Queue`): `Queue::push('<capability>', $input, ['delay', 'attempts', 'timeout', 'queue'])`
  runs a capability later, each run in its own process, stopped at its timeout, tried again after 30 s, 1 min, 2 min...
  (an input the capability refuses fails at once). Workers: the framework's capability `queue_work` in
  `application/config/schedule.php` (the scheduler, Caligrafy Cloud), or `php caligrafer.php queue work`;
  `queue status | list | failed | retry`. Table `caligrafy_jobs`.
- The cache (`Caligrafy\Cache`): `remember`, `get`, `put`, `forever`, `forget`, `flush`. `CACHE_STORE`: `database` by
  default with a database (the `caligrafy_cache` table, shared by the web server, the queue, scheduled jobs and every
  server), `file` without one, or `off`. `php caligrafer.php cache clear`.
- Testing an app: `Caligrafy\Testing\TestCase` (`call()` as the command line, a guest or a user,
  `assertCapabilityFails()`, `render()`, `fake()`, `assertQueued()`), each test in a rolled-back transaction;
  `php caligrafer.php test [<filter>]` and `test make <Name>`; `DB_TEST_DATABASE` or `.env.testing`.
- Dependency injection (`Caligrafy\Container`): capabilities are built by the container, so their constructors get what
  they use; `bind`, `singleton`, `instance`, `make`, bindings in `application/config/container.php`.
- `Database::connection()`; `Scheduler::spawn()` (the child process of a scheduled job and of a background job).
- `.env.example`: `DB_TEST_DATABASE`, `CACHE_STORE`. `platform install` and the deploy step create `caligrafy_jobs`,
  `caligrafy_cache` and `caligrafy_migrations`.

### Changed
- Classes load when they are used (`Caligrafy\ClassMap`): the first unknown class of a request no longer loads every
  PHP file of the framework and of `application/`. A map of the classes, kept in a private folder of the temporary
  directory, loads each one when it is first used; a file that does more than declare classes (functions, code) is
  loaded at start, as before. Capabilities are found from the files that mention `#[Capability`. A class added while the
  app runs is found at once in development, within a minute with `APP_ENV=production`. `CLASS_MAP=false` in `.env`
  restores the old loader.
- `tests/` is no longer loaded on every request (it holds the app's tests), and its `.gitignore` keeps them in git.
- Claude Code plugin 1.30.0: the Migrations, Background jobs, Caching, Testing your app and Dependency injection pages,
  the API reference, gotchas G118-G121; the `new-capability`, `new-resource`, `idea` and `deploy` skills use
  migrations, jobs, the cache and tests.

## [2.17.0] - 2026-11-07

### Changed
- Compiled Pug views are kept between requests (`View::cache()`): a view is compiled to PHP once, and again only when
  it or a file it includes or extends is saved, so edits still show at once. Pages are the same, 3 to 8 times faster
  (the HTML page of the benchmark went from about 124 to about 941 requests per second). The folder is private to the
  project and the system user (`<tmp>/caligrafy-views-<project>-<user>`, `0700`); without one that can be written,
  views are compiled as before. `VIEW_CACHE=false` turns it off; a project that sets Phug's `cache_dir` keeps its own.
- After copying files that keep their old modification times to a server without Docker (`rsync -a`, `cp -p`), empty
  `/tmp/caligrafy-views-*` (G117).
- Claude Code plugin 1.29.0: gotcha G117, the API reference of `View`, the Views and Putting it online pages.

## [2.16.5] - 2026-11-06

### Fixed
- `/caligrafy-quill:ship` on a Mac with an SSH key on GitHub: `github.sh push` stopped with no message and pushed
  nothing, and `github.sh publish` took an existing repository for a missing one and asked for the GitHub CLI. An empty
  array is an unbound variable for macOS's bash 3.2 under `set -u` (G116). QA now runs both offline with the computer's
  own `/bin/bash`.

## [2.16.4] - 2026-11-05

### Documentation
- Stripe, going live (wiki 9.2): with `APP_ENV=production` payments use the live keys; an app that added a Stripe
  webhook creates its endpoint again in live mode with the live signing secret, and disables the test-mode endpoint left
  on the production address (its events fail with `400`, and Stripe emails about them). The framework's own checkout
  methods use no webhook.
- Claude Code plugin 1.28.4: gotcha G115, and the `deploy` skill checks the payment keys and webhooks before going live.

## [2.16.3] - 2026-11-03

### Changed
- `php caligrafer.php cloud apps`, `cloud status` and the end of `cloud deploy` print `[password protected]` for an app
  its owner locked with a password on Caligrafy Cloud (never the password itself). Until an app is offered to the
  marketplace, its Cloud page can lock it: every visitor types the password once per browser, its owner included.
- Claude Code plugin 1.28.3: the `ship` and `deploy` skills take a locked app (a `302` to its password page, a `401` to
  an API call) for an app online, not a failed deploy; the `marketplace` skill says offering removes the password;
  gotcha G114.

## [2.16.2] - 2026-11-03

### Fixed
- The social card (`modules/metadata.pug`): every page built on `site.pug` prints it, from `metadata()` in
  `application/config/config.php` (new projects have a commented example) or the `'metadata'` of its view; `og:type`
  is `website` (was `og:product`, refused by Facebook), the image is 1200x630 with its alt text, `og:url` is the page's
  own address (`site_url`, else `APP_URL`), and nothing is printed before a `title` (no placeholder values).

### Changed
- The footer of `site.pug` always starts one screen down: just below the screen on a short page, right after the
  content on a long one (`body.cq-site` is a flex column in `layout.css`, `--cq-footer-h` set by a script).
- Caligrafy's black logo for `favicon.ico`, the Apple touch icons and the manifest's icons; `site.pug` and
  `touchicons.pug` link them with their modification time, so browsers fetch a replaced icon again.
- Claude Code plugin 1.28.2: `/caligrafy-quill:idea` writes the card of every new app; gotchas G112 and G113.

## [2.16.1] - 2026-11-03

### Changed
- The wiki shows a worked example of a scheduled job (Scheduled jobs) and of a notification sent by a job
  (Notifications); the course has lesson 15, Reminders.
- Claude Code plugin 1.28.1: the `idea` skill plans and builds jobs and alerts when an idea asks for them, the `design`
  skill checks the emails in the new style, the `deploy` skill sets up notifications on an own server; gotcha G111.

## [2.16.0] - 2026-11-03

### Changed
- An address no route declares answers 404 Page Not Found (`[ERROR 1005]`, or JSON to an API call) instead of running
  the first route of `web.php` with status 200; an address declared only with other methods answers 405 with an `Allow`
  header; `/` is matched by its own route, and `HEAD` is answered like `GET`. Projects whose links relied on landing on
  the first route need a route for them.
- Claude Code plugin 1.28.0: gotcha G4, the Routing and Helpers pages.

## [2.15.0] - 2026-11-03

### Added
- Notifications: `Caligrafy\Notify::user($userId, $message)` sends a message (title, body, url, tag, urgency) to every
  channel the user turned on: web push to each browser they subscribed (`minishlink/web-push` 11, VAPID keys from
  `php caligrafer.php notify keys`, kept 24 hours for a device that is off, an expired subscription deleted at its first
  404 or 410) and email to a confirmed address (a link valid 24 hours, one-click unsubscribe with the
  `List-Unsubscribe` headers, in the colors and font of the app's design style). At most `NOTIFY_RATE_PER_HOUR` (30)
  per user and hour; every call logged without its body (`caligrafy_notifications`, 30 days); `Notify::forget()`.
- Built-in capabilities in every project (`framework/services/Notify`): `notify_status`, `notify_subscribe`,
  `notify_unsubscribe`, `notify_email_set`, `notify_email_confirm`, `notify_preferences`, `notify_test`, each on the
  signed-in user's own data and kept out of MCP (`#[Capability(mcp: false)]`, new).
- `public/js/notify.js` (`Notify.status()`, `enable()`, `disable()`, `test()`...), the `push` and `notificationclick`
  handlers of `public/sw.js`, `Route::notifications()` (the confirm and unsubscribe pages; `quickstart` adds it), the
  settings `NOTIFY_CHANNELS`, `NOTIFY_RATE_PER_HOUR`, `VAPID_*`, `APP_URL` and `MAIL_FROM`, `Mail::sendMail()` headers,
  `php caligrafer.php notify keys | test | status`, and a doctor check of the keys.
- Claude Code plugin 1.27.0: the Notifications page, the API reference, gotchas G109-G110, and the `new-capability`
  skill writes alerts.

## [2.14.1] - 2026-11-03

### Added
- `php caligrafer.php cloud jobs <name> [run <job> | history <job> [--limit 20]]` and `cloud logs <name> --jobs`:
  Caligrafy Cloud now runs the scheduled jobs of its apps (read from the deploy step's `caligrafy-schedule` line at
  each deploy, one run at a time, while the app is online; 20 jobs per app; an email after 10 failures in a row).
- Claude Code plugin 1.26.1: the Scheduled jobs page and the release notes say how Cloud runs them; the `ship` skill
  checks the jobs of a shipped app.

## [2.14.0] - 2026-11-03

### Added
- Scheduled jobs: an app declares in `application/config/schedule.php` which capabilities run on a timer (`every`
  1m to 1d, or a five-field `cron` in a timezone), with fixed inputs, a timeout (55 s by default, at most 300) and
  `enabled`. `Caligrafy\Scheduler` validates the file and runs the jobs: one run at a time per job (a database lock),
  in a child process stopped at its timeout, with full access as `Context::system('schedule', <job>)` (the audit log
  records `schedule` and the job's name), each run recorded in the new framework table `caligrafy_job_runs` (kept
  30 days).
- `php caligrafer.php schedule list [--json] | run <job> | due | work | history [<job>]`: `--json` is the versioned
  listing Caligrafy Cloud reads at deploy time. Exit codes 0 ok, 1 failed or timed out, 2 invalid file, 3 skipped.
- `doctor` checks the schedule file; `platform install` and the deploy step create `caligrafy_job_runs`. The deploy
  step prints the jobs on one line of the start-up log (`caligrafy-schedule {...}`, or `caligrafy-schedule-invalid`),
  where Caligrafy Cloud reads them; `schedule run <job> --if-due` runs a job only when it is due this minute in its
  timezone.
- `docker-compose.yaml` has a `scheduler` service running `schedule work`, started by `php caligrafer.php server start`.
- Claude Code plugin 1.26.0: the Scheduled jobs page, the API reference, gotcha G108 (a job has nobody signed in),
  the `new-capability` skill writes jobs and the `deploy` skill runs them on an own server.

## [2.13.6] - 2026-11-03

### Changed
- `qa/run.sh` takes the first free ports from 8090 and 3316 when `QA_WEB_PORT` / `QA_DB_PORT` are not set: other
  projects' servers often hold those, and the suite failed to start. The wiki (Testing Caligrafy, Security and
  upgrading) and gotcha G38 of the Claude Code plugin 1.25.6 say so.
- The release steps of the contributor skill: the maintainer's apps on Caligrafy Cloud are deployed with
  `php caligrafer.php cloud deploy <name>`, never through Coolify, and the four-part report closes every update.

## [2.13.5] - 2026-11-02

### Fixed
- `php caligrafer.php deploy` stopped at an `ALTER TABLE ... ADD COLUMN` (or `ADD INDEX`, `ADD CONSTRAINT`) of a
  changed `create_db.sql` the second time the script ran ("Duplicate column"): the script was never recorded and every
  later deploy failed on it, although gotcha G68 recommended those lines. A statement that only adds what is already
  there (MySQL/MariaDB errors 1060, 1061, 1826) is now skipped (`Deployer::alreadyApplied()`), so a new column ships
  with the code.
- `redirect()` put the site's own address in front of a full address (`https://...`): it is now used as it is.
- `doctor` warns about two Pug mistakes that only show when the page renders: a dollar sign before digits, which
  vanishes (`$40` shows nothing; write `&#36;40`), and code on the line of a one-line `- if` / `- foreach`, which does
  not compile (`Doctor::pugPitfalls()`; gotchas G105, G106).

### Changed
- Claude Code plugin 1.25.5: gotchas G105-G107 and G68, the UI guidelines (buttons of a page's own colored section),
  and the pages of caligrafy.com it describes: Listings, Earnings, Tasks and Library, the three ways to get an app on
  Explore (the prompt, the code, managed for you) and Submit your idea.

## [2.13.4] - 2026-11-02

### Changed
- Caligrafy accounts (caligrafy.com and Caligrafy Cloud) sign in with their email once it is confirmed, and have a
  *Forgot your password?* with a 6-digit emailed code. The `ship` skill tells the user what to do at each step (the
  confirmation email, the code), the wiki (Putting it online, Quickstart with Claude) says it, and
  `php caligrafer.php cloud account` asks to open the confirmation link.

## [2.13.3] - 2026-11-02

### Fixed
- A form with no `method` leaks its fields into the address when its script does not run: the browser sends it as a
  GET (found on Caligrafy Cloud's sign-up page, whose view did not load its script: the email and the password went
  into the address). The Tasks example's form and the template payment page now have `method='POST'`, and `doctor`
  warns about a Pug form of `application/views` with an email or a password field and no method
  (`Doctor::formsWithoutMethod()`). The UI guidelines, the `idea`, `new-capability` and `new-resource` skills and the
  new gotcha G104 say it: every form has a method, the page loads its script, field errors go under their own field.
- `doctor` in the framework's own repository said its Claude Code plugin was fine without comparing versions; it now
  warns when Claude Code runs an older copy than `claude-plugin/`, as it does in projects. The tooling tests fail in
  that case, so a release cannot go out with a stale copy.

## [2.13.2] - 2026-11-02

### Changed
- Caligrafy's new positioning: **Describe it. Approve it. Ship it.** Your idea turned into a complete app. The README,
  the wiki (Home, sidebar, Quickstart with Claude, Quickstart, How Caligrafy works, Claude Code Plugin), the plugin,
  `CLAUDE.md`, `AGENTS.md` and `composer.json` lead with the three steps; build once, experience everywhere is what
  makes the app complete. A new black banner, `public/images/resources/describe-approve-ship-banner.png`.
- The `idea` skill follows the three steps. When the user asks to review before shipping ("stop before putting it
  online"), it builds and checks the app, reports what changed since the plan, and waits; later changes get a plan
  first too. Its pages show each refused input's message under its own field, and its check signs in after signing
  up. Found by running the new course (caligrafy-quill-course) with Claude.

### Fixed
- `php caligrafer.php plugin` in the framework's own repository renamed its plugin source from `caligrafy` (the name
  people add from GitHub) to a project name; it now keeps it, as `doctor` already did (`PluginSource::isFramework()`).
- `php caligrafer.php plugin` took another project's install for this one when that project's source name started with
  this one's (`caligrafy` and `caligrafy-myapp-1a2b` in `claude plugin list`), and did not install the plugin. It now
  reads Claude Code's install record for this folder.
- During a QA run (`qa/run.sh`, which generates an `application/` in the framework's folder), the framework's own
  repository was taken for a project: `doctor` warned about its shared plugin name and `plugin` could rename it.

## [2.13.1] - 2026-11-02

### Fixed
- A new skill of the Claude Code plugin was missing after an update (`/caligrafy-quill:marketplace` after updating to
  2.13.0): Claude Code runs a copy of the plugin made at install time, which `update` did not refresh. `update` and
  `php caligrafer.php plugin` now refresh it when the project's plugin is newer (`claude plugin marketplace update`,
  `claude plugin update ... --scope project`), and `doctor` warns while it is older. In Docker, the update says to run
  `php caligrafer.php plugin` on the computer.

## [2.13.0] - 2026-11-01

### Added
- Selling an app on the marketplace of caligrafy.com (Caligrafy sells a prompt that recreates it; its maker earns 25%
  of every sale). The Claude Code plugin's new `marketplace` skill reads the whole code, runs the app as a separate
  Docker project and walks it to screenshot its key features (5 at most, a fake camera for camera apps), writes the
  title, the description, the prompt and an estimated price window in `.caligrafy/marketplace.json` (ignored by git),
  then submits it. See [Release notes: 2.13.0](https://github.com/caligrafy/caligrafy-quill/wiki/Release-notes:-2.13.0).
- `php caligrafer.php cloud submit <name> [--file <path>] [--no-deploy] [--no-wait]`: sends the listing and its
  screenshots to Caligrafy Cloud with the project's sign-in, then deploys the app.

## [2.12.4] - 2026-11-01

### Fixed
- The top bar of the masters (`site.pug`, and `layout.pug` under `layoutblocks.pug`) showed Sign in and Create account
  to a signed-in person on every page whose controller did not pass `$authorized` (the payment page, for example). It
  now asks the session (`$authorized || authorized()`).

## [2.12.3] - 2026-11-01

### Fixed
- `php caligrafer.php cloud account` and `cloud apps` show an unlimited Caligrafy Cloud account as such: "unlimited (no
  credits needed...)" instead of a credit count, and "(no end)" instead of the time left of its apps, which Caligrafy
  Cloud never pauses (`no_end` and `unlimited` in its answers).

## [2.12.2] - 2026-11-01

### Added
- For contributors to the framework: the Claude Code skill `caligrafy-contributor`
  (`.claude/skills/caligrafy-contributor/SKILL.md`) carries every framework change to the plugin, the README, the wiki,
  the version, the changelog, QA and the release, then asks whether to review the course and whether to update and
  deploy caligrafy.com and Caligrafy Cloud.

### Fixed
- Contributor files stay out of projects: release archives leave out the skill and `.gitattributes`
  (`export-ignore`), `php caligrafer.php update` never adds them, and `php caligrafer.php initialize` deletes the
  skill from a clone.

## [2.12.1] - 2026-11-01

### Fixed
- The last pages outside Caligrafy's look:
  - `public/offline.html` (shown by the service worker when a page cannot load): the top bar with the Caligrafy mark,
    one message and a black action, still self-contained.
  - `modules/messaging.pug` and `modules/social.pug` (pages of the older masters): the message is an `.alert` /
    `.cq-alert` that `look.css` styles; the share links are plain links (they needed an icon font no page loads).
- The bot template (`php caligrafer.php app <name>` of type bot) no longer calls `__bots__/<app>/undefined`, which
  answered 500, when the address has no `?botSkillId=`: it says so at once.

## [2.12.0] - 2026-11-01

### Added
- A list and its detail, side by side, in Caligrafy's look (`public/css/layout.css`): `.cq-split > section.cq-split-main
  + aside.cq-split-detail`, right after a title band. One column on phones; from tablets up the list on the left and
  the item opened (or a form, one field a line) in an ash panel on the right that stays in view while the list
  scrolls. Scoped to pages of `site.pug` (`body.cq-site`): the older `.cq-split` of `tokens.css` is unchanged.

## [2.11.0] - 2026-11-01

### Added
- Caligrafy's new look on every out-of-the-box page: sign-in, create account, the account and admin pages, the
  welcome page, the AI page, the Tasks example, payment and checkout, the bot, the Vue app and single page application
  templates. A white canvas, a light top bar with the Caligrafy mark, one message per screen, full-width bands, rows
  and tiles, Caligrafy black for the main action, Inter type, no cards; responsive on phones, tablets and desktops.
  - `public/css/layout.css` (the structure), `public/css/look.css` (the look, as `--design-*` tokens feeding the `--cq-*`
    tokens) and `public/css/camera.css` (full-screen camera pages).
  - The master `default/master/site.pug` (blocks `title`, `brand`, `nav_links`, `content`, `footer`,
    `additional_css`, `additional_scripts`; a Menu button on phones; versioned stylesheet links) and the modules
    `notice.pug` (messages above a form) and `share.pug`. `layoutblocks.pug` stays and loads `look.css` too.
  - The Caligrafy mark, `public/images/resources/caligrafy-mark.svg`, and the documentation banner
    `public/images/resources/build-once-banner.png`, now black.
- Face detection, machine learning and the face sign-in recipe fill the screen with the camera: the title and status
  at the top, the actions at the bottom, an oval guide and a sheet for forms over the camera.
- The Stripe Payment Element of `default/pages/payment` takes the page's colors, corners and type from its tokens.

### Fixed
- `Payment::createCheckout()` failed on Stripe accounts with Managed Payments (the default for new accounts) when the
  product had no tax code. Without `tax_code` it now creates a classic Checkout (`managed_payments` off); with one,
  Managed Payments stays on; `managed_payments` in `$payment_intent_data` decides either way.
- The single page application template (`framework/librairies/app`) imports `layout.css` and `look.css` and its
  components use the new look (top bar with the mark, title band, tiles).

## [2.10.2] - 2026-11-01

### Fixed
- A new project opened in Claude Code before `quickstart` (the Quickstart with Claude: clone, `claude`, then
  `/caligrafy-quill:idea`) registers the shared `caligrafy` source from its folder. Once `quickstart` gives the project
  its own name, `php caligrafer.php plugin` (which `quickstart` runs) now removes that `caligrafy` registration when it
  points to this folder, so the next clone registers its own instead of loading this one's plugin.

## [2.10.1] - 2026-11-01

### Fixed
- Each project's Claude Code plugin source gets the project's own name (`Caligrafy\PluginSource`). Every project
  named it `caligrafy`, and Claude Code keeps one source per name for the whole computer: the first project opened
  won, every other project got that project's plugin (an older one, without the newer skills such as `design`), and
  none got any once that folder was deleted. `initialize` renames it to `caligrafy-<folder>-<4 hex>` in
  `.claude/settings.json` and `.claude-plugin/marketplace.json`; `update` does it for existing projects (and no longer
  compares those two files with the release's).

### Added
- `php caligrafer.php plugin`: gives the project's plugin source its own name, registers it with Claude Code
  (`claude plugin marketplace add`, replacing a registration from another folder) and installs the plugin for the
  project, when the `claude` command is on the computer. `.bin/caligrafer quickstart` does it after the quickstart,
  also for a project served by Docker (the container has no `claude`).
- `doctor` reports the plugin: a source still named `caligrafy`, or read from another folder, is a warning.

## [2.10.0] - 2026-11-01

`php caligrafer.php upgrade` checks for a newer release of Caligrafy Quill first.

### Changed
- `upgrade` asks GitHub for the latest release (`Updater::newerRelease()`). When it is newer than the project's, the
  dry run shows what moving to it changes and `upgrade --apply` applies it, exactly like `update` (the framework, the
  release's other files, `composer.json`, `.gitignore`, `.env`, then the `application/` templates). When the project
  runs the latest release, or with `--local`, or with `--force`/`--keep`, it compares `application/` with this
  release's templates as before. Offline, it says it could not check and compares the templates.
- `update` runs `upgrade --apply --local` at the end, so it never looks for another release.

## [2.9.2] - 2026-11-01

### Fixed
- `.bin/caligrafer` passes the arguments of a command as typed. It passed only the first word after the command,
  lowercased, then `off` when no local server was running, so `.bin/caligrafer design use linear.app` selected a
  style named `off`, and `cloud deploy <name>`, `token create <name>`, `call`, `service` and the other commands with
  more than one argument lost theirs. `initialize` and `server` still get the word that says Docker serves the project.
- `initialize` no longer deletes a `.git` folder without being told: it asks in a terminal and keeps it otherwise;
  `initialize --yes` deletes it (`quickstart` passes it, after its own question). `.bin/caligrafer` never runs
  `initialize` on the way to another command any more: in a folder without `application/` it says to run
  `quickstart`. Before, any launcher command run in a clone of the framework initialized it and deleted its history.

## [2.9.1] - 2026-11-01

### Fixed
- `php caligrafer.php update` no longer adds the release's documents (`LICENSE`, `README.md`, `CHANGELOG.md`...) to a
  project that does not have them: a project's documents are its own, and the framework's `LICENSE` must not license
  it. They are still replaced when the project has an untouched copy.

## [2.9.0] - 2026-11-01

A project updates in one command: `php caligrafer.php update` moves it to the latest release and applies everything
that can be applied safely, keeping what you changed.

### Added
- `php caligrafer.php update [<version>] [--check] [--yes] [--no-composer]` (`Caligrafy\Updater`): downloads the
  project's release (`Framework::VERSION`) and the target release (the latest by default) from GitHub, then replaces
  `framework/` and `claude-plugin/` whole (keeping `framework/librairies/app/.env`), compares every other file of the
  release with the project's release (an untouched copy is replaced, a missing one added, a changed one kept with the
  new version in `<file>.caligrafy-new`, a file the release did not change left as it is; the project's documents
  such as `README.md` are never overwritten when changed), merges `composer.json` (new packages and the versions the
  project did not change, then `composer update` for them), the new lines of `.gitignore` and the new settings of
  `.env` with their defaults, and runs `upgrade --apply` from the new release. Everything replaced is backed up first
  in `backups/caligrafy-update-<from>-to-<to>-<time>/`; uncommitted git changes stop it unless `--yes`; `--check`
  reports only. `.bin/caligrafer update` passes it through.
- Claude Code plugin 1.21.0: the `update` skill runs it and merges every `.caligrafy-new` file into the project's own
  version; gotcha G94.

## [2.8.0] - 2026-11-01

Design styles: every page can take another look with one setting, and Claude restyles the pages to match it.
Caligrafy's own look stays the default, and nothing changes until a style is selected.

### Added
- Design styles: another look for every page, picked with one setting, with Caligrafy's own look as the default.
  `framework/design/` holds every style (`DESIGN.md`: a design system description written for AI agents: colors,
  type, spacing, components), with `README.md` explaining the layout: `vendor/<vendor>/` for collections copied from
  elsewhere, starting with the 84 styles of [VoltAgent/awesome-design-md](https://github.com/VoltAgent/awesome-design-md)
  (`vendor/awesome-design-md/`, MIT, with its `LICENSE`, attribution, `SOURCE` commit and `sync.sh` refresh), and
  `local/` for styles added to Caligrafy itself, starting with `interstellar` (the Interstellar laboratory operations
  design system, its origin in `local/README.md`). A project adds its own in `application/design/<name>/DESIGN.md`.
  On a name clash the first wins: `application/design`, then `local`, then the vendors in alphabetical order.
- `DESIGN_STYLE` in `.env` (empty by default, in `.env.example` and `.env.docker`). When it names a style whose
  stylesheet `public/css/designs/<name>.css` exists, the layout (`layoutblocks.pug`) and the Vue app template
  (`framework/plugins/app/index.php`) link it after `styles.css`, Bootstrap, `theme.css` and `tokens.css` with the new
  `design_stylesheet()` helper (versioned by its modification time). An empty setting, an unknown name, a name that
  is not a style name (no paths) or a style without its stylesheet changes nothing: the Caligrafy look.
- `php caligrafer.php design list [--json] | show <name> | use <name> | off | status`: lists the styles, selects one
  or goes back to the Caligrafy look by writing `DESIGN_STYLE` in `.env` only (`Caligrafy\Designs`).
- `doctor` reports the selected style: `OK` for the Caligrafy look or a style with its stylesheet, `WARN` for an
  unknown name or a style whose stylesheet is not written yet, with the fix.
- Claude Code plugin: the `design` skill (`/caligrafy-quill:design [style | off]`) reads the selected `DESIGN.md`,
  writes the one override stylesheet (tokens, layout, sign-in pages, buttons, fields, every page component, phone
  width) without editing the Caligrafy stylesheets or the views, and checks the pages in a browser at desktop and
  phone width. Worked examples for a light and a dark style; gotchas G92-G93; the wiki page Design styles.

### Changed
- The production image (`Dockerfile.dockerignore`) leaves `framework/design/` out: only the stylesheet is used at
  run time. `layoutblocks.pug` has the stylesheet link: `php caligrafer.php upgrade` updates untouched copies.

## [2.7.1] - 2026-11-01

### Fixed
- A personal access token whose expiry falls in the hour repeated when the clocks fall back is no longer refused at
  once. Dates are stored in local time (`SERVER_TIMEZONE`), and that hour names two instants: in America/New_York, a
  token created at 05:21 UTC on 2026-11-01 to expire an hour later was stored as `01:21`, read back as the first
  01:21 (now) and refused. `Tokens::create()` now takes the expiry as a Unix time (`time() + 86400 * 90`) and stores
  it with `Tokens::expiresAt()`: an instant of the second occurrence becomes `02:00`, so a token never stops early,
  at worst an hour late, and a token that expired a minute ago stays expired. A local `'Y-m-d H:i:s'` string is still
  accepted and stored as given; stored tokens keep working unchanged. `php caligrafer.php token create --expires`
  uses it, and `Tokens::verify()` and `token list` share `Tokens::expired()`.

## [2.7.0] - 2026-11-01

From an idea to an application online without handing the work to anyone: pages work online as they do locally,
Caligrafy Cloud signs in with a browser approval, and Claude ships the project by itself.

### Added
- JSON calls from a page to a controller route are accepted with the session and its CSRF token in an
  `X-CSRF-Token` header (`Request::authorizeSessionRequest()`), as capabilities already were: the controller sees the
  signed-in user or a visitor, exactly as for a form post. Pages no longer need the shared API key, which Caligrafy
  Cloud turns off (`LEGACY_API_KEY=false`). The form CSRF check accepts the same header, so a JSON body sent without
  the JSON `Accept` header passes it too.
- `apiHeaders()` in `public/js/services/app.js`: the headers of a call from a client app to its own routes (`Accept` and
  `X-CSRF-Token`; axios sets `Content-Type` itself); `env.csrf` holds the token.
- `php caligrafer.php cloud login` is approved in the browser: it prints a code, opens
  `https://deploy.caligrafy.com/cli?code=...` (from a Docker server it prints the address), and collects the token
  once the owner approves it. No token to create or copy; `--token` and `--paste` keep the old ways, `--no-browser`
  only prints the address.
- `php caligrafer.php cloud key <name>`: the read-only deploy key of an app built from a private repository; `cloud
  create` also saves it in `.caligrafy/<name>-deploy-key.pub`, for `gh repo deploy-key add`.
- `doctor` warns about client app scripts that send the legacy API key.
- Claude Code plugin 1.19.0: the `ship` skill (commit, the GitHub repository over SSH, HTTPS or a browser approval, the
  Cloud sign-in, the deploy key, the deploy and the check, all without hand-offs) and an `idea` skill that asks once.

### Changed
- `[ERROR 1004] Access Denied` says why: no CSRF token and no bearer, a token that is unknown or lacks `*`, the legacy
  key turned off (`LEGACY_API_KEY=false`), the API not activated, or a key of another application. `Errors::raise()`
  takes an optional detail.
- `views/Client/app.pug` gives pages `apiKey` only while the legacy key is on (`null` with `LEGACY_API_KEY=false`).
- The face-login recipe, the bot template (`framework/plugins/bot`) and the documentation examples call their routes
  with `apiHeaders()` instead of the API key.
- Caligrafy Cloud: every new app is free for its first 30 minutes online, from its first deploy (the free minutes
  were once per account); a refused deploy says how many credits the account has.

## [2.6.0] - 2026-11-01

A quickstart from Composer, on the server you already have: MAMP, XAMPP, LAMP or Docker.

### Added
- `composer create-project caligrafy/caligrafy-quill <folder>` ends with `php caligrafer.php created` (Composer's
  `post-create-project-cmd`): it says where the project will be served and the one command to run next.
- `quickstart` on a local server (MAMP, XAMPP, LAMP; Windows too with `php caligrafer.php quickstart`): it gives the
  project its address and `APP_ROOT` from its place in the server's web folder, reads MAMP's own settings (its web
  folder and its Apache and MySQL ports), asks for the MySQL settings with the server's defaults (without a terminal to
  confirm them it skips the database, unless `--db-defaults`: it never writes settings no one confirmed), and creates the database, the framework tables and the example. If the settings it wrote do
  not work, it switches the database off again so that the pages still open. Options `--url <address>`, `--no-db` and
  `--db-defaults`.

### Changed
- `.bin/caligrafer quickstart` picks the server like `.bin/caligrafer server`: a running local Apache with PHP
  installed, else Docker; `--local` or `--docker` chooses.
- `.bin/caligrafer` recognizes the Apache of LAMP on Debian and Ubuntu (`apache2`) as a local server, not only `httpd`.

## [2.5.0] - 2026-11-01

Pages go through one controller, and only capabilities touch the data: the rules of a feature live once, whether a
page, REST, an AI agent or the command line uses it.

### Added
- `Route::page($route, $view, $options)`: a page rendered through the framework's page controller
  (`Caligrafy\PageController`). Every page gets `authorized`, the signed-in `user` (id, username, permissions) and its
  route variables, so no page shows a signed-in person as a visitor. Options: `signedIn` (visitors go to `/login`),
  `level` (people below it go to `/notAuthorized`), `data` (`['book' => 'get_book']`: capabilities called as the person
  who opens the page, with the route variables as inputs; a refusal sends a visitor to sign in, or answers 403 or 404)
  and `with` (fixed values).
- The user capabilities in `application/services/Users` (framework class names: `CaligrafyListUsers`...): `list_users`, `get_user`, `update_user` and `delete_user`
  (administrators: `CaligrafyUsers::ADMIN_LEVEL`, 1 by default, which `AdminController` uses too; never a password; an administrator cannot delete their own account) and
  `register_user` (the sign-up page and the command line only: refused over REST and MCP). AI agents and programs with
  an administrator's token can manage users, with the audit log.
- Error codes 1005 (page not found, 404) and 1006 (forbidden, 403).
- `Route::page` option `notFound`: a view shown, with a 404, when a data capability finds nothing.
- `upgrade` holds the user capabilities (status `held`, with the reason) when the project manages users its own way: a
  customized `AdminController`, or a class or capability of the same name in `application/`. The controllers that
  call them are held too; `--force` adds a file anyway.

### Security
- The user capabilities only answer the command line or a real person at `CaligrafyUsers::ADMIN_LEVEL`: never the
  shared legacy API key or a token without an owner. No one manages someone above their own level or grants more than
  it; an administrator cannot delete their own account; deleting a user revokes their tokens.
- A token whose owner no longer exists is refused (with `Auth::authentication` on), instead of keeping the rights of a
  token without an owner.
- `Route::page` only calls read-only capabilities (opening a page never changes data), takes route variables from the
  route pattern (they win over the query string, which never reaches the view), and reserves `authorized` and `user`.

### Changed
- The user administration pages (`AdminController`) and sign-up (`AuthController@register`) call those capabilities
  instead of the `User` model: the same pages and messages, one set of rules. Signing in and out stay in
  `AuthController`: they are the web session, which capabilities never touch.
- The welcome page (`/` in the template `web.php`) and the Tasks example of `quickstart --example` use `Route::page`.

## [2.4.0] - 2026-11-01

Putting an application online: a production image in every project, the database prepared at every start, and
Caligrafy Cloud.

### Added
- `Dockerfile` and `Dockerfile.dockerignore`: the production image of a project (PHP 8.5 and Apache, the extensions
  Caligrafy uses, `composer.lock` without development packages, the production `php.ini`). `.env` stays out of the
  image: give the container its `.env` as a file at `/var/www/html/.env`. `docker/Dockerfile` remains the development
  image of `docker-compose.yaml`.
- `php caligrafer.php deploy [--wait <seconds>]`: what the production image runs before Apache starts. It waits for the
  database, creates the framework tables, then runs every `application/models/<folder>/create_db.sql` that is new or
  changed since its last run, recorded in the new `caligrafy_scripts` table. A changed script that drops, deletes or
  truncates is never run again on its own; `seed.sql` is never run.
- `php caligrafer.php cloud <login | account | create | deploy | apps | status | logs | extend | credits | secret |
  delete | logout>`: puts the project online at `https://<name>.caligrafy.com` with Caligrafy Cloud
  (https://deploy.caligrafy.com): built from its GitHub repository, its own MySQL database, the first 30 minutes free,
  then credits (a week 2, a month 5, a year 50; 1 credit = 1 USD). The token is kept in `.caligrafy/cloud.json`, now
  ignored by git; `CALIGRAFY_CLOUD_TOKEN` and `CALIGRAFY_CLOUD_URL` override it.
- The production image keeps PHP sessions in `/var/lib/php/sessions`: a volume there keeps people signed in across
  deploys.

### Changed
- The page components of `public/css/tokens.css` take the look of the Caligrafy sign-in card: 600px cards with the
  soft shadow and no grey outline, light labels, the 150px primary button on the left, a white footer section, the
  page just under the header. No markup changes: copy `public/css/tokens.css` from the release.

### Fixed
- With `APP_DEBUG=true`, the SMTP conversation of the mailer was printed into the page or into the JSON answer of an
  API call; it now goes to the server log.

## [2.3.0] - 2026-10-31

What upgrading a real site (caligrafy.com, from a September 2025 project) and building the course on 2.2.0 uncovered.

### Added
- `php caligrafer.php call <capability> ['{"json"}' | key=value ...] [--token <token>] [--guest]`: calls a capability
  from the command line and prints the same JSON as REST. The quickest way to try a capability before any route.
- `upgrade --keep <application/path>`: keeps a page that is an untouched copy of an older template (a default page that
  became a page of your site, such as the home page). The new version is written next to it, and the choice is
  remembered in the manifest.
- `upgrade` also reports, without changing anything: the settings of `framework/settings/.env.example` missing from
  `.env` and the obsolete ones (`CRYPTO_PAY_KEY`), and the views and client apps that still use Bootstrap 3 classes
  (`col-xs-`, `pull-left`, `btn-default`...) that break under Bootstrap 5.
- `doctor` warns about `APP_DEBUG=true` on a site served over HTTPS, and about a `CRYPTO_PAY_KEY` left from Coinbase
  Commerce (closed on March 31, 2026).
- `DB_TIMEZONE`: by default the MySQL session now uses `SERVER_TIMEZONE`, like PHP, so `NOW()`, `CURRENT_TIMESTAMP`
  columns and the audit log share one clock; `DB_TIMEZONE=server` keeps the database server's own time zone.

### Fixed
- The payment page template (`views/default/pages/payment.pug`): the Stripe Payment Element overflowed its box and
  `stripe_global.css` styled the whole page. The payment and checkout templates are now built with the page components.
- Several `.cq-card` in one `.cq-page` now stack (they sat side by side on wide screens).
- The Vue app template (`php caligrafer.php app`) calls the capabilities through the generated JS client instead of
  axios with the shared API key, which `LEGACY_API_KEY=false` refuses.
- `php caligrafer.php create` no longer says the packages were installed when `npm` is missing (the Docker `dev-box`
  has no Node.js) or failed: it says how to install them.
- The bot template says when the assistant cannot be reached, or that the address needs `?botSkillId=`.
- The face detection template shows its buttons at once (enabled when the models are loaded) and says when the camera
  is blocked.
- Claude Code plugin 1.14.0.

### Upgrading
`php caligrafer.php upgrade` (read its new reports), then `upgrade --apply`. Copy `public/css/tokens.css` and
`public/js/services/detect.js` from the release: they are not templates. Existing rows keep their times; new rows use
`SERVER_TIMEZONE` unless you set `DB_TIMEZONE=server`.

## [2.2.0] - 2026-10-31

One command from a fresh project to a working build-once application, and documentation that starts there.

### Added
- `.bin/caligrafer quickstart [--example]`, with Docker only (Composer runs in Docker): installs the libraries, starts
  the server, initializes the project (it asks before deleting `.git`), points `.env` at the Docker database, creates
  the database and the framework tables, and adds `Route::capabilities('/capabilities')` and `Route::mcp('/mcp')`.
  `php caligrafer.php quickstart` does the same on your own server. Every step can be run again.
- `--example`: the Tasks example (`framework/settings/examples/tasks`): five capabilities, a page built with the page
  components, REST routes, the table and the JS client; a web page, `curl` and an AI agent use the same tasks.
- `php caligrafer.php sql <file.sql>` runs a SQL script on the database of `.env`.
- Documentation: a new README and wiki Home, a sidebar organized by what you want to do, and three Start here pages
  (Quickstart, How Caligrafy works, Your first capability); a Caligrafer page with every command in one place;
  every core page says where it fits.
- Claude Code plugin 1.13.0.

## [2.1.3] - 2026-10-31

### Added
- Page components in `public/css/tokens.css`: the look of the sign-in and face login screens for every new page
  (`.cq-page`, `.cq-card`, `.cq-card-head`, `.cq-form`, `.cq-fields`, `.cq-submit`, `.cq-error`, `.cq-tabs`,
  `.cq-count`, `.cq-list`, `.cq-item`, `.cq-actions`, `.cq-empty`, `.cq-foot`...), linked by the default layout, the
  Vue app template and the SPA template.
- Claude Code plugin 1.12.0: UI guidelines that every scaffolding skill, the reviewer and `AGENTS.md` follow, so new
  pages are built with the page components and checked at desktop and phone width; gotchas G59 and G60.

## [2.1.2] - 2026-10-31

### Changed
- The classes that expose capabilities to the world moved to `framework/interfaces/`: `Rest`, `Client` and
  `Mcp\Server`, `Mcp\Http`. `framework/core/` keeps the framework and what a capability is. Class names, routes
  and projects do not change.
- A framework copied over 2.1.0 or 2.1.1 keeps old copies in `framework/core/`: they are never loaded, and
  `php caligrafer.php doctor` asks to delete them.
- `ARCHITECTURE.md` describes where the code lives.

## [2.1.1] - 2026-10-31

### Fixed
- New projects get an empty `application/services/` folder, where capabilities live, as the documentation says.
  `php caligrafer.php upgrade --apply` adds it to existing projects.

## [2.1.0] - 2026-10-31

Build once, experience everywhere: a feature written once as a capability is served to web pages, Vue apps, REST and
AI agents. Additive: existing projects keep working unchanged. The
[Release notes: 2.1.0](https://github.com/caligrafy/caligrafy-quill/wiki/Release-notes:-2.1.0) have the upgrade checklist.

### Added
- Services and capabilities: `Caligrafy\Service` (GUMP rules and filters, `handle()` returns data), `ServiceError`
  (422, 401, 403, 404, 409 with field messages), the `#[Capability]` attribute (scope, permission level, read-only,
  destructive, public) and the `Capabilities` registry (JSON Schema from the rules, permission, validation and audit
  on every call).
- Channels: `Controller::call()` for Pug pages, `Route::capability()` and `Route::capabilities()` for REST (the session
  writes need `X-CSRF-Token`), MCP for AI agents with `Route::mcp()` (Streamable HTTP) and `php caligrafer.php mcp`
  (stdio), and a generated JS client (`php caligrafer.php client`).
- Personal access tokens (`Caligrafy\Tokens`): scoped, expiring, revocable, stored as SHA-256 hashes;
  `php caligrafer.php token create|list|revoke`. `LEGACY_API_KEY=false` turns the shared API key off.
- Audit log (`Caligrafy\Audit`, `php caligrafer.php audit`), framework tables (`php caligrafer.php platform install`).
- `php caligrafer.php service <Name>` and `capabilities [--json|--markdown]`.
- Design tokens (`public/css/tokens.css`, `tokens.json`) shared by the layout, the Vue app and the SPA templates.
- `ARCHITECTURE.md` and `AGENTS.md`; Claude Code plugin 1.11.0 with `/caligrafy-quill:new-capability`.

### Changed
- `Database::execute()` connects on first use, so closure and capability routes can use models.
- Requests with an `Authorization: Bearer` header skip the form CSRF check; JSON controller routes also accept
  personal access tokens with the scope `*`.
- `doctor` reports the framework tables and whether the legacy API key is allowed.

### Security
- The legacy API key is readable by anyone who opens an app page: move clients to tokens and the session, then set
  `LEGACY_API_KEY=false`.

## [2.0.0] - 2026-10-30

The first tagged release. Everything before it was only available as `dev-master`. The
[Release notes: October 2026](https://github.com/caligrafy/caligrafy-quill/wiki/Release-notes:-October-2026) explain
every change, what can break and the upgrade checklist for existing projects.

### Breaking changes
- PHP 8.3 or higher, and stable Composer releases instead of `dev-master` branches (stripe-php 22, Phug 2,
  PHPMailer 7, phpdotenv 5.8, GUMP 2.3, SimpleImage 4.4, groq-php 1.4).
- Errors return real HTTP status codes and JSON errors for API requests.
- Bootstrap 5 without jQuery (the Caligrafy look is kept), Vue 3.5, a Vite 8 + Pinia SPA template instead of Vuex.
- OpenAI on current models with images from `gpt-image-2` (base64), `Assistant` on the Responses API, the Stripe
  Payment Element and Checkout URLs, Coinbase Business, Watson on `WATSON_URL`, ML Core 2.0 and
  @vladmandic/face-api.
- The example controllers moved to the `Caligrafy\Controllers` namespace (short route names keep working).

### Added
- `php caligrafer.php upgrade` brings an existing project's `application/` up to date without overwriting
  customized files.
- `php caligrafer.php doctor` checks `.env`, the database and every configured service (read-only).
- `php caligrafer.php version` and `Caligrafy\Framework::VERSION`; `doctor` shows the version on its first line.
- Namespaced controllers in routes (`'Shop\OrderController@show'`).
- Install to home screen (web app manifest, optional service worker).
- Face login with liveness challenges and anti-replay checks, and passkeys (WebAuthn).
- Open model agents on Groq, Together, Fireworks, OpenRouter or Ollama (`AGENT_PROVIDER`).
- The `caligrafy-quill` Claude Code plugin in `claude-plugin/`.
- PHPUnit unit tests (`qa/unit`) and the Docker QA suite (`qa/run.sh`).

### Security
- `.env` and the server files are no longer served, uploads are limited to an allow-list of extensions, and
  scripts never run from `public/uploads`.

[2.3.0]: https://github.com/caligrafy/caligrafy-quill/releases/tag/v2.3.0
[2.2.0]: https://github.com/caligrafy/caligrafy-quill/releases/tag/v2.2.0
[2.1.3]: https://github.com/caligrafy/caligrafy-quill/releases/tag/v2.1.3
[2.1.2]: https://github.com/caligrafy/caligrafy-quill/releases/tag/v2.1.2
[2.1.1]: https://github.com/caligrafy/caligrafy-quill/releases/tag/v2.1.1
[2.1.0]: https://github.com/caligrafy/caligrafy-quill/releases/tag/v2.1.0
[2.0.0]: https://github.com/caligrafy/caligrafy-quill/releases/tag/v2.0.0
