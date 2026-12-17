---
name: recognize-kiosk-project
description: "The recognize project is a SignLearn touch-screen kiosk for World Usability Day, live at recognize.caligrafy.com"
metadata:
  node_type: memory
  type: project
  originSessionId: 990de8db-4f3d-4811-aeeb-c00a85ad49ae
  modified: 2026-11-03T21:17:15.072Z
---

/Users/dazar/www/recognize is a Caligrafy Quill app: a SignLearn kiosk (learn 3 ASL signs) for World Usability Day (as of 2026-11-03). Live at https://recognize.caligrafy.com, repo github.com/DoryAzar/recognize (private, branch master). Local Docker on ports 8140/8141/3376.

The user declined the original idea of face recognition against Illumina's employee directory; no scraping of insider.illumina.com.

**Why:** an event kiosk; the user iterates on the attract screen (crowd calls, voice, focus on one engaged person) and the operator dashboard (/manage, claimed with CLAIM_CODE).

**How to apply:** the user does not want a named/humanized robot guide. They ship with "ship it" (commit, git push origin master, php caligrafer.php cloud deploy recognize; github.sh push fails silently here, push directly). Always give the local URL: [[always-give-local-url]].
