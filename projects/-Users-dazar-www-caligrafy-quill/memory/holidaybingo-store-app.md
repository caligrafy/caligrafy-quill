---
name: holidaybingo-store-app
description: "Holiday Bingo iOS/Android app (com.caligrafy.holidaybingo) built and tested 2026-11-24; TestFlight waits on Apple approving the user's developer membership"
metadata:
  node_type: memory
  type: project
  originSessionId: 90bdfc87-44de-4204-b5c2-03be19e35cf5
  modified: 2026-11-24T23:45:06.844Z
---

Holiday Bingo's phone app lives in ~/www/holidaybingo/public/phone (Capacitor 8, bundles public/bingo via
scripts/build-www.mjs; store name "Holiday Bingo", bundle id com.caligrafy.holidaybingo; logo in marketing/app-icon).
Tested 2026-11-24 in one game: iPhone 18 Pro simulator hosting, Android emulator playing. Live site runs 2.27.2 with
Route::mobile (CORS only, no accounts) and Cloud lets app origins through the trial gate.

**Why:** the user wants to sell it on the App Store and Google Play and test it on TestFlight first; their Apple
Developer membership was still pending on 2026-11-24, so they could not register the bundle id or create the app.
**How to apply:** when they say Apple approved them, have them do: Xcode Settings > Accounts sign-in, register the
App ID at developer.apple.com, create the app in App Store Connect (SKU holidaybingo); then `npm run release:ios`,
archive and upload, add them as an internal tester. Google Play (paid app, closed test rules G180) comes after.
Related: [[open-items-after-2-26]].
