# Copy surfaces — PostQuality Content Review Manager

_Every place where a reader meets the plugin's words: which file or dashboard field owns the text, which item last wrote it, the limits that bind it and the statements it carries. This page records locations and constraints, never the text itself, so it cannot drift from the surfaces (PQM-44, 2026-12-23). The `/copywriting` skill (`.claude/skills/copywriting/SKILL.md`) reads it before it writes or reviews a surface. A new surface, or a surface that moves, corrects this page in the same change. Lengths and fields marked `[VERIFY]` are not recorded in either repository yet._

## The canon

What a surface may say comes from these files only, in this order; where two disagree, the first wins and the other is corrected through its own item.

| Statement | Where it lives | Notes |
|---|---|---|
| Mission, vision, principles, refusals, the test question | [`docs/north-star.md`](north-star.md) | Wins over every other file |
| Tagline | [`docs/brand.md`](brand.md) row **Tagline (readme short description)** | `tests/harness/release-header-harness.php` fails when the readme's short description is not this row, verbatim, at most 150 characters |
| Value proposition, pitch, benefit lines, KPI table | `docs/messaging.md` (PQM-43; not written yet). Until it exists: `docs/brand.md` § Value Proposition, and no benefit beyond what `postquality/readme.txt` states | A figure there is either measured (value, basis, date) or not published |
| Proof points (figures) | [`docs/cost-example.md`](cost-example.md): the cost per review, measured 4 November 2026 on fictional posts. No other figure is measured | Copies: the readme FAQ, the site's `/docs/#cost` and the home page's "Your own AI bill"; the site's `_tools/check_cost_copy.py` proves them |
| Words used and refused, names | `docs/brand.md` § Voice & Tone, § Copy Rules, § Naming; the North Star's "What we refuse" | One word "PostQuality"; "PQM" never reaches a user; no third-party trademark in the name, slug, tagline or imagery |
| Who we write for | `docs/user-paths.md`, the **Persona** line: a solo professional blogger, any niche | The author comes first (North Star principle 1) |
| Prices, plans, refund | [ADR 0013](adr/0013-pro-sold-through-freemius-before-public-release.md) D4–D6 and D10, `docs/distribution.md` § Licensing provider | Copied, never reworded |
| Policies | `docs/policies/` (`privacy.md`, `terms.md`, `refund.md`, `support.md`, `readme-external-services.md`) | The site's pages are copies; change the source first (workspace rule 10) |

## WordPress.org listing

