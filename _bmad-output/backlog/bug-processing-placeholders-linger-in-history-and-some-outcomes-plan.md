---
title: 'Processing placeholders linger in History and some outcomes never show'
type: 'bugfix'
ticket: 142
created: '2026-12-22'
status: 'built'
baseline_revision: 'a6db9022aefedd86a6fb5712d851e4bfd8cb1797'
route: 'full'
route_source: 'auto'
review: 'quick'
review_source: 'pinned'
lenses_ran: ['quick']
review_loop_iteration: 0
context:
  - '{project-root}/_bmad-output/backlog/bug-processing-placeholders-linger-in-history-and-some-outcomes.md'
  - '{project-root}/docs/brand.md'
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** The trigger's `processing` placeholder is never retired: History lists and counts it beside its result, nothing ends one whose callback never came (Processing for good, out of bulk selection and the setup picker, Details off 3 minutes per load, then a wrong "still running" sentence), and the page arms its wait only on a list that shows the run in flight, so a result stored before the first refetch gives no outcome and no Dashboard update.

**Approach:** Read-time rules on the server from one 15-minute helper on the row's GMT `created_at`: a placeholder is in flight only while it is the newest row of its post and command and younger than 15 minutes; GET /reviews drops placeholders a later row of their command replaced and returns an expired newest one as a failed run (`status` `error`, `result_data.error` = the reason). The page arms its wait at the accepted start and only the server's `in_flight` ends it; the 3-minute give-up and its "still running" sentence go.

## Boundaries & Constraints

**Always:** one age rule (`PostQuality_DB::RUN_TIMEOUT`, `run_cutoff()`), GMT, `created_at`, expired from exactly 15:00; the latest row per post and command stays MAX(id) (bug 137); bug 153's read and toast rules; the 3-second rhythm.

**Never:** schema, template or its version, any write, delete or migration of rows, a cron sweep, a new option, a quota change, a new client concept (the expiry arrives as an existing failed row). The list's latest status, chips, filters, Fix-next order and trend keep reading results only: an expired run, like a running one, never changes them. Insert into Post's confirmation stays out.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|--------------|---------------------------|----------------|
| Placeholder + result | P then R, one command | History R only, count 1; not in flight — `rest-reviews-harness.php` | — |
| Alone, 14:50 | P aged 890 s | `in_flight` lists it; History Processing; Details off — harness, `post-reviews-table.test.js` | — |
| Alone, 15:10 | P aged 910 s | not in flight; /reviews row `error` + reason; Details on, selectable, setup picker offers it; meta box FailedNote — harness, `meta-box.test.js` | — |
| At the limit | `created_at` = `run_cutoff($now)` / one second later | expired / in flight — harness, fixed `$now` | — |
| Late result | expired P, then R | R is the outcome, no failure shown — harness | — |
| One command twice | P1, P2, R1 | P1, P2 dropped, R1 shown, not in flight — harness (SQL) | lost 2nd callback reads as one run (no run id) |
| Two commands | P(review), P(takeaways), R(review) | takeaways alone in flight; History R(review) + P(takeaways) — harness | — |
| Existing site | months-old newest P; superseded old Ps | shown failed with reason; superseded gone; nothing written — harness | — |
| Stored between refreshes | start accepted; first refetch has no `in_flight` | one outcome toast; Dashboard `onSettled` — table test | — |
| Reload after outcome | mount, nothing in flight | no toast — table test | — |
| Page open past 3 min | `in_flight` still lists it at 4 min | Processing, Details off, no "still running" — table test, fake timers; then expiry toast once | — |
| Viewer cannot read | `can_read` false | no GET /reviews, no toast — existing table test (L590) | /reviews 403 unchanged |
| Cron run | no placeholder; its result is the newest row | ends an in-flight run of that command, as today — no new test | — |

## Decisions (owner, 2026-12-22, plan checkpoint)

- The failure reason is "n8n did not call back within 15 minutes. Run the command again.", inside the existing "%1$s could not complete: %2$s". It names no button.
- The setup dialog keeps its own 3-minute wait and its diagnostic; its post follows the 15-minute rule like any other.
- One plan, kept at about 2,800 tokens.

</frozen-after-approval>

## Code Map

