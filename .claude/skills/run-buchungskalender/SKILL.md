---
name: run-buchungskalender
description: Build, start, run, and drive the Buchungskalender (PHP/MariaDB booking calendar) via Docker Compose. Use when asked to run or start the app, test it end-to-end, smoke-test a change, create an admin, check the mail log, or interact with the running app.
---

PHP 8.5 + Apache + MariaDB 10.11 in Docker Compose. Drive the running app with
`.claude/skills/run-buchungskalender/smoke.sh` — a `curl` script that registers a user,
approves it as admin, logs in, books, checks overlap rejection and the mail log,
then deletes the booking. All paths are relative to the repo root.

Verified on macOS (Docker 29.7) — no local PHP needed, everything runs in containers.

## Prerequisites

- Docker with Compose v2 (`docker compose`), daemon running.
- Ports 8000 (app) and 3307 (MariaDB) free.

## Setup

`.env` is required (compose refuses to start without `DB_NAME`, `DB_USER`, `DB_PASSWORD`,
`MARIADB_ROOT_PASSWORD`). It is gitignored. Create it once with random local passwords:

```bash
[ -f .env ] || sed -e "s/^DB_USER=.*/DB_USER=bk_user/" \
  -e "s/^DB_PASSWORD=.*/DB_PASSWORD=$(openssl rand -hex 16)/" \
  -e "s/^MARIADB_ROOT_PASSWORD=.*/MARIADB_ROOT_PASSWORD=$(openssl rand -hex 16)/" \
  .env.example > .env
```

## Build + start

```bash
docker compose up --build -d
docker compose ps    # db must show (healthy), app Up
```

The schema (`sql/01_schema.sql`) is applied automatically on the **first** start of a
fresh DB volume.

## Run (agent path)

```bash
.claude/skills/run-buchungskalender/smoke.sh
```

Prints `OK:`/`FAIL:` per step, ends with `SMOKE OK` (exit 0) or `SMOKE FAILED (n)` (exit 1).
The last fetched HTML page is kept at `/tmp/bk-smoke.*/page.html` for inspection.
It creates/updates admin `admin-smoke@example.com` / `AdminSmoke123` (override with
`ADMIN_EMAIL`, `ADMIN_PW`) and leaves one approved `gast-*@example.com` user behind.

To drive a single route by hand, reuse the pattern from the script: GET the form page
with a cookie jar, pull `csrf_token` from the HTML, POST to `index.php?action=<action>`
with `curl -L`, then read `<div class="flash ...">` on the resulting page. Actions are the
`match` in `public/index.php` (`do_login`, `do_register`, `create_booking`,
`update_booking`, `delete_bookings`, `approve_user`, …).

Other useful commands:

```bash
docker compose exec -T app php scripts/smoke-test.php           # PHP-level smoke test (6 checks)
docker compose exec -T app tail -n 20 /tmp/buchungskalender-mail.log   # sent mails
```

## Run (human path)

Open http://localhost:8000. Create an admin interactively:
`docker compose exec app php scripts/create-admin.php you@example.com`.

## Stop

```bash
docker compose down        # keep data
docker compose down -v     # also wipe the DB volume
```

## Gotchas

- **Code changes are live without rebuild** — the repo is bind-mounted to `/var/www/html`.
  Only `Dockerfile` changes need `--build`.
- **The DB volume outlives `.env` changes.** MariaDB creates users only on first init of
  `buchungskalender_db-data`. New `.env` + old volume = access denied. The volume may
  hold the user's data — ask before running `docker compose down -v`.
- **Every POST needs a `csrf_token`** from the same session; a POST without first GETting
  a page with that cookie jar fails.
- **Errors come back as HTTP 200** — exceptions are turned into a flash message plus a
  redirect. Check the flash text, not the status code.
- **Piping a password into `create-admin.php`** prints two
  `stty: 'standard input': Inappropriate ioctl for device` lines. Harmless; the admin is
  created.

## Troubleshooting

- **`SQLSTATE[HY000] [1045] Access denied for user 'bk_user'`** from `smoke-test.php`:
  an old DB volume has different credentials (check with
  `docker volume inspect buchungskalender_db-data --format '{{.CreatedAt}}'`). Either
  put the old credentials in `.env`, or — with the user's OK — `docker compose down -v`
  then `docker compose up --build -d`.
