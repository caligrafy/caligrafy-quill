# How AI native is Caligrafy Quill, and what would make agents choose it

An evaluation of Caligrafy Quill 2.36.2 (plugin 1.48.2) against the six pillar proposal, written on 2026-12-17. Every
item below was checked against the real files, commands or public pages. What could not be checked says so.

## The short answer

Quill is already further along than the proposal assumes. An agent that is **told** to use Quill has almost everything
it needs: `llms.txt`, a 143 page `llms-full.txt`, `AGENTS.md`, a Claude Code plugin with 14 skills and a reviewer, an API
reference generated from the source, 194 verified gotchas, a runnable example, a course with 19 checkpoints, and a
command line that creates, checks, tests, updates and deploys. Two release gates (`build-llms-full.php --check` and
`build-api-reference.php --check`) keep the generated parts honest, and both pass today.

What is missing is everything that happens **before** an agent is told. Nothing outside the repository measures or
proves that agents succeed with Quill, the packaging speaks Claude Code fluently but other agents only through one
shared `AGENTS.md`, and the outside world's picture of Quill is small and partly stale. With 10 stars and 236 Packagist
installs, no model has learned Quill from its training data, and a web search still returns old descriptions (PHP 7.2,
"for novice developers", Watson). An agent cannot recommend what it has never seen and cannot cite proof that does not
exist.

So the plan below puts proof first (an agent eval that doubles as the honest benchmark), then reach (every agent's own
format, the directories agents and people search, fresh public descriptions), then a deterministic checker any agent can
run. It argues against building a framework MCP server now.

## 1. Inventory

### Files in the repository

| Item | What exists (verified) | Notes |
|---|---|---|
| `llms.txt` | 10 KB, hand written. Summary, the rules, a minimal capability, links to 30 wiki pages and the agent references | Also served at `https://caligrafy.com/llms.txt`, and `robots.txt` there welcomes AI crawlers |
| `llms-full.txt` | 2.1 MB, 143 wiki pages (26 of them API pages), version stamped 2.36.2, release notes left out | `php qa/build-llms-full.php ../caligrafy-quill.wiki --check` says up to date. About 530,000 tokens, which no agent can read whole |
| `qa/build-llms-full.php` | Builds it in the wiki sidebar's order, has `--check` | Part of the release steps |
| `AGENTS.md` | 10 KB, for any agent. Points to the plugin's knowledge files, lists the rules, G1 to G194, a section for the framework repository | Ships into every project (not export-ignored) |
| `CLAUDE.md` | Short project instructions that send Claude to the plugin | Ships into every project |
| `ARCHITECTURE.md` | 30 KB, how a request runs and the build once design | |
| `context7.json` | Title, description, 13 rules, excluded folders and release notes | Export-ignored, so projects never get it |
| `README.md` | 15 KB, starts with `git clone` and `quickstart` | Does not show `composer create-project`, which also works |
| `.claude-plugin/marketplace.json` | The repository is its own Claude Code marketplace (`caligrafy`), plugin `caligrafy-quill` | Tags `php, mvc, caligrafy, vue` |
| `.claude/settings.json` | Enables the plugin from the project's own folder | Every project gets its plugin, locked to its own version |
| `.github/` | Only `FUNDING.yml` | No CI workflows, no `copilot-instructions.md` |
| Cursor, Gemini, Copilot files | None (`.cursor/`, `GEMINI.md`, `.github/copilot-instructions.md` do not exist) | Cursor, Codex and Copilot read `AGENTS.md`. Gemini CLI reads `GEMINI.md` unless configured otherwise |
| Agent evals | None found (no eval suite for the plugin, no agent run harness) | |

### The Claude Code plugin (`claude-plugin/`, version 1.48.2)

| Item | What exists |
|---|---|
| Skills | `caligrafy` (262 lines, the index), `idea` (251), `new-capability` (179), `update` (164), `new-resource` (156), `design` (150), `assistant` (149), `ship` (149), `marketplace` (148), `deploy` (133), `mobile` (130), `server` (118), `new-app` (70), `db` (48) |
| References | 96 files in `skills/caligrafy/reference/`: the wiki mirrors (`00` to `64`, release notes included), `api-reference.md` (659 lines), `gotchas.md` (967 lines, G1 to G194, each with the file that proves it, and a section on diagnosing errors), `ui-guidelines.md`, two recipes (AI apps, face login) |
| Agent | `caligrafy-reviewer`, which reviews against the source, the gotchas and the API reference. Claude only |
| Hook | `php -l` after every edit |
| Install outside a project | `/plugin marketplace add caligrafy/caligrafy-quill`, then `/plugin install caligrafy-quill@caligrafy` (wiki page 10) |