- `postquality/includes/class-pqm-db.php` -- `save_review()` L25–47 writes `created_at` GMT explicitly (since d50f974); `get_reviews_for_post()` L56–69 (only callers: the reviews route, `PostQuality_Blocks::latest_items()`); `get_in_flight_for_posts()` L133–165; the `in_flight` filter L339–347 (story 171, the setup picker's RUNNING_PATH). Unchanged: `latest_review_subquery()`, counts, trend, `get_posts_needing_review()` (cron).
- `postquality/includes/class-pqm-rest-api.php` -- `get_reviews_callback()` L691–708 (`check_read_reviews`, bug 153); `save_review_callback()` L590–636 (a failed run = `status` `error`, `result_data` `{error}`); trigger L787–840 (bug 137 guard, unchanged); list `in_flight` L1158, L1185.
- `postquality/includes/class-pqm-blocks.php` L183–201 -- unchanged: a superseded placeholder is never a command's newest row; an expired newest one answers 409 like any failed run. Its "refusal on account of a run" is the panel's busy flag (`detail-panel.js` L290–297), which ends with `in_flight`.
- `src/kit/use-polling.js` -- give-up L18–27, L49–57, L110–125, L140–160; `restart()` L167–174. `src/kit/use-single-run.js` L93–118. `src/kit/runs.js` `giveUpMessage()` L250–259; `settledToast()` L337–349 (null while the newest row is processing: kept).
- `src/kit/use-review-wait.js` -- limit L52–87, `runStart()`; callers `src/meta-box/meta-box.js` (L114–124, `gaveup` L216–220) and `src/setup/first-review.js` (L288–299, `gaveUpText()`).
- Reuse as is: `rowState()`, `isFailedRow()`, `failureMessage()`, `FailedNote`, HistoryTab (count = `rows.length`, detail-panel L459–463), `inFlight()`, Dashboard `onSettled` → `dashVersion` (dashboard.js L110–112).

## Tasks & Acceptance

**Execution:**
- [x] `postquality/includes/class-pqm-db.php` -- add `RUN_TIMEOUT = 15 * 60` (a literal: the harness worlds lack `MINUTE_IN_SECONDS`), `run_cutoff( ?int $now = null ): string` and `is_expired( array $row, ?int $now = null ): bool` (`processing` and `created_at <= run_cutoff()`); both in-flight SQLs add `AND r1.created_at > %s` with `run_cutoff()`; `get_reviews_for_post()` adds `AND ( status <> 'processing' OR id IN ( SELECT MAX(id) FROM %i WHERE post_id = %d GROUP BY command ) )` -- AC1–3; the 50 rows become 50 runs.
- [x] `postquality/includes/class-pqm-rest-api.php` -- in `get_reviews_callback()`, an `is_expired()` row gets `status` `error` and `result_data` `['error' => __( 'n8n did not call back within 15 minutes. Run the command again.', 'postquality' )]` (owner's decision) -- AC2, AC4.
- [x] `src/kit/use-polling.js` -- remove `GIVE_UP_AFTER`, `gaveUp`, `givenUp`, `onGiveUp`; `restart()` becomes `arm( postId, command )`, which tracks the key at once, so the next list response without it settles it -- AC3, AC5.
- [x] `src/kit/use-single-run.js`, `src/kit/runs.js` -- `startRun` calls `arm`; drop `onGiveUp` and `giveUpMessage()`.
- [x] `src/kit/use-review-wait.js`, `src/meta-box/meta-box.js` -- `GIVE_UP_AFTER` moves here and applies only when `onGiveUp` is passed; the meta box passes none and drops `gaveup` -- AC2, AC3 (owner's decision: the setup keeps its own).
- [x] `src/post-reviews-table.js` L336–339, `src/setup/first-review.js` L1–14 -- comments follow.
- [x] Tests -- `tests/harness/rest-reviews-harness.php`: the matrix's server rows (L138–157 fixtures get a fresh `created_at`, L160–173 the new SQL and args, L507–539 the cutoff); `tests/harness/rest-posts-harness.php` L303–307, L1033–1034 (cutoff); `tests/js/post-reviews-table.test.js`: the page rows; `tests/js/meta-box.test.js` L397, L634 rewritten (expired row → FailedNote; Running past 3 minutes); `tests/js/setup-first-review.test.js` imports `GIVE_UP_AFTER` from `use-review-wait` -- AC6, each failing on a6db902.
- [x] `docs/release-notes/unreleased.md` -- "**Runs that never report back now end as failed.** A command n8n accepted but never answered read Processing for good. After 15 minutes it now shows as failed, with the reason, and the post can be selected and run again. Runs already stuck on your site show this way at once, and History lists each run once, so its count may drop. Nothing to do."
- [x] `memory/admin-ui-rebuild.md` -- one bullet: the in-flight rule, `RUN_TIMEOUT`, History's drop, the start-armed wait with no client give-up, the setup's kept diagnostic.

**Acceptance Criteria:**
- Given an existing site with old placeholders, when this build reads them, then no row is written, changed or deleted.
- Given ticket criteria 1 to 6, when the build is done, then each holds on the matrix rows.

## Implementation Notes

- Built by a Sonnet subagent in the worktree, offline (`npm ci --offline`), no commit.
- `get_in_flight_for_posts()` binds the cutoff last: `prepare( $sql, ...array_merge( $post_ids, [ cutoff ] ) )` (PHP refuses a positional argument after a spread). The picker's `in_flight` filter binds `( cutoff, command )`.
- Tests: `rest-reviews-harness.php` (129 checks) asserts what a query drops on its SQL text and args, since the stub runs no SQL (matrix rows "Placeholder + result", "One command twice", "Two commands", "Existing site" are SQL-text checks there, run on MySQL only in the Local walk); the age rule, the at-limit second, the failed shaping, the late result and "nothing written" run for real. `rest-posts-harness.php` (279) takes the cutoff in both in-flight reads. JS: three new `post-reviews-table.test.js` tests (stored between refreshes, reload, past 3 minutes), two `meta-box.test.js` rewrites, `setup-first-review.test.js` imports `GIVE_UP_AFTER` from `use-review-wait`; `meta-box.test.js` imports it too, only to set how long a run stays in flight. The Dashboard `onSettled` row has no separate Dashboard test: the table test proves `useSingleRun` settles.
- Baseline check: with `src/` and `postquality/` stashed (a6db902), 5 JS tests fail and `rest-reviews-harness.php` stops with a fatal error.
- Honest on a6db902: failing there are the page tests (stored between refreshes, past 3 minutes with a moving `Date.now()`, expiry once), the meta-box "Running past 3 minutes", and every harness check that calls `run_cutoff()`, `is_expired()` or reads the new SQL. Only pinning behaviour already right: the harness "late result" check and the meta-box "expired row → failure note" test (the old code already showed a result or an error row), and "reload after an outcome".
- `eslint --fix` re-formatted two import blocks and one line of test code.
- Built from the workspace root with the workflow rendered by hand: an Opus agent planned, a Sonnet agent implemented, an Opus quick lens reviewed, the session decided and checked (owner rule 2026-12-07).
- Local walk, 2026-12-22 (Sonnet walker, the showcase, Free build of this tree, rows inserted through `$wpdb`, no n8n contacted, no run triggered; site restored and checked). On MySQL every matrix row held: placeholder + result reads as one run; 14:50 in flight, 15:10 failed with the reason and the stored row unchanged; one command twice; two commands; a 60-day-old placeholder; a late result; the picker's `in_flight=review` filter; no row written. No MySQL error: the History query that reads its own table runs. On screen: Processing held for 4 minutes with no "still running"; Details and History showed the failure and "History (1)"; a run aged past 15 minutes while the page was open cleared its badge and gave the failure notice once, none after a reload; the meta box showed the failure note; the Dashboard loaded.
- Found by the walk, not this change's: the notice list renders off screen at the bottom right (the snackbar list is positioned from the corner of a container that has no size), so no notice is seen, only announced. This is the ticket's symptom 6. Filed and fixed apart (bug 183).
- The list's status column keeps the post's last real result after an expiry ("Not analyzed" when there is none), as the plan's Design Notes say.

## Plan Change Log

## Review Triage Log

Quick lens (Opus), 2026-12-22. Seven findings.

- medium, patch: the "page open past 3 minutes" table test left `Date` real, so it passed on a6db902. It now moves the clock with the interval; on a6db902's polling files it fails.
- medium, patch: no test ended on the expiry notice. A new table test has the run leave `in_flight` with the row returned failed and expects the notice once, also after three more refreshes.
- low, recorded: the harness's late-result check passes on a6db902. True: the old code already showed a late result; the row pins it. The Local walk runs the query on MySQL.
- low, recorded: the meta-box expired-row test passes on a6db902. True: the old box already showed an error row; the expiry itself is proven by the harness's `is_expired()` rows. The notes now say which tests fail on a6db902.
- low, rejected as a fix, stated as a known limit: a run whose callback was lost disappears from History once the same command runs again on the post (its placeholder is no longer the newest row of the command), so it is never shown as failed and History counts one run fewer. It follows from the frozen approach (no run id; matrix row "One command twice"). Before this change that placeholder read Processing for good. Said in the PR.
- medium, patch: three `memory/` lines still stated the list polling's 3-minute give-up, `restart()` and the old home of `GIVE_UP_AFTER`. Corrected.
- low, patch: comments and docblocks in seven files described the old rules or were not re-wrapped. Corrected.

## Design Notes

Why no client limit: `in_flight` now ends at most 15 minutes after the start, so a page limit can only end a run early, the defect. Consequence: Details stays off while a run reads Processing (up to 15 minutes, today 3).

Arming at the start: a list request issued before the trigger may answer after it without the run; the settle then finds the placeholder newest, `settledToast()` gives null, and the next list re-arms it. Bug 137's path (no placeholder) settles on the first refetch with its result.

Unverified: MySQL runs `id IN ( SELECT MAX(id) … GROUP BY command )` on the table it reads (the limit is on UPDATE/DELETE); the stub runs no SQL, so the Local walk below runs it.

Skipped: the list's status column showing an expired run as Error — add when the owner asks; it touches `latest_review_subquery()`, shared by counts, filters, Fix-next and trend. Skipped: an `insert-block-harness.php` row — `latest_items()` reads as before.

## Verification

**Commands:**
- `php -l` on both PHP files and both harnesses -- no errors.
- `for f in tests/harness/*.php; do php "$f" || break; done` -- 0 failed each.
- `npm run test:unit`, `npm run lint:js`, `npm run build` -- green, clean, compiles (they stand in for `node --check` on the JSX sources).
- Byte count of carriage returns in touched files -- 0 (LF).

**Manual checks (if no CLI):**
- Agent, Local (`docs/local-verification.md`), disposable n8n: a run whose callback is refused reads Processing past 3 minutes and fails with the reason at 15; History counts runs; a fast run toasts once; a reload shows nothing twice. Record and clean what the walk created.
