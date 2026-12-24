# 10. Claude Code Plugin

> Source: Caligrafy Quill wiki - https://github.com/caligrafy/caligrafy-quill/wiki/10.-Claude-Code-Plugin
> Bundled with the caligrafy-quill Claude plugin. Content preserved from the wiki; formatting cleaned.

Caligrafy Quill ships with its own **[Claude Code](https://code.claude.com) plugin**, `caligrafy-quill`, in the [`claude-plugin/`](https://github.com/caligrafy/caligrafy-quill/tree/master/claude-plugin) folder of every project. The plugin is a way to build with the framework, and it is not the framework itself. When you open a project in Claude Code, Claude knows the framework from its source. It knows capabilities, the declarative routes, the query builder, models, Pug views, authentication, payments, Vue apps, bots, face detection, machine learning and the AI integrations. It builds the Caligrafy way, **build once, experience everywhere**, so a feature becomes a capability and every experience (pages, Vue apps, REST, AI agents) calls it. With `/caligrafy-quill:idea` it goes from your idea to an app online. **Describe it. Approve it. Ship it.**

Current version: **1.53.1**, for Caligrafy Quill v2.41.1.

## What the plugin gives Claude

| Component | Name | What it does |
| --- | --- | --- |
| Skill (automatic) | `caligrafy` | The framework knowledge, with every page of this wiki, an API reference and 203 verified gotchas (G1-G203) written from the framework source, UI guidelines for every new page, and recipes for AI chat apps and face login. Claude Code loads it whenever it works in a Caligrafy project |
| Command | `/caligrafy-quill:idea` | Your idea turned into a complete app online, with one confirmation, through the plan, the project, every feature as a capability, the checks, then GitHub and Caligrafy Cloud |
| Command | `/caligrafy-quill:new-capability` | One capability, served to the channels you need (REST, the JavaScript client, pages and forms, MCP), with a token and tests |
| Command | `/caligrafy-quill:new-resource` | A table, its model, its five CRUD capabilities, their REST routes, pages and forms |
| Command | `/caligrafy-quill:assistant` | Snap Cards and the assistant, with every capability as a card, a Home that shows what needs you, a conversation that answers with cards (`Route::snap()`, 2.23.0) |
| Command | `/caligrafy-quill:new-app` | A client app in `public/<name>` (Vue as a library, a Vite SPA, a Watson bot, face detection, machine learning) and its routes |
| Command | `/caligrafy-quill:server` | Starts, stops or checks the Docker development server |
| Command | `/caligrafy-quill:db` | Runs SQL scripts and migrations, lists tables, runs queries |
| Command | `/caligrafy-quill:mobile` | An iOS and Android app of the project (2.27.0), created, signed in through the site, with notifications, checked on a simulator, and published to TestFlight and Google Play. It walks you through the Apple and Google accounts |
| Command | `/caligrafy-quill:design` | Restyles every page after a design style (`DESIGN_STYLE`), with one stylesheet |
| Command | `/caligrafy-quill:ship` | Puts the project on GitHub and Caligrafy Cloud by itself |
| Command | `/caligrafy-quill:deploy` | Checks the project is ready for production, then deploys it to Caligrafy Cloud or prepares it for your own server |
| Command | `/caligrafy-quill:marketplace` | Packages an app on Caligrafy Cloud for the marketplace of caligrafy.com and submits it |
| Command | `/caligrafy-quill:update` | Updates the project to the latest release and merges every `.caligrafy-new` file |
| Agent | `caligrafy-reviewer` | Reviews your Caligrafy code for framework bugs and security issues, and never edits files |
| Hook | `php -l` | After Claude writes or edits a `.php` file, checks its syntax and sends an error back to Claude (skipped when PHP is not installed) |

Claude also runs `php caligrafer.php doctor` first when something does not work. After it writes code, Claude runs `php caligrafer.php check` and fixes every error it reports. The [plugin changelog](https://github.com/caligrafy/caligrafy-quill/blob/master/claude-plugin/README.md#changelog) lists what each version added, and each [release note](https://github.com/caligrafy/caligrafy-quill/wiki/Release-notes:-2.19.0) names the plugin version that follows it.

## Installing the plugin

### With a project (recommended)

Every project has a `.claude/settings.json` that registers the plugin's source (a "marketplace", which is the project folder, through `.claude-plugin/marketplace.json`) and enables the plugin. `initialize` (and so `quickstart`) gives that source the project's own name, `caligrafy-<folder>-<4 letters>`, and `.bin/caligrafer quickstart` registers it with Claude Code when the `claude` command is installed. Open the project and accept the **"trust this folder"** prompt:

```bash
git clone https://github.com/caligrafy/caligrafy-quill.git myapp
cd myapp
.bin/caligrafer quickstart --docker
claude
```

**Check.** Type `/caligrafy-quill:` in Claude Code, and the commands of the table above are listed. `php caligrafer.php doctor` has a line `Claude Code plugin: caligrafy-quill@caligrafy-<name>`.

### From GitHub, in any folder

In Claude Code:
```text
/plugin marketplace add caligrafy/caligrafy-quill
/plugin install caligrafy-quill@caligrafy
```
or in a terminal:
```bash
claude plugin marketplace add caligrafy/caligrafy-quill
claude plugin install caligrafy-quill@caligrafy
```
The source from GitHub is named `caligrafy` and the plugin `caligrafy-quill`, hence `caligrafy-quill@caligrafy`.
Installed this way, the plugin works in every folder. In an empty folder, `/caligrafy-quill:idea` gets the framework
there first and then builds. Inside a Caligrafy project, the project's own copy runs instead: `initialize`, `update` and
`php caligrafer.php plugin` (2.38.1+) turn `caligrafy-quill@caligrafy` off in the project's `.claude/settings.json`, so
the plugin is never loaded twice and each project keeps the plugin of its own release. `claude plugin marketplace update caligrafy`
brings the newest plugin for new folders.

### When a command such as `/caligrafy-quill:design` is unknown

Claude Code keeps one plugin source per name for the whole computer. Projects made before 2.10.1 all named their source `caligrafy`. The first project opened won, the others got its (older) plugin, and none got one once that folder was deleted. In the project, on your computer, run:
```bash
php caligrafer.php plugin
```
It gives the source the project's own name, registers it (`claude plugin marketplace add`), installs the plugin for the project (`claude plugin install ... --scope project`), and prints `Plugin source: caligrafy-<name>, plugin caligrafy-quill@caligrafy-<name>`. Restart `claude` in the folder. `doctor` warns when a project still shares the name or its plugin is read from another folder.

### A fresh clone and the framework's own repository

A fresh clone has the same files as the framework's own repository, including its source named `caligrafy`. Before 2.40.1, opening a fresh clone in Claude Code took that name for the clone's folder, so the framework's repository, and a plugin added from GitHub, were read from the clone until it was set up or deleted. Since 2.40.1 the plugin checks this each time Claude Code starts. In a clone it gives the source the folder's own name at once, gives `caligrafy` back and prints one line about it. When everything is right it says nothing. It needs PHP on your computer; with Docker only, `quickstart` does the same.

The framework's own repository is marked once, so that its source keeps the name `caligrafy`:
```bash
php caligrafer.php plugin --framework
```
The mark is the git-ignored file `.caligrafy/framework-repository`, and the QA suite writes it too. `doctor` warns there when `caligrafy-quill@caligrafy` is read from another folder.

### When a new skill is missing after an update

Claude Code runs a copy of the plugin made when it was installed, not the project's `claude-plugin/` folder. `php caligrafer.php update` and `php caligrafer.php plugin` refresh that copy when the project's plugin is newer, and `doctor` warns while it is older (`Claude Code runs caligrafy-quill X, this project has Y`). When the update ran in Docker, where `claude` is not installed, run `php caligrafer.php plugin` on your computer in the project folder. Then restart `claude`.

## Commands

### `/caligrafy-quill:idea <your idea>`
This is the [Quickstart with Claude](https://github.com/caligrafy/caligrafy-quill/wiki/Quickstart-with-Claude). Claude works in three steps:
1. **Describe it.** Claude turns the idea into a plan (a name, 1 to 3 tables, 4 to 12 capabilities, who may do what, one page per main table, sample data, and jobs, alerts and background work only when the idea needs them) and waits for your OK.
2. **Approve it.** Claude sets the project up (`.bin/caligrafer quickstart`, after checking Docker and the ports), writes each table's `create_db.sql` and model, each capability with `php caligrafer.php service`, sign-in with `Route::auth` (a username by default, or an email when the plan says so, [kept in the `username` column](https://github.com/caligrafy/caligrafy-quill/wiki/9.1-Authentication#emailsignin)), the pages with `Route::page` and `Route::form`, the REST routes, the JavaScript client, a card where signed-in people create a token for their AI agents, and tests. Then it checks every capability (`call`), REST, the page at desktop and phone width, MCP, `test`, `doctor`, `check` and a review by `caligrafy-reviewer`, and shows you the app locally.
3. **Ship it.** Claude follows `/caligrafy-quill:ship`.

Your OK at the plan covers everything after it, the framework's `.git` included. You only approve sign-ins in the browser pages Claude opens, and say yes before credits are spent. "Stop before putting it online" makes it wait after the checks.
```text
/caligrafy-quill:idea A reading list: I add books I want to read, mark them as read, and rate them from 1 to 5.
```

### `/caligrafy-quill:new-capability <capability_name> [scope] [read-only|destructive]`
Scaffolds the class with `php caligrafer.php service <Folder>/<Name> --scope <scope>`, writes its description for agents, its `$rules`, `$filters` and `$descriptions`, and a `handle()` that reads with the query builder and refuses with `ServiceError`. It adds the channels you ask for in `web.php`, among `Route::capability`, `Route::capabilities` and the JavaScript client, `Route::page`, `Route::form`, `Route::download`, `Route::webhook`, `Route::action` (a web-only capability, for what a page or a form cannot say) and `Route::mcp`. It creates a token when an agent needs one, checks every channel (`capabilities`, `call`, REST with and without the scope, MCP `tools/list` and `tools/call`, `audit`), writes a test, runs `php caligrafer.php check`, and asks `caligrafy-reviewer` to review. Learn more in [Build Once](https://github.com/caligrafy/caligrafy-quill/wiki/11.-Build-Once:-Services,-Capabilities-and-MCP).
```text
/caligrafy-quill:new-capability create_book books:write
```

### `/caligrafy-quill:new-resource <Entity> [field:type ...]`
It writes the capabilities first and declares every request:
+ `application/models/<Entity>/create_db.sql`, the table, with `CREATE TABLE IF NOT EXISTS`, an `id` primary key, `<model>_id` foreign keys with unique constraint names.
+ `application/models/<Entity>/<Entity>.php`, the model, with one public property per column and its relationships.
+ `list_`, `get_`, `create_`, `update_` and `delete_` capabilities in `application/services/<Entities>/`, the only code that touches the model.
+ their REST routes (`Route::capability`), the pages (`Route::page` with their data from the capabilities) and the forms (`Route::form`) in `web.php`, and the views when you want HTML pages.

Then it offers to run the SQL (`/caligrafy-quill:db`), calls each capability, writes a test and asks for a review. The field types are `string`, `text`, `int`, `decimal`, `bool`, `date`, `datetime` and `json`, and `name:fk` is a foreign key to the model `Name`.
```text
/caligrafy-quill:new-resource Book title:string author:string publisher:fk
```

### `/caligrafy-quill:new-app <app | create | bot | facedetect | ml> <name>`
Runs the Caligrafer scaffold into `public/<name>`, adds its page route, prefers capabilities and the JavaScript client for its data, and opens it to check the browser console.
+ `app` is Vue 3 as a library.
+ `create` is a Vite Vue single page application (Node.js 20.19+ or 22.12+ on your computer).
+ `bot` is an IBM Watson bot.
+ `facedetect` is face detection and recognition (`@vladmandic/face-api` 1.7.15).
+ `ml` is ML Core (ml5 and p5).

The names `app`, `bot`, `__bots__`, `css`, `facedetect`, `fonts`, `images`, `js`, `ml`, `resources` and `uploads` are reserved. The `caligrafy` skill carries two complete recipes that Claude follows, one for **AI chat apps** (OpenAI, Groq, or an open model on OpenRouter or Ollama) and one for **face login** (face prints checked on the server, with a lockout. A photo can pass, so use it as a convenience or a second factor).
```text
/caligrafy-quill:new-app facedetect faceauth
```

### `/caligrafy-quill:assistant [what the app is about]`
Gives the project [Snap Cards and the assistant](https://github.com/caligrafy/caligrafy-quill/wiki/Snap-Cards-and-the-Assistant) (2.23.0). It adds `Route::snap();` to `web.php`, runs `php caligrafer.php snap install`, writes the hints of `application/config/snap.php` from your capabilities (names, columns, the assistant's lines, Home's numbers with their actions, what Home invites to browse, when an action applies), marks slow capabilities `async: true` (a Track card, Task in the background), adds the queue and routines jobs, asks before setting an Anthropic API key (you type it in a hidden prompt), and checks `/assistant` and `/snap`.
```text
/caligrafy-quill:assistant a library app: books, authors and loans
```

### `/caligrafy-quill:server <start | stop | status>`
Checks that Docker runs, that the ports (8080, 8077, 3306) are free, and that `.env` has the Docker settings (`DB_HOST=mysql`, an empty `APP_ROOT`), then starts or stops the server and checks the site answers. When a port is taken it gives the project other ports with a `docker-compose.override.yml`. Behind a company proxy that inspects TLS ("self-signed certificate in certificate chain"), it gives the container the company's root certificate. See [Getting Started](https://github.com/caligrafy/caligrafy-quill/wiki/1.-Getting-Started#using-docker).
```text
/caligrafy-quill:server start
```

### `/caligrafy-quill:db <script.sql | tables | query "SQL">`
Runs SQL on the project's MySQL, in the Docker `mysql` container or a local MySQL with the `DB_*` settings of `.env` (never printing the password).
+ `<script.sql>` runs a script such as `application/models/Book/create_db.sql` (the one `new-resource` writes) or `application/models/Bookshelf/create_db.sql`. Scripts with `DROP`, `TRUNCATE` or `DELETE` are shown first and need your OK. A change to a table that holds data becomes a migration (`php caligrafer.php migrate make <name>`, then `migrate`).
+ `tables` lists the tables and their row counts.
+ `query "SQL"` runs read-only queries. Claude asks before a statement that writes.
```text
/caligrafy-quill:db application/models/Book/create_db.sql
```

### `/caligrafy-quill:design [style | off]`
Reads a whole `DESIGN.md` (84 styles from VoltAgent/awesome-design-md in `framework/design/vendor/`, `interstellar` in `framework/design/local/`, or yours in `application/design/<name>/`), writes one stylesheet, `public/css/designs/<style>.css`, loaded after the Caligrafy stylesheets, sets `DESIGN_STYLE` in `.env`, and checks the sign-in pages and your pages in a browser at desktop and phone width. Caligrafy's files and your views are not edited. `off` brings the Caligrafy look back. Without a style it asks which one. See [Design styles](https://github.com/caligrafy/caligrafy-quill/wiki/Design-Styles).
```text
/caligrafy-quill:design linear.app
```

### `/caligrafy-quill:ship [app-name] [--public]`
Checks the project is ready (no `.env` in git, the scripts safe to run again, the tests), commits, then creates the GitHub repository (private unless `--public`) and pushes it, with your SSH key when GitHub knows it, else over HTTPS with the GitHub CLI, else after installing the GitHub CLI and a code you approve on GitHub's page. It signs in to Caligrafy Cloud with a code you approve on deploy.caligrafy.com (sign up there the first time), creates the app, adds its read-only deploy key to the repository, deploys, and checks the address answers. It never asks for or prints a password, token or key, and asks before spending credits. Run it again after a change, and it pushes and deploys again.
```text
/caligrafy-quill:ship myapp
```

### `/caligrafy-quill:deploy [app-name] [--own-server]`
It starts with a read-only check, point by point, of Caligrafy Quill 2.4.0 or later, `Dockerfile` and `composer.lock`, no secrets in git, `create_db.sql` scripts safe to run again, no changed migration, the tests, the payment keys, everything committed and pushed. Then it deploys to [Caligrafy Cloud](https://github.com/caligrafy/caligrafy-quill/wiki/Putting-it-Online#cloud) with `php caligrafer.php cloud` (`cloud login` approved in your browser), or, with `--own-server`, prepares the project for [Coolify or Docker](https://github.com/caligrafy/caligrafy-quill/wiki/Putting-it-Online#ownserver). For a deploy without any hand-off, use `/caligrafy-quill:ship`.
```text
/caligrafy-quill:deploy myapp
```

### `/caligrafy-quill:marketplace [app-name]`
For an app on Caligrafy Cloud that you offered on its page. Claude reads the whole code, runs the app on your computer as a separate Docker project with invented data, and takes screenshots of its key features (5 at most, all different, 1280x800). It writes the title, the description, the prompt that recreates the app with Caligrafy and an estimated price window from a short market study into one private file, `.caligrafy/marketplace.json`, then sends it with `php caligrafer.php cloud submit` and redeploys the app. It often takes 15 to 30 minutes. Caligrafy reviews the listing, sets the final price and publishes it, and you earn 25% of every sale. See [the marketplace](https://github.com/caligrafy/caligrafy-quill/wiki/Putting-it-Online#marketplace).
```text
/caligrafy-quill:marketplace myapp
```

### `/caligrafy-quill:mobile [name] [publish]`
Gives the project its iOS and Android app (Caligrafy Quill 2.27.0+). Claude agrees the app id with you (it is for life), runs `php caligrafer.php mobile`, adds `Route::mobile` to `web.php`, builds the screens on your capabilities and checks them in a browser at phone size and on a simulator, then sets up notifications. With `publish` it goes through what the stores need with you, one step at a time, covering the Apple Developer and Google Play accounts, the apps in App Store Connect and Play Console, the keys, and the repository's secrets, which you type yourself. Then `/caligrafy-quill:ship` sends each release to TestFlight and Google Play. See [Phone and tablet apps](https://github.com/caligrafy/caligrafy-quill/wiki/9.9.7-Phone-and-Tablet-Apps).
```text
/caligrafy-quill:mobile bingo
/caligrafy-quill:mobile bingo publish
```

### `/caligrafy-quill:update [version]`
Asks you to commit uncommitted work first, shows what [`php caligrafer.php update`](https://github.com/caligrafy/caligrafy-quill/wiki/Caligrafer#update) will change, applies it, then merges every `.caligrafy-new` file into your version. Your changes are kept, the release's are added, and a note marks where both rewrote the same lines. It ends with `version`, `doctor`, `check` and `upgrade --local`. A project before 2.9.0 gets the command first.
```text
/caligrafy-quill:update
```

## The `caligrafy-reviewer` agent

It reads the files you name (or your latest changes under `application/`, `tests/`, `public/<app>/` and the SQL scripts), with the framework source and the gotchas as ground truth, and reports findings by severity, each with `file:line`, the failure, the gotcha and a fix. Among other things, it checks SQL built from input, CSRF and request header mistakes, route problems, unsafe uploads, outdated templates and libraries, foreign key and pivot schemas, exposed secrets, model code outside capabilities, and since 2.19 a new controller where a declarative route fits, `where` strings the query builder should write, and N+1 loops. Since 2.36 it also flags a public form that sends email or creates accounts (sign-up, password reset, a waitlist, an invitation) without `human: true` and `=human()`, or `Route::auth` with sign-up on and no `'human' => true`, because bots post such forms with strangers' addresses ([public forms and bots](https://github.com/caligrafy/caligrafy-quill/wiki/9.5-Security-and-Upgrading#bots)). Since 2.37 it starts from what [`php caligrafer.php check`](https://github.com/caligrafy/caligrafy-quill/wiki/Caligrafer#check) finds and spends the review on what that command cannot judge. It only reads (its tools are Read, Grep, Glob and Bash). Ask in plain words:
```text
Review the Books capabilities and web.php with the caligrafy-reviewer agent
```

## Try it

A first session in a project set up with the [Quickstart](https://github.com/caligrafy/caligrafy-quill/wiki/Quickstart):
```text
/caligrafy-quill:server status
/caligrafy-quill:new-resource Author name:string bio:text
/caligrafy-quill:new-resource Book title:string published_year:int summary:text author:fk
/caligrafy-quill:db application/models/Author/create_db.sql
/caligrafy-quill:db application/models/Book/create_db.sql
Turn on sign-in with Route::auth, and let only signed-in people add books
Review the Books capabilities with the caligrafy-reviewer agent
```
`new-resource` writes one folder per entity (`application/models/Book/`, `application/services/Books/`, `application/views/Books/`). The by-hand pages and the [course](https://github.com/caligrafy/caligrafy-quill-course) keep the same Bookshelf in `application/models/Bookshelf/`, `application/services/Bookshelf/` and `application/views/Bookshelf/`. Both work, and the folders are only for you.

**Check** what Claude wrote before you say OK. Look at the capabilities in `php caligrafer.php capabilities` with the scopes you expect, no `public: true` on a capability that changes data unless you want it, `Route::form` for each form and `Route::action` for what a page or a form cannot say, no new controller, and the page in your browser.

## How the plugin's knowledge is maintained

This section is for contributors to the framework.
+ The numbered files of `skills/caligrafy/reference/` and `wiki-sidebar.md` mirror the pages of this wiki, with a link to the source page at the top of each. Refresh them with `python3 claude-plugin/scripts/sync-wiki.py <wiki clone>`, and `--check` exits with `1` when a mirror is stale.
+ `api-reference.md` and `gotchas.md` are written by hand from the framework source. When they and the wiki disagree, the source-verified files win.
+ `php qa/build-agent-files.php` writes the files of the other coding agents (`.agents/skills`, `.cursor/rules/caligrafy.mdc`, `.github/copilot-instructions.md`, `GEMINI.md`) from `AGENTS.md` and the skills. Run it after changing a skill, because `--check` fails the QA suite when they are stale.
+ After a change to `framework/`, update them, run the [QA suite](https://github.com/caligrafy/caligrafy-quill/wiki/Testing-Caligrafy#qa), bump `version` in `claude-plugin/.claude-plugin/plugin.json` and the "Current version" line of this page, and follow the [release process](https://github.com/caligrafy/caligrafy-quill/wiki/Testing-Caligrafy#release).
+ Load the plugin from a folder with `claude --plugin-dir ./claude-plugin`, and validate it with `claude plugin validate ./claude-plugin --strict`.

> **Safety notes**
> + `php caligrafer.php initialize --yes` deletes the `.git` folder (without `--yes` it asks in a terminal and keeps it otherwise). Claude asks before running it in a git repository.
> + Claude never prints or commits the secrets of your `.env`, and approvals for GitHub and Caligrafy Cloud happen in your browser.

## Related pages

+ [Quickstart with Claude](https://github.com/caligrafy/caligrafy-quill/wiki/Quickstart-with-Claude)
+ [Caligrafer](https://github.com/caligrafy/caligrafy-quill/wiki/Caligrafer)
+ [Build Once: Services, Capabilities and MCP](https://github.com/caligrafy/caligrafy-quill/wiki/11.-Build-Once:-Services,-Capabilities-and-MCP)
+ [Testing Caligrafy](https://github.com/caligrafy/caligrafy-quill/wiki/Testing-Caligrafy)

**This is the end of the documentation and the beginning of your journey!**
