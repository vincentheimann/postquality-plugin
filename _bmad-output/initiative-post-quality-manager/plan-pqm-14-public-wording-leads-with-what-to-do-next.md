---
title: 'The public wording leads with what to do next, not with the score'
type: 'chore'
ticket: 'PQM-14'
created: '2026-12-23'
status: 'built'
baseline_revision: 'a9a7d73b74bf3649e545e3538cd6c71bbfaa8531'
route: 'full'
route_source: 'auto'
review: 'quick'
review_source: 'pinned'
lenses_ran: ['quick']
review_loop_iteration: 0
context: ['{project-root}/docs/north-star.md', '{project-root}/docs/brand.md']
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** The tagline and the lines that introduce PostQuality lead with the score ("Score every post, see what to fix next…", "a score for every post, what to fix first"), against North Star principles 2 (inspire, never monitor) and 4 (suggestions lead, the score follows).

**Approach:** One new tagline everywhere the plugin repository writes it, and the introducing lines of `readme.txt` and `README.md` rewritten so that what would make the post stronger comes first and the score is a way to follow a post over time. Words and the two banner pictures only; no behaviour changes.

## Boundaries & Constraints

**Always:** the tagline is 150 characters or fewer, names no workflow engine and no model vendor, carries no third-party trademark, keeps "AI"; `readme.txt`'s short description equals `docs/brand.md`'s tagline row verbatim (label unchanged); the four pillars, the score and the status names stay named where they are; the readme stays under 10,240 bytes; banners re-rendered with the recipe of `docs/brand.md` § Imagery (fresh throwaway Edge profile, then the font check), tagline in two balanced lines ending above y 174.

**Never:** the website repository (PQM-60 is done; the site's tagline surfaces are named in the report, not edited); the rest of the listing (PQM-13); the privacy lines of `readme.txt` (PQM-33, a sibling agent); `docs/brand.md` other than the tagline row and its count; the Changelog, the header rows, the `Stable tag` block, any PHP other than the header comment; no release.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|--------------|---------------------------|----------------|
| Tagline in sync | `readme.txt` L13 and `docs/brand.md` L11 | identical, ≤ 150 chars | `release-header-harness.php` fails otherwise |
| Banner fits | the new tagline at 20 px over 692 px | two balanced lines, text ends above y 174 | a third line: say so in the pull request, owner chooses |
| Font resolved | render with `Inter, monospace` | identical PNG bytes | different bytes: Edge fell back, do not commit |

</frozen-after-approval>

## Code Map

- `docs/brand.md` L11 (tagline row, read by `tests/harness/release-header-harness.php` L202 by its exact label) and § Naming row `readme.txt` short description (the count).
- `postquality/readme.txt` L13 short description; L17 first paragraph; L19 Review; L21 Dashboard.
- `postquality/postquality.php` L5 header `Description:`.
- `assets/src/banner.html` L61 (the tagline `<p>`, `back-catalog` kept in its `nowrap` span); `assets/banner-772x250.png`, `assets/banner-1544x500.png` rendered from it (command in the HTML's comment).
- `README.md` L3 opening; L11 and L13 "Why this exists"; L15 (mission) stays.
- `memory/naming.md` L12, `docs/distribution.md` L11: the quoted tagline and its count.

## Tasks & Acceptance

**Execution:**
- [ ] `docs/brand.md`, `postquality/readme.txt` L13, `postquality/postquality.php` L5, `assets/src/banner.html` L61, `memory/naming.md` L12, `docs/distribution.md` L11 -- the new tagline and its count -- one tagline everywhere.
- [ ] `postquality/readme.txt` L17, L19, L21 and `README.md` L3, L11, L13 -- suggestions first, the score to follow a post over time -- principle 4.
- [ ] `assets/banner-772x250.png`, `assets/banner-1544x500.png` -- re-render, font check, look at both -- the banners carry the tagline verbatim.

**Acceptance Criteria:**
- Given the plugin repository, when searching for "Score every post" or "a score for every post", then nothing outside `_bmad-output/` and history matches.
- Given the new lines, when read, then none says "quality control", grade, monitor or check an author.

## Implementation Notes

Built from the workspace root by a delegated agent, skill rendered by hand, plan checkpoint passed by default on the owner's sprint word of 2026-12-23, model Opus 5.5 (`claude-opus-5-5`).

Decision taken by default (owner rule of 2026-12-22, the recommended option): the tagline is the item's proposed wording, "See what would make each post stronger next, and keep your back-catalog sharp. AI reviews that leave the writing to you." (120 characters, counted 2026-12-23). The other option, closer to the website's headline, is quoted in the pull request so the owner can swap it in one edit. The Review line is the item's proposed wording. Banners rendered with fresh throwaway Edge profiles in the session's scratch folder (removed after each run): a re-render of the baseline page reproduced both committed PNGs byte for byte, the font check gave identical bytes, the text ends at y 168 (168.5 in the 2x file). The readme is 9,748 bytes. `memory/north-star.md` and its index line record what now agrees with the North Star.

Replacement pull request on main at 7ab32d3 (2026-12-23, with PQM-15 and PQM-13), decisions of the session on the owner's rule of 2026-12-23, by named practice (a public claim must be true of the whole product; plain words): the tagline is option A without "next" ("See what would make each post stronger, and keep your back-catalog sharp. AI reviews that leave the writing to you.", 115 characters; option B stays the quoted alternative); "you decide what changes in the post" became "a review never changes your post" (Pro's Rewrite replaces a post's text on one click by an Editor or Administrator); "The results stay in WP Admin" became "The results are kept in WP Admin" (the Notification URL also receives them); the Dashboard line's "your average score" became "the blog's average score" (the tile is the site's average); `docs/brand.md`'s value proposition drops "decide what changes" for the same reason. Banners re-rendered.

## Plan Change Log

## Review Triage Log

Pass 1 (quick lens): 6 findings; 3 patched, 3 left to the owner in the pull request.
- low, owner's word: the new tagline no longer names the score. It is the item's own proposed wording, taken by default; the other option, which names the score, is quoted in the pull request for a one-edit swap.
- low, owner's word: "stronger next" reads as "stronger the next time". The item's proposed wording, kept verbatim; the pull request offers dropping "next" as a one-word edit (the banners would then be re-rendered).
- medium, patched: `README.md` "Why this exists" said each review "first names the edits … then scores it", an order the prompt and the review screen do not have (the screen shows the score first; PQM-61 and PQM-11 own that). Now "names the edits … and scores the post".
- low, patched in part: `readme.txt` Dashboard line used "then" for an order the Dashboard does not show; now "with". The Review line keeps the item's proposed wording ("the top edits to make, then a score"), flagged in the pull request.
- medium, patched: "the writing stays yours" in `readme.txt` L17 and `README.md` L3 said more than the plugin backs (Pro's Rewrite writes the post on the user's click); now "you decide what changes in the post". The tagline keeps "AI reviews that leave the writing to you" (Review never writes).
- low, patched: `docs/distribution.md`'s banner row still said the tagline was unchanged since story 159; it now records PQM-14's re-render.

## Verification

**Commands:**
- `php tests/harness/release-header-harness.php` -- expected: every row passes.
- `for f in tests/harness/*.php; do php "$f" || break; done` -- expected: every harness passes.
- `php -l postquality/postquality.php` -- expected: no syntax errors.
- `gh pr checks <n> --repo vincentheimann/postquality-plugin` -- expected: Plugin Check and every CI check green.

**Manual checks (if no CLI):**
- Look at both banners: two balanced lines, nothing below y 174 but band. The WordPress.org readme validator (online form) is the owner's look.
