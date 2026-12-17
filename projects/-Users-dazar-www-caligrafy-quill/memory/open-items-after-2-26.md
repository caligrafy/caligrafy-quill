---
name: open-items-after-2-26
description: "Stashed Caligrafy items (re-confirmed 2026-11-28): Bookshelf/lesson-17 test reruns, launch drafts, phpday proposal, Bluetooth app, marketing draft stash; wallets and store builds wait for the Apple account"
metadata:
  node_type: memory
  type: project
  originSessionId: dacc4ac6-000a-4ac5-a0f0-98dc210776bd
  modified: 2026-11-28T20:44:49.223Z
---

Stashed by the user on 2026-11-15 and again on 2026-11-28 ("All the rest, stash for now"). Bring them up when the
user asks what is next; start none without their go-ahead.

1. **Bookshelf test rerun** (needs a quiet Docker, ask before stopping containers):
   - `php-framework-benchmark/elegance/caligrafy`: 2 of 10 tests fail (testEditAndDelete, testRegistrationAndSignIn).
     Likely cause, read but not rerun: the test setup never ran `application/models/Auth/create_db.sql`.
   - Course `checkpoints/lesson-17` on a fresh clone: 3 of 70 fail (SnapOffersTest auto routine, SnapTasksTest slow
     read and refused inputs). Cause unknown; rerun inside the lesson's own Docker stack.
2. **Launch drafts** for Product Hunt and Reddit (never started).
3. **phpday 2027 call for proposals** on Sessionize: never filled.
4. **The Bluetooth app** the user mentioned ("we will do that later").
5. **Marketing draft** in a `git stash` of caligrafy-quill ("marketing draft: developers.md").

**Waiting for accounts (do later, when they exist):** Apple/Google Wallet member cards (YumHour phase 3: Apple
Developer account, Google Wallet issuer) and the phone apps' store builds (TestFlight, Google Play).

**Why:** the user wants these kept, not lost, but not worked on now.

**How to apply:** list them when asked what remains. Lesson from 2.26.3: `php caligrafer.php update` does not touch a
project's own composer.lock, so a dependency release also needs `composer update <pkgs> --with-dependencies` in each
project. See [[benchmark-needs-quiet-docker]], [[holidaybingo-store-app]], [[yumhour-project]].
