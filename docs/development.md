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

Both MariaDB and PostgreSQL are supported; every migration must work on both.
Quick check against one engine without editing `.env` (real env vars override `.env`):

```bash
DB_CONNECTION=pgsql DB_PORT=5432 php artisan migrate:fresh && \
DB_CONNECTION=pgsql DB_PORT=5432 php artisan migrate:rollback
```

## Tooling
- Format: `vendor/bin/pint`. A git pre-commit hook (`.githooks/pre-commit`, enabled by `composer install`) runs
  `pint --test` on the staged PHP files and stops the commit on style issues; fix with `vendor/bin/pint --dirty`,
  skip once with `git commit --no-verify`
- Static analysis: `composer analyse` (Larastan, level 5, config in `phpstan.neon`; needs 1G memory)
- Commits: Conventional Commits (`feat:`, `fix:`, `chore:` …), required for readable history and release notes
- Migrations must pass `migrate:fresh` and `migrate:rollback` on MariaDB and PostgreSQL (run locally, see below)

## Tests
`php artisan test` – locally uses in-memory SQLite (`phpunit.xml`). Real env vars win over `phpunit.xml`,
so `DB_CONNECTION=pgsql DB_PORT=5432 php artisan test` runs against PostgreSQL.

## Checks before pushing
No CI workflow yet – run these locally:

```bash
composer lint                        # Pint + Larastan
php artisan migrate:fresh && php artisan migrate:rollback
DB_CONNECTION=pgsql DB_PORT=5432 php artisan migrate:fresh && DB_CONNECTION=pgsql DB_PORT=5432 php artisan migrate:rollback
php artisan test
```

Releases: see [Updates & releases](updates.md).

## AI agents
See [AI agent tooling](ai-tooling.md).
