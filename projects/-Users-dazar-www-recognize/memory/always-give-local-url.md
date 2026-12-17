---
name: always-give-local-url
description: "End every finished change with the local URL(s) to test it (recognize kiosk: http://localhost:8140)"
metadata:
  node_type: memory
  type: feedback
  originSessionId: 990de8db-4f3d-4811-aeeb-c00a85ad49ae
  modified: 2026-11-03T21:17:10.841Z
---

When a change is done, always end the reply with the local URL to test it, even if the live site is also mentioned.

**Why:** the user tests locally after each change and got confused about which URL had the new behaviour (they tested the live site, which did not have the change yet).

**How to apply:** in the recognize project the Docker server runs on port 8140 (docker-compose.override.yml): kiosk http://localhost:8140/, debug view http://localhost:8140/?debug, stand-in preview http://localhost:8140/?simulate, operator http://localhost:8140/manage. Say clearly whether the live site (https://recognize.caligrafy.com) has the change or not. See [[recognize-kiosk-project]].
