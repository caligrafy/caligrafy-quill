---
name: ssh-first-git
description: "For git.illumina.com repos and Spark install instructions, always use SSH first and HTTPS only as the fallback"
metadata:
  node_type: memory
  type: feedback
  originSessionId: 5602c48b-0881-4900-9717-dbe1a61b973f
  modified: 2026-11-04T17:22:43.675Z
---

Always use SSH first (`git@git.illumina.com:<owner>/<repo>.git`), then HTTPS as the documented fallback, for any git.illumina.com clone, remote, marketplace URL or install instruction (Spark READMEs, wiki, rollout/managed settings, project settings, doctor).

**Why:** the user's Mac has a working SSH key for git.illumina.com but no HTTPS credentials; `claude plugin marketplace add https://…` failed with "unable to get password from user". The user then asked for SSH-first everywhere (2026-11-04).

**How to apply:** write SSH URLs by default; add the HTTPS fallback (`gh auth login --hostname git.illumina.com` + `gh auth setup-git`) right after. Prism's own sign-in (device flow, HTTPS + token) is separate and unaffected. Related: [[spark-plugin-project]].
