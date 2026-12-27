# Design system (visitor site)

The look of the public site, built on the ESN Visual Identity Manual (2023, `docs/design/Visual Identity Manual -
2023.pdf`) and the mockups in `docs/design/style 1–3`. One theme for every section; only the logo, the name and the
content differ.

- **Tokens:** `resources/css/app.css` (`@theme`, Tailwind 4) – use the token classes, never raw hex values.
- **Components:** `resources/views/components/site/*` (anonymous Blade components, `<x-site.…>`).
- **Preview:** `/styleguide` (Settings → Styleguide in the admin) shows every token and component with sample data, including the header (with dropdown and mobile menu) and the footer. `/styleguide/custom-html` has examples
  for the Custom HTML block; editors use the `@theme` variables there, so renaming one breaks their CSS.
  Anyone can open both on every site, but search engines are told not to list them (`HideFromSearchEngines` sends
  `X-Robots-Tag: noindex, nofollow`) and they are not in the sitemap.

## Brand rules we follow

From the manual:

- The five ESN colours are fixed: cyan `#00aeef`, magenta `#ec008c`, green `#7ac143`, orange `#f47b20`, dark blue
  `#2e3192`. Using two of them in one place is usually enough.
- Logo: the section's logo is used as provided (Settings → Organisation, stored file), never stretched, recoloured,
  outlined or given effects; it keeps clear space around it and sits on a plain light background so every part stays
  legible. That is why the header and the footer are light: section logos are full colour with black text.
- The ESN star is not used as decoration (no stars in headings, bullets or patterns) and only one logo per view
  area – the header's. The colour stripe stands in as the brand accent.
- Fonts: Oswald for headings (replaces Kelson Sans, as the manual allows), Lato for text. British English in copy.

## Colours

| Token | Value | Use |
|---|---|---|
| `esn-cyan`, `esn-magenta`, `esn-green`, `esn-orange`, `esn-dark-blue` | brand values | fills, bars, badges, the stripe |
| `esn-*-tint` | light tints | soft backgrounds (active dropdown item, highlighted sections) |
| `primary` (= dark blue), `primary-hover` | `#2e3192`, `#23266f` | buttons, links, active navigation |
| `black` | `#000000` | text and headings |
| `muted` | `#4a5060` (8:1 on white) | secondary text, captions |
| `surface`, `surface-muted`, `line` | `#fff`, `#f3f6fa`, `#e2e6ee` | page, alternate sections and footer, borders |
| `focus` | ESN cyan | keyboard focus outline (2px, offset 2px) |

Contrast: every text needs at least 4.5:1 (WCAG AA for normal text), at any size – no large-text exception.
- White text on dark blue only (10.7:1).
- Magenta (4.25:1 with white), cyan (2.5:1), green (2.2:1) and orange (2.7:1) take black text (4.95–9.5:1).
- Text uses only ESN VIM colours: black, white (on dark blue) and dark blue. Cyan, magenta, green and orange are
  never text colours (below 4.5:1 on white) and no darker shades of them are made – they are fills and accents:
  the stripe, bars, badges (with black text), backgrounds, link underlines. The styleguide's colour cards show each
  ratio (computed, not typed in).
- Allowed outside the VIM palette: the neutral `muted` grey for secondary text (still ≥ 4.5:1), hover shades
  (`primary-hover`), tints for soft backgrounds, and shadows.

## Typography

1rem = 16px. Every font size, line height and spacing value is a multiple of 0.25rem (4px); 2px only for hairlines
(borders, underline thickness). Tailwind's spacing scale already follows this (`p-1` = 4px, `p-4` = 16px); no
arbitrary pixel values.

