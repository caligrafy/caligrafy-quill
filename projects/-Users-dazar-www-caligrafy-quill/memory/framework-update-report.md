---
name: framework-update-report
description: "After every framework update, end with a 4-part report - plugin, README/docs/wiki, course, and an inventory of every app's Caligrafy and Claude plugin versions"
metadata:
  node_type: memory
  type: feedback
  originSessionId: 90bdfc87-44de-4204-b5c2-03be19e35cf5
  modified: 2026-11-03T04:17:02.205Z
---

After updating the framework (any release or change to caligrafy-quill), always send the user this report, checked live, never from memory:
1. Claude plugin updated? (plugin.json version, validate --strict, changelog line, the content covers every change, including site behavior the skills describe)
2. README, docs and wiki updated? (README, sync-wiki.py --check "out of date: none", the "Current version" line, release notes page)
3. Course updated? (pinned release, lessons that describe the change, check-pages 0 problems, course wiki identical, pushed)
4. Inventory of all the apps: a table of every ~/www folder with framework/core/Framework.php, its Caligrafy version and the Claude plugin version Claude Code runs there (doctor --only project), plus pushed/deployed state.

**Why:** the user asked for it on 2026-11-02 after twice catching a stale plugin and an outdated course I had called up to date.

**Also (2026-11-02, "i m repeating myself too much here"):** the closing message of the update work, including after the deploys finish, IS the full four-part report, unasked. Never a short status table instead of it.

**Also (2026-11-03, "oh god...what about the course?"):** item 3 is not the version pins and check-pages: grep the course's lessons (and the plugin's skills, idea/design/deploy included) for every behavior the release changed (an error, an output, a container, a fallback) and fix the prose too. Same for item 1: check each skill, not only the reference pages.

**How to apply:** the caligrafy-contributor skill's final report section lists the same four parts and the inventory command. Related: [[plugin-copy-always-current]].

**Inventory by scan, not from a fixed list (2026-11-06):** find folders with `~/www/*/framework/core/Framework.php`. My earlier reports used a fixed list and left out `testing` and `radiance-doc_Bkp`: plain clones of the framework repo with no `vendor/`, not apps. Report them separately.

**Full composer audit in every project (2026-12-09, "I thought you did that already"):** the inventory includes `composer audit --locked` of each project, every package, not a grep for the package the release changed. On 2026-12-07 I counted only PHPMailer advisories per app and told the user audit was clean, while 10 apps with web push (`add push`) still locked web-token/jwt-library 4.2.4 and spomky-labs/pki-framework 1.6.3 with advisories. `caligrafer update` runs composer update only for packages the release changes, so an app's own add-on packages (web-push, stripe, groq, webauthn) are fixed with a `composer update <pkg> --with-dependencies` in that app.
