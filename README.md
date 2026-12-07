# UniPro – University Programmes theme

A classic WordPress theme built for the WordPress practical test. It turns the _University Website_ Figma into a responsive site and adds a **Programs module**:

- `program` post type with the `program-type` taxonomy
- React meta box built with `@wordpress/element` and `@wordpress/scripts`
- custom `/programmes` routing
- a reusable programme card and a detail page
- an Interactivity API filter
- a lead form popup
- click tracking written to a JSON Lines log

No plugins are used. Everything is in the theme.

| Figma screen                        | Where                                                                                 |
| ----------------------------------- | ------------------------------------------------------------------------------------- |
| Home page                           | `front-page.php`                                                                      |
| Related programmes screen (UG / PG) | `/programmes/undergraduate`, `/programmes/postgraduate` (`taxonomy-program-type.php`) |
| Lead form popup                     | `template-parts/enquiry-modal.php` (opens from **Enquire now**)                       |
| Thank you screen                    | success state of the same popup                                                       |

---

## Setup

Requirements: WordPress **6.6+** (Interactivity API and script modules), PHP **7.4+**.

1. Copy or clone this folder to `wp-content/themes/unipro` (or upload the zip under _Appearance → Themes → Add New → Upload_).
2. Activate **UniPro – University Programmes**.

On activation the theme:

- creates the **Undergraduate** and **Postgraduate** terms
- imports **10 sample programmes** (5 per type) with featured images, academic year, duration and content sections
- creates the supporting pages (Admission, About Us, Alumni, Contact Us, Student Policies, Privacy, Accessibility, Cookies, Apply) and assigns the Primary, Footer and Legal menus
- registers the rewrite rules and flushes them
- schedules the daily log cleanup

3. _Settings → Permalinks_ should be **Post name** (any pretty structure works).
4. Optional: _Appearance → Customize → Site Identity_ to upload the university logo, and _UniPro: links & contact_ to set the Apply URL, phone, address and social links.

Re-run the sample data at any time from **Programs → Sample data**, or with WP-CLI: `wp unipro seed`.
Programmes that already exist are skipped. A WXR export of the sample data is supplied separately (`unipro-sample-data.xml`).

## Build steps

`build/` **is committed**, so the theme works without Node. To rebuild the admin app:

```bash
npm install
npm run build        # wp-scripts build admin=./src/admin/index.js → build/admin.js, admin.css, admin.asset.php
npm run start        # watch mode
npm run lint:js
npm run lint:css
npm run test:php     # tracking helper + validation tests (no WordPress needed)
```

The committed `build/` was compiled with `npm run build` (@wordpress/scripts). `npm run build:offline` is an esbuild fallback for machines without the npm packages.

## Folder structure

```
unipro/
├── style.css · functions.php · screenshot.png
├── header.php · footer.php · front-page.php · index.php · 404.php
├── archive-program.php          → /programmes (grouped by type)
├── taxonomy-program-type.php    → /programmes/{type}
├── single-program.php           → /programmes/{programme}
├── template-parts/
│   ├── program-card.php         reusable card
│   ├── programs-listing.php     listing + Interactivity filter bar
│   └── enquiry-modal.php        lead form popup + thank-you
├── inc/
│   ├── helpers.php              constants, cached ID queries, URL/heading helpers
│   ├── setup.php                theme supports, menus, assets, menu tracking
│   ├── customizer.php           links/contact settings (no hardcoded URLs)
│   ├── post-types.php           CPT, taxonomy, activation/deactivation
│   ├── meta.php                 register_post_meta, React meta box, save handler
│   ├── routing.php              rewrite rules, slug guards, titles, breadcrumbs
│   ├── template-tags.php        card helper, grid, results renderer, icons
│   ├── tracking.php             data-track helper, POST /track, logger, cleanup cron
│   ├── rest.php                 GET /programs (filter results)
│   ├── enquiry.php              POST /enquiry, private "Enquiries" post type
│   ├── schema.php               Course + BreadcrumbList JSON-LD
│   └── seeder.php               sample data, admin screen, WP-CLI command
├── src/admin/                   React source (index.js, App.js, SectionRow.js, MediaPicker.js, style.css)
├── build/                       compiled admin assets (committed)
├── assets/css/main.css          front-end styles
├── assets/js/
│   ├── programs-filter.js       Interactivity API store (script module)
│   ├── tracking.js              delegated click tracker
│   ├── enquiry.js               popup, dependent selects, validation, submit
│   └── site.js                  mobile nav + hero slider
├── assets/images/               design images (cropped from the Figma)
├── bin/build-offline.mjs        esbuild fallback build
└── tests/test-tracking-validation.php
```

