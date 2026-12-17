---
name: prototype-source-is-truth
description: When rebuilding ~/www/ici, the design truth is the current src/ (run it), never dist/, docs/, tmp_hub_raw/ screenshots or DESIGN.md alone
metadata:
  type: feedback
---
Port the Connected Insights UI class-for-class from the CURRENT ~/www/ici/src (React + Tailwind), verified against the running prototype (`npx vite` in ~/www/ici), never from dist/, docs/hub, tmp_hub_raw screenshots (they date from Oct 26 and are outdated) or by re-styling from DESIGN.md.

**Why:** on 2026-11-14 the user rejected a first rebuild ("not adhering to the latest version... everything is wrong in the design... you should not be taking what is in distribution folder") because it was modelled on old screenshots.
**How to apply:** check `git log` and file dates of ~/www/ici first; build the app CSS from the prototype's own tokens/Tailwind (ici-future/ui → public/css/ici-app.css); compare side-by-side screenshots with the live prototype before calling a screen done. Related: [[ici-future-rebuild]]
