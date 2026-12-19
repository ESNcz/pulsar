# Pulsar – ESN CZ CMS

Replacement for Satellite 5 (Drupal 10, unsupported since 9 Dec 2026).
One Laravel + Filament app per section, shared code in a Composer package.

## Stack
- PHP 8.5 (Hestia default is 8.3: set 8.5 per web domain and use `php8.5` for CLI, cron and deploys)
- Laravel 13, Filament 5 (latest 5.x, Livewire 4), MariaDB/PostgreSQL
- Media: Curator (`awcodes/filament-curator` 5.x)
- Hosting: HestiaCP VPS, one Hestia user per section
- English only (single locale, no translations); same colours for all sections
- Login (now): username + password from `.env`, full access, no roles
- Login (later): OIDC via internal Keycloak, brokered to ESN International OAuth

## Not in v1 (planned later)
Visitor-facing website (Phase 2), Keycloak login, custom collections,
list overview block. Do not add these yet.

## Repo
- One repo `esn-cz/pulsar`: a single Laravel app with the Filament admin (`/admin`) and, later, the Blade/Livewire frontend
- Every section runs the same code; differences live only in `.env`, the database and `storage/`
- No per-site code changes, ever (keeps updates safe)

## Phase 1 – Admin only

### Auth
- [x] Login with `ADMIN_USERNAME` / `ADMIN_PASSWORD_HASH` from `.env` (bcrypt hash)
- [x] Rate-limit login; auth behind its own guard so Keycloak can replace it later

### Setup wizard
- [x] `/setup` (open until installed, like Drupal – no token), locked after install (`APP_INSTALLED=true`)
  1. DB connection → test → write `.env` → migrate
  2. Country + section from bundled `countries.json` + `sections.json` (only `state: active`), manual entry as fallback
  3. Admin username + password (hash to `.env`)
  - same logic as CLI: `php artisan pulsar:install`

### Section data
- [ ] From `sections.json`, identified by `code` (e.g. `AT-WIEN-UAS`):
  - `label`, `email`, `website`, `country`, `cc`, `address.*`, `cities`, `geolocation`
  - `university_name`, `university_website`, `facebook`, `instagram`, `twitter`, `video`
  - `logo` (URL), `joined`, `updated`
- [ ] ESN API is behind Cloudflare → no live calls from servers by default
  - maintainer refreshes the JSON manually, ships it with each release
  - "Import JSON" in admin (paste/upload data saved from browser)
  - live `pulsar:sync-section` only if server access is arranged

### Pages
- [ ] Fields: title, slug, status (draft/published), blocks, SEO (optional)
- [ ] Block builder: Rich text block only (Filament `RichEditor`, TipTap-based)

### Partners
- [ ] Fields: logo (Curator), name, description (rich text), category, links (repeater: label + URL)
- [ ] Categories: simple managed list

### SEO
- [ ] Page SEO fields, all optional, in a collapsed section:
  meta title, meta description, keywords, OG image, robots (noindex/nofollow), canonical URL
- [ ] Fallback order: page field → derived from content → site default
  - title ← page title (via title template)
  - description ← first ~160 chars of page text, tags stripped
  - OG image ← first image in content, else default
- [ ] Default META in Settings: site title, title template (`%s | ESN Brno`),
  description, keywords, OG image, OG type, Twitter card type, Twitter handle,
  robots default, canonical base URL, theme colour
- [ ] Output: `<title>`, description, keywords, robots, canonical, `og:*`, `twitter:*`

### Other
- [ ] Media library (Curator)
- [ ] Activity log (who changed what)
- [ ] `/health` → `{version, organisation_code, last_update, status}`

## Dev tooling
- [x] Laravel Boost (`composer require laravel/boost --dev` → `php artisan boost:install`)
  - MCP server for AI agents: app info, DB schema, routes, logs, Tinker, version-aware docs search
  - add `.mcp.json` + generated guideline files to `.gitignore`
- [ ] Pint (formatting) + Larastan (start at level 5), both run in CI
- [x] Conventional Commits (required by release-please)
- [ ] `.env.example` with all custom vars: `ADMIN_USERNAME`, `ADMIN_PASSWORD_HASH`,
  `APP_INSTALLED`, `ESN_ORGANISATION_CODE`, update-check settings

## Tests (minimal)
- [ ] Migrations: `migrate:fresh` + `migrate:rollback` run clean in CI
- [ ] Update path: install previous release → update to new → `/health` OK
- No broad test suite for now

## Releases & updates
- [x] Semver tags + GitHub Releases (release-please)
- [ ] CI builds release zip (vendor + assets) + SHA-256
- [ ] Daily update check, "Update version" button in admin
- [ ] Updater: backup → download/verify → symlink switch → migrate → health check → rollback on failure
- [ ] Failure alerts via webhook (Slack/Discord/Teams)

## Done (v1) means
Fresh deploy → setup wizard → admin logs in → creates a page with rich text
and a Partner → SEO tags render → an update installs from a GitHub release.

## Later – Keycloak login
- [ ] Keycloak realm brokering ESN International OAuth
- [ ] OIDC login (Socialite Keycloak provider), map Keycloak roles/groups → CMS roles
  - section board → editor, CZ national → admin
- [ ] Keep `.env` admin as break-glass account only

## Later – Content
- [ ] Custom collections (simple field builder, limited field types)
- [ ] List overview block (source, fields, layout, sort, limit)

## Phase 2 – Frontend (later)
- Livewire + Alpine.js, Tailwind or Bootstrap (to decide)
- One ESN theme, same colours everywhere, section logo from JSON
- Sitemap, redirects from old Satellite URLs
