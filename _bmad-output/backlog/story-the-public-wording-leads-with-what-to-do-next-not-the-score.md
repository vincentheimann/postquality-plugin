---
id: 193
type: story
title: "The public wording leads with what to do next, not with the score"
parent: none
covers: []
after: []
assignee: ""
refined: false
hitl: true
risk: medium
estimate: ""
---

# The public wording leads with what to do next, not with the score

## Description

Every public line that introduces PostQuality Content Review Manager says what to do next before it says what the score is, so an author reading the listing, the README or the website meets a helper first and a grader never. Today the tagline, the readme's short description, the README's opening and "Why this exists", the WordPress.org banners and the website lead with the score and with "quality control".

Source: the North Star (`docs/north-star.md`, arriving through the pull request of branch `chore/north-star`; owner decision 2026-12-23), principles 2 ("Inspire, never monitor") and 4 ("Suggestions lead, the score follows"). It came from the first feedback on the plugin, December 2026. The plan of that pull request names this ticket as a follow-up.

## Acceptance Criteria

(Written before the new tagline exists, so they state the outcome. Refinement completes them once the owner has answered the questions in Notes.)

1. **One tagline everywhere**
   **Given** the new tagline in `docs/brand.md`
   **When** every place in the inventory below is read
   **Then** each carries the same wording, the readme's short description is 150 characters or fewer, and the wording names no workflow engine and no model vendor (`docs/brand.md` § Naming rules)
2. **Suggestions come before the score**
   **Given** the tagline, the readme's short description and first paragraph, the README's opening and "Why this exists"
   **When** each is read from the top
   **Then** what to do next or what would make the post stronger is said before the score, and no line speaks of "quality control", of grading or of checking an author
