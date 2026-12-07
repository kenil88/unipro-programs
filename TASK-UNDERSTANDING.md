# Task Understanding – Programs Module

## 1. Summary

I will build a classic WordPress theme ("UniPro") that turns the University Website Figma into a responsive site: Home, the Undergraduate/Postgraduate programme screens, the "Register your interest" popup and its Thank-you state.
Inside the theme I will build a Programs module with no plugins: a `program` post type (URL base `programmes`) with a hierarchical `program-type` taxonomy (Undergraduate, Postgraduate) and 10 seeded programmes.
Each programme has Academic Year, Duration and a repeater of content sections. They are edited in a custom React meta box built with `@wordpress/scripts`.
Custom rewrite rules give `/programmes`, `/programmes/{type}` and `/programmes/{programme}`. A reusable card and a detail page display the programmes.
The listing gets an Interactivity API filter that does not reload the page.
Every clickable element carries a `data-track` JSON payload. A delegated listener sends it with `sendBeacon` to a REST endpoint, which validates it and appends it to a daily JSON Lines log in `uploads/logs/`.

## 2. Task breakdown (order and estimate, 8 h)

| # | Work | Estimate |
|---|------|----------|
| 1 | Read brief + Figma, write this document, set up repo and branches | 0:30 |
| 2 | Theme scaffold: header, footer, menus, CSS variables from Figma | 0:45 |
| 3 | CPT, taxonomy, default terms, `register_post_meta()` | 0:30 |
| 4 | React meta box: fields, repeater (add/remove/reorder/collapse), media library, save with nonce and capability check | 1:30 |
| 5 | Rewrite rules, slug conflict guards, titles, breadcrumbs | 0:45 |
| 6 | Reusable card + listing templates + detail page | 1:00 |
| 7 | Home page (slider, careers, programme types) + lead form popup + Thank-you | 1:00 |
| 8 | Interactivity API filter + REST endpoint for results | 0:45 |
| 9 | Tracking helper, delegated JS, REST endpoint, validation, log writer | 0:45 |
| 10 | Seeder, testing, README, PRs | 0:30 |

## 3. Architecture

Everything lives in the theme because the brief does not allow third-party or custom plugins. I use a **classic theme**: the custom routing, PHP templates and `get_template_part()` cards are simpler and easier to review there than in a block theme.

```
unipro/
├── style.css, functions.php, screenshot.png
├── header.php, footer.php, front-page.php, index.php, 404.php
├── archive-program.php            /programmes
├── taxonomy-program-type.php      /programmes/{type}
├── single-program.php             /programmes/{programme}
├── template-parts/
│   ├── program-card.php           reusable card (args: post_id, section, heading_level)
│   ├── programs-listing.php       shared listing + filter bar
│   └── enquiry-modal.php          lead form popup + thank-you state
├── inc/
│   ├── helpers.php                constants, cached queries, URL helpers
│   ├── setup.php                  supports, menus, assets
│   ├── customizer.php             site links/contact (no hardcoded URLs)
│   ├── post-types.php             CPT, taxonomy, activation
│   ├── meta.php                   register_post_meta, meta box, save
│   ├── routing.php                rewrite rules, conflicts, titles, breadcrumbs
│   ├── template-tags.php          card helper, grid, breadcrumbs, icons
│   ├── tracking.php               data-track helper, REST /track, logger, cron
│   ├── rest.php                   REST /programs for the filter
│   ├── enquiry.php                lead form endpoint + private storage
│   ├── schema.php                 JSON-LD (bonus)
│   └── seeder.php                 sample data + WP-CLI (bonus)
├── src/admin/                     React meta box source (JSX)
├── build/                         compiled admin.js / admin.css / admin.asset.php
├── assets/css/main.css            front-end styles
├── assets/js/                     programs-filter.js (module), tracking.js, site.js, enquiry.js
└── tests/                         tracking helper + validation tests (bonus)
```

## 4. Technical approach

**(a) Build.** PHP templates with one card template part used everywhere (listing, related programmes, REST output). The meta box mounts a React app (`@wordpress/element`) that keeps state and writes JSON into a hidden field. PHP verifies the nonce and `edit_post` capability, then sanitizes each key on `save_post_program`. Type URLs get explicit top rewrite rules built from the term slugs, so they win over the single-programme rule. Programme slugs equal to a type slug are renamed, and conflicting new type slugs are refused.

**(b) Data tracking.** One helper builds the payload array and outputs `esc_attr( wp_json_encode() )`. It is used in every template and also added to menu links through `nav_menu_link_attributes`. A small vanilla script uses a single delegated capture-phase click listener: it finds `closest('[data-track]')`, parses the JSON in try/catch and sends it with `sendBeacon` (fallback `fetch` with `keepalive`). `POST /wp-json/programs/v1/track` checks the size, a page nonce, a rate limit and the exact schema, drops unknown keys, adds `timestamp` and `page_url` (path only), and appends a JSON line with `LOCK_EX` to `uploads/logs/data-track-YYYY-MM-DD.log`.

**(c) Interactivity API.** The filter links are real links (no-JS fallback). A `unipro/programs` store intercepts clicks, fetches `GET /wp-json/programs/v1/programs?type=…` (bonus REST fetch), swaps the server-rendered cards, updates the heading, breadcrumbs and document title, and calls `history.pushState`. `popstate` handles back/forward. Loading, empty and error states are bound with `data-wp-bind--hidden`.

## 5. Assumptions

1. **"No third-party or no custom plugins"**: all functionality goes in the theme. "Flush rewrites on activation" therefore means `after_switch_theme`.
2. **Log file name**: the brief asks for daily files *and* `uploads/logs/data-track.log`. I use `uploads/logs/data-track-YYYY-MM-DD.log`, which satisfies both and stays filterable.
3. **Card content**: the Figma cards show a description, but the brief says image, title, academic year and duration only. I follow the brief and keep the Figma styling.
4. **Grid**: the Figma shows 2 columns; the brief asks for 3 / 2 / 1. I use 3 / 2 / 1.
5. **Missing designs** (detail page, "All" listing, filter bar, breadcrumbs): designed in the same visual language.
6. **Lead form**: the brief does not define a backend. Submissions are validated, stored as private "Enquiries" and emailed to the admin. Personal data never goes to the tracking log.
7. **Country / City**: a small filterable list (India, UAE, UK, Other).
8. **Slider**: the Figma shows 3 dots, so there are 3 slides (filterable via `unipro_hero_slides`).
9. **build/** is committed so the theme works without running npm.

## 6. Questions

1. Should the lead form post to a CRM, or is storing and emailing enough?
2. Is `data-track-YYYY-MM-DD.log` acceptable as the reconciliation of the two log-name requirements?
3. Should the Figma "description" appear on cards (an excerpt), or strictly the four fields?
4. Real logo, slider images and copy: will final assets be supplied?

## 7. Risks

- **React meta box + block editor save**: verify that meta box data saves alongside the REST save.
- **Rewrite collisions** between `/programmes/{type}` and `/programmes/{slug}`: handled with top rules and slug guards, tested early.
- **Interactivity API on a classic theme**: directives are not processed server-side, so the initial markup must already match the state.
- **Cut first if short on time**: JSON-LD, WP-CLI seeder, log cleanup cron, unit tests (all bonus), then the slider autoplay.
