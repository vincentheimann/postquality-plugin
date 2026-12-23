---
title: 'An author reads what to do next before the score in every review'
type: 'feature'
ticket: 'PQM-61'
created: '2026-12-23'
status: in-review
route: 'oneshot'
route_source: 'pinned'
review: 'none'
review_source: 'auto'
lenses_ran: []
review_loop_iteration: 0
context: ['{project-root}/docs/north-star.md']
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** A done Review shows the status, the score and the pillars first and the "Top edits" last; the setup guide's first review leads with the score. North Star principle 4: suggestions lead, the score follows.

**Approach:** Display order and wording only. The acceptance criteria are those of Jira PQM-61.

## Boundaries & Constraints

**Always:** reading order equals markup order (no CSS reordering); both headings `h3.pqm-detail-heading`, through `__()`.

**Never:** change stored data, REST replies, the workflow template, status names, other agents' tabs, History, Dashboard, the list, the toast, the buttons.

</frozen-after-approval>

## Code Map

- `src/kit/review-summary.js` -- `ReviewSummary()` (Review tab and meta box): now heading, edits (or the no-edits sentence), "Score" heading, `ResultMeta`, `PillarMeters`.
- `src/setup/first-review.js` -- the `role="status"` line after the first review.

## Tasks & Acceptance

- [x] `src/kit/review-summary.js` -- reorder, two headings, no-edits sentence
- [x] `src/setup/first-review.js` -- line leads with the next step, score badge after
- [x] `tests/js/meta-box.test.js`, `post-reviews-table.test.js`, `setup-first-review.test.js` -- order assertions (fail on the stacked base, pass after)
- [x] `docs/release-notes/unreleased.md` -- one entry

## Implementation Notes

Built from the workspace root by a delegated agent, skill rendered by hand, plan checkpoint passed by default on the owner's sprint word of 2026-12-23, model Sonnet 5.5. Branch stacked on `fix/pqm-20-result-tabs` (PR #171); `ResultMeta` and `showsStatusBadge` are reused untouched. No CSS change needed: the existing `.pqm-detail-heading` margin serves both headings.

## Verification

- `npm run test:unit` green (367), `npm run lint:js` clean, `npm run build` compiles, harness sweep green; no PHP touched.
- Owner's look: Review tab, post editor box and the setup guide's first-review line; approve the wording and answer the North Star's test.
