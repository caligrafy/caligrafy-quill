---
name: genos-wiki-living-docs
description: "GenOS Foundation project — after every ask, log it and keep the wiki's living docs (Vision, Product reqs, Design brief, Research tracker, UX strategy, requested reports) current"
metadata:
  node_type: memory
  type: feedback
  originSessionId: 1033e10a-3c0b-4088-a2f3-221f6fab3d8d
  modified: 2026-11-10T22:42:08.524Z
---

In `~/www/My Illumina/GenOS` (Spark workspace), every ask must be logged in the designer's words in `.spark/outputs/0-strategy/project-context.md` (the "Latest ask" section and the "Asks log" table, A-nn, newest first) before the work starts. Afterwards, update every affected living doc: vision, product-spec, design-brief, research-tracker, ux-strategy, plus any report they asked for (e.g. key-experiences, and its HTML rendering in `.spark/reports/`). Bump the version, add a change-log row, then rebuild the wiki (`spark.mjs index` runs `wiki/build.mjs`, which sets the page order and shows the latest ask on the Overview).

**Why:** The designer said: "always keep the context of what is being asked. You always keep the latest synthesis of the Vision, Product Requirements, Design Brief, Research tracker, UX Strategy and any other reports that I ask you." The model for it is `~/www/BioInsight-Brainstorm/wiki.zip`.

**How to apply:** Don't publish to Confluence (the designer refused). When they ask for a format, give the HTML file. The PRD hasn't been read yet; when it arrives, reconcile product-spec first. The design system is Interstellar (given), and whether to use it or Radiance 4 is still an open decision. Related: [[ici-draft-interstellar]].
