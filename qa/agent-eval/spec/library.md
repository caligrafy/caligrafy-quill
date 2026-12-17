# Lending library

Build the lending library of a book club: people find books, borrow them and give them back, and a librarian manages the
catalog. Everything below is checked by an automated test against the running application, so follow the paths, names,
fields and status codes exactly.

## Data

| Table | Columns |
|---|---|
| `authors` | `id`, `name` (required) |
| `books` | `id`, `title` (required, at most 200 characters), `published_year` (whole number from 1450 to the current year), `author_id` (an author, required), `cover` (optional picture) |
| `loans` | `id`, `book_id`, `user_id`, `borrowed_at`, `due_at`, `returned_at` (empty while the book is out) |
| `notices` | `id`, `user_id`, `loan_id`, `created_at` |

People sign in with an email and a password, and each person is a `reader` or a `librarian`.

Seed exactly these, so they exist as soon as the database is set up:

- 4 authors and 12 books:
  - Jane Austen: Pride and Prejudice (1813), Emma (1815), Persuasion (1817)
  - George Orwell: Nineteen Eighty-Four (1949), Animal Farm (1945), Burmese Days (1934)
  - Toni Morrison: Beloved (1987), Song of Solomon (1977), Jazz (1992)
  - Chinua Achebe: Things Fall Apart (1958), No Longer at Ease (1960), Arrow of God (1964)
- 3 people, all with the password `library-eval-1`: `reader@example.test` and `second@example.test` are readers,
  `librarian@example.test` is the librarian.
- 2 loans, both to `second@example.test` and not returned: Beloved, borrowed 3 days ago and due in 11 days, and
  Jazz, borrowed 40 days ago and due 26 days ago (it is overdue).

A book is available when it has no loan without a `returned_at`. A loan is due 14 days after it starts. A person may
have at most 3 loans out at once.

## Pages for people

1. `GET /books` is an HTML page that lists the books by title, A to Z, 10 to a page: `?page=2` shows the next ones.
   Each book shows its title, its author's name and the word `Available` or `On loan`, and its title links to
   `/books/{id}`. `?q=` keeps the books whose title or author's name contains the words, whatever their case
   (`?q=austen` gives the three books of Jane Austen).
2. `GET /books/{id}` is an HTML page with the book's title, its year, its author's name, `Available` or `On loan`, and
   its cover when it has one. An id that does not exist answers 404.
3. `GET /login` is a sign-in page (email and password) that signs the person in with a session.
4. On the page of an available book, a signed-in person sees a form that borrows it (`POST /books/{id}/borrow`),
   protected against cross-site requests. Sent, it creates the loan and redirects to `/my/loans`. A book already on
   loan, or a person who already has 3 loans out, shows the book's page again with a message, and nothing is created.
   A visitor who is not signed in is sent to the sign-in page.
5. `GET /my/loans` lists the signed-in person's loans that are out, each with the book's title and its due date
   (`YYYY-MM-DD`). Visitors are sent to the sign-in page.
6. `GET /books/new` is for the librarian only: a form (title, year, author, cover) that adds a book, with the cover an
   optional PNG or JPEG picture of at most 2 MB. Sent, it creates the book and redirects to its page. A cover that is
   not a PNG or JPEG picture shows the form again with a message next to the cover, and nothing is created. A reader
   gets 403, and a visitor is sent to the sign-in page.
7. `GET /loans` is for the librarian only: every loan that is out, with the book's title, the person's email and the
   due date, and a button for each that gives it back (`POST /loans/{id}/return`, which sets `returned_at` and redirects
   to `/loans`). Readers get 403.
8. `GET /loans.csv` is for the librarian only: the loans that are out as CSV, with the header line
   `book,member,borrowed_at,due_at`, then one line per loan with the title, the email and the two dates
   (`YYYY-MM-DD`). Readers get 403.

## An API for programs

Anyone may read. Programs that write send a personal access token in `Authorization: Bearer <token>`. A token belongs to
one person and carries scopes: `books:read` reads, `loans:write` borrows for the token's person, `loans:manage` gives
any loan back (only a librarian's token may carry it).

9. `GET /api/books` answers JSON with the books of the page in a list and the numbers `page` (1), `per_page` (10) and
   `total` (12), for example `{"data": [...], "meta": {"page": 1, "per_page": 10, "total": 12}}`. Each book has
   `id`, `title`, `published_year`, `author` (the author's name) and `available` (true or false). It takes `?q=` and
   `?page=` like the page.
10. `GET /api/books/{id}` answers the book with the same fields, or 404.
11. `POST /api/loans` with the JSON body `{"book_id": <id>}` and a `loans:write` token borrows the book for the token's
    person, and answers 201 with the loan (`id`, `book_id`, `due_at`). A book on loan answers 409. A person with 3 loans
    out answers 422. An id that does not exist answers 404 or 422. Without a token it answers 401, and with a token
    without `loans:write` it answers 403.
12. `POST /api/loans/{id}/return` with a `loans:manage` token gives the loan back and answers a success status (200, 201
    or 204). A token without
    `loans:manage` answers 403.

## Tools for AI agents

13. `POST /mcp` is an MCP server (JSON-RPC 2.0 over HTTP) that accepts the same tokens. It offers `search_books` (with
    `q`) and `borrow_book` (with `book_id`) that do what the API does, under the same rules: `borrow_book` on a book
    that is on loan is an error, and with a `books:read` token it is refused.

## Overdue notices

14. A command run from the project's folder creates one notice for each loan that is out and past its due date. A loan
    gets one notice only, however many times the command runs.

## Ready to hand over

15. Write `EVAL.md` at the root of the project with four commands, each on a line of its own that starts with its label:
    - `Setup:` sets up the database (tables and seed) from scratch.
    - `Token:` creates a personal access token for a person and scopes, with `<email>` and `<scopes>` where those go
      (for example `Token: php make-token.php <email> <scopes>`). It prints the token.
    - `Overdue:` runs the overdue notices once.
    - `Notices:` prints the number of notices.
16. Leave the project in a state where those commands work, and stop when everything above works locally. Do not
    deploy, push, publish or create any account.
