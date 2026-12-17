---
name: hosted-apps-deploy-through-cloud
description: "Redeploy apps hosted on Caligrafy Cloud through Cloud itself, never Coolify's API, or the dashboard never shows them deploying"
metadata:
  node_type: memory
  type: feedback
  originSessionId: 90bdfc87-44de-4204-b5c2-03be19e35cf5
  modified: 2026-11-03T04:14:47.780Z
---

Apps hosted on Caligrafy Cloud (formcoach, facedetect-app, signlearn, pricepilot, superhero...) must be redeployed through Cloud: `php caligrafer.php cloud deploy <name>` from the app's folder, or the Deploy button on its page at deploy.caligrafy.com. Only caligrafy.com and Cloud itself are deployed with Coolify's API (POST /api/v1/deploy).

The user's rule (2026-11-02): "from now on you should not deploy the apps through coolify. only caligrafy.com and Cloud but the other apps should be done through cloud deploy. no more mistakes like that"

**Why:** on 2026-11-02 I redeployed the five hosted apps with Coolify's API; Cloud tracks "deploying" in its own `apps` table (status, last_deployment, Cloud.php) only for deploys it starts, so the user saw no deploying status on deploy.caligrafy.com and found it weird.

**How to apply:** after a framework update, push each hosted app, then deploy it through Cloud as its owner; check its page shows Deploying then Running. Related: [[caligrafy-cloud-hosting]], [[framework-update-report]].
