---
name: ignore-leftover-folders
description: "Leave ~/www/testing, ~/www/radiance-doc_Bkp, ~/www/ici-future and the stale quicktest plugin entry out of checks and reports"
metadata:
  node_type: memory
  type: feedback
  originSessionId: 90bdfc87-44de-4204-b5c2-03be19e35cf5
  modified: 2026-11-24T21:15:37.491Z
---

Ignore these in checks, inventories and reports: `~/www/testing` and `~/www/radiance-doc_Bkp` (old framework clones,
not apps), Claude Code's plugin entry for the deleted `~/www/quicktest`, and `~/www/ici-future`.

**Why:** the user said on 2026-11-13 "ignore the leftovers moving forward", and on 2026-11-24 "we don't care about
ici-future, so you don't have to do much about it".
**How to apply:** skip them in the ~/www scan of [[framework-update-report]] and [[full-check-before-done]]; do not
update or mention them. The real projects then are the framework, caligrafy.com, Cloud and the hosted apps (sports is
arena-sports on Cloud).
