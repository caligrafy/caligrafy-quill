# 3. Request

> Source: Caligrafy Quill wiki - https://github.com/caligrafy/caligrafy-quill/wiki/3.-Request
> Bundled with the caligrafy-quill Claude plugin. Content preserved from the wiki; formatting cleaned.

> **Verified against framework source (see gotchas.md):**
> - `parameters` is a property AND `parameters()` a method; `fetch` is an object property (`$this->request->fetch->id`) AND a method (`fetch('id')`). See api-reference.md > Request.
> - JSON/API calls must send `Accept: application/json` (without text/html) to skip CSRF; see gotchas G1.

# Request

`Caligrafy\Request` holds what a request brings, which is its method, its address, its route variables, its fields or JSON body,
its files and its headers. You rarely read it yourself, because a capability receives its inputs already collected and checked
by its route (`Route::page`, `Route::form`, `Route::action`, `Route::capability`...), and a `Context` that says who is
calling. You read the request in a web-only capability, when the answer depends on something that is not an input (a
header, how the call was made), and in the controllers you keep.

## With Claude

Describe the behavior. The `caligrafy` skill knows the request API and reads it only where the inputs are not enough.

```text
"Add GET /authors/{author_id}/books: when the author has one book, go straight to its page; otherwise list them."
```

Claude declares `author_id` in `$rules`, so the capability gets it as an input, and adds one `Route::action` line to
`application/config/routing/web.php`.

**Check**

- [ ] What can be an input is declared in `$rules`, and nothing reads `$_GET`, `$_POST` or `$_FILES` for it.
- [ ] Only a capability with `webOnly: true` calls `request()`, because a plain capability is also reached by REST, MCP, the command
      line and jobs, which have no such request.

## By hand

1. **Write a capability that shows what it reads.** Run
   `docker compose exec dev-box php caligrafer.php service Demo/ShowRequest`, and replace the content of
   `application/services/Demo/ShowRequest.php` with this class.

   ```php
   <?php

   use Caligrafy\Capability;
   use Caligrafy\Context;
   use Caligrafy\Service;
   use Caligrafy\Web;

   // show_request: the inputs a capability gets, and what it can read of the request
   #[Capability(name: 'show_request', description: 'Shows what the request carries.', public: true, webOnly: true)]
   class ShowRequest extends Service
   {
       public $rules = array('id' => '', 'title' => '', 'sort' => '');

       public function handle(array $input, Context $context)
       {
           $request = request();
           return Web::json(array(
               'input' => $input,
               'method' => $request->method,
               'uri' => $request->uri,
               'parameters' => $request->parameters(),
               'wantsJson' => $request->wantsJson(),
           ));
       }
   }
   ```

2. **Route it.** Add this line to `application/config/routing/web.php`, before `Route::run();`.

   ```php
       Route::action('/echo/{id}', 'show_request', ['method' => ['GET', 'PUT']]);
   ```

3. **Call it.** Run this command.

   ```bash
   curl -s "http://localhost:8080/echo/3?sort=title"
   ```

   It prints this answer.

   ```json
   {"input":{"sort":"title","id":"3"},"method":"GET","uri":"echo/3","parameters":{"sort":"title","uri":"echo/3"},"wantsJson":false}
   ```

   `uri` is in the parameters of a `GET` because the server's rewrite rule passes the path as `?uri=` (`.htaccess`). The
   capability's inputs do not have it, because only what `$rules` declares reaches `handle()`.

4. **Send a JSON body.** A JSON call to `Route::action` needs a personal access token that grants everything
   (`php caligrafer.php token create "echo test" --scopes "*"` prints it once) or, from a page, the `X-CSRF-Token` header.

   ```bash
   curl -s -X PUT -H "Accept: application/json" -H "Authorization: Bearer cq_..." \
        -H "Content-Type: application/json" http://localhost:8080/echo/3 -d '{"title":"Dune"}'
   ```

   It prints this answer.

   ```json
   {"input":{"title":"Dune","id":"3"},"method":"PUT","uri":"echo/3","parameters":{"title":"Dune"},"wantsJson":true}
   ```

   Without the token it answers `401` with `{"error":{"code":1004,"message":"Access Denied: send the page's CSRF token in
   an X-CSRF-Token header (pages, with the session cookie) or Authorization: Bearer <personal access token> (programs
   and agents)"}}`.

**Check**

- [ ] `input` has the query string or the body and the route variable, as strings (`"3"`).
- [ ] A form post's parameters include `_token` and `_method`, and a JSON body's parameters are the decoded body.

## Getting the request

