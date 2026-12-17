---
name: radiance4-docs-project
description: radiance-doc repo goal — rewrite Radiance 3 ZeroHeight docs as Radiance 4 MD + build a ZeroHeight-like viewer; context file location
metadata:
  node_type: memory
  type: project
  originSessionId: b499075d-7ebd-45e0-875d-524d8e7b71f3
  modified: 2026-11-04T07:37:34.144Z
---

Started 2026-11-03. Goal: rewrite the Radiance 3 design-system docs (ZeroHeight MD export in `Resources/radiance-autodocs-main/zh-source/radv4/`) as Radiance 4 Markdown, keeping the V3 structure to begin with, and build a ZeroHeight-like web viewer for them.

**Why:** Illumina's Radiance design system moved to v4 (Figma library F8V34zAn43POpRutyAKJ6K); docs are tracked under Jira RAD-13364.

User decisions (2026-11-03): static HTML viewer, Claude generates ALL V4 illustrations itself (pipeline in `radiance4/`: scenes → Playwright PNGs → `viewer/build.mjs` → `dist/`), pilot of 5 pages before the rest.

State 2026-11-04: all 65 V4 pages drafted (+12 V3-pending), 1,129 images; global writing rules in `radiance4/REVIEW-FIXES.md`, authoring guide `radiance4/AUTHORING.md`, overnight log `planning/overnight-log.md`. Nothing committed to git yet.

**How to apply:** Read `planning/context.md` and `radiance4/README.md` first — it holds the full synthesis (sources, precedence, V3 syntax, V4 components/tokens, V3→V4 changes). V3 site is behind Okta SSO (images need the user's browser session). The Interstellar/ici repos approximate Radiance 4 with their own `--ios-*` tokens; Figma variable names are authoritative.
