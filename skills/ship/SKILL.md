---
name: ship
description: Put the current Caligrafy Quill project online at https://<name>.caligrafy.com without handing the work to the user - commit, create the GitHub repository and push (SSH first, then HTTPS, then a browser approval), sign in to Caligrafy Cloud with a browser approval (no token to copy), create the app, add its deploy key, deploy and check it. The user only approves in the browser and says yes before credits are spent.
when_to_use: The last step of /caligrafy-quill:idea, or the user asks to ship, publish, push and deploy, put the project online, "create the repo and deploy it", or to redeploy after a change. For a readiness check only, or the user's own server (Coolify, Docker), use the deploy skill.
argument-hint: "[app-name] [--public]"
metadata:
  internal: true
---

> Directory edition of the Caligrafy Quill plugin. Every Caligrafy project carries the full plugin in `claude-plugin/`: the files named below by a `claude-plugin/` path are read there, in the project. This edition never fetches instructions from a server.

# Ship: from the code on this computer to an application online

Target: `$ARGUMENTS` (the app name, which is also the GitHub repository name and `https://<name>.caligrafy.com`; the
project folder's name when empty; `--public` for a public repository, private by default).

**Do everything yourself.** The user is never asked to run a command, copy a key or a token, or come back and say
"done". What only they can do happens in their browser, opened for them: approving GitHub's code, approving Caligrafy
Cloud's code, signing up and confirming their email the first time, paying for credits. Tell them in one line what the
page will ask, open it, and keep going as soon as it is approved (the commands wait for it themselves). The one
question you ask is before spending credits.

Never ask for, print or write a password, token or key, and never read `.caligrafy/cloud.json`. Never pipe a command
whose result matters through `tail` or `head`: the pipe hides its exit code (G89); run it whole, in the background when
it is long, and read its output file.

Two places run commands:
+ **this computer** for git and GitHub (the SSH keys, the GitHub CLI and the browser are here):
  `bash claude-plugin/skills/ship/scripts/github.sh ...` (the copy of the plugin in every Caligrafy project)
+ **Caligrafy's commands**: `php caligrafer.php ...` when PHP 8.3+ is on this computer (`php -v`), otherwise in the
  Docker server: `docker compose exec -T dev-box php caligrafer.php ...`. Below, `caligrafer` means whichever works.

## 1. Ready (a few seconds)

```bash
caligrafer version                                     # 2.7.0+ for the browser sign-in (older: upgrade, or the deploy skill)
ls Dockerfile Dockerfile.dockerignore composer.lock    # 2.4.0 projects have them
git ls-files | grep -E '(^|/)\.env($|\.)' | grep -v '\.env\.example$' | grep -v '^framework/settings/'   # must print nothing (.env.php included, 2.19.0+)
caligrafer doctor --only project                       # a WARN "Pages and the API key" must be fixed first (G87)
caligrafer doctor --only packages                      # 2.35.0+: a WARN names libraries with advisories, update them first (G193)
caligrafer check                                       # 2.37.0+: no error (G196); fix each one first
```
+ Every `application/models/*/create_db.sql` runs again online: `CREATE TABLE IF NOT EXISTS`, no `DROP`/`DELETE` (G68).
+ 2.18.0+: `caligrafer migrate status` shows no `changed` migration (G120); `caligrafer test` passes when `tests/` has
  tests; an app that calls `Queue::push` has a `queue_work` job in `application/config/schedule.php` (G121).
+ 2.19.0+, locally, once after the update to 2.19: sign in, sign out and sign up, then send each form from a fresh
  session (`curl` with no cookie, or a private window): the page carries `=csrf()` and the post is not refused with
  3000 (sessions now start only when used). `Route::form` pages show `errors()`/`old()` after a refused post.
  `Book::find()` works on models that do not declare their own `find()` (G122). Nothing to do for `.env.php`: the
  deploy step compiles `.env` at every start (its log line `OK Settings`); `.gitignore` lists `.env.php`.
+ A `Route::webhook` with `'verify' => 'stripe'` needs `STRIPE_WEBHOOK_SECRET` set online with `cloud secret set` (the
  live endpoint's `whsec_...`, G132): ask the user for it, never invent one.
+ A tracked `.env` stops everything: say which file, never its values; it must leave git and its keys be replaced.
+ `git init -b main` when there is no repository; then commit the work (`git add -A`, a clear message).

## 2. GitHub: the repository, pushed

```bash
bash claude-plugin/skills/ship/scripts/github.sh publish <name> [--public]
```
Run it in the background and read its output. It tries, in order, and never stops to ask:
1. **SSH**: the key already on GitHub (`ssh -T git@github.com` says who). Pushing needs nothing more.
2. **HTTPS** with the GitHub CLI's sign-in (`gh auth status`), for this push only (no change to git's settings).
3. **Browser approval**: creating a repository needs GitHub's API, which SSH cannot reach. When the GitHub CLI is not
   signed in, the script asks for the GitHub CLI (https://cli.github.com) when it is missing, starts `gh auth login --web`, opens
   https://github.com/login/device and prints `APPROVE https://github.com/login/device CODE XXXX-XXXX`. Tell the user:
   "GitHub opened in your browser: enter the code XXXX-XXXX and approve." The script goes on by itself once approved.

The last line is `REPO https://github.com/<owner>/<name> PROTOCOL ssh|https CREATED private|public|existing BRANCH <b>`.
`FAIL ... exists with other history` (exit 3): the name is someone else's project of the user's: take `<name>-app` (or
ask for a name) and run it again. Any other `FAIL`: say what it says and what you will try.

## 3. Caligrafy Cloud: signed in by an approval

```bash
test -f .caligrafy/cloud.json && caligrafer cloud account
```
Signed in when it prints the email and credits. Otherwise, in the background:
```bash
caligrafer cloud login
```
It prints a code and `https://deploy.caligrafy.com/cli?code=XXXX-XXXX`, then waits up to 10 minutes. On this computer
it opens the page itself; from the Docker server it cannot, so open it for the user (`open <url>` on macOS,
`xdg-open <url>` on Linux). Tell them: "Caligrafy Cloud opened in your browser: sign in with your email (or create an
account the first time), check that it shows the code XXXX-XXXX, and approve." The command saves the token and prints
`Signed in as ...`. Denied or expired: start it again once, then say what happened.

Caligrafy accounts (the same for caligrafy.com and Caligrafy Cloud) sign in with their email, once it is confirmed:
- **A new account**: *Create account* asks for the email and the password twice, then emails a link. Signing in waits
  for it: the sign-in page says *Confirm your email first* and offers to send the link again. Tell the user to open the
  email from Caligrafy (and to look in spam), then to sign in on the page that is still open; the command keeps waiting.
- **A forgotten password**: *Forgot your password?* on the sign-in page emails a 6-digit code (10 minutes, 5 tries),
  then asks for the code and the new password twice.
- **Too many tries**: sign-in pauses for 15 minutes after 10 failures; *Forgot your password?* still works.
Never ask the user for their password or the code: they type them in the browser.

## 4. The app, its key, its deploy

```bash
caligrafer cloud apps                                  # is <name> already one of the user's apps?
caligrafer cloud create <name> --repo https://github.com/<owner>/<name> --branch <b>
```
+ A taken name (someone else's): `<name>-<owner>` or ask once for another.
+ **Private repository**: create saves the read-only deploy key in `.caligrafy/<name>-deploy-key.pub` (`cloud key <name>`
  prints it again). Add it yourself; it is what lets Caligrafy Cloud read the code, and nothing else:
  ```bash
  bash claude-plugin/skills/ship/scripts/github.sh deploy-key <owner>/<name> .caligrafy/<name>-deploy-key.pub
  ```
  It signs the GitHub CLI in first if needed (the same browser approval as step 2). `KEY added` or `KEY present`.
+ **Settings the app needs** (`OPEN_AI_KEY`, `PAY_*`...): name them to the user; they set each one with
  `caligrafer cloud secret set <name> KEY=value` in their terminal (you never type a real secret), or skip that feature.
  Email needs nothing: an app without its own `MAIL_HOST` sends through Caligrafy Cloud's mail from
  `<name>-app@caligrafy.com`, with the app's name as the sender. Only an owner who wants their own domain sets `MAIL_*`.
+ **Time.** Every new app is free for its first 30 minutes online, from its first deploy (G90). Before deploying an app
  whose free minutes are used (`cloud status <name>` shows no time left, or `deploy` answers *has no time left*), ask
  once: "Keep <name> online for a week (2 credits, you have N)?". On yes: `caligrafer cloud extend <name> week`. Not
  enough credits: `caligrafer cloud credits 5` prints a Stripe page; open it for the user and wait until
  `cloud account` shows the credits.

Then deploy, in the background (several minutes; it waits and exits 1 on a refusal or a failed build):
```bash
caligrafer cloud deploy <name>
```
A failed build prints the end of its log: fix the cause (G69: `composer.lock`; a SQL error in a `create_db.sql` or a migration: `FAIL Database: <migration>, statement n`),
commit, `github.sh push`, deploy again.

## 5. Check it online, then report

```bash
curl -s -o /dev/null -w '%{http_code}\n' https://<name>.caligrafy.com/
curl -s -H 'Accept: application/json' https://<name>.caligrafy.com/<a JSON route of the app>
```
An app its owner locked with a password (`[password protected]` in `cloud status`, G114) answers the page with a `302`
to `deploy.caligrafy.com/unlock/<name>` and the JSON route with a `401`: it is online, report it as such and never ask
for its password.
Online, the legacy API key is off (`LEGACY_API_KEY=false`): a page that still sends it gets `[ERROR 1004] Access Denied:
the legacy API key is turned off` (G87). Pages call their routes with `apiHeaders()` (the session and its CSRF token)
or the generated JS client; programs and agents with personal access tokens. Fix, push, deploy again.

**Phone apps** (2.27.0: a `public/<app>/capacitor.config.json` and `.github/workflows/mobile-<app>.yml`): once the
site is online, the store builds call it. When the repository has the store secrets (`gh secret list` shows
`ASC_KEY_P8` for iOS, `PLAY_SERVICE_ACCOUNT` for Android), ask once "Send <app> <version> to TestFlight and Google
Play?" and on yes run `gh workflow run mobile-<app>.yml -f platform=both` (or `ios` / `android`: only what has its
secrets), then `gh run watch` in the background, and report the run's link. Without the secrets, say in one line that
`/caligrafy-quill:mobile publish` sets up the stores with them; never ask for a store secret.

Report, with the real addresses: the site, the repository, the time left (`cloud status <name>`), and what the user
approved in the browser. After a change later: commit, `github.sh push`, `caligrafer cloud deploy <name>`.
When the project has scheduled jobs (`php caligrafer.php schedule list` lists some), check them once it is online:
`caligrafer cloud jobs <name>` lists them (an error says why they do not run), `cloud jobs <name> run <job>` then
`cloud jobs <name> history <job>` must show `ok` (`running` means the run is still going: look again in a minute; a
`skipped` beside it means the same job was already running when that one started, which is normal for a long job).
With background jobs, the `queue` job (on `queue_work`) must show `ok` in `cloud jobs <name> history queue`.
