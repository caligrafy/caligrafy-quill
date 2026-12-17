---
name: caligrafy-quill-docs
description: "User is mastering Caligrafy Quill (PHP MVC framework); its docs live in the GitHub wiki, clonable as a git repo"
metadata:
  node_type: memory
  type: reference
  originSessionId: 822406dc-52c9-44f7-a624-4cc3beba9cda
  modified: 2026-10-25T22:39:04.346Z
---

The user (dazar) wants to become an expert in Caligrafy Quill, a PHP MVC framework with Phug/Pug views, GUMP validation, Vue 3 integration, Stripe/Coinbase payments and AI modules (Watson, FaceDetect, ML5, OpenAI, Groq Agent).

Docs: https://github.com/caligrafy/caligrafy-quill/wiki. Fastest way to read it all: `git clone --depth 1 https://github.com/caligrafy/caligrafy-quill.wiki.git` (35 .md pages, ~270 KB). Source code: https://github.com/caligrafy/caligrafy-quill. The wiki has several internal inconsistencies (Vue 2 vs 3 snippets, `caligrafer app` vs `create`, `is_value` vs `is_valid`), so check the source when a signature matters.

The source repo ships its own Claude plugin (`claude-plugin/`, skill `caligrafy`, `reference/gotchas.md` G1–G33) with source-verified errata. On 2026-10-25 I audited the source and found issues missing from that list: `?app=` path traversal in `views/Client/app.pug`, `uploadFile()` not checking the file extension (RCE), reflected XSS via `$env` in a JS template literal, `Model::update` putting `$id` into SQL unbound (mass UPDATE), `AIController` `constant()` injection that leaks `.env` secrets, a `.env` file that is probably publicly served, the `createCheckout` `$input` bug, and `COMPLETE` dropping the `[insert]` suffix.
