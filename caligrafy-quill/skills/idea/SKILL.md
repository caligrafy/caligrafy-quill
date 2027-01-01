---
name: idea
description: Describe it. Approve it. Ship it. - the user's idea turned into a complete app online, in one conversation and one confirmation - turn the user's idea into a plan, set up a Caligrafy Quill project, write the tables and capabilities once, serve them to a web page, a REST API, the JS client and AI agents (MCP), check every experience, then ship it to GitHub and https://<name>.caligrafy.com by itself (the ship skill). The user only approves in the browser. The Quickstart with Claude.
when_to_use: The user describes an application they want ("I want an app where...", "build me a ... app", "/caligrafy-quill:idea a reading list..."), asks Claude to build and deploy something from scratch with Caligrafy, or follows the Quickstart with Claude.
argument-hint: "<your idea, in a sentence or two>"
metadata:
  internal: true
---

# Describe it. Approve it. Ship it.

The user describes the idea, approves the plan once, and you build the complete app and ship it: say which of the
three steps you are in when you report progress.

Idea: `$ARGUMENTS` (if empty, ask the user to describe it in a sentence or two: who uses it, what they do with it).

This is the Quickstart with Claude: **describe it** (the idea becomes a plan), **approve it** (the user's OK, then you
build once and check every experience) and **ship it** (GitHub and Caligrafy Cloud), **without stopping** after the OK.
**Review first**: when the user's OK asks to review before shipping ("stop before putting it online"), build and
check it here, end with the report of step 5 and what changed since the plan, and wait: ship only when they say so
(then the ship skill). Their later changes follow the same three steps: a plan first, their OK, then build and check. Keep it **small and finished**: 1 to 3 tables, 4 to 12
capabilities, one page per main table. A working first version online beats a big plan. Read
[ui-guidelines.md](../caligrafy/reference/ui-guidelines.md) and the Tasks example
(`framework/settings/examples/tasks/`: its services, model, `views/Tasks/index.pug` and `public/js/tasks.js`):
**copy its patterns**, they are verified.

**Ask once: the plan** (step 1). Its OK covers everything after it: deleting the framework's `.git`, building,
committing, creating the private GitHub repository and pushing, creating the app on Caligrafy Cloud with its deploy
key, and deploying. Then never ask the user to run a command, copy a key or come back: you do it. What only they can
do happens in their browser, which you open for them (approving GitHub's and Caligrafy Cloud's codes, signing up and
confirming their email the first time). The only other question: before spending credits. Never ask for, print or
write a password, token or key.

Run every `php caligrafer.php` command where the project's server runs (step 2 finds out): in the Docker server,
`docker compose exec dev-box php caligrafer.php ...` (`-T` when the command reads no keyboard); on a local server
(MAMP, XAMPP, LAMP), `php caligrafer.php ...` in the project folder. Below, `caligrafer` means whichever applies.

## 1. The plan (the one confirmation)

Turn the idea into a short plan and show it as tables, then wait for the user's OK or changes. End it with what the
OK lets you do: "I'll then set up the project (it replaces the framework's git history with your app's), build and
check it, create the private repository `<owner>/<name>` on GitHub and put it online at `https://<name>.caligrafy.com`.
You'll only approve sign-ins in your browser; I'll ask before spending any credits."

