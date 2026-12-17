---
name: yumhour-spam-signups
description: Dec 2026 email-bombing bots on yumhour.com forms; cleanup kept only dory.azar@gmail.com and admin@postcart.us; answer was Caligrafy\Human (2.36.0)
metadata:
  node_type: memory
  type: project
  originSessionId: dacc4ac6-000a-4ac5-a0f0-98dc210776bd
  modified: 2026-12-15T23:13:25.905Z
---

From 2026-12-11 bots signed up ~3 an hour on yumhour.com with real strangers' addresses (gmail, yahoo, company
domains, SMS gateways vtext.com and tmomail.net), and for each one also joined the waitlist and asked for a password
reset: subscription/email bombing that made YumHour email strangers. On 2026-12-15 the user had me delete every
production account except dory.azar@gmail.com (admin) and admin@postcart.us, and the whole waitlist (all 88 rows were
bot entries); backup before it: ~/www/droplet-backups/yumhour-prod-before-spam-cleanup-20261215-1456.sql.gz. The demo
yumhour.caligrafy.com had no spam (3 November accounts, one of them anna834@hotmail.com, left alone).

The fix went into the framework (2.36.0, Caligrafy\Human: `human: true`, `=human()`, `Route::auth(['human' => true])`,
Human::once, Turnstile keys optional) and YumHour (every public form, one email per address an hour, nightly
purge_unconfirmed_accounts job).

**Why:** the user wants bots and AI agents blocked from creating fictional accounts on both YumHour sites.
**How to apply:** if spam returns, check the audit log for outcome 'human' and recommend the Turnstile keys (Cloudflare,
the user's account) before anything else; never delete accounts without the user naming who stays. See
[[yumhour-project]], [[fix-framework-first]].
