# Pulsar – agent guidelines

Single source of rules for all AI agents (Claude, Codex, Cursor, Copilot, Gemini, Junie, …).
`CLAUDE.md` only imports this file. Shared skills live in `.agents/skills/<name>/SKILL.md`.
Full roadmap and scope: `docs/plan.md`. Documentation index: `docs/README.md`.
When behaviour, config or env vars change, update the matching file in `docs/`.

## Project
- ESN CZ CMS replacing Satellite 5 (Drupal). One Laravel app; every ESN section runs the same code.
- Stack: PHP 8.5, Laravel 13, Filament 5 (Livewire 4), Curator 5.x for media, MariaDB/PostgreSQL.
- Admin lives at `/admin`. Visitor frontend is Phase 2 – do not build it yet.

## Hard rules
- **No per-site code.** Section differences live only in `.env`, the database and `storage/`.
- **English only.** Single locale, no translation layer.
- **Stay in scope.** Not in v1: frontend, Keycloak login, custom collections, list overview block.
- Auth uses its own guard (`.env` admin now, Keycloak later) – keep it swappable.
- No live calls to the ESN API from servers (Cloudflare); section data comes from bundled `sections.json` / `countries.json`.
- Every new custom env var goes into `.env.example`.

## Commands
- Use `php8.5` for CLI on servers (Hestia default is 8.3); locally `php`.
- Format: `vendor/bin/pint`
- Static analysis: `vendor/bin/phpstan analyse` (Larastan, level 5)
- Migrations must survive `php artisan migrate:fresh` and `php artisan migrate:rollback`.

## Git
- Conventional Commits are required (release-please): `feat:`, `fix:`, `chore:`, `docs:`, `refactor:`, …
- Breaking changes: `feat!:` or a `BREAKING CHANGE:` footer.

## Code style
- Follow Laravel and Filament conventions; prefer framework features over custom code.
- Keep migrations reversible.
- Minimal tests: migrations and the update path (see plan). No broad test suite for now.

<!-- Laravel Boost appends its generated guidelines below (between <laravel-boost-guidelines> markers). Do not edit that block by hand. -->
