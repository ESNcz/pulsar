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
2. **Phase 2 – More admin features** (done)
3. **Phase 3 – Frontend** (done): the visitor website with the ESN look
4. **Phase 4 – Release v1.0.0** (now): README for visitors, docs review

Work on one phase at a time. Everything else that is not done is under "Optional" at the end; nothing there blocks v1.0.0.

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

## Phase 2 – More admin features (done)
- [x] Navigation: one menu of links (internal page or external URL, parent link, order), managed in Settings → Navigation or from a page's own form (like Drupal) (`docs/content.md`)
- [x] Homepage choice: Settings → Navigation, or "Set as homepage" in the pages list
- [x] Rich text: text alignment (left, center, right), indent / outdent of list items (nested lists), headings 4 and 5
- [x] Page blocks: image (caption, link, text or full width); text + image (image left or right)
- [x] Collections: Partners under a "Collections" admin group; **Collection** block listing a source (Partners:
  categories, logos or cards layout) with items per page and page numbers / "Load more" / first page only. Sources
  are classes in code (`App\Support\Collections`), so News etc. can follow; rendering is Phase 3

Content types defined in the admin and the Buttons and Gallery blocks were left out here; they came in Phase 3.

## Phase 3 – Frontend (done)
- Tailwind 4 with Blade components; small plain JavaScript where needed (Livewire + Alpine only if a part needs it)
- [x] Design system and UI kit (`docs/design-system.md`, preview at `/styleguide`): ESN colours (text
  only in black, white and dark blue), Oswald / Lato (self-hosted), header with dropdowns and mobile menu, footer from the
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
- [x] Blocks: rich text, image, text and image, collection (Partners as logos or cards; page numbers or "Load more" that
  also updates `?page=` – no infinite scroll, so the footer stays reachable)
- [x] "Custom HTML" block: an editor's own HTML and CSS, without JavaScript, embeds and forms
- [x] Collections made in the admin (spec below)
- [x] Sitemap (`/sitemap.xml`, named in `/robots.txt`)

### Collections made in the admin (done)
Editors create their own collections (Partners, Board, Projects, News, …) instead of each type being written in code.
Every entry is built from the same blocks as a page. This replaces the Partner models, admin and views and the
`CollectionSource` classes. How it works: `docs/content.md`.

**Collection** (table `collections`)
- Name ("Partners"), URL prefix ("partners"), order of entries (by hand, by date with the newest first, or alphabetically)
- Prefix: one lowercase segment, unique among collections, not in `Page::RESERVED_SLUGS`; locked once the collection
  has entries, so links do not break
- A page may have the same address as a prefix: the page `/partners` is the overview (with a Collection block), the
  entries are at `/partners/{slug}`. Without such a page `/partners` is a 404; there is no automatic overview
- Can only be deleted when empty

**Entry** (table `collection_entries`)
- Title (required: needed for the address, the admin list and SEO) with the "Show the title on the page" switch
- Slug (unique within the collection), status (draft / published, same preview as pages), sort
- Optional: image (media library), summary (plain text for cards and the meta description; empty = start of the first
  rich text), tags, date (only in collections ordered by date; does not schedule publishing)
- Content (the page blocks) and SEO (same fields and fallbacks as pages; the entry's image comes before images in the
  content)
- Entries are not in the Pages list and not in the navigation's page choice

**Tags** (table `collection_tags`, pivot `collection_entry_tag`)
- Belong to one collection; name and order; ESN colour by order, as partner categories now

**Blocks**
- New Buttons block: rows of label + URL + type (solid, outline, text link). Replaces the partners' links; also available on pages
- Collection block: collection, tags (empty = all), template, items per page (a number; multiples of 12 fill whole
  rows at every screen size) and paging as now
- Templates (in code, the same for every collection) differ only in how image, title, tags and summary are shown:
  - Logos: image and title
  - Cards: image, title, two lines of the summary, "More"
  - List: one entry per row with image, title, tags, date and summary
  - Portraits: square photo, title, two lines of the summary
- The entry's own page has a top in the collection's page layout (standard, logo banner or article), then its blocks

**Admin**
- "Collections" menu group: one item per collection (its entries) by name, and "Manage collections" for names, prefixes and tags
- Shares the page form's parts (blocks, status, SEO, sticky action bar); changes go to the activity log

**Moving the existing partners** (migration, tested on MariaDB and PostgreSQL)
- Runs only when there are partners, partner categories or Collection blocks listing them; a fresh install starts
  without collections
- Creates "Partners" with the prefix `partners`, ordered by hand. Name → title, logo → image, categories → tags,
  description → Rich text block, links → Buttons block; slug, status and order stay, so `/partners/{slug}` keeps working
- Collection blocks in pages are changed to the new collection and tags
- The old tables stayed for one release (0.4.2) as a safety net and were dropped in the next

**Order of work**
- [x] Tables, models, entry pages for visitors
- [x] Admin: collections, tags, entries; Buttons block
- [x] Collection block with templates
- [x] Partners migration, then remove the old partner code
- [x] Tests, `docs/content.md`, `docs/design-system.md`

**Next release**
- [x] Drop the old partner tables (`partners`, `partner_categories`, `partner_partner_category`)

- [x] Page layout per collection (added after the first release)

**Not included:** events, custom fields, scheduled publishing, templates made in the admin and redirects (see "Optional").

### Photos in fixed shapes
Photos are cut to the shape of the place they are shown in. The media library's own crops (its "Curation" tab) are
switched off: they need one crop per shape and photo, and the website never used them.
- [x] **Focus point**: the editor clicks the important spot of a photo once (e.g. a face) in the media library, and it
  stays visible in every shape; without one, the middle is kept
- [x] Board portraits: template "Portraits" of the Collection block, square photos cut around the focus point
- [x] Homepage banner: "Banner", a block with a wide photo cut around the focus point, title, text and link; several slides change every few seconds
- [x] "Gallery": a block with a row of photos to slide through; a click shows one large with its alternative text
- [x] Smaller versions of images (320–1440 px wide), made by the app when first needed; browsers load the size that fits
- Partner logos and images inside page text are never cut

## Phase 4 – Release v1.0.0 (now)
- [ ] README for visitors (what it is, screenshot, requirements, one-command install)
- [ ] Docs review against the code

## Optional
Not done and not needed for v1.0.0. Nothing here is started without a decision to do it.

### Repo
- [ ] Licence (`composer.json` still says `proprietary` while the repo is public)
- [ ] `SECURITY.md` (how to report a vulnerability privately)

### Content
- [ ] Events: start and end time, upcoming / past
- [ ] Photos on event and news cards, cut around the focus point
- [ ] Share image cut around the focus point (1200×630, a file made by the app)
- [ ] Embed block
- [ ] Custom fields per collection
- [ ] Scheduled publishing
- [ ] Collection templates made in the admin

### Addresses
- [ ] Redirects when the address of a page or entry changes
- [ ] Redirects from old Satellite URLs. Pulsar fully replaces Satellite, so old addresses may show "page not found"

### Keycloak login (after v1.0.0)
- [ ] Keycloak realm brokering ESN International OAuth
- [ ] OIDC login (Socialite Keycloak provider), map Keycloak roles/groups → CMS roles
  - section board → editor, CZ national → admin
- [ ] Keep `.env` admin as break-glass account only
