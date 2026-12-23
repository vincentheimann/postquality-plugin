---
title: 'Result tabs show labels, and the review status only for Review and Audit'
type: 'bugfix'
ticket: 'PQM-20'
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

**Problem:** A post's Details on Post Reviews prints stored values raw (`needs_sources`), heads the Audit's SEO part "Seo", and shows a review-status pill beside every agent's score; a Takeaways toast reads "score 50, Needs revision." It reads as if every agent graded the post (North Star principle 4).

**Approach:** Label known stored values per field, read command keys through `commandLabel()`, and show the review status (pill, toast) only for Review and Audit. The acceptance criteria are those of Jira PQM-20.

## Boundaries & Constraints

**Always:** labels through `__()` with `postquality`; unknown values print as stored; free text untouched.

**Never:** change the Review tab, the meta box's look, the Dashboard and list badges, the filter chips, stored data or the workflow template.

</frozen-after-approval>

## Code Map

- `src/post-reviews/result-view.js` -- `Scalar()` printed `String( value )`; `humanize()` upper-cased only the first letter.
- `src/kit/review-summary.js` -- `ResultMeta()` showed `StatusBadge` for any row with a status.
- `src/post-reviews/detail-panel.js` -- `HistoryTab()` did the same.
- `src/kit/runs.js` -- `outcomeToast()` added `statusLabel( row.status )` for every command with a score.
- `src/kit/copy.js` -- `commandLabel()`, `statusLabel()`; home of the new `hasReviewStatus()`.

## Tasks & Acceptance

**Execution:**
- [x] `src/kit/copy.js` -- add `hasReviewStatus( command )` (review, audit)
- [x] `src/kit/review-summary.js` -- `showsStatusBadge( row )`, used by `ResultMeta`
- [x] `src/post-reviews/detail-panel.js` -- History uses `showsStatusBadge`
- [x] `src/kit/runs.js` -- score-and-status toast only for Review and Audit
- [x] `src/post-reviews/result-view.js` -- per-field value labels; command keys via `commandLabel()`
- [x] `tests/js/result-labels.test.js` -- the four cases of the acceptance; fails on `main` (7 of 12 fail), passes after
- [x] `docs/release-notes/unreleased.md` -- one line

**Acceptance Criteria:**
- Given a Sources row with `overall_verdict: needs_sources`, when its tab renders, then "Sources needed" shows.
- Given a Takeaways row with status `needs_revision`, when its meta line renders, then no "Needs revision" shows.

## Implementation Notes

Root cause: the display layer treated every stored row as a review. `Scalar()` had no value-label step, `humanize()` ignored the command registry, and `ResultMeta`, `HistoryTab` and `outcomeToast` read `row.status` / `row.overall_score` without asking which command produced the row; the template derives a status from the score for Takeaways and Sources rows, which the display then showed as a review.

Built from the workspace root by a delegated agent, skill rendered by hand, plan checkpoint passed by default on the owner's sprint word of 2026-12-23, model Sonnet 5.5. The review step was left to the Opus reviewer of the pull request. `docs/release-notes/unreleased.md` did not exist on `main` (moved into 4.2.0.md); it is created here.

Decision: a row with a failed, processing or rewritten state keeps its pill on every agent (acceptance 3). Audit `status` shows because the row's command is `audit`.

## Plan Change Log

## Review Triage Log

## Verification

**Commands:**
- `npm run test:unit` -- 365 passed; `npm run lint:js` clean; `npm run build` compiles; harness sweep green; `node --check` / `php -l`: no PHP touched.

**Manual checks (if no CLI):**
- Owner's look: Post Reviews Details with a Sources and an Audit result: "Sources needed", no "Needs revision" pill on Sources, Audit's part headed "SEO"; a Takeaways run toasts "Takeaways complete."
