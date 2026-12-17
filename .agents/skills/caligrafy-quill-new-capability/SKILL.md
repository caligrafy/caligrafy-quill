---
name: caligrafy-quill-new-capability
description: "Build a Caligrafy Quill capability once and serve it to every channel: a Caligrafy\\Service with #[Capability] in application/services/, its REST routes (Route::capability), the generic endpoint and the JS client for Vue apps (Route::capabilities, php caligrafer.php client), web pages (Route::page, Route::form, Route::download, Route::action for what a page or a form cannot say; Route::webhook for a service's events) and AI agents over MCP (Route::mcp, personal access tokens): with tests that prove every channel behaves the same. Use when: The user wants a feature available to several channels (web pages, a Vue app or SPA, a REST API, AI agents), asks for MCP tools or to let Claude/agents use their app, asks for \"build once\" or capabilities, e.g. \"/caligrafy-quill:new-capability create_book books:write\" or \"let agents add books\"."
---

<!-- Written by the Caligrafy Quill release from AGENTS.md and claude-plugin/ (qa/build-agent-files.php in the framework repository): change those, not this file. -->

# Caligrafy Quill: new-capability

This is the `new-capability` skill of the Caligrafy Quill plugin, for coding agents other than Claude Code. Its full text is
[`claude-plugin/skills/new-capability/SKILL.md`](../../../claude-plugin/skills/new-capability/SKILL.md), at the root of this project: read it now, in full, and follow it.

It was written for Claude Code. Where it names something only Claude Code has, do this instead:

- `/caligrafy-quill:<name>` is another skill of this folder, `caligrafy-quill-<name>`: read and follow it.
- `${CLAUDE_PLUGIN_ROOT}` is the folder `claude-plugin/` of this project.
- `AskUserQuestion`, a question card or "ask the user" means asking in the conversation and waiting for the answer.
- A subagent or the `caligrafy-reviewer` agent: run `php caligrafer.php check --json`, fix what it reports, then
  review the change yourself with [`claude-plugin/agents/caligrafy-reviewer.md`](../../../claude-plugin/agents/caligrafy-reviewer.md) as the checklist.
- The PHP lint hook: run `php -l` on each PHP file you change.
