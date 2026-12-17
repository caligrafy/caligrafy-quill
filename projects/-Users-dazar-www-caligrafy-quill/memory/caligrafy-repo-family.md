---
name: caligrafy-repo-family
description: "Layout of the sibling Caligrafy repos in ~/www (framework, wiki, course, course wiki, worktrees) and how they stay in sync"
metadata:
  node_type: memory
  type: project
  originSessionId: 1bc8181a-064d-4d99-a751-70fe217b998c
  modified: 2026-10-31T04:24:10.617Z
---

~/www holds four related git repos (all under github.com/caligrafy), as of 2026-10-30:
- `caligrafy-quill` (branch master): the framework SOURCE, not an initialized project (no application/, no .env). Ships the Claude plugin in `claude-plugin/`.
- `caligrafy-quill.wiki` (master): the framework docs (~37 pages). `claude-plugin/skills/caligrafy/reference/` mirrors it; check with `python3 claude-plugin/scripts/sync-wiki.py ../caligrafy-quill.wiki --check`.
- `caligrafy-quill-course` (branch main): beginner course building "Bookshelf", lessons 00-13, Manual + "With Claude" tracks; `checkpoints/lesson-NN/` overlays; `wiki/` is a copy of the course wiki; `tools/check-pages.py` checks lesson code blocks against checkpoints.
- `caligrafy-quill-course.wiki` (master): published course pages; should be identical to the course repo's `wiki/` folder.
- The sites (2026-11-01), both Caligrafy projects updated with `php caligrafer.php update <version>`: `caligrafy-quill-site` (branch main, DoryAzar/caligrafy-quill-site, caligrafy.com; moved here from a session scratchpad, its Claude plugin source caligrafy-site-e556 re-registered from this folder) and `caligrafy-cloud` (main, DoryAzar/caligrafy-cloud, private, deploy.caligrafy.com). `myapp` (DoryAzar/signlearn) is a test app. Local previews of both sites: docker compose project `preview` in /private/tmp/claude-504/preview (site 8101, cloud 8102), with their own test .env files there.

Feature work has used paired worktrees with the same branch in framework and wiki (`../quill-<x>` + `../wiki-<x>`). Releases: v2.0.0 (2026-10-30) is the first tag; `Caligrafy\Framework::VERSION` and CHANGELOG.md must agree. On 2026-10-30 the user dropped the planned v2.1.0 (prebuilt GHCR Docker image, Pug cache + on-demand sessions) and had all of it discarded: don't resurrect it unless asked.

**Why:** a framework change usually means touching the wiki, plugin mirrors and possibly the course (see CONTRIBUTING.md release process).
**How to apply:** when changing framework behavior, check the wiki page, plugin reference/gotchas, and course lessons/checkpoints that depend on it.
