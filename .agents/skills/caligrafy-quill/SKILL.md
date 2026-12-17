---
name: caligrafy-quill
description: "Expert knowledge of the Caligrafy Quill PHP MVC framework (Caligrafy\\Controller, Caligrafy\\Model, Route, Request, Auth, Pug/Phug views, GUMP validation, caligrafer CLI, Docker dev server, Vue client apps, Stripe/Coinbase payments, OpenAI/Groq/Watson AI, open models (Llama) through Together, Fireworks, OpenRouter or Ollama, FaceDetect, ML, and the build-once layer: services and capabilities served to web pages, REST, the JS client and AI agents over MCP, with personal access tokens and an audit log, the query builder (Database::table, Book::where), the declarative routes (Route::form, Route::auth, Route::webhook, Route::download, Route::action with web-only capabilities and Caligrafy\\Web), Snap Cards and the assistant (Route::snap(): every capability as a card, an assistant that… Use when: The working directory contains caligrafer.php, framework/core/Controller.php or application/config/routing/web.php; the user mentions Caligrafy, Quill, caligrafer, Phug/pug views, Caligrafy Vue apps, FaceDetect or MlCore."
---

<!-- Written by the Caligrafy Quill release from AGENTS.md and claude-plugin/ (qa/build-agent-files.php in the framework repository): change those, not this file. -->

# Caligrafy Quill: caligrafy

This is the `caligrafy` skill of the Caligrafy Quill plugin, for coding agents other than Claude Code. Its full text is
[`claude-plugin/skills/caligrafy/SKILL.md`](../../../claude-plugin/skills/caligrafy/SKILL.md), at the root of this project: read it now, in full, and follow it.

Then read the references it lists before writing code: `claude-plugin/skills/caligrafy/reference/api-reference.md`
(exact signatures) and `gotchas.md` (verified pitfalls). `AGENTS.md` has the rules of every project.

It was written for Claude Code. Where it names something only Claude Code has, do this instead:

- `/caligrafy-quill:<name>` is another skill of this folder, `caligrafy-quill-<name>`: read and follow it.
- `${CLAUDE_PLUGIN_ROOT}` is the folder `claude-plugin/` of this project.
- `AskUserQuestion`, a question card or "ask the user" means asking in the conversation and waiting for the answer.
- A subagent or the `caligrafy-reviewer` agent: run `php caligrafer.php check --json`, fix what it reports, then
  review the change yourself with [`claude-plugin/agents/caligrafy-reviewer.md`](../../../claude-plugin/agents/caligrafy-reviewer.md) as the checklist.
- The PHP lint hook: run `php -l` on each PHP file you change.
