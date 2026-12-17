---
name: no-git-in-mytest
description: The myTest Caligrafy project must never be committed; git was removed on purpose
metadata:
  node_type: memory
  type: project
  originSessionId: c878cedd-cbad-4901-b6df-fc05873bdf80
  modified: 2026-10-25T21:34:39.535Z
---

On 2026-10-25 the user had `.git`, `.github` and all `.gitignore` files removed from /Users/dazar/www/myTest and said it "should never be committed". It was a clone of caligrafy/caligrafy-quill, used as a local playground for a simple auth app.

**Why:** the user does not want this test project under version control or pushed anywhere.
**How to apply:** never run `git init`, commit, or offer to commit/push here. `.env` is no longer git-ignored, which is moot without git but matters if anyone re-inits.
