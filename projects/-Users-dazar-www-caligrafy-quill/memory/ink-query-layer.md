---
name: ink-query-layer
description: "Caligrafy's thin query layer has NO brand name (not \"Ink\"): it lives on Database::table() and Model::query(); arrays by default, eager loading, opt-in"
metadata:
  node_type: memory
  type: project
  originSessionId: 90bdfc87-44de-4204-b5c2-03be19e35cf5
  modified: 2026-11-08T00:48:25.081Z
---

2026-11-07: the user first picked "Ink", then said "don't call it ink". The query layer has no name of its own: `Database::table('books')->where(...)->with('author')->paginate(20)` and `Book::query()` / static model methods. Docs call it "the query builder" or "queries".

Design agreed:
- a bound-values-only builder: where, whereIn, orderBy, limit, paginate (reads page from input), count, exists, pluck, first, find, search, chunk;
- plain arrays by default, `->models()` on request;
- `with()` eager loading via batched `WHERE id IN (...)`, relations from the `<model>_id` convention or the declared hasMany/belongsToMany;
- withCount, `Database::transaction()`;
- N+1 detection in development only;
- raw SQL stays first-class, existing Model/Database::execute unchanged;
- keep the existing names find/all/search.

Part of the user's two requirements (2026-11-07): beat Symfony's performance on all 16 benchmark measures, and beat Laravel's elegance. Every release is gated by the benchmark: a slower query layer is a bug.

**Why:** the user wants Laravel-level elegance without performance cost and without a new brand to learn.

**How to apply:** never name it Ink in code or docs. Related: [[full-check-before-done]], [[local-first-no-deploy]].
