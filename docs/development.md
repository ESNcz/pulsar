# Development

## Rules
Project rules for humans and AI agents live in [`.ai/guidelines/pulsar.md`](../.ai/guidelines/pulsar.md).

## Requirements
- PHP 8.5 (e.g. Laravel Herd), Composer 2
- Node.js + npm
- Docker (databases only – PHP runs natively)

## Local setup
```bash
composer install                     # also generates AI agent files (AGENTS.md, skills, MCP)
cp .env.local.example .env           # development template (.env.example is the production one)
php artisan key:generate
docker compose up -d                 # MariaDB on :3306
php artisan migrate
npm install && npm run build         # also builds the admin theme (Curator styles)
php artisan storage:link             # public/storage for uploaded media
php artisan serve                    # http://localhost:8000/admin
```

Database settings in `.env` (match `compose.yaml` defaults):

```dotenv
# MariaDB (default)
DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pulsar
DB_USERNAME=pulsar
DB_PASSWORD=secret

# PostgreSQL: docker compose --profile pgsql up -d pgsql
# DB_CONNECTION=pgsql
# DB_PORT=5432
```

Both MariaDB and PostgreSQL are supported; every migration must work on both – check with
`composer check-migrations` (below).

## Tooling
- Format: `vendor/bin/pint`. A git pre-commit hook (`.githooks/pre-commit`, enabled by `composer install`) runs
  `pint --test` on the staged PHP files and stops the commit on style issues; fix with `vendor/bin/pint --dirty`,
  skip once with `git commit --no-verify`
- Static analysis: `composer analyse` (Larastan, level 5, config in `phpstan.neon`; needs 1G memory)
- Commits: Conventional Commits (`feat:`, `fix:`, `chore:` …), required for readable history and release notes
- Migrations: `composer check-migrations` (`bin/check-migrations`) – in a throwaway database
  `pulsar_migration_check` on MariaDB and on PostgreSQL (local Docker, started if needed): `migrate:fresh`, then
  `migrate:rollback` of every step (no table may be left – catches a missing or incomplete `down()`), then `migrate`
  again. The dev database is never touched; the throwaway databases are dropped afterwards. ~10 s. Run it after
  adding or changing a migration

## Tests
`php artisan test` – locally uses in-memory SQLite (`phpunit.xml`). Real env vars win over `phpunit.xml`,
so `DB_CONNECTION=pgsql DB_PORT=5432 php artisan test` runs against PostgreSQL.

## Checks before pushing
No CI workflow yet – run these locally:

```bash
composer lint                        # Pint + Larastan
composer check-migrations            # migrations up, down, up on MariaDB and PostgreSQL
php artisan test
```

Releases: see [Updates & releases](updates.md).

## AI agents
See [AI agent tooling](ai-tooling.md).
