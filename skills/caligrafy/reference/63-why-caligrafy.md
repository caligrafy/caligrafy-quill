# Why Caligrafy: the benefits for developers

> Source: Caligrafy Quill wiki - https://github.com/caligrafy/caligrafy-quill/wiki/Why-Caligrafy
> Bundled with the caligrafy-quill Claude plugin. Content preserved from the wiki; formatting cleaned.

## Describe it. Approve it. Ship it.

**Caligrafy Quill is an AI-native, open-source framework that turns your idea into a real app for the web, phones and
tablets. AI builds with it, and its code stays easy to learn, change and write yourself. Every feature is written once
in PHP and served to pages, Vue apps, phone apps, REST and AI agents.**

Caligrafy Quill is an MIT-licensed PHP MVC framework built around one idea. A feature is a **capability**, a small PHP
class that declares its inputs, its permissions and whether it reads, writes or destroys data. Pug pages, forms, the
REST API, the JavaScript client of your Vue apps, MCP tools for AI agents and Snap Cards all call that same class,
through the same checks, into the same audit log. You can write it yourself, or describe your app to Claude Code and
let Claude write it. Either way the result is plain Caligrafy, documented step by step and kept in your own GitHub
repository.

---

### 1. Write a feature once, serve it everywhere

A capability is one attribute and one `handle()`. Routes decide where it shows up, whether as a Pug page, a form, a
REST endpoint, a function of the generated JS client, an MCP tool or a Snap Card. Every call takes the same path. The
capability is found, the caller is checked (401/403), the inputs are validated (422, one message per field), and then
it runs and is audited.

```php
#[Capability(name: 'create_book', description: 'Adds a book...', scope: 'books:write')]
class CreateBook extends Service
{
    public $rules = array('title' => 'required|max_len,200', 'author_id' => 'required|integer|exists,authors.id');

    public function handle(array $input, Context $context)
    {
        $id = Database::table('books')->insert($input);
        return Database::table('books')->with('author')->find($id);
    }
}
```
```php
Route::form('/books', 'create_book');            // an HTML form
Route::capabilities('/capabilities');            // REST and the JS client of your Vue apps
Route::mcp('/mcp');                              // AI agents, personal access tokens only
Route::snap();                                   // every capability as a card, with an assistant
```

### 2. Less code to write, read and change

We wrote the same Bookshelf app (pages, sign-in, a REST API with scoped tokens, two MCP tools, a CSV export, a Stripe
webhook) in each framework, the way its official docs and generators teach it.

| | Lines | Files | Concepts to learn |
|---|---|---|---|
| **Caligrafy** | **454** | **23** | **25** |
| Laravel | 708 | 40 | 42 |
| Tempest | 902 | 42 | 40 |
| Symfony | 1,076 | 39 | 42 |

Adding one more field to the form, the page, the API and the MCP tool touches **4 files** in Caligrafy, 6 to 7 in the
others.

### 3. Secure before you write a line

CSRF on every form, bound queries, mass-assignment protection, password hashing, a new session id at sign-in, token
scopes and N+1 prevention are on in a new project. A write capability without a declared scope still needs a token
with the scope named after it, and an N+1 loop throws in development with the `with()` fix in the message.

**7 of the 8 items** of the benchmark's secure-by-default checklist need no code in 2.26.0 (6 for Tempest, 5 for Laravel and
Symfony). The eighth, webhook signatures, is one line, because `Route::webhook` refuses to register without `verify`.

### 4. Fast on modest hardware

2.26.0 is about twice as fast as 2.25 with no change to your code. The production image sizes its PHP processes to
its container, keeps database connections, preloads the framework and compiles every view before the first visitor.
Here are the requests per second on our benchmark machine (Docker, 2 CPUs and 1 GB per app, 32 connections),
measured on 18 December 2026:

| | Plain text | JSON | Database | HTML page |
|---|---|---|---|---|
| **Caligrafy 2.38.0** | **8,179** | **7,640** | **4,259** | **6,419** |
| Next.js 16.5 | 4,670 | 4,478 | 3,104 | 851 |
| Nuxt 4.7 | 46,788 | 35,383 | 10,714 | 4,144 |
| Symfony 8.2 | 2,191 | 2,248 | 929 | 1,864 |
| Laravel 13.48 | 249 | 783 | 441 | 279 |
| Tempest 3.21 | 151 | 146 | 135 | 136 |

Every PHP framework ran on PHP 8.6.1. Nuxt is faster on plain text, JSON and database. Caligrafy is faster on HTML
pages, and faster than Next.js, Symfony, Laravel and Tempest on every test. Tempest 3.21 does not install on PHP 8.6
without an option, because its sign-in library refuses that version. The benchmark never runs that library, so we
ignored the limit.

