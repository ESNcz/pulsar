# Content: pages, navigation, collections and SEO

How editors build pages, menus and collections in `/admin` and where each page's meta tags come from.

## Pages (`/admin/pages`)

- **Title** and **URL** (slug). The URL is filled from the title while creating a page and can be changed;
  lowercase letters, numbers and dashes only. Addresses the system uses (`admin`, `setup`, `health`, `storage`, …,
  see `Page::RESERVED_SLUGS`) are refused, and each URL can be used by one page only.
- **Show the title on the page** (under the title, on by default): off – the page starts with its first block; the
  title stays for search results, the browser tab and screen readers. The homepage never shows it.
- **Published** switch (right column, with the URL): off = draft, hidden from visitors (a 404). A logged-in admin
  can open a draft at its address: **Preview** (in the edit page's "More" menu and in the pages list; "View page" once
  published) shows it with a "Draft preview" bar and an "Edit" link, never indexed (`noindex`) or cached. Pages and
  collection entries share this (`HasPublishStatus`, `ShowsDrafts`, the `<x-site.page>` frame).
- **Blocks** (like a Strapi 5 dynamic zone): a new page starts empty. "Add a block" opens a modal with the block
  types in three collapsible categories (Basics, Advanced, Collections), as cards (icon, name, a few words; the full
  description on hover); picking one adds it at the end.
  Each block is a collapsible card labelled with its type and the start of its text ("Rich text · Welcome to …"),
  collapsed when a page is opened (a newly added block opens);
  drag to reorder, duplicate or delete it from the card. Block types today: **Rich text** (headings H2–H5,
  alignment left / center / right, bullet and numbered lists that can be nested with the indent / outdent buttons or
  Tab / Shift+Tab, links, tables, quotes; its image button opens the media library, so images are always the converted
  WebP files, stored by URL). Stored as HTML: alignment is a `text-align` style, nested lists are lists inside list
  items.
  **Text and image**: an image from the media library and text (the same editor without tables and inline
  images) – in the admin the image first, then the text at full width; on the website the image on the left or the
  right of the text (on phones above it); both are optional (with only one, it is shown alone) – `{body, image_id, image_position: left|right}`.
  **Image**: one image from the media library with optional caption and link, at text width or full width – `{image_id, caption, link,
  width: content|full}`.
  **Banner**: one to eight slides, each a dark blue band over the whole width with title, text and a photo on the
  right, cut around its focus point; its left edge fades into the blue. Below 1024px the photo is under the text. The
  slide as a whole links to a page or website. As the first block of the homepage (or of a page that hides its title) the
  banner touches the site header and the first title is the page's `<h1>`.
  One slide is a still banner. Several move on every few seconds (3–30, 7 by default) and start again after the last;
  dots choose a slide, phones swipe. It waits while the mouse or keyboard focus is on it, has a pause button, and starts
  paused for visitors who ask for less motion. Without JavaScript the slides can still be swiped
  (`resources/js/site/slideshow.js`) – `{slides: [{title, text, link, image_id}], seconds}`.
  **Gallery**: an optional title and up to 50 images from the media library, in the editor's order – `{title, image_ids}`.
  On the website the title is at the top left and the images are in one row of the same height, very wide ones cut around
  their focus point. The row moves with the arrows at the top right (hidden when everything fits), by dragging it with the
  mouse, or by swiping. A click opens the image as large as the screen allows, on white; one bar below it has the title,
  the count, the alternative text and small photos to jump to (not on phones);
  there the arrows, the arrow keys or a swipe change the image, and Escape, the cross or a click beside it closes it
  (`resources/js/site/gallery.js`; without JavaScript the row still scrolls and a click opens the file).
  **Custom HTML**: an editor's own HTML and CSS, for people who know them – `{html, css}`, both optional, stored as typed; without HTML nothing is shown. It starts with
  the look of rich text. The website cleans the HTML like rich text (no scripts, embeds, forms, inline SVG or `id`); the
  admin names elements that will be left out. The CSS is put in `@scope` (`App\Support\Pages\CustomCss`), so it applies
  only inside the block (`:scope` is the block itself); CSS with unmatched braces or a `</style>` is refused. Browsers from
  before `@scope` (Chrome 118, Safari 17.4, Firefox 146) show the block without its CSS. Tailwind classes are not
  reliable here: only those Pulsar uses exist. "Examples" next to the HTML field opens `/styleguide/custom-html`:
  live examples with code to copy (`App\Support\Pages\HtmlExamples`), the rules and the site's CSS variables. The page is
  public but hidden from search engines; only logged-in admins see the example with a photo from the media library.
  **Links** in blocks (banner, image, buttons) are picked from a searchable list of pages and collection entries, shown as
  "Title (/address)" with drafts marked; any other address (`https://`, `mailto:`, `tel:`, `/path`) is typed or pasted
  into its search. Pages and entries are stored as `page:7` / `entry:12`, so the link follows a changed address; to a
  deleted page or a draft there is no link for visitors. The field is `App\Filament\Forms\LinkSelect` (name it `link` or
  `url`), its logic `App\Support\Pages\PageLinks`. A collection has no address of its own: link to the page that lists it.
  Images are stored by media id. Their alternative text (for people who cannot see them) is set once, in the media
  library; blocks have no field for it, but remind the editor when the chosen image has none.
  The page's description (SEO) uses the text of all text blocks; its share image is the first image in block order.
  New block types: a class with `make(): Block` and `NAME`, `LABEL`, `ICON`, `DESCRIPTION` (a few words), `DETAILS` (on hover) constants in `app/Filament/Blocks/`, listed under its
  category in `PageBlocks::blocks()`; its name is stored as the block `type` in `pages.content`.
