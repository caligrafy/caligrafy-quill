---
name: genos-concepts-setup
description: "Where the GenOS (Orchestrator) HTML concepts live, how they're styled, served and exported to PNG"
metadata:
  node_type: memory
  type: project
  originSessionId: 4bf392a4-f141-48bf-a062-29f9500797f2
  modified: 2026-11-05T15:36:49.107Z
---

GenOS Foundation ("the orchestrator") concepts are plain HTML in `concepts/` (Home, Fleet, Cohort pages, gallery `index.html`), styled with the IOS Radiance 4 tokens copied from ~/www/Interstellar into `concepts/shared/genos.css`. Served at http://localhost:5178 by the `concepts` launch config. PNGs go to `concepts/png/` (rendered with Playwright from ~/www/Interstellar/node_modules); each page also has an in-page Download PNG button.

**Why:** The designer reviews ideas side by side and shares PNGs.

**How to apply:** Add every new page to the switcher in `shared/shell.js`, the gallery, and re-render its PNG. Designer preferences so far: happy path only (no failures), side menu collapsed, IOS table/toolbar patterns, keep ethnicity codes as-is. See [[always-give-local-url]].
