---
name: faceauth-app-shipped
description: "This project's face+password sign-in app is live at facedetect-app.caligrafy.com (repo DoryAzar/facedetect-app); DoryAzar/facedetect is an unrelated 2022 library repo"
metadata:
  node_type: memory
  type: project
  originSessionId: df3f3c82-6569-48a1-a1dc-77c0fb20dd2c
  modified: 2026-11-02T04:15:44.198Z
---

The face + password sign-in app (public/faceauth, FaceAuthController) was shipped on 2026-11-01 to https://facedetect-app.caligrafy.com from the private repo DoryAzar/facedetect-app (branch main). The name `facedetect` was not used because DoryAzar/facedetect is the user's public 2022 FaceDetect library repo: never push there.

The user's design decisions: password sign-in is the default; face sign-in is immediate 1:N with no liveness challenge; the liveness challenge is only for enrolment; no passkeys; Caligrafy look with the live camera as a full-screen background.

**Why:** a later redeploy or a "make it stricter" request should not undo these choices or push to the wrong repo.
**How to apply:** redeploy with commit, `git push`, then `php caligrafer.php cloud deploy facedetect-app`. Local dev uses ports 8081/8078/3307 (docker-compose.override.yml, git-ignored) because another project holds 8080/8077/3306. The ship skill's github.sh fails on macOS bash 3.2 (empty array under set -u), so push by hand with gh + ssh. See [[validate-before-ship]].