## How it works

### Content structure and fields

- The CPT is `program` (label _Programs_), with `has_archive` and rewrite slug `programmes`. The taxonomy is the hierarchical `program-type`.
- Meta is registered with `register_post_meta()` and `show_in_rest => true`:
  - `_program_academic_year` (string)
  - `_program_duration` (string)
  - `_program_content_sections`: an array of `{title, description, image_id}` with a REST schema
- The **meta box** is a React app with custom styling: cards, states, badges and focus rings.
- The repeater supports **add / remove / reorder** (drag handle _and_ up/down buttons) and **collapse / expand** (per row and all at once). Images come from the media library (`wp.media`).
- **Saving**: React mirrors its state into a hidden JSON field. `save_post_program` verifies the nonce, skips autosaves and revisions, checks `current_user_can( 'edit_post' )`, then sanitizes every key:
  - academic year and duration are trimmed and limited to 40 characters
  - sections keep known keys only, `image_id` must be an image attachment, empty rows are dropped, maximum 20 rows
- Validation warnings appear inline in the UI and as an admin notice.

### Routing

| URL                                                      | Template                                                    |
| -------------------------------------------------------- | ----------------------------------------------------------- |
| `/programmes`                                            | `archive-program.php`: all programmes, one heading per type |
| `/programmes/undergraduate` · `/programmes/postgraduate` | `taxonomy-program-type.php`                                 |
| `/programmes/{slug}`                                     | `single-program.php`                                        |

- Type URLs get explicit `top` rewrite rules built from the stored term slugs, so they are matched before the CPT single rule.
- `term_link` is filtered so term links point to the pretty URL.
- Slug collisions are prevented both ways:
  - `wp_unique_post_slug` appends `-programme` to a programme slug that equals a type slug
  - `pre_insert_term` refuses a type whose slug belongs to a programme
- Rules are flushed on theme activation (`after_switch_theme`). When types change, they are flushed once on the next request.
- `document_title_parts` and the breadcrumbs follow the context (Home › Programmes › Type › Programme).

### Reusable card

`unipro_program_card( $post_id, $args )` (and `unipro_get_program_card()`) wraps `get_template_part( 'template-parts/program-card', null, $args )`. It can be used on any page.

- The card shows only the image, title, academic year and duration.
- Markup is semantic: `article`, a heading, a `dl`, and image alt text that falls back to the title.
- The whole card is clickable through a stretched title link, with a visible focus ring.
- The grid is 3 / 2 / 1 columns.

### Interactivity API filter

- `programs-listing.php` seeds the `unipro/programs` state with `wp_interactivity_state()`.
- It renders real links with `data-wp-on--click`, `data-wp-class--is-active` and `data-wp-bind--aria-current`, so without JS they are normal links.
- With JS the store does the following:
  1. fetches `GET /wp-json/programs/v1/programs?type=…` (REST, bonus); the endpoint returns the same server-rendered cards
  2. swaps the results
  3. updates the heading, breadcrumbs and `document.title`
  4. calls `history.pushState`
- `popstate` handles back and forward.
- Loading, empty and error states are bound with `data-wp-bind--hidden`.
- Responses are cached per type in the browser, and server-side in transients.

### Click tracking

- **Helper**: `unipro_track_payload()` builds the array. `unipro_track_attr()` returns the escaped attribute, and `unipro_the_track_attr()` echoes it. Both use `esc_attr( wp_json_encode() )`, so templates never build JSON by hand. Menu links get the payload through `nav_menu_link_attributes`.
- **Tracked elements**: programme card links, filter items, breadcrumb links, the programme-type link on the detail page, Back to programmes, Apply now and Enquire now. Header, footer, slider and popup controls are tracked too.
- **Front end** (`assets/js/tracking.js`): one delegated capture-phase listener on `document`. It finds `closest('[data-track]')`, runs `JSON.parse` in try/catch (invalid JSON is ignored) and sends with `navigator.sendBeacon`, falling back to `fetch` with `keepalive`. Navigation is never blocked and failures are silent. Cards rendered by the filter are covered without re-binding.
- **Endpoint**: `POST /wp-json/programs/v1/track` validates strictly:
  - body ≤ 2 KB, otherwise **413**
  - malformed JSON returns **400**
  - `type` must be `click` and `event` must be `link` or `button`
  - `label` must be a slug of at most 60 characters
  - both `content_data` fields must be sanitized strings of at most 60 characters
  - unknown keys are dropped at every level
  - the server adds `timestamp` (ISO 8601, UTC) and `page_url` (path only; the query string is stripped so no emails or IDs are logged)

