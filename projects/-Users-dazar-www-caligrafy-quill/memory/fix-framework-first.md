---
name: fix-framework-first
description: "When an app can't do something the framework's way because of a framework gap, fix the framework first (plugin, docs, wiki, update apps), then go back; no app-level workaround"
metadata:
  node_type: memory
  type: feedback
  originSessionId: 90bdfc87-44de-4204-b5c2-03be19e35cf5
  modified: 2026-11-08T15:50:59.309Z
---

When app work hits a gap in Caligrafy, fix it in the framework first, carry it through the plugin, docs and wiki, update the apps, then go back and finish the app work. Don't work around it inside the app, and don't report it as "needs a framework fix" and stop.

**Why:** on 2026-11-08, while moving the apps' routes onto the 2.19 way, I proposed solving framework gaps inside caligrafy.com to keep `framework/` untouched. The user: "no stop. where things should be fixed you should fix them first", then "on caligrafy, the plugin the docs the wiki, u update the apps then you go back and continue this job". Same day they also said "All the routes that can be moved should have been moved already. That was task": finish the whole scope, don't audit and ask.

**Limit:** on 2026-12-01, for YumHour's bell showing only the last N days (an admin setting), I started adding `Notify::$inboxDays` to the framework. The user stopped it: "no i don't want to change the framework for the alerts. 90 days is fine." An app's own setting on top of what the framework already does (here Caligrafy keeps the inbox 90 days) is app work, not a gap. When unsure whether something is a gap or an app setting, ask before touching the framework.

**How to apply:** this is the user's direction for gaps found during app rewrites. It does not cancel [[local-first-no-deploy]]: apps still change locally and ship on an explicit yes. Related: [[framework-changes-need-approval]], [[framework-update-report]].
