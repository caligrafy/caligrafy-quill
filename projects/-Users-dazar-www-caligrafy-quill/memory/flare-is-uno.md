---
name: flare-is-uno
description: "The Caligrafy Cloud app \"flare\" is the local folder ~/www/uno; deploy it from there"
metadata:
  node_type: memory
  type: project
  originSessionId: dacc4ac6-000a-4ac5-a0f0-98dc210776bd
  modified: 2026-12-04T15:02:40.269Z
---

The hosted app `flare` on Caligrafy Cloud (https://flare.caligrafy.com) is the project in `~/www/uno`. The names differ, so a scan of `~/www` folders against `cloud apps` does not match them by name.

**Why:** on 2026-12-04 I reported flare as "no folder in ~/www" and left it out of the 2.34.2 deploys; the user corrected me.

**How to apply:** in every framework update inventory, pair uno with flare, and deploy it with `php caligrafer.php cloud deploy flare` from `~/www/uno`. Related: [[framework-update-report]], [[hosted-apps-deploy-through-cloud]].
