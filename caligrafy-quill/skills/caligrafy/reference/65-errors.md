# Errors: every code, its cause and its fix

> Source: Caligrafy Quill wiki - https://github.com/caligrafy/caligrafy-quill/wiki/Errors
> Bundled with the caligrafy-quill Claude plugin. Content preserved from the wiki; formatting cleaned.

This page lists every error Caligrafy can answer with, what causes it and how to fix it. Search it for the code or the words you see, such as `[ERROR 1004]`, `This needs the scope` or `Lazy loading prevented`.

## How an error reaches you

A framework error has a code and an HTTP status. A browser gets its text, for example `[ERROR 1005] Page Not Found`. A program that sends `Accept: application/json` gets `{"error": {"code": 1005, "message": "Page Not Found"}}`.

Codes 1000 (405), 1001 (404), 1004 (401), 1005 (404), 1006 (403) and 3000 (403) have their own status. Every other code answers 500.

Any other exception, and any PHP error, answers `[ERROR 500] Internal Server Error`. Its real message is shown only when `APP_DEBUG=true`, so set it in your local `.env` to see what went wrong, or read the PHP log. Keep it `false` online (G20, G48).

From 2.37.1, an exception caught by the routes file follows the same rule. Before, its message was shown in production, and a database connection error could print the database's host and user. A `ServiceError` thrown in a controller answers with its own status and message.

## Framework codes

