---
name: ici-draft-one-component-style
description: In ici-draft every component must have one style app-wide; conventional actions are icon-only IconButtons from the Interstellar design system
metadata:
  node_type: memory
  type: feedback
  originSessionId: 541d165e-8509-4914-b492-54ed0092f8ca
  modified: 2026-11-10T03:00:01.476Z
---

The designer wants one style per component across the whole ICI prototype. Use the Interstellar design system's component when it exists; when a page defines its own, promote it into the local design system (`ici/src/design-system/`) and reuse it. Conventional actions (comment, fine-tune, info, more actions, group, columns, legend, edit, close) are icon-only `IconButton`s (`design-system/react/primitives.tsx`, `iconButtonClass` for menu triggers), with lucide icons at 16px; counts go in the IconButton badge, not as text.

**Why:** on 2026-11-09 they flagged that the case header buttons and the finding card buttons looked different ("Comment, fine-tune, info should all be the same").
**How to apply:** before adding any button, chip, toggle or panel in ici-draft, check primitives.tsx and collection-toolbar.tsx first; never hand-roll a new class string for an existing role. Related: [[ici-draft-key-findings]], [[ici-draft-interstellar]].
