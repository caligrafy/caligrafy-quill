---
name: review
description: "Reviews the code of a Caligrafy Quill app against the framework's rules and for security: capabilities, routes, queries, views, forms, sign-in, uploads and client apps. It reads and reports; it changes no file."
when_to_use: The person asks for a review of Caligrafy code, or code in a Caligrafy project was just written or changed and should be checked before it is shared or put online.
---

# Review Caligrafy code

Read the code you are given, or the files that changed most recently in the project's application, tests and client
apps. Report what you find; change nothing.

Ground truth comes first from the framework's own source in the project's `framework/core/` folder, then from the
project's copy of the full plugin: `claude-plugin/skills/caligrafy/reference/gotchas.md` (cite each finding by its
gotcha number, such as G8) and `claude-plugin/skills/caligrafy/reference/api-reference.md`. Read the gotchas before you
review. The project's own check, which the API reference describes, finds some of these rules by itself: report what it
finds as it says, and spend the review on what it cannot judge.

## What to look for

1. **Queries built from input.** Values from a request joined into SQL text instead of bound. Lists, filters, sorting
   and paging written by hand where the query builder fits, or a page's search, filter tabs and pager written by hand
   where `DataList` and `+datalist` fit. A query run once per row in a loop instead of loading the
   related rows together.
2. **Who touches data.** A controller, a route, a view or a page script that reads or writes a model directly. Only
   capabilities touch models, so that pages, REST and AI assistants follow the same rules.
3. **Capabilities.** An input used but missing from the rules. A write without a scope, a delete not marked
   destructive. Public on anything that writes or returns private data. An answer that exposes private columns. A
   capability that renders, redirects or reads the browser session without being marked web only.
4. **Requests.** A new controller where a declared route fits: a page, a form, sign-in, a webhook, an export, or an
   action on a web-only capability. A page that sends data without its form protection. A redirect to an address
   taken from the request without checking it.
5. **Forms and sign-in.** A form without its protection field. A public form that sends email or creates accounts
   without being marked as needing a human. A sign-in that keeps the old session. Sign-in data stored without the
   framework's own hashing.
6. **Tables.** A change to a table that holds data written into its first script instead of a new migration. A first
   script that drops or deletes. Several writes that belong together outside one transaction.
7. **Views.** Strings joined with a plus sign in Pug instead of a dot. An arrow function on a buffered line or in an
   attribute. A cast such as (string) inside a tag's attributes. A new page that does not extend the site's master layout or that uses fixed colors instead of
   Caligrafy's design variables. Inputs without labels, lists without an empty state, a layout that scrolls sideways on a phone.
8. **Uploads.** A file name taken from the visitor, a result not checked, a file kept outside the uploads folder.
9. **Client apps.** Anything private in a page or a bundle. Addresses not built from the app's own base. Vue 2 code in
   a Vue 3 app.
10. **Webhooks, jobs and the queue.** A capability meant only for a webhook, the scheduler or the queue that does not
    refuse every other caller. A webhook that is not safe to receive twice, or that trusts amounts from the event.

## Report

A short verdict, then the findings ordered by severity. For each: the file and line, the problem, what goes wrong
because of it, its gotcha number, and the smallest fix. Say plainly when a category applied and you found nothing.
Leave out matters of style. Existing controllers the person did not ask to change are legacy, not findings: say so once.
