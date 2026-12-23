# Performance and deployment

> Source: Caligrafy Quill wiki - https://github.com/caligrafy/caligrafy-quill/wiki/Performance-and-Deployment
> Bundled with the caligrafy-quill Claude plugin. Content preserved from the wiki; formatting cleaned.

# Performance and deployment

This page explains how a Caligrafy app runs fast in production. Since 2.26.0 the production image (`Dockerfile`) is tuned
for the container it runs in, and a project can go further with a response cache and, experimentally, an async server.
Every setting below is a line of `.env` (or a variable of the container's environment), so nothing in the application's
code changes.

## What the production image does at start

`docker/production/start.sh` runs before Apache and does four things.

1. **PHP processes** are set by `PHP_PROCESSES`. By default the number follows the app. It is **2 per CPU** the
   container may use (read from its cgroup quota, at least 4), or **6 per CPU** (at least 16) when an AI key is set
   (`OPEN_AI_KEY`, `GROQ_API_KEY`, `ANTHROPIC_API_KEY`, `AGENT_API_KEY`, `TOGETHER_API_KEY`, `FIREWORKS_API_KEY`,
   `OPENROUTER_API_KEY`, `WATSON_API_KEY`). Apache's own default (up to 150) makes processes fight over a few CPUs.
   With too few, a page waits behind requests that wait on something else.
2. **Keep-alive off** (`KEEP_ALIVE=on` keeps it). With a fixed number of processes, an idle open connection would hold
   one. The proxy in front (Caligrafy Cloud, Traefik, a load balancer) keeps the visitors' connections open.
3. **The response cache** (`CACHE=off` turns it off) and **OPcache preloading** (`PRELOAD=off`).
4. `php caligrafer.php deploy` (framework tables, SQL scripts, migrations), then `php caligrafer.php optimize` (every
   Pug view compiled, the class map built) as the web server's user. The first visitor of a new container compiles
   nothing.

OPcache keeps the compiled code and stops checking the files for changes (`docker/production/php.ini`), so a new
version is a new image.

## How many processes

A process answers one request at a time. A page that only computes is fastest with one process per CPU. A request
that waits (the database, an AI service, an outside API) holds its process while it waits.

| Your app | `PHP_PROCESSES` |
|---|---|
| Pages and the database | leave it empty for 2 per CPU, at least 4 (database waits last milliseconds) |
| Calls an AI service (an AI key is set) | leave it empty for 6 per CPU, at least 16, or set more if more AI requests can wait at the same time (about 3 MB each when idle) |
| Calls another slow service (a payment API, an SMTP server) from its pages | set it above the number of requests that can wait at the same time |

These numbers were measured on 2 CPUs, in HTML pages per second while other visitors wait 1 s on an outside call. 4
processes answer 8,051 pages a second when nothing waits, but 32 when 4 visitors wait at once. 8 processes answer 4,180,
then 7,550 with 4 waiting, then 14 with 16 waiting. The async server answers AI calls without holding a page's process.

`php caligrafer.php doctor` warns when an app that has AI keys runs fewer than 16 processes, and when the database
allows fewer connections than the processes keep open.

## Persistent database connections

With `DB_PERSISTENT` (empty means on, for MySQL and PostgreSQL in a web server), each process keeps its database
connection between requests instead of opening one per request. Before it is reused, a transaction the last request
left open is rolled back and the session time zone is set again. The command line (tests, migrations, the queue)
never keeps one. Each process holds one connection, so the database must allow `PHP_PROCESSES` connections plus the
command line and the queue (`doctor` checks it). `DB_PERSISTENT=false` connects on every request.

## The response cache

A capability or a page whose answer is the same for every visitor can say how long that answer may be shared.

```php
#[Capability(name: 'list_books', description: 'The catalog', readOnly: true, public: true, cache: 30)]
class ListBooks extends Service { /* ... */ }
```

```php
Route::page('/about', 'Site/about', ['cache' => 300]);
Route::capabilities('/capabilities');   // GET /capabilities/list_books (a read-only capability may be called with GET)
```

A GET or HEAD from a visitor with no session cookie and no token gets `Cache-Control: public, max-age=30`, and the
production image's Apache keeps the answer in memory. The next visitors get it without PHP. Some answers are never kept:

- an answer to a signed-in person or to a token (it is not marked);
- an answer that sets a cookie, such as a page with a form (its CSRF token starts a session), which `HttpCache::guard()`
  turns into `Cache-Control: private, no-store` just before the headers go out;
- a page that prints `=human()` (2.36.0), because its token belongs to one visitor. `Human::fields()` calls
  `HttpCache::keepPrivate()`, so the page is never kept even with `'cache'` on its `Route::page`;
- any answer other than a 200;
- the files Apache serves itself (`public/`, `favicon.ico`, `robots.txt`): they come straight from disk, which is as
  fast. Before 2.40.4 the cache kept them too and could serve an empty file once its copy was stale (G205);
- an answer to a request for part of it (`Range`).

`cache` needs `readOnly: true` and `public: true`, and a capability cannot declare both `cache` and `human` (2.36.0). Choose a few seconds for data that changes, because a cached answer is
not cleared when the data changes. It expires.

## The async server (experimental)

```bash
php caligrafer.php add async        # Workerman, once
```

With `ASYNC=on`, the production image puts a small, always running server in front of Apache (`ASYNC_WORKERS`
processes, one per CPU by default and at least two). It does one thing on its own and one more when you ask for it.

| Setting | What it answers itself | Runs your code? |
|---|---|---|
| `ASYNC=on` | public answers it keeps in memory ([below](#fast), 2.38.0) | no |
| `ASYNC=on` and `ASYNC_CAPABILITIES=on` | the capabilities channel too ([below](#async-capabilities), 2.26.0) | yes, in processes that stay running |

Apache answers every other request, unchanged.

## Public pages from memory (2.38.0, experimental)

Most visitors of a home page, a catalog or an article get the same page. Apache makes that page once, as always, and the
async server hands the finished page to the next visitors. You choose the pages, with the same `cache` option as the
response cache above.

```php
// application/config/routing/web.php
Route::page('/books', 'Books/index', ['data' => ['books' => 'list_books'], 'cache' => 10]);
```

```ini
ASYNC=on
```

A kept page is handed out for the seconds you give, then for at most as long again (10 seconds at most) while a fresh one
is made. With `'cache' => 10`, a visitor may see a page that is up to 20 seconds old.

### How one visitor's data stays out of another's page

The async server runs none of your application's code for these pages, so it has no variable or object that could carry a
value from one visitor to the next. Three rules protect the pages it keeps.

1. **It keeps no visitor's page.** When a page is marked public, the async server asks Apache for a copy of its own. That
   request carries no cookie, IP address, browser name, language or any other header of a visitor.
2. **It keeps only what is marked public.** The answer must be complete, a `200`, marked `Cache-Control: public`, with no
   cookie. A page with a form, a session or `=human()` is never kept.
3. **It hands a copy only to an ordinary visit.** A request with any cookie, a token or a body goes to Apache. A signed-in
   person always goes to Apache, for every page.

The release checks of Caligrafy send thousands of different visitors at once to pages that print everything they know of
who asks, and look for anyone's value in someone else's answer. They also break the server on purpose and confirm that the
check then finds the leak.

The choice of the pages stays yours. `cache` says that a page is the same for everyone, so do not put it on a page that
changes with the visitor's country, device or IP address.

### Good to know

- An answer that came from memory has the header `X-Caligrafy: kept`, and `Age` says how many seconds old it is.
- The address is compared exactly, with its query, its host and `http` or `https`. `/books?page=2` has a copy of its own.
- The first two visits of an address go to Apache. Each process keeps its own copies, 32 MB at most, 1 MB per page.
- In an app with several languages, a page whose language follows the visitor's browser is left to Apache.
- `CACHE=off` turns this off together with the response cache. A visitor who reloads the page gets a fresh one.
- Each process is replaced after about a million requests (`ASYNC_RENEW`), and finishes the visitors it is serving first.

## Capabilities in running processes (2.26.0, experimental)

`ASYNC_CAPABILITIES=on`, next to `ASYNC=on`, also lets the async server run capabilities itself, in processes that keep the
application in memory. It answers `GET /capabilities` and `/capabilities/{name}`. Until 2.37, `ASYNC=on` alone did this.
Since 2.38.0 it is a choice of its own, because code that stays in memory needs more care than a finished page.

```bash
php caligrafer.php async check      # which capabilities may run there, and why the others may not
```

A capability runs there only when its class uses no session, cookie or superglobal (`$_SESSION`, `$_GET`, `$_SERVER`...),
prints nothing, never calls `exit`, keeps no static state, is not `webOnly` and takes no file. Apache answers the others as
before. After each request, what it left in memory is forgotten (the cache copies, a transaction, container instances).
Its callers are tokens and visitors only, and a request with the session cookie always goes to Apache.

The check reads the capability's own class. It does not read the classes it calls, so a helper that keeps a value in a
static property or in an object made at start can still show one caller's value to the next. Turn it on only for
capabilities whose helpers keep nothing.

In development, `php caligrafer.php async start --listen http://0.0.0.0:8081` runs the capabilities on its own port.

## Capability calls

Since 2.26.1 a call of a capability by name (`/capabilities/{name}`, MCP, the JS client) reads the registry of
capabilities from a file kept next to the class map instead of building it on every request. It loads only the file of
the capability it calls. On 2 CPUs through Apache, a public read-only capability answered 2,816 calls a second on
2.26.0 and 4,948 on 2.26.1 (a plain route answers about 6,900). There is nothing to set, because it follows the class map

([How the attribute is found](https://github.com/caligrafy/caligrafy-quill/wiki/Capability-Attribute#registry)).

## Measured

The numbers of the benchmark (Docker, 2 CPUs and 1 GB for the app) are on the
[Why Caligrafy](https://github.com/caligrafy/caligrafy-quill/wiki/Why-Caligrafy) page and in the release notes of
[2.38.0](https://github.com/caligrafy/caligrafy-quill/wiki/Release-notes:-2.38.0).
