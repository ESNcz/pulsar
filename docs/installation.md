# Installation

Two equivalent ways, sharing the same logic (`app/Setup/Installer.php`):
the **setup wizard** at `/setup`, or the **CLI** `php artisan pulsar:install`.

Both do, in this order:
1. **Database** – MariaDB or PostgreSQL; the connection is tested first.
2. **Organisation** – a **local section** or a **national organisation**, either **from the ESN list** (country, then
   section from `sections.json`, or the organisation from `countries.json`; only `state: active`) or **entered by
   hand** (code, name, country, email, website, address). See [Organisation data](#organisation-data).
3. **Admin** – username + password (typed, or generated with the ✨ button / the CLI's "Generate" question),
   stored only as a bcrypt hash – save a generated password right away.
4. Run migrations, create the `public/storage` link (uploaded media), then write `.env`: `DB_*`, `APP_URL`
   (the wizard takes the address it was opened on; the CLI asks), `ESN_ORGANISATION_CODE`, `ADMIN_USERNAME`,
   `ADMIN_PASSWORD_HASH`, generates `APP_KEY` if missing, and finally
   sets `APP_INSTALLED=true`. A failed step leaves setup unlocked, so it can be run again.

After that `/setup` returns 404 and `pulsar:install` refuses to run.

## Media

Uploads (Curator, `/admin/media`) are stored in `storage/app/public` and kept across updates.

Every uploaded JPEG, PNG, WebP, BMP or AVIF is converted right after upload to **WebP**: turned upright,
at most **1920 px on the long edge**, metadata (incl. GPS) stripped, at the highest quality
(100, 90, 80 … 40) that keeps the file **≤ 1 MB**. SVG, GIF (animations) and documents are kept as uploaded.
Files keep a slug of their original name (`Team Photo.jpg` → `team-photo.webp`), which is also the default
title. The upload field explains the conversion to editors.

**Texts:** a file has a name (part of its address), an **alternative text** (read by screen readers; empty for pure
decoration) and an **internal title** (only for finding it in the library). Curator's caption and description are
hidden, as the website never shows them; texts typed there before stay in the database.

**Folders** (laid out like Strapi 5's media library): `/admin/media` shows folder cards (name, file count) above the
files that have no folder. Click a card to open the folder (breadcrumb back to Media Library). "New" → "New folder" or
"File upload" – uploads go into the open folder. Drag a file onto a folder card to move it (selected files move
together); inside a folder, drop onto "Media Library" to take files out. Hover a card to rename or delete it – deleting
asks whether to move its files to Media Library or delete them too. The "i" icons explain each section. Pick an item's folder under "Location", or select items and use "Move to folder". A search on the main page
covers the whole library. Folders are only for sorting – files stay where they are, so URLs never change.

**HEIC (iPhone photos):** iPhones and iPads convert photos to JPEG themselves when uploading in the
browser. A `.heic` file copied to a computer (AirDrop, Photos export) is accepted and converted to WebP
only when PHP has Imagick with HEIC support – check with `php -r "var_dump(Imagick::queryFormats('HEIC'));"`.
Without it, HEIC uploads are refused (GD cannot read HEIC).
Uploads may be up to **10 MB** (typical phone photos), so PHP needs `upload_max_filesize = 12M` and
`post_max_size = 16M`. Conversion raises `memory_limit` to 512 MB for that request; Imagick is used when
installed (less memory than GD).
**Smaller versions:** the website offers browsers each image also 320, 640, 960 and 1440 px wide (`srcset`, only sizes
below the image's own; not SVG or GIF), so a phone or a card does not load the full photo. `Media::srcset()` lists
them, `<x-site.img>` shows them. They come from signed `/curator/…` URLs, like the admin's thumbnails: made when first
asked for, then kept in `storage/app/.cache` (safe to delete; they are made again) and removed with their image. The signing
secret is derived from `APP_KEY`; URLs are signed on each render, so changing `APP_KEY` only breaks image links copied elsewhere.

## Requirements
- PHP 8.5 with `pdo_mysql` or `pdo_pgsql`, `intl`, `zip`, `gd` (`imagick` recommended),
  `upload_max_filesize = 12M`, `post_max_size = 16M`
- An empty MariaDB or PostgreSQL database
- `.env` writable by the PHP user (the installer edits it)
- Symlinks allowed (`public/storage` → `storage/app/public`)

For a new server, the one-command installer does everything below in the terminal: see
[Deployment](deployment.md#one-command-ssh).

## Option A – setup wizard
1. Upload the release (see [Deployment](deployment.md)). No `.env` needs preparing: the first visit creates it
   from `.env.example` with a new `APP_KEY` (in the release layout: `site/shared/.env`, together with
   `site/shared/storage`; the folder must be writable by PHP).
2. Open `https://<site>/setup` and follow the three steps. `/admin` redirects there until installed.
3. Sign in at `/admin`.

> ⚠️ **Install right after deploying.** Like Drupal's installer, `/setup` has no password: until
> setup is finished, anyone who opens it can choose the database and create the admin account.
> If the site has to wait, use Option B (CLI) instead, or keep it unreachable until you install.

## Option B – CLI
```bash
php artisan pulsar:install     # creates .env from .env.example if it is missing
```
Same questions in the terminal.

## Organisation data
The organisation's data (name, address, contact, university, national organisation, social links, logo) is stored in
the site's settings (`organisation.*`) and edited under **Settings → Organisation**. It comes from one of two sources,
and both can be mixed later:

- **From the ESN list** – the setup downloads the current lists of sections and national organisations from ESN
  Accounts (`https://accounts.esn.org/api/v2/sections` and `/api/v2/countries`) when it starts, stores the chosen
  organisation's record and downloads its logo. If ESN Accounts cannot be reached (e.g. a Cloudflare challenge), the
  lists bundled with the release in `resources/data/` are used (the maintainer refreshes them before a release) and
  the installation still finishes without the logo, saying so.
- **Entered by hand** – the code (`ESN_ORGANISATION_CODE`, needed to fetch later), name, country, email, website and
  address; the rest in Settings → Organisation.

**Settings → Organisation** is a form: edit any field and upload a logo (PNG, JPEG, WebP or GIF up to 5 MB).
**Fetch from ESN Accounts** downloads the data and logo again, replaces the fields (including ones changed by hand),
says what changed, and changes nothing if ESN Accounts is blocked or no longer lists the organisation. The logo is
always stored by the site (`storage/app/public/organisation/`), never linked from accounts.esn.org. ESN Accounts is not
called at any other time – no schedule, never from visitors' pages.

The national organisation's name and website (linked from the site's footer) are taken from `countries.json` by the
section's `cc`. SEO uses the name (page titles), the logo (default share image) and the X link (X handle). Sites
installed before the data was stored show the ESN list's record until the form is saved.

Fields used from the lists:

| File | Fields |
|---|---|
| `sections.json` – local sections | `code` (e.g. `CZ-BRNO-VUT`), `label`, `cc`, `state`, `email`, `website`, `address.*`, `cities`, `geolocation`, `university_*`, `joined`, social links, `logo` |
| `countries.json` – national organisations | `code` (e.g. `CZ`), `label`, `country` (country name for the section picker), `state`, the same contact fields |

Only `state: active` is offered (expelled, withdrawn and merged organisations are skipped).
A code may appear twice (e.g. an `expelled` and an `active` record); only the active one is used.
If no list is available, the installer asks for the organisation by hand.

## Sessions and cache
Sessions and cache are stored in files (`storage/framework`), so the wizard works before any
database exists. No session/cache tables are needed.
