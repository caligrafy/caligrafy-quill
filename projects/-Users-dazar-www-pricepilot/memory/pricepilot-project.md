---
name: pricepilot-project
description: PricePilot app goals and constraints agreed with the user (no MCP, no auto-buy, capture by link/photo/tag/social, live watchlist)
metadata:
  type: project
---

PricePilot (Caligrafy Quill app in /Users/dazar/www/pricepilot), started 2026-11-01.
- No MCP, no purchasing on the user's behalf: alert + one-click "Buy" link to the shop.
- Capture an item from: a product page link / the page being visited, a phone photo, a QR code or tag barcode, a social post link (pick among several items). Recognize, user confirms.
- Then search the web for every shop selling it, show cheapest price and low/high bracket; user sets a target price or bracket.
- The live watchlist is where the innovation must be: easy monitoring, immediate notification + on-page alert with click-to-buy.
- User must approve before shipping (GitHub / Caligrafy Cloud).
See [[build-in-caligrafy-no-mockups]].

State 2026-11-01: v1 built locally (http://localhost:8095, ports remapped in docker-compose.override.yml with a price-checker service). Not shipped; awaiting user approval. Needs GROQ_API_KEY (photo/social recognition). Shopping search switched to Serper (SERPER_API_KEY set by the user on 2026-11-01 via a hidden osascript dialog; 2 credits per shopping search, 2,500 free); SerpApi kept as fallback. Results filtered: exact-name match, variant words, resale sites, low-price outliers; user can drop a shop ('Not this item'). User prefers being walked through key setup with a dialog rather than editing .env. Email alerts off (PRICEPILOT_EMAIL_ALERTS) until address confirmation exists. No faking browsers/bot-check bypass: honest UA + robots.txt.

Shipped 2026-11-01: https://pricepilot.caligrafy.com (running, no end), private repo https://github.com/DoryAzar/pricepilot. SERPER_API_KEY set online by the user (cloud secret set; Claude may not write secrets to Cloud). github.sh push exited 1 silently here; plain `git push origin main` works. Online, prices are checked only while a watchlist page is open (Caligrafy Cloud has no scheduler). 

2026-11-02: online DB reset (one-time application/models/0Reset script, ran at deploy, then removed from git). Accounts now sign in with their email (users.username = lower-cased email); sign-up emails a Notify confirmation link and signs in right away; hits go by push + confirmed email (PpNotify::hit). Per-watch notify_email removed. Email (2026-11-02): Resend SMTP (smtp.resend.com:587, user `resend`, key in MAIL_PASSWORD), sender alerts@caligrafy.com: caligrafy.com is already a verified Resend domain with DNS on DigitalOcean (doctl is signed in), so no new DNS is needed. Set locally and on Cloud (the user ran cloud secret set via `!`; Claude is blocked from cloud secret set and from reading other projects' .env). APP_NAME=PricePilot defined in application/config/config.php. The online test account was deleted (one-time Cleanup script, removed from git). Local and online databases have no accounts (cleaned 2026-11-02).