The skills follow the Agent Skills layout (`SKILL.md` with `name` and `description`), so the knowledge is portable. The
workflow skills (`idea`, `ship`, `marketplace`) lean on Claude Code features such as slash commands and subagents.

### The command line (`php caligrafer.php help`, run in the main checkout at 32a854f)

| Proposal's tool | What Quill already has |
|---|---|
| `create_quill_project` | `quickstart [--example] [--yes]`, `composer create-project caligrafy/caligrafy-quill` (its `post-create-project-cmd` runs `created`), `git clone` |
| `generate_quill_component` | `service <Name> --scope`, `create` (Vue SPA), `app`, `bot`, `facedetect`, `ml`, `mobile <name>`, `migrate make`, `test make`, and the `new-resource` and `new-capability` skills |
| `generate_quill_endpoint` | One line in `web.php` (`Route::capability`, `Route::capabilities`), plus `client` for the JS client |
| `get_quill_api` | `capabilities [--json | --markdown]` for the app's own, `api-reference.md` and the generated `API-*` wiki pages for the framework's |
| `validate_quill_implementation` | `doctor [--json]` (read-only, also audits `composer.lock`), `test`, `snap status`, the `php -l` hook, the reviewer agent. No static checker of the framework's rules |
| `upgrade_quill_project` | `update [--check]`, `upgrade [--apply]`, then the `.caligrafy-new` merges (the `update` skill) |
| An app's own MCP | `Route::mcp('/mcp')` and `php caligrafer.php mcp` (stdio). This serves the **app's** capabilities, not knowledge about the framework |

Errors that teach the fix already exist in places: a class used without its SDK throws `FeatureMissing` naming the
`add` command, and an N+1 loop throws in development with the `with()` fix in the message.

### Examples, wiki and course