+ In a web-only capability (`#[Capability(..., webOnly: true)]`, served by
  [`Route::action`](https://github.com/caligrafy/caligrafy-quill/wiki/Declarative-Routes#webonly)), a closure route or a helper, call `request()`, which builds a
  new `Request` each time.
+ In a controller you keep, read `$this->request`, built once when the controller is created.
+ In any other capability, never read it. Its inputs come from the route (the fields, the query string and the route variables),
  and `$context` says who calls (`$context->user`, `$context->userId()`). The route variables win over the query string on
  every declared route, so `/echo/3?id=9` gives `id = 3` (`Route::action` and `Route::capability` since 2.21.2). Still check a
  route variable that decides what is reached against the person.

## Properties

| Property | What it holds | Example for `PUT /echo/3` with `{"title":"Dune"}` |
| --- | --- | --- |
| `$method` | the HTTP method in upper case, after `_method` (a `POST` with `_method=PUT` is `PUT`) | `PUT` |
| `$uri` | the path without its leading and trailing slashes, `/` for the home page | `echo/3` |
| `$fullUri` | the path, `?`, and the parameters as a query string | `echo/3?title=Dune` |
| `$uriComponents` | the segments of the path | `['echo', '3']` |
| `$parsedURI` | the same segments, from `parsePath()` | `['echo', '3']` |
| `$uriParameters` | the query string (`$_GET`) for `GET`, and the form fields, else the decoded JSON body, for `POST`, `PUT` and `DELETE` | `['title' => 'Dune']` |
| `$parameters` | `$uriParameters`, or the route variables when there are none | `['title' => 'Dune']` |
| `$currentRoute` | the pattern of the matched route | `echo/{id}` |
| `$currentBind` | the route variables, plus the query string for a `GET` route. A route variable is never replaced (2.21.7) | `['id' => '3']` |
| `$fetch` | `$currentBind` as an object, as in `$this->request->fetch->id` | `{id: "3"}` |
| `$host` | the `Host` header | `localhost:8080` |
| `$authorization` | the `Authorization` header | `Bearer cq_...` |
| `$accept` | the `Accept` header | `application/json` |
| `$acceptEncoding`, `$acceptLanguage`, `$cache`, `$cookie`, `$userAgent` | those headers | |
| `$token` | the personal access token row, once `authorizeApiRequest()` checked it (`null` before) | |

## Methods

| Method | Returns |
| --- | --- |
| `fetch($name)` | a route variable (or, for a `GET` route, a query string value) by name, or by position when `$name` is an integer (`fetch(1)` is the first), and `''` when there is none |
| `parameters()` | the request's parameters again (as `$uriParameters`) |
| `files($field)` | the `$_FILES` entry of a file input (`name`, `type`, `tmp_name`, `error`, `size`), `[]` when there is none |
| `wantsJson()` | `true` when `Accept` contains `application/json` and not `text/html` (an API call) |
| `bearer()` | the value after `Bearer ` in `Authorization`, else `null` |
| `authorizeSessionRequest()` | `true` when the `X-CSRF-Token` header (or a `_token` field) equals the session's CSRF token, which means a page of this app |
| `authorizeApiRequest($scope = '*')` | `true` for a personal access token that grants `$scope`, or the legacy API key while `LEGACY_API_KEY` is not `false` |
| `apiRefusal()` | why a JSON call to `Route::action` or a controller route was refused (the text after `Access Denied:`) |
| `isLegacyApiKey($key)`, `Request::legacyKeysDisabled()` | whether a value is this app's legacy API key, and whether `LEGACY_API_KEY=false` turned those keys off |
| `forClient()` | what a client app's page may see of the request (2.19.1), which is `method`, `host`, `uri`, `fullUri`, `uriComponents`, `uriParameters` (the query string, without `_token`), `parameters`, `parsedURI`, `currentRoute`, `fetch` and `acceptLanguage`. Never the `Cookie` (the session id), the `Authorization` header or a `POST` body. The `Client/app` view gives it to the app's script as `env.request` |

**The CSRF check.** Building a `Request` for a `POST`, `PUT` or `DELETE` checks the CSRF token, and stops with `403`
`[ERROR 3000] Security Error - Cross Site Forgery` when the `_token` field is missing or wrong. It is skipped when the
request carries a bearer token, sends the session's token in `X-CSRF-Token`, asks for JSON (`wantsJson()`), posts to a
`Route::webhook` address, a `Route::mcp` address (2.19.1, where a call without a personal access token gets a `401` JSON-RPC answer
with `WWW-Authenticate`, never runs as the session's user) or the notifications unsubscribe page, or comes from a `User-Agent` listed in
`APPROVED_AGENTS`. The token is read from the form fields only, never from a JSON body.

## Common mistakes

+ **`fetch('id')` is a string.** Compare with `==` or cast it, as in `(int) $this->request->fetch('id')`. Give it to a
  capability with an `integer` rule rather than checking it yourself.
+ **`fetch('id')` on a `GET` with `?id=9`** gives the route variable, because since 2.21.7 the query string never replaces it. Read the
  query string value under another name.
+ **`fetch()` of a query string value on a `POST` route** returns `''`, because the query string is only merged for `GET`
  routes. Read the body with `parameters()`.
+ **A JSON body without `Accept: application/json`** fails the CSRF check (`[ERROR 3000]`), because the token is only read
  from form fields. Send `Accept: application/json` and `X-CSRF-Token` (pages) or a bearer token (programs).
+ **`fetch()` from the browser sends `Accept: */*`**, which is not JSON, so set `Accept: application/json` yourself.
  `axios` sends `application/json, text/plain, */*`, which is.
+ **Reading the request in a plain capability** works for the web only. REST, MCP, the command line and jobs have no
  such request, so declare the input in `$rules` instead, or give it from the route with the `inputs` option of `Route::form`.
  A capability that truly needs the request is `webOnly: true`.

## Related pages

+ [Routing](https://github.com/caligrafy/caligrafy-quill/wiki/2.-Routing) explains how a request finds its route
+ [Declarative routes](https://github.com/caligrafy/caligrafy-quill/wiki/Declarative-Routes#action) covers `Route::action` and web-only capabilities
+ [Controllers](https://github.com/caligrafy/caligrafy-quill/wiki/8.-Controllers) covers `$this->request` in the controllers you keep
+ [Helpers, forms and REST API](https://github.com/caligrafy/caligrafy-quill/wiki/9.-Helpers-,-Forms-&-REST-API) covers `request()`, `csrf()` and `methodField()`
+ [Build once: services, capabilities and MCP](https://github.com/caligrafy/caligrafy-quill/wiki/11.-Build-Once:-Services,-Capabilities-and-MCP#tokens) covers personal access tokens

>[Next Section: Learn about Models](https://github.com/caligrafy/caligrafy-quill/wiki/4.-Models)
