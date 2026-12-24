# 9. Helpers, Forms & REST API

> Source: Caligrafy Quill wiki - https://github.com/caligrafy/caligrafy-quill/wiki/9.-Helpers-,-Forms-&-REST-API
> Bundled with the caligrafy-quill Claude plugin. Content preserved from the wiki; formatting cleaned.

> **Verified against framework source (see gotchas.md):**
> - `redirect()` does not exit (G5); `guard()` defaults are `$loginUrl='/login'`, `$notAuthorized='/notAuthorized'` and it exits.
> - API calls need BOTH `Authorization: Bearer <API_KEY>` and `Accept: application/json` (gotchas G1). The `API_KEY` is exposed to client apps (G27).

# Helpers, forms and REST API

This page covers three things that every Caligrafy app uses. The **global helpers** are functions such as `view()`,
`redirect()`, `csrf()` and `old()`. A **form** posts to a capability with `Route::form`, protected by a CSRF token. The
**REST API** serves each capability as a JSON endpoint with `Route::capability`, called with a personal access token.
The same capability answers the form, the API, the Vue apps and AI agents.

## With Claude

```text
/caligrafy-quill:new-capability create_book books:write
"Give create_book a REST endpoint at POST /api/books, and a token for my import script."
```

Claude writes the capability, the `Route::capability` line in `application/config/routing/web.php`, and creates the
token with `php caligrafer.php token create "<what it is for>" --scopes books:write`. The token is shown once, so store it
as a secret yourself. Claude never writes it into a file of the project. For a form, the same skill writes
`Route::form` and the view ([Declarative routes](https://github.com/caligrafy/caligrafy-quill/wiki/Declarative-Routes#form)).

**Check**

- [ ] `curl` with the token answers `201` and `{"data": ...}`, and without it `401`.
- [ ] A token without the scope answers `403` "This needs the scope books:write".
- [ ] A missing input answers `422` with `fields`.
- [ ] No token, key or secret was written to a file of the project or printed in a commit.

## A REST API by hand

Before you start, you need the Bookshelf tables, `list_books` and `get_book` of
[Routing, steps 1 to 3](https://github.com/caligrafy/caligrafy-quill/wiki/2.-Routing#definingroutes), and `create_book`
of [Declarative routes, step 1](https://github.com/caligrafy/caligrafy-quill/wiki/Declarative-Routes#form). The
framework tables must be installed (`docker compose exec dev-box php caligrafer.php platform install`, done by the
Quickstart).

1. **Declare the endpoints.** Add them to `application/config/routing/web.php`, before `Route::run();`:

   ```php
       // the Bookshelf REST API: one route, one capability
       Route::capability('GET', '/api/books', 'list_books');
       Route::capability('GET', '/api/books/{id}', 'get_book');
       Route::capability('POST', '/api/books', 'create_book');
   ```

2. **Create a token for the program that calls it.** Run this:

   ```bash
   docker compose exec dev-box php caligrafer.php token create "Bookshelf script" --scopes "books:read,books:write"
   ```

   It prints ` Token #<n> "Bookshelf script" created with books:read books:write`, the token (`cq_<id>_<40 hex
   characters>`) and ` It is shown only now: store it as a secret (Authorization: Bearer <token>).`

3. **Call the API.** Run this:

   ```bash
   curl -s -H "Accept: application/json" http://localhost:8080/api/books/3
   ```

   It prints `{"data":{"id":3,"title":"Kindred","published_year":1979,"summary":"A young woman is pulled back in time to a plantation in Maryland.","author_id":2,"created_at":"...","modified_at":"...","author":{"id":2,"name":"Octavia E. Butler",...}}}`
   (`get_book` is public, so no token is needed). Create a book with the token:

   ```bash
   curl -s -i -X POST -H "Accept: application/json" -H "Authorization: Bearer cq_..." \
        -H "Content-Type: application/json" http://localhost:8080/api/books \
        -d '{"title":"The Dispossessed","published_year":1974,"author_id":1}'
   ```

   It answers `201` with `{"data":{"id":<new id>,"title":"The Dispossessed","published_year":1974,...,"author":{"id":1,"name":"Ursula K. Le Guin",...}}}`.
   The same call without the `Authorization` header answers `401` with
   `{"error":{"code":"unauthenticated","message":"Sign in or send a personal access token"}}`. With
   `-d '{"title":"","published_year":1969,"author_id":9}'` it answers `422` with
   `{"error":{"code":"invalid","message":"Some of the inputs are invalid","fields":{"title":"The Title field is required","author_id":"There is no such author"}}}`.

**Check**

- [ ] `GET /api/books` answers `{"data":{"data":[...],"total":6,"page":1,"per_page":20,"pages":1}}` (a page of
      `list_books`).
- [ ] `POST /api/books` answers `201` with the token, `401` without it, and `403` with a `books:read` token.
- [ ] `docker compose exec dev-box php caligrafer.php audit --capability create_book` lists the call.

## REST API

A capability becomes a JSON endpoint in one line. The route variables become inputs (`{id}` is the input `id`).

```php
Route::capability('GET', '/api/books', 'list_books');
Route::capability('GET', '/api/books/{id}', 'get_book');
Route::capability('POST', '/api/books', 'create_book');
Route::capability('PUT', '/api/books/{id}', 'update_book');
Route::capability('DELETE', '/api/books/{id}', 'delete_book');
Route::capabilities('/capabilities');   // GET /capabilities lists what the caller may call; POST /capabilities/{name} calls one
```

**Who may call.** A personal access token (`Authorization: Bearer cq_...`) that grants the capability's scope
(`books:write`, `books:*` or `*`), or the signed-in person (a page of the app, with the session cookie). A session call
that changes data also sends the CSRF token in an `X-CSRF-Token` header (`GET /capabilities` returns it in `csrf`, and
the Vue apps send it with `apiHeaders()`). A `public: true` capability answers anyone. The token commands are
`php caligrafer.php token create <name> --scopes <scopes> [--user <id or username>] [--expires <days>]`, `token list`,
`token revoke <id>` ([Personal access tokens](https://github.com/caligrafy/caligrafy-quill/wiki/11.-Build-Once:-Services,-Capabilities-and-MCP#tokens)).

**Inputs.** The inputs are the JSON body (or the form fields, or the query string for a `GET`), and the route
variables, which win (since 2.21.2, `/api/books/3?id=9` is the book 3).
Only the inputs the capability declares in `$rules` reach it. A `file` input takes a multipart upload
(`curl -F "cover=@cover.png"`) ([File inputs](https://github.com/caligrafy/caligrafy-quill/wiki/Declarative-Routes#files)).

**Answers.**

| Status | Body | When |
| --- | --- | --- |
| `200` | `{"data": ...}` | the capability answered |
| `201` | `{"data": ...}` | a `POST` to a capability that changes data |
| `401` | `{"error":{"code":"unauthenticated",...}}` (with `WWW-Authenticate: Bearer`) | nobody signed in and no valid token |
| `403` | `{"error":{"code":"forbidden","message":"This needs the scope books:write"}}` | the token lacks the scope, the person the level, or a session write lacks `X-CSRF-Token` |
| `404` | `{"error":{"code":"not_found",...}}` | the capability found nothing |
| `409` | `{"error":{"code":"conflict",...}}` | a duplicate |
| `422` | `{"error":{"code":"invalid","message":"...","fields":{"title":"..."}}}` | an input breaks a rule |

**Errors of the framework** (not of a capability) answer with a real status too, and with JSON to a JSON request:

| Status | Error | When |
| - | - | - |
| `401` | `1004` Access Denied | a JSON call to `Route::action` or a controller route, `GET` included, without `X-CSRF-Token` (pages) or a token that grants `*`. The message ends with the reason |
| `403` | `3000` Cross Site Forgery | a form post without a valid `_token` |
| `403` | `1006` Forbidden | a `Route::page`, `Route::form`, `Route::action` or `Route::download` whose capability refuses the person |
| `404` | `1001` Invalid Controller or Action | a route names a controller or an action that does not exist |
| `404` | `1005` Page Not Found | no route matches, or a page's capability finds nothing |
| `405` | `1000` Invalid Http Request Method | the address exists with other methods (`Allow` header) |
| `500` | any other error | the message is shown only with `APP_DEBUG=true` for PHP fatal errors |

```json
{"error":{"code":1005,"message":"Page Not Found"}}
```

Test with `curl` or an API client (Postman, Bruno). Set `Accept: application/json`, `Content-Type: application/json`
for a JSON body, and the `Authorization: Bearer cq_...` header.

### Other ways with controller APIs and the legacy API key

Before capabilities, an API was a controller whose actions returned `api($data)`:

```php
Route::get('/legacy/books/{id}', 'LegacyBookController@show');   // the controller of 8.-Controllers, Other ways
```

+ A JSON call to a controller route needs, with `Auth::activateAPI();` in `web.php` (the template has it), a token
  that grants **everything** (`--scopes "*"`), or the page's `X-CSRF-Token` header. Scoped tokens are refused there, so
  give programs capability routes instead.
+ **The legacy API key** (`php caligrafer.php generatekeys`, `generateapikey`) is the `APP_KEY` encrypted with itself.
  Every key of one `APP_KEY` is valid, and they cannot be revoked one by one. It still works while `LEGACY_API_KEY` is
  not `false` (Caligrafy Cloud sets `false`). Give each program a personal access token instead.
+ `api($data)` and `view(null, $data)` print `$data` as JSON. Set a status first with `http_response_code()`. The
  replacement is a capability with `Route::capability`, which keeps the same rules for the web, REST and agents.

## Forms

A form posts to `Route::form`, which calls a capability and redirects
([Declarative routes](https://github.com/caligrafy/caligrafy-quill/wiki/Declarative-Routes#form) has the complete
example):

```php
Route::page('/books/new', 'Bookshelf/new', ['signedIn' => true, 'data' => ['authors' => 'list_authors']]);
Route::form('/books', 'create_book', ['success' => '/books/{id}', 'flash' => 'Book added']);
Route::form('/books/{id}', 'update_book', ['method' => 'PUT', 'success' => '/books/{id}', 'flash' => 'Saved']);
```

```pug
form(method='POST', action=$home . 'books')
  =csrf()
  .cq-field
    label(for='title') Title
    input#title.form-control(type='text', name='title', value=old('title'))
    if errors('title')
      p.cq-field-error= errors('title')
  button.btn.btn-primary(type='submit') Add book
```

| In the view | What it gives |
| --- | --- |
| `=csrf()` | `<input type='hidden' name='_token' value='<the session's CSRF token>'>`, which every `POST`, `PUT` and `DELETE` form needs |
| `=human()` | the fields that tell a person from a program (2.36.0): a signed token of when the page was shown, a trap field people never see and, with `TURNSTILE_SITE_KEY` and `TURNSTILE_SECRET_KEY`, Cloudflare Turnstile. A form whose capability is declared `human: true` prints it next to `=csrf()` ([public forms and bots](https://github.com/caligrafy/caligrafy-quill/wiki/9.5-Security-and-Upgrading#bots)) |
| `=methodField('PUT')` | `<input type='hidden' name='_method' value='PUT'>`, so the form reaches a `PUT` (or `DELETE`) route |
| `errors('title')` | the message of the field after a refused post, or `null`, and `errors()` gives them all |
| `old('title', $default)` | what the field held after a refused post, else `$default` (never passwords or other secrets) |
| `flash('success')`, `flash('error')` | the message of the previous post, and `flash('key', 'text')` keeps one for the next request |

**CSRF** (cross-site request forgery) is another site making your visitor's browser post to your app. The framework
checks every `POST`, `PUT` and `DELETE` that is not JSON. Its `_token` must be the session's token, else the answer is `403`
`[ERROR 3000] Security Error - Cross Site Forgery`. A script that sends JSON sends the token in an `X-CSRF-Token`
header instead. Read the token with `session('token')`, never `$_SESSION['token']`, because since 2.19.0 a session starts
only when it is needed.

A form that does more than call one capability and redirect posts to a
[`Route::action`](https://github.com/caligrafy/caligrafy-quill/wiki/Declarative-Routes#action) (`'method' => 'POST'`). It uses the same `=csrf()`, the same `errors()`, `old()` and `flash()` after a
refusal, and the capability chooses what comes next. In plain HTML the field is
`<input type="hidden" name="_token" value="<?= session('token') ?>">`.

### Other ways with a hand-written form to a controller

A form in older code posts to a controller route (`Route::post('/books', 'BookController@store')`) whose action calls
`$this->call('create_book')` and renders the errors itself. It keeps working
([Controllers](https://github.com/caligrafy/caligrafy-quill/wiki/8.-Controllers#callcapability)), and it needs `=csrf()` too.

## Helpers

Global functions of `framework/helpers/corehelpers.php`, available everywhere in `application/` and in the views.

**Views, requests and routing**

| Function | What it does |
| --- | --- |
| `view($viewName, $viewData = [])` | renders `application/views/<viewName>.pug` with the data, and a request that asks for JSON gets the data as JSON |
| `api($viewData = [])` | answers the data as JSON |
| `redirect($url)` | sends a `Location` header with a path of the site, or a full `http(s)://` address as it is. It does not stop the script, so `return` after it |
| `request()` | a new `Caligrafy\Request` |
| `currentRoute()`, `currentBind()` | the matched route pattern and its variables |
| `csrf()`, `methodField($method)` | print the hidden `_token` and `_method` inputs (`=csrf()` in Pug) |
| `human()` | prints the fields of a form a person must send (`=human()` in Pug, 2.36.0), for a capability declared `human: true` |
| `errors($field = null)`, `old($field, $default = '')`, `flash($key, $value = null)` | the form helpers ([above](#forms)) |
| `connect()` | the database connection (PDO) |
| `import($filename)` | includes `framework/librairies/<name>.php` or `framework/helpers/<name>.php` |

**Session and page settings**

| Function | What it does |
| --- | --- |
| `session($key, $value = null)` | reads a session value, or saves one (any value but `null`, including `0`, `''` and `false`) |
| `saveInSession($data, $name)`, `clearFromSession($name)` | save or remove a session value |
| `scripts($key, $value = null)` | the URL of a front-end library (`bootstrap_css`, `bootstrap_script`, `vue`, `axios`, `jquery`, `wysiwyg_css`, `wysiwyg_js`...), pinned in `framework/settings/coresettings.php`. Override one in `application/config/config.php` with `scripts('vue', '<url>')` |
| `metadata($pairs = [])` | merges `title`, `description`, `image`... into the page's metadata and returns it ([Metadata](https://github.com/caligrafy/caligrafy-quill/wiki/9.3-Metadata-&-Social-Rich-Cards)) |
| `keywords($value = null)`, `copyright($value = null)` | the page keywords and the copyright line |
| `design_stylesheet()` | the URL of the `DESIGN_STYLE` stylesheet, or `''` |
| `importmap($own = [])` | the import map of the site's script modules (2.33.0): every `.js` of `public/js` at an address versioned by its modification time. Print it in the head, before any module script (`!= importmap()`), and give a page's own entries here, as in `importmap(['three' => $home . 'public/js/three.js'])` |
| `terminateSession($url)` | empties the session and redirects |
| `getGlobalInformation($superGlobal = 'session')` | `$_SESSION`, or `'post'`, `'get'`, `'files'` (those are then unset) |
| `isSessionExpired($time)` | whether the session was idle more than `$time` seconds |

**Languages** (2.28.0, [Languages](https://github.com/caligrafy/caligrafy-quill/wiki/9.9.8-Languages))

| Function | What it does |
| --- | --- |
| `t($key, $vars = [])` | the text of `$key` in `application/lang/<locale>.json` in the visitor's language, `{name}` replaced by `$vars`, and `"one\|other"` picked by `$vars['count']` |
| `locale()` | the visitor's language (`en`, `fr`, `ar`...) |
| `locales()` | the languages of the app (`APP_LOCALES`) |
| `lang_dir($code = null)` | `rtl` or `ltr`, how the visitor's language (or `$code`) is written, for `html(dir=lang_dir())` |
| `lang_url($code)` | this page in another language (`?lang=<code>`), for a language menu |
| `lang_json($prefix = null)` | the visitor's texts as JSON for a page's script, all of them or those under `$prefix`, as in `script window.LANG = !{lang_json('app')}` |

**Files**

| Function | What it does |
| --- | --- |
| `uploadFile($file, $allowedExtensions = null)` | moves a `$_FILES` entry to `public/uploads/<random>.<ext>` and returns its public URL, or `''` when refused. In a capability, the `file` rule does this for you |
| `isAllowedUpload($filename, $allowedExtensions = null)` | whether `uploadFile()` would accept the name. The default list, `DEFAULT_UPLOAD_EXTENSIONS`, is jpg jpeg png gif webp bmp ico heic pdf txt csv md rtf doc docx xls xlsx ppt pptx odt ods odp mp3 wav ogg m4a mp4 mov webm avi zip json. Scripts and markup (php, phtml, phar, cgi, pl, py, sh, asp, jsp, htaccess, ini, svg, html, js, exe, bat) are always refused |
| `deleteFile($url)` | deletes a file of `public/uploads/` by its URL (never a hidden file) |
| `imageCanva()` | a new `claviska\SimpleImage` for image changes ([SimpleImage](https://github.com/claviska/SimpleImage)) |
| `rearrange($files)` | turns a multiple file input's `$_FILES` entry into one array per file |

**HTTP and mail**

| Function | What it does |
| --- | --- |
| `httpRequest($url, $method, $data, $headers, $username = null, $password = null)` | a cURL request that sends `$data` as JSON for every method but `GET` and returns the decoded JSON |
| `httpFile($url, $filepath, $headers, $username = null, $password = null, $purpose = 'assistants')` | posts a file (multipart) |
| `sendMail($recipients, $emailContent, $from)` | sends an email through `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, with the arguments `['email' => ..., 'name' => ...]`, `['subject' => ..., 'body' => '<p>html</p>']` and `['email' => ..., 'name' => ...]`, and returns `true` or `false`. The email is UTF-8 (2.41.1), so every character arrives as written. Once the app has sent `MAIL_RATE_PER_HOUR` emails this hour (2.30.0), it sends nothing, logs it and returns `false`. `Mail::limited()` then says the limit held it back, `Mail::rate()` is the limit and `Mail::sentThisHour()` the count |

**Authentication** (need `Auth::authentication('User', 'users');` or `Auth::accounts(...)` in `web.php`)

| Function | What it does |
| --- | --- |
| `authorize($user)`, `unauthorize()` | signs a user in or out of the session (`Route::auth` does this for you) |
| `authorized()` | whether someone signed in is still valid |
| `user()` | the signed-in user |
| `guard($attribute, $level, $loginUrl = '/login', $notAuthorized = '/notAuthorized')` | sends visitors to `$loginUrl` and people below `$level` to `$notAuthorized`, then stops |
| `logout($redirectUrl = '/')` | signs out, ends the session and redirects |

**Strings, arrays, time and keys**

| Function | What it does |
| --- | --- |
| `generateToken($size = 12)` | `2 × $size` random hexadecimal characters |
| `generateKey($size = 32)` | random bytes in base64 (the `APP_KEY` format) |
| `encryptDecrypt($action, $data, $key = APP_KEY)` | `'encrypt'` or `'decrypt'` with AES-256-CBC |
| `sanitize($string)` | `htmlentities()` in UTF-8 |
| `isJson($string)` | whether the string is valid JSON |
| `findKey($array, $key)`, `recursive_filter(&$array, $allowed)` | find a key at any depth, and keep only allowed keys |
| `arraySort($array, $attribute, $sort = SORT_DESC)` | sorts rows by a column |
| `loadConstantFromArray($array)` | defines a constant for each key |
| `parsePath($path)`, `sanitizePath($path)`, `startWith($s, $p)`, `endWith($s, $p)` | path and string checks |
| `bindRouteToVar($route, $uri)`, `parseRoute($path)` | the variables of a route pattern |
| `singularize($word)` | drops the last letter (`books` -> `book`, but `categories` -> `categorie`) |
| `now()` | the current time as `Y-m-d H:i:s` |
| `getRelativeTime($datetime, $depth = 1)` | `3 days ago`, `2 hours left` |

## Common mistakes

+ **A form without `=csrf()`** answers `403` `[ERROR 3000]`.
+ **`fetch()` from the browser without `Accept: application/json`** is treated as a form post and needs `_token`.
+ **A JSON session call that writes, without `X-CSRF-Token`**, answers `403` "Missing or invalid CSRF token".
+ **A scoped token on a controller route** answers `401` `[ERROR 1004]`, because controller routes need `*`.
+ **Code after `redirect()`** keeps running.
+ **`$_SESSION['token']` read before the session started** is empty. Use `session('token')`.
+ **Checking the status of a client call as `200` only** misses errors, which answer with their real status (since
  the security release, while earlier versions answered `200`).

## Related pages

+ [Declarative routes](https://github.com/caligrafy/caligrafy-quill/wiki/Declarative-Routes), with `Route::form` and the file rule
+ [Views, forms](https://github.com/caligrafy/caligrafy-quill/wiki/7.-Views#formhelpers)
+ [Build once, with REST, tokens, the JS client and MCP](https://github.com/caligrafy/caligrafy-quill/wiki/11.-Build-Once:-Services,-Capabilities-and-MCP#rest)
+ [Vue apps and requests](https://github.com/caligrafy/caligrafy-quill/wiki/9.7.3-Requests), with `apiHeaders()`
+ [Authentication](https://github.com/caligrafy/caligrafy-quill/wiki/9.1-Authentication)

>[Next, learn about Authentication](https://github.com/caligrafy/caligrafy-quill/wiki/9.1-Authentication)
