# 11. Build Once: Services, Capabilities and MCP

> Source: Caligrafy Quill wiki - https://github.com/caligrafy/caligrafy-quill/wiki/11.-Build-Once:-Services,-Capabilities-and-MCP
> Bundled with the caligrafy-quill Claude plugin. Content preserved from the wiki; formatting cleaned.

**Build once, experience everywhere** is what Caligrafy is for. Caligrafy is an open-source framework that bridges the
server and the client. You write each feature once in PHP, on the server, as a **capability**. A capability is a small
PHP class (a **service**) that declares its inputs, checks who is asking, does the work and returns data. Every way of
reaching your application is a **channel**, and every channel calls the same capability. The channels are your Pug
pages (`Route::page`, `Route::form`), a REST API, the JavaScript client of your Vue apps and AI agents over MCP. A rule
written once therefore behaves the same for a person, a phone, a program and an agent.

**Since 2.26.0** three things changed. A write capability declared without a `scope` needs, from a token, the scope named after it (or `*`). A public read-only capability may declare `cache: <seconds>` to be served from the production image's memory ([performance](https://github.com/caligrafy/caligrafy-quill/wiki/Performance-and-Deployment)). And the experimental async server answers the capabilities channel from processes that keep the app in memory (`ASYNC=on` with `ASYNC_CAPABILITIES=on` since 2.38.0).

## How it fits together

| Channel | How it calls a capability | Who is calling |
| --- | --- | --- |
| Pug pages | `Route::page('/books/{id}', 'Bookshelf/book', ['data' => ['book' => 'get_book']])`; forms with `Route::form('/books', 'create_book', [...])` | the person who opens the page (signed in, or a visitor) |
| REST | `Route::capability('POST', '/api/books', 'create_book')`, or every capability under `Route::capabilities('/capabilities')` | a personal access token, or the signed-in user |
| Vue apps, the Vite SPA, Node | the generated JS client (`php caligrafer.php client`), on `Route::capabilities('/capabilities')` | the signed-in user (session and CSRF token), or a token |
| AI agents | MCP, with `Route::mcp('/mcp')` over HTTP or `php caligrafer.php mcp` over stdio | a personal access token (and over stdio, also your own full access) |
| The command line, scripts, jobs | `php caligrafer.php call create_book ...`, `Capabilities::call()`, the queue and the scheduler | full access, or a token |

