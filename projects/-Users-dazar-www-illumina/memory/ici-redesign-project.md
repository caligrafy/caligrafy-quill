---
name: ici-redesign-project
description: "Connected Insights (ICI) redesign: where the sprint 3 prototype and wiki live in ~/www/illumina, how they're built and run, and the decisions made"
metadata:
  node_type: memory
  type: project
  originSessionId: da96703a-1d57-44db-81ed-5e0ca003a91e
  modified: 2026-11-04T19:36:19.970Z
---

The user leads design on the Connected Insights (ICI) redesign, a renovation project. Design sprint 3 is in December 2026.

**Prototype**
- The source is in `~/www/illumina/ici-sprint3/`: a copy of the sprint 1 React/Vite prototype with the sprint 2 changes. It follows its own `AGENTS.md` design rules.
- `npm run build:prototype` there writes the static build to `prototype/`, which Spark's start page links.
- The old Radiance 4 kit prototype and its generator are archived in `.archive/`.
- `~/www/ici` is the sprint 1 original. Never touch it.

**Wiki**
- Spark builds it with `spark.mjs wiki`. Run `tools/link-docs.py` first; it links IDs and file names.

**Running it locally**
- Double-click `Open Connected Insights.command`. It rebuilds `prototype/`, runs `spark serve`, and opens the start page (`/`), the prototype (`/prototype/`) and the wiki (`/wiki/`).

**Why:** the user wants context, requirements and specs, design brief, product strategy, value proposition and key UI features kept up to date throughout. The prototype and the documentation must be fully clickable.

**How to apply:**
- After design changes, update the matching `.spark/outputs` pages (bump version, add a change-log row), run `link-docs.py`, then run `spark.mjs wiki`.
- Run Spark's newest `check-prototype.mjs`. It rejects page CSS that restyles Radiance classes.

**Decisions (2026-11-04)**
- Show both storylines: breast cancer on the Pillar panel, and pediatric glioma.
- Use ESMO ESCAT levels.
- Demo cases have about 25 variants with 4 key findings.
- Keep Radiance over accessibility overrides (RC-01 to RC-04). See [[radiance-compliance-over-a11y-overrides]] and [[ici-jira-self-hosted]].
