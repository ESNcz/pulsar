# Installation

Two equivalent ways, sharing the same logic (`app/Setup/Installer.php`):
the **setup wizard** at `/setup`, or the **CLI** `php artisan pulsar:install`.

Both do, in this order:
1. **Database** – MariaDB or PostgreSQL; the connection is tested first.
2. **Organisation** – a **local section** (country, then section from `sections.json`) or a
   **national organisation** (from `countries.json`); only `state: active`. Or enter the code manually.
3. **Admin** – username + password (typed, or generated with the ✨ button / the CLI's "Generate" question),
   stored only as a bcrypt hash – save a generated password right away.
4. Run migrations, then write `.env`: `DB_*`, `ESN_ORGANISATION_CODE`, `ADMIN_USERNAME`,
   `ADMIN_PASSWORD_HASH`, generates `APP_KEY` if missing, and finally
   sets `APP_INSTALLED=true`. A failed step leaves setup unlocked, so it can be run again.

After that `/setup` returns 404 and `pulsar:install` refuses to run.

## Requirements
- PHP 8.5 (`php8.5` on HestiaCP) with `pdo_mysql` or `pdo_pgsql`, `intl`, `zip`, `gd`
- An empty MariaDB or PostgreSQL database
- `.env` writable by the PHP user (the installer edits it)

## Option A – setup wizard
1. Upload the release and create `.env`:
   ```bash
   cp .env.example .env
   php8.5 artisan key:generate
   ```
2. Open `https://<site>/setup` and follow the three steps. `/admin` redirects there until installed.
3. Sign in at `/admin`.

> ⚠️ **Install right after deploying.** Like Drupal's installer, `/setup` has no password: until
> setup is finished, anyone who opens it can choose the database and create the admin account.
> If the site has to wait, use Option B (CLI) instead, or keep it unreachable until you install.

## Option B – CLI
```bash
cp .env.example .env
php8.5 artisan pulsar:install
```
Same questions in the terminal.

## Organisation list
The organisation list is bundled with each release in `resources/data/` (the ESN API is behind
Cloudflare, so servers don't call it). The maintainer refreshes both files from the ESN accounts API
export before a release.

Fields used (all others are kept for later features):

| File | Fields |
|---|---|
| `sections.json` – local sections | `code` (e.g. `CZ-BRNO-VUT`), `label`, `cc`, `state` |
| `countries.json` – national organisations | `code` (e.g. `CZ`), `label`, `country` (country name for the section picker), `state` |

Only `state: active` is offered (expelled, withdrawn and merged organisations are skipped).

A code may appear twice (e.g. an `expelled` and an `active` record); only the active one is used.
If the files are missing or empty, the installer asks for the section code manually.

## Sessions and cache
Sessions and cache are stored in files (`storage/framework`), so the wizard works before any
database exists. No session/cache tables are needed.