A capability declared `webOnly: true` has one channel instead of all of them. That channel is
[`Route::action`](#webonly), for what only a browser can do.

Every call goes through the same steps, in this order:

1. **Find** the capability (`not_found`, 404).
2. **Check who calls.** The capability is public, or the caller is signed in or has a token (`unauthenticated`, 401),
   with the right scope and level (`forbidden`, 403).
3. **Keep, filter and validate** the declared inputs (`invalid`, 422, with a message per field).
4. **Run** `handle()`.
5. **Audit.** Every refusal, and every success of a capability that changes data, is written to the audit log.

**Only capabilities touch models.** Pages, forms, REST, agents and the controllers of older code all go through them, so
the rules exist once.

## With Claude

Ask for the feature with the `new-capability` skill of the Claude Code plugin. Give its name, its scope and what it does.

```text
/caligrafy-quill:new-capability create_book books:write: add a book (title, published year, summary, author) and return it
/caligrafy-quill:new-capability delete_book books:write destructive: only administrators (level 1)
```

Claude then does the following:
+ It runs `php caligrafer.php service <Folder>/<Name> --scope <scope>` and fills
  `application/services/<Folder>/<Name>.php` with a `description` written for an AI agent, `$rules` for every input,
  `handle()` with the query builder, `ServiceError` refusals, and `readOnly` / `destructive` / `level` / `public`.
+ It adds the channels you need to `application/config/routing/web.php` (`Route::page`, `Route::form`,
  `Route::capability`, `Route::capabilities`, `Route::mcp`) and runs `php caligrafer.php client` for a Vue app.
+ It creates a token only when an agent or a program needs one, shows it once, and never writes it in a file.
+ It checks every channel (`capabilities`, `call`, REST with `curl`, MCP `tools/list` and `tools/call`, `audit`),
  writes a test in `tests/` (`php caligrafer.php test`), and runs `php caligrafer.php check`.

**Check** these points before you say OK:
+ `php caligrafer.php capabilities` lists it with the scope and the flag you expect (`read`, `writes`, `destroys`).
+ The description says what it does and what it returns.
+ An invalid input gives a message per field, on the command line, over REST and over MCP alike.
+ A token without the scope gets `403` over REST, and does not see the tool in MCP `tools/list`.
+ `php caligrafer.php audit --capability <name>` shows the calls.

## By hand

This builds the Bookshelf capabilities and serves them on every channel. It starts from the tables and models of
[Models](https://github.com/caligrafy/caligrafy-quill/wiki/4.-Models), `get_book` of
[Relationships](https://github.com/caligrafy/caligrafy-quill/wiki/5.-Relationships) and `list_books` of
[Queries](https://github.com/caligrafy/caligrafy-quill/wiki/Queries#capability). The server is the Docker server of the
[Quickstart](https://github.com/caligrafy/caligrafy-quill/wiki/Quickstart), at `http://localhost:8080`. Run each
`php caligrafer.php` command in its container, as written. Without Docker, drop `docker compose exec dev-box` and use
your own address.

### 1. The framework tables

Run:
```bash
docker compose exec dev-box php caligrafer.php platform install
```
```text
 Framework tables ready: caligrafy_tokens, caligrafy_audit, caligrafy_job_runs, the notifications tables, caligrafy_jobs, caligrafy_cache and caligrafy_migrations
```
It is safe to run again. `docker compose exec dev-box php caligrafer.php doctor --only database` then shows
`OK    Framework tables: tokens, audit log, job runs, jobs, cache and migrations installed`.

### 2. Write the capabilities

1. Run:
    ```bash
    docker compose exec dev-box php caligrafer.php service Bookshelf/CreateBook --scope books:write
    ```
    ```text
     Created application/services/Bookshelf/CreateBook.php: capability 'create_book' (scope books:write)
    ```
2. Make `application/services/Bookshelf/CreateBook.php` read:
    ```php
    <?php

    use Caligrafy\Capability;
    use Caligrafy\Context;
    use Caligrafy\Service;

    #[Capability(
        name: 'create_book',
        description: 'Adds a book to the Bookshelf catalog and returns it with its id and its author. The author must already exist: use list_authors to find author_id.',
        scope: 'books:write'
    )]
    class CreateBook extends Service
    {
        public $rules = array(
            'title' => 'required|max_len,200',
            'published_year' => 'required|integer|min_numeric,1450|max_numeric,current_year',
            'summary' => 'max_len,2000',
            'author_id' => 'required|integer|exists,authors.id'
        );

        public $filters = array(
            'title' => 'trim',
            'summary' => 'trim'
        );

        public $descriptions = array(
            'title' => 'The title of the book',
            'published_year' => 'The year it was first published, for example 1969 (not after this year)',
            'summary' => 'Optional: one or two sentences about the book',
            'author_id' => 'The id of its author (list_authors)'
        );

        public function handle(array $input, Context $context)
        {
            $id = Book::insert($input);   // one INSERT, every value bound; returns the id of the new book
            return Book::with('author')->find($id);
        }
    }
    ```
3. Run `docker compose exec dev-box php caligrafer.php service Bookshelf/DeleteBook --scope books:write`, then make
   `application/services/Bookshelf/DeleteBook.php` read:
    ```php
    <?php

    use Caligrafy\Capability;
    use Caligrafy\Context;
    use Caligrafy\Service;
    use Caligrafy\ServiceError;

    #[Capability(
        name: 'delete_book',
        description: 'Deletes a book of the catalog for good, with its loans and its tags. Returns the id of the deleted book.',
        scope: 'books:write',
        level: 1,
        destructive: true
    )]
    class DeleteBook extends Service
    {
        public $rules = array('id' => 'required|integer');

        public $descriptions = array('id' => 'The id of the book to delete');

        public function handle(array $input, Context $context)
        {
            if (Book::where('id', $input['id'])->delete() === 0) {
                throw ServiceError::notFound('There is no book #' . $input['id']);
            }
            return array('deleted' => (int) $input['id']);
        }
    }
    ```
    With `level: 1`, a signed-in person needs `permissions` 1 or more in the `users` table (an administrator).
    With `destructive: true`, agents ask the user before they call it.
4. Run `docker compose exec dev-box php caligrafer.php capabilities`. Among the framework's own capabilities
   (users, notifications, the queue), it lists these:
    ```text
     create_book                  books:write    writes    Adds a book to the Bookshelf catalog and returns it with its id and its author. The author must already exist: use list_authors to find author_id.
     delete_book                  books:write    destroys  Deletes a book of the catalog for good, with its loans and its tags. Returns the id of the deleted book.
     get_book                     public         read      Returns one book by its id, with its author, its tags and its loans.
     list_books                   public         read      Lists the books of the Bookshelf catalog, sorted by title, 20 per page, ... (cut here)
    ```
5. Call it from the command line, which has full access and still runs the checks and the audit:
    ```bash
    docker compose exec dev-box php caligrafer.php call create_book '{"title": "The Dispossessed", "published_year": 1974, "author_id": 1}'
    ```
    ```json
    {
        "data": {
            "id": 6,
            "title": "The Dispossessed",
            "published_year": 1974,
            "summary": null,
            "author_id": 1,
            "created_at": "2026-11-07 23:17:13",
            "modified_at": "2026-11-07 23:17:13",
            "author": {
                "id": 1,
                "name": "Ursula K. Le Guin",
                "bio": "American author of science fiction and fantasy, known for the Earthsea books.",
                "created_at": "2026-11-07 23:16:40",
                "modified_at": "2026-11-07 23:16:40"
            }
        }
    }
    ```
    `call create_book title=Dune` answers with the field messages:
    ```json
    {
        "error": {
            "code": "invalid",
            "message": "Some of the inputs are invalid",
            "fields": {
                "published_year": "The Published Year field is required",
                "author_id": "The Author Id field is required"
            }
        }
    }
    ```
    `call create_book title=Dune --guest` (as a visitor) answers `"code": "unauthenticated"`.

### 3. Pages

In `application/config/routing/web.php`, inside the `try` block and before `Route::run();`, add:
```php
    // BOOKSHELF: the pages
    Route::page('/books', 'Bookshelf/books', ['data' => ['books' => 'list_books']]);
    Route::page('/books/{id}', 'Bookshelf/book', ['data' => ['book' => 'get_book'], 'notFound' => 'Bookshelf/notfound']);
```
Write the three views. The first is `application/views/Bookshelf/books.pug`:
```pug
extends ../default/master/site

block title
  | Books · Bookshelf

block content
  section.cq-hero.cq-hero--page
    h1.cq-display Books
    p.cq-lead= $books['total'] . ' books in the catalog'

  section.cq-band
    .cq-inner
      if flash('success')
        .cq-alert.cq-alert--success= flash('success')
      if $books['data']
        ul.cq-rows
          each $book in $books['data']
            li.cq-row
              a(href=$home . 'books/' . $book['id'])= $book['title']
              span.cq-muted= ' by ' . $book['author']['name']
      else
        .cq-empty-state No books yet.
```
`application/views/Bookshelf/book.pug`:
```pug
extends ../default/master/site

block title
  | #{$book['title']} · Bookshelf

block content
  section.cq-hero.cq-hero--page
    h1.cq-display= $book['title']
    p.cq-lead= $book['author']['name'] . ', ' . $book['published_year']

  section.cq-band
    .cq-inner
      if flash('success')
        .cq-alert.cq-alert--success= flash('success')
      p= $book['summary']
      p= 'Tags: ' . implode(', ', array_column($book['tags'], 'name'))
```
`application/views/Bookshelf/notfound.pug`, the page of a book that does not exist (`$message` is the refusal of
`get_book`):
```pug
extends ../default/master/site

block title
  | Not found · Bookshelf

block content
  section.cq-hero
    h1.cq-display Not found
    p.cq-lead= $message
    .cq-cta
      a.btn.btn-primary(href=$home . 'books') All books
```
Open `http://localhost:8080/books` to see the books, each with its author. `http://localhost:8080/books/3` shows
*Kindred*, *Octavia E. Butler, 1979*, and `/books/99` shows *Not found*, *There is no book #99*, with status 404.

+ A page's `data` capabilities must be read-only. They run as the person who opens the page, with the route
  variables (`{id}`) and the query string as inputs, the route variables winning. The view gets plain arrays
  (`$book['title']`), plus `$authorized` and `$user`, and of the query string only the names you list in `query`.
+ A capability that refuses a visitor sends them to sign in (with the authentication module), or answers 403 or 404.
+ A form posts to a capability, as in
  `Route::form('/books', 'create_book', ['success' => '/books/{id}', 'flash' => 'Added {title}'])`. It calls the
  capability as the signed-in person. On invalid input it goes back, and the view shows `errors('title')`,
  `old('title')` and `flash('error')`. Sign-in pages come from `Route::auth()`. Both are on
  [Declarative routes](https://github.com/caligrafy/caligrafy-quill/wiki/Declarative-Routes#form) and
  [Authentication](https://github.com/caligrafy/caligrafy-quill/wiki/9.1-Authentication#routeauth).

### 4. A personal access token

A program or an agent proves who it is with a **personal access token**. A token has a name, **scopes** (what it may
do) and, optionally, an owner and an expiry, and it can be revoked on its own. Run:
```bash
docker compose exec dev-box php caligrafer.php token create "Bookshelf agent" --scopes books:read,books:write
```
```text
 Token #1 "Bookshelf agent" created with books:read books:write

 cq_1_<40 hexadecimal characters>

 It is shown only now: store it as a secret (Authorization: Bearer <token>).
```
Keep it in your terminal for the next steps as `TOKEN=cq_1_...` (the whole token). Make a second one that can only
read, to see the refusals, with `token create "Reader" --scopes books:read --expires 90`. It prints
`..., expires <date in 90 days>`.

`docker compose exec dev-box php caligrafer.php token list` shows them, but never their secret:
```text
 #2    active   Reader                         books:read  never used
 #1    active   Bookshelf agent                books:read books:write  never used
```

### 5. REST

In `web.php`, before `Route::run();`, add:
```php
    // BOOKSHELF: REST
    Route::capability('GET', '/api/books', 'list_books');
    Route::capability('GET', '/api/books/{id}', 'get_book');
    Route::capability('POST', '/api/books', 'create_book');
    Route::capability('DELETE', '/api/books/{id}', 'delete_book');
```
The route variables (`{id}`) become inputs. Then run the requests below. A `POST` with neither a token nor
`Accept: application/json` is taken for a form and answers `403` `[ERROR 3000]`.
```bash
curl -s http://localhost:8080/api/books/3
# {"data":{"id":3,"title":"Kindred","published_year":1979,...}}            200: get_book is public

curl -s -X POST -H "Content-Type: application/json" -H "Accept: application/json" -d '{"title": "Dune"}' http://localhost:8080/api/books
# {"error":{"code":"unauthenticated","message":"Sign in or send a personal access token"}}   401

curl -s -X POST -H "Content-Type: application/json" -H "Authorization: Bearer $TOKEN" \
     -d '{"title": "The Lathe of Heaven", "published_year": 1971, "author_id": 1}' http://localhost:8080/api/books
# {"data":{"id":7,"title":"The Lathe of Heaven","published_year":1971,"summary":null,"author_id":1,...,"author":{"id":1,"name":"Ursula K. Le Guin",...}}}   201

curl -s -X POST -H "Content-Type: application/json" -H "Authorization: Bearer $TOKEN" \
     -d '{"title": "X", "published_year": 1971, "author_id": 42}' http://localhost:8080/api/books
# {"error":{"code":"invalid","message":"Some of the inputs are invalid","fields":{"author_id":"There is no such author"}}}   422
```
With the Reader token, the same `POST` answers
`{"error":{"code":"forbidden","message":"This needs the scope books:write"}}` (403).

+ **Requests** carry a JSON body, form fields, or the query string for `GET`. The route variables come on top, and
  they win.
+ **Responses** are `200` with `{"data": ...}`, `201` when a `POST` changes data, or `{"error": {"code", "message",
  "fields"}}` with 401 (and `WWW-Authenticate: Bearer`), 403, 404, 409 or 422.
+ **The caller** is named by `Authorization: Bearer <token>`, or by the session of a signed-in person. A call made with
  the session that changes data needs the session's CSRF token in an `X-CSRF-Token` header (otherwise 403 `Missing or
  invalid CSRF token: send the X-CSRF-Token header`). The JS client sends it.

### 6. AI agents over MCP

[MCP](https://modelcontextprotocol.io) (the Model Context Protocol) is how AI agents such as Claude use tools. With
`Route::mcp('/mcp')` every capability is a tool, with its name, its description, its input schema, and hints that say
whether it only reads (`readOnlyHint`) or destroys data (`destructiveHint`). An agent sees only the tools its token
allows, and its calls go through the same checks, validation and audit as everyone else's. In the agents that can
show them (Claude, ChatGPT, VS Code), each answer comes with its Snap card, drawn in the chat in the agent's own look.

In `web.php`, before `Route::run();`, add:
```php
    Route::mcp('/mcp');   // AI agents: personal access tokens only
```
Without a token it answers `401` and a JSON-RPC error (2.19.1):
```bash
curl -s -i -H "Content-Type: application/json" -d '{"jsonrpc":"2.0","id":1,"method":"tools/list"}' http://localhost:8080/mcp
```
```text
HTTP/1.1 401 Unauthorized
WWW-Authenticate: Bearer error="invalid_token", error_description="Send a personal access token: php caligrafer.php token create"
Content-Type: application/json

{"jsonrpc":"2.0","id":null,"error":{"code":-32600,"message":"Unauthorized: send Authorization: Bearer <personal access token>"}}
```
Talk to it as an agent does, with `curl` and the token. Each request is one JSON-RPC message:
```bash
curl -s -H "Content-Type: application/json" -H "Authorization: Bearer $TOKEN" \
     -d '{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2025-06-18","capabilities":{},"clientInfo":{"name":"curl","version":"1"}}}' \
     http://localhost:8080/mcp
```
```json
{"jsonrpc":"2.0","id":1,"result":{"protocolVersion":"2025-06-18","capabilities":{"tools":{"listChanged":false},"resources":{"listChanged":false},"extensions":{"io.modelcontextprotocol/ui":{"mimeTypes":["text/html;profile=mcp-app"]}}},"serverInfo":{"name":"caligrafy-app","title":"caligrafy-app","version":"2.43.0"},"instructions":"Tools are the capabilities of this application that your token allows. Tools marked destructive delete or overwrite data: confirm with the user first."}}
```
`serverInfo.name` is your `APP_NAME`. Then list the tools:
```bash
curl -s -H "Content-Type: application/json" -H "Authorization: Bearer $TOKEN" \
     -d '{"jsonrpc":"2.0","id":2,"method":"tools/list"}' http://localhost:8080/mcp
```
The list has `create_book`, `delete_book` (`"destructiveHint": true`), `get_book` and `list_books`
(`"readOnlyHint": true`), and the framework's public `register_user` (which refuses every channel but web pages and
the command line). Each tool looks like this one:
```json
{"name": "create_book", "title": "Create book", "description": "Adds a book to the Bookshelf catalog and returns it with its id and its author. The author must already exist: use list_authors to find author_id.",
 "inputSchema": {"type": "object", "properties": {
    "title": {"type": "string", "maxLength": 200, "description": "The title of the book"},
    "published_year": {"type": "integer", "minimum": 1450, "maximum": 2026, "description": "The year it was first published, for example 1969 (not after this year)"},
    "summary": {"type": "string", "maxLength": 2000, "description": "Optional: one or two sentences about the book"},
    "author_id": {"type": "integer", "description": "The id of its author (list_authors)"}},
  "additionalProperties": false, "required": ["title", "published_year", "author_id"]},
 "annotations": {"readOnlyHint": false, "destructiveHint": false, "openWorldHint": false},
 "_meta": {"ui": {"resourceUri": "ui://caligrafy/card"}}}
```
`_meta.ui.resourceUri` (2.43.0) names the card view that agents with MCP Apps draw each answer in. The list also ends
with `caligrafy_card`, the card view's own tool (`"visibility": ["app"]`, so agents keep it from the model). With the
Reader token, `create_book` and `delete_book` are not in the list. Call a tool:
```bash
curl -s -H "Content-Type: application/json" -H "Authorization: Bearer $TOKEN" \
     -d '{"jsonrpc":"2.0","id":3,"method":"tools/call","params":{"name":"create_book","arguments":{"title":"Dune"}}}' \
     http://localhost:8080/mcp
```
```json
{"jsonrpc":"2.0","id":3,"result":{"content":[{"type":"text","text":"{\"error\":{\"code\":\"invalid\",\"message\":\"Some of the inputs are invalid\",\"fields\":{\"published_year\":\"The Published Year field is required\",\"author_id\":\"The Author Id field is required\"}}}"}],"isError":true}}
```
A refused call is a tool result with `"isError": true` and the same fields as REST, so the agent can correct itself.
A successful one has `"isError": false`, the data as JSON in `content[0].text`, and the object in `structuredContent`.
Since 2.43.0 both also carry `_meta["caligrafy/card"]` (placed first in the result): the Snap card of the answer, or
for a refused call the form to fill, which agents with MCP Apps draw in the chat.

**Connect Claude Code** to the server with this command:
```bash
claude mcp add --transport http bookshelf http://localhost:8080/mcp --header "Authorization: Bearer cq_..."
```
**Over stdio**, a local agent starts the server itself, in the project folder:
```bash
claude mcp add bookshelf -- docker compose exec -T dev-box php caligrafer.php mcp
```
Without a token, stdio has full access, like any command you run yourself. It says so on stderr with
`caligrafer mcp: no token, full local access (set CALIGRAFY_TOKEN to limit it)`. With `CALIGRAFY_TOKEN=cq_...` (or
`--token cq_...`) it has the rights of that token.

### 7. Vue apps and the Vite SPA with the JS client

In `web.php`, before `Route::run();`, add:
```php
    Route::capabilities('/capabilities');   // GET lists, POST /capabilities/{name} calls: the JS client uses it
```
Generate the client, which holds one JavaScript function per capability. Run:
```bash
docker compose exec dev-box php caligrafer.php client public/js/capabilities.js
```
```text
 public/js/capabilities.js written: 17 capabilities, calls /capabilities (Route::capabilities('/capabilities') in web.php)
 import { createBook, CapabilityError } from './capabilities.js'
```
For a Vite SPA, write it in `public/<app>/src/capabilities.js`. Then use it in your app:
```js
import { createBook, listBooks, CapabilityError } from './capabilities.js'

try {
  const book = await createBook({ title: this.title, published_year: this.year, author_id: this.authorId })
  this.books = (await listBooks({ author_id: book.author_id })).data
} catch (e) {
  if (e instanceof CapabilityError && e.code === 'invalid') this.errors = e.fields   // { published_year: '...' }
  else throw e
}
```
+ In a page of the application it uses the **session**, which means the cookie and the CSRF token it reads once from
  `GET /capabilities`. No key is ever in the bundle.
+ From Node or another site, give it a token with `configure({ baseUrl: 'http://localhost:8080', token: process.env.CALIGRAFY_TOKEN })`.
+ Run `client` again after you add or change a capability.

`GET /capabilities` answers with what the caller may call, as `{"data": [{"name", "description", "scope", "level", "readOnly",
"destructive", "public", "input"}, ...], "csrf": "<the session's CSRF token>"}`. `POST /capabilities/get_book` with
`{"id": 3}` calls `get_book`.

### 8. The audit log

Run:
```bash
docker compose exec dev-box php caligrafer.php audit --capability create_book --limit 5
```
```text
 2026-11-07 23:18:39  mcp   token  1            create_book                  invalid  Some of the inputs are invalid
 2026-11-07 23:18:25  rest  token  1            create_book                  invalid  Some of the inputs are invalid
 2026-11-07 23:18:25  rest  token  1            create_book                  ok
 2026-11-07 23:18:25  rest  token  2            create_book                  forbidden  This needs the scope books:write
 2026-11-07 23:18:25  rest  guest  -            create_book                  unauthenticated  Sign in or send a personal access token
```
Each row gives when the call happened, the channel (`web`, `rest`, `mcp`, `cli`), who called (`user`, `token`, `key`, `cli`, `guest`, or `schedule`
and `queue` for jobs) and its id, the capability, the outcome and a short note. Inputs are never stored. A read-only
capability is written only when it is refused.

**Check** the whole chapter with these points:
+ `capabilities` lists your four capabilities with the right flags.
+ The same invalid `create_book` gives the same `fields` from `call`, REST and MCP.
+ The Reader token gets 403 from REST and does not see `create_book` in `tools/list`.
+ `audit` shows the calls of every channel.

## One look on every device

`public/css/tokens.css` defines the Caligrafy look as CSS custom properties (`--cq-color-ink`, `--cq-space-3`,
`--cq-touch-target`...), from `public/css/tokens.json`, so Pug pages, Vue apps and the SPA share it. The default
layout, the Vue app template and the SPA template include it. It gives larger touch targets on touch screens
(`pointer: coarse`), safe-area padding when the app is installed to the home screen, and `.cq-split` (one column on
phones, a list and its detail side by side from tablets up). Build each screen from the
[page components](https://github.com/caligrafy/caligrafy-quill/wiki/7.-Views#pagecomponents), and combine it with
[install to home screen](https://github.com/caligrafy/caligrafy-quill/wiki/7.-Views#install) for a mobile app on the
same capabilities.

## Testing a capability

Your tests call capabilities the way the channels do, with the checks, the validation and the audit, in a
transaction that is rolled back:
```php
$book = $this->call('create_book', ['title' => 'Tehanu', 'published_year' => 1990, 'author_id' => $authorId], $this->user(7));
$this->assertCapabilityFails('unauthenticated', 'create_book', ['title' => 'Tehanu'], 'guest');
$answer = $this->action('open_author_books', ['author_id' => 3])->describe();   // a web-only capability: what it answers
```
Run them with `php caligrafer.php test`, as [Testing your app](https://github.com/caligrafy/caligrafy-quill/wiki/Testing-Your-App) explains.
A capability asks for what it uses in its constructor ([Dependency injection](https://github.com/caligrafy/caligrafy-quill/wiki/Dependency-Injection)),
and can run later as a [background job](https://github.com/caligrafy/caligrafy-quill/wiki/Background-Jobs) or on a
[schedule](https://github.com/caligrafy/caligrafy-quill/wiki/Scheduled-Jobs).

## Reference

### `#[Capability(...)]`

| Argument | Default | Meaning |
| --- | --- | --- |
| `name` | (required) | snake_case, letters, digits and `_`, starting with a letter, at most 64 characters, and unique in the application. Every channel calls it by this name |
| `description` | `''` | one or two sentences that say what it does and what it returns. Agents read it to choose the tool |
| `scope` | `''` | the scope a token needs, `resource:action` (`books:write`). `''` means the scope named after the capability, or `*`, for a write capability (2.26.0), and any token for a `readOnly` or `public` one |
| `level` | `0` | the minimum `permissions` of the user (signed in, or the owner of the token). `0` means anyone signed in |
| `readOnly` | `false` | it changes nothing. It is not audited when it succeeds, it can be page data and a download, and agents see `readOnlyHint` |
| `destructive` | `false` | it deletes or overwrites data. Agents see `destructiveHint` and ask the user first |
| `public` | `false` | anyone may call it, without signing in or a token |
| `mcp` | `true` | `false` keeps it out of MCP (a capability only a browser can use). REST still reaches it |
| `webOnly` | `false` | with `true` (2.21.0), [`Route::action`](#webonly) reaches it and nothing else does |
| `async` | `false` | `true` (2.23.0) marks a slow capability. [Snap](https://github.com/caligrafy/caligrafy-quill/wiki/Snap-Cards-and-the-Assistant#tasks) runs it in the background as a Track card: Task. Other channels call it as before |
| `cache` | `0` | seconds (2.26.0, at most 86400) that shared caches may keep the answer to a REST `GET` by a visitor without a session cookie or a token. It needs `readOnly: true` and `public: true`, no `webOnly`, and no `human` ([performance](https://github.com/caligrafy/caligrafy-quill/wiki/Performance-and-Deployment)) |
| `human` | `false` | `true` (2.36.0) answers a visitor only when a person sent the form from a page of the site, with `=human()` next to `=csrf()`. For public forms that send email or create accounts ([public forms and bots](https://github.com/caligrafy/caligrafy-quill/wiki/9.5-Security-and-Upgrading#bots)) |

`php caligrafer.php service <Folder>/<Name> [--scope <scope>] [--read-only]` writes the class in
`application/services/<Folder>/<Name>.php`, the name in snake_case (`CreateBook` -> `create_book`). Without
`--scope` it writes `scope: ''` (G76). There is no `--destructive` or `--cache`, so write `destructive: true` or `cache: <seconds>` yourself.

### The class

| Part | Meaning |
| --- | --- |
| `public $rules` | input => [validation rules](https://github.com/caligrafy/caligrafy-quill/wiki/6.-Validation). **Only these inputs reach `handle()`**, so an input with no rule is listed with `''` |
| `public $filters` | input => filters applied before validation (`trim`) |
| `public $descriptions` | input => what it is, for the schema agents and clients see |
| `handle(array $input, Context $context)` | does the work and returns data, which can be an array, a model, a list of models or a value (models become arrays of their columns) |
| `__construct(...)` | what it uses, given by the [container](https://github.com/caligrafy/caligrafy-quill/wiki/Dependency-Injection) |

A service does not render a view, redirect, print, or read the request or the session, because the channel does that. A
web-only capability is the one exception, [below](#webonly).

`$this->capability($name, $input, $context)` (2.21.0) calls another capability as the same person, with its checks, its
validation and its audit, and throws its `ServiceError`.

### Web-only capabilities

```php
#[Capability(name: 'open_author_books', description: 'Opens the books of an author.', readOnly: true, public: true, webOnly: true)]
```

A web-only capability serves a request that belongs to the browser, such as a sign-in between two sites, a page that
chooses where to go, a gate or a payment page. A capability declared `webOnly: true` keeps its `public`, `scope` and `level` checks, its validation and its audit,
and may also return a `Caligrafy\Web` (`Web::view`, `Web::redirect`, `Web::json`, `Web::text`), read `session()` and
`request()`, sign people in, and change data on a `GET`. A JSON call to it needs the page's `X-CSRF-Token` or a token that grants `*`, signed in or not (2.21.1), and its route variables win over the query string (2.21.2). In exchange, **`Route::action` is the only way to it**. REST, MCP, the
JS client, `php caligrafer.php call`, `Route::page`, `Route::form` and a controller's `$this->call()` answer `not_found`, and it
is not listed in `GET /capabilities`, MCP or `php caligrafer.php capabilities`. A `service` command has no flag for it, so add
`webOnly: true` to the attribute. [Declarative routes](https://github.com/caligrafy/caligrafy-quill/wiki/Declarative-Routes#webonly) covers everything about it.

**From the rules to the input schema.** MCP and `GET /capabilities` show a schema built from the rules:

| Rule | Schema |
| --- | --- |
| `required` | listed in `required` |
| `integer` / `numeric`, `float` / `boolean` | `"type": "integer"` / `"number"` / `"boolean"` (otherwise `"string"`) |
| `valid_email`, `valid_url`, `uuid`, `date` | `"format": "email"`, `"uri"`, `"uuid"`, `"date"` |
| `max_len,N`, `min_len,N`, `exact_len,N` | `maxLength`, `minLength` |
| `min_numeric,N`, `max_numeric,N` | `minimum`, `maximum` (`current_year` is this year) |
| `contains_list,a;b` | `"enum": ["a", "b"]` |
| `file` | `"description": "The URL or the path of a file"` (web pages and REST upload the file, see [Declarative routes](https://github.com/caligrafy/caligrafy-quill/wiki/Declarative-Routes#files)) |

### Refusals with `ServiceError`

| Throw | Code | Status | When |
| --- | --- | --- | --- |
| `ServiceError::invalid(['field' => 'message'])` | `invalid` | 422 | an input is wrong |
| `ServiceError::unauthenticated()` | `unauthenticated` | 401 | nobody is signed in |
| `ServiceError::forbidden()` | `forbidden` | 403 | this caller may not do it (beyond the scope and level checks) |
| `ServiceError::notFound('There is no book #12')` | `not_found` | 404 | the thing does not exist |
| `ServiceError::conflict('This book is already lent to Ana')` | `conflict` | 409 | it clashes with the current state |

A caught error offers `$e->kind`, `$e->fields`, `$e->status()` and `$e->toArray()` (`{"error": {"code", "message", "fields"}}`).

### `Context` says who calls

| Member | Meaning |
| --- | --- |
| `$context->user` | the signed-in user, or the owner of the token (`null` otherwise) |
| `$context->token` | the token row (`id`, `name`, `scopes`, `user_id`...), or `null` |
| `$context->channel` | `web`, `rest`, `mcp` or `cli` |
| `$context->allows('books:write', 1)` | whether this caller has that scope and level |
| `$context->userId()`, `$context->level()` | the user's id, and `permissions` (0 without a user) |
| `$context->authenticated()` | anyone but a guest |
| `$context->actorType()`, `$context->actorId()` | who acts (`user`, `token`, `key`, `cli`, `guest`, or the system of a job or an event (`schedule`, `queue`, `webhook`)) and its id. A capability only a webhook, the scheduler or the queue may run refuses every other `actorType()` |

**Scopes and levels** (`allows()`) work like this. The command line and the legacy key pass everything. A signed-in person needs
`permissions >= level` (no scopes). A token needs the scope (exact, `books:*` or `*`), and when it has an owner
(`--user <id>`), the owner needs the level too. A token **without an owner** is limited by its scopes only. The level
does not apply to it, so give it destructive scopes with care (G53).

### Tokens

| Command | What it does |
| --- | --- |
| `php caligrafer.php token create "<name>" --scopes a:read,b:write [--user <id>] [--expires <days>]` | creates it and prints it once (`cq_<id>_<40 hex>`). Only its SHA-256 hash is kept, in `caligrafy_tokens` |
| `php caligrafer.php token list` | `#<id> active/revoked/expired <name> <scopes> [user <id>] last used <when>/never used` |
| `php caligrafer.php token revoke <id>` | `Token #2 revoked`. Give the number alone (`revoke #2` revokes nothing, G77) |

A revoked, expired or unknown token is a visitor and gets `401`. From PHP, `Caligrafy\Tokens::create($name, $scopes, $userId,
time() + 86400 * 90)` returns `['id', 'token']`. An application online has no shell, so give signed-in people a page
that creates their token (G79).

### MCP over HTTP

+ It takes `POST` only, one JSON-RPC 2.0 message per request (no batches), answered in JSON. A notification (no `id`)
  gets `202` and no body. `GET` and `DELETE` answer `405`.
+ Since 2.43.0 it speaks two eras of the protocol on the same address. A client of today starts with `initialize`
  (versions `2025-11-25`, `2025-06-18`, `2025-03-26` and `2024-11-05`; another request gets the first) and then calls
  `ping`, `tools/list`, `tools/call`, `resources/list` and `resources/read`. A client of the stateless version
  `2026-07-28` sends its version and capabilities in the `_meta` of every request and the headers `MCP-Protocol-Version`,
  `Mcp-Method` and `Mcp-Name`, which must say the same as the body; it calls `server/discover` instead of `initialize`
  ([two eras of the protocol](https://github.com/caligrafy/caligrafy-quill/wiki/MCP-for-AI-Agents#versions), G209).
+ Each answer also carries its Snap card, which Claude, ChatGPT and VS Code draw in the chat in their own look
  ([cards in the chat](https://github.com/caligrafy/caligrafy-quill/wiki/MCP-for-AI-Agents#cards)). `Route::mcp('/mcp',
  ['cards' => false])` turns them off, and `card: false` keeps one capability's card out.
+ It takes personal access tokens only: one made by hand, or, since 2.43.0, one an agent got from the person's sign-in
  and Allow ([signing agents in](https://github.com/caligrafy/caligrafy-quill/wiki/MCP-for-AI-Agents#signin), G210). Without one, it answers `401` with `WWW-Authenticate: Bearer resource_metadata="...", error="invalid_token"` and the
  JSON-RPC body `{"jsonrpc":"2.0","id":null,"error":{"code":-32600,"message":"Unauthorized: send Authorization: Bearer
  <personal access token>"}}`, whatever the headers. This is so since 2.19.1, and before it a post with no token and no
  `Accept: application/json` was taken for a form and answered `403` `[ERROR 3000]`. The session is never used there.
+ A browser request from another site (`Origin` header) is refused with `403 Origin not allowed`. To allow a
  browser-based client, list its origin in `.env`, as in `MCP_ALLOWED_ORIGINS=https://inspector.example`.
+ A tool the token cannot see, or one that does not exist, answers `{"error": {"code": -32602, "message": "Unknown tool: create_book"}}`.

### Commands

| Command | What it does |
| --- | --- |
| `php caligrafer.php platform install` | the framework tables (tokens, audit, jobs, cache, migrations, notifications) |
| `php caligrafer.php capabilities [--json \| --markdown]` | the capabilities, as a table, with the input schemas, or as Markdown for your documentation |
| `php caligrafer.php call <name> ['{"key": "value"}' \| key=value ...] [--token <token>] [--guest]` | calls one and prints `{"data"}` or `{"error"}` (exit 1) |
| `php caligrafer.php client [<file>] [--prefix /capabilities]` | the JS client (default `public/js/capabilities.js`) |
| `php caligrafer.php mcp [--token <token>]` | MCP over stdio |
| `php caligrafer.php audit [--capability <name>] [--limit <n>]` | the latest calls, 50 by default |

All of them are on [Caligrafer](https://github.com/caligrafy/caligrafy-quill/wiki/Caligrafer#service).

## Other ways

+ **A controller** [`Route::form`, `Route::page`, `Route::action`]. A controller you keep calls the capability as the
  signed-in person with `$this->call('create_book')`, the inputs being the posted fields and the route variables. New code
  does not need one, and [Controllers](https://github.com/caligrafy/caligrafy-quill/wiki/8.-Controllers) shows how to move it.
+ **A script** [`php caligrafer.php call`]. Use `Caligrafy\Capabilities::call('get_book', ['id' => 3], Caligrafy\Context::cli())`
  (with the checks and the audit), or `Caligrafy\Container::make(GetBook::class)->run(['id' => 3])` (validation only,
  with no checks and no audit, and it returns the model).
+ **The legacy API key** [tokens]. Keys made with `generatekeys` and `generateapikey` all encrypt the same `APP_KEY`, so
  each one gives full access, and none can be revoked without changing `APP_KEY`. They keep working for old programs
  (`Authorization: Bearer <key>` on REST, never on MCP). Once your programs use tokens, set `LEGACY_API_KEY=false` in
  `.env`. `doctor` reminds you while they are allowed. `Route::action` and controller routes accept JSON calls with a
  token that has the scope `*`. Never put a token or a key in a page or a Vue bundle, because browser code uses the session.

## Common mistakes

+ **An input with no rule** (G52). It never reaches `handle()`. List it in `$rules`, with `''` when it has no rule.
+ **`service` without `--scope`** (G76). `scope: ''` makes a token need the scope named after the capability, or `*` (2.26.0), and opens a `readOnly` one to any token.
+ **A write over the session without `X-CSRF-Token`** (G54). It gets 403. Use the JS client, or send the `csrf` of `GET /capabilities`.
+ **A capability that is not read-only as page data** (G83). It is refused. Pages show read-only capabilities, and forms use `Route::form`.
+ **`webOnly: true` on a feature agents or programs need** (G143). They get "There is no capability". Keep the work in a plain
  capability and let the web-only one call it with `$this->capability()`.
+ **Sending the legacy key to MCP** (G56). It gets 401, because MCP takes tokens only.
+ **Trusting the level with an application token** (G53). A token without `--user` passes any level. Create agent
  tokens with `--user <id>` when the level matters.
+ **Using `register_user` over REST or MCP** (G81). It is refused, because sign-up happens on the sign-up page.
+ **Forgetting `php caligrafer.php client` after a change.** The Vue app calls the old functions.

## Related pages

+ [Your first capability](https://github.com/caligrafy/caligrafy-quill/wiki/Your-First-Capability) gives the short tour
+ [Declarative routes](https://github.com/caligrafy/caligrafy-quill/wiki/Declarative-Routes) covers `Route::form`, `Route::auth`, `Route::download` and `Route::webhook`
+ [Queries](https://github.com/caligrafy/caligrafy-quill/wiki/Queries) and [Relationships](https://github.com/caligrafy/caligrafy-quill/wiki/5.-Relationships) show how to read data in `handle()`
+ [Validation](https://github.com/caligrafy/caligrafy-quill/wiki/6.-Validation) lists the rules of `$rules`
+ [Authentication](https://github.com/caligrafy/caligrafy-quill/wiki/9.1-Authentication) covers users, levels and tokens for agents
+ [Testing your app](https://github.com/caligrafy/caligrafy-quill/wiki/Testing-Your-App), [Dependency injection](https://github.com/caligrafy/caligrafy-quill/wiki/Dependency-Injection), [Caching](https://github.com/caligrafy/caligrafy-quill/wiki/Caching)
+ [Caligrafer](https://github.com/caligrafy/caligrafy-quill/wiki/Caligrafer) lists every command

>[Next Section: Claude Code Plugin](https://github.com/caligrafy/caligrafy-quill/wiki/10.-Claude-Code-Plugin)