| Part | Decide |
| --- | --- |
| Name | 3 to 30 lowercase letters, digits and dashes, starting with a letter: it becomes `https://<name>.caligrafy.com` |
| Tables | each table, its columns and types, links between tables (foreign keys) |
| Capabilities | `list_<things>`, `get_<thing>`, `create_<thing>`, `update_<thing>`, `delete_<thing>` per table, plus the actions the idea needs (`mark_read`, `rate_book`...); for each: what it does, read-only or destructive, its scope `<things>:read` / `<things>:write` |
| Who may do what | **Default: anyone can read, people who signed up change** (sign-in pages on; writes are not `public`). The other choice, everything `public` like the Tasks example, is for a demo only: say that online, anyone could change or delete the data |
| How people sign in | a username (letters and digits) by default; when the idea is for the public, or the user says so, their **email**, kept in the `username` column. Say which in the plan |
| Pages | one page per main table at `/<things>`: a form, the list with its actions, an empty state; `/` opens the main page. A list that can pass 20 records is a `DataList` (2.40.0+): past 20, a search, quick filters with counts and pages of 20 (G201) |
| Sample data | 3 to 6 rows so the app is not empty, online too |
| Slow work | only when the idea has work that is slow or may fail (an AI call, an email to many, a report): the capability the page calls pushes a **background job** (`Caligrafy\Queue::push`) on a second capability, and a `queue_work` job runs it |
| Optional features | since 2.26.0 each of these is added to the project once, before its code: `php caligrafer.php add payments` (Stripe), `add ai` (Agent with Groq), `add push` (web push), `add passkeys`, `add snap` (the assistant with Claude), `add facedetect`; commit `composer.json` and `composer.lock` (G166) |
| Languages | only when the idea is for people who speak several languages: `APP_LOCALES` (en,fr,ar...), the words in `application/lang/<code>.json`, `t('...')` in every view and `t(...)` in the refusals the capabilities throw; Arabic or Hebrew pages are right to left by themselves (2.28.0, reference/09.9.8-languages.md); say which languages in the plan |
| Assistant | only when the idea asks for one ("ask the app", "a home that shows what needs me", "an assistant"): Snap Cards and the assistant with `Route::snap()` (the `assistant` skill sets it up after the pages); say it needs an Anthropic API key to understand free text |
| On a timer, alerts | only when the idea asks for work with no page open ("every morning", "check every hour", "remind", "alert me when"): each **scheduled job** (its capability, `every` or `cron` and timezone) and each **notification** (who gets it, its title, push and/or email), plus a **Turn on alerts** button on the page that matters |

## 2. Start

