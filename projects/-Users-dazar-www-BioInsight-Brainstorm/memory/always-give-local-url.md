---
name: always-give-local-url
description: End every piece of prototype/concept work with the local http URL(s) where the designer can check it
metadata:
  node_type: memory
  type: feedback
  originSessionId: 4bf392a4-f141-48bf-a062-29f9500797f2
  modified: 2026-11-05T16:30:05.732Z
---

Always give the local URL (e.g. http://localhost:5178/fleet-h.html) where the work can be checked, not just the file path.

**Why:** The designer asked for it explicitly (2026-11-05) after receiving file paths only.

**How to apply:** In this project the concepts are served by the `concepts` entry in `.claude/launch.json` (`.claude/serve-concepts.py`, a no-cache static server on port 5178 serving `concepts/`; the plain http.server let the browser show stale pages). Start it with preview_start if it isn't running, then list the http://localhost:5178/<page>.html link for every page changed, plus the gallery at http://localhost:5178/index.html. See [[genos-concepts-setup]].
