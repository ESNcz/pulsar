# Pulsar – ESN CZ CMS

Replacement for Satellite 5 (Drupal 10, unsupported since 9 Dec 2026).
One Laravel + Filament app per section, shared code in a Composer package.

## Stack
- PHP 8.5
- Laravel 13, Filament 5 (latest 5.x, Livewire 4), MariaDB/PostgreSQL
- Media: Curator (`awcodes/filament-curator` 5.x)
- Hosting: any PHP 8.5 host (shared hosting, VPS, panel or not); one install per section, no hosting-specific code
- English only (single locale, no translations); same colours for all sections
- Login (now): username + password from `.env`, full access, no roles
- Login (later): OIDC via internal Keycloak, brokered to ESN International OAuth

## Order of work
1. **Phase 1 – Admin basics** (done): setup, pages, partners, SEO, media, activity log, updates
2. **Phase 2 – More admin features** (now): see below
3. **Phase 3 – Frontend**: the visitor website with the ESN look
4. **Phase 4 – Release v1.0.0**: licence, `SECURITY.md`, README for visitors, docs review

Work on one phase at a time; Keycloak login stays "later" (after v1.0.0).

## Repo
- One repo `esn-cz/pulsar`: a single Laravel app with the Filament admin (`/admin`) and, later, the Blade/Livewire frontend
- Every section runs the same code; differences live only in `.env`, the database and `storage/`
- No per-site code changes, ever (keeps updates safe)

## Phase 1 – Admin basics (done)

### Auth
- [x] Login with `ADMIN_USERNAME` / `ADMIN_PASSWORD_HASH` from `.env` (bcrypt hash)
- [x] Rate-limit login; auth behind its own guard so Keycloak can replace it later

### Setup wizard
- [x] `/setup` (open until installed, like Drupal – no token), locked after install (`APP_INSTALLED=true`)
  1. DB connection → test → migrate → write `.env` (`APP_INSTALLED=true` last)
  2. Local section (`sections.json`) or national organisation (`countries.json`), only `state: active`,
     manual code as fallback → `ESN_ORGANISATION_CODE`
  3. Admin username + password, typed or generated (hash to `.env`)
  - same logic as CLI: `php artisan pulsar:install`

### Section data
- [x] Site identified by `ESN_ORGANISATION_CODE`: a section `code` (e.g. `AT-WIEN-UAS`) or a
  national organisation `code` (e.g. `CZ`)
- [x] Organisation data stored in the settings, from the ESN list or entered by hand (setup and CLI); ESN Accounts can
  be blocked by Cloudflare, so nothing depends on it
