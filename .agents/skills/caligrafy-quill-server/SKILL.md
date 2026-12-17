---
name: caligrafy-quill-server
description: "Start, stop or check the Caligrafy Quill Docker development server (dev-box on 8080, phpMyAdmin on 8077, MySQL on 3306) via .bin/caligrafer / docker compose, checking for port clashes and .env Docker settings first. Use when: The user asks to start, stop, restart, run or check the Caligrafy server, Docker containers, phpMyAdmin or the local MySQL of a Quill project, or the app is unreachable on localhost:8080, a port is already in use, or PHP cURL in Docker fails with \"self-signed certificate in certificate chain\" (corporate TLS proxy)."
---

<!-- Written by the Caligrafy Quill release from AGENTS.md and claude-plugin/ (qa/build-agent-files.php in the framework repository): change those, not this file. -->

# Caligrafy Quill: server

This is the `server` skill of the Caligrafy Quill plugin, for coding agents other than Claude Code. Its full text is
[`claude-plugin/skills/server/SKILL.md`](../../../claude-plugin/skills/server/SKILL.md), at the root of this project: read it now, in full, and follow it.

It was written for Claude Code. Where it names something only Claude Code has, do this instead:

- `/caligrafy-quill:<name>` is another skill of this folder, `caligrafy-quill-<name>`: read and follow it.
- `${CLAUDE_PLUGIN_ROOT}` is the folder `claude-plugin/` of this project.
- `AskUserQuestion`, a question card or "ask the user" means asking in the conversation and waiting for the answer.
- A subagent or the `caligrafy-reviewer` agent: run `php caligrafer.php check --json`, fix what it reports, then
  review the change yourself with [`claude-plugin/agents/caligrafy-reviewer.md`](../../../claude-plugin/agents/caligrafy-reviewer.md) as the checklist.
- The PHP lint hook: run `php -l` on each PHP file you change.
