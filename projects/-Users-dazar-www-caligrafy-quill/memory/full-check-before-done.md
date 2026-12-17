---
name: full-check-before-done
description: "Never call a release or update done before a complete check: every project by scanning ~/www, every wiki page and course lesson read against the change, every live deploy verified"
metadata:
  node_type: memory
  type: feedback
  originSessionId: 90bdfc87-44de-4204-b5c2-03be19e35cf5
  modified: 2026-11-07T22:30:09.313Z
---

The user (2026-11-07): "you are missing a lot of things. the quality of your work is regressing" — after I missed the course's migrations lesson, wrong wiki statements (tests/ and application/ "loaded on every request"), mythorbust in the update list, and put the banner on every new page.

**Why:** they rely on "done" meaning everything everywhere is right; each miss costs them a round of checking my work.

**How to apply:** before saying a release or update is finished:
1. Projects: scan `~/www/*/framework/core/Framework.php` (not a remembered list); every app found there is updated, checked, pushed and deployed (only the clones `testing` and `radiance-doc_Bkp` stay, as the user chose). Cloud apps: compare with `php caligrafer.php cloud apps`.
2. Docs: read every wiki page and every course lesson and checkpoint against the change (subagents in parallel for breadth, then verify each finding), not keyword greps. Release notes stay historical.
3. Live: every deploy's commit = git HEAD, and locked apps still `[password protected]`.
Related: [[framework-update-report]], [[banner-only-readme-and-home]], [[plugin-copy-always-current]].
