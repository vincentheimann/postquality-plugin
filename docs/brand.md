# PostQuality Content Review Manager — Brand Guidelines

_This file is the single source of truth for brand, copy, and tone decisions in the WordPress admin panel. The agent must read this file before writing any UI text, labels, or copy. It answers to the [North Star](north-star.md): read that page first; where this file disagrees with it, the North Star wins and this file is corrected._

---

## Brand Identity & Tone

**Name:** PostQuality Content Review Manager (full name) — short form **PostQuality**, one word; see [Naming](#naming) for which surface uses which
**Slug / text domain:** `postquality` (permanent once the WordPress.org listing is approved; ADR 0019)
**Tagline (readme short description):** See what would make each post stronger, and keep your back-catalog sharp. AI reviews that leave the writing to you.
**Category:** AI content review for WordPress posts
**Target audience:** The person who writes the post comes first: the persona of [`docs/user-paths.md`](user-paths.md), a solo professional blogger in any niche. Editors and whoever runs the blog benefit because authors choose to use it.

### Voice & Tone
- **A second reader, not a grader:** Speak like a colleague who has read the post and wants the author to write the next one. Be precise and clear about the post, and leave the writing and the voice to the author.
- **Casual & Encouraging:** Don't be robotic or overly corporate. Use a friendly "colleague" tone.
- **Next step first:** Lead with what would make the post stronger and what to do next; the score follows.

---

## Value Proposition

> A second reader for every post: see what would make it stronger and keep your own voice. A review never changes the post.

Promotional wording and the KPI figures behind it: story 53 (needs refinement with the owner's real KPIs) writes them to `docs/messaging.md`, which then replaces this line as the canon for public surfaces. That file answers to the North Star too.

---

## Copy Rules (Agent Instructions)

### Do
- Use clear, actionable verbs for CTAs (e.g., "Review Post", "Rewrite Content", "Apply Changes").
- Frame everything as **strengthening what the author meant to say**, in their own voice, never as bringing the post to a standard.
- Be concise. Real estate in the WP admin panel is valuable. Lead with the suggestions and takeaways, then the score.
- Explain errors gently with actionable solutions (e.g., "Could not connect to n8n. Check your Webhook URL in Settings."). The Settings step is for administrators; everyone else is told to ask an administrator.
- Copy for any action that changes a post (a rewrite, an insert) says that the author decides what changes.

### Don't
- Never use accusatory or purely negative framing (e.g., "Your post is terrible", "Failed completely"). Replace it with the next step (e.g., "Start with the introduction").
- Never rank or compare authors by their scores, and never speak about a person instead of a post.
- Editorial Standards copy says the standards advise: never "required", "must" or "fails".
- Do not use overly complex jargon unless standard for SEO/blogging.
- Avoid patronizing praise. They are professionals.

### UX Writing Examples

| Context | Good Copy | Bad Copy |
|---|---|---|
| No reviews yet | "No reviews found. Trigger a review to get started." | "You haven't done anything yet!" |
| Successful review | "Review complete. View takeaways." | "Success! Your post was successfully reviewed!" |
| Action button | "Review Post" | "Click here to run n8n" |

---

## Visual Design (Admin Panel)

- Stick closely to the native **WordPress Admin UI** design language.
- Use standard WordPress CSS classes (`.button`, `.button-primary`, `.notice`, `.notice-success`, `.dashicons`).
- Avoid reinventing the wheel with custom complex CSS unless necessary to organize large datasets (like tabs for review details).
- Which message comes first, in this order of priority (what matters most to the author, not how a screen is laid out):
  1. What would make the post stronger: the suggestions and takeaways
  2. What the author can do next: the actions (Review/Rewrite)
  3. The score and status, the author's guide to the post over time
- The logo lockup, the imagery direction and the WordPress.org assets: see Lockup and Imagery below.

### Icon

Owner decision 2026-10-12 (story 51).

- **Mark:** a geometric Q whose tail continues into a check: "quality, verified".
- **Construction:** a perfect ring (R = 7, stroke 2.5 on a 20-unit grid). Ring diameter : check long arm : check short arm = φ² : φ : 1 (φ = 1.618). The tail starts just inside the ring's inner edge and descends at 45° to the corner; the long arm rises at 45°. One stroke weight, round terminals, bounding box centred, the whole scaled to a 19-unit width.
- **Colours:** tile `#1b2a41`, mark `#ffffff`, check `#00a32a` (the dashboard's Ready status green). The admin menu shows the mark in one colour, built from filled shapes only so WordPress can recolour it for every admin color scheme.
- **Files:** `assets/icon.svg`, `assets/icon-128x128.png`, `assets/icon-256x256.png`, `assets/icon-512x512.png` (Freemius product image); the postquality.com favicon is `icon.svg` with `icon-128x128.png` (story 85); `postquality/admin/img/postquality.png` (Freemius opt-in screens, named `<slug>.png`); the menu icon is the base64 SVG constant `PostQuality_Admin::MENU_ICON`.
- **Rules:** never mirror it (the check must rise to the right), never stretch it, never add a third colour, the wordmark lockup is in § Lockup below (its outlined-SVG artwork: `assets/lockup-b.svg`, `assets/lockup-b-dark.svg`), no WordPress, Claude, Anthropic or n8n trademark.

### Lockup

Owner decisions 2026-10-22/23 (story 57's UX pass, picked on the band; story 86 build brief D2). Specs from the site's design spine (`_bmad-output/initiative-post-quality-manager/ux-postquality-website/DESIGN.md` § Lockup); first applied on postquality.com (story 86). The wordmark follows the name of 2026-12-07 (story 154, Decision 7): "PostQuality" 600 + "Content Review Manager" 400, B on one line, C stacked; the WordPress.org banners carry C since story 159; postquality.com carries it since story 157.

| Variant | Anatomy | Where |
|---|---|---|
| **B** (primary) | Icon + "PostQuality" 600 + "Content Review Manager" 400, one line (a header wraps it on a narrow screen). On light: `#1b2a41` + `#50575e`. On dark: `#ffffff` + `#c3ccd9`, on the band `#33496b` | Every header, the sharing card. It is the full name for the first-mention rule |
| **C** | Stacked: "PostQuality" 0.46 T over "Content Review Manager" 0.31 T, 0.17 T between the lines; tile 40 px or more | The WordPress.org banners, beside the 64 px tile; square spots off the site; not used on postquality.com |
| **D** | Icon + "PostQuality" 600 | Only where the full name is already on the page: the site footer (20 px tile, text `#50575e`), a second mention |
| **F** | The icon alone | Favicon (16, 32), the 404 page (64), avatars, the 128/256/512 px files, the Freemius product image, anything under a 20 px tile |
| E | Rejected: B set in a serif | A second wordmark would read as a second brand |

- **Units of T** (the tile's side): wordmark 0.63 T, so its cap height matches the Q's ring; gap icon → text 0.375 T (12 px at a 32 px tile, 10.5 at 28, 7.5 at 20, rounded to whole pixels); clear space 0.5 T on all four sides (F alone 0.25 T where a platform adds no padding).
- **Sizes in use:** site header 32 px (28 px on phones), footer 20 px, 404 icon 64 px, sharing card 91 px (the largest tile that keeps B on one line inside the card's 60 px margins, story 157). Minimum tile 20 px for one-line wordmarks (C: 40 px); below that, or where B does not fit (about 345 px wide at a 28 px tile, the clear space aside; 210 px with the 2026-10-08 name), only F, down to 16 px. A header never drops to F: on a narrow screen it wraps instead.
- **Live text, not artwork (D2):** on the website the wordmark is HTML text in the system sans next to the icon SVG, sized in T-units, so it is accessible and needs no asset pipeline. The outlined-SVG wordmark (source typeface Inter, SIL OFL 1.1) for places that cannot set text is `assets/lockup-b.svg` (light) and `assets/lockup-b-dark.svg` (on the band), generated by `bin/outline-wordmark.py` (story 41, 2026-10-24); the rendered lockup assets are the sharing card PNG and the WordPress.org banners, see § Imagery and the WordPress.org assets.
- **Dark surfaces:** the tile never sits directly on `#1b2a41` (1.00:1, it disappears). On any dark surface the lockup sits on the band `#33496b` (tile vs band 1.59:1, white text 9.11:1). A 1 px white keyline outside the tile is the fallback only for a dark surface that cannot be recoloured, and only from a 48 px tile up. The icon file itself stays identical everywhere.

### Imagery and the WordPress.org assets

Owner delegation 2026-10-24 (story 41).

- **Imagery direction:** the brand's own artwork only — the lockup on the band, the tagline, and captures of the plugin in use on a demo site (fictional posts and scores, captioned as such). No stock photo, no illustration, no third-party mark, no screenshot inside a banner. The banners carry the sharing card's elements (the band, the lockup, the tagline) in a layout of their own, lockup C beside the tile since story 154 (the sharing card keeps B), set for the label WordPress lays over them (Banner composition below); the WordPress.org screenshots are the postquality.com captures, copied as they are.
- **Artwork face:** Inter (SIL OFL 1.1), installed locally, for the rendered PNGs and the outlined SVGs. The website keeps the system sans as live text (D2). Never a web font request or a font CDN.
- **No localised or RTL banner:** one English set; the directory shows it for every locale.
- **Where:** `assets/` at the repository root, the WordPress.org assets folder. `bin/zip.js` zips only `postquality/`, so nothing here ships in the plugin. Only these files go to the SVN `assets/` (story 96's deploy stages exactly these eight by name and syncs nothing else): `icon-128x128.png`, `icon-256x256.png`, `icon.svg`, `banner-772x250.png`, `banner-1544x500.png`, `screenshot-N.png`; `assets/src/`, the lockup SVGs and `icon-512x512.png` stay in the repository. (The former `assets/portfolio/` folder left the repository on 2026-12-23: the portfolio moved to the private workspace.)

| File | Size | Source | Re-render |
|---|---|---|---|
| `assets/banner-772x250.png` | 772 × 250 | `assets/src/banner.html` | headless Edge with a fresh throwaway `--user-data-dir`: `--headless=new --hide-scrollbars --disable-lcd-text --force-color-profile=srgb --window-size=772,250 --screenshot=<file>` (the full command is in the HTML's comment; `--disable-lcd-text` keeps the text free of ClearType colour fringes). Then the font check: render a copy of the page with `font-family: Inter, monospace` and compare; identical PNG bytes mean Inter resolved, a different file means Edge fell back to system-ui |
| `assets/banner-1544x500.png` | 1544 × 500 | the same page | the same with `--force-device-scale-factor=2` (the window size stays 772,250) |
| `assets/screenshot-1.png` | 1440 × 911 | `postquality.com/assets/img/review-list.png` | copy, never re-encode; `readme.txt` caption 1 (Post Reviews) |
| `assets/screenshot-2.png` | 960 × 824 | `postquality.com/assets/img/review.png` | copy; caption 2 (the review) |
| `assets/screenshot-3.png` | 2048 × 1488 | `postquality.com/assets/img/dashboard.png` | copy; caption 3 (the Dashboard) |
| `assets/lockup-b.svg` | viewBox 425.02 × 64 (T = 32; story 154) | `bin/outline-wordmark.py`, `assets/icon.svg`, Inter | `uv run --no-cache --with fonttools python -I bin/outline-wordmark.py` |
| `assets/lockup-b-dark.svg` | the same, the band `#33496b` behind | the same | the same run writes both |

- **Banner composition (story 122, owner 2026-11-10; the lockup since story 154, owner 2026-12-07, Decision 7):** the band `#33496b` full-bleed, a 40 px safe margin, the content at the top: lockup C beside a 64 px tile (gap 24 px; "PostQuality" 600 white over "Content Review Manager" 400 `#c3ccd9`, sized and spaced in T-units as § Lockup's C, both lines within the tile's height; the 2026-11-10 layout set B on one line at 40 px, where the longer name no longer fits the 692 px measure), 16 px under it the tagline verbatim in white at 20 px over the full 692 px measure (two balanced lines; at 22 px two lines do not fit), the right side quiet. Everything ends above y 174 with band in between (the text ends at y 168): in More Details, in a window of 792 px or more, WordPress lays the plugin's name in a dark label 26 px from the left and 174 px from the top (30 px type, about 50 px tall, a faint glow), over whatever the banner has there. Below 792 px WordPress shows only the banner's upper part and moves the label over the lockup, a limit of core's layout that the owner accepted. The tagline sits 0.25 T under the tile, inside the lockup's 0.5 T clear space (§ Lockup): an exception the banner's 250 px height forces (story 41's banner had 20 px). No domain line: the listing names the plugin. PNGs under 4 MB (banners) and 10 MB (screenshots). The label is one line whatever the name's length (core's `white-space: nowrap`, WordPress 7.1.5): the full name widens it to about x 588 and never moves its top, and its faint glow (10 % white) now runs along the tagline's second line, to about x 618. Story 159 re-laid the banners with lockup C.
- **Lockup SVGs:** paths only (no `<text>`, no font reference), the icon's tile rect and mark group copied byte for byte from `assets/icon.svg` inside a `translate(16 16) scale(1.6)` group; the wordmark at 0.63 T with its cap height centred on the Q ring's centre line, gap 0.375 T, clear space 0.5 T on all four sides, GPOS pair kerning applied. Light: `#1b2a41` + `#50575e` on transparent. Dark: `#ffffff` + `#c3ccd9` on the band. Re-run the script after any change to the icon or the wordmark; it reads `Inter-VariableFont_opsz,wght.ttf` from the user's Windows fonts (or `--font`).
- **Captions:** `readme.txt` § Screenshots numbers the files; a new capture replaces the file with the same number and keeps the caption.

---

## Naming

_Owner decision 2026-12-07 (story 154, [ADR 0019](adr/0019-plugin-renamed-after-directory-review.md)), replacing the decision of 2026-10-08 (story 10: "Post Quality Manager", short form "Post Quality", slug `post-quality-manager`, which this section had called permanent). WordPress.org's pre-review of 4.0.8 (2026-11-25) judged that name too generic. The WordPress.org slug is a one-way door: it names the plugin folder, the main file, the text domain and the directory URL, and it can never change once the listing is approved. The display name can change later; the slug cannot. Story 154 applied these rules to the plugin, its tooling and its records; story 157 applied them to postquality.com._

| Surface | Use | Example |
|---|---|---|
| Plugin Name header, `readme.txt` name line and first sentence, README title, release notes, the welcome notices, the privacy policy text and its title, the feedback email's subjects and environment line, the Freemius product name, first mention in any text | Full name | **PostQuality Content Review Manager** |
| WP admin top-level menu label and its page title; the post editor's box; the weekly schedule's label; in-copy cross-references; the n8n client's User-Agent and the Application Password's name; anywhere space is tight | Short form, one word | **PostQuality**, "PostQuality → n8n Workflow", `PostQuality/<version>`, "PostQuality (n8n) <date>" |
| Submenu labels | Screen name, unchanged | Dashboard, Post Reviews, n8n Workflow, Settings |
| Page headings (`<h1>`, React app shells) | Screen name only, never the product | "Dashboard", not "Content Quality Dashboard" |
| Slug, plugin folder, main file, text domain, Free zip root, release asset; the Pro build's root (Freemius's paid version slug) | `postquality`; `postquality-premium` | `postquality/postquality.php`, `postquality-<version>.zip`, `postquality-premium/postquality.php` |
| Fallback slug, if the review team refuses `postquality` (owner, 2026-12-07): a second, mechanical pass | `postquality-content-review-manager` | — |
| `readme.txt` short description | The tagline above, verbatim (115 chars, limit 150) | — |
| Code names: classes, functions, hooks, nonces, AJAX and admin-post actions, the option group, query args, constants, admin page slugs, script and style handles, JS globals (story 88, 2026-10-26; `tests/harness/prefix-harness.php` enumerates them) | `PostQuality_` / `postquality_` / `POSTQUALITY_` / `postquality-` / `postquality…` camel case | code-only: `PostQuality_Admin`, `postquality_fs()`, `POSTQUALITY_VERSION`, `admin.php?page=postquality-dashboard`, `postqualityAdmin` |
| Stored names: options, user meta keys, capabilities, the cron hook and schedule, the `postquality_reviews` table, the `postquality_settings[…]` form fields (story 91, 2026-10-26; `tests/harness/prefix-harness.php` Row 10 enumerates them). A one-time upgrade, `PostQuality_Activator::migrate_stored_names()`, moves an existing site's data from the old `pqm_` names, which live only in that class's legacy map | `postquality_` | code-only: `postquality_settings`, `postquality_view_reviews`, `postquality_cron_review_posts` |
| Kept as they are (owner, 2026-10-26): the `X-PQM-Token` header, the REST namespace `post-quality/v1`, the `WP_Error` codes in REST responses (`pqm_forbidden`, `pqm_feature_gated`…), CSS classes, DOM ids and `data-pqm-*`, element expandos (`el.pqmBusy`…), the per-site webhook path prefix `pqm-execute-`, the template's `__PQM_*__` placeholders and node ids, the `metadata.pqmInsert` block marker, file names | `pqm` / `PQM` | code-only |
| The n8n workflow's and webhook credential's names a new setup creates, which both templates and `PostQuality_N8n::credential_names()` share, and the provisioning message that names that workflow (owner, 2026-12-10, story 163; the Anthropic credential from story 168, 2026-12-14; "Post Quality" with a space from story 154 until then). An existing setup keeps the names n8n holds (a pre-168 one keeps "Anthropic - Claude"): the plugin finds its objects by id, and Update keeps n8n's names | Short form, one word | "PostQuality — example.com", "PostQuality webhook - example.com", "Anthropic - example.com" |
| The GitHub repository and its clone's folder on disk (owner, 2026-12-08; `post-quality-manager` until chore 156). The old address redirects only while no repository on the account takes that name | `postquality-plugin` | github.com/vincentheimann/postquality-plugin |
| Kept as they are: the `package.json` name, the BMad initiative folder and `project_name` (story 154); the archive repository and its clone's folder (owner, 2026-12-08) | `post-quality-manager`; the archive `post-quality-manager-archive` | `initiative-post-quality-manager` |
| Domain, support mailbox, `Plugin URI` | `postquality.com` (owner, 2026-10-09, ADR 0013) | https://postquality.com, hello@postquality.com |
| `Author URI` | The owner's WordPress.org profile, never the `Plugin URI`: WordPress.org's upload form refuses the two when they are equal (owner, 2026-11-24, bug 151) | https://profiles.wordpress.org/heimvin/ |

### Rules

- **The slug is asked of the review team.** The directory derives the slug from the Plugin Name, which would give `postquality-content-review-manager`, the fallback; story 38's reply asks for `postquality` explicitly, and the slug becomes permanent at approval. Checked 2026-12-07: the directory's API knew neither slug.
- **One word: PostQuality.** Capital P and Q, no space, no hyphen: never "Post Quality", "Postquality" or "Post-Quality" in copy. Lowercase `postquality` is an identifier only (slug, folder, text domain, domain, account). "Post Quality" with a space ships nowhere, the n8n names included since story 163 (`tests/harness/release-header-harness.php` Row 11); it lives on only in the n8n objects of a setup made before, which keep their names.
- **"Content Quality" is retired as a name.** Lowercase "content quality" stays as the generic concept in prose ("your blog's content quality"). Never capitalise it as a product or menu name.
- **"PQM" never reaches a user.** Not in admin copy, `readme.txt`, release notes or user docs. "PQ" is not a short form either.
- **The tagline is provider-neutral.** It names no workflow engine and no model vendor; "AI" stays as the discovery keyword. The long description may mention n8n and the AI providers as integrations ("through your own n8n workflow"), never as part of the name.
- **No third-party trademark in the name, slug, tagline or imagery** — not "WordPress", "Claude", "n8n", "OpenAI", "Google" (story 38 AC4). The pattern "X for Y" is acceptable in a description; "Y – X" is not.
- **One name per sentence.** Do not pair full name and short form in the same sentence; introduce with the full name, continue with the short form.
- **The domain is the short form.** `postquality.com` is a URL, not a third spelling of the name: pages on it still introduce the product as PostQuality Content Review Manager.