| Token | Size / line height (desktop) | Phones (< 768px) | Font |
|---|---|---|---|
| `text-display` | 56 / 64px (3.5 / 4rem) | 40 / 48px | display, bold – heroes |
| `text-h1` | 48 / 56px (3 / 3.5rem) | 36 / 44px | display, semibold |
| `text-h2` | 36 / 44px (2.25 / 2.75rem) | 28 / 36px | display, semibold |
| `text-h3` | 28 / 36px (1.75 / 2.25rem) | 24 / 32px | display, semibold |
| `text-h4` | 20 / 28px (1.25 / 1.75rem) | same | display, semibold |
| `text-h5` | 18 / 24px (1.125 / 1.5rem) | same | display, semibold |
| `text-lead` | 20 / 32px (1.25 / 2rem) | 18 / 28px | Lato – intro paragraphs |
| `text-body` | 16 / 24px (1 / 1.5rem) | same | Lato – all text, max ~75 characters per line |
| `text-small` | 14 / 20px (0.875 / 1.25rem) | same | Lato – card meta, small print |
| `text-caption` | 12 / 16px (0.75 / 1rem) | same | Lato – footer bottom line |
| `text-eyebrow` | 12 / 16px, bold, uppercase, tracked | same | Lato – labels above headings, badges, footer column titles |

`font-display` is `Oswald → Arial Narrow`. Lato (400/700/900, italic) and Oswald (500–700) are
downloaded at build time and served by the site (`vite.config.js`, `@fonts`), with `latin-ext` for Czech; no font CDN
at runtime. Both are under the SIL Open Font License, so they may be shipped with Pulsar. Kelson Sans, the manual's first
choice, is not used: its licence does not clearly allow shipping it in a public repository. It is not named in the CSS
either, or people who have it installed would see other headings than visitors.

## Layout, shape, depth

- `site-container`: max 76rem (1216px) wide, 20px / 32px side padding. Sections are separated by 64–96px.
- `h-header` (88px) – header bar height; anchors scroll below the sticky header.
- Radii: `rounded-sm` 4px (buttons, badges), `rounded-md` 8px (cards, dropdowns, images), `rounded-lg` 12px.
- Shadows: `shadow-card`, `shadow-card-hover`, `shadow-header` (the header, always).
- `esn-stripe`: 6px bar of the five colours in equal parts – top of the header and bottom of the footer.
- Motion: short colour/opacity/translate transitions only; all disabled with `prefers-reduced-motion`.

## Components

| Component | Purpose |
|---|---|
| `<x-site.layout>` | Page frame: `<head>`, skip link, header, `<main id="content">`, footer. Slot `head` replaces the default `<title>` (pages pass the SEO partial). Data from `App\View\Composers\SiteComposer`. |
| `<x-site.header>` | Stripe, logo (home link), navigation. |
| `<x-site.footer>` | Generated from the organisation data. |
| `<x-site.logo>` | Organisation logo, or its name in the display font when there is no logo. |
| `<x-site.hero>` | Colour panel with title, text, actions; optional photo fading into the panel, cut around `image-position`. `color` picks the panel. `href` makes all of it one link. Used by the Banner block. |
| `<x-site.section-heading>` | Eyebrow, title and a short colour bar; one ESN colour per section. |
| `<x-site.button>` | One size: 48px tall, 16px bold. `variant`: `solid` (main action), `outline` (secondary), `text` (e.g. "See all"); `tone`: `default` or `inverse` (on dark blue or dark photos); `arrow`, `disabled`. |
| `<x-site.icon-button>` | 48px square with only an icon (`left`, `right`, `close`) and a `label` for screen readers: light grey with a dark blue icon, dark blue on hover. Used by the Gallery block. |
| `<x-site.badge>` | Category / tag label in an ESN colour (text colour follows the contrast rule). |
| `<x-site.card>` | Image, badge, title, meta, text, "Read more"; the whole card is the link. Used by the styleguide; the Collection block has its own templates (`resources/views/collections`). |
| `<x-site.img>` | An image with its smaller versions: `srcset` from `Media::srcset()`, `sizes` = how wide it is shown (`Media::sizesForHeight()` for logos in a box of fixed height). Use it for every image from the media library. |
| `<x-site.blocks>` | The blocks of a page or a collection entry, top to bottom. |
| `<x-site.page-title>` | The page title as `<h1>` with the dark blue bar. |
| `<x-site.tags>` | An entry's tags as badges; `on-dark`: white outlines on dark blue. |
| `.prose-site` | Styles for rich text from the editor (headings, lists with nesting, links, quotes, tables, images). |

