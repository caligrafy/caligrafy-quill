---
name: coolify-tunnel-is-mine
description: "The SSH tunnel to Coolify is my job, never the user's - check, open, close it myself"
metadata:
  node_type: memory
  type: feedback
  originSessionId: 90bdfc87-44de-4204-b5c2-03be19e35cf5
  modified: 2026-11-03T04:49:51.672Z
---

The user (2026-11-03): "i don't want to be creating any tunnels. you should do it yourself."

**Why:** I asked the user to open the Coolify tunnel in their terminal when the permission check blocked me, while my own background tunnel (`ssh -f -N -o ExitOnForwardFailure=yes -L 8000:localhost:8000 root@64.227.23.134`) was already running; it confused them.

**How to apply:** before a Coolify API call (caligrafy.com and Cloud deploys only, see [[hosted-apps-deploy-through-cloud]]), check `lsof -iTCP:8000 -sTCP:LISTEN`; open the tunnel myself with that exact command if needed, close it (kill its pid) after the deploy. If the permission check blocks it, never hand it to the user as a task: say it is blocked and point to the permission rule that allows that one command. Related: [[caligrafy-cloud-hosting]].
