# Content: pages, partners and SEO

How editors build pages and partners in `/admin` and where each page's meta tags come from.

## Pages (`/admin/pages`)

- **Title** and **URL** (slug). The URL is filled from the title while creating a page and can be changed;
  lowercase letters, numbers and dashes only. Addresses the system uses (`admin`, `setup`, `health`, `storage`, …,
  see `Page::RESERVED_SLUGS`) are refused, and each URL can be used by one page only.
- **Published** switch (right column, with the URL): off = draft, only visible in the admin.
- **Blocks** (like a Strapi 5 dynamic zone): a new page starts empty. "Add a block" opens a modal with the block
  types in collapsible categories, as cards (icon, name, description); picking one adds it at the end.
  Each block is a collapsible card labelled with its type and the start of its text ("Rich text · Welcome to …");
  drag to reorder, duplicate or delete it from the card. Block types today: **Text → Rich text** (headings, lists,
  links, tables, quotes; its image button opens the media library, so images are always the converted WebP files,
  stored by URL).
  New block types: a class with `make(): Block` and `NAME`, `LABEL`, `DESCRIPTION`, `ICON` constants in `app/Filament/Blocks/`, listed under its
  category in `PageBlocks::blocks()`; its name is stored as the block `type` in `pages.content`.
- **SEO** (collapsed, optional) – see below.

## Partners (`/admin/partners`)

- **Name**, **description** (short rich text: bold, italic, links, lists) and **links** (label + URL rows, e.g.
  "Website", "Discount"; drag to reorder).
- **Logo** (right column): picked from or uploaded to the media library (`partners.logo_id`; deleting the file
  leaves the partner without a logo). The "⋮" menu next to "Logo" has **Replace** (opens the media
  library again) and **Remove** (leaves the partner without a logo; the file stays in the library); both apply on Save.
  (Curator hides its own button once a single-file field is filled; for other media fields with a visible label, e.g. the
  SEO share image, `AppServiceProvider` adds a "Replace" link at the top right of the field.)
- **Categories** (right column): optional, any number (`partner_partner_category` table); "+" next to the field
  adds a new one.
- **Order**: "Reorder" above the list, then drag and drop (`partners.sort`). New partners go to the end.
- **Categories** (`/admin/partners/categories`, under Partners in the menu): name only, edited in a modal,
  ordered by drag and drop. Deleting a category keeps its partners; they are only removed from it.

## SEO

Each tag comes from the first of: **the page's SEO field → something derived from the page → the site default**
(Settings → SEO, `/admin/settings/seo`) **→ the organisation's ESN data** (`ESN_ORGANISATION_CODE` in the bundled
`sections.json` / `countries.json`).

| Tag | Page field | Derived from the page | Site default | ESN data |
|---|---|---|---|---|
| `<title>`, `og:title` | Meta title | "Page title \| organisation name" | – | name, e.g. "ESN Czech Republic" |
| description | Meta description | first 160 characters of the text, tags stripped | Meta description | – |
| keywords | Keywords | – | Keywords | – |
| `og:image`, `twitter:image` | Share image | first image in the content | Share image | organisation logo |
| robots | noindex / nofollow | – | noindex / nofollow (either one switched on wins) | – |
| canonical, `og:url` | – | `APP_URL` + page URL | – | – |
| `og:site_name` | – | – | – | name |
| `twitter:site` | – | – | – | handle from the X/Twitter link |

Absolute URLs (canonical, share images) use `APP_URL`, which the installer sets to the address the site was set up
on – change it in `.env` when the domain changes. Fixed values: `og:type` is `website` (`article` is for dated posts, not pages); `twitter:card` is
`summary_large_image` with a real image and `summary` with the logo; `theme-color` is ESN dark blue `#2E3192`.

The tags are rendered by `resources/views/seo/meta.blade.php` from `App\Support\Seo\PageSeo::for($page)`; the visitor
frontend (Phase 3) includes it in `<head>`.

Settings are stored in the `settings` table (`seo.<key>`), read through `App\Support\SiteSettings`.
