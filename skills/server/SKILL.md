---
name: server
description: Start, stop or check the Caligrafy Quill Docker development server (dev-box on 8080, phpMyAdmin on 8077, MySQL on 3306) via .bin/caligrafer / docker compose, checking for port clashes and .env Docker settings first.
when_to_use: The user asks to start, stop, restart, run or check the Caligrafy server, Docker containers, phpMyAdmin or the local MySQL of a Quill project, or the app is unreachable on localhost:8080, a port is already in use, or PHP cURL in Docker fails with "self-signed certificate in certificate chain" (corporate TLS proxy).
argument-hint: "<start|stop|status>"
metadata:
  internal: true
---

> Directory edition of the Caligrafy Quill plugin. Every Caligrafy project carries the full plugin in `claude-plugin/`: when one is open, read the files named below there; otherwise, at their GitHub addresses.

# Caligrafy dev server

Action: `$ARGUMENTS` (default `status`). Read [gotchas.md](https://raw.githubusercontent.com/caligrafy/caligrafy-quill/master/claude-plugin/skills/caligrafy/reference/gotchas.md) G3, G11, G12, G25, the Troubleshooting section below and the Docker section of [api-reference.md](https://raw.githubusercontent.com/caligrafy/caligrafy-quill/master/claude-plugin/skills/caligrafy/reference/api-reference.md).

## status
```bash
docker ps --format '{{.Names}}\t{{.Status}}\t{{.Ports}}'
docker compose ps            # from the project root (or the legacy: docker-compose ps)
```
Report which services of this project run, their host ports, and the URLs (app `http://localhost:<dev-box port>`, phpMyAdmin `http://localhost:<pma port>`, root/root).

## start
**A project that was never set up** (no `application/`, or no database, framework tables or `/mcp` route): prefer
`.bin/caligrafer quickstart` (add `--example` for the Tasks example). It does steps 1-6 below plus the database, the
framework tables and the `/capabilities` and `/mcp` routes, and every step can be run again. Since 2.6.0 it picks the
server like `server` does: a running local Apache (MAMP, XAMPP: `httpd`; LAMP: `apache2`) with PHP installed is used
as it is (the project must be in its web folder; quickstart reads MAMP's settings and asks for the MySQL settings with
the stack's defaults; run without a terminal, as Claude does, it skips the database unless `--db-defaults`: check
which MySQL answers on the port first), else Docker; `--local` / `--docker` chooses (G86). A Composer user starts with
Composer's `create-project` of `caligrafy/caligrafy-quill` into a new folder (https://getcomposer.org/doc/03-cli.md#create-project), which prints the next command. It asks before `initialize` deletes `.git` (G25); never pass `--yes` without the user's OK.

1. **Docker running?** `docker info >/dev/null 2>&1` - if not, ask the user to start Docker Desktop.
2. **Compose command.** Prefer `docker compose` (the Compose v2 plugin: what `.bin/caligrafer` and `caligrafer.php` use when `docker compose version` answers); fall back to the legacy `docker-compose` only when it does not. The commands below use `docker compose`.
3. **Ports.** Read the host ports from `docker-compose.yaml` (defaults 8080 dev-box/prod-box, 8077 phpmyadmin, 3306 mysql). For each:
   ```bash
   lsof -nP -iTCP:<port> -sTCP:LISTEN
   docker ps --format '{{.Names}} {{.Ports}}' | grep ':<port>->'
   ```
   If a port is taken by something that is not this project's container, do NOT stop the other process. (Since 2.24.0 `quickstart` and `server start` print the remapped ports themselves, G78, G160; on an older project use the remapped port.) Propose remapping the host side (e.g. `8081:80`, `8078:80`, `3307:3306`) in a `docker-compose.override.yml` (see Troubleshooting) rather than in the committed `docker-compose.yaml`, apply it only after the user agrees, and use the new ports in every URL you report.
4. **`.env` for Docker** (G11, `.env` overrides compose env). If `.env` exists check, without printing secret values:
   - `DB_HOST=mysql` when `DB_ACTIVATE=true`;
   - `APP_ROOT=` empty (the dev-box serves the project at the web root);
   - `APP_KEY` / `API_KEY` present.
   Propose fixes; edit only with the user's OK.
5. **Initialization.** If `application/` or `vendor/` is missing, `.bin/caligrafer server start` will run Composer's install of its packages (https://getcomposer.org/doc/03-cli.md#install-i) and `caligrafer initialize`, which can delete `.git` (G25; since 2.9.2 only with `--yes` or a yes in the terminal, and other `.bin/caligrafer` commands never initialize, G95). If the folder is a git repo, warn and ask first; alternatively run Composer's install of its packages (https://getcomposer.org/doc/03-cli.md#install-i) and `cp -r framework/settings/application ./application` manually and create `.env` from `framework/settings/.env.docker`, then set `APP_ROOT=` (empty: that template has `APP_ROOT=caligrafy-quill`, which is right for `prod-box` only).
6. **Start** from the project root:
   ```bash
   .bin/caligrafer server start
   ```
   It only starts Docker when no local `httpd` (MAMP/LAMP) process is running; if one is, either stop it or run directly:
   ```bash
   docker compose up -d dev-box
   ```
   The first start builds the image (about 5 minutes: system libraries over HTTPS, then the PHP extensions gd, intl, zip, pdo_mysql, bcmath); later starts take seconds because `server start` (`docker compose up -d`) never rebuilds an existing image. So an image built before a release that changed `docker/Dockerfile` keeps the old setup (2.35.1 added composer to it) until it is rebuilt: `.bin/caligrafer server rebuild`, or `docker compose up -d --build dev-box` (the data stays in the MySQL volume). (`dev-box` mounts the project, so code edits are live; `prod-box`, used by `.bin/server` when PHP is not installed, copies the code into the image and needs a rebuild for every change.)
7. **Verify**: `curl -s -o /dev/null -w '%{http_code}\n' http://localhost:<port>/` (expect 200) and report the app, phpMyAdmin and MySQL (`host 127.0.0.1`, port, `root`/`root`) endpoints. First MySQL start can take ~20 s; retry before declaring failure.

## stop
```bash
.bin/caligrafer server stop      # = docker compose stop
```
Use `stop`, never `down`, unless the user explicitly wants containers removed: the MySQL service has no named volume, so after `down` a new container starts with an empty database (the old data stays orphaned in an anonymous volume).

## Troubleshooting

Run the read-only health check first: `docker compose exec dev-box php caligrafer.php doctor` (inside the container, so
that `DB_HOST=mysql` resolves and the network is the app's; `php caligrafer.php doctor` without Docker). It reports
PHP/extensions, `.env`, keys (masked), the database, OpenAI/Groq keys and models, the Agent provider (`AGENT_PROVIDER`; Ollama on the host is `http://host.docker.internal:11434/v1` from the container), Stripe, Coinbase, Watson and SMTP, with
one fix per problem and hints for TLS, DNS and timeout errors. `--only openai,groq` limits it, `--json` for parsing.
Never paste its output's masked keys back into `.env`.
`SKIP Packages: composer is not installed here` inside Docker means the dev image predates 2.35.1: rebuild it
(`docker compose up -d --build dev-box`) and run `doctor` again (G193).

### Image build "Killed" / "cannot allocate memory" during apt-get
On some slow or proxied (corporate) networks, `apt-get install` in `docker/Dockerfile` grows to several GB while retrying downloads and Docker kills it. Tell the user: raise Docker Desktop's memory (Settings, Resources), stop other containers (only builds that are the user's own), retry, or build on another network. Do not delete existing images to "start fresh": an existing image is the fallback. For the framework's QA suite, `QA_NO_BUILD=1 ./qa/run.sh` reuses an existing `quillqa-web` image.

### Port already taken: remap without editing docker-compose.yaml
Put personal port changes in `docker-compose.override.yml` at the project root (compose merges it automatically; it is
not in `.gitignore`: propose adding it so personal settings are not committed). `!override` replaces the port list instead of appending to it (Compose 2.24+):
```yaml
services:
  dev-box:
    ports: !override
      - "8081:80"
  phpmyadmin:
    ports: !override
      - "8078:80"
  mysql:
    ports: !override
      - "3307:3306"
```
Without `!override` compose keeps `8080:80` too and still fails on the taken port. Then `docker compose up -d dev-box`
and report the new URLs.

### "SSL certificate problem: self-signed certificate in certificate chain" from PHP in Docker
`caligrafer doctor` reports it as `FAIL ... self-signed certificate in certificate chain` with a pointer here. Symptoms: OpenAI/Groq/Stripe calls return empty responses or that cURL error (`api_success` false, `httpRequest()`
returns null) for some hosts, while `curl` on the Mac works. Cause: a corporate TLS inspection proxy (Zscaler,
Netskope, Palo Alto...) re-signs HTTPS traffic with a corporate root CA that macOS trusts (System keychain) but the
Debian-based `php:8.5-apache` image does not. Never "fix" it with `CURLOPT_SSL_VERIFYPEER => false`.

1. Confirm from the container:
   ```bash
   docker compose exec dev-box curl -sS -o /dev/null https://api.openai.com/v1/models   # fails: self-signed certificate in certificate chain
   docker compose exec dev-box sh -c 'openssl s_client -connect api.openai.com:443 -showcerts </dev/null 2>/dev/null | grep "i:"'   # issuer = corporate CA
   ```
2. Export the corporate root CA (public certificate, not a secret) from the System keychain; ask the user for its
   name if the issuer above does not make it obvious (Keychain Access > System > Certificates):
   ```bash
   mkdir -p docker/certs
   security find-certificate -c "<Corporate Root CA name>" -p /Library/Keychains/System.keychain > docker/certs/corporate-root-ca.crt
   ```
   The file must contain `-----BEGIN CERTIFICATE-----` and have the `.crt` extension (update-ca-certificates ignores other names).
3. Mount it and refresh the trust store before Apache starts, in `docker-compose.override.yml` (not committed):
   ```yaml
   services:
     dev-box:
       volumes:
         - ./docker/certs/corporate-root-ca.crt:/usr/local/share/ca-certificates/corporate-root-ca.crt:ro
       command: sh -c "update-ca-certificates && exec apache2-foreground"
   ```
4. `docker compose up -d --force-recreate dev-box` and re-run the curl of step 1 (expect no error, HTTP 401 without a
   key is fine). PHP cURL uses the system store, so no php.ini change is needed. Propose adding `docker/certs/` to `.gitignore`.