- **First, see what this computer has**, without installing anything: `docker info` (Docker running), `php -v` (PHP
  8.3+), `pgrep -x httpd || pgrep -x apache2` (a local Apache: MAMP, XAMPP or LAMP), and `ls /Applications | grep -iE
  'docker|mamp|xampp'` on a Mac (installed but not started). Then:
  + **Docker runs**: use it (below). It needs nothing else on the computer.
  + **No Docker, but a local server runs with PHP 8.3+**: use it. The project must sit in that server's web folder
    (MAMP: `/Applications/MAMP/htdocs`, XAMPP: `htdocs`, LAMP: `/var/www/html`); if it does not, say so and offer
    to move the folder there before `.bin/caligrafer quickstart --local`. Its MySQL must run too.
    `quickstart` prints the app's address there (MAMP: `http://localhost:8888/<folder>/`): use it wherever this
    skill says `http://localhost:8080`.
  + **Installed but not started** (Docker Desktop or MAMP in Applications): ask the user to start it, in one line, and
    go on once `docker info` or the Apache check answers.
  + **Nothing**: say in plain words that Caligrafy needs a place to run the app on this computer, and offer the two
    ways: Docker Desktop (https://www.docker.com/products/docker-desktop/), which runs everything with no other
    setup, or MAMP (https://www.mamp.info), free and familiar to beginners. Open the page they choose; they install it
    themselves. Never install either one for them, and never go on without one.
- With Docker, check that ports 8080, 8077 and 3306 are free (`lsof -nP -iTCP:<port> -sTCP:LISTEN`);
  if one is taken (another project), use a `docker-compose.override.yml` with other host ports as the
  [server skill](../server/SKILL.md) says, and use those ports in every URL (2.24.0+ `quickstart` and `server start`
  print the ports Docker published; before 2.24.0 they printed `8080`, G78).
- **No Caligrafy here** (no `caligrafer.php` in the folder: the plugin was added from GitHub for the whole computer):
  get the framework first, then work inside it. In an empty folder, `git clone https://github.com/caligrafy/caligrafy-quill.git .`;
  otherwise into a new folder named after the app, `git clone https://github.com/caligrafy/caligrafy-quill.git <name>`,
  and run every later command there. The plan's OK covers it. Never clone into a folder that holds someone's files.
- If `application/` does not exist, set the project up: `.bin/caligrafer quickstart` (without `--example`). It asks to
  delete the framework's `.git`: answer yes (the plan's OK covers it; the app gets its own history). In a folder that
  is not a clone of the framework, never delete a `.git`. If the project is set up already, check it with
  `caligrafer doctor` and build inside it.
- Needs Caligrafy Quill 2.7.0+ (`php caligrafer.php version`) for step 7 without hand-offs (2.4.0+ deploys, with a
  pasted token).

## 3. Build once

For each table (parents first):
1. `application/models/<Folder>/create_db.sql`: the first version of the table, `CREATE TABLE IF NOT EXISTS`, `id` + `created_at` + `modified_at`
   like the Tasks example, foreign keys, InnoDB utf8mb4 (every later change is a migration, below). It runs again at every deploy when it changes: never
   `DROP`, `DELETE` or `TRUNCATE` (G68). Folders run in alphabetical order online: name them so that a parent's
   folder sorts before its children's, or put every table in one folder's script, parents first.
2. The model `application/models/<Folder>/<Thing>.php` (see the Tasks model).
3. Run it: `caligrafer sql application/models/<Folder>/create_db.sql`.

**Sample data**: `INSERT IGNORE` rows with explicit ids at the end of the `create_db.sql` that runs last (its folder
sorts last), so they exist online too and running it again changes nothing. Never put a password or a person's real
data in it.

**Capabilities**: one command per capability,
`caligrafer service <Folder>/<PascalName> --scope <scope> [--read-only]` (the scope
is required: without it the attribute gets `scope: ''`, G76), then fill it as `/caligrafy-quill:new-capability` says (a description written for an AI agent, `$rules` for every
input, bound queries, `ServiceError` refusals, `readOnly`, `destructive`, `public: true` only for reads anyone may do).
Reads use the query builder (2.19.0+, reference/53-queries.md): lists, filters, sorting and paging are
`<Thing>::where(...)->orderBy(...)->paginate(20, $input['page'] ?? 1)`, related rows `->with('<parent>')` (one query per
relation, never a query per row), several writes that belong together in `Database::transaction()`; never a `where`
string built from input. Writes use it too: `$id = <Thing>::insert($row); return <Thing>::find($id);`,
`<Thing>::where('id', $input['id'])->update($changes)`, `<Thing>::where('id', $input['id'])->delete()`. A read of a few
columns that REST, MCP or a CSV shows ends with `->arrays()` (models would add every other column as `null`, G138).
GUMP rules with several parameters take `;` (`word_count,min;10;max;500`, G139); a custom rule goes in
`application/rules/<name>.php`, never `config.php` (the CLI, the scheduler and the queue do not load it, G141).

**Sign-in** (unless everything is public): in `web.php` uncomment `Auth::authentication('User', 'users');` and, on
2.19.0+, add `Route::auth(['home' => '/<things>', 'human' => true]);` below it (`/login`, `/logout`, `/register`, `/notAuthorized`,
failed sign-ins limited, a new session id at sign-in; no controller; 2.36.0+ `'human' => true` refuses sign-ups that a
person did not send from the page, and `register.pug` needs `=human()` next to `=csrf()`, which the template has, G194), leaving the `AuthController` routes commented.
Before 2.19.0: uncomment the authentication routes (`/login`, `/logout`, `/notAuthorized`, `/register`, both `POST`s)
and make `/home` (where sign-in lands) the main page: `Route::page('/home', '<Folder>/index');` instead of
`AuthController@home`. Password reset and face sign-in are not in `Route::auth`: leave them out of the plan unless the
user asks (password reset is `Route::page` and `Route::form` on two capabilities, 09.1-authentication.md; face sign-in is
recipes-face-login.md, web-only capabilities with `Route::action`). A page only for visitors: `'visitorsOnly' => '/<things>'`;
a page that needs someone: `'signedIn' => true, 'comeBack' => true`, so that signing in comes back to it. A sign-up form
with more than `/register` gives: `Route::form` with `same`, `accepted`, `signsIn`. Run `application/models/Auth/create_db.sql`. Add to
the main page a line with *Sign in* / *Sign up* links for visitors and *Sign out* for signed-in people. Every page is a
`Route::page` (`/`, `/<things>`, `/home`): it gives the view `$authorized` and `$user` (G74); a closure that returns
`view()` does not. **Public forms that send email** (2.36.0+, G194): every capability a visitor reaches that sends email
or creates an account (password reset, a waitlist, an invitation, a contact form that answers) gets `human: true` in
its `#[Capability]`, `=human()` next to `=csrf()` in its form, and sends one email per address per hour with
`if (Caligrafy\Human::once('<capability>', $email, 3600)) { ... }`, answering the same either way. Otherwise bots post
it with strangers' addresses and the app mails them. A `human: true` capability refuses REST and MCP visitors (no page). By default the sign-up page accepts usernames of letters and digits only (no email
address, G75): say so next to the *Sign up* link. When the plan signs in with an email, follow
[09.1-authentication.md](../caligrafy/reference/09.1-authentication.md#emailsignin) before the first run of the Auth script: `username varchar(254)` in
`application/models/Auth/create_db.sql`, `'required|valid_email|max_len,254'` and `$filters` `'trim|lower_case'` in
`application/services/Users/CaligrafyRegisterUser.php` (and the rule of `CaligrafyUpdateUser.php`), the field labeled Email with `type='email'` but still
`name='username'` in `login.pug` and `register.pug`, and the `messages` of `Route::auth`. A capability that is not `public` is refused (401) to visitors: the page
shows its message in `.cq-error`.

**A token page** (so AI agents can use the app online, where there is no command line, G79): a capability
`create_my_token` in `application/services/Tokens/CreateMyToken.php`, for signed-in people only:
```php
#[Capability(name: 'create_my_token', description: 'Creates a personal access token of the signed-in person, for an AI agent or a program. It is shown once.', scope: 'tokens:write')]
class CreateMyToken extends Service
{
    public $rules = array('name' => 'required|max_len,100');
    public $filters = array('name' => 'trim');
    public $descriptions = array('name' => 'What it is for, for example "Claude"');

    public function handle(array $input, Context $context)
    {
        if ($context->token !== null || !$context->user) {
            throw ServiceError::forbidden('Create tokens on the site, signed in');
        }
        $created = Tokens::create($input['name'], array(/* every scope of the app's capabilities */), $context->user->id, time() + 86400 * 90);
        return array('token' => $created['token'], 'expires_in_days' => 90, 'shown_once' => true);
    }
}
```
(`use Caligrafy\Capability; use Caligrafy\Context; use Caligrafy\Service; use Caligrafy\ServiceError; use Caligrafy\Tokens;`).
It still appears in the MCP `tools/list` of a token with `tokens:write` or `*`: its refusal there is expected.
Add a small card **AI agents** to the main page, for signed-in people: a name field, a *Create a token* button that
calls it, then shows the token once and the line to paste:
`claude mcp add --transport http <name> <origin>/mcp --header "Authorization: Bearer <token>"` (the page fills in
`location.origin`). Skip it only when everything is public and the user does not want agents. Since 2.43.0 the card
also says, in one line, that Claude and ChatGPT connect without a token: add `<origin>/mcp` as a custom connector, then
sign in and Allow (`Route::mcp` does it in an app with accounts, G210); the token is for Claude Code and programs.

**Experiences** in `application/config/routing/web.php`, before `Route::run()`:
- the page: `Route::page('/<things>', '<Folder>/index');` and `Route::page('/', '<Folder>/index');` (a page that shows one
  record server-side: `Route::page('/<things>/{id}', '<Folder>/show', ['data' => ['<thing>' => 'get_<thing>'], 'notFound' => '<Folder>/missing'])`, read-only
  capabilities only, G83);
  never a controller that reads the models: only capabilities touch them;
- the forms of server-rendered pages (2.19.0+): `Route::form('/<things>', 'create_<thing>', ['success' => '/<things>', 'flash' => '...']);`
  (`'method' => 'PUT'|'DELETE'` for the others), the view with `=csrf()`, `value=old('<field>')`,
  `p.cq-field-error= errors('<field>')` and `flash('success')` (reference/54-declarative-routes.md); a page that sends
  its form with the JS client needs none;
- many files to download at once (photos, uploads), 2.22.0+: `Route::download('/<things>.zip', 'list_<thing>_files', ['as' => 'zip',
  'root' => 'public/uploads/<things>'])`, the capability listing paths or `['file' => ..., 'name' => ...]` (G151);
- a CSV export when the plan has one: `Route::download('/<things>.csv', 'list_<things>_export')` (a read-only capability
  returning `->get()`); payments or another service's events: `Route::webhook(..., ['verify' => 'stripe'])` (G132),
  whose capability starts `handle()` with `if ($context->actorType() !== 'webhook') { throw ServiceError::forbidden('Only the webhook calls this'); }`
  and has `mcp: false` (otherwise `/capabilities` and `/mcp` let a signed-in user or a token post a made-up event,
  G137; a scheduled or queued capability checks `schedule` / `queue` the same way);
  a file field: the `file` rule, `required|file` when it must be sent (G131); a form that leaves for a payment page:
  `Route::form` with `'success' => fn ($r) => $r['url']` and `'inputs' => fn () => ['site' => session('home')]`. Whatever a
  page or a form cannot say (one address, several answers; the session; a page that creates something when opened):
  `Route::action` on a capability with `webOnly: true` returning `Caligrafy\Web`, which calls plain capabilities with
  `$this->capability()` (G143). Never a controller;
- REST for every capability: `Route::capability('GET', '/api/<things>', 'list_<things>');`,
  `Route::capability('GET', '/api/<things>/{id}', 'get_<thing>');`, `POST`, `PUT /{id}`, `DELETE /{id}`...;
- `Route::capabilities('/capabilities');` and `Route::mcp('/mcp');` (quickstart adds them: keep one of each);
- the JS client: `caligrafer client` (run it again after any capability change).

**Jobs and alerts** (only when the plan has them): each job is a capability that finds its own rows and people (nobody
is signed in, G108), named in `application/config/schedule.php` (reference/39-scheduled-jobs.md); each alert is a
`Caligrafy\Notify::user($userId, [...])` call from a capability (reference/42-notifications.md), never an email sender
of your own. Then `Route::notifications();` next to `Route::capabilities(...)`, `php caligrafer.php platform install`,
`php caligrafer.php notify keys --subject http://localhost:8080` locally (Caligrafy Cloud makes the keys online), and
the **Turn on alerts** button (`script(src=$home . 'public/js/notify.js')`, `Notify.enable()` from its click, G109). Every
alert is also kept in the person's inbox (2.32.0): a bell on the page with `Notify.inbox()` and `Notify.read()` shows
them inside the app (G189).
Check: `schedule list`, `schedule run <job>` prints `ok`, `notify status <user>`.

**Slow work** (2.18.0+, only when the plan has it: an AI call, an email to many, a report): the capability the page
calls pushes a background job (`Caligrafy\Queue::push`, reference/47-background-jobs.md) and the scheduled job
`queue` on `queue_work` runs it. **Tests** (2.18.0+): one `tests/<Folder>Test.php` per folder of capabilities
(`php caligrafer.php test make <Folder>`): each capability called as the right user, and its refusals (a
`human: true` form: `'guest'` is refused, `$this->call('<name>', [...], 'person')` passes); run
`php caligrafer.php test` before shipping. **A change to a table after the first deploy** goes in a migration
(`php caligrafer.php migrate make <name>`, reference/46-migrations.md), never in an edit of a `create_db.sql` that ran.

**The page** `application/views/<Folder>/index.pug` + `public/js/<things>.js`: `extends ../default/master/site` and the
classes of Caligrafy's look only (a title band `section.cq-hero.cq-hero--page`, `section.cq-band > .cq-inner`, a
`.cq-form-grid` of `.cq-field`, `ul.cq-rows > li.cq-row` with `.cq-row-actions`, `.cq-empty-state`, `.cq-field-error`), the JS client
for every call (never `fetch` by hand, never a key in the page), like the Tasks example; every `form` has `method='POST'`, also when a script sends it (a form with no method falls back to a GET with its fields in the address when the script does not run, G104), and the page loads that script. Tabs with counts are
optional: keep them only when the list capability gives what they need. A list that can pass 20 records (2.40.0+):
the page's capability returns `DataList::of(...)` and the view wraps its rows in `+datalist($list, $home . '<things>')`
(`include ../default/modules/datalist`): search, quick filters with counts and pages of 20, nothing to write by hand (G201). No `style` block, no
Bootstrap colors. **Field messages**: a refused input comes back with a message per field (`CapabilityError`'s
`fields`): show each one in a `p.cq-field-error` right under its own field, never as one list under the button, and
clear them on the next submit.