- **Deleted images**: deleting a file in the media library removes it from the server for good. The delete window lists
  the pages, entries and settings that use it, drafts included, with links to edit them (`App\Support\MediaUsage`). Pages keep working: an
  Image block disappears with its caption, a Text and image block or an entry stays without the image, and an image
  inside rich text is left out (`PageBlocks::isDeletedImage()`; the text only stores the file's address).
- **Renamed or replaced images**: changing a file's name in the media library changes its address; the addresses in rich
  text are updated with it (`App\Support\MovedMedia`). Links to the old address from other websites stop working.
- **Focus point** (Media → a photo → Edit → tab "Focus point"): click the most important spot, e.g. a face. Wherever the website cuts photos
  to a shape, that spot stays visible; without one, the middle does. Stored as `focus_point` ("x,y" in percent), used
  through `Media::objectPosition()`; replacing the file by another picture clears it. Not for SVG and GIF.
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
- The **footer** is not edited here – it is built from the organisation data (Settings → Organisation).
- Code: `App\Support\Navigation\MenuTree::build()` returns the navigation for visitors (`MenuItem`: label, url,
  new tab, children), rendered in the site header; `Homepage::current()` holds the start page
  (setting `site.homepage_id`).

## Collections (`/admin/collections`)

A collection is a list of similar things with their own pages: Partners, Board, Projects, News … Editors make them in
the admin; no code is needed for a new one. A new site starts without any.

The **Collections** menu group has one item per collection (its entries), by name, and **Manage collections** for the collections
themselves:

- **Name** and **URL prefix** (filled from the name): entries are at `/{prefix}/{slug}`. The prefix follows the same
  rules as page URLs, is used by one collection only, and is locked while the collection has entries, so links to them
  keep working. A page may have the same address: the page `/partners` with a Collection block is the overview of the
  entries at `/partners/…`. Without such a page `/partners` is a 404.
- **Order of entries**: by hand ("Change order" above the list, then drag and drop; new ones
  at the end), by date (newest first) or
  alphabetically by title.
- **Page layout** (`App\Enums\EntryLayout`): the top of every entry's page; the entry's blocks follow it.
  - **Standard**: title, then the image next to date, tags and summary.
  - **Logo banner** (partners): a dark blue band with the image on white, title, date and tags. No summary.
  - **Article** (news): a large centred title with the date below ("Thursday, 8 October 2020"). No image, tags or summary;
    they are for lists, search results and sharing.
- **Tags**: belong to this collection; drag to order. On the website each tag has an ESN colour by its place in the
  order (green, cyan, magenta, orange, dark blue, then again). Deleting a tag keeps its entries.
- Only an empty collection can be deleted. Collection blocks that listed it then show nothing.

### Entries

An entry is built like a page: title, "Show the title on the page", **Published** switch with preview, blocks and SEO.
Its URL has to be free within its collection only. On top of that, all optional:

- **Summary** – plain text of any length: in full at the top of the entry's page (Standard layout only), its start in lists and search results.
  Empty: they use the start of the text.
- **Image** – a logo, portrait or photo from the media library (deleting the file leaves the entry without one). The "⋮"
  menu next to "Image" has **Replace** and **Remove** (the file stays in the library); both apply on Save. (Curator
  hides its own button once a single-file field is filled; for other media fields with a visible label, e.g. the SEO
  share image, `AppServiceProvider` adds a "Replace" link at the top right of the field.)
- **Tags** – any number; "+" adds a new one to the collection.
- **Date** – only in collections ordered by date, where it is required and shown on the website. It does not schedule
  publishing.

The entry's page (`CollectionEntryController`, view `entries/show`) has the collection's page layout on top
(`entries/tops/*`), then the blocks. Entries are not in the pages list or the navigation's page choice.

### Buttons block

**Buttons**: rows of label and link (see Links above) and **type** – Solid (the
main action, with an arrow), Outline or Text link. Other sites open in a new tab. For pages and entries.

### Collection block

**Show** (the collection), **Tags** (only entries with one of these; empty = all), **Template**, **Items per page**
(1–100; multiples of 12 fill whole rows on every screen size) and **More items** – page numbers, a "Load more" button, or the
first page only. Stored as `{collection, tags, template, per_page, paging}`. The block's title summarises it
("Collection · Partners: ESNcard discounts") and the form shows how many published entries match.

| Template | Shows |
|---|---|
| Logos | image and title, up to 6 in a row |
| Cards | image, title, two lines of text, "More" (after the event cards of the design, style 3), up to 4 in a row |
| List | one entry per row: image, date, title, tags, text |
| Portraits | square photo cut around its focus point, title, two lines of text (e.g. a board member's role), up to 4 in a row |

Every item links to the entry's page. Except in Portraits, images are shown whole on white, in boxes of the same height,
as many are logos. To add a template: a view in `resources/views/collections/` and its name in
`CollectionBlock::TEMPLATES`.

On the website the first collection of a page reads `?page=`, the next `?page2=`, … Page numbers link to each page;
"Load more" is a link to `?page=N+1` that JavaScript (`resources/js/site/collections.js`) loads in place – the address
changes with it, and `?page=N` shows the first N pages at once, so a reload or a shared link keeps what was loaded (no
infinite scroll, so the footer stays reachable). A page number past the last one is a 404.

### Partners from before collections

Until 0.4.x partners had their own admin. The update turns them into a "Partners" collection: the logo becomes the image,
categories become tags, the description a Rich text block and the links a Buttons block. Addresses, order and status stay.
Collection blocks that listed partners list the new collection.
0.4.2 kept the old tables unused; the release after it drops them, so the original partners are then only in backups.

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

The tags are rendered by `resources/views/seo/meta.blade.php` from `App\Support\Seo\PageSeo::for($page)`; every
page of the website includes it in `<head>`.

**Sitemap** – `/sitemap.xml` lists all published pages and collection entries with the date of their last change, for
search engines; nothing to set up. Drafts and anything set to noindex are left out (site-wide noindex: the list is
empty). `/robots.txt` names the sitemap's address (`APP_URL`). Both come from `SitemapController`, so there is no
`public/robots.txt` file.

Settings are stored in the `settings` table (`seo.<key>`), read through `App\Support\SiteSettings`.
