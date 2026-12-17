---
name: local-first-no-deploy
description: Build and show every change on a local copy first and let the user try it; never deploy until the user explicitly says to ship/deploy that change after trying it
metadata:
  node_type: memory
  type: feedback
  originSessionId: 90bdfc87-44de-4204-b5c2-03be19e35cf5
  modified: 2026-11-08T06:41:08.313Z
---

The user (2026-11-03): "you should always do it locally first and not deploy to cloud". Again on 2026-11-08, after
I deployed a superhero fix on "Yes, fix superhero" (my question had said "and deploy it"): "you shouldn't have done it
without me explicitly asking you to ship it. i needed to try it locally before".

**Why:** the user wants to try each change themselves on a local copy before it reaches production.

**How to apply:** make the change, run it locally (the app's own dev server, e.g. superhero on localhost:8110, or the
scratchpad cloudtest compose for Cloud on localhost:8155), give the user the local URL to try, then stop. "Fix it" or
"yes" to a fix means fix it locally. Deploy only after the user, having tried it, explicitly says ship/deploy for that
change; never bundle "and deploy" into the fix question. An earlier approval does not carry over. Related:
[[no-production-tests]], [[test-handoff-table]].