**Public pages from memory.** Caligrafy has an experimental option, off by default, that
[keeps finished public pages](https://github.com/caligrafy/caligrafy-quill/wiki/Performance-and-Deployment#fast) for a few seconds. Nuxt has a page cache of its own, so we
turned it on to compare like with like. Both kept each page for 10 seconds.

| Public pages, kept for 10 s | Plain text | JSON | Database | HTML page |
|---|---|---|---|---|
| **Caligrafy 2.38.0, `ASYNC=on`, 2 processes** | **161,226** | **143,656** | **156,668** | **151,377** |
| Nuxt 4.7, its page cache, 1 process | 28,928 | 22,502 | 21,222 | 24,886 |

On each test, Caligrafy with this option is at least three times as fast as the better of Nuxt's two results. Nuxt with
its page cache on two processes was slower than on one. The option speeds up only the pages you declare the same for
everyone. A signed-in visitor always gets the speed of the first table.

A capability called by name answers about **80,000 times a second** (JSON) with `ASYNC_CAPABILITIES=on`, another
experimental choice. These numbers come from one machine and our setup, and the fast ones vary by about a quarter from
one run to the next, so run the benchmark on yours before you quote it.

### 5. Small enough to forget about

A new project installs **13 packages and 17 MB** (2.25 installed 44 packages, 72 MB). Stripe, AI SDKs, web push,
passkeys and the face-detection models come in only when you use them, with commands such as
`php caligrafer.php add payments`.

| New project | Caligrafy | Symfony | Laravel | Nuxt | Next.js |
|---|---|---|---|---|---|
| Install | **17 MB** | 25.9 MB | 46.3 MB | 284 MB | 558 MB |

A running container uses about **33 MB**, and the first request of a new container answers in **40 to 49 ms**.

### 6. Built for AI coding agents

Every project ships a Claude Code plugin. It holds a skill with the framework docs, an API reference generated from
the source and a numbered list of known gotchas. It also has commands for the recurring jobs (`/caligrafy-quill:new-capability`,
`/caligrafy-quill:new-resource`, `/caligrafy-quill:ship`) and `/caligrafy-quill:idea`, which takes one sentence to an app
online. Other agents (Cursor, Codex, Copilot, Gemini) get `AGENTS.md`, the plugin's skills as Agent Skills in
`.agents/skills`, their own files (`.cursor/rules/caligrafy.mdc`, `.github/copilot-instructions.md`, `GEMINI.md`),
`llms.txt`, `llms-full.txt` and a Context7 listing. When something is off, `doctor` checks the project and every
service in `.env`, and `check` reads the code for the framework's rules. Both only read:

```bash
php caligrafer.php doctor
php caligrafer.php check
```

### 7. Ship it, to our cloud or your server

`/caligrafy-quill:ship` commits, creates your GitHub repository, pushes and deploys to
`https://<name>.caligrafy.com` on Caligrafy Cloud, a hosting service for Caligrafy apps, with a MySQL database and
your scheduled jobs. You approve the sign-ins in your browser, and Claude never asks for a password or a key. If you
prefer your own server, every project has a production `Dockerfile` that runs 2 PHP processes per CPU (6 with an AI key), with `PHP_PROCESSES` to override.

```bash
php caligrafer.php cloud deploy
```

---

### What Caligrafy is not (yet)

Its ecosystem is young. Laravel and Symfony have years of packages, tutorials, hosting integrations and people who
already know them. Caligrafy has its wiki, a course and a community that is just starting. The benchmarks are ours,
on one computer. If you need a big hiring pool or a package for everything today, that matters. If you want to write
a feature once and have it work for people and agents alike, try it in five minutes.

---

## Start in five minutes

**With Claude Code**
```bash
git clone https://github.com/caligrafy/caligrafy-quill.git myapp && cd myapp && claude
```
```text
/caligrafy-quill:idea A reading list: I add books I want to read, mark them as read, and rate them from 1 to 5.
```

**By hand** (Git and Docker Desktop):
```bash
git clone https://github.com/caligrafy/caligrafy-quill.git myapp && cd myapp && .bin/caligrafer quickstart --docker --example
```
Then open http://localhost:8080/tasks.

- **Docs** at https://github.com/caligrafy/caligrafy-quill/wiki
- **Course**, with Claude or by hand, at https://github.com/caligrafy/caligrafy-quill-course
- **Your first capability** at https://github.com/caligrafy/caligrafy-quill/wiki/Your-First-Capability
- **Release notes and benchmark** at https://github.com/caligrafy/caligrafy-quill/wiki/Release-notes:-2.26.0

MIT-licensed. Star it, break it, open an issue.