**The social card** (what a shared link shows): in `application/config/config.php`, `metadata()` with the app's
`site_name`, a `title`, a `description` under 125 characters and, when the app has one, an `image` of 1200x630 and its
`image_alt` (wiki 9.3); `site_url` defaults to `APP_URL`, which Caligrafy Cloud sets.

## 4. Check every experience (before saying it works)

- `caligrafer capabilities`: every capability, with the right flags.
- `php caligrafer.php call <name> key=value` for each one; an invalid input gives the field messages; `--guest` is
  refused for the writes (unless public).
- REST: `curl -s -H "Accept: application/json" http://localhost:8080/api/<things>`; a write without sign-in gets 401.
- The page: open `http://localhost:8080/<things>` (in a browser if you have one): sign up, then sign in (sign-up
  does not sign in), add, change, delete; submit an empty form: each message shows under its own field, and the address gets no `?`; check it
  at phone width (375px).
- MCP: with a local token (`php caligrafer.php token create "check" --scopes "*"`, revoke it afterwards with
  `token revoke <id>`, the number after `#` in `token list`, G77), `tools/list` shows the capabilities and `tools/call` works.
- `caligrafer test`: the tests of `tests/` pass (2.18.0+).
- Public forms that send email (2.36.0+): posting one with `curl` and no page fields is refused, the same form sent
  from the page after a few seconds passes.
