---
name: caligrafy-quill-idea
description: "Describe it. Approve it. Ship it.: the user's idea turned into a complete app online, in one conversation and one confirmation: turn the user's idea into a plan, set up a Caligrafy Quill project, write the tables and capabilities once, serve them to a web page, a REST API, the JS client and AI agents (MCP), check every experience, then ship it to GitHub and https://<name>.caligrafy.com by itself (the ship skill). The user only approves in the browser. The Quickstart with Claude. Use when: The user describes an application they want (\"I want an app where...\", \"build me a ... app\", \"/caligrafy-quill:idea a reading list...\"), asks Claude to build and deploy something from scratch with Caligrafy, or follows the Quickstart with Claude."
---

<!-- Written by the Caligrafy Quill release from AGENTS.md and claude-plugin/ (qa/build-agent-files.php in the framework repository): change those, not this file. -->

# Caligrafy Quill: idea

This is the `idea` skill of the Caligrafy Quill plugin, for coding agents other than Claude Code. Its full text is
[`claude-plugin/skills/idea/SKILL.md`](../../../claude-plugin/skills/idea/SKILL.md), at the root of this project: read it now, in full, and follow it.

It was written for Claude Code. Where it names something only Claude Code has, do this instead:

- `/caligrafy-quill:<name>` is another skill of this folder, `caligrafy-quill-<name>`: read and follow it.
- `${CLAUDE_PLUGIN_ROOT}` is the folder `claude-plugin/` of this project.
- `AskUserQuestion`, a question card or "ask the user" means asking in the conversation and waiting for the answer.
- A subagent or the `caligrafy-reviewer` agent: run `php caligrafer.php check --json`, fix what it reports, then
  review the change yourself with [`claude-plugin/agents/caligrafy-reviewer.md`](../../../claude-plugin/agents/caligrafy-reviewer.md) as the checklist.
- The PHP lint hook: run `php -l` on each PHP file you change.