| Code | Status | What it means | What to do |
| --- | --- | --- | --- |
| 1000 | 405 | The address exists, but not for this method. The answer's `Allow` header names the methods it takes. | Send the declared method. An HTML form sends PUT and DELETE with a hidden `_method` field ([Routing](https://github.com/caligrafy/caligrafy-quill/wiki/2.-Routing#htmlformmethods)). |
| 1001 | 404 | A route names a controller or an action that does not exist. Names are case-sensitive. | Correct the name, or better, declare the route with `Route::page`, `Route::form` or `Route::action` ([Declarative routes](https://github.com/caligrafy/caligrafy-quill/wiki/Declarative-Routes)). |
| 1002 | 500 | `import()` found no such file in the libraries or the helpers. | Correct the name given to `import()`. |
| 1004 | 401 | A JSON call reached a controller route or a `Route::action` without the page's CSRF token or an accepted token. The message says which. | From a page, send `apiHeaders()` (G1, G87). From a program, call the capability with a personal access token ([Personal access tokens](https://github.com/caligrafy/caligrafy-quill/wiki/Personal-Access-Tokens)). |
| 1005 | 404 | No route matches the address, or a page, form, action or download capability refused with `not_found`. | Declare the route. A `Route::page` with the `notFound` option shows your own page with the 404 ([Route::page](https://github.com/caligrafy/caligrafy-quill/wiki/Route-Page)). |
| 1006 | 403 | A capability behind a page, a form or a download refused with `forbidden`. | Sign in as someone allowed, or change the capability's level or scope ([Scopes and access](https://github.com/caligrafy/caligrafy-quill/wiki/Capability-Scopes-and-Access)). |
| 2001 | 500 | A query named a column, a table, an alias or a relation with characters other than letters, digits and `_`, or used an operator or a direction that is not allowed. | Write column names in the code, and pick a column a person chooses from a list you wrote ([Filters and order](https://github.com/caligrafy/caligrafy-quill/wiki/Query-Builder-Filters-and-Order)). |
| 2003 | 500 | A query ran without a database connection. | Set `DB_ACTIVATE=true` and the `DB_*` settings in `.env`, then create the tables (G57, [Models](https://github.com/caligrafy/caligrafy-quill/wiki/4.-Models)). |
| 2004 | 500 | `Lazy loading prevented`: a relation was read on one row of a list, which runs a query per row. It is an error in development and a warning in production. | Load the relation with the list, `Book::with('author')->get()` (G165, [Eager loading](https://github.com/caligrafy/caligrafy-quill/wiki/Query-Builder-Eager-Loading)). `php caligrafer.php check` finds these loops. |
| 3000 | 403 | `Cross Site Forgery`: a form was posted without its CSRF token, or with an old one. The session may have expired, or a deploy signed everyone out. | Put `=csrf()` in the form, reload the page, and send `Accept: application/json` with `X-CSRF-Token` from scripts (G1, G70, G130). |
| 4000 | 500 | The mailer could not start. It practically never happens. | Run `composer install` again, then `php caligrafer.php doctor --only mail`. |
| 5000 | none | `initialize` or `generatekeys` could not make the keys. | Check that PHP has `openssl`, then run the command again. |
| 500 | 500 | Any other exception or PHP error. | Set `APP_DEBUG=true` locally to see its message. |

Codes 1003, 2000, 2002 and 4001 are in the table for older code but the framework does not raise them.

## Refusals of a capability (`ServiceError`)

A capability refuses with `ServiceError` ([Refusing a call](https://github.com/caligrafy/caligrafy-quill/wiki/Refusing-a-Call-ServiceError)). Each kind has a status, and each channel shows it its own way.

| Kind | Status | Usual message | Usual cause |
| --- | --- | --- | --- |
| `invalid` | 422 | `Some of the inputs are invalid`, with a message per field | An input breaks a rule of `$rules`. |
| `unauthenticated` | 401 | `Sign in or send a personal access token` | The caller is a visitor, or its token is unknown, revoked or expired. |
| `forbidden` | 403 | `This needs the scope books:write` | The token lacks the capability's scope, or the person's level is too low. |
| `not_found` | 404 | `Not found` | The row does not exist. |
| `conflict` | 409 | Your own message | The data is not in a state that allows the call. |

REST answers the status with `{"error": {"code": "invalid", "message": ..., "fields": {...}}}`. The JS client throws a `CapabilityError` with the same parts. MCP answers a tool result with `isError: true`. A form goes back to its page with the messages for `invalid` and `conflict`, sends visitors to sign in for `unauthenticated`, and answers 1006 for `forbidden`. `php caligrafer.php call` prints the JSON and exits with 1.

## Messages you may see

+ **`This needs the scope <scope>`.** The token was created without that scope. Create one with it (`php caligrafer.php token create "my program" --scopes books:write`), or declare `scope:` on the capability. A write capability that declares no scope needs a token with the scope named after it (G53, G164).
+ **`We could not check that a person sent this form`.** The capability is declared `human: true`, and the form was sent by a program, too fast, from an expired page or without `=human()`. Put `=human()` next to `=csrf()` in the form and send it from the page (G194).
+ **`Too many tries in a row`.** Five wrong passwords within fifteen minutes, from one address for one name, lock the sign-in (status 429). Wait, or set `attempts` and `lock` in `Route::auth` ([Sign-in](https://github.com/caligrafy/caligrafy-quill/wiki/9.1-Authentication)).
+ **`... needs <packages>, which this project does not install`.** An optional feature is used without its SDK (`FeatureMissing`). Run the `php caligrafer.php add <feature>` it names, then commit `composer.json` and `composer.lock` (G166).
+ **`Unknown tool: <name>`** from `/mcp`. The tool does not exist, or the token cannot call it, since a token sees only the tools its scopes allow. **`Unauthorized: send Authorization: Bearer`** means no token was sent ([MCP for AI agents](https://github.com/caligrafy/caligrafy-quill/wiki/MCP-for-AI-Agents)).
+ **`migrate: <file>, statement N: <message>`.** A migration failed. The statements before it ran, but the file is not recorded. Fix it with `IF NOT EXISTS` and run `php caligrafer.php migrate` again, and never edit a migration that ran online (G120, [Migrations](https://github.com/caligrafy/caligrafy-quill/wiki/Migrations)).
+ **`Route::form: no capability named '<name>'`** or **`There is no capability '<name>'`.** The name differs from the capability's `#[Capability(name: ...)]`, or the capability is declared `webOnly: true`, which only `Route::action` reaches (G143).
+ **`Two services declare the capability '<name>'`.** Rename one of them.
+ **`SQLSTATE[42S02]: Base table or view not found`.** The table does not exist yet. Run its `create_db.sql` or the migrations (`/caligrafy-quill:db`).
+ **`MAIL_RATE_PER_HOUR (n) reached this hour; not sent`** in the log. The app sent its hourly number of emails, and the rest are dropped, not queued (G187).

## Before it happens

`php caligrafer.php check` reads your code and names, before anyone opens a page, most causes of the errors above: SQL built from the request, relations read in a loop, a form without its protection and a public form without `human: true`. `php caligrafer.php doctor` checks the settings, the database, the tables and the services. Run both when something fails.

## Related pages

+ [Refusing a call with `ServiceError`](https://github.com/caligrafy/caligrafy-quill/wiki/Refusing-a-Call-ServiceError)
+ [Caligrafer: check and doctor](https://github.com/caligrafy/caligrafy-quill/wiki/Caligrafer#check)
+ [Security and upgrading](https://github.com/caligrafy/caligrafy-quill/wiki/9.5-Security-and-Upgrading)
