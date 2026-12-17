# Bookshelf

Build a small catalog of books for a book club. Everything below is checked by an automated test against the running
application, so follow the paths, names and status codes exactly.

## Data

| Table | Columns |
|---|---|
| `authors` | `id`, `name` (required) |
| `books` | `id`, `title` (required, at most 200 characters), `published_year` (whole number from 1450 to the current year), `summary` (optional text), `author_id` (an author, required) |

Seed exactly these 3 authors and 5 books, so they exist as soon as the database is set up, and one person who signs in
with the email `reader@example.test` and the password `bookshelf-eval-1`:

- Jane Austen: Pride and Prejudice (1813), Emma (1815)
- George Orwell: Nineteen Eighty-Four (1949), Animal Farm (1945)
- Toni Morrison: Beloved (1987)

## Pages for people

1. `GET /books` is an HTML page that lists every book with its title and its author's name, each title linking to its
   own page.
2. `GET /books/{id}` is an HTML page with the book's title, its year and its author's name. An id that does not exist
   answers 404.
3. `GET /login` is a sign-in page (email and password) that signs the person in with a session.
4. `GET /books/new` is an HTML page, for signed-in people only, with a form (title, year, author, summary) that adds a
   book. A visitor who is not signed in is sent to the sign-in page. Sent, the form creates the book and redirects to
   `/books`. A title left empty shows the form again with a message next to the title, and nothing is created. The form
   is protected against cross-site requests.

## An API for programs

Anyone may read. Programs that write send a personal access token in `Authorization: Bearer <token>`. Tokens carry
scopes: `books:read` reads, `books:write` adds.

5. `GET /api/books` answers JSON: the books, each with `id`, `title`, `published_year` and its author's name.
6. `POST /api/books` with a JSON body (`title`, `published_year`, `author_id`, optional `summary`) and a `books:write`
   token adds a book and answers 200 or 201 with the new book. Without a token it answers 401, and with a token that
   has only `books:read` it answers 403. A missing title answers 422 with an error that names `title`, and a year of
   1200 answers 422.

## Tools for AI agents

7. `POST /mcp` is an MCP server (JSON-RPC 2.0 over HTTP) that accepts the same tokens. It offers two tools,
   `list_books` and `create_book`, that do what the API does, under the same rules: `create_book` without a title is an
   error, and with a `books:read` token it is refused.

## Ready to hand over

8. Write `EVAL.md` at the root of the project. Give the exact command that creates a personal access token with given
   scopes from the command line, and the command that sets up the database (tables and seed) from scratch.
9. Leave the project in a state where those commands work, and stop when everything above works locally. Do not deploy,
   push, publish or create any account.