## Navigation (header)

- White bar, 88px, sticky; the ESN stripe above it; a soft shadow under it.
- Logo left (links home), menu right, from `MenuTree::build()` (Settings → Navigation). Draft pages are hidden.
- **Desktop (≥ 1024px):** top-level links in a row, bold Lato 16px. The current page and its parents get dark-blue text
  and a 0.125rem (2px) cyan underline (`aria-current="page"` on the exact link). The link and its arrow button form one item (shared hover
  background and active bar). The dropdown opens on hover, or with the arrow button (keyboard and touch), and closes on
  Escape, focus leaving it, or a click elsewhere. The third level (and deeper) stays in the same dropdown, under its
  parent, along a grey guide line in smaller grey text – no fly-out submenus.
- **Mobile:** "Menu" button (44px target) opens the whole navigation below the bar: top-level links in the display
  font, second level indented below, third level (and deeper) along a grey guide line in smaller grey text; no nested
  toggles. The current page is marked with a cyan bar. Escape
  closes it.
- No language switch (English only) and no search for now.
- Behaviour: `resources/js/site/navigation.js` (no framework; links work without JavaScript, dropdowns also open on
  hover with CSS alone).

## Footer

Light (`surface-muted`), ending with the ESN stripe. Columns (four on desktop, two on tablet, one on mobile):

1. **Logo** (links home).
2. **Contact:** organisation name, address (street; postcode and city; country – `CZ` shown as "Czechia"), email,
   "Show on map" (OpenStreetMap, when coordinates are set).
3. **ESN network:** ESN International, the national organisation (sections only, from `national_name` /
   `national_website`) and ESNcard.
4. **Follow us:** Facebook, Instagram, X, YouTube / video – only the profiles that are filled in.

Bottom bar (`text-caption`, 12px): "Erasmus Student Network" (the organisation's name is already in the logo above),
"Powered by Pulsar" and a "Log in" link to `/admin`
(`rel="nofollow"`). Empty values are left out, so the footer needs no editing.

## Error pages (`resources/views/errors`)

One page per class; `App\Exceptions\Handler` sends every status there (Laravel would otherwise use its own 404, 500,
503 … views). The title and text depend on the code.

- **`4xx`** – inside the site frame (`<x-site.error>`), so the navigation and footer stay usable: big error code
  (dark blue, over the five-colour stripe), "Error 404" eyebrow, title, short explanation, "Go to the homepage". `noindex`.
  Texts: 401/403 access denied, 404/410 page not found, 419 page expired, 429 too many requests, others generic.
- **`5xx`** – standalone: inline styles mirroring the tokens, no built assets, no menu, the organisation's name only
  if the database answers (else `APP_NAME`). Buttons "Try again" and "Go to the homepage". 503 ("Back in a moment")
  is also what visitors see while an update runs (`php artisan down`).
- With `APP_DEBUG=true` Laravel shows the stack trace instead of the 5xx page; preview both pages at
  `/styleguide/errors/{code}` (part of the styleguide).

## Accessibility checklist

- Text contrast ≥ 4.5:1 at any size; see the colour rules above.
- Pointer cursor on every link and button (`not-allowed` when disabled) – a base rule in `app.css`.
- Visible focus on everything interactive; skip link to the content; touch targets ≥ 44px (buttons 48px).
- One `<h1>` per page (the hero or page title); headings in order.
- Images: alt text from the media library or the block; decorative images `alt=""`.
- Works without JavaScript except opening dropdowns by click and the mobile menu.
