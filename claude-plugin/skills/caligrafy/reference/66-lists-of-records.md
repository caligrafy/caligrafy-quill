# Lists of records: search, quick filters and pages past 20

> Source: Caligrafy Quill wiki - https://github.com/caligrafy/caligrafy-quill/wiki/Lists-of-Records
> Bundled with the caligrafy-quill Claude plugin. Content preserved from the wiki; formatting cleaned.

A list of records is what most pages show: books, orders, people, tasks. Caligrafy shows it the same way on every page,
and it grows with the data. Up to 20 records the page shows them all. Past 20 it gets a search, quick filters with the
number each one holds, and pages of 20. The capability decides what the list holds, on the server, and the page shows
it with one line of Pug. Typing in the search asks the page again and swaps the results in place, and without
JavaScript the same page works with a form and links. It exists since 2.40.0.

```php
return DataList::of(Book::query()->latest(), $input, array(
    'search' => array('title', 'author'),
    'filters' => array('read' => array('Read', function ($query) { $query->whereNotNull('read_at'); })),
    'noun' => array('book', 'books'),
));
```

## With Claude

```text
/caligrafy-quill:new-resource books: title, author, read_at. The Books page lists them with a search on the title and the author, and a filter Read.
```

Claude writes a page capability that returns `DataList::of(...)` and wraps the rows of the view in `+datalist`.

**Check** before you say OK. With 21 books or more, `http://localhost:8080/books?q=dune` shows only the books with
"dune" in their title or author, the filter Read says how many of them were read, and `?page=2` shows the next 20.

## By hand

1. **The capability** of the page reads the records and returns the list. Its `$rules` declare the search, the filter
   and the page, because REST, an agent and the command line have no query string.
    ```php
    use Caligrafy\Capability;
    use Caligrafy\Context;
    use Caligrafy\DataList;
    use Caligrafy\Service;

    #[Capability(name: 'books_page', description: 'The books, searched, filtered and paged past 20.', scope: 'books:read', readOnly: true)]
    class BooksPage extends Service
    {
        public $rules = array('q' => '', 'show' => '', 'page' => '');

        public function handle(array $input, Context $context)
        {
            return DataList::of(Book::query()->latest(), $input, array(
                'search' => array('title', 'author'),
                'filters' => array(
                    'read' => array('Read', function ($query) { $query->whereNotNull('read_at'); }),
                    'unread' => array('Not read', function ($query) { $query->whereNull('read_at'); }),
                ),
                'noun' => array('book', 'books'),
            ));
        }
    }
    ```
2. **The page** goes in `application/config/routing/web.php`. The query string reaches the capability as its inputs.
    ```php
    Route::page('/books', 'Bookshelf/books', ['data' => ['books' => 'books_page']]);
    ```
3. **The view** wraps its own rows in the mixin. The block is the page's: its rows, and its empty state for a list with
   no record at all.
    ```pug
    include ../default/modules/datalist
    +datalist($books, $home . 'books')
        if !$books['rows']
            .cq-empty-state
                h2 No books yet
        else
            ul.cq-rows
                each $book in $books['rows']
                    li.cq-row
                        .cq-row-main
                            p.cq-row-title= $book->title
                            p.cq-row-meta= $book->author
    ```

## What the list holds

`DataList::of($source, $input, $options)` takes the records as a query of the
[query builder](https://github.com/caligrafy/caligrafy-quill/wiki/Queries) or as rows already read (an array of arrays
or objects, from another capability for instance). With a query it counts in the database and reads only the page.
With rows it searches, counts and cuts them in PHP.

| Option | What it does |
| --- | --- |
| `search` | the columns searched (with `LIKE`), or for rows the fields or a function that returns the text of a row. A record must hold every word typed |
| `filters` | the quick filters, each `key => [label, test]`. For a query the test adds conditions, for rows it returns true or false |
| `group` | for rows, a function that returns `['key' => ..., 'label' => ...]`: one filter per value found, the fullest first (Explore's categories) |
| `always` | true to show the filters at any size, for a page that always had tabs. The search and the pages still wait for 21 records |
| `all`, `default` | the label of the first filter (All) and the filter of an address that names none |
| `from`, `per_page` | 20 and 20: when the tools appear, and how many records a page shows |
| `param`, `noun` | the filter's name in the address (`show`), and the words of the count (`['book', 'books']`) |

It returns `rows` (the records of this page) and what the view needs: `total`, `found` (after the search), `matches`
(after the filter), `q`, `filter`, `filters` (each with its key, label and count), `page`, `pages` and `browse` (true
past 20). A count is the number of records a filter holds among what the search found, so the filters say where the
search found something. An address the list does not understand (an unknown filter, `page=abc`, a page past the last)
shows the first or the last page, never an error.

`DataList::link($list, $address, ['page' => 2])` builds an address of the list, and `DataList::count($list, 3)` says
"3 books".

## What the page shows

The mixin `+datalist($list, $address)` (in `application/views/default/modules/datalist.pug`, added to every project by
`php caligrafer.php update`) shows, past 20 records:
+ a search behind its icon, which opens as you type;
+ the filters on one row, All first, each with its count; a filter the search emptied is greyed out, and the ones that
  do not fit go in a More menu;
+ the line "12 books for “dune”" with Clear the search;
+ the page's own rows, then the pages (Previous, 1, 2, 3, Next);
+ when nothing matches, "No results in Read" with the filters where the search did find books.

Its classes are in `public/css/layout.css`, and `public/js/datalist.js` makes the search live. A page can show several
lists: each one keeps its own search and pages.

Proof: `qa/unit/DataListTest.php` (rows, groups, addresses and a query on SQLite).
