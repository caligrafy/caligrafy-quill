# Agent eval

This harness measures how well a coding agent builds a real application with Caligrafy Quill when nobody helps it. Each run starts from a fresh project, made the way `git clone` and `php caligrafer.php quickstart` make it. One agent gets a spec, `spec/bookshelf.md` or the harder `spec/library.md`, and works alone until it stops. The harness then measures what the agent left behind. Nothing is graded by hand and no person steps in, so two runs of the same cell can be compared and a change to the framework, the plugin or the agent files can be judged by its numbers.

The spec does not depend on any framework. It describes a small bookshelf that has pages, a sign-in, a form, a REST API with scoped tokens and MCP tools for agents. The same spec can therefore be given to an agent working in another framework, with an adapter that sets up that framework's project.

## What a run measures

- **Acceptance.** For the Bookshelf, `acceptance.php` runs 21 checks over HTTP and MCP against the running application: the seed, the pages, the 404, the sign-in, the form with its CSRF and its errors, the API with its 401, 403 and 422, and the MCP tools with their scopes. For the Lending library, `acceptance-library.php` runs 36 (see below). A run is a success when every check passes.
- **Framework rules.** `php caligrafer.php check --json` counts the errors and warnings in the code the agent wrote.
- **PHP that does not compile.** `php -l` runs on every PHP file in `application/`.
- **The work.** The diff stat and the whole patch (`changes.patch`), whether the agent wrote `EVAL.md`, and the agent's own cost, turns, tokens, permission denials and time.

## Cells

| cell | agent | what it reads |
| --- | --- | --- |
| `claude-plugin` | Claude Code | the `caligrafy-quill` plugin (`--plugin-dir claude-plugin`), CLAUDE.md, AGENTS.md |
| `claude-noplugin` | Claude Code | CLAUDE.md, AGENTS.md and the files they point to, with no plugin loaded |
| `codex` | OpenAI Codex CLI | AGENTS.md and `.agents/skills` |
| `gemini` | Gemini CLI | GEMINI.md, which imports AGENTS.md |
| `reference` | none | the hand-written answer of the spec (`reference/quill`, `reference/library-quill`), copied in: it proves the harness and the tests |

## How to run it

The runs use a MySQL of their own, so no project's database is touched. Start it once:

    docker run -d --name caligrafy-eval-mysql -e MYSQL_ROOT_PASSWORD=eval -e MYSQL_INITDB_SKIP_TZINFO=1 \
      -p 127.0.0.1:3399:3306 mysql:8.4 --innodb-buffer-pool-size=32M --performance-schema=OFF --skip-name-resolve

Then run one cell, and read the table of every run so far:

    php qa/agent-eval/run.php --cell reference
    php qa/agent-eval/run.php --cell reference --spec library
    php qa/agent-eval/run.php --cell claude-plugin --run 1 --model sonnet --budget 5 --minutes 45
    php qa/agent-eval/summarize.php

Each run writes `results/<id>/`, which git ignores. That folder holds `result.json`, the prompt, the agent's output and summary, `check.json`, `acceptance.json`, `changes.patch` and the agent's `EVAL.md`. The project is built in the system's temporary folder, outside every other project, so no other folder's instructions reach the agent. `--keep` keeps that project and its database after the run. Without it, both are deleted.

## Honesty rules

- The agent gets the spec and the sentence that introduces it, nothing else. Nobody answers it, and `human_interventions` stays 0. A run that needed a person does not count.
- The agent may run PHP, Composer, curl, git and the usual read and copy commands without asking. It may not delete or move files. `--max-budget-usd` and `--minutes` stop it, and a run that hits either limit still counts, as a failure.
- Every run is recorded, the failures too. A table shows how many runs each cell had, with the median and the spread, never the best run alone.
- Claude Code runs with the operator's own sign-in and user settings (`~/.claude`). Numbers meant for publication come from a machine whose user settings hold no plugins, hooks or instructions of their own, and they name the model, the Claude Code version and the framework commit that `result.json` records.
- The spec and the tests change only between rounds of runs, never in the middle of one. A round names its commit.

## Cost

Each Claude run is capped by `--budget`, $5 by default. The pilot's cost tells how much a full round costs: the number of runs, times the number of cells, times the cost of one run.

## Pilot, 2026-12-17

One run of `claude-plugin` with Sonnet 5.5 (Claude Code 2.1.337, framework commit a1c440a) passed 21 of 21 acceptance checks, with no error or warning from `check` and no PHP that failed to compile. It took 2 minutes 44 seconds, 46 turns and $0.90, and wrote `EVAL.md`. Nine of its shell commands were refused because they began with `cd` or ran `python3`, and it found another way each time. One run proves the harness, not the framework: a round needs several runs per cell, and a harder spec if every cell passes everything.

## Round 1, 2026-12-17

Five runs of each Claude Code cell with Sonnet 5.5 (Claude Code 2.1.337, framework commit 9600fc1, the cells taking turns), $11.03 in all:

| cell | runs | acceptance | all passed | check errors | check warnings | php -l | minutes | cost $ | turns |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| claude-plugin (sonnet) | 5 | 21/21 (21–21) | 5/5 | 0 (0–0) | 0 (0–0) | 0 (0–0) | 3.1 (2.77–3.17) | 1.01 (0.9–1.1) | 50 (49–75) |
| claude-noplugin (sonnet) | 5 | 21/21 (21–21) | 5/5 | 0 (0–0) | 0 (0–0) | 0 (0–0) | 3.6 (3.07–4.03) | 1.23 (1.01–1.3) | 77 (57–90) |