- [x] ESN Accounts API: the setup downloads the lists and the logo once; "Fetch from ESN Accounts" in Settings →
  Organisation downloads them again, replaces the fields and reports changes; no other calls (no schedule, never from
  visitors' pages). `resources/data/countries.json` + `sections.json` ship with each release as the fallback
- [x] Editable "Organisation" page (Settings → Organisation); frontend use (footer) is Phase 3:
  - name, type, country, member since, email, website, street, postal code, city, cities, latitude/longitude
  - university name and website, national organisation name and website, Facebook, Instagram, X, video
  - logo (uploaded or downloaded, stored by the site)

### Pages
- [x] Fields: title, slug, status (draft/published), blocks, SEO (optional)
- [x] Block builder: Rich text block only (Filament `RichEditor`, TipTap-based)

### Partners
- [x] Fields: logo (Curator), name, description (rich text), category, links (repeater: label + URL)
- [x] Categories: simple managed list
- [x] Order by drag and drop (partners and categories)

### SEO
- [x] Page SEO fields, all optional, in a collapsed section:
  meta title, meta description, keywords, OG image, robots (noindex/nofollow); canonical is always APP_URL + page URL
- [x] Fallback order: page field → derived from content → site default
  - title ← page title (via title template)
  - description ← first ~160 chars of page text, tags stripped
  - OG image ← first image in content, else default
- [x] Default META in Settings: description, keywords, OG image
  (default: organisation logo), robots default. Automatic: canonical from APP_URL, title "Page | organisation name", site name = organisation name,
  OG type website, Twitter card by image, Twitter handle from ESN data, theme colour ESN dark blue
- [x] Output (Blade partial `seo.meta`, used by the Phase 3 frontend): `<title>`, description, keywords, robots, canonical, `og:*`, `twitter:*`

### Other
- [x] Media library (Curator 5, `/admin/media`; files in `storage/app/public`), WebP conversion, logical folders
- [x] Activity log (who changed what): Settings → Activity log, see `docs/activity-log.md`
- [x] `/health` → `{version, organisation_code, last_update, status}` (200 ok / 503)

## Dev tooling
- [x] Laravel Boost (`composer require laravel/boost --dev` → `php artisan boost:install`)
  - MCP server for AI agents: app info, DB schema, routes, logs, Tinker, version-aware docs search
  - add `.mcp.json` + generated guideline files to `.gitignore`
- [x] Pint (formatting) + Larastan (level 5): `composer lint`, run locally before pushing (no CI)
- [x] Conventional Commits
- [x] `.env.local.example` (development) with all custom vars, minimal `.env.example` (production): `ADMIN_USERNAME`, `ADMIN_PASSWORD_HASH`,
  `APP_INSTALLED`, `ESN_ORGANISATION_CODE` (update-check settings are added with the updater)

## Tests (minimal)
- [x] Migrations: `migrate:fresh` + `migrate:rollback` run clean on MariaDB and PostgreSQL (`composer check-migrations`)
  (locally, see `docs/development.md`)
- [x] Update path: install previous release → update to new → `/health` OK (done by hand with locally built releases; automated: `tests/Feature/UpdatesTest.php`, `DatabaseBackupTest.php`)
- No broad test suite for now

## Releases & updates
- [x] Semver tags + GitHub Releases: pushing a `vX.Y.Z` tag builds and publishes the release (`.github/workflows/release.yml`)
- [x] CI builds release zip (vendor + assets) + SHA-256 (`bin/build-release`, attached to each GitHub Release)
- [x] Daily update check (scheduler), "Check for updates" and "Update" (admin approves, scheduler runs it) in Settings → Updates
- [x] Updater: backup → download/verify → symlink switch → migrate → health check → rollback on failure; log per run + history

Phase 1 is done when: fresh deploy → setup wizard → admin logs in → creates a page with rich text and a Partner →
SEO tags render → an update installs from a GitHub release. ✅ Reached Dec 2026 on a real server (0.2.1 → 0.2.3 by
hand, 0.2.3 → 0.3.0 approved in the admin and run by the scheduler).

## Phase 2 – More admin features (now)
In this order:
- [x] Navigation: one menu of links (internal page or external URL, parent link, order), managed in Settings → Navigation or from a page's own form (like Drupal) (`docs/content.md`)
- [x] Homepage choice: Settings → Navigation, or "Set as homepage" in the pages list
- [x] Rich text: text alignment (left, center, right), indent / outdent of list items (nested lists), headings 4 and 5
- [x] Page blocks: image (caption, link, text or full width); text + image (image left or right)
- [x] Collections: Partners under a "Collections" admin group; **Collection** block listing a source (Partners:
  categories, logos or cards layout) with items per page and page numbers / "Load more" / first page only. Sources
  are classes in code (`App\Support\Collections`), so News etc. can follow; rendering is Phase 3

Not planned for now: content types defined in the admin (types stay in code), gallery, button and embed blocks.

## Phase 3 – Frontend
- Tailwind 4 with Blade components; small plain JavaScript where needed (Livewire + Alpine only if a part needs it)
- [x] Design system and UI kit (`docs/design-system.md`, preview at `/styleguide` for admins): ESN colours (text
  only in black, white and dark blue), Kelson Sans / Lato (self-hosted), header with dropdowns and mobile menu, footer from the
  organisation data
- [x] Error pages: 4xx inside the site frame, 5xx standalone (work without database or built assets, also shown during updates)
- The ESN website look (ESN visual identity), one theme, same colours everywhere, section logo from the organisation data
- Uses the SEO partial (`seo.meta`), the organisation data and the content from Phases 1–2
- [x] Navigation from `MenuTree::build()`; homepage at `/` from `Homepage::current()`
- [x] Pages at `/{slug}` with the SEO partial; drafts previewed by logged-in admins
- [x] Partner pages at `/partners/{slug}`; Collection items link to them
- [x] Footer, generated from the organisation data (not edited in the admin), in this order: logo, organisation name,
  address (street, postcode, city, country), email, links to ESN International, the national organisation
  (e.g. ESN Czech Republic) and ESNcard.org, social links (Facebook, Instagram, …)
- [x] Blocks: rich text, image, text and image, collection (Partners as logos, short cards or cards; page numbers or "Load more" that
  also updates `?page=` – no infinite scroll, so the footer stays reachable)
- Sitemap, redirects from old Satellite URLs

## Phase 4 – Release v1.0.0
- [ ] Licence (`composer.json` still says `proprietary` while the repo is public)
- [ ] `SECURITY.md` (how to report a vulnerability privately)
- [ ] README for visitors (what it is, screenshot, requirements, one-command install)
- [ ] Docs review against the code

## Later (after v1.0.0) – Keycloak login
- [ ] Keycloak realm brokering ESN International OAuth
- [ ] OIDC login (Socialite Keycloak provider), map Keycloak roles/groups → CMS roles
  - section board → editor, CZ national → admin
- [ ] Keep `.env` admin as break-glass account only

