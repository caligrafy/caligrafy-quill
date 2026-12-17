---
name: caligrafy-quill-db
description: "Run Caligrafy Quill SQL scripts (application/models/**/create_db.sql or any .sql file) and migrations (application/migrations, php caligrafer.php migrate) against the project's MySQL: inside the docker-compose mysql container, or a local MySQL using the .env DB_* settings: and inspect tables. Use when: The user asks to create or update database tables, add or change a column, write or run a migration, run a create_db.sql script, import SQL, check which tables exist, or fix [ERROR 2003] / \"table doesn't exist\" errors in a Caligrafy Quill project."
---

<!-- Written by the Caligrafy Quill release from AGENTS.md and claude-plugin/ (qa/build-agent-files.php in the framework repository): change those, not this file. -->

# Caligrafy Quill: db

This is the `db` skill of the Caligrafy Quill plugin, for coding agents other than Claude Code. Its full text is
[`claude-plugin/skills/db/SKILL.md`](../../../claude-plugin/skills/db/SKILL.md), at the root of this project: read it now, in full, and follow it.

It was written for Claude Code. Where it names something only Claude Code has, do this instead:

- `/caligrafy-quill:<name>` is another skill of this folder, `caligrafy-quill-<name>`: read and follow it.
- `${CLAUDE_PLUGIN_ROOT}` is the folder `claude-plugin/` of this project.
- `AskUserQuestion`, a question card or "ask the user" means asking in the conversation and waiting for the answer.
- A subagent or the `caligrafy-reviewer` agent: run `php caligrafer.php check --json`, fix what it reports, then
  review the change yourself with [`claude-plugin/agents/caligrafy-reviewer.md`](../../../claude-plugin/agents/caligrafy-reviewer.md) as the checklist.
- The PHP lint hook: run `php -l` on each PHP file you change.
