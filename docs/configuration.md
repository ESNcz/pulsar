# Configuration

> 🚧 Partial – update-check settings follow with their feature.
> Every custom variable must also be listed in `.env.example`.

## Admin login

Pulsar has a single admin account, defined in `.env` (no users table). Config: `config/pulsar.php`.

| Variable | Description |
|---|---|
| `ADMIN_USERNAME` | Login name for `/admin` |
| `ADMIN_PASSWORD_HASH` | bcrypt hash of the password – never the plain password |

Generate the hash:

```bash
php artisan pulsar:admin-password      # on servers: php8.5 artisan pulsar:admin-password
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

See [Installation](installation.md).

## Planned
- Update-check settings and failure webhook
