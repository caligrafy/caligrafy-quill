---
name: caligrafy-quill-mobile
description: "Give a Caligrafy Quill project an iOS and Android app (2.27.0+): php caligrafer.php mobile <name> creates public/<name> (Vue + Capacitor 8, the native ios/ and android/ projects), Route::mobile signs its user in through the site (PKCE, a personal access token, CORS) and the app calls the capabilities as that person, push notifications reach the phones through Notify (Apple APNs, Firebase), and the store builds go to TestFlight and Google Play with fastlane, on a Mac or on GitHub Actions. Also walks the owner through the accounts, tools and secrets the stores need. Use when: The user wants a mobile, phone, tablet, iPhone, iPad, Android, iOS, App Store or Google Play app of their Caligrafy project, push notifications on phones, to run the app on a simulator or a phone, to publish it to TestFlight or Google Play, or to set up their Apple or Google developer accounts and signing for it."
---

<!-- Written by the Caligrafy Quill release from AGENTS.md and claude-plugin/ (qa/build-agent-files.php in the framework repository): change those, not this file. -->

# Caligrafy Quill: mobile

This is the `mobile` skill of the Caligrafy Quill plugin, for coding agents other than Claude Code. Its full text is
[`claude-plugin/skills/mobile/SKILL.md`](../../../claude-plugin/skills/mobile/SKILL.md), at the root of this project: read it now, in full, and follow it.

It was written for Claude Code. Where it names something only Claude Code has, do this instead:

- `/caligrafy-quill:<name>` is another skill of this folder, `caligrafy-quill-<name>`: read and follow it.
- `${CLAUDE_PLUGIN_ROOT}` is the folder `claude-plugin/` of this project.
- `AskUserQuestion`, a question card or "ask the user" means asking in the conversation and waiting for the answer.
- A subagent or the `caligrafy-reviewer` agent: run `php caligrafer.php check --json`, fix what it reports, then
  review the change yourself with [`claude-plugin/agents/caligrafy-reviewer.md`](../../../claude-plugin/agents/caligrafy-reviewer.md) as the checklist.
- The PHP lint hook: run `php -l` on each PHP file you change.
