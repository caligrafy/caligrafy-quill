# Queries: the query builder

> Source: Caligrafy Quill wiki - https://github.com/caligrafy/caligrafy-quill/wiki/Queries
> Bundled with the caligrafy-quill Claude plugin. Content preserved from the wiki; formatting cleaned.

The **query builder** reads and writes your tables without SQL strings. You chain a few calls, and Caligrafy writes one
SQL statement with every value bound. A bound value is sent apart from the SQL, so what a person types can never change
the query. The query builder is how a capability lists, filters, pages and counts rows, and how it loads related rows
in one query instead of one per row. It exists since 2.19.0.

**Since 2.26.0** N+1 queries are prevented by default. Calling a relation method on one of several rows a query returned throws `[ERROR 2004] Lazy loading prevented` in development, with the `with('<relation>')` fix, and logs a warning in production. `->lazy()` allows one call and `#[Caligrafy\Lazy]` allows a relation method always. `STRICT_RELATIONS=false` does not silence it. It turns the error into the warning that production logs. [Eager loading](https://github.com/caligrafy/caligrafy-quill/wiki/Query-Builder-Eager-Loading) explains more.

```php
use Caligrafy\Database;

$rows  = Database::table('books')->where('published_year', '<', 1975)->orderBy('title')->limit(10)->get();   // arrays
$books = Book::where('author_id', 1)->with('author')->paginate(20);                                        // Book models
```

+ `Database::table('books')` gives **arrays**, one per row.
+ `Book::query()`, or any call on the model class (`Book::where(...)`, `Book::find(3)`, `Book::with(...)`), gives
  **`Book` models**, on the model's table ([Models](https://github.com/caligrafy/caligrafy-quill/wiki/4.-Models)).

The examples use the Bookshelf tables and sample rows of [Models](https://github.com/caligrafy/caligrafy-quill/wiki/4.-Models).

## With Claude

Say what the list filters, how it sorts and what it returns.

```text
/caligrafy-quill:new-capability list_books books:read read-only: the books sorted by title, 20 per page, with their author and tags; filters author_id and search (title or summary)
```

Claude writes the capability with the query builder. It uses `Book::with(...)->orderBy(...)`, a `where()` for each
filter given, `search()` for words, and `paginate(20, $input['page'] ?? 1)` with `'page' => 'integer'` in `$rules`.

**Check** these points before you say OK:
+ no SQL string is built from an input, and no query runs inside a loop;
+ every input `handle()` reads is in `$rules` (`page` too);
+ `update()` and `delete()` of a query have a `where()`;
+ `php caligrafer.php call list_books search=shadow` returns the right rows.

## By hand

Run the commands in the Docker container with `docker compose exec dev-box php caligrafer.php ...`. Without Docker,
drop `docker compose exec dev-box`.

1. **Create the capability.** Run this command.
    ```bash
    docker compose exec dev-box php caligrafer.php service Bookshelf/ListBooks --scope books:read --read-only
    ```
2. **Write the query.** Make `application/services/Bookshelf/ListBooks.php` read as follows.
    ```php
    <?php

    use Caligrafy\Capability;
    use Caligrafy\Context;
    use Caligrafy\Service;

    #[Capability(
        name: 'list_books',
        description: 'Lists the books of the Bookshelf catalog, sorted by title, 20 per page, each with its author and its tags. Filters: author_id, search (words of the title or the summary). Returns data (the books), total, page, per_page and pages.',
        scope: 'books:read',
        readOnly: true,
        public: true
    )]
    class ListBooks extends Service
    {
        public $rules = array(
            'author_id' => 'integer',
            'search' => 'max_len,100',
            'page' => 'integer'
        );

        public $descriptions = array(
            'author_id' => 'Optional: only the books of this author',
            'search' => 'Optional: words to find in the title or the summary',
            'page' => 'Optional: the page, 1 by default (20 books per page)'
        );

        public function handle(array $input, Context $context)
        {
            $query = Book::with('author', array('tags' => array('pivot' => true)))->orderBy('title');
            if (!empty($input['author_id'])) {
                $query->where('author_id', $input['author_id']);
            }
            if (!empty($input['search'])) {
                $query->search(array('title', 'summary'), $input['search']);
            }
            return $query->paginate(20, $input['page'] ?? 1);
        }
    }
    ```
    A query built step by step changes as you call it, so `$query->where(...)` adds to `$query`.
3. **Run it.**
    ```bash
    docker compose exec dev-box php caligrafer.php call list_books search=shadow
    ```
    The command returns one page. `"data"` holds *A Wizard of Earthsea* with its `author` and its `tags`, followed by
    `"total": 1, "page": 1, "per_page": 20, "pages": 1`. With `author_id=2` the page holds *Kindred* and *Parable of
    the Sower* (`"total": 2`). With `author_id=abc` the answer is
    `"author_id": "The Author Id field must be a number without a decimal"`.

You write one capability, and the page, the REST API, the Vue app and agents all get the same filtered, paged list
([Build once](https://github.com/caligrafy/caligrafy-quill/wiki/11.-Build-Once:-Services,-Capabilities-and-MCP#web)).

**Check** these points:
+ `call list_books search=shadow` gives `"total": 1`;
+ `call list_books search=50%` gives `"total": 0`, because `%` is a character to find and not a wildcard;
+ `call list_books page=2` gives `"data": []` with `"page": 2` (there are fewer than 21 books).

## Reference: building a query

```php
Book::where('author_id', 1)->get();                               // author_id = 1
Book::where('published_year', '<', 1975)->where('author_id', 1)->get();   // AND
Book::where('published_year', '<', 1970)->orWhere('author_id', 3)->get(); // OR
Book::where(['author_id' => 1, 'published_year' => 1968])->get(); // several equalities, in parentheses
Book::where(function ($q) {                                       // a group in parentheses
    $q->where('published_year', '<', 1970)->orWhere('author_id', 3);
})->where('summary', '!=', null)->get();

Book::whereIn('id', [1, 2, 3])->get();                            // whereNotIn too
Book::whereNull('summary')->get();                                // whereNotNull too
Book::whereBetween('published_year', [1960, 1980])->get();        // both ends included
Book::query()->search(['title', 'summary'], $words)->get();       // title or summary contains the words
Book::query()->latest()->limit(5)->offset(5)->get();              // newest first (created_at); oldest() the other way
Book::query()->select('id', 'title as name')->arrays()->get();    // two columns, renamed
```

This table shows the SQL they write. `toSql()` and `getBindings()` show it without running it.

| Query | SQL | Bindings |
|---|---|---|
| `Book::where(['author_id' => 1, 'published_year' => 1968])` | ``SELECT * FROM `books` WHERE (`author_id` = ? AND `published_year` = ?)`` | `[1, 1968]` |
| the group above | ``... WHERE (`published_year` < ? OR `author_id` = ?) AND `summary` IS NOT NULL`` | `[1970, 3]` |
| `Book::whereIn('id', [1, 2, 3])->whereNull('summary')->whereBetween('published_year', [1960, 1980])` | ``... WHERE `id` IN (?, ?, ?) AND `summary` IS NULL AND `published_year` BETWEEN ? AND ?`` | `[1, 2, 3, 1960, 1980]` |
| `Book::query()->search(['title', 'summary'], 'shadow 50%')` | ``... WHERE (`title` LIKE ? OR `summary` LIKE ?)`` | `['%shadow 50\%%', '%shadow 50\%%']` |
| `Book::query()->latest()->limit(5)->offset(5)` | ``SELECT * FROM `books` ORDER BY `created_at` DESC LIMIT 5 OFFSET 5`` | `[]` |
| `Book::query()->select('id', 'title as name')` | ``SELECT `id`, `title` AS `name` FROM `books` `` | `[]` |

| Call | Meaning |
|---|---|
| `where($column, $value)` | `=`, and `where($column, null)` is `IS NULL` |
| `where($column, $operator, $value)` | operators `=`, `!=`, `<>`, `<`, `>`, `<=`, `>=`, `like`, `not like`, and `where($column, '!=', null)` is `IS NOT NULL` |
| `where([$column => $value, ...])`, `where(function ($q) {...})` | equalities joined by `AND`, or a group, both in parentheses |
| `orWhere(...)` | the same forms, joined by `OR` |
| `whereIn($column, $list)`, `whereNotIn($column, $list)` | with an empty list, `whereIn` matches no row and `whereNotIn` adds no condition |
| `whereNull($column)`, `whereNotNull($column)`, `whereBetween($column, [$from, $to])` | |
| `search($columns, $words)` | `(c1 LIKE ? OR c2 LIKE ?)` with `%words%` bound, `%` and `_` in the words escaped, and no condition for empty words |
| `orderBy($column, 'asc' or 'desc')`, `latest($column = 'created_at')`, `oldest($column = 'created_at')` | |
| `limit($n)`, `offset($n)` | whole numbers >= 0 |
| `select(...$columns)` | `'id'`, `'books.*'`, `'title as name'`, or one array |
| `arrays()` | rows stay arrays (undoes the models of `Book::query()`) |
| `input($array)` | where `paginate()` reads `page` instead of the query string |
| `with(...)`, `withCount(...)` | related rows and counts, in [Relationships](https://github.com/caligrafy/caligrafy-quill/wiki/5.-Relationships) |

**Names are checked, values are bound.** A table or column name must be letters, digits and `_`, or `table.column`.
Anything else is refused before any SQL runs, with `[ERROR 2001] Invalid table or column name 'name; DROP': letters, digits
and _ only, with one optional prefix (table.column)`. Another operator gives `[ERROR 2001] Operator not allowed: use
=, !=, <>, <, >, <=, >=, like or not like`. A boolean is bound as `0`/`1` and a `DateTime` as `Y-m-d H:i:s`. An array
value is refused, so use `whereIn` instead.

**Selected columns and models.** A model has every property its class declares, so
`Book::query()->select('id', 'title')->get()` gives `Book` models whose other columns are `null` (and a capability
returns them, `null`s included). For only the columns you selected (a CSV export, a small list), add `arrays()`.
`Book::query()->select('id', 'title')->arrays()->get()` gives `[['id' => 1, 'title' => 'A Wizard of Earthsea'], ...]`,
as `Database::table('books')->select('id', 'title')->get()` does.

## Reference: getting the rows

| To get | Call | Returns |
|---|---|---|
| every row | `get()` | a list (empty when none) |
| the first row | `first()` | one row, or `null` |
| one row by id | `find(3)`, `find($value, 'isbn')` | one row, or `null` |
| one value | `value('title')` | `'Kindred'`, or `null` |
| one column | `pluck('title')`, `pluck('title', 'id')` | `['A Wizard of Earthsea', ...]`, `[1 => 'A Wizard of Earthsea', ...]` |
| how many | `count()` | a number (order and limit ignored) |
| whether any | `exists()` | `true` or `false` |
| a page | `paginate(20, $page)` | `['data', 'total', 'page', 'per_page', 'pages']` |
| many rows, in parts | `chunk(500, function ($rows, $part) { ... })` | `true`, or `false` when the function returned `false` |

`pluck()` also takes a count of `withCount()` or a relation of `with()`, so
`Author::withCount('books')->pluck('books_count', 'name')` gives `['Ursula K. Le Guin' => 2, ...]`. `chunk()` reads in
`id` order unless the query has an order.

### Paging

```php
$page = Book::query()->orderBy('title')->paginate(2, 2);
// ['data' => [Kindred, Parable of the Sower], 'total' => 5, 'page' => 2, 'per_page' => 2, 'pages' => 3]
```

+ Without a page number, `paginate()` reads `page` from the query string (`?page=2`). In a capability, pass the page
  of its input, as in the steps above, because REST, an agent or the command line have no query string.
+ A page number that is not a whole number >= 1 is page 1. A page past the last one gives `'data' => []` (and runs
  no second query). `pages` is at least 1.

### Related rows with `with()` and the N+1 problem

Listing 50 books and then reading each one's author runs 51 queries, which is called the N+1 problem. `with()` runs two
queries, one for the books and one for all their authors (`WHERE id IN (...)`).

```php
$books   = Book::with('author', ['tags' => ['pivot' => true]])->get();   // author: a row or null; tags: a list
$authors = Author::withCount('books')->get();                            // books_count on each
$loan    = Database::table('loans')->with('book.author')->first();       // the loan, its book, the book's author
```

The names, the conventions and the settings are on
[Relationships](https://github.com/caligrafy/caligrafy-quill/wiki/5.-Relationships).

**The N+1 warning.** While you develop (`APP_ENV` other than `production`), Caligrafy writes one line in the PHP error
log when the same query runs 10 times in one request.

```text
[Caligrafy] Probable N+1 query: the same SELECT ran 10 times in this request (select * from `books` where `id` = ? limit ?), from <the file>:<the line>. Load the rows once with with(): Database::table('books')->with('author')->get() or Book::with('author')->get().
```

Add a `with()` where it says. Production does not count.

## Reference: writing rows

```php
$id = Database::table('tags')->insert(['name' => 'poetry']);                    // the new id, as a string: "4"
Database::table('tags')->insert([['name' => 'essay'], ['name' => 'travel']]);   // several rows, one statement

Database::table('tags')->where('id', $id)->update(['name' => 'poems']);         // 1: the rows changed
Book::where('id', 1)->increment('published_year');                              // also decrement('stock', 2)
Database::table('tags')->whereIn('name', ['essay', 'travel', 'poems'])->delete(); // 3: the rows deleted
```

+ `insert()` takes one row, or a list of rows that all have the same columns. Arrays and objects are written as JSON,
  and booleans as `0`/`1`.
+ `update()`, `delete()`, `increment()` and `decrement()` need a `where...()`. Without one they refuse to run, so a
  missing condition never empties a table. The refusal reads:
  `delete() needs a where(): ->where('id', $id)->delete(...). For every row of the table, write the SQL with Database::execute()`.
  `increment('stock', 5, ['restocked_at' => date('Y-m-d H:i:s')])` sets other columns at the same time.

### Transactions

```php
$id = Database::transaction(function () use ($input) {
    // the book changes hands: close its open loan, then open the new one
    Database::table('loans')->where('book_id', $input['book_id'])->whereNull('returned_at')->update(['returned_at' => date('Y-m-d H:i:s')]);
    return Database::table('loans')->insert(['book_id' => $input['book_id'], 'borrower' => $input['borrower'], 'due_on' => $input['due_on']]);
});
```

All of it is saved, or none of it. An exception rolls everything back and is thrown again. Otherwise
`transaction()` returns what the function returns. A transaction inside another one (or inside a test, which runs in
a transaction) is part of the outer one, so catching its exception inside the outer one does not undo its rows. MySQL
saves a `CREATE` or an `ALTER` at once, which ends a transaction early, so keep table changes in
[migrations](https://github.com/caligrafy/caligrafy-quill/wiki/Migrations).

## Under the hood: when to keep SQL

The builder writes one table's `SELECT` (with its relations), `INSERT`, `UPDATE` and `DELETE`. Keep SQL, with `?`
placeholders, for joins with `GROUP BY`, subqueries, database functions and changes to every row of a table.

```php
$rows = Database::execute('SELECT author_id, MAX(published_year) AS latest FROM books GROUP BY author_id HAVING latest > ?', [1970]);
// [['author_id' => 2, 'latest' => 1993], ['author_id' => 3, 'latest' => 1972]]
```

The model's own methods from before 2.19 keep working too. They are `(new Book('books'))->create($input)`,
`->update($changes, $id)`, `->delete($id)` and `$book->save()`
([Models: other ways](https://github.com/caligrafy/caligrafy-quill/wiki/4.-Models#querybuilder)). New code writes with
`Book::insert()`, `Book::where('id', $id)->update()` and `->delete()`.

`Query::useExecutor($object)` sends the builder's queries to another object with `execute($sql, $bindings)`, such as a
test double. `Query::useExecutor(null)` goes back to the database.

## Common mistakes

+ **`Book::find()` with a `find()` of your own in the model** (G122) fails. Leave yours out, or write `Book::query()->find(3)`.
+ **A table the class name does not give** (G123). `BookReview` reads `bookreviews`, so declare
  `protected static $tableName = 'book_reviews';`.
+ **`Book::search(...)`** is not forwarded, so write `Book::query()->search(...)`. The model's own
  `(new Book('books'))->search('title', '%x%')` takes `%` as a wildcard, and the builder's `search()` does not (G126).
+ **`paginate(20)` in a capability** reads the query string, which REST, agents and the command line do not send.
  Write `paginate(20, $input['page'] ?? 1)` with `'page' => 'integer'` in `$rules`.
+ **`update()` without `where()`** (G125) is refused. `whereNotIn('id', [])` and `search($columns, '')` add no
  condition, so they do not count as one.
+ **Selected columns with models.** The other properties come back `null`, so add `arrays()`.
+ **The N+1 warning in a worker** (G127). `APP_ENV` is read once per process, so a long worker counts across jobs.
  Call `Query::watch(null)` between jobs.

## Related pages

+ [Relationships](https://github.com/caligrafy/caligrafy-quill/wiki/5.-Relationships) covers `with()`, `withCount()` and pivots.
+ [Models](https://github.com/caligrafy/caligrafy-quill/wiki/4.-Models) covers the tables and the models.
+ [Build once](https://github.com/caligrafy/caligrafy-quill/wiki/11.-Build-Once:-Services,-Capabilities-and-MCP) serves capabilities on every channel.
+ [Declarative routes](https://github.com/caligrafy/caligrafy-quill/wiki/Declarative-Routes#download) export a list as a CSV file.
