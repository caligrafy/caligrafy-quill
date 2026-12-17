---
name: benchmark-needs-quiet-docker
description: "php-framework-benchmark: Docker's VM (7.65 GB) is filled by ~40 idle project containers; stop them (user said yes once) or the bench MySQL is OOM-killed"
metadata:
  node_type: memory
  type: project
  originSessionId: 90bdfc87-44de-4204-b5c2-03be19e35cf5
  modified: 2026-11-15T03:46:00.768Z
---

2026-11-15, benchmark of Caligrafy 2.25.0 (`~/www/php-framework-benchmark`, `FRAMEWORKS="caligrafy laravel symfony" SUPPLEMENTAL="" CALIGRAFY_REF=v<tag> ./run.sh`): with the user's ~14 project stacks running (about 5.8 GB of the 7.65 GB Docker VM, mostly idle MySQL), `phpbench-mysql` was OOM-killed mid-run and Caligrafy's DB scenario showed thousands of 500s. Not a framework bug. The user agreed to stop every other container for the run and start the same ones after (list them first with `docker ps`, restart that exact list).

Also fixed that day: `scripts/bench.sh` wait_quiet used `grep -v '^phpbench-'` under `set -e` + `pipefail`; with no other container it exited silently. Now `{ grep ... || true; }`.

**Why:** results taken under memory pressure or with busy schedulers are invalid (the 2.25 first runs).

**How to apply:** before a benchmark run, check `docker stats` memory; ask the user before stopping their stacks (they said yes on 2026-11-15, ask again next time), restart them right after. The dashboard is the claude.ai artifact "Caligrafy vs Laravel vs Symfony" (a Dashboard type: data via ArtifactData datasets + uploaded JSON assets). Related: [[ink-query-layer]] (every release benchmark-gated).

Also learned 2026-11-15 (4-CPU runs): with keep-alive off above ~10k rps the wrk client ran out of ports (run 1 16k, runs 2-3 3k); `bench.sh`/`slowmix.sh` now start phpbench-client with tcp_tw_reuse and a wide port range. Run multi-framework loops from a bash script file: the Bash tool's shell is zsh, where `for f in $FW` does not split words. `scripts/slowmix.sh` measures fixed process pools against 1 s waits (`/slow` route in the caligrafy overlay).
