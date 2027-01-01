---
name: caligrafy
description: "Knowledge of Caligrafy Quill, the AI-native PHP framework that turns an idea into a complete app for the web, phones and tablets. Each feature is written once as a capability, and the framework serves it to web pages, forms, a REST API, Vue client apps, iOS and Android apps, AI assistants over MCP and Snap Cards. Covers how a project is laid out, the rules every Caligrafy project follows, how requests are declared, how data is read and written, and how views are written."
when_to_use: The person mentions Caligrafy or Quill, the folder holds a Caligrafy project (a framework folder with core in it, or application/config/routing/web.php), or the person asks for routes, capabilities, pages, forms, a REST API, MCP tools, phone apps, Snap Cards or the assistant in a Caligrafy project.
---

# Caligrafy Quill

Caligrafy Quill is an open-source framework (MIT) that bridges the server and the client. It runs on PHP 8.3 or later
with MySQL, renders its pages with Pug views, and builds its client apps with Vue 3. Its promise is "Describe it.
Approve it. Ship it.": a person describes an app, approves a plan, and Claude builds the complete app with Caligrafy and
puts it online.

The idea at its heart is to build each feature once. A feature is a capability: one PHP class in
`application/services/` that declares its inputs and their rules, its scope, and whether it only reads, writes or
deletes. The framework then serves that same capability to web pages, forms, a REST API, a generated JavaScript client
for Vue apps, the iOS and Android apps of the project, AI assistants over MCP, and Snap Cards. Because every channel calls
the same capability, every channel follows the same rules.

## How a project is laid out

- `application/services/`: the capabilities, grouped in folders. Only capabilities read and write data.
- `application/models/`: one model per table, and the first script of each table.
- `application/migrations/`: every change to a table that already holds data.
- `application/config/routing/web.php`: every request the app answers, declared one per line.
- `application/views/`: the Pug views of the pages.
- `application/config/schedule.php`: the jobs that run on a timer, and the worker of background jobs.
- `public/<app>/`: the client apps, such as a Vue app or the phone app.
- `tests/`: the project's tests, one file per folder of capabilities.
- `framework/`: the framework itself. Change it only when the person asks.

## The rules every project follows

1. Only capabilities touch models. Pages, forms, client apps and AI assistants reach data through a capability, never
   through a model or a query of their own.
2. Every request is declared in the routing file. A page with data from capabilities is a page route; a form that
   calls one capability is a form route; sign-in, sign-out and sign-up come from the auth routes; a service's events
   arrive through a webhook route; an export is an export route; REST is a capability route; AI assistants reach the
   app through the MCP route, and since 2.43.0 its answers show as Snap cards in their chats, in their own look, unless
   the route turns cards off, and in an app with accounts people connect those assistants with their own sign-in; cards and the assistant come from the snap route; the phone apps sign in through the mobile
   route. Whatever a page or a form cannot say goes through an action route on a capability marked web only. A new
   controller is never needed, and existing controllers keep working.
3. A capability declares every input it reads in its rules, returns plain data, and refuses with a service error. It
   never renders, redirects, prints or reads the browser session. The one exception is a capability marked web only,
   which alone may read the session and sign people in.
4. Data is read with the query builder: a model's where, its sorting and its paging, with related rows loaded together
   in one query per relation instead of one query per row. Values from a request are always bound, never joined into
   SQL text. Several writes that belong together go in one transaction. A page that lists records which can pass 20
   returns its list from `DataList::of` and shows it with the `+datalist` mixin: a search, quick filters with their
   counts and pages of 20, nothing written by hand.
5. A change to a table that already holds data is a new migration. The first script of a table only ever creates it if
   it does not exist, and never drops or deletes.
6. Pug views in Caligrafy are compiled to PHP, so strings join with a dot, never with a plus sign. Buffered lines and
   attributes never hold an arrow function: such code goes on its own line. A tag's attributes never hold a cast such as
   (string) or (int) either, which stops the view from compiling: call strval() or intval() there instead.
7. Nothing private goes into a page, a client bundle or a capability's answer. Pages call capabilities with the
   person's own session, and programs use the access the person grants them on the site.
8. Optional features (payments, AI, web push, passkeys, the assistant, the async server) are added to the project
   once, as the API reference says, before their code is written.
9. Text people read goes through the translation helper when the app speaks several languages.
10. A public form that sends email or creates accounts is marked as needing a human, so bots cannot use it to email
    strangers.

## Pages and the look

A new page extends the site's master layout and uses Caligrafy's own classes: a title band, bands with an inner
column, a grid of fields, rows with their actions, an empty state, and a field error under each field. Colors come
from Caligrafy's design variables rather than fixed values. Every form that a script sends still says it posts, so it never falls
back to a get with its fields in the address.

## Where the exact details are

Every Caligrafy project carries the full version of this plugin in its `claude-plugin/` folder. Before writing code in
a project, read these there:

- `claude-plugin/skills/caligrafy/reference/api-reference.md`: every signature, checked against the source.
- `claude-plugin/skills/caligrafy/reference/gotchas.md`: the verified pitfalls, each with the file that proves it.
- `claude-plugin/skills/caligrafy/reference/ui-guidelines.md`: how every page and client app looks.

The full plugin's own skills build features, resources, client apps, phone apps and the assistant, prepare the
server and the database, and put the app online. Inside a project, Claude Code loads that full plugin by itself.

After writing code in a project, use the project's own check, which the API reference describes: it reads the code
for the rules above and names each place that breaks one, with its fix. Then use the project's tests.

## When the folder holds no project yet

Explain what Caligrafy is in a few sentences, and offer the plan skill of this plugin to turn the person's idea into a
plan right away. To build it, the person starts a project as the Quickstart with Claude on the Caligrafy wiki explains.
Inside that project, Claude Code builds the plan with the project's own plugin.

This plugin only gives knowledge and guidance: its skills never run anything, read anything from a server or change a file by
themselves.
