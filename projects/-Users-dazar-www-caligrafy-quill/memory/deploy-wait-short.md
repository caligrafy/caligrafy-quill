---
name: deploy-wait-short
description: "Site deploys take ~1 minute: never wrap the Coolify deploy in a long silent poll loop; check status in short separate calls"
metadata:
  node_type: memory
  type: feedback
  originSessionId: 90bdfc87-44de-4204-b5c2-03be19e35cf5
  modified: 2026-11-03T07:37:40.057Z
---

The user (2026-11-03): "waste of time and money again." My poll loop kept treating empty replies as "still running" and stayed silent about 6 minutes after both deploys had finished (about 40 to 60 seconds each).

**Why:** a long loop in one command hides progress and can hang; the user pays for the wait and sees nothing.

**How to apply:** for caligrafy.com and Cloud deploys, start the deploy in one call, then check the status in short separate calls (one curl each, after waiting about 45 seconds), and report as soon as both say finished. Never treat an empty reply as "in progress" more than twice; check the deployment directly instead. Related: [[coolify-tunnel-is-mine]], [[caligrafy-cloud-hosting]].

**Also (2026-11-03):** never deploy hosted apps while Cloud itself is deploying: a `cloud deploy` cut by Cloud's restart (502) left facedetect-app showing "deploying" on Cloud although Coolify had finished. Deploy Cloud first, wait for it, then the apps; if an app stays "deploying", run `cloud deploy` for it once more.

