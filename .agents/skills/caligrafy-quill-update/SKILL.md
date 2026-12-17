---
name: caligrafy-quill-update
description: "Update a Caligrafy Quill project to the latest release (or a given one) and apply every change: php caligrafer.php update replaces the framework, the release files the project never changed, merges composer.json, .gitignore and the new .env settings, runs upgrade --apply; then Claude merges each .caligrafy-new file into the project's own version and checks the project. Use when: The user asks to update, upgrade or bring a Caligrafy project to the latest version or to a given version (\"upgrade to 2.9.0\", \"update caligrafy\", \"get the latest framework\"), or php caligrafer.php version is behind the latest release."
---

<!-- Written by the Caligrafy Quill release from AGENTS.md and claude-plugin/ (qa/build-agent-files.php in the framework repository): change those, not this file. -->

# Caligrafy Quill: update

This is the `update` skill of the Caligrafy Quill plugin, for coding agents other than Claude Code. Its full text is
[`claude-plugin/skills/update/SKILL.md`](../../../claude-plugin/skills/update/SKILL.md), at the root of this project: read it now, in full, and follow it.

It was written for Claude Code. Where it names something only Claude Code has, do this instead:

- `/caligrafy-quill:<name>` is another skill of this folder, `caligrafy-quill-<name>`: read and follow it.
- `${CLAUDE_PLUGIN_ROOT}` is the folder `claude-plugin/` of this project.
- `AskUserQuestion`, a question card or "ask the user" means asking in the conversation and waiting for the answer.
- A subagent or the `caligrafy-reviewer` agent: run `php caligrafer.php check --json`, fix what it reports, then
  review the change yourself with [`claude-plugin/agents/caligrafy-reviewer.md`](../../../claude-plugin/agents/caligrafy-reviewer.md) as the checklist.
- The PHP lint hook: run `php -l` on each PHP file you change.
