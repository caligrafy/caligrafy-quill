---
name: holiday-bingo-decisions
description: "Product decisions for the Holiday Bingo team game (Teams delivery, AI host, face fun, priorities)"
metadata:
  node_type: memory
  type: project
  originSessionId: ec504b6b-f378-431d-a8e2-ecc39b7351fd
  modified: 2026-11-15T23:23:32.748Z
---

Holiday Bingo (this folder) is a Caligrafy Quill app for the user's work team on Microsoft Teams, built 2026-11-15.

- Delivery: option A, a web app with a link. The host shares the stage window in Teams with "Include sound"; players use their phones or laptops. No native Teams app.
- Event date not set yet (as of 2026-11-15); expect 10-20 players; real prizes, entered per round by the host.
- Game modes: number (J-O-L-L-Y) and picture rounds, with patterns that change by round.
- The AI host speaks and shows captions; Claude via anthropic-ai/sdk (BINGO_MODEL, default claude-opus-5-5, effort low), with scripted fallback lines.
- Face fun, both kinds: effects on the Teams gallery the stage captures, plus Elf-ie snapshots from players. Detection only, never recognition. "Vision" (gallery frames sent to Claude) is opt-in, off by default.
- The user's priorities, in their words: "wow", "amazed by its intelligence", "performance is key… fast and nimble".

**Why:** these were the user's explicit choices and priorities.
**How to apply:** keep new features in this frame (no native Teams app unless they ask), keep every AI call off the critical path of a draw, and keep face features opt-in and on-device.
