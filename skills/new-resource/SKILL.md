---
name: new-resource
description: Scaffold a Caligrafy Quill resource capabilities-first - MySQL create_db.sql script, Caligrafy\Model, the CRUD capabilities (list, get, create, update, delete) written once with php caligrafer.php service, their REST routes (Route::capability), pages with Route::page and forms with Route::form (2.19.0+), lists with the query builder - following the framework conventions (only capabilities touch models).
when_to_use: The user asks to add an entity, table, model, CRUD, REST endpoint or resource to a Caligrafy Quill project, e.g. "/caligrafy-quill:new-resource Book title:string author:string publisher:fk".
argument-hint: "<Entity> [field:type ...] [parent:fk]"
metadata:
  internal: true
---

> Directory edition of the Caligrafy Quill plugin. Every Caligrafy project carries the full plugin in `claude-plugin/`: when one is open, read the files named below there; otherwise, at their GitHub addresses.

# Scaffold a Caligrafy resource

Arguments: `$ARGUMENTS` (entity name, then optional `field:type` pairs; `name:fk` = foreign key to model `Name`).
If fields are missing, infer sensible ones from the conversation or ask once.

Read first: the `caligrafy` skill's [api-reference.md](https://raw.githubusercontent.com/caligrafy/caligrafy-quill/master/claude-plugin/skills/caligrafy/reference/api-reference.md) (Model, Route, Build once, Queries, Declarative routes)
and [gotchas.md](https://raw.githubusercontent.com/caligrafy/caligrafy-quill/master/claude-plugin/skills/caligrafy/reference/gotchas.md) G2, G4, G6, G7, G10, G19, G23, G52, G76, G83, G122-G131, G138, G139.

**Only capabilities touch models**: the model is read and written by the capabilities of this resource, never by a
controller or a page. Pages get their data with `Route::page`, forms post with `Route::form` (2.19.0+), exports use `Route::download`,
anything else is `Route::action` on a `webOnly: true` capability (2.21.0+, G143): no controller.

**The people who sign in are not a new resource**: the `users` table, the `User` model and the user capabilities ship with the
authentication module. When the entity is an account, or the user wants people to sign in with an email, do not add a table or an
`email` column: the `username` column holds the lower-cased address ([09.1-authentication.md](https://raw.githubusercontent.com/caligrafy/caligrafy-quill/master/claude-plugin/skills/caligrafy/reference/09.1-authentication.md#emailsignin)).

## Preconditions
1. Confirm this is an initialized Quill project: `application/config/routing/web.php` exists. If only `framework/settings/application` exists, tell the user to run `php caligrafer.php initialize` (it deletes `.git` - ask first).
2. Choose names. Entity `Book` -> model class `Book`, table `books` (lowercase plural, ask if irregular), capabilities `list_books`, `get_book`, `create_book`, `update_book`, `delete_book` in `application/services/Books/`, scopes `books:read` / `books:write`. Grep `application/` for `class Book\b`, `class ListBooks\b`... and `php caligrafer.php capabilities` for the names: class names are global (G19) and capability names unique (G80) - pick another name on a clash.

## Files to create

### 1. `application/models/<Entity>/create_db.sql`
```sql
/* Run with /caligrafy-quill:db application/models/Book/create_db.sql */
CREATE TABLE IF NOT EXISTS books (
    id INT(25) UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(255) NOT NULL,
    publisher_id INT(25) UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT now(),
    modified_at DATETIME NOT NULL DEFAULT now() ON UPDATE now(),
    PRIMARY KEY (id),
    CONSTRAINT fk_books_publisher FOREIGN KEY (publisher_id) REFERENCES publishers (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
```
Rules: primary key always `id`; FK column `<lowercase parent model>_id` with the same type/signedness as the parent id; unique constraint names `fk_<table>_<column>`; `CREATE TABLE IF NOT EXISTS` (never `DROP TABLE` in a new script); parent tables first. Map types: string -> VARCHAR(255), text -> TEXT, int -> INT, decimal/money -> DECIMAL(10,2), bool -> TINYINT(1) DEFAULT 0, date -> DATE, datetime -> DATETIME, json -> JSON.

### 2. `application/models/<Entity>/<Entity>.php`
```php
<?php

use Caligrafy\Model;
use Caligrafy\Database;

class Book extends Model {

    // properties: one per column
    public $id;
    public $title;
    public $author;
    public $publisher_id;
    public $created_at;
    public $modified_at;

    // Book has one Publisher (books.publisher_id -> publishers.id)
    public function publisher()
    {
        return $this->hasOne('Publisher', 'publishers');
    }

}
```
No query methods are needed for filters (2.19.0+): `Book::where('title', $title)->get()` (Book models), `Book::with('publisher')->find($id)`.
The table of `Book::query()` is the class name lower-cased + plural (`Book` -> `books`, `BookReview` -> `bookreviews`, G123):
add `protected static $tableName = 'book_reviews';` when the table differs. Never declare a `find()` in the model
(`Book::find()` then fails, G122). On a framework before 2.19.0, write an exact match as a method with
`Database::execute('SELECT * FROM ' . $this->table . ' WHERE title = ?', [$title])`.
Lists with related rows use `with()` in the capability (`Book::with('publisher')->paginate(20, $input['page'] ?? 1)`:
one query per relation, never a query per row; many-to-many: `with(['tags' => ['pivot' => true]])`, G124).
Model relationship methods, for one record: child->parent `hasOne('Parent','parents')`; parent->children `hasMany('Child','children')`; many-to-many `belongsToMany('Tag','tags')` (the auto-created pivot copies the id types and uses unique constraint names, G10) or create the pivot table yourself in the SQL script.

### 3. The capabilities: `application/services/<Entities>/`
One command per capability (the scope is required, G76):
```bash
php caligrafer.php service Books/ListBooks --scope books:read --read-only
php caligrafer.php service Books/GetBook --scope books:read --read-only
php caligrafer.php service Books/CreateBook --scope books:write
php caligrafer.php service Books/UpdateBook --scope books:write
php caligrafer.php service Books/DeleteBook --scope books:write
```
Fill each one as `/caligrafy-quill:new-capability` says: a `description` written for an AI agent, `$rules` (+ `$filters`,
`$descriptions`) for every input, bound queries only, `ServiceError` refusals, `destructive: true` on delete, `level: 1`
when only administrators may do it. For example:
```php
#[Capability(name: 'get_book', description: 'Returns one book by its id, with its title, author and publisher id.', scope: 'books:read', readOnly: true)]
class GetBook extends Service
{
    public $rules = array('id' => 'required|integer');
    public $descriptions = array('id' => 'The id of the book');

    public function handle(array $input, Context $context)
    {
        $book = Book::find($input['id']);   // the query builder (2.19.0+); before: (new Book('books'))->find($input['id'])
        if (!$book) {
            throw ServiceError::notFound("No book #{$input['id']}");
        }
        return $book;
    }
}
```
Writes go through the query builder too (2.19.0+): `create_book`: `$id = Book::insert($input); return Book::find($id);`
(the inputs are the `$rules` keys, so only columns: never pass a key that is not one); `update_book`: refuse a missing
id with `notFound` (`Book::where('id', $input['id'])->exists()`), then `Book::where('id', $input['id'])->update($changes)`
with only the inputs given (`array_filter($input, fn ($v, $k) => $k !== 'id' && $v !== null && $v !== '', ARRAY_FILTER_USE_BOTH)`)
and return `Book::find($input['id'])`; before 2.19.0 `(new Book('books'))->create($input)` / `->update($changes, $id)`; `list_books` (2.19.0+): `$rules = ['search' => '', 'page' => 'integer']`,
`$q = Book::query()->latest(); if (!empty($input['search'])) $q->search(['title', 'author'], $input['search']); return $q->paginate(20, $input['page'] ?? 1);`
(a page: `data`, `total`, `page`, `pages`; for a CSV export a second read-only capability returns `->get()`), before
2.19.0 `->all(['order' => 'ORDER BY created_at DESC'])` (values in `'bindings'`, G8); `delete_book`: `Book::where('id', $input['id'])->delete()` (0 rows -> `notFound`; before 2.19.0 `(new Book('books'))->delete($input['id'])`), return `['deleted' => (int) $input['id']]`.
A list of a few columns is `Book::query()->select('id', 'title')->arrays()->paginate(...)` (or `Database::table('books')`):
without `arrays()` the rows are `Book` models whose other columns show as `null` in REST and CSV (G138). Several
writes that belong together: `Database::transaction(fn () => ...)` (G128). GUMP rules with several parameters take `;`
(`word_count,min;10;max;500`, G139); custom rules go in `application/rules/<name>.php`, never `config.php` (G141).

### 4. Routes in `application/config/routing/web.php`
Insert inside the `try` block, after the existing `/` route and before `Route::run();`, with a comment header:
```php
    // BOOKS: one set of capabilities for the pages, REST, the JS client and AI agents
    Route::capability('GET', '/api/books', 'list_books');
    Route::capability('GET', '/api/books/{id}', 'get_book');
    Route::capability('POST', '/api/books', 'create_book');
    Route::capability('PUT', '/api/books/{id}', 'update_book');
    Route::capability('DELETE', '/api/books/{id}', 'delete_book');
    Route::page('/books', 'Books/index', ['data' => ['books' => 'list_books']]);
    Route::page('/books/{id}', 'Books/show', ['data' => ['book' => 'get_book']]);
    // forms of the pages (2.19.0+)
    Route::form('/books', 'create_book', ['success' => '/books/{id}', 'flash' => 'Book added']);
    Route::form('/books/{id}', 'update_book', ['method' => 'PUT', 'success' => '/books/{id}', 'flash' => 'Saved']);
    Route::form('/books/{id}', 'delete_book', ['method' => 'DELETE', 'success' => '/books', 'flash' => 'Book deleted']);
```
Keep one `Route::capabilities('/capabilities');` and one `Route::mcp('/mcp');` in the file (add them if missing), then
`php caligrafer.php client` for the JS client. Every form of its pages has `method='POST'`, also when a script sends
it (G104). A capability that refuses a page's data sends a visitor to sign in or
answers 404/403 (G83); add `'notFound' => 'Books/missing'` to show your own 404 view. Only `readOnly` capabilities can
be page data; of the query string the view gets only the names of the `query` option (2.20.0+).

### 5. Views (only if the user wants HTML pages)
`application/views/Books/index.pug` and `show.pug`, built with Caligrafy's look of [ui-guidelines.md](https://raw.githubusercontent.com/caligrafy/caligrafy-quill/master/claude-plugin/skills/caligrafy/reference/ui-guidelines.md) (a title band `section.cq-hero.cq-hero--page`, then `section.cq-band > .cq-inner`: a `.cq-form-grid` of labeled `.cq-field`s and `btn btn-primary`, `ul.cq-rows > li.cq-row` with `.cq-row-actions`, `.cq-empty-state`; follow its checklist), `extends ../default/master/site`, `block title`, `block content`. They receive the `data` of their route as plain arrays (`each $book in $books`, `$book['title']`), `$authorized` and `$user`. Changes go through the capabilities: from the page's script with the JS client (`createBook({...})`, like the Tasks example of `quickstart --example`), or, for a classic form, `Route::form` (2.19.0+, routes above): the form has `method='POST'`, `action="{$home}books"`, `=csrf()` (and `=methodField('PUT')` / `'DELETE'`), each input `value=old('title')` with `p.cq-field-error= errors('title')` under it, and the page shows `flash('success')` / `flash('error')` in a `.cq-alert` (G129). A `file` input: the `file` rule in `$rules` (`required|file|extension,png;jpg|max_size,2mb` when it must be sent: `required_file` is only enforced since 2.19.1) and `enctype='multipart/form-data'` (G131).

## Finish
1. `php -l` every new PHP file (the plugin hook also does it on save).
2. Offer to run the SQL with `/caligrafy-quill:db application/models/<Entity>/create_db.sql`. `create_db.sql` holds
   the first version of the table only; once the table exists (with data, or online), every change to it is a
   migration, never an edit of `create_db.sql` (2.18.0+: `php caligrafer.php migrate make add_<entity>_<column>`, then
   `php caligrafer.php migrate`, `--env <file>` for another database; G120).
3. Check every capability: `php caligrafer.php capabilities`, then `php caligrafer.php call list_books` and `php caligrafer.php call create_book title=...` (an invalid input gives the field messages). Show REST calls with a token: `php caligrafer.php token create "test" --scopes books:read,books:write`, then `curl -H "Accept: application/json" -H "Authorization: Bearer <token>" <base>/api/books` (base: `http://localhost:8080` under Docker, else `http://localhost/<APP_ROOT>`); revoke it after (`token revoke <number>`, G77).
4. Tests (2.18.0+): `php caligrafer.php test make <Entity>`, one call per capability as a user and the refusals as a
   guest, then `php caligrafer.php test <Entity>`.
5. `php caligrafer.php check` (2.37.0+) must report no error; then ask the `caligrafy-reviewer` agent to review the new files.