**Why the route is public** (`permission_callback => '__return_true'`): anonymous visitors generate the clicks. It is protected by:

1. a page nonce (`_utn`, action `unipro_track`); invalid → **403**
2. a per-visitor rate limit (120/min, keyed by a salted hash of the IP; the IP itself is never stored) → **429**
3. the 2 KB body limit
4. strict schema validation with unknown keys dropped
5. a log with no personal data: no IP, no email, no cookies

The nonce can be relaxed with `add_filter( 'unipro_track_require_nonce', '__return_false' )` if full-page caching keeps pages longer than the nonce lifetime.

### Where the tracking log is stored

```
wp-content/uploads/logs/data-track-YYYY-MM-DD.log
```

- The brief asks for both "`data-track.log`" and daily files, so the daily file is named `data-track-` plus the date.
- The directory is created automatically with an `index.php`, an `.htaccess` deny rule (Apache) and a `web.config` deny rule (IIS).
- On **nginx** add: `location ~* /wp-content/uploads/logs/ { deny all; }`
- Writes use `file_put_contents( …, FILE_APPEND | LOCK_EX )`. Failures return a 500 to the beacon and never affect the page.
- **Filters**: `unipro_track_log_dir` (directory) and `unipro_track_log_path` (full file path).
- **Cleanup**: a daily WP-Cron event (`unipro_track_cleanup`) deletes logs older than 30 days (`unipro_track_retention_days`).
- Logs are git-ignored. A sample log file is shared separately.

### Sample log lines

Real lines captured on a local install by clicking through the site:

```
{"timestamp":"2026-12-07T11:32:27+00:00","page_url":"/","payload":{"type":"click","event":"button","button":{"label":"hero-next"},"content_data":{"sectionName":"home-hero","uiComponent":"componentButton"}}}
{"timestamp":"2026-12-07T11:32:28+00:00","page_url":"/","payload":{"type":"click","event":"link","link":{"label":"see-more-postgraduate"},"content_data":{"sectionName":"home-programmes","uiComponent":"componentCard"}}}
{"timestamp":"2026-12-07T11:32:28+00:00","page_url":"/programmes/postgraduate/","payload":{"type":"click","event":"link","link":{"label":"filter-all"},"content_data":{"sectionName":"programme-filter","uiComponent":"componentFilter"}}}
{"timestamp":"2026-12-07T11:32:29+00:00","page_url":"/programmes/","payload":{"type":"click","event":"link","link":{"label":"filter-undergraduate"},"content_data":{"sectionName":"programme-filter","uiComponent":"componentFilter"}}}
{"timestamp":"2026-12-07T11:32:29+00:00","page_url":"/programmes/undergraduate/","payload":{"type":"click","event":"link","link":{"label":"program-card-bachelor-of-engineering"},"content_data":{"sectionName":"programme-listing","uiComponent":"componentCard"}}}
{"timestamp":"2026-12-07T11:32:30+00:00","page_url":"/programmes/bachelor-of-engineering/","payload":{"type":"click","event":"link","link":{"label":"programme-type-undergraduate"},"content_data":{"sectionName":"programme-overview","uiComponent":"componentLink"}}}
{"timestamp":"2026-12-07T11:32:31+00:00","page_url":"/programmes/bachelor-of-engineering/","payload":{"type":"click","event":"link","link":{"label":"breadcrumb-programmes"},"content_data":{"sectionName":"breadcrumbs","uiComponent":"componentBreadcrumb"}}}
{"timestamp":"2026-12-07T11:32:32+00:00","page_url":"/programmes/bachelor-of-engineering/","payload":{"type":"click","event":"button","button":{"label":"open-enquiry-form"},"content_data":{"sectionName":"programme-overview","uiComponent":"componentButton"}}}
{"timestamp":"2026-12-07T11:32:33+00:00","page_url":"/programmes/bachelor-of-engineering/","payload":{"type":"click","event":"button","button":{"label":"close-enquiry-form"},"content_data":{"sectionName":"enquiry-form","uiComponent":"componentButton"}}}
{"timestamp":"2026-12-07T11:32:33+00:00","page_url":"/programmes/bachelor-of-engineering/","payload":{"type":"click","event":"link","link":{"label":"back-to-programmes"},"content_data":{"sectionName":"programme-overview","uiComponent":"componentLink"}}}
{"timestamp":"2026-12-07T11:32:34+00:00","page_url":"/programmes/master-of-engineering/","payload":{"type":"click","event":"link","link":{"label":"apply-now"},"content_data":{"sectionName":"programme-overview","uiComponent":"componentLink"}}}
{"timestamp":"2026-12-07T11:32:35+00:00","page_url":"/apply/","payload":{"type":"click","event":"link","link":{"label":"nav-study"},"content_data":{"sectionName":"site-header","uiComponent":"componentNav"}}}
```

