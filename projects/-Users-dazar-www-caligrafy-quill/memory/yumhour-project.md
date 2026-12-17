---
name: yumhour-project
description: "YumHour, the user's EatClub-style off-peak restaurant deals service (name, brand, decisions, rollout) started 2026-11-25 in ~/www/yumhour"
metadata:
  node_type: memory
  type: project
  originSessionId: 90bdfc87-44de-4204-b5c2-03be19e35cf5
  modified: 2026-11-25T00:46:32.220Z
---

YumHour (yumhour.com was unregistered on 2026-11-25; the user must register it and get a trademark clearance) is the
user's equivalent of Australia's EatClub: restaurants post hour-by-hour discounts for empty tables, diners claim a deal
and pay at the restaurant (no prepaid vouchers, no online payment for diners). Three parts to build with Caligrafy:
marketing website, web app (diners, restaurant dashboard, admin), iOS/Android apps (Route::mobile, push).

Decisions (2026-11-25): name YumHour (over FeastHour, TableWink, HangryHour); revenue = % commission of each confirmed
bill (restaurant enters the bill amount with the diner's code); pilots in Beirut, Dubai, one US city and one European
city (which ones not chosen yet), everything else on waitlist; countries online (Stripe card on file) or offline
(monthly invoice marked paid: cash, transfer, Whish/OMT in Lebanon); EN/FR/AR (RTL) at launch.
Brand (v1, colors rejected 2026-11-25: the user avoids red/orange/green, which read as semantic): plate-clock logo with a bite, fork and knife at ten past ten; Tomato #FF4D2E, Butter #FFC93C, Mint #22C38E,
Midnight #1D1A3A, Cream #FFF6E9; Baloo 2 + Baloo Bhaijaan 2 headlines, DM Sans + Tajawal body; tagline "Good food.
Better hours."; board in ~/www/yumhour/brand/brand-board.html. v2 (brand-board-v2.html) keeps the logo, offers palettes Grape Soda,
Blueberry Milk, Ube Night, and makes animation + illustration a brand pillar (Uber Eats-like): the Yum Gang food
characters with moods, animated key moments (loading, grab a deal, notification, countdown, empty, tables filling).

v4 (brand-board-v4.html, 2026-11-25): the user chose Grape Soda (light) + Ube Night (dark mode) and rejected the Yum Gang
characters as childish; wants Uber Eats quality. v4 = editorial top-down food illustration (no faces, grain, soft
shadows), calm motion, Bricolage Grotesque + Inter + Readex Pro (Arabic). Boards must work without scripts (the user's
viewer does not run JS): CSS-only toggles and looping animations.

Built 2026-11-25 (local only, ~/www/yumhour, git main, http://localhost:8095, own ports 8095/8098/3318 via
docker-compose.override.yml): Caligrafy 2.28.0 (language support added to the framework for it), 28 capabilities in
application/services/Yum, pages in application/views/Yum (site, city deals, restaurant, my tables, restaurant dashboard,
admin), EN/FR/AR in application/lang, tests/YumTest.php (11), sample restaurants in application/models/Yum/seed.sql
(never deployed). Not yet: phone apps, Stripe for online invoices (admins mark card payments by hand), deploy, real US
and European pilot cities (New York and Paris are placeholders). Framework 2.28.1 (APP_LOCALE template, sign-up mismatch
message, JS client not_json) is ready locally and awaits the user's OK to release.

**Why:** the user wants to launch where online payment is scarce (Lebanon) as well as the US, Europe and UAE, scaling
city by city.
**How to apply:** nothing is built until the user approves the brand board; then build locally, deploy only on a yes
([[local-first-no-deploy]]). Lebanon: Stripe does not support Lebanese businesses. Related: [[caligrafy-services-plan]].

Hosting (2026-11-25): two targets from one private repo DoryAzar/yumhour. Demo = Caligrafy Cloud app `yumhour`
(https://yumhour.caligrafy.com, YUMHOUR_DEMO=1, YUMHOUR_ADMIN_EMAIL = the user's email, APP_LOCALES set as a Cloud
setting because Cloud ignores .env.example, Stripe test keys also in the PAY_*_PRODUCTION slots since Cloud runs as
production; deploy with `cloud deploy yumhour`, the site answers 502 for ~15 s after each deploy). Production = droplet
`yumhour` nyc1 192.241.154.237 (Coolify installed, firewall yumhour-web: 22/80/443), yumhour.com DNS at DigitalOcean
(nameservers moved from GoDaddy), Resend domain yumhour.com sending only; no mailbox for hello@yumhour.com yet.
Production LIVE 2026-11-25 at https://yumhour.com: Coolify on the yumhour droplet (reach it with ssh -L 8001:localhost:8000 root@192.241.154.237; API token in droplet-backups/yumhour-coolify-token.txt; project/app/db ids in ~/www/yumhour/.caligrafy/production.json; set up by .caligrafy/provision-production.py, git-ignored, resumable, --deploy redeploys; the .env backup is droplet-backups/yumhour-prod.env and is the .env mounted in the app), fresh MySQL, mail from hello@yumhour.com through Resend (MAIL_RATE_PER_HOUR=300). Stripe LIVE since 2026-11-25: real account YumHour acct_1UfYUjGmKtWIX2Fu (the sandbox's parent), activated with Postcart LLC's details (payments and payouts on), Connect live; secret key 'yumhour.com server' (full access; Stripe now names new secret keys rk_live_); live webhook we_1UfhXRGmKtWIX2FuVWNxYMnx -> /stripe/events (checkout.session.completed, .async_payment_succeeded, account.updated, Your account only). Keys in droplet-backups/yumhour-stripe-live-*.txt and yumhour-stripe-webhook-live.txt; .caligrafy/stripe-live.sh (owner pastes keys) and stripe-live-apply.py (puts them in the .env, --deploy). The load balancer checks /ping (Traefik ping on the http entrypoint). The user's company network (Illumina, Palo Alto filter) blocks yumhour.com: check it from the droplet (ssh ... curl), not from this Mac.
Stripe sandbox acct_1UfURJGv91gPm6SJ: Connect destination charges + Express, branding done; activation is the user's.
Payment model in the app: per-country pay methods (app, card, cash last); commission or in-app (Stripe Connect).
Real-restaurant demo (demo.sql, 130 restaurants + logos in public/uploads/demo): loaded on the Cloud demo 2026-11-25 at the user's request (sql run in the container, pictures copied into its uploads volume); each restaurant page there says demo listing, not a partner. Never on yumhour.com.
