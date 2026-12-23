---
title: 'An author who reviews a post again sees how its review moved since the previous one'
type: 'feature'
ticket: 'PQM-62'
created: '2026-12-23'
status: in-review
route: 'full'
route_source: 'pinned'
review: 'none'
review_source: 'auto'
lenses_ran: []
review_loop_iteration: 0
context: ['{project-root}/docs/north-star.md']
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** History is stored but not told: after a re-review the author cannot see how the post's review moved (docs/user-paths.md, stage B4). North Star principle 4: the score is the author's guide to a post over time.

**Approach:** Display only, computed in the browser from the rows both screens already load. The acceptance criteria are those of Jira PQM-62.

## Boundaries & Constraints

**Always:** the same neutral sentence whichever way the score moved; text only (no colour, arrow, sign or verdict wording); no claim of cause ("since the review of {date}"); every string translatable, one per sentence.

**Never:** change stored rows, the reviews table, any REST reply or `permission_callback`, the History tab, the Dashboard, the toast, the workflow template.

</frozen-after-approval>

## Design

**Root of the design:** `ReviewSummary` receives the post's rows (newest first) beside the Review row it shows. Two pure, exported functions in `src/kit/review-summary.js` do the work: `earlierReview( rows, row )` picks the previous review, `reviewMovement( row, earlier )` builds the plain facts (earlier date and score, latest score, each pillar's earlier number). `MovementNote` renders the sentence and the muted variation line under `ResultMeta`; `PillarMeters` takes a `was` map and renders `(was N)` in a fourth grid column (an empty cell where there is none).

**"Previous":** the nearest older row of the SAME post with `command === 'review'`, `rowState() === 'done'` and `overall_score > 0`. Other commands, failed and processing rows and legacy rows without a score are skipped. None found (one review, all earlier failed, earlier beyond the 50 rows loaded) gives nothing. The scales are the same (0–100) throughout; a pillar the earlier row lacks shows no "was"; a pillar the latest lacks still shows the earlier number.

**Meta box state change:** the box keeps all loaded rows in state (`rows`) beside `row`. On a settled run the settled row replaces the run's `processing` row and older rows stay, so a second run in the same session compares with the first landed review, not with itself. When the settled row has no `id`, only processing rows are dropped (defensive).

## Code Map

- `src/kit/review-summary.js` -- `earlierReview`, `reviewMovement`, `MovementNote`, `PillarMeters( was )`, `ReviewSummary( rows )`.
- `src/post-reviews/detail-panel.js` -- passes `rows` to `ReviewTab`.
- `src/meta-box/meta-box.js` -- `rows` state, updated at load and on settle.
- `src/kit/style.css` -- pillar grid `minmax(70px, 110px) minmax(40px, 1fr) 34px auto`, `.pqm-pillar-was`.

## Tasks & Acceptance

- [x] The four source files above
- [x] Tests, as built: `tests/js/review-summary.test.js` (one review; skips failed, processing, other commands, no score; only failed earlier; unknown row; rise; fall with no warning/colour class, no verdict words, no icon; equal; earlier without pillars; a pillar on one side only, both directions); `meta-box.test.js` (a run that lands against the review shown before; a second run compared with the first landed one); `post-reviews-table.test.js` (Review tab, skipping a Takeaways and a failed row)
- [x] `docs/user-paths.md` B4 and Unrealized Value row 1; `docs/release-notes/unreleased.md`

## Implementation Notes

Built by a delegated agent from the workspace root, model Sonnet 5.5. The bmad-build skill was not rendered: the Jira acceptance criteria of PQM-62 stood in for the plan during the build. This plan was written after the Opus review, from what was built. The overbuild review was replaced by that Opus review (verdict: pass with patches). The patches: this plan, the pillar grid columns (the meter kept about 30 px at a 260 px width with "(was 100)"), the release named in user-paths (4.3.0), two more tests. Declined: removing the defensive `id` rule.

## Verification

- `npm run test:unit`, `npm run lint:js`, `npm run build`, harness sweep green; no PHP touched.
- Owner's look on Local: two posts with two done reviews, one rising and one falling; approve the words and answer the North Star's test for both.
