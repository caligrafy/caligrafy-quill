---
name: thorough-work-standard
description: "Before saying done, verify each claim against the real thing; a keyword search is not a review; finish the whole scope"
metadata:
  node_type: memory
  type: feedback
  originSessionId: 90bdfc87-44de-4204-b5c2-03be19e35cf5
  modified: 2026-11-08T18:41:10.882Z
---

The user, 2026-11-08: "we need to make sure that you are more thorough in the way you work. There are lots of slips and missing parts." Same day: "the job is not finished yet if the documentation is not complete."

**Why:** in one day I said every movable route had moved when 30 more could; audited docs with keyword searches and called them complete; said a gap did not affect the nine apps without checking (my search command had failed); stopped to ask or report instead of finishing the scope; left a recipe with the security gap I had just fixed elsewhere; shipped a walk that had silently skipped checks because a table name was wrong.

**How to apply:**
- No "done", "all", "complete" or "not affected" unless that exact thing was checked in this turn; otherwise say what was and was not checked.
- Docs: read every page and lesson against the source, in both tracks; a grep only finds what you already thought of. Same rule as [[full-check-before-done]].
- A fix made in one place: search for the same defect everywhere it can live (framework, recipes, wiki, course, every app) before reporting it.
- Read command output for errors and empty results before trusting it: a failed grep, a skipped test or a zero count is not a pass.
- Test what the person will do: a real browser and the page's own scripts, not only the endpoints.
- Do the whole request without stopping to ask, unless it is destructive or truly the user's decision. Related: [[fix-framework-first]].