3. **The harness stays green**
   **Given** the new tagline
   **When** `tests/harness/release-header-harness.php` runs (it compares the readme's short description with the tagline in `docs/brand.md`, verbatim)
   **Then** it passes, and so does the rest of the harness loop
4. **The listing validates**
   **Given** the edited readme
   **When** it is checked by the WordPress.org readme validator
   **Then** it has no error and no warning
5. **The website says the same**
   **Given** the website's repository
   **When** its pages are read for the old tagline and for "quality control"
   **Then** none remains, and the change travels in a pull request of that repository (its own rules govern)

## Boundaries

- Must not change: the naming rules (`docs/brand.md` § Naming): the name, the short form, the slug, the "provider-neutral" and "no third-party trademark" rules.
- Must not change: the score itself, its four pillars or where the product shows it. This ticket changes words only.
- The text follows `docs/north-star.md` and `docs/brand.md`; the first mention of the product is "PostQuality Content Review Manager", then "PostQuality".
- A change to the readme or the plugin header reaches the listing with the next release. This ticket does not release.

## References

- parent: none
- `docs/north-star.md` (arriving through the pull request of branch `chore/north-star`), principles 2 and 4
- `docs/brand.md` § Naming (the tagline rules), L11 (the tagline), L128 (the readme row)
- ticket 194 (`docs/brand.md` follows the North Star; it must not touch L11, this ticket owns it)
- ticket 190 (copy review of the listing's Description, Installation and FAQ: same file, to be sequenced)
- ticket 53 (promotional wording in measured KPIs, writes `docs/messaging.md`), ticket 60 (one messaging source for every surface), ticket 62 (Freemius surfaces carry the brand copy)
- `docs/distribution.md` L11, L45, L123 (the places that record the tagline)

## Notes

### Where the tagline and "quality control" appear (read 2026-12-23, main at 99601da)

The tagline is "Score every post, see what to fix next and keep your back-catalog sharp. AI content reviews, stored and tracked in WP Admin."

Plugin repository, the tagline verbatim:

| Place | Line |
|---|---|
| `docs/brand.md` | L11, the source; the harness reads it |
| `postquality/readme.txt` | L13, the short description shown in the directory |
| `postquality/postquality.php` | L5, the plugin header's Description |
| `assets/src/banner.html` | L61, the source of both banners |
| `assets/banner-772x250.png`, `assets/banner-1544x500.png` | rendered from that page; the text is in the image |
| `memory/naming.md` | L12, the recorded tagline |
| `docs/distribution.md` | L11, L45, L123 (the rows that say "the tagline in docs/brand.md"; they point at the source and need no edit unless they quote it) |
| `tests/harness/release-header-harness.php` | L202-203, the check that the short description equals the tagline |

Plugin repository, the same lead in other words (score first, or "quality control"):

| Place | Line | Wording |
|---|---|---|
| `README.md` | L3 | "a score for every post, what to fix first, and the trend across your blog" |
| `README.md` | L9-13, "Why this exists" | the back-catalog "quietly ages", "quality varies from one article to the next", "which posts need editorial attention", "every post is scored on four universal pillars" |
| `README.md` | L15 | "**Vision:** make automated quality control as standard…" (the pull request of `chore/north-star` replaces this line with the North Star's mission and vision; check after it merges) |
| `postquality/readme.txt` | L17-21 | "a score for every post, what to fix first, and the trend", "Review: a score on four pillars…", "Dashboard: your average score, its trend and the posts to fix next" |
| `docs/brand.md` | L24 | "Streamline your content quality control…" (ticket 194's line, not this one's) |

"Quality control" appears twice in the plugin repository outside `_bmad-output/`: `README.md` L15 and `docs/brand.md` L24. The readme's tag "content quality" and the lowercase concept "content quality" are the generic term `docs/brand.md` allows, not this change.

Website (`postquality.com` repository, not read in this pass, so each is `[VERIFY]` by a search of that repository): the home page, the features page, the pricing page, the page and meta descriptions, the social sharing card (its image carries the tagline, `docs/brand.md` § Imagery), the Freemius product description (`docs/distribution.md` L123 says it is the tagline), and any mention of "quality control".

### Related open tickets found by search ("messaging", "listing copy", "tagline")

- 190, "The WordPress.org listing's copy is reviewed" (backlog, no plan): edits the readme's Description, Installation and FAQ. Same file; whichever is built second rebases on the first. It may be sensible to build this ticket first, so 190 reviews the new wording.
- 53, "The promotional wording states the plugin's added value in measured KPIs" (backlog): writes `docs/messaging.md`; wants KPIs from the owner. Its "time saved" framing is compatible with the North Star only if it speaks of the author's time, not of monitoring.
- 60, "A copywriting skill writes every public surface from one messaging source" (backlog): would own the wording once built; this ticket gives it the first correct source.
- 62, "Freemius surfaces carry the brand copy" (backlog): plan names, bullets, checkout, opt-in; they inherit the new tagline.
- 70 and 122 (done) built the Add Plugins card and the banner; their records say how the card and the banners are checked (`docs/distribution.md` L64-67).

### Owner questions

- Open question (owner): the new tagline's wording. Limit 150 characters, provider-neutral, no third-party trademark (`docs/brand.md` § Naming rules). It leads with what to do next and may keep "AI" as the discovery keyword. Proposed for the owner to react to, not decided: "See what would make each post stronger next, and keep your back-catalog sharp. AI reviews that leave the writing to you." (120 characters, counted 2026-12-23; count again when the wording is final).
- Open question (owner): are the two banners re-rendered now, or at the next listing change? Re-rendering uses headless Edge and the font check in `docs/brand.md` § Imagery; the directory shows the banner of the last SVN deploy, so a new banner also needs a release.
- Open question (owner): does the sharing card on the website change in the same pull request as the site's text?
- Assumption: risk medium, because the readme and the header reach the directory and the banner carries the tagline as an image. Confirm or correct.
- Assumption: hitl true. The owner approves the wording and looks at the banners.
