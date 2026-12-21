---
title: "Post Reviews shows each post's date"
type: 'feature'
ticket: 176
created: '2026-12-21'
status: 'built'
baseline_revision: '4340fbcb1f840a14428b72de403d9361ffae001e'
route: 'full'
route_source: 'auto'
review: 'quick'
review_source: 'pinned'
lenses_ran: ['quick']
review_loop_iteration: 1
context: ['{project-root}/memory/admin-ui-rebuild.md']
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** Post Reviews shows no date of the post and no author (`GET /posts` returns neither, `class-pqm-rest-api.php` L1040–1060), so on a large multi-author blog the owner cannot tell a stale post from a fresh one.

**Approach:** `GET /posts` gains a date-only `modified_display` per item and `orderby=modified` (whole list, in SQL, with a `p.ID` tie-break); the table gains a sortable "Updated" column and shows story 171's author name under the title. Built after story 171 merges, on top of its route change.

## Boundaries & Constraints

**Always:** "last updated" = `GREATEST(p.post_modified_gmt, p.post_date_gmt)` (one SQL expression feeds both the shown date and the sort); shown through `display_date( $gmt, false )`; the new header is a `SortableHeader` (asc first, `aria-sort`, page 1); `modified` joins `ORDERBYS` and the route's whitelist; new classes `pqm-col-updated` / `pqm-cell-updated` / `pqm-cell-author`; new arg values sanitized in the callback (no new arg, only a new whitelisted value).

**Never:** change the default sort, any existing column's content or order SQL (the tie-break is for `modified` only), the count query, filters, paging, bulk actions, the Dashboard queue, the meta box, the picker; sort or filter by author; show the publication date as its own column; a different first direction for this header; touch `n8n-workflow.json` (it never calls `/posts`, grep 0 hits).

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Test |
|----------|--------------|---------------------------|------|
| Edited post | modified 2026-09-30 10:00 GMT > published | `modified_display` "2026-09-30" (date only, site format/zone) | harness "Updated date" |
| Never edited | modified = published | publication date | harness |
| Scheduled post published by cron | modified (scheduling time) < published | publication date (GREATEST) | harness (SQL shape) |
| No usable date | both GMT columns zero | `''`; cell shows "—" + hidden "No date" | harness + Jest |
| Sort asc / desc | `orderby=modified&order=asc` | `ORDER BY modified_gmt ASC, p.ID ASC` (DESC, DESC) | harness |
| Default request | no orderby | order unchanged (`ORDER BY latest_reviewed DESC`, no `p.ID`); count query byte-identical | harness |
| Header click | page 2, sorted by score | request `orderby=modified&order=asc`, page 1; 2nd click `desc`; `aria-sort` follows | Jest |
| Reload / shared link | `?orderby=modified&order=asc&status=needs_revision` | same request after mount | Jest |
| Unknown sort | `?orderby=bogus` | default sort, no `orderby` sent | Jest (existing rule) |
| Author | item author "Jane Doe" / author gone | line under title / no line | Jest |
| Detail row | panel open | `colSpan` counts the new column | Jest |

