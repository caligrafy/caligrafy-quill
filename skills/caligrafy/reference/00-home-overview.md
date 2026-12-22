# Caligrafy Quill overview (wiki Home / README)

> Source: Caligrafy Quill wiki - https://github.com/caligrafy/caligrafy-quill/wiki
> Bundled with the caligrafy-quill Claude plugin. Content preserved from the wiki; formatting cleaned.

# Caligrafy Quill
![Caligrafy: Describe it. Approve it. Ship it.](https://github.com/caligrafy/caligrafy-quill/blob/master/public/images/resources/describe-approve-ship-banner.png)

**Describe it. Approve it. Ship it.** Caligrafy is an AI-native framework that turns your idea into a real app for the
web, phones and tablets. You describe the app, you approve the plan, and AI working with Caligrafy builds it and puts
it online. The code stays plain and readable, so you can change it or write your own.

Pick Caligrafy to go from an idea to a working app in one conversation, whether you are new to coding, an entrepreneur
or a developer. One app runs everywhere, and it is free, open source and yours to keep.

## Get started quickly

With Claude Code, three steps take your idea to a complete app online:

| | You | Claude and Caligrafy |
| --- | --- | --- |
| **1. Describe it** | your idea, in a sentence: `/caligrafy-quill:idea A reading list where I rate the books I read` | turn it into a plan with a name, the tables, every feature, who may do what and the pages |
| **2. Approve it** | read the plan, change it, say OK | build every feature once, then check it from a page, REST and an AI agent |
| **3. Ship it** | approve the sign-ins in your browser | create your GitHub repository, deploy it, check it online |

```bash
git clone https://github.com/caligrafy/caligrafy-quill.git myapp
cd myapp
claude
```
```
/caligrafy-quill:idea A reading list: I add books I want to read, mark them as read, and rate them from 1 to 5.
```
You can also add Caligrafy to Claude Code once for every folder, with `claude plugin marketplace add caligrafy/caligrafy-quill`
and `claude plugin install caligrafy-quill@caligrafy`, then give your idea in an empty folder. Claude gets the framework
there first.

You say OK once, at the plan. After that you only approve sign-ins on GitHub's and Caligrafy Cloud's own pages, which
Claude opens for you. Claude never asks for a password or a key, and it asks before spending credits.
[Quickstart with Claude](https://github.com/caligrafy/caligrafy-quill/wiki/Quickstart-with-Claude) walks through it.

**Start from a proven prompt.** The [marketplace of caligrafy.com](https://caligrafy.com/marketplace) offers apps that
already shipped, in three ways. You can buy the prompt that recreates one with Caligrafy, its code, or the app managed
for you. Once your own app is online, `/caligrafy-quill:marketplace` offers it there, and you earn 25% of every sale.
If you have no time to build it, [submit your idea](https://caligrafy.com/ideas/new) and Caligrafy builds it for you.

**Rather build by hand?** [Quickstart by hand in 5 minutes](#quickstart-by-hand-in-5-minutes) sets up a project and
its example app with one command, no AI needed.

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

**Why developers choose it.** A feature is written once, as a capability, and served to pages, Vue apps, REST, AI
agents over MCP and Snap Cards, with the same rules and audit log everywhere. The same app takes 454 lines in Caligrafy,
708 in Laravel and 1,076 in Symfony. Seven of eight security defaults need no code, and a new project installs 17 MB.
[Why Caligrafy](https://github.com/caligrafy/caligrafy-quill/wiki/Why-Caligrafy) explains the benefits and the
measurements, and it also says what Caligrafy is not yet.

## How it works

Caligrafy Quill bridges the server and the client, so that you write each feature of your
application once.

You write the server side in PHP. It holds your tables, your models and your **capabilities**, the small classes that
are the features of your application. Caligrafy then carries each capability to the client side. A Pug page rendered
on the server receives its data from it. JavaScript and Vue code calls it through a client that Caligrafy generates,
so a capability named `create_task` becomes the function `createTask()`, and an input it refuses comes back as a
message under the right field. iOS and Android apps, a REST API and AI agents over MCP call the same capability, under
the same rules and permissions, and every call goes to the same audit log.

You can build with the framework by hand, or describe your idea to [Claude Code](https://claude.com/claude-code) and
let Claude build it with Caligrafy. [Caligrafy Cloud](https://deploy.caligrafy.com) can host what you build at
`https://<name>.caligrafy.com`, and caligrafy.com runs the marketplace. These are ways to build with Caligrafy and to
host it. They are not the framework itself, and the code always stays in your own GitHub repository.

## A complete app, built once and used everywhere

What makes the app complete is how Caligrafy builds it. A feature (add a task, list the books, place an order) is
written once, as a **capability**. The capability states its inputs, its rules, who may use it and what it does.
Caligrafy then serves that same capability to every way people and machines reach your application:

| Experience | How it uses the capability |
| --- | --- |
| **Web pages** | a page calls it and shows the result |
| **Vue apps** on desktop, tablet and phone | a generated JavaScript function, `await createTask({ title })` |
| **iOS and Android apps** in the App Store and Google Play | the same function, signed in through the site, `await call('create_task', { title })` ([more](https://github.com/caligrafy/caligrafy-quill/wiki/9.9.7-Phone-and-Tablet-Apps)) |
| **REST API** for other applications | `POST /api/tasks` |
| **AI agents** such as Claude or Cursor | an MCP tool named `create_task` |
| **Snap Cards and the assistant** | a card a person uses, and an assistant that answers with it, from `Route::snap();` ([more](https://github.com/caligrafy/caligrafy-quill/wiki/Snap-Cards-and-the-Assistant)) |

Whichever way it is called, the capability gives the same validation messages, checks the same permissions and writes
to the same audit log. You never write a feature twice, and the experiences never drift apart.

## The same three steps by hand

Everything Claude does is plain Caligrafy that you can write yourself, in the same files Claude writes:

| Step | What you do | With |
| --- | --- | --- |
| **1. Describe it** | a running project, your tables, and each feature written once with its rules | `.bin/caligrafer quickstart`, `create_db.sql` and a model, a capability (`php caligrafer.php service`) |
| **2. Approve it** | every experience and every permission, checked | `Route::page`, `Route::form`, `Route::auth`, `Route::capabilities`, `Route::mcp`, `scope` and `level`, tests, the reviewer, `php caligrafer.php check` and `doctor` |
| **3. Ship it** | your application at a public address | the production `Dockerfile`, `php caligrafer.php cloud deploy` |

The [course](https://github.com/caligrafy/caligrafy-quill-course) teaches both ways. You can follow it with Claude, or
by hand with every file typed by you.

## Quickstart by hand in 5 minutes

You need [Git](https://git-scm.com/) and [Docker Desktop](https://www.docker.com/products/docker-desktop/), and Docker
must be running. PHP, MySQL and Composer run in Docker.

```bash
git clone https://github.com/caligrafy/caligrafy-quill.git myapp
cd myapp
.bin/caligrafer quickstart --docker --example
```
`quickstart` installs the libraries, starts the server, creates the database and the framework tables, and adds a
**Tasks** example. The first start builds the PHP image, which takes a few minutes. When it asks to delete the `.git`
folder, answer `y`, so that your project starts its own history. To use your own Apache and MySQL (MAMP, XAMPP, LAMP)
instead, see [Quickstart](https://github.com/caligrafy/caligrafy-quill/wiki/Quickstart#composer).

**1. Use it on the web.** Open **http://localhost:8080/tasks**, add a task, tick it, rename it.

**2. Use it from another application.** The same tasks are available over REST:
```bash
curl -H "Accept: application/json" http://localhost:8080/api/tasks
```

**3. Use it from an AI agent.** Create a token and give it to Claude Code (or Cursor, below):
```bash
docker compose exec dev-box php caligrafer.php token create "my agent" --scopes "*"
claude mcp add --transport http myapp http://localhost:8080/mcp --header "Authorization: Bearer <the token>"
```
Ask Claude "add a task to buy milk". It calls `create_task`, and the task appears on the web page.
In Cursor, add this to `.cursor/mcp.json`:
```json
{ "mcpServers": { "myapp": { "url": "http://localhost:8080/mcp", "headers": { "Authorization": "Bearer <the token>" } } } }
```

**4. Ship it.** Push the project to a GitHub repository (`git init`, commit, push), then run:
```bash
docker compose exec dev-box php caligrafer.php cloud login                 # open the address it prints, approve the code
docker compose exec dev-box php caligrafer.php cloud create myapp --repo https://github.com/<you>/myapp
docker compose exec dev-box php caligrafer.php cloud deploy myapp          # https://myapp.caligrafy.com
```
`cloud login` opens [deploy.caligrafy.com](https://deploy.caligrafy.com), where you sign in (or sign up) and approve.
Every new app is free for its first 30 minutes online. The Tasks example is open to everyone, online too, so read
[Putting it online](https://github.com/caligrafy/caligrafy-quill/wiki/Putting-it-Online) before you share the address.

## Your first capability

Built by hand, a feature is a table, a model, a capability and its routes. Here is the list of a book catalog.

**`application/services/Bookshelf/ListBooks.php`** (created by
`docker compose exec dev-box php caligrafer.php service Bookshelf/ListBooks --scope books:read`)
```php
#[Capability(name: 'list_books', description: 'Lists the books, 20 per page, each with its author.', scope: 'books:read', readOnly: true)]
class ListBooks extends Service
{
    public $rules = array('author_id' => 'integer', 'page' => 'integer');

    public function handle(array $input, Context $context)
    {
        $query = Book::with('author')->orderBy('title');
        if (!empty($input['author_id'])) {
            $query->where('author_id', $input['author_id']);
        }
        return $query->paginate(20, $input['page'] ?? 1);
    }
}
```
**`application/config/routing/web.php`**
```php
Route::page('/books', 'Bookshelf/books', ['data' => ['books' => 'list_books']]);   // a web page
Route::capabilities();                                                               // REST: POST /capabilities/list_books
Route::mcp();                                                                        // AI agents: the list_books tool
```
The same capability is also a function of the generated JavaScript client (`php caligrafer.php client`). The tutorial
[Your first capability](https://github.com/caligrafy/caligrafy-quill/wiki/Your-First-Capability) builds a complete
feature step by step, with the table, the model, the page, a form and sign-in.

## What comes in the box

+ **Every experience.** Caligrafy serves server-rendered pages (Pug), Vue apps and a Vite single page application,
  installable mobile web apps, iOS and Android apps for the App Store and Google Play (`php caligrafer.php mobile`),
  REST, and an MCP server for AI agents.
+ **One rule.** Only capabilities touch your data. Pages get their data from capabilities in one line
  (`Route::page('/books/{id}', 'Bookshelf/book', ['data' => ['book' => 'get_book']])`), so a page, the API and an agent
  never follow different rules. Forms, sign-in, webhooks, downloads and anything else a browser asks are one line each
  too ([declarative routes](https://github.com/caligrafy/caligrafy-quill/wiki/Declarative-Routes) such as `Route::form`,
  `Route::auth`, `Route::webhook`, `Route::download` and `Route::action`), so an application needs no controller.
+ **One look, or yours.** Every page has Caligrafy's look, the same on every device. It has a light top bar with the
  Caligrafy mark, title bands, forms, rows and tiles, Caligrafy black for the main action and full-screen camera apps.
  You can also pick one of 85 [design styles](https://github.com/caligrafy/caligrafy-quill/wiki/Design-Styles)
  (`DESIGN_STYLE` in `.env`, or your own `DESIGN.md`) and let `/caligrafy-quill:design` restyle every page.
+ **Secure by design.** People sign in with a password, passkeys or face login, and programs and agents use scoped,
  revocable tokens. Caligrafy adds CSRF protection and an audit log of every change, and it never serves server files.
+ **What large apps need.** You get [queries](https://github.com/caligrafy/caligrafy-quill/wiki/Queries) with filters,
  paging, related rows in one query and transactions, [migrations](https://github.com/caligrafy/caligrafy-quill/wiki/Migrations), [background jobs](https://github.com/caligrafy/caligrafy-quill/wiki/Background-Jobs), [a cache](https://github.com/caligrafy/caligrafy-quill/wiki/Caching),
  [tests for your app](https://github.com/caligrafy/caligrafy-quill/wiki/Testing-Your-App), [dependency injection](https://github.com/caligrafy/caligrafy-quill/wiki/Dependency-Injection), scheduled jobs and notifications.
+ **Fast.** On the same benchmark machine, Caligrafy 2.38 serves an HTML page at 6,419 requests per second, against
  4,144 for Nuxt, 1,864 for Symfony, 851 for Next.js and 279 for Laravel. An experimental option keeps your
  [public pages in memory](https://github.com/caligrafy/caligrafy-quill/wiki/Performance-and-Deployment#fast) and answers about 151,000 a second
  ([why Caligrafy](https://github.com/caligrafy/caligrafy-quill/wiki/Why-Caligrafy) has every measure).
+ **Batteries included.** Caligrafy comes with card, ACH and crypto payments, OpenAI and open-model AI (Llama on Groq,
  OpenRouter, Ollama...), chatbots, face detection and machine learning in the browser, search and social metadata.
+ **Made for AI-assisted development.** A [Claude Code plugin](https://github.com/caligrafy/caligrafy-quill/wiki/10.-Claude-Code-Plugin)
  knows the framework. It builds features the Caligrafy way, or a whole application from your idea, and puts it
  online. `AGENTS.md` guides other coding agents, and Codex, Cursor, Copilot and Gemini find their own files
  (`.agents/skills`, `.cursor/rules`, `.github/copilot-instructions.md`, `GEMINI.md`).
+ **Online in a few commands.** Every project has a production `Dockerfile`, and the database is prepared at every
  start. With [Caligrafy Cloud](https://github.com/caligrafy/caligrafy-quill/wiki/Putting-it-Online#cloud),
  `php caligrafer.php cloud deploy` puts the app at `https://<name>.caligrafy.com`, and every new app is free for its
  first 30 minutes. `/caligrafy-quill:ship` does it all for you, from the GitHub repository to the check online.
+ **Sell what you built.** You can offer an app that is online on the [marketplace of caligrafy.com](https://github.com/caligrafy/caligrafy-quill/wiki/Putting-it-Online#marketplace).
  Caligrafy sells a prompt that recreates it, and you earn 25% of every sale. `/caligrafy-quill:marketplace` reads
  your code, screenshots its key features and submits the listing (`php caligrafer.php cloud submit`).
+ **Tools.** `php caligrafer.php doctor` checks your setup and services, `check` reads your code for the framework's rules, and `call` tries a capability in one line.
  `migrate` changes the database, `test` runs your tests and `queue work` runs background jobs. `update` moves a
  project to the latest release in one command (keeping what you changed), `upgrade` updates its `application/`
  templates and tells you what to check, and `version` tells you which release you run.

## Where to go next

| You want to | Read |
| --- | --- |
| Get a feel for it | [Quickstart with Claude](https://github.com/caligrafy/caligrafy-quill/wiki/Quickstart-with-Claude) or the [Quickstart](https://github.com/caligrafy/caligrafy-quill/wiki/Quickstart), then [How Caligrafy works](https://github.com/caligrafy/caligrafy-quill/wiki/How-Caligrafy-Works) |
| Build a feature | [Your first capability](https://github.com/caligrafy/caligrafy-quill/wiki/Your-First-Capability), then [Capabilities in depth](https://github.com/caligrafy/caligrafy-quill/wiki/11.-Build-Once:-Services,-Capabilities-and-MCP) |
| Build a web page | [Views and Caligrafy's look](https://github.com/caligrafy/caligrafy-quill/wiki/7.-Views#pagecomponents) |
| Build a Vue app or a single page application | [Vue as a library](https://github.com/caligrafy/caligrafy-quill/wiki/9.7.0-Setting-up-Vue.js-as-a-library), [the single page application](https://github.com/caligrafy/caligrafy-quill/wiki/9.8.1---Setting-up-the-Vue-application) |
| Let AI agents use your application | [MCP](https://github.com/caligrafy/caligrafy-quill/wiki/11.-Build-Once:-Services,-Capabilities-and-MCP#mcp) |
| Store data | [Models](https://github.com/caligrafy/caligrafy-quill/wiki/4.-Models) and [Relationships](https://github.com/caligrafy/caligrafy-quill/wiki/5.-Relationships) |
| Filter, page and load related rows | [Queries](https://github.com/caligrafy/caligrafy-quill/wiki/Queries) |
| Take a form, sign people in, receive webhooks, export a CSV | [Declarative routes](https://github.com/caligrafy/caligrafy-quill/wiki/Declarative-Routes) |
| Change your tables, test your app | [Migrations](https://github.com/caligrafy/caligrafy-quill/wiki/Migrations), [Testing your app](https://github.com/caligrafy/caligrafy-quill/wiki/Testing-Your-App) |
| Work in the background, keep slow results | [Background jobs](https://github.com/caligrafy/caligrafy-quill/wiki/Background-Jobs), [The cache](https://github.com/caligrafy/caligrafy-quill/wiki/Caching), [Dependency injection](https://github.com/caligrafy/caligrafy-quill/wiki/Dependency-Injection) |
| Let people sign in | [Sign-in, users and tokens](https://github.com/caligrafy/caligrafy-quill/wiki/9.1-Authentication) (`Route::auth`), [with an email](https://github.com/caligrafy/caligrafy-quill/wiki/9.1-Authentication#emailsignin) |
| See what changed | [Release notes 2.38.0](https://github.com/caligrafy/caligrafy-quill/wiki/Release-notes:-2.38.0), [2.37.4](https://github.com/caligrafy/caligrafy-quill/wiki/Release-notes:-2.37.4), [2.37.3](https://github.com/caligrafy/caligrafy-quill/wiki/Release-notes:-2.37.3), [2.37.2](https://github.com/caligrafy/caligrafy-quill/wiki/Release-notes:-2.37.2), [2.37.1](https://github.com/caligrafy/caligrafy-quill/wiki/Release-notes:-2.37.1), [2.37.0](https://github.com/caligrafy/caligrafy-quill/wiki/Release-notes:-2.37.0), [2.36.2](https://github.com/caligrafy/caligrafy-quill/wiki/Release-notes:-2.36.2), [2.36.1](https://github.com/caligrafy/caligrafy-quill/wiki/Release-notes:-2.36.1), [2.36.0](https://github.com/caligrafy/caligrafy-quill/wiki/Release-notes:-2.36.0), [2.35.0](https://github.com/caligrafy/caligrafy-quill/wiki/Release-notes:-2.35.0) and the [changelog](https://github.com/caligrafy/caligrafy-quill/blob/master/CHANGELOG.md) |
| Take payments, add AI, face login... | the **Built-in features** of the sidebar |
| Put it online | [Putting it online](https://github.com/caligrafy/caligrafy-quill/wiki/Putting-it-Online), on Caligrafy Cloud or your own server |
| Sell your app | [Selling your app on the marketplace](https://github.com/caligrafy/caligrafy-quill/wiki/Putting-it-Online#marketplace), a prompt that recreates it, 25% of every sale |
| Build with Claude | [Claude Code plugin](https://github.com/caligrafy/caligrafy-quill/wiki/10.-Claude-Code-Plugin) |
| Learn step by step, from zero | [The Caligrafy course](https://github.com/caligrafy/caligrafy-quill-course) |
| Use the command line (set up, create, tokens, check, upgrade) | [Caligrafer, every command](https://github.com/caligrafy/caligrafy-quill/wiki/Caligrafer) |
| Install another way, configure, upgrade | [Installation and configuration](https://github.com/caligrafy/caligrafy-quill/wiki/1.-Getting-Started), [Security and upgrading](https://github.com/caligrafy/caligrafy-quill/wiki/9.5-Security-and-Upgrading) |

## Community and support

+ **GitHub.** Open [issues](https://github.com/caligrafy/caligrafy-quill/issues) for bugs and feature requests.
+ **Slack.** [Join the Caligrafy community](https://join.slack.com/t/caligrafy/shared_invite/enQtNzI4MDY2OTA4MTgzLTI2NDc2NTVmMDNlMWQ5YWYxN2RjZTkwZjdiNjM5ZTg3NjQ2YWYyMzRmZDgzNWE0Nzc4YjQyODM2NDNkNjQ2OTU) to get help and share what you build.
+ **Facebook.** Join the [Caligrafy group](https://www.facebook.com/groups/caligrafy/).
+ **Videos.** Watch the [Caligrafy channel](https://www.youtube.com/playlist?list=PLsJG81fLk3_VWmXl9DnEldYY9ei4jTCjA).

If Caligrafy helps you, [sponsor it on GitHub](https://github.com/sponsors/DoryAzar) or share
[caligrafy.com](https://caligrafy.com).

Caligrafy is released under the [MIT License](https://github.com/caligrafy/caligrafy-quill/blob/master/LICENSE).
