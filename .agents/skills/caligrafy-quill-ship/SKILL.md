---
name: caligrafy-quill-ship
description: "Put the current Caligrafy Quill project online at https://<name>.caligrafy.com without handing the work to the user: commit, create the GitHub repository and push (SSH first, then HTTPS, then a browser approval), sign in to Caligrafy Cloud with a browser approval (no token to copy), create the app, add its deploy key, deploy and check it. The user only approves in the browser and says yes before credits are spent. Use when: The last step of /caligrafy-quill:idea, or the user asks to ship, publish, push and deploy, put the project online, \"create the repo and deploy it\", or to redeploy after a change. For a readiness check only, or the user's own server (Coolify, Docker), use the deploy skill."
---

<!-- Written by the Caligrafy Quill release from AGENTS.md and claude-plugin/ (qa/build-agent-files.php in the framework repository): change those, not this file. -->

# Caligrafy Quill: ship

This is the `ship` skill of the Caligrafy Quill plugin, for coding agents other than Claude Code. Its full text is
[`claude-plugin/skills/ship/SKILL.md`](../../../claude-plugin/skills/ship/SKILL.md), at the root of this project: read it now, in full, and follow it.

It was written for Claude Code. Where it names something only Claude Code has, do this instead:

- `/caligrafy-quill:<name>` is another skill of this folder, `caligrafy-quill-<name>`: read and follow it.
- `${CLAUDE_PLUGIN_ROOT}` is the folder `claude-plugin/` of this project.
- `AskUserQuestion`, a question card or "ask the user" means asking in the conversation and waiting for the answer.
- A subagent or the `caligrafy-reviewer` agent: run `php caligrafer.php check --json`, fix what it reports, then
  review the change yourself with [`claude-plugin/agents/caligrafy-reviewer.md`](../../../claude-plugin/agents/caligrafy-reviewer.md) as the checklist.
- The PHP lint hook: run `php -l` on each PHP file you change.