### Lead form popup

- **Enquire now** (and any `[data-enquiry-open]` element) opens a native `<dialog>`, with the programme and level pre-selected.
- The selects are dependent: Level → Programme and Country → City.
- Client-side validation runs first, then `POST /wp-json/programs/v1/enquiry`, which is protected by:
  - a form nonce
  - a honeypot field
  - a rate limit
  - server-side validation
- Valid submissions are stored as private **Programs → Enquiries** and emailed to the site admin.
- On success the form is replaced by the Thank-you alert from the Figma.

### Bonus items

- **Caching**: transient caching of programme ID queries and REST results, invalidated on save or term change.
- **JSON-LD**: `Course` + `BreadcrumbList` on detail pages.
- **Unit tests**: `tests/test-tracking-validation.php` (17 assertions, runs without WordPress).
- **Seeder**: WP-CLI command `wp unipro seed` plus an admin screen.
- **Log rotation**: daily files, with files older than 30 days removed by WP-Cron.

## Decisions

- **Classic theme, not a block theme.** The routing, PHP templates and `get_template_part()` card are easier to follow and review. The brief's PHP examples are classic-template code.
- **All functionality in the theme**, because the brief allows no plugins. Activation tasks run on `after_switch_theme`.
- **Card fields follow the brief** (image, title, year, duration) rather than the Figma's description text. Styling follows the Figma.
- **Results container outside the interactive regions.** Swapping server-rendered HTML there never conflicts with the Interactivity runtime, and the same PHP card renders both the no-JS page and the filtered result.
- **No jQuery** on the front end, **no hardcoded URLs or IDs** (menus, Customizer and `home_url()` helpers), and **no `query_posts()`**.
- **Fonts**: Lexend is loaded from Google Fonts. Disable with `add_filter( 'unipro_load_google_fonts', '__return_false' )` and self-host if required.

## Known limitations

- Slider images 2 and 3 and the home "Careers" copy are placeholders. Replace them with the final Figma exports (`unipro_hero_slides` filter, or edit `front-page.php`).
- The text wordmark is shown until a logo is uploaded under _Site Identity_.
- Country and City are a short static list (`unipro_enquiry_options` filter).
- Server-side Interactivity directive processing is not used (classic templates). The initial markup is rendered to match the state instead.

## Plan vs Actual

- Added a REST-backed filter (the bonus) instead of pre-rendering all cards, because it reuses the PHP card and keeps the payloads identical.
- Added an error state alongside loading and empty: a failed fetch falls back to a normal page load.
- The lead form backend (private Enquiries + email) was not in the brief. It was added so the popup does something real.

## Git workflow

```
main ── uat ── dev ── feature/programs-module
```

1. `main` was created with only `.gitignore` and a README stub.
2. `uat` was branched from `main`, and `dev` from `uat`.
3. All work was done on `feature/programs-module` (branched from `dev`) in small conventional commits (`feat:`, `fix:`, `docs:`, `chore:`, `test:`).
4. PRs, each with a title, what changed, how to test and known limitations:
   - `feature/programs-module → dev`
   - `dev → uat`
   - `uat → main`

There are no direct commits to `dev`, `uat` or `main`.

## AI disclosure

AI tools were used. See `AI-USAGE.md` for the tool name and the prompts.
