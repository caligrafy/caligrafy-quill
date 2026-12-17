---
name: framework-fixes-go-to-cali
description: "Framework bugs found in ici-future are not fixed here; \"Cali\" fixes them in the framework"
metadata:
  node_type: memory
  type: feedback
  originSessionId: feb7f2ec-a0f0-4d95-8105-c8efe910e453
  modified: 2026-11-15T00:55:21.272Z
---

When a bug is in the Caligrafy framework (framework/, caligrafer.php, .bin/), don't fix it inside ici-future. Report what you found (file, cause, suggested fix) and stop; the user said "Cali will fix it".

**Why:** on 2026-11-14 I started fixing the wrong port printed by `server start` (Quickstart::dockerPort ignores docker-compose.override.yml) and the user stopped me: "don't do it yourself here."
**How to apply:** for framework bugs, diagnose and summarize only; ask before touching anything outside application/, public/, tests/. Related: [[ici-future-rebuild]]
