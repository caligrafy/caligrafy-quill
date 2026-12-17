---
name: snap-prototype-isolated
description: "Snap Cards: prototyped in ~/www/snaplab, promoted into the framework as 2.23.0 (Route::snap) on 2026-11-14; snaplab to be deleted after shipping"
metadata:
  type: project
---

Snap Cards were prototyped in `~/www/snaplab` (2026-11-14, phases 1-5 and many design reviews), then the user said on 2026-11-14 "proceed now to making all the changes the Caligrafy framework needs... then update all apps... ship it... clean up snaplab". The port is Caligrafy Quill 2.23.0: `framework/core/Snap/` (namespace `Caligrafy\Snap`), `framework/services/Snap/SnapCapabilities.php` (23 snap_* capabilities, mcp: false), `framework/views/snap/`, `public/snap/`, `Route::snap()`, `#[Capability(async: true)]`, tables `caligrafy_snap_*` in platform.sql, `php caligrafer.php snap [install|status]`, hints in `application/config/snap.php`, plugin skill `/caligrafy-quill:assistant`, course lesson 17.

**Why:** the user first wanted it stashable ("if it goes nowhere, we can easily stash it"), then approved the promotion.
**How to apply:** Snap work now happens in the framework repo like any feature (contributor skill). snaplab is a throwaway test bed, deleted after the 2.23.0 ship. See [[snap-cards-taxonomy]].
