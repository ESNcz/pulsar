# Content: pages, navigation, collections and SEO

How editors build pages, menus and partners in `/admin` and where each page's meta tags come from.

## Pages (`/admin/pages`)

- **Title** and **URL** (slug). The URL is filled from the title while creating a page and can be changed;
  lowercase letters, numbers and dashes only. Addresses the system uses (`admin`, `setup`, `health`, `storage`, …,
  see `Page::RESERVED_SLUGS`) are refused, and each URL can be used by one page only.
- **Show the title on the page** (under the title, on by default): off – the page starts with its first block; the
  title stays for search results, the browser tab and screen readers. The homepage never shows it.
- **Published** switch (right column, with the URL): off = draft, hidden from visitors (a 404). A logged-in admin
  can open a draft at its address: **Preview** (in the edit page's "More" menu and in the pages list; "View page" once
  published) shows it with a "Draft preview" bar and an "Edit" link, never indexed (`noindex`) or cached. Pages and partners
  share this (`HasPublishStatus`, `ShowsDrafts`, the `<x-site.page>` frame).
- **Blocks** (like a Strapi 5 dynamic zone): a new page starts empty. "Add a block" opens a modal with the block
  types in collapsible categories, as cards (icon, name, description); picking one adds it at the end.
  Each block is a collapsible card labelled with its type and the start of its text ("Rich text · Welcome to …"),
  collapsed when a page is opened (a newly added block opens);
  drag to reorder, duplicate or delete it from the card. Block types today: **Text → Rich text** (headings H2–H5,
  alignment left / center / right, bullet and numbered lists that can be nested with the indent / outdent buttons or
  Tab / Shift+Tab, links, tables, quotes; its image button opens the media library, so images are always the converted
  WebP files, stored by URL). Stored as HTML: alignment is a `text-align` style, nested lists are lists inside list
  items.
  **Text → Text and image**: an image from the media library and text (the same editor without tables and inline
  images) – in the admin the image first, then the text at full width; on the website the image on the left or the
  right of the text (on phones above it); both are optional (with only one, it is shown alone) – `{body, image_id, alt, image_position: left|right}`.
  **Media → Image**: one image from the media library with optional caption and link (`https://`, `mailto:`, `tel:`
  or a path of this site such as `/events`), at text width or full width – `{image_id, alt, caption, link,
  width: content|full}`. Images are stored by media id; an empty alternative text means the media library's one.
  The page's description (SEO) uses the text of all text blocks; its share image is the first image in block order.
  New block types: a class with `make(): Block` and `NAME`, `LABEL`, `DESCRIPTION`, `ICON` constants in `app/Filament/Blocks/`, listed under its
  category in `PageBlocks::blocks()`; its name is stored as the block `type` in `pages.content`.
- **Navigation** (collapsed unless the page is in a menu) – see below.
- **SEO** (collapsed, optional) – see below.
- **On the website** (`PageController`): published pages at `/{slug}`, the homepage at `/` (its own `/{slug}`
  redirects there with a 301, and its canonical URL is `/`). The page title is the `<h1>` (on the homepage only for
  screen readers); the blocks follow, rendered by `App\Support\Pages\PageBlocks` (sanitised HTML, images loaded
  in one query, empty blocks skipped) and `resources/views/blocks/*`. Without a homepage, `/` shows only the navigation
  and the footer (`noindex`).
- The pages list shows whether a page is in the navigation and a **Homepage** badge; **Set as homepage** (published pages only)
  makes a page the start page. The homepage cannot be unpublished or deleted – choose another one first (a bulk
  delete skips it).

## Navigation and homepage

One navigation (the main menu at the top of the site), made of **links**. Each link leads to an **internal page** or
to an **external URL**, can open in a new tab, and sits at the top level or under another link – any depth.

| Field | Meaning |
|---|---|
| Leads to | Internal page (pick a page; one link per page) or External URL (`https://…`, `mailto:`, `tel:`) |
| Label | empty for a page = the page title; required for a URL |
| Parent | top level or another link; a link and the links under it are never offered as its own parent |
| Order | among links with the same parent: lower first, equal numbers alphabetically |

- **Settings → Navigation** (`/admin/settings/navigation`):
  - **Homepage** – the published page shown at `/`; saved as soon as it is picked.
  - **Navigation** – the tree as visitors see it, links to draft pages struck through.
  - **Links** – add, edit and delete links.