**Decided (session, under the owner's standing go for recommended options, 2026-12-21):** the plan, its length (about 2,600 tokens) and the proposed wording (header "Updated", a dash read as "No date", the bare author name) are approved; the owner reads them in the combined Local walk and may change them then. The "from story 171" assumptions match story 171's approved plan: field `author` (empty when the user is gone), `published_display` naming, date order with a `p.ID` tie-break. The build starts on top of story 171's built branch.

</frozen-after-approval>

## Code Map

- `postquality/includes/class-pqm-db.php` -- `get_all_posts_with_scores()` L275–387: items SELECT L357–365 (add the GREATEST as `modified_gmt`), `$order_map` L327–335 (add `modified` with `p.ID` tie-break), docblock L265. Count query L338–348: do not change. Reuse the `priority` special-case pattern L335 if the map cannot carry the tie-break.
- `postquality/includes/class-pqm-rest-api.php` -- whitelist L998, item array L1040–1060 (append `modified_display`), docblock L957–990; reuse `display_date()` L655 (`$with_time` false, already used at L1135).
- `src/post-reviews-table.js` -- `ORDERBYS` L79, `PostRow` title cell L255–272 and date cell L293, headers L578–613, `columns` L474 (6 → 7). Reuse `SortableHeader` (`src/post-reviews/sortable-header.js`, unchanged), `VisuallyHidden`, `.pqm-muted` (`src/kit/style.css` L130).
- `src/post-reviews/style.css` -- widths L39–66, `min-width: 51em` L35 (unchanged), container queries L68–92, `.pqm-cell-title` L94.
- `tests/harness/rest-posts-harness.php` -- happy path L233–305 (item-key list L261–262), `list_with()` L404, `list_rows()`/`post_row()` L890–901; `get_date_from_gmt` stub L76, `date_format` Y-m-d L57.
- `tests/js/post-reviews-table.test.js` -- `item()` fixture L124–138, `open()` L173, `listCalls()`/`lastListArgs()` L250–254; `titles()` reads `.pqm-cell-title a`, so the author line stays outside the link.

## Tasks & Acceptance

**Execution:**
- [x] `postquality/includes/class-pqm-db.php` -- select `GREATEST(p.post_modified_gmt, p.post_date_gmt) AS modified_gmt`; `orderby` `modified` → `modified_gmt {dir}, p.ID {dir}`; docblock -- one source for shown and sorted date; fixed order across pages (AC2)
- [x] `postquality/includes/class-pqm-rest-api.php` -- add `modified` to the whitelist; append `'modified_display' => self::display_date( (string) ( $row['modified_gmt'] ?? '' ), false )` after story 171's fields; docblock line "Story 176" -- AC1, AC3 fallback
- [x] `src/post-reviews-table.js` -- `modified` in `ORDERBYS`; `SortableHeader column="modified"` "Updated" `pqm-col-updated` before Last reviewed; cell `pqm-cell-updated` with `modified_display` or `<span aria-hidden="true">—</span><VisuallyHidden>No date</VisuallyHidden>`; author line `<span className="pqm-cell-author pqm-muted">` after `</strong>`, only when the name is non-empty; `columns` 7; header comment "Story 176" -- AC1, 2, 4
- [x] `src/post-reviews/style.css` -- `.pqm-col-updated { width: 9em }`; `.pqm-cell-author` block, 12px, one line, `overflow: hidden; text-overflow: ellipsis; white-space: nowrap`; breakpoints recomputed (each = visible widths + 20px padding per column + 16em Post floor): Agents run ≤ 103em, Yoast ≤ 86em, Updated ≤ 75em (new rule), Last reviewed ≤ 65em; `min-width` stays 51em; update the priority comment -- AC5
- [x] `tests/harness/rest-posts-harness.php` -- extend the item-key list; rows for the matrix's harness lines -- proves the route
- [x] `tests/js/post-reviews-table.test.js` -- `modified_display` and the author in `item()`; tests for the matrix's Jest lines -- proves the table
- [x] `memory/admin-ui-rebuild.md` -- the "Table layout" sentence (new column, new breakpoints, author line) and the `GET /posts` item field + `orderby=modified` -- what is true now

**Acceptance Criteria:**
- Given a window narrowed from wide, when it shrinks, then Agents run, Yoast SEO, Updated, Last reviewed leave in that order and Post never drops under ~16em (AC5's "width it has today" read as today's floor: a per-width reading would hide Agents run at every width).
- Given a long author name, when the row renders, then it ends in an ellipsis and the table does not widen.
- Given the built zip on Local (> 20 posts over several years, ≥ 2 authors), when the owner sorts by Updated both ways across two pages at a wide and a narrow width, then the order and layout are accepted (AC6).

## Implementation Notes

- Deviation (workspace rule, 2026-10-16): the session runs from the workspace root, so bmad-build was rendered by hand and its steps followed in order; subagents stood in for the skill's dispatches: investigation and plan draft on Opus, the step-03 implementer and its patch round on Sonnet, the quick review lens on Opus, the matrix audit on Sonnet (owner rule 2026-12-07). Built in a git worktree on top of story 171's built branch (4340fbc). The plan checkpoint and the review triage were decided by the session under the owner's standing go for recommended options (2026-12-21).
- Verification after the patch round (session): `php -l` clean on both PHP files; 27 harnesses green (`rest-posts-harness.php` at 257 checks); `npm run test:unit` 15 suites, 293 tests; `npm run lint:js` clean; `npm run build` compiles; every touched file LF.
- Story 171's assumptions held: field `author` (`''` when the user is gone), `published_display` naming, the `p.ID` tie-break pattern of `orderby=date`. No shared secondary-text class came from 171, so the author line uses `.pqm-muted` + `.pqm-cell-author`.
- A second click on the Updated header sends no `order`: `desc` is the route's default and the table drops default values from the request, as every other header does. The sort is descending and `aria-sort` says so (Jest asserts both).
- The Jest `Button` mock now swallows `showTooltip`, which the real component consumes; pagination passes it and the new page-2 test renders pagination.
- Scheduled posts: the review lens read WordPress's `wp_publish_post()` (it updates only `post_status`), so GREATEST gives the later publication date. The harness proves the SQL by shape only (its stub database runs no SQL).
- Open: the agent's one sanity load of `orderby=modified` page 2 on Local was not run (story 171's Local run on 173 posts showed the same tie-break pattern holding for `orderby=date`); the owner's look (AC6: the 9em width, the drop order, author lines) in the combined walk after the build run.
- Not pushed at build time: the branch sits on story 171's commit, so its PR opens after PR #129 merges (no stacked PR; force push is denied).