- Background jobs, when the plan has them: `caligrafer queue work --once` prints `done`.
- A change to a table after the first deploy: `php caligrafer.php migrate status` shows it `ran`.
- `caligrafer check` (2.37.0+) reports no error: it reads the code for the framework's rules (SQL from the
  request, models outside capabilities, a missing `human: true` or import map, N+1 loops). Fix each finding.
- `caligrafer doctor`, and ask the `caligrafy-reviewer` agent to review the new files.
Fix what fails before going on.

## 5. Experience everywhere (show the user, locally)

A short table: the page `http://localhost:8080/<things>`, the REST API (`curl` line), AI agents (`claude mcp add ...`
with a local token the user creates with `token create`, or the token card of the page), and the phone: the page
installs to the home screen once online (HTTPS). Then go on: the plan's OK covers putting it online.

## 6. Ship and 7. Online: the ship skill

Follow the [ship skill](../ship/SKILL.md) with `<name>`, from its step 1: commit, the private GitHub repository (SSH
first, then HTTPS, then a browser approval), the Caligrafy Cloud sign-in by browser approval, `cloud create`, the
deploy key added by you, `cloud deploy`, the check online. Every new app is free for its first 30 minutes online: ask
before spending credits when they are used. Pages call their own routes with the session (the JS client, or
`apiHeaders()`), never with the API key: online it is turned off (G87).

## 8. Done: the same application, everywhere, online

Tell the user, with their real addresses:

| Experience | Where |
| --- | --- |
| Web page (and the phone: *Add to Home Screen*) | `https://<name>.caligrafy.com/` |
| REST API | `curl https://<name>.caligrafy.com/api/<things>` |
| AI agents | sign in, create a token on the page, then the `claude mcp add` line it shows |
| The code | the GitHub repository; after a change: commit, `github.sh push`, `cloud deploy <name>` (the ship skill) |

and what comes next: `cloud status <name>` (time left), `cloud extend <name> week` to keep it online, a Vue app or more
features with `/caligrafy-quill:new-capability`, the course for learning each step by hand.
