# Caligrafy Quill
![Caligrafy: Describe it. Approve it. Ship it.](https://github.com/caligrafy/caligrafy-quill/blob/master/public/images/resources/describe-approve-ship-banner.png)

**Describe it. Approve it. Ship it.** Caligrafy is an AI-native framework that turns your idea into a real app for the
web, phones and tablets. You describe the app, you approve the plan, and AI working with Caligrafy builds it and puts
it online. The code stays plain and readable, so you can change it or write your own.

Pick Caligrafy to go from an idea to a working app in one conversation, whether you are new to coding, an entrepreneur
or a developer. One app runs everywhere, and it is free, open source and yours to keep.

## Get started

### With Claude

The fastest way is with [Claude Code](https://claude.com/claude-code). Clone the repository, start Claude Code in it
and describe your idea with `/caligrafy-quill:idea`:

```bash
git clone https://github.com/caligrafy/caligrafy-quill.git myapp
cd myapp
claude
```
```
/caligrafy-quill:idea A reading list: I add books I want to read, mark them as read, and rate them from 1 to 5.
```

**Or add Caligrafy to Claude Code once, for every folder.** Install the plugin from GitHub, then start Claude Code in an
empty folder and describe your idea the same way. Claude gets the framework into that folder before it builds:

```bash
claude plugin marketplace add caligrafy/caligrafy-quill
claude plugin install caligrafy-quill@caligrafy
```
```
/caligrafy-quill:idea A reading list: I add books I want to read, mark them as read, and rate them from 1 to 5.
```

Inside a Caligrafy project, the project's own copy of the plugin runs and this one stays off, so each project keeps the
plugin of its own release. `claude plugin marketplace update caligrafy` brings the newest one for new folders.

Claude then works in three steps, and you take part in each one:

| | You | Claude and Caligrafy |
| --- | --- | --- |
| **1. Describe it** | your idea, in a sentence | a plan with the tables, every feature, who may do what and the pages |
| **2. Approve it** | read the plan, change it and say OK | every feature built once and checked |
| **3. Ship it** | approve the sign-ins in your browser | your GitHub repository, and the app online at `https://<name>.caligrafy.com` |

Claude never asks for a password or a key, and it asks before spending credits.
[Quickstart with Claude](https://github.com/caligrafy/caligrafy-quill/wiki/Quickstart-with-Claude) has the details.

**Start from a proven prompt.** The [marketplace](https://caligrafy.com/marketplace) has prompts you can start from.
Once your own app is online, you can sell it there with `/caligrafy-quill:marketplace` and earn 25% of every sale.

### By hand

You can also build without Claude. You need Git and Docker Desktop, and Docker Desktop must be running:
```bash
git clone https://github.com/caligrafy/caligrafy-quill.git myapp
cd myapp
.bin/caligrafer quickstart --docker --example
```
Open http://localhost:8080/tasks to see the example app. The
[Quickstart](https://github.com/caligrafy/caligrafy-quill/wiki/Quickstart) then takes you through the same app over
REST and from an AI agent, and it puts the app online with `php caligrafer.php cloud deploy`.

<br/>

## What Caligrafy is

You describe the app you have in mind in your own words. AI, working with Caligrafy, turns your description into a
plan. Once you approve the plan, it builds the complete app: a website, an app for iPhone and iPad, an app for Android,
and everything behind them, such as accounts, data, payments and notifications. Then it puts your app online at its own
address.

The code AI writes is never a black box. It is plain, readable Caligrafy code, organized the same way in every
project. You can open it, change a line, add a feature yourself, or write a whole app from scratch without AI. The
[Caligrafy course](https://github.com/caligrafy/caligrafy-quill-course/wiki) teaches you how, one lesson at a time.

**Made for people with ideas.** If you are new to coding, start by describing and learn as you go: Caligrafy shows you
what to check before you approve each step, and its code is simple enough that you will soon read it and change it
yourself. If you are an entrepreneur, put your idea in front of real users quickly and keep growing the same app as
your business grows. If you are a developer, write each feature once and use it everywhere, and let AI do the
repetitive work or write it all by hand.

<br/>

## Why Caligrafy

- **AI-native.** Caligrafy was designed for AI to build with. Every project carries its own instructions for AI, and
  Caligrafy checks the work against its rules, so what AI builds works and stays safe.
- **Easy to learn, yours to change.** Caligrafy code is short and readable. Edit what AI wrote, or write your own from
  the first line. The framework, the docs and the course work the same way with or without AI.
- **AI-powered.** Your app can be smart too. It can answer your customers' questions in plain words,
  understand the photos they take, and suggest what they should do next. You don't need to be an AI expert to add any
  of it.
- **One app, every screen.** The same app runs on the web, on phones and on tablets, and other AI tools can use it as
  well.
- **Yours to keep.** Caligrafy is free and open source (MIT). Your code lives in your own GitHub account, and you can
  host it on [Caligrafy Cloud](https://deploy.caligrafy.com) or anywhere you like.

**When to choose it.** Choose Caligrafy Quill when one application needs the same features for people on the web, for
programs through a REST API, for AI agents over MCP and for phones, and you want a coding agent to build it and put it
online. Each feature is written once, as a capability, and served to every one of them under the same validation,
permissions and audit log. Choose Laravel or Symfony when you need their package ecosystem or a large hiring pool
today.

**For coding agents.** Every project carries its own instructions: `AGENTS.md`, the Claude Code plugin in
`claude-plugin/`, Agent Skills in `.agents/skills/` for Codex, Cursor and Copilot, `GEMINI.md`, and
[`llms.txt`](https://raw.githubusercontent.com/caligrafy/caligrafy-quill/master/llms.txt) for the framework.
`php caligrafer.php check` tells an agent, file by file, where its code breaks the framework's rules and how to fix it.
To give the same skills to an agent outside a Caligrafy project, run `npx skills add caligrafy/caligrafy-quill`.

<br/>

## How it works: a framework that bridges the server and the client

Most applications are written in several languages. The server is written in one language and talks to the database.
The pages, the browser code and the phone apps are written in others, and a great deal of work goes into keeping them
in step. Caligrafy bridges these languages so that you write each part of your application once.

You write the server side in PHP. It holds your tables, your models and every feature of your application, and each
feature is a small class called a **capability**. A capability states what it does, which inputs it accepts with their
rules, and who may use it.

Caligrafy then carries each capability to the client side for you. A web page written in Pug receives its data on the
server. JavaScript and Vue code in the browser calls it through a client that Caligrafy generates from your PHP, so a
capability named `create_task` becomes the function `createTask()`. When an input is refused, the message written in
PHP appears under the right field in the browser. Phone apps for iOS and Android, a REST API and AI agents such as
Claude call the same capability, under the same rules and the same permissions, and every call is written to the same
audit log.

The framework also gives you what every application needs around its features. It includes routes, sign-in and
passkeys, forms, a query builder, lists that search, filter and page themselves, migrations, payments, notifications, scheduled and background jobs, translations,
tests and a production Docker image. The `caligrafer` command creates and checks each part, and the
[Caligrafy course](https://github.com/caligrafy/caligrafy-quill-course) teaches the framework step by step.

**Why developers choose it.** You write less code, and the code you write is safe by default. The same application
takes 454 lines in Caligrafy, 708 in Laravel and 1,076 in Symfony. Seven of eight security defaults need no code at
all, and a new project installs only 17 MB.
[Why Caligrafy](https://github.com/caligrafy/caligrafy-quill/wiki/Why-Caligrafy) explains the benefits and the
measurements, and it also says what Caligrafy does not do yet.

**Where it runs.** Caligrafy runs on your own server, or on [Caligrafy Cloud](https://deploy.caligrafy.com), which
puts an application online at `https://<name>.caligrafy.com` with one command. Caligrafy Cloud is a hosting service
for applications built with the framework. It is not the framework itself, and you never need it to use Caligrafy.

In code, a feature is made of four small pieces:

| Piece | File | Example |
| --- | --- | --- |
| A table | `application/models/Bookshelf/create_db.sql` | `CREATE TABLE IF NOT EXISTS books (...)`, run with `php caligrafer.php sql application/models/Bookshelf/create_db.sql` (a later change is a migration, `php caligrafer.php migrate make <name>`) |
| A model | `application/models/Bookshelf/Book.php` | `class Book extends Model { public $id; public $title; ... }`, one property per column |
| A capability | `application/services/` | `#[Capability(name: 'list_books', readOnly: true)]` with `Book::with('author')->paginate(20)` |
| Its routes | `application/config/routing/web.php` | `Route::page('/books', 'Books/index', ['data' => ['books' => 'list_books']])` |

The same capability then becomes a REST endpoint (`Route::capabilities()`), a tool for AI agents (`Route::mcp()`) and a
function of the generated JavaScript client. Forms, sign-in, webhooks and downloads (CSV, JSON or many files as one
ZIP) take one route each (`Route::form`, `Route::auth`, `Route::webhook`, `Route::download`), and `Route::action`
answers whatever a page or a form cannot say. Because every request is declared, an application needs no controller.
[Your first capability](https://github.com/caligrafy/caligrafy-quill/wiki/Your-First-Capability) builds one, page
included.

<br/>

## A complete app

Every feature is written once, as a **capability** that holds its inputs, its rules and its permissions. Caligrafy
serves it everywhere:

+ **Web pages**, and **Vue apps** on desktop, tablet and phone.
+ **iOS and Android apps** for the App Store and Google Play, created with `php caligrafer.php mobile` and signed in
  through your site ([phone and tablet apps](https://github.com/caligrafy/caligrafy-quill/wiki/9.9.7-Phone-and-Tablet-Apps)).
+ A **REST API**.
+ **AI agents** such as Claude, ChatGPT or Cursor, over MCP. In the chats that can show them (Claude, ChatGPT, VS Code),
  each answer comes as its Snap card, in the agent's own look, so people act on your app without leaving the conversation.
  People connect Claude and ChatGPT with their own sign-in on your site and a tap on Allow: no key to paste.
+ **Snap Cards** with an assistant. `Route::snap();` turns every capability into a card a person can use, shown with
  card views in your app's own look, which Claude writes from your pages. It also gives people a Home that shows what
  needs them, and an assistant that answers with those cards
  ([Snap Cards and the assistant](https://github.com/caligrafy/caligrafy-quill/wiki/Snap-Cards-and-the-Assistant)).

Whichever way a capability is called, it follows the same rules and the same permissions, and it writes to the same
audit log. A capability can also run on a timer
([scheduled jobs](https://github.com/caligrafy/caligrafy-quill/wiki/Scheduled-Jobs)). It can reach your users while the
app is closed, through web push, phones, email and an inbox inside the app
([notifications](https://github.com/caligrafy/caligrafy-quill/wiki/Notifications)). It can also run later, outside the
request, with retries ([background jobs](https://github.com/caligrafy/caligrafy-quill/wiki/Background-Jobs)).

Around the capabilities, the framework covers the rest of an application:

| | |
| --- | --- |
| **Data** | [models](https://github.com/caligrafy/caligrafy-quill/wiki/4.-Models), [queries](https://github.com/caligrafy/caligrafy-quill/wiki/Queries) (filters, paging, related rows, every value bound), [migrations](https://github.com/caligrafy/caligrafy-quill/wiki/Migrations), [the cache](https://github.com/caligrafy/caligrafy-quill/wiki/Caching) |
| **Pages** | [Pug views and page components](https://github.com/caligrafy/caligrafy-quill/wiki/7.-Views), [declarative routes](https://github.com/caligrafy/caligrafy-quill/wiki/Declarative-Routes), [design styles](https://github.com/caligrafy/caligrafy-quill/wiki/Design-Styles), install to home screen |
| **Assistant** | [Snap Cards](https://github.com/caligrafy/caligrafy-quill/wiki/Snap-Cards-and-the-Assistant) show every capability as a card (Ask, Show, Go, Track, Offer) in your app's own look, with card views written from your pages. A Home orchestrates what needs you, and an assistant (Claude) keeps the conversation's context. A change runs only from a Confirm |
| **Phone apps** | [iOS and Android apps](https://github.com/caligrafy/caligrafy-quill/wiki/9.9.7-Phone-and-Tablet-Apps) signed in through your site, with push notifications, built for TestFlight and Google Play |
| **Languages** | [pages in each visitor's language](https://github.com/caligrafy/caligrafy-quill/wiki/9.9.8-Languages), right to left for Arabic and Hebrew, form messages, money and dates in each language's way |
| **People** | [sign-in with a username or an email, passkeys, permissions and tokens](https://github.com/caligrafy/caligrafy-quill/wiki/9.1-Authentication) |
| **In the box** | [payments](https://github.com/caligrafy/caligrafy-quill/wiki/9.2-Stripe-&-Cryptocurrency-Payment), AI (OpenAI, open models, Watson), face detection, machine learning, [social cards](https://github.com/caligrafy/caligrafy-quill/wiki/9.3-Metadata-&-Social-Rich-Cards), a production `Dockerfile` |
| **Production** | a [production image](https://github.com/caligrafy/caligrafy-quill/wiki/Performance-and-Deployment) that sizes itself to its container, keeps database connections, preloads the framework and keeps public answers in memory. An experimental async server hands out your [public pages](https://github.com/caligrafy/caligrafy-quill/wiki/Performance-and-Deployment#fast) from memory and can serve the API and AI agents. A 17 MB install, with each optional SDK added by `php caligrafer.php add <feature>` |
| **Security by default** | [CSRF, bound queries, inputs, passwords, sessions, token scopes and N+1 prevention](https://github.com/caligrafy/caligrafy-quill/wiki/Security-Defaults) with no code, and [public forms that answer people, not bots](https://github.com/caligrafy/caligrafy-quill/wiki/9.5-Security-and-Upgrading#bots) with one option |
| **Quality** | [tests](https://github.com/caligrafy/caligrafy-quill/wiki/Testing-Your-App) that call capabilities the way every channel does, `php caligrafer.php doctor`, which also checks your libraries for security advisories, and `php caligrafer.php check`, which reads your code for the framework's rules |

[How Caligrafy works](https://github.com/caligrafy/caligrafy-quill/wiki/How-Caligrafy-Works) explains how these pieces
fit together.

**Fast and small.** On the same benchmark machine (2 CPUs, PHP 8.6), Caligrafy 2.38 answers 6,419 HTML pages a second,
against 4,144 for Nuxt, 1,864 for Symfony, 851 for Next.js and 279 for Laravel. It is faster than Next.js, Symfony and
Laravel on every test, and Nuxt is faster on plain text, JSON and database. An experimental option, off by default,
[keeps your public pages in memory](https://github.com/caligrafy/caligrafy-quill/wiki/Performance-and-Deployment#fast).
With it, Caligrafy answers about 151,000 public pages a second, against 24,900 for Nuxt with its own page cache. A new
project installs 13 packages and 17 MB
([every measure](https://github.com/caligrafy/caligrafy-quill/wiki/Why-Caligrafy)).

<br/>

## Phone and tablet apps

Your project can have its own **iOS and Android app** for the App Store and Google Play. The app uses the same
capabilities, accounts and notifications as your web pages, and one command creates it:

```bash
php caligrafer.php mobile books --id com.example.books
```

+ **One command** creates `public/books`. It is a Vue app in your app's look, and [Capacitor](https://capacitorjs.com)
  turns it into an Xcode project and an Android Studio project. `npm run ios` and `npm run android` open it in Xcode
  and Android Studio, which run it on a simulator or a phone.
+ **One line** of `web.php`, `Route::mobile(['scheme' => 'com.example.books'])`, lets people sign in to the app through
  your site's own sign-in page. A consent page follows, and it can wear your site's look (`'view' => 'Auth/mobile'`).
  The app then gets a token for that person and calls your capabilities with it, so there is never a password in the
  app and never a second backend.
+ **Notifications** reach phones too. The `Notify::user()` you already send arrives on their iPhones and Android phones.
+ **Publishing** goes through fastlane and a GitHub workflow, which send each version to TestFlight and Google Play.
  With Claude, `/caligrafy-quill:mobile` walks you through the Apple and Google accounts.

The apps were tested on an iPhone simulator (iOS 27.2) and an Android emulator (Android 16). Read
[Phone and tablet apps](https://github.com/caligrafy/caligrafy-quill/wiki/9.9.7-Phone-and-Tablet-Apps), or build one
step by step in the course with
[Lesson 18, Bookshelf in the stores](https://github.com/caligrafy/caligrafy-quill-course/wiki/18-Bookshelf-in-the-Stores).

<br/>

## Learn

The wiki documents the whole framework. Start with the page that fits what you want to do:

| If you want to | Read |
| --- | --- |
| Know why to choose it | [Why Caligrafy](https://github.com/caligrafy/caligrafy-quill/wiki/Why-Caligrafy), with its benefits, its measurements and what it is not yet |
| See everything Caligrafy does | [The documentation](https://github.com/caligrafy/caligrafy-quill/wiki/) |
| Learn step by step, with Claude or by hand | [The Caligrafy course](https://github.com/caligrafy/caligrafy-quill-course) |
| Build a feature | [Your first capability](https://github.com/caligrafy/caligrafy-quill/wiki/Your-First-Capability) |
| Every command | [Caligrafer](https://github.com/caligrafy/caligrafy-quill/wiki/Caligrafer) |
| Put it online | [Putting it online](https://github.com/caligrafy/caligrafy-quill/wiki/Putting-it-Online), on Caligrafy Cloud or your own server |
| Give the docs to a coding agent (Cursor, Codex, Copilot, Gemini) | [AGENTS.md](AGENTS.md), [llms.txt](https://github.com/caligrafy/caligrafy-quill/blob/master/llms.txt) [llms-medium.txt](https://github.com/caligrafy/caligrafy-quill/blob/master/llms-medium.txt), the core pages in one file, and [llms-full.txt](https://github.com/caligrafy/caligrafy-quill/blob/master/llms-full.txt), which holds every wiki page |
| See what changed | [Changelog](CHANGELOG.md) |
| Contribute | [Contributing](CONTRIBUTING.md) and [how the framework is built](ARCHITECTURE.md) |

<br/>

## Community and support

+ **GitHub.** Use [issues](https://github.com/caligrafy/caligrafy-quill/issues) for bugs and feature requests.
+ **Slack.** [Join the Caligrafy community](https://join.slack.com/t/caligrafy/shared_invite/enQtNzI4MDY2OTA4MTgzLTI2NDc2NTVmMDNlMWQ5YWYxN2RjZTkwZjdiNjM5ZTg3NjQ2YWYyMzRmZDgzNWE0Nzc4YjQyODM2NDNkNjQ2OTU) to get help and share what you build.
+ **Facebook.** Join the [Caligrafy group](https://www.facebook.com/groups/caligrafy/).
+ **Videos.** Watch the [Caligrafy channel](https://www.youtube.com/playlist?list=PLsJG81fLk3_VWmXl9DnEldYY9ei4jTCjA).

If Caligrafy helps you, [sponsor it on GitHub](https://github.com/sponsors/DoryAzar) or share
[caligrafy.com](https://caligrafy.com).

<br/>

Caligrafy is released under the [MIT License](LICENSE).