Every run of both cells built a correct application, so this spec no longer tells the cells apart on correctness: it measures the cost of getting there. With the plugin, the median run cost 18% less, took 14% less time and needed a third fewer turns. Five runs per cell show a direction, not a precise size. The next round needs a harder spec (several resources, relations, uploads, a job, a Snap card) where runs can fail, and the cells of other agents.

## The Lending library spec

The Bookshelf spec stopped telling the cells apart, so `spec/library.md` asks for more of what real applications need. It has four related tables and two roles, a reader and a librarian. People borrow books through a form protected against forgery, at most three at once, and a book on loan cannot be borrowed again. The librarian adds books with a cover picture that must be a PNG or a JPEG, gives loans back and downloads them as CSV. The API pages its answers and refuses with 401, 403, 404, 409 and 422, and every token belongs to a person and carries scopes. Two MCP tools follow the same rules, and a command creates overdue notices once and only once.

The agent also writes `EVAL.md` with four commands: `Setup:` builds the database from scratch, `Token:` makes a token for a person and scopes, `Overdue:` runs the notices and `Notices:` counts them. `acceptance-library.php --base <url> --project <folder>` runs those commands itself, so nothing in the 36 checks depends on the framework. They run in an order that changes the data the way a day at the library would: reads first, then loans on the site, through the API and through MCP, then the librarian's work and the notices.

The reference answer, `reference/library-quill`, passes 36 of 36 with no finding from `check` (framework commit dc414bd). Writing it found three things the framework could not say. A token could be made for a person only by their id, so `token create --user` now also takes the username (2.37.1). A REST answer always wraps the result in `{"data": ...}`, so an API cannot answer `{"data": [...], "meta": {...}}` for a page of results. Every POST that writes answers 201, even one that creates nothing, such as giving a loan back. The spec accepts any of those shapes and statuses, and the last two are left for a later release.


## Round 2, 2026-12-17

Five runs of each Claude Code cell on the Lending library spec with Sonnet 5.5 (Claude Code 2.1.352, framework commit 01276ed, the cells taking turns, at most $8 a run), $21.74 in all:

| cell | runs | acceptance | all passed | check errors | check warnings | php -l | minutes | cost $ | turns |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| library: claude-plugin (sonnet) | 5 | 36/36 (36–36) | 5/5 | 0 (0–0) | 0 (0–2) | 0 (0–0) | 6.8 (5.85–7.15) | 1.98 (1.93–2.28) | 91 (88–102) |
| library: claude-noplugin (sonnet) | 5 | 36/36 (36–36) | 5/5 | 0 (0–0) | 0 (0–2) | 0 (0–0) | 8.2 (6.32–8.88) | 2.33 (2.02–2.59) | 93 (86–111) |

The first scoring gave 35 of 36 to eight runs, all on `lib.loans`, and the fault was the test's. It computed Jazz's due date in PHP's default zone, UTC, while the applications and MySQL use the machine's zone, so after 4 pm in California the test looked for the next day. The two runs scored before 4 pm passed. The test now accepts a day either way, as the borrowing test already did. Each run was scored again on its project rebuilt from commit 01276ed and its `changes.patch`, and all ten pass 36 of 36. The first runs of each cell score the same before and after, which shows the rebuilt projects are the ones the agents left. Every `result.json` keeps the first score in `acceptance_original`, and `acceptance-original.json` sits next to the new one.

Every run of both cells built the whole library correctly, so the harder spec reaches the same ceiling as the Bookshelf: Sonnet 5.5 builds these applications with Caligrafy with or without the plugin. The plugin still makes the work cheaper. With it, the median run cost 15% less and took 17% less time, for about the same number of turns. One run of each cell had two `query-in-loop` warnings from `check` and no errors. Between 5 and 12 shell commands per run were refused by the eval's allowed list, mostly a `cd` before a command, and each agent found another way. Telling the cells apart on correctness now needs the cells of other agents (Codex, Gemini) or a weaker model, more than a harder spec.

## Round 3, 2026-12-17

Five runs of each Claude Code cell on the Lending library spec with Haiku 5.5, a smaller and cheaper model (Claude Code 2.1.352, the cells taking turns, at most $3 a run), $11.74 in all. The framework and the plugin were those of 2.37.2 in every run. The repository moved during the round (commits 9e3ea77 to 30b95d1), but those commits changed only the tools that build the plugin's directory edition and one page of the testing documentation.

| cell | runs | acceptance | all passed | check errors | check warnings | php -l | minutes | cost $ | turns |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| library: claude-plugin (haiku) | 5 | 36/36 (36–36) | 5/5 | 0 (0–0) | 0 (0–0) | 0 (0–0) | 11 (9.85–11.68) | 1.13 (0.96–1.34) | 108 (92–184) |
| library: claude-noplugin (haiku) | 5 | 36/36 (34–36) | 4/5 | 0 (0–0) | 0 (0–0) | 0 (0–0) | 11.2 (10.08–12.32) | 1.32 (0.85–1.35) | 118 (91–135) |

A smaller model builds the whole library with Caligrafy too: nine of the ten runs passed all 36 checks, and `check` found no error and no warning in any of them. The one miss was without the plugin. Its fourth run left the page that adds a book without the author choices and without the form the cover test sends (`lib.new` and `lib.new_bad_cover`), while every run with the plugin passed every check. One miss in five runs is a sign, not a measure. With the plugin, the median run cost 14% less, for about the same time and 8% fewer turns. Haiku took longer than Sonnet (11 minutes against 7 to 8) but cost about half as much.