- **On a page**, the "Navigation" section is a shortcut to the page's own link: "Show in navigation" adds it,
  turning it off removes it (like Drupal's menu settings on a node).
- **Draft pages** are hidden from visitors; the links under a draft take its place (nothing to rearrange when it is
  published later).
- Deleting a link, or a page with a link, moves the links under it up a level.
- The **footer** is not edited here – it is built from the organisation data (Phase 3, see `docs/plan.md`).
- Code: `App\Support\Navigation\MenuTree::build()` returns the navigation for visitors (`MenuItem`: label, url,
  new tab, children) – the Phase 3 frontend renders it; `Homepage::current()` holds the start page
  (setting `site.homepage_id`).

## Collections

Content types listed on pages with the **Collection** block, grouped under **Collections** in the admin menu. Today:
Partners; later e.g. News.

**Collection block** (picker category "Collections"): **Show** (the source, e.g. Partners), the source's own options,
**Items per page** (1–100) and **More items** – page numbers, a "Load more" button, or the first page only. Stored as
`{source, <source key>: {…options}, per_page, paging}`; the options sit under the source's key, so switching the source
back keeps them. The block's title summarises it ("Collection · Partners: ESNcard discounts") and the form shows how
many items match.

On the website the first collection of a page reads `?page=`, the next `?page2=`, … Page numbers link to each page;
"Load more" is a link to `?page=N+1` that JavaScript (`resources/js/site/collections.js`) loads in place – the address
changes with it, and `?page=N` shows the first N pages at once, so a reload or a shared link keeps what was loaded (no
infinite scroll, so the footer stays reachable). A page number past the last one is a 404.

A source is a class implementing `App\Support\Collections\CollectionSource` (key, label, options form, query,
summary), registered in `Collections::SOURCES`; each source has its own card design in the frontend.

### Partners (`/admin/partners`, source `partners`)

Block options: **Categories** (only partners in these; empty = all) and **Layout** – Logos (logo and name) or Cards (logo,
name, two lines of the description, "More"; after the event cards of the design, style 3). Every item links to the partner's page; logos sit
on white, in boxes of the same height. Partners are listed in their manual order.

- **Name**, **description** (short rich text: bold, italic, links, lists) and **links** (label + URL rows, e.g.
  "Website", "Discount"; drag to reorder).
- **Logo** (right column): picked from or uploaded to the media library (`partners.logo_id`; deleting the file
  leaves the partner without a logo). The "⋮" menu next to "Logo" has **Replace** (opens the media
  library again) and **Remove** (leaves the partner without a logo; the file stays in the library); both apply on Save.
  (Curator hides its own button once a single-file field is filled; for other media fields with a visible label, e.g. the
  SEO share image, `AppServiceProvider` adds a "Replace" link at the top right of the field.)
- **Published** switch (right column, "Status"): like pages – a draft is hidden from visitors (not in Collection
  blocks, its page a 404) and previewed by logged-in admins. New partners start as drafts; partners from before
  the switch were published.
- **Categories** (right column): optional, any number (`partner_partner_category` table); "+" next to the field
  adds a new one.
- **Order**: "Reorder" above the list, then drag and drop (`partners.sort`). New partners go to the end.
- **Categories** (`/admin/partners/categories`, the "Categories" button on the partners list; not in the menu): name only, edited in a modal,
  ordered by drag and drop. Deleting a category keeps its partners; they are only removed from it.
  On the website each category has an ESN colour by its place in the order (green, cyan, magenta, orange, dark blue,
  then again) – the badges on the partner's page.
- **Partner's page** (`/partners/{slug}`, `PartnerController`; the same frame as pages, `<x-site.page>`): name, logo on the left, categories and the links as
  buttons on the right, the whole description below (after the event page of the design, style 3). SEO: "Name |
  organisation", the start of the description, the logo as share image. **URL** in the form is filled from the name
  when creating (existing partners got one from their name; a taken one gets "-2"). "View page" in the edit page's
  "More" menu opens it.

## SEO

Each tag comes from the first of: **the page's SEO field → something derived from the page → the site default**
(Settings → SEO, `/admin/settings/seo`) **→ the organisation's data** (Settings → Organisation, see [Installation](installation.md#organisation-data)).

| Tag | Page field | Derived from the page | Site default | Organisation |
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
