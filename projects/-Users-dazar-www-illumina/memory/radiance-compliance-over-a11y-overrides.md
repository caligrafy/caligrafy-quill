---
name: radiance-compliance-over-a11y-overrides
description: "Never override Radiance components, colors or gradients in prototypes, even to fix accessibility; flag the issue instead"
metadata:
  node_type: memory
  type: feedback
  originSessionId: da96703a-1d57-44db-81ed-5e0ca003a91e
  modified: 2026-11-04T19:09:08.022Z
---

Stay compliant with the Radiance design system, even when that breaks an accessibility rule. Don't override Radiance colors, gradients, component styling or the global header and nav to fix contrast or other WCAG findings.

When a Radiance component causes an accessibility failure, keep the component as it is, record the finding, and flag it to the Radiance team.

**Why:** the user said my contrast fixes changed the design system (the header gradient, the spotlight gradient and the stepper colors), and that this wasn't acceptable (2026-11-04).

**How to apply:** in kit prototypes, use page CSS for layout only. Reach for Radiance components before custom stand-ins. Report accessibility issues caused by the design system as Radiance gaps instead of patching them. Related: [[ici-redesign-project]].