| Item | What exists |
|---|---|
| Tasks example | `framework/settings/examples/tasks`: a model, `create_db.sql`, five capabilities, a Pug page, a JS file. `quickstart --example` installs it |
| Wiki | 235 files. Quickstart with Claude, Why Caligrafy (with measurements and an honest "what it is not yet"), Your First Capability, How-To pages, Caligrafer Agent Commands, MCP for AI Agents, 26 API pages generated by `qa/build-api-reference.php` (`--check` passes). Last commit 7a14fb6, 2026-12-17 |
| Course | `caligrafy-quill-course`: nine lessons with Claude (Bookshelf, then the learner's own app, through shipping and selling), a By hand track of 19 lessons, runnable checkpoints for lessons 2 to 18 and two appendices |
| Benchmarks | `~/www/php-framework-benchmark`: performance runs, and an **elegance** benchmark where one Bookshelf spec (`elegance/SPEC.md`) was written by hand in Caligrafy, Laravel, Symfony, Tempest, Next.js and Nuxt, measuring lines, files and concepts. No agent took part |

### Outside the repository

| Place | Status (checked 2026-12-17) |
|---|---|
| GitHub | Description written for agents, homepage `https://caligrafy.com`, 19 topics (`claude-code`, `mcp`, `llms-txt`, `php-framework`, `build-once`...). 10 stars, 3 forks, release v2.36.2 published today |
| Packagist | Listed as `caligrafy/caligrafy-quill`, every tag through v2.36.2, 236 installs in all, 22 this month. Keywords still include `laravel` and `light` and lack `claude-code`, `llms-txt`, `php-framework`. No homepage |
| Context7 | Listed as `/caligrafy/caligrafy-quill`, 8,594 snippets, but last indexed **2026-11-15** (around 2.26), not verified (not claimed), benchmark score 0 |
| GitMCP | `gitmcp.io/caligrafy/caligrafy-quill` answers (200), so any agent can already reach the repository's docs as an MCP server |
| MCP registry | Nothing for "caligrafy" in `registry.modelcontextprotocol.io`. Expected, there is no framework server to list |
| Anthropic's plugin directory | `anthropics/claude-plugins-official` does not mention Caligrafy |
| Skill directories | A web search finds no listing on skills.sh, Smithery skills, SkillsMP, Tessl or claudemarketplaces.com. I could not query each one's own search directly, so a quiet listing is possible but unlikely |
| Web search | Returns Packagist, the wiki and github-wiki-see mirrors. The summaries an agent reads still say PHP 7.2, MySQL 5.6, "novice developers" and Watson, which is years out of date |
| caligrafy.com | `llms.txt` and an AI friendly `robots.txt` are live. `sitemap.xml` answers 404 |
| Caligrafy Cloud | `php caligrafer.php cloud` and `deploy.caligrafy.com` put an app online at `https://<name>.caligrafy.com` with a browser approval, which is what lets an agent finish "ship it" without hand-offs |

What I did not run: a full `qa/run.sh`, a `quickstart` in a fresh folder, or any agent building an app. The worktree has no
`vendor/`, so the command list came from the main checkout at the same commit.

## 2. Scores

Done means an agent gets it today. Partly means it exists with a gap that matters. Not done means it does not exist.

### Pillar 1. Discoverable: **mostly done**

| Item | Score | What is missing |
|---|---|---|
| `llms.txt` | Done | |
| `llms-full.txt` | Partly | At 2.1 MB it is too large to read. A medium file of the core pages (no API pages, about 150 KB) would be read whole |
| `SKILL.md` | Done for Claude, partly for others | Not packaged where Codex, Gemini or skill directories look |
| `AGENTS.md` | Done | |
| Structured docs | Done | Wiki plus generated API pages plus gotchas with proofs |
| GitHub metadata | Done | |
| Maintained every release | Partly | `llms-full.txt` and API pages are checked. `llms.txt` is by hand, Context7 is a month and ten releases behind, Packagist keywords are stale, and nothing checks them |

### Pillar 2. Agents can work with it: **done in substance, not as an MCP server**

| Item | Score | What is missing |
|---|---|---|
| A framework MCP server | Not done | See the disagreement below. GitMCP and Context7 already give a docs MCP |
| search docs, get API | Done | Plugin references, `llms.txt`, Context7, GitMCP |
| create project, generate parts | Done | `quickstart`, `service`, `mobile`, skills |
| validate | Partly | `doctor`, `test` and `php -l` run anywhere, but the framework's rules (no new controller, no model outside capabilities, no concatenated SQL, `human: true`, `importmap()`, Pug `+`) are only checked by the Claude only reviewer agent |
| upgrade | Done | `update`, `upgrade`, the `update` skill |

### Pillar 3. Easy to implement: **mostly done**

| Item | Score | What is missing |
|---|---|---|
| Golden path example apps | Partly | One built in example (Tasks). Bookshelf lives in the course checkpoints and the benchmark, not where `quickstart --example` can reach it |
| Component recipes | Done | How-To pages, two recipes, skills |
| Starter projects | Partly | One template and one example. No starter with sign-in, tokens, MCP and payments together |
| Code generation | Done | |
| Errors with fixes | Partly | 194 gotchas with proofs and some self explaining errors, but no single error index an agent can look up from `[ERROR 1004]` or an exception name |
| Version awareness | Done | The plugin ships inside each project at that project's version, API pages link to the tag, gotchas carry versions |
| `quill-create` | Done in another form | `composer create-project` and `quickstart` exist. What is missing is one canonical line used everywhere |

### Pillar 4. Preferred through proof: **partly done**

| Item | Score | What is missing |
|---|---|---|
| Why an agent should choose Quill | Done | Why Caligrafy, `llms.txt`, the GitHub description |
| A benchmark with agents | Not done | The elegance and performance benchmarks are human written. Nothing measures task success, wrong API uses, corrections, time or tokens for agents |

### Pillar 5. Distribution: **partly done**

| Item | Score | What is missing |
|---|---|---|
| GitHub | Done | |
| Claude Code plugin marketplace | Partly | Its own marketplace works. Not in Anthropic's directory or community directories |
| Cursor rules | Not done | Cursor reads `AGENTS.md`, so the knowledge arrives, but there is no rule that fires on `web.php` or `*.pug` |
| Codex, AGENTS.md skills | Partly | `AGENTS.md` yes, skills packaged for Codex no |
| Gemini CLI | Not done | No `GEMINI.md` or extension |
| Copilot | Partly | Copilot's coding agent reads `AGENTS.md`. No `copilot-instructions.md` for its chat |
| MCP registries | Not applicable | Nothing to list until there is a server |
| Agent skill registries | Not done | |
| Packagist | Done, stale metadata | |
| AI focused tutorials | Partly | The course is excellent and Claude centered. Nothing published outside GitHub (the phpday drafts are not out) |

### Pillar 6. Roadmap and metric: **not done**

There is no measure today of how often an agent chooses Quill or ships a working app with it.

## 3. Ranked plan

Ranked by impact on "an agent chooses Quill and ships a working app". Effort assumes one maintainer working with Claude.
Every step needs the maintainer's yes, and anything public needs its own yes.

| Rank | Step | Impact | Effort |
|---|---|---|---|
| 1 | Agent eval harness, Quill only first | Proof and a regression guard | 1 to 2 weeks |
| 2 | Fresh public picture (Context7 claim and refresh, Packagist, sitemap, stale summaries) | Reach | 1 day |
| 3 | Every agent's own format, generated from one source | Reach and success | 2 to 3 days |
| 4 | `php caligrafer.php check`, the reviewer's rules as a deterministic checker | Success | 3 to 5 days |
| 5 | Directory listings (Anthropic's plugin directory, skill directories) | Reach | 1 to 2 days plus review time |
| 6 | Cross-framework agent benchmark, published with its harness | Proof | 1 to 2 weeks after step 1 |
| 7 | A medium `llms` file and an error index page | Success | 2 days |
| 8 | Bookshelf as `quickstart --example bookshelf` | Success, and eval fixture | 2 to 3 days |
| 9 | Writing where agents search (comparisons, posts, the conference talk) | Choice | ongoing |
| 10 | A framework MCP server | Small, only if step 1 shows a gap | 1 week plus upkeep |

### 1. An agent eval harness

This is the most important missing piece, because it is both the proof the proposal wants and the only way to know
whether any other step works. Take the Bookshelf spec that already exists (`elegance/SPEC.md`), give it to an agent in
an empty folder with one sentence ("build this with Caligrafy Quill"), and judge the result with acceptance tests that
call the running app over HTTP and MCP, so the same tests judge every framework. Record pass or fail per requirement,
the number of wrong API uses (a call that does not exist, a rule from `AGENTS.md` broken, found by step 4's checker and
by `doctor`), human interventions (zero allowed in the scored run), wall time and tokens.

Run it in cells: Claude Code with the plugin, Claude Code with only `AGENTS.md`, Codex CLI, Gemini CLI, and Cursor's
agent where it can run unattended. At least five runs per cell, model versions pinned and written down. Keep every
transcript. Run it before each release as a gate, so a release that makes agents worse is caught like a failing test.
`claude plugin eval` may carry the Claude Code cells, and the rest needs a small script.

### 2. A fresh public picture

Cheap and immediate. Claim Context7 (the repository's `context7.json` already holds a public key), trigger a refresh,
and add "refresh Context7" to the release steps. Update Packagist's metadata through `composer.json` (drop `laravel`
and `light`, add `claude-code`, `llms-txt`, `php-framework`, `query-builder`, `pug`, set `homepage`). Publish
`sitemap.xml` on caligrafy.com. Find where the stale summaries come from (most likely old Packagist and mirror caches of
the README and Getting Started page) and make sure the current pages say PHP 8.3 and agents in their first lines.

### 3. Every agent's own format

Generate, from `AGENTS.md` and the plugin's references, a thin file for each agent: `.cursor/rules/caligrafy.mdc`
(globs on `application/**`, `*.pug`, `web.php`), `GEMINI.md` (or a note in `AGENTS.md` telling Gemini users to set
`contextFileName`), `.github/copilot-instructions.md`, and the knowledge skills in the shared skills folder Codex reads.
Each file points to the same references instead of copying them, and a `qa/build-agent-files.php --check` keeps them in
step. Give the workflow skills (`idea`, `ship`) a plain section that says what to run without slash commands, so other
agents can follow them. Check each agent's current file locations on the day, because they move.

### 4. `php caligrafer.php check`

Turn the reviewer agent's rules into a static check that any agent, any CI and any human can run: no new controller,
no model touched outside a capability, no request data concatenated into SQL, no query per row in a loop that `with()`
would fix, public forms that send email without `human: true`, a layout without `importmap()`, `+` joining strings in
Pug, secrets in `VITE_` variables. Each finding names its gotcha (G number), the file and line, and the fix, with
`--json` for agents. This is the real `validate_quill_implementation`, and it works without an MCP server. The
reviewer agent stays for judgment calls.

### 5. Directory listings

Submit the plugin to Anthropic's plugin directory, then to the community marketplaces and skill directories (skills.sh,
Smithery, SkillsMP, Tessl). Each needs an account and a yes, so I have done none.

### 6. The cross-framework benchmark

Once step 1 is stable, add Laravel, Symfony and one JavaScript stack to the same harness. It is honest only if it
follows these rules. The spec and the acceptance tests are written before any run and frozen. Each framework gets its
best agent setup (Laravel Boost for Laravel, the plugin for Quill), and also a cell with no setup at all. Runs are
repeated and reported with their spread, not the best one. Everything is published, the harness, prompts, transcripts and
failed runs included. And Quill is allowed to lose. It probably will on some cells, because agents already know Laravel
from training. Saying so, as the Why page already does for the ecosystem, is what makes the numbers worth quoting.

### 7. A medium llms file and an error index

`llms-medium.txt` with the core pages (about 150 KB) linked from `llms.txt`. One wiki page that maps each error code and
exception (`[ERROR 1001]`, `[ERROR 1004]`, `[ERROR 3000]`, `ServiceError` kinds, `FeatureMissing`) to its cause, its
gotcha and its fix, and error messages that print the page's anchor.

### 8. Bookshelf as an example

Move Bookshelf (authors, books, sign-in, tokens, MCP, a CSV export) into `framework/settings/examples/bookshelf` so
`quickstart --example bookshelf` installs it. It is the golden path agents copy, the course's backbone, and the eval's
reference answer.

### 9. Writing where agents search

Agents choose a framework from two places, what they learned in training and what a web search returns when they look.
The first takes months and comes from many public mentions. The second can move in weeks with pages that answer the
question an agent actually types, such as "PHP framework with MCP server for AI agents" or "one backend for web, REST,
mobile and agents". Write comparison pages with the benchmark's numbers, publish the course outside GitHub, post the
eval, and give the phpday talk. All of these are public, so each needs a yes.

### 10. A framework MCP server, later if at all

Build it only if step 1 shows agents without the plugin failing because they cannot find the docs. See below.

## 4. Where I disagree with the proposal

**A framework MCP server adds little now.** Its proposed tools split in two. The knowledge tools (`search_quill_docs`,
`get_quill_api`) duplicate what `llms.txt`, the plugin, Context7 and GitMCP already serve, and GitMCP already works as a
docs MCP for the repository with no upkeep. The action tools (`create_quill_project`, `generate_*`, `upgrade_*`)
duplicate the command line, and every coding agent has a shell. A server would be one more thing to keep in step every
release, and it would install outside the project, at a different version from the project's own framework, which is
the exact problem the in-project plugin solves. The one valuable tool, validation, is better as `caligrafer check`
because a command runs everywhere, CI included.

**`quill-create` is not needed.** Three ways to start already exist. The gap is that the docs show different ones. Pick
one line and use it in the README, `llms.txt`, Packagist and the wiki.

**Maintaining these every release is mostly already true.** Two of the generated files are gated today. The fix is to
add the missing ones (Context7, agent files, Packagist keywords) to the same gate, not to start a new process.

**"First choice for any full-stack app" is not a near-term goal.** Laravel and Next.js own the default answer, and they
earned it with years of public code. Quill can be the first choice where it is plainly better, which is an app whose
features must reach web pages, a REST API, AI agents over MCP and phones from one definition, and going from an idea to
an app online in one conversation. Positioning should claim that niche precisely, so an agent can match it to a user's
request and quote it.

**The metric needs two parts.** "How often an agent chooses Quill" cannot be measured without telemetry, which the
framework should not add. Measure what you control (the eval pass rate per agent, and how often an agent asked "which
framework for X" names Quill, on a fixed set of prompts run monthly) and what you can observe (Packagist installs,
Cloud apps created, Context7 queries once it is claimed).

## 5. Positioning agents can quote

A sentence for the first line of the README, `llms.txt`, Packagist and the GitHub description, built to be quoted
whole:

> Caligrafy Quill is an open-source PHP framework where each feature is written once as a capability and served to web
> pages, a REST API, a JavaScript client, AI agents over MCP and iOS and Android apps, under the same validation,
> permissions and audit log. It ships its own instructions for coding agents, and with Claude Code it turns an idea
> into an app online in one conversation.

And a "when to choose it" line, so an agent can match a request:

> Choose Caligrafy Quill when one app needs the same features for people on the web, for programs through an API, for AI
> agents and for phones, and you want an agent to build and ship it. Choose Laravel or Symfony when you need their
> package ecosystem or a large hiring pool.

## 6. Open questions for the maintainer

1. May I build the eval harness (step 1) in a new folder, starting with Claude Code and Codex on Bookshelf, and spend the
   model tokens it needs?
2. Do the Packagist keyword change and the Context7 claim go into the next release, or now?
3. Which agents matter most after Claude Code? My order is Codex, Cursor, Gemini CLI, Copilot.
4. Should the benchmark compare against Laravel with Laravel Boost, even though Quill may lose that cell?
5. Is the niche positioning above acceptable, or should the README keep the broader claim?
6. Which directories may I submit to, and under whose account?
