---
name: load-testing-jollygames
description: "How to load-test Holly Jolly Game Day at 70 players: the dev container on macOS is the bottleneck, use the prod container"
metadata:
  node_type: memory
  type: project
  originSessionId: bac91ea0-d015-4ba0-b339-39533377f90e
  modified: 2026-12-05T09:12:45.541Z
---

Load tests of the game day (tests/load/simulate.mjs) must run against the production container, not dev-box: on macOS the dev-box bind mount makes PHP boot take ~7s per request under 70 concurrent clients (handler itself ~5ms). Measured 2026-12-02: dev p50 7s vs prod p50 7-10ms.

**Why:** the slowdown is the Docker file mount, not the app; testing on dev gives false alarms.

**How to apply:** `docker compose up -d --build prod-box` (rebuild after code changes: it copies the code), then `node tests/load/simulate.mjs --url http://localhost:8243/caligrafy-quill --players 80 --fast` (since 2026-12-03 the default is 80 players and the run includes the Elfie Booth with real JPEG uploads from tests/load/fixtures, Deck the Jokes and the beat-by-beat ceremony). The app lives under /caligrafy-quill in that image. create_event is throttled 20/hour per IP: `docker compose exec -T dev-box php caligrafer.php cache clear` resets it between runs. Ports: site 8241, phpMyAdmin 8242, prod 8243, MySQL 3486.


A ~4s burst of slow event_pulse calls at the very start of a run (all bots begin polling at once) is Apache prefork growing from StartServers 5, not the app; it clears within seconds (2026-12-03 run: p95 11ms afterwards).

**prod-box is not Cloud's image** (docker/Dockerfile prod-php, not the root Dockerfile): Apache defaults (150 workers, keep-alive on, no start.sh). Under 80 bots plus status-file reads it queues and drops connections, and local MySQL hits "Too many connections" (fix for the session: `docker restart jollygames-prod-box-1`, then `SET GLOBAL max_connections=600` in the mysql container). Fine for correctness and request counts, not for latency.

**The real limit is Caligrafy Cloud: a quarter of a CPU and 256 MB per app** (docs 20-putting-it-online). The live site tops out at ~40-55 PHP requests/s whatever PHP_PROCESSES is (16 tried 2026-12-05: no gain, reverted). The async server (ASYNC=on) did not help either at 0.25 CPU (one worker, blocking DB). Only real check: `node tests/load/simulate.mjs --url https://jollygames.caligrafy.com --players 80 --fast --wait 20` (no --print-key needed), then purge with a one-time job ([[cloud-one-off-jobs]]). Don't end the test game day: ending emails recaps to the bots' example.com addresses.

Phones read a static status file (public/uploads/jolly/live/<CODE>.json, written after each commit, padded to 160 bytes against Apache's stat-then-open race) and call event_pulse only when needed (core.js Sync.peek); the bots mirror it. Live 80-bot result 2026-12-05: tap p50 0.44 s / p95 1.2 s, pulse p50 0.40 s (from 1.2-1.6 s before).

Live load-test latencies are noisy and include ~0.3 s of network round trip from the Mac (idle curl ~0.29 s): two 80-bot runs on 2026-12-06, status-file reads every 0.6 s vs every 1 s, gave taps p50 0.77 vs 0.86 s and host_command p50 0.77 vs 0.56 s, no clear winner. Compare runs taken back to back, never against old numbers. Kept 1 s (fewer requests); the post-phase-change spread is 0.8 s (was 1.5 s).