## Plan Change Log

## Review Triage Log

| # | Lens | Finding | Verdict | Evidence | Route |
|---|------|---------|---------|----------|-------|
| 1 | quick | The `item()` fixture lacks `modified_display` (a plan task) | low | Every other test rendered the "No date" path; field added | patch |
| 2 | quick | The scheduled-post harness row asserts nothing | low | The stub cannot run GREATEST; row removed, the SQL-shape check kept; a row with no `modified_gmt` key added | patch |
| 3 | quick | The `?orderby=bogus` test passes without this change | low | The matrix lists it as "existing rule"; kept as the row's proof | reject |
| 4 | quick + audit | `not.toHaveProperty( 'page', '2' )` would pass on page 3 | low | Now asserts page '2' before the click and `page: '1'` after | patch |
| 5 | audit | "Count query byte-identical" was only "no `modified_gmt`" | low | Now compares the count SQL of a default request with that of `orderby=modified`, byte for byte | patch |
| 6 | quick | Updated hides at 75em without Yoast although it would fit | false | The documented trade-off of the existing breakpoints ("a column leaves a little early") | reject |

## Design Notes

**Proposed wording (for the owner's approval):** header "Updated"; screen-reader text for the dash "No date"; the author line shows the bare display name, no prefix.

**From story 171 (assumptions to confirm once its plan exists; 176 builds only after 171 merges):**
- S171-1: each `GET /posts` item carries the author's display name — assumed field `author`, `''` when the user no longer exists. The JS reads whatever 171 names.
- S171-2: 171 extends the same items SELECT (post date, author) and names its publication-date fields; 176 names `modified_display` to match 171's convention (e.g. `date_display` → `modified_display`).
- S171-3: 171's publication-date sort key is not `modified`, and if it sets a `p.ID` tie-break pattern, 176 reuses it.
- S171-4: 171 updates the harness item-key list (L261–262) and the Jest `item()` fixture; 176 appends after its fields.
- S171-5: if 171 adds a shared secondary-text class or date formatter in `src/kit/`, the author line reuses it instead of `.pqm-muted` + `.pqm-cell-author`.
Not needed from 171: search, published-only filter, rights filter, the picker, decoded titles (fixture only).

**Unverified assumptions:** WordPress's scheduled-post publish (`wp_publish_post()`) leaves `post_modified` at the scheduling time — from memory of core; the builder reads core's `wp-includes/post.php` on Local before relying on it (GREATEST is right either way). 9em fits "September 30, 2026" at 13px — the owner's Local look settles it.

**Overlap:** story 173 (open PR, branch `feat/173-missing-yoast-score`) changes `YoastBadges`, the Yoast header (help `Dropdown`), `style.css` (help rules) and both test files; no column width changes. Whichever merges second rebases; conflicts are textual (imports, header block, test fixtures).

Skipped: a hover title for a shortened author name — add when a long name proves unreadable. Skipped: tie-breaks for the existing sorts (the Boundaries freeze them) — a follow-up ticket if pages repeat rows there.

**Records:** `docs/release-notes/unreleased.md` no line (a visible column, nothing an existing site must do); `docs/user-paths.md` no line (no UV turns CV); `memory/admin-ui-rebuild.md` one task above.

## Open Questions

None. The ticket decides the date, sort, direction, drop order and author placement; the wording above is the one approval asked.

## Verification

**Commands:**
- `php -l` on both touched PHP files -- expected: no syntax errors
- `for f in tests/harness/*.php; do php "$f" || break; done` -- expected: all green, new rows included
- `npm run test:unit` -- expected: green, new tests included
- `npm run lint:js` -- expected: clean
- `npm run build` -- expected: builds `postquality/admin/build/`

**Manual checks (if no CLI):**
- Agent on Local (WP-CLI, `docs/local-verification.md`): > 20 posts with `post_date`/`post_modified` spread over years and two authors, one sanity load of `GET /posts?orderby=modified&order=asc&page=2` (no repeat, no gap against page 1). No further measuring (lessons 2026-11-19).
- Owner's look on Local (AC6): wide and narrow widths, Updated sorted both ways over two pages, author lines; the owner accepts the layout and merges.
