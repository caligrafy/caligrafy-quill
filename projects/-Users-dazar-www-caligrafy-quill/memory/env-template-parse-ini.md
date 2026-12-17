---
name: env-template-parse-ini
description: "framework/settings/.env.example must parse with parse_ini_file: no parentheses or apostrophes in its comment lines; QA reads APP_KEY that way"
metadata:
  node_type: memory
  type: project
  originSessionId: 90bdfc87-44de-4204-b5c2-03be19e35cf5
  modified: 2026-11-15T20:22:45.458Z
---

2026-11-15 (2.26.0 release): new comment lines in `framework/settings/.env.example` with `(...)` and an apostrophe
("the framework's") made `parse_ini_file` fail, so QA's HTTP phase read an empty APP_KEY and 47 checks failed at once
("APP_KEY leaked: did not expect to find ''"). The tooling check ".env templates do not parse with parse_ini_file"
names it.

**Why:** `#` lines are not comments for parse_ini_file; their text is parsed, and `(`, `)`, `'`, `"`, `!` break it.

**How to apply:** write .env template comments in plain words (commas and semicolons are fine); after any edit run
`php -r 'var_dump(parse_ini_file("framework/settings/.env.example") !== false);'`. Also: QA (`qa/run.sh`) needs a
quiet Docker, like the benchmark ([[benchmark-needs-quiet-docker]]), and the framework folder's own `.env` must be
moved aside for it and put back after.
