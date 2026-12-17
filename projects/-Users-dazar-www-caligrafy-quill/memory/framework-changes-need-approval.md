---
name: framework-changes-need-approval
description: "While working on Caligrafy Cloud, deploy.caligrafy.com or caligrafy.com, ask before changing the caligrafy-quill framework and explain why"
metadata:
  node_type: memory
  type: feedback
  originSessionId: 90bdfc87-44de-4204-b5c2-03be19e35cf5
  modified: 2026-11-01T21:00:28.772Z
---

When the work is on Caligrafy Cloud (~/www/caligrafy-cloud, deploy.caligrafy.com) or caligrafy.com (DoryAzar/caligrafy-quill-site), change only those. Any change to the caligrafy-quill framework repository (framework/, caligrafer.php, claude-plugin/, its wiki, a release) needs Dory's approval first, with an explanation of why the framework must change.

**Why:** on 2026-11-01, while building unlimited accounts on Cloud, I changed framework/core/CloudClient.php and released 2.12.3 without asking (it only fixed how the CLI prints an unlimited account). Dory wants framework releases to be a deliberate decision, not a side effect of site work.

**How to apply:** if a site feature seems to need a framework change, stop, explain what and why (and the alternatives inside the site), and wait for a yes. The contributor skill [[caligrafy-repo-family]] still applies once approved.
