---
name: validate-before-ship
description: The user wants to review and approve a built feature before Claude ships or deploys it
metadata:
  node_type: memory
  type: feedback
  originSessionId: df3f3c82-6569-48a1-a1dc-77c0fb20dd2c
  modified: 2026-11-02T04:15:47.676Z
---

Build and test the feature, show the user what it does and what tradeoffs remain, wait for their explicit approval, and only then ship (GitHub + Caligrafy Cloud).

**Why:** the user said "validate with me for approval then ship" and approved only after reviewing the result.
**How to apply:** do the whole build without stopping, including fixing review findings, then ask once before shipping. Don't ask for approval of the plan up front, because the user cut off a plan-approval question to give requirements directly. Related: [[faceauth-app-shipped]].
