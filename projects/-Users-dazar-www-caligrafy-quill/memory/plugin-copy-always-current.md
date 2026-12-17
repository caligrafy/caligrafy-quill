---
name: plugin-copy-always-current
description: "After any Caligrafy release or plugin change, Claude Code's copy of the plugin must be refreshed and checked in EVERY folder, the framework repo included"
metadata:
  node_type: memory
  type: feedback
  originSessionId: 90bdfc87-44de-4204-b5c2-03be19e35cf5
  modified: 2026-11-02T17:55:26.127Z
---

The Claude plugin must always match the latest Caligrafy, in every folder: caligrafy-quill (the framework repo itself), caligrafy-quill-site, caligrafy-cloud, myapp, coach, facedetect, superhero, pricepilot (every ~/www folder with framework/core/Framework.php).

**Why:** on 2026-11-02 I reported "everything is on the latest" while Claude Code still ran plugin 1.25.1 in the framework repo (its files were 1.25.2). The user called it out sharply ("you need to stop making those mistakes").

**Also (2026-11-02, second time called out):** the plugin's *content* must follow every change it describes, not only framework code: when Cloud or caligrafy.com change behavior a skill or wiki page explains (sign-up, sign-in, emails, payouts, deploy flow), grep claude-plugin/skills and the wiki for it, update them, and ship a plugin version + framework patch release before deploying the apps.

**How to apply:** Claude Code runs a copy made at install time, not claude-plugin/. After changing the plugin or releasing, run `php caligrafer.php plugin` in the framework repo, update each app (`php caligrafer.php update` refreshes its copy), then run the check loop in the caligrafy-contributor skill (doctor's `Claude Code plugin` line per folder) before saying anything is up to date. Since then, doctor warns in the framework repo too and the tooling tests fail on a stale copy. Related: [[caligrafy-repo-family]].
