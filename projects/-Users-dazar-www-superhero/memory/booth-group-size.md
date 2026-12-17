---
name: booth-group-size
description: "Hero Booth groups are expected to be at most 4-5 people; don't optimize for 6+"
metadata:
  node_type: memory
  type: project
  originSessionId: 0b4eb0cf-e201-4fb9-a567-d5e951ef38ce
  modified: 2026-11-07T22:07:38.039Z
---

The user expects at most 4 or 5 people in a Hero Booth group (said 2026-11-07). They declined a particle/glow
rendering rewrite aimed at 6-person groups.

**Why:** performance work for 6+ people isn't worth it for their real use.
**How to apply:** size performance tests and fixes for 3-5 people. Known from testing: with 6 people the bottleneck is
GPU blur work (particles with per-particle shadowBlur, then body and helmet glows), not the ML models.
