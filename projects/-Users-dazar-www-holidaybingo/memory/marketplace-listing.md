---
name: marketplace-listing
description: Holiday Bingo marketplace submission (2026-11-15) and how the local walkthrough had to be set up
metadata:
  node_type: memory
  type: project
  originSessionId: fa4725fd-eadc-4fab-ad01-9a9c31a8802b
  modified: 2026-11-16T02:04:58.421Z
---

Holiday Bingo was submitted to the Caligrafy marketplace on 2026-11-15 (title "Holiday Bingo", price window $39–$99, 5 screenshots in .caligrafy/marketplace/).

A fresh separate Docker project (`-p holidaybingo-marketplace`) starts with no `caligrafy` database: create it in the mysql container, then run both create_db.sql scripts (Auth, Bingo) through `php caligrafer.php sql` in dev-box before the app works. The Playwright walkthrough script needs the host key in localStorage (`bingo:host:<code>`), so create the game through the home form.

Screenshot lessons (the user rejected the first set as "cropped wrong" and asked for the welcome lobby): every shot must show a whole screen. Use six players so the list and recap fit, and a short show title (the stage title truncates past about 12 characters at 1280 wide). Take the stage at 1280x800. Take the home and player pages in a larger window of the same shape (1920x1200, or 2400x1500 for the whole home page), then shrink them; CSS zoom leaves black bands around the backdrop. Put the stage lobby first. Playwright `ctx.route` serves https://holidaybingo.caligrafy.com from localhost:18080, with the headers x-forwarded-host and x-forwarded-proto=https, so the join link shows the real address and nothing touches the live app.

**Why:** a resubmission after changes will need the same walk.
**How to apply:** reuse this setup for `/caligrafy-quill:marketplace`. See [[holiday-bingo-decisions]].
