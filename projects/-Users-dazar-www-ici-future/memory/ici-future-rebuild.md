---
name: ici-future-rebuild
description: ici-future is the Caligrafy Quill rebuild of the Connected Insights React prototype (~/www/ici); local ports, demo login, ship gate
metadata:
  type: project
---
ici-future rebuilds the Connected Insights prototype (~/www/ici, React) in Caligrafy Quill, white-labeled Illumina, styled from ~/www/ici/DESIGN.md (design style `connected-insights`), with MCP on every capability and Snap Cards with a playful "Interstellar play" layer (public/css/ici-snap.css, public/js/ici/delight.js).

**Why:** the user asked for the whole experience rebuilt (2026-11-14) and said "show me before shipping anything".
**How to apply:** never ship/push/commit without the user's go-ahead. Local Docker ports are remapped (8170 app, 8171 phpMyAdmin, 3416 MySQL) in docker-compose.override.yml because 8080/8077/3306 belong to ~/www/myapp. Demo login john.doe / Insights2026! (john and avery are lab directors). Seed data is the migration application/migrations/20261114155519_seed_connected_insights.sql — demo accounts with a published password, which must be decided on before any production deploy. Related: [[user-away-autonomy]]
