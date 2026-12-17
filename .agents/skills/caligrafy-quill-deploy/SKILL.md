---
name: caligrafy-quill-deploy
description: "Put a Caligrafy Quill project online: check it is ready for production (Dockerfile, composer.lock, create_db.sql scripts safe to run again, no secrets in git, pushed to GitHub), then deploy it to Caligrafy Cloud (https://<name>.caligrafy.com) with php caligrafer.php cloud, or prepare it for the user's own server (Coolify, Docker). Use when: The user asks to deploy, publish, host, ship or put online a Caligrafy Quill project, to use Caligrafy Cloud or deploy.caligrafy.com, to run php caligrafer.php cloud or deploy, or a production build, start or database fails (\"caligrafer deploy: the database is not prepared\", a paused page, a private repository Caligrafy Cloud cannot read)."
---

<!-- Written by the Caligrafy Quill release from AGENTS.md and claude-plugin/ (qa/build-agent-files.php in the framework repository): change those, not this file. -->

# Caligrafy Quill: deploy

This is the `deploy` skill of the Caligrafy Quill plugin, for coding agents other than Claude Code. Its full text is
[`claude-plugin/skills/deploy/SKILL.md`](../../../claude-plugin/skills/deploy/SKILL.md), at the root of this project: read it now, in full, and follow it.

It was written for Claude Code. Where it names something only Claude Code has, do this instead:

- `/caligrafy-quill:<name>` is another skill of this folder, `caligrafy-quill-<name>`: read and follow it.
- `${CLAUDE_PLUGIN_ROOT}` is the folder `claude-plugin/` of this project.
- `AskUserQuestion`, a question card or "ask the user" means asking in the conversation and waiting for the answer.
- A subagent or the `caligrafy-reviewer` agent: run `php caligrafer.php check --json`, fix what it reports, then
  review the change yourself with [`claude-plugin/agents/caligrafy-reviewer.md`](../../../claude-plugin/agents/caligrafy-reviewer.md) as the checklist.
- The PHP lint hook: run `php -l` on each PHP file you change.
