---
name: game-visual-quality-bar
description: "For games the user expects AAA-style visuals and the familiar bright look of the genre, not a stylized/subdued art direction"
metadata:
  node_type: memory
  type: feedback
  originSessionId: 7e85c197-0512-46e9-92d9-91af4f46a6b1
  modified: 2026-11-26T23:56:22.156Z
---

For the Flare party card game (UNO-style, built 2026-11-26), the user rejected a first art direction (dark purple stage, gold foil, gem-toned muted cards) as "horrible", "nothing to do with uno" and not modern-video-game quality.

**Why:** they want the instantly familiar look of the genre (bright solid red/yellow/green/blue cards, giant bold numbers) rendered at modern-game quality (real 3D lighting, PBR materials, post-processing), not an "elevated" reinterpretation.

**How to apply:** for game requests, start from the genre's familiar visual language (without copying trademarked designs/logos — say so in one line) and push rendering quality (Three.js with shadows, environment lighting, bloom/DOF/AO, physical card motion). Show screenshots early before building everything on an art direction.
