---
name: spark-plugin-project
description: "xd-spark workspace builds \"Spark\", Illumina XD's Design in Code Claude plugin; layout, key constraints and open decisions as of 2026-11-04"
metadata:
  node_type: memory
  type: project
  originSessionId: 5602c48b-0881-4900-9717-dbe1a61b973f
  modified: 2026-11-04T22:12:41.841Z
---

/Users/dazar/www/xd-spark holds source material (design-in-code_skills, radiance4-docs, uxp-studio, prism, design-in-code-process) plus `spark/` — the marketplace `illumina-xd` with the plugin at `spark/plugins/spark` (built 2026-11-04, v0.1.0).

Key constraints discovered:
- Radiance 4 has NO code library yet (Figma + docs only); UXP Studio uses Radiance 3.8 `rad-*`. Spark's interim rule lives in `skills/radiance4/references/code-strategy.md`.
- The user does not want the original UX-Design `prism` / `uxp-studio` repos touched. Claude changes live in forks `spark-prism` and `spark-uxp-studio`, all three repos on git.illumina.com under `dazar/` (pushed 2026-11-04; `upstream` = originals, push disabled). spark-prism's changes are untested (no bun locally).
- Writing `.claude/settings.json` files is blocked by the auto-mode classifier. Since 2026-11-04 the user has an allow rule `Edit(//Users/dazar/www/xd-spark/spark-uxp-studio/.claude/settings.json)` in ~/.claude/settings.json, so that one file can be edited directly with Edit (keep it in sync with `spark/docs/templates/spark-uxp-studio-settings.json`). Other settings files still need the user.
- Skill descriptions must stay short (~250–350 chars) or skills drop out of the listing (seen with 28 skills).

**Why:** user wants an easy-install plugin for designers, Radiance 4 compliant, with light gates.
**How to apply:** regenerate the Radiance pack with `spark/tools/build-radiance-pack.mjs` when docs change; keep the `.spark/` output contract (see [[spark-output-contract]]) stable.
- Every Spark release must bump `version` in plugin.json and marketplace.json; installed plugins only update when the version changes (0.1.0 → 0.2.0 on 2026-11-04 fixed a stale install).
- Prototyping: Claude Design is the default; designers have no Artifactory, so "design in code" uses Spark's zero-install Radiance 4 kit (`spark.mjs kit`, `check-prototype.mjs`). UXP Studio is for engineers with Artifactory only.
- User rule (2026-11-04): Radiance compliance is never traded for another rule (a11y included); conflicts go to the designer as decisions (`spark.mjs conflict`). Every living doc and every doc/spec the user asks for must land in the project wiki (`wiki/`, built by scripts/wiki.mjs). Prototypes and wiki must be runnable locally (`spark.mjs serve`, preview skill). Released as 0.3.0.
- Onboarding (0.5.0, 2026-11-04): the user rejected the gamified "Spark Quest" and its claude.ai artifact (deleted). They want a static HTML guide in the distribution, Radiance 4 look (built on the kit, Illumina header), about Radiance more than Spark, that detects activity with no "done" buttons, offered in EVERY new project, and linked from the wiki's Getting started. Built as plugins/spark/onboarding/ (index.html, guide.js, Start here.command, sample-brief.md) + scripts/guide.mjs; ~/.spark/guide/ gets status-machine.js / status-project.js. Distribution: repo onboarding/ and dist/Design-in-Code-Get-started.zip for SharePoint/Teams (zip not posted yet). Test with SPARK_HOME pointing at a scratch folder.
- DESIGN.md (0.6.0, 2026-11-04) is now maintained in Spark (`skills/radiance4/references/pack/DESIGN.md`; build-radiance-pack.mjs keeps it), not copied from radiance4-docs. A pre-release Radiance 4 theme exists: `@radiance-design-software/theme` 3.7.18-next, `.rad-theme-v4--light`, restyles 21 `<rad-*>` components (seen in ~/www/Interstellar/node_modules). ~/www/Interstellar and ~/www/ici are the user's prototypes with `--ios-*` tokens, not official; Figma wins. Interstellar's `.npmrc` has a committed Artifactory token (told the user).
- In shell heredocs that carry Markdown with backticks, always quote the delimiter (<<'EOF'); an unquoted one ran backtick text as commands once.
- Headless `claude -p --permission-mode bypassPermissions` eval runs are blocked by the classifier; leave evals for the user to run.
- Spark's own guardrails are active in this session: put commit messages in a file (`git commit -F`) if they mention Prism-Projects, and test hook payloads from files, not inline command text.
