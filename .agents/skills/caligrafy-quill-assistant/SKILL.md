---
name: caligrafy-quill-assistant
description: "Give a Caligrafy Quill project Snap Cards and the assistant (2.23.0, Route::snap()) end to end: every capability becomes a card a person can use (an Ask card: Form, Choice or Confirm; a Show card: Answer or List; a Go card: Shortcut; a Track card: Task; an Offer card: Suggestion or Routine), and /assistant gives each signed-in person a Home that shows what needs them and a conversation that answers with those cards. Adds Route::snap(). Use when: The user asks for an assistant, Snap, Snap Cards, cards for their capabilities, card views, better-looking cards, a Home that shows what needs them, \"let people ask the app in their own words\", Route::snap, php caligrafer.php snap, or follows the wiki page \"Snap Cards and the Assistant\" (\"/caligrafy-quill:assistant\")."
---

<!-- Written by the Caligrafy Quill release from AGENTS.md and claude-plugin/ (qa/build-agent-files.php in the framework repository): change those, not this file. -->

# Caligrafy Quill: assistant

This is the `assistant` skill of the Caligrafy Quill plugin, for coding agents other than Claude Code. Its full text is
[`claude-plugin/skills/assistant/SKILL.md`](../../../claude-plugin/skills/assistant/SKILL.md), at the root of this project: read it now, in full, and follow it.

It was written for Claude Code. Where it names something only Claude Code has, do this instead:

- `/caligrafy-quill:<name>` is another skill of this folder, `caligrafy-quill-<name>`: read and follow it.
- `${CLAUDE_PLUGIN_ROOT}` is the folder `claude-plugin/` of this project.
- `AskUserQuestion`, a question card or "ask the user" means asking in the conversation and waiting for the answer.
- A subagent or the `caligrafy-reviewer` agent: run `php caligrafer.php check --json`, fix what it reports, then
  review the change yourself with [`claude-plugin/agents/caligrafy-reviewer.md`](../../../claude-plugin/agents/caligrafy-reviewer.md) as the checklist.
- The PHP lint hook: run `php -l` on each PHP file you change.
