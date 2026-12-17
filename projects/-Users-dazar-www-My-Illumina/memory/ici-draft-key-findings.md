---
name: ici-draft-key-findings
description: "In ici-draft, data collections (Cases, case Findings) must share the Cases toolbar paradigm via design-system/react/collection-toolbar.tsx"
metadata:
  node_type: memory
  type: feedback
  originSessionId: 541d165e-8509-4914-b492-54ed0092f8ca
  modified: 2026-11-10T02:34:15.057Z
---

The designer wants every data view in the ICI prototype to follow the Cases paradigm: table/card view toggle, search, labelled Filters side panel, Group menu that works in both views (Table group cards), Show/hide columns in table view, quick filter chips, and removable filter tokens with Clear all. On 2026-11-09 these were promoted to `ici/src/design-system/react/collection-toolbar.tsx` and used by both Cases and the case Findings tab.

**Why:** they rejected a findings-specific Cards/Table pill plus summary chips as a duplicate paradigm, and a "funnel" summary that pointed to inconsistent targets.
**How to apply:** for any new list or collection in ici-draft, reuse collection-toolbar pieces instead of inventing toggles or filters; don't add summary widgets whose links lead to different or empty places. The case tab is named "Findings", not "Key findings". Related: [[ici-draft-interstellar]].

Findings tab structure the designer insists on (2026-11-09): four titled sections in order (Genome-wide biomarkers, Key findings, Pertinent negatives, Low coverage); a Gene view / Therapy view switch on the Key findings section header (not the toolbar), plus the toolbar Group menu (both are wanted); groups collapsed by default; group by gene only for genes with more than one finding; no outline around the section; "How key findings are selected" is an info icon next to the summary line, not a text link; Key findings list only what is on the report, including findings that need review. Finding totals must match on every surface: read them from `data/findingTotals.ts` (derived from buildReportFindings), never from LabCase.findingsReported / findingsToReview.