| Surface | Owning file | Last written by | Constraints | Carries |
|---|---|---|---|---|
| Plugin name line | `postquality/readme.txt` line 1, the plugin header `Plugin Name` | story 154 (ADR 0019) | The full name; must equal the plugin header (`release-header-harness.php`); no third-party trademark | Name |
| Short description | `postquality/readme.txt`, the line after the header; the plugin header `Description` | PQM-14 | At most 150 characters; the `docs/brand.md` tagline verbatim (harness) | Tagline |
| Tags | `postquality/readme.txt` `Tags:` | story 154 (the folder move; the words `[VERIFY]`) | The directory shows at most 5 `[VERIFY]` | — |
| Description, Installation, FAQ | `postquality/readme.txt` § Description, § Installation, § Frequently Asked Questions | PQM-13, PQM-14 | The whole file under 10,240 bytes (harness; read the file's size before adding a byte, it sits a few bytes under); each sentence true of the whole product (a review never changes a post; Rewrite does, and says so); n8n and the AI provider named as integrations only (`docs/brand.md` § Naming, Rules); cost figures copied from `docs/cost-example.md` | Value proposition, the Free features, requirements, cost proof point, Free and Pro split |
| External services | `postquality/readme.txt` § External services | story 95 | The directory's disclosure rule; facts equal `PostQuality_Admin::privacy_policy_content()` and `docs/policies/readme-external-services.md` | Data that leaves the site |
| Screenshot captions | `postquality/readme.txt` § Screenshots | a fix of 2026-11-19 | Numbered like `assets/screenshot-N.png`; fictional posts and scores said as such | — |
| Changelog entry | `postquality/readme.txt` § Changelog | PQM-59 | One entry, the current version, one or two lines for a site owner (`/release` step 3) | — |
| Banners | `assets/src/banner.html` → `assets/banner-772x250.png`, `banner-1544x500.png` | PQM-14 | The tagline verbatim in two balanced lines at 20 px over 692 px, ending above y 174 (`docs/brand.md` § Banner composition); re-render after any change | Name (lockup C), tagline |
| Icon | `assets/icon.svg`, `icon-*.png` | story 51 | `docs/brand.md` § Icon; no text | — |

## GitHub

| Surface | Owning file or field | Last written by | Constraints | Carries |
|---|---|---|---|---|
| Plugin repository About (description, website, topics) | GitHub repository settings of `postquality-plugin` (no file; read with `gh repo view`) | `[VERIFY]` | 350 characters `[VERIFY]`; a setting change is recorded in `docs/github.md` (workspace rule 13) | Tagline |
| Website repository About | GitHub repository settings of `postquality.com` | `[VERIFY]` | As above | Name |
| README | `README.md` | PQM-14, PQM-38 | Full name first; the opening lines follow the tagline and value proposition | Value proposition, mission (pointer to the North Star), Free and Pro split |
| Release notes | `docs/release-notes/<version>.md`, appended to the GitHub Release body by `release.yml`'s `package` job | each release | House style of the notes in `docs/release-notes/unreleased/` (one file each, joined into `<version>.md` at release): a bold first sentence, plain words, what the site owner must do or "Nothing to do"; a pull request writes its paragraph in its description, the pull request also adds it as its own file in that folder | — |
| Changelog | `CHANGELOG.md`, written by release-please from Conventional Commit subjects | release-please | Its lines are the Conventional Commit subjects of the release, so a subject is public copy once released | — |

## postquality.com (repository `postquality.com`)

Every page restates the plugin: change the plugin's sentence first, then the site's (the site's `README.md` § Documentation drift).

| Surface | Owning file | Last written by | Constraints | Carries |
|---|---|---|---|---|
| Site description (footer, home JSON-LD, sharing card alt text) and title suffix | `_config.yml` `description`, `tagline` | story 86 | The site's README calls `description` the tagline: it follows the `docs/brand.md` row (PQM-14's site pull request) | Tagline |
| Sharing card | `_tools/og-card.html` → `assets/og-card.png` (1200 × 630, under 250 KB) | story 86 (words), story 157 (name) | The tagline verbatim at 40 px over 1040 px, one sentence per line; re-render by hand (site README § Sharing card) | Name (lockup B), tagline |
| Home page | `index.html` and its front matter `description` | PQM-60, PQM-55 | Five blocks (site README); the cost line copies `docs/cost-example.md` (`check_cost_copy.py`); no version or date | Value proposition, the Free features, Pro outcomes, requirements, cost proof point, the 1-site price |
| Features | `features.md` | PQM-12 | No claim beyond `docs.md`; bold labels are the plugin's own strings | Pro outcomes |
| Documentation | `docs.md` | PQM-55 | Each fact sentence of "Commands and settings" is the plugin's sentence, word for word; the cost answer copies `docs/cost-example.md` | Requirements, setup steps, FAQ |
| Pricing | `pricing.html`, `_data/pricing.yml` | PQM-60 | Prices and IDs from `docs/distribution.md` first; "What counts as a site?" carries every fact of the terms' section 3 | Prices, plans, guarantee |
| Policies | `privacy.md`, `terms.md`, `refund.md`, `support.md` | PQM-18 and their sources | Copies of `docs/policies/`, never reworded | Policies |
| Each page's meta description | the page's front matter `description` | the page's item | One sentence, unique to the page (site README § Discoverability) | — |

## Freemius

Field lengths and which texts are editable are not recorded (`docs/distribution.md`: only the checkout's title, language and CSS are documented as editable); PQM-49 reads them.

| Surface | Owning field | Last written by | Constraints | Carries |
|---|---|---|---|---|
| Product title, plan titles | Freemius dashboard, Settings → Information; Plans | story 92 | Full name; plans "Free" and "Pro" (ADR 0013 D10) | Name |
| Store title, sender names | Stores → Emails → Addresses | story 92 | Short form "PostQuality" | Name |
| Plan descriptions and feature lists, store texts | Freemius dashboard `[VERIFY]` | `[VERIFY]` | Lengths `[VERIFY]`; Pro features as `readme.txt` lists them | Free and Pro split |
| Checkout | Hosted checkout (`title`, `language`, CSS only) | story 86 | No text of our own beyond the title | Prices |
| Emails sent to buyers | Freemius templates `[VERIFY]` | `[VERIFY]` | `[VERIFY]` | — |
| Opt-in screen | the SDK's standard screen; `postquality/admin/img/postquality.png` | story 44 | Plugin name only, skippable (ADR 0013 D8); `postquality/vendor/freemius/` is never edited | Name |

## The plugin's own screens

All strings translatable through the text domain `postquality` (`__()`/`esc_html__()` in PHP, `@wordpress/i18n` in `src/`), with a `/* translators: */` comment wherever a placeholder is used; translations come from language packs only (`memory/delivery-pipeline.md`, Translations). `docs/brand.md` § Copy Rules and the order of messages apply to every screen.

| Surface | Owning file | Last written by | Constraints | Carries |
|---|---|---|---|---|
| Admin copy (Settings, n8n Workflow) | `postquality/admin/class-pqm-admin.php`, `postquality/admin/js/pqm-admin.js` | many items (`git log`) | Screen names unchanged (`docs/brand.md` § Naming) | — |
| Dashboard, Post Reviews, meta box | `src/dashboard/`, `src/post-reviews/`, `src/meta-box/`, shared labels in `src/kit/copy.js` | many items; `copy.js` PQM-20 | Labels the site's `docs.md` and `features.md` quote verbatim: a change here is followed by the site | — |
| Categories page and the category names field (Pro) | `src/categories/`; `postquality/includes/class-pqm-categories.php` (the field on Posts, Categories, the pass's reasons and messages) | PQM-40 | Proposals only, never a verdict: the author decides (North Star); no author, count or score on the page | — |
| Welcome notice | `PostQuality_Admin::welcome_state()` and `admin_notices()` | `[VERIFY]` | Shown to administrators until setup is complete | Next step |
| Setup guide | `src/setup/`, `src/n8n-connection/` | PQM-45 (its Get Pro line) | Quoted by the site's `docs.md` | Requirements |
| Get Pro, Renew Pro and the locked notes | `class-pqm-admin.php` (the plugin-row links and the "Available with Pro" notes), `postquality.php` (the lapse link), `src/setup/config-steps.js` | PQM-45 | Say what Pro gives, without nagging (PQM-45) | Pro outcomes |
| Privacy policy text | `PostQuality_Admin::privacy_policy_content()` | story 95 `[VERIFY]` | Same facts as `readme.txt` § External services | Data that leaves the site |
| Feedback email | `src/dashboard/feedback.js` (subjects and body) | PQM-27 (its links) | Full name in subjects and the environment line (`docs/brand.md` § Naming) | — |
| n8n names a setup creates | `PostQuality_N8n::credential_names()`, both templates | story 163, 168 | Short form; the templates are not edited for copy outside their own item | Name |
