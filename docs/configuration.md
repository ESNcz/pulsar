# Configuration

> 🚧 Partial – update-check settings follow with their feature.
> Every custom variable must also be listed in `.env.local.example` (development template).

## Templates

| File | For | Contents |
|---|---|---|
| `.env.example` | production (shipped in the release) | comments only – every value is a config default or written by Pulsar (key on the first request, the rest by the installer) |
| `.env.local.example` | development (`cp .env.local.example .env`) | debug on, local Docker database, all Pulsar variables |

On a fresh site nothing has to be prepared: the first web request creates `.env` from `.env.example` with a new
`APP_KEY` (only while `APP_INSTALLED` is not true), then `/setup` or `php artisan pulsar:install` writes the rest.

| Variable | Production | Set by |
|---|---|---|
| `APP_KEY` | random key | first request, or the installer |
| `APP_URL` | the address `/setup` was opened on (CLI asks) | installer |
| `DB_*` | database from the setup form | installer |
| `ESN_ORGANISATION_CODE` | e.g. `CZ` | installer |
| `ADMIN_USERNAME`, `ADMIN_PASSWORD_HASH` | admin login | installer (later `pulsar:admin-password`) |
| `APP_INSTALLED` | `true` – locks `/setup` | installer, last |
| `APP_ENV`, `APP_DEBUG` | `production`, `false` | config default (no line needed) |
| `APP_NAME` | `Pulsar` | config default |
| `LOG_*` | errors in `storage/logs/laravel.log` (Laravel's error log, not the change history) | config default |
| `QUEUE_CONNECTION` | `sync` (no worker) | config default |

## Admin login

Pulsar has a single admin account, defined in `.env` (no users table). Config: `config/pulsar.php`.

| Variable | Description |
|---|---|
| `ADMIN_USERNAME` | Login name for `/admin` |
| `ADMIN_PASSWORD_HASH` | bcrypt hash of the password – never the plain password |

Generate the hash:

```bash
php artisan pulsar:admin-password      # use your server's PHP 8.5 binary if `php` is older
```

It asks for the password twice (or, with `--generate`, creates a random one and prints it once)
and prints the line to paste into `.env`:

```dotenv
ADMIN_USERNAME=admin
ADMIN_PASSWORD_HASH='$2y$12$abc…'
```

> ⚠️ **Keep the single quotes.** A bcrypt hash contains `$`. Without quotes, or in double quotes,
> everything after `$` is read as a variable and login silently fails.

After changing `.env` on a server with cached config, run `php artisan config:clear` (or `config:cache`).

Behaviour:
- If either variable is empty, nobody can sign in.
- Failed logins are rate-limited (5 attempts per minute per IP).
- "Remember me" is disabled – there is nowhere to store the token.
- Changing the hash signs out existing sessions.
- Auth runs through the `pulsar` guard (`config/auth.php`); Keycloak will later replace the provider behind it.

## Installation

| Variable | Description |
|---|---|
| `APP_INSTALLED` | `true` locks `/setup` (404) and `pulsar:install`. Set by the installer. |
| `ESN_ORGANISATION_CODE` | Code of the local section (`sections.json`, e.g. `AT-WIEN-UAS`) or national organisation (`countries.json`, e.g. `CZ`). Set by the installer. |
| `ESN_ACCOUNTS_URL` | ESN Accounts address for the setup download and "Fetch from ESN Accounts" (default `https://accounts.esn.org`). Only for development. |

See [Installation](installation.md).

## Updates

| Variable | Default | Description |
|---|---|---|
| `PULSAR_UPDATE_REPOSITORY` | `ESNcz/pulsar` | GitHub repository whose releases are offered |
| `PULSAR_UPDATE_API_URL` | `https://api.github.com` | GitHub API address – only changed for testing |

Kept releases (3) and database backups (3) are set in `config/pulsar.php`. See [Updates & releases](updates.md#updating-a-site).

## Activity log

| Variable | Default | Description |
|---|---|---|
| `ACTIVITYLOG_ENABLED` | `true` | `false` stops recording (existing entries stay) |

Retention (365 days) is set in `config/activitylog.php`. See [Activity log](activity-log.md).
