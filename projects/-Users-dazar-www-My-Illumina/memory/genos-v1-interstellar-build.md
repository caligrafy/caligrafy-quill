---
name: genos-v1-interstellar-build
description: "GenOS — v1 is the chosen direction; local build in GenOS/prototype on the Interstellar kit extracted from the zip (port 5181, launch \"genos-v1\")"
metadata:
  node_type: memory
  type: project
  originSessionId: 1033e10a-3c0b-4088-a2f3-221f6fab3d8d
  modified: 2026-11-11T00:36:12.323Z
---

On 2026-11-10 the designer chose **v1** (the first Claude Design concept) over Concepts A, B and C, and asked to build it locally with the supplied design system. The build is in `GenOS/prototype/` (Vite + React 19 + Tailwind 4), served on http://127.0.0.1:5181 via the launch entry `genos-v1` in `My Illumina/.claude/launch.json`.

The design system zip (`input/interstellar-static 6.zip`) contains the full Interstellar kit inside its docs bundle. It was extracted to `input/interstellar-kit/` (AGENTS.md rules, 145 `--ios-*` tokens, primitives.tsx), and the nav icons and SideNav spec came from the app bundle.

**Why:** the designer wants v1 built in the real design system, not a Claude Design approximation.

**How to apply:**
- Follow `prototype/AGENTS.md`.
- Side nav works the Interstellar way: 80 px collapsed showing only the toggle ("Expand navigation"), 220 px expanded ("Collapse navigation"), starts collapsed, and hidden during task flows.
- In Tailwind 4, font-size token classes must be `text-[length:var(--ios-font-size-*)]`; a bare `text-[var()]` is read as a color.
- Design system contrast issues (DS-1 to DS-5) are kept and flagged, not overridden.
- Related: [[genos-wiki-living-docs]], [[ici-draft-interstellar]].
