---
id: 142
type: bug
title: "Processing placeholders linger in History and some outcomes never show"
parent: none
covers: []
after: []
assignee: ""
refined: true
hitl: false
risk: medium
severity: P2
estimate: ""
---

# Processing placeholders linger in History and some outcomes never show

## Description

Every run from the Post Reviews page writes a `processing` placeholder before n8n answers. When the result arrives, it is stored as a second row and the placeholder stays. History shows both rows and counts both, so five runs read "History (10)", and the placeholders use up the 50 rows History returns. A run whose callback never arrives stays Processing for good: the post cannot be selected for a bulk action, the setup guide's first-review picker leaves it out, and Details is disabled for 3 minutes after every page load. The page then says the run "is still running in n8n", which is wrong when the callback was lost. A result stored before the page's next refresh shows neither its outcome notice nor a Dashboard update.

After this ticket, History shows one entry per run, a run with no callback after 15 minutes is shown as failed, and every outcome shows once.

## Reproduction

1. Local WordPress 6.6 with a disposable n8n 2.48.5 (story 38's N3 and N4 frames, 2026-11-19; the licensed sitting on Pro 4.0.7, 2026-11-23).
2. Run a Review and a Rewrite on a post from Post Reviews, then open Details → History.
3. Actual: History lists a "Processing…" entry for each run beside its result ("History (10)" for 5 runs; "Rewrite Processing…" under "Rewrite Could not complete").
4. Stop n8n after it accepts a run, or let the callback be refused (a wrong token). Actual: the post reads Processing for good, leaves bulk selection and the setup guide's picker, and Details stays disabled for 3 minutes after every load, then comes back with a "still running" sentence.
5. Run a command whose result is stored before the page's next refresh (a fast failure, or any command). Actual: no outcome notice, and the Dashboard's average and trend do not update. A fast failure of a command other than Review stays silent until Details is opened.
6. Expected: one History entry per run with its outcome; a run with no callback ends in a stated failure after a bounded time; every outcome shows once.

Not in this reproduction: the owner's report that Insert into Post showed no visible confirmation. See Notes.

## Cause Hypothesis

The result is always stored as a new row, and nothing links it to the placeholder or retires the placeholder. History reads every row of every status, so each run counts twice. Nothing on the server expires a placeholder, so a lost callback leaves it in flight forever, and the page's own 3-minute wait, counted from the first list load, ends in a sentence that is wrong for a lost callback. The outcome notice and the Dashboard refresh fire only when the page saw the run in flight and then saw it leave, which a result stored before the first refresh never does. Confirmed by reading the code on 2026-12-22, not run.

## Acceptance Criteria

1. **One entry per run, and the count says so**
   **Given** a post with runs whose results were stored, and placeholders from the same runs, including rows stored on existing sites before this change
   **When** History shows
   **Then** each run appears once with its outcome, and the count equals the number of runs
   **And** a placeholder whose run has no later row for the same post and command still shows as a run in flight
2. **A run that never calls back ends as failed after 15 minutes**
   **Given** a run whose callback has not arrived 15 minutes after the run started
   **When** the page reads the post's reviews
   **Then** the run shows as failed, with a reason that says n8n did not call back in time and to run the command again
   **And** Details is enabled, the post can be selected for a bulk action again, and the setup guide's first-review picker offers it again
   **And** the same holds for the other places a run in flight has an effect: Insert into Post no longer refuses on account of it, and the post editor's meta box reads it as ended
3. **Before 15 minutes the run still reads Processing**
   **Given** a run that started less than 15 minutes ago and has no result
   **When** the page shows the post, however long the page has been open and however often it was reloaded
   **Then** the run reads Processing, as today, and the page's own wait does not end it
4. **A late result replaces the failure**
   **Given** a run shown as failed because 15 minutes passed
   **When** its result arrives later
   **Then** the result is stored and shown as the run's outcome, and the run no longer shows as failed
5. **Every outcome shows once, for every command**
   **Given** a run whose result is stored before the page's next refresh, for any command
   **When** the page learns of it
   **Then** the owner sees its outcome once, and the Dashboard's figures update
   **And** an outcome the page already showed is not shown again after a reload
6. **Tests cover the condition found and fixed**
   **Given** the harnesses and the JS tests
   **When** they run
   **Then** a test fails on the defect and passes on the fix for each of: History with placeholders and the count, a run just under and just over 15 minutes, a late result, and a result stored between two refreshes
7. **Or: no change is needed, with proof**
   **Given** the reproduction
   **When** it is run on the current build
   **Then** proof that the expected behaviour already holds supersedes criteria 1 to 6

## Boundaries

- Must not change: the database schema, the workflow template and its version (no run id in the webhook payload), the 3-second refresh rhythm, and the rows already stored (nothing is written, deleted or migrated).
- Must not change: quota counting. It is spent when a run is triggered, not read from the rows (see Notes).
- Out of scope: Insert into Post's confirmation (a look in the next Local walk, see Notes); a scheduled sweep of old placeholders.

## References

- parent — none
- source — story 38's plan, Implementation Notes: W137 (2026-11-18), the 2026-11-19 frames N3 and N4, the 2026-11-23 licensed sitting (P167)
- deferred — `_bmad-output/initiative-post-quality-manager/deferred-work.md` L214–219 (bug 137's investigation and review)
- story 171 — `_bmad-output/backlog/story-the-first-review-picker-finds-any-post-and-shows-its-date.md` (the setup guide's first-review picker leaves out posts with a review in flight)
- copy rules — `docs/brand.md` (the failure reason's wording)

## Notes

- Fact (`main` at d7821ab, 2026-12-22, read by an agent, not run): the `processing` placeholder row is written only by the trigger route, after n8n accepted the run. Scheduled (cron) runs write none, and a refused trigger writes none. Paths: `postquality/includes/class-pqm-rest-api.php` (trigger ~L787–841).
- Fact (same read): the callback always stores the result as a new row and never changes or removes the placeholder. A placeholder counts as superseded only because the result has a higher id. No run id travels in the webhook payload. Paths: `class-pqm-rest-api.php` (save-review ~L590–636).
- Fact (same read): nothing on the server expires a placeholder. Every row already carries a GMT creation time, so an age rule needs no schema change. Paths: `postquality/includes/class-pqm-db.php` (L25–47, L56, L133–165, L344).
- Fact (same read): History returns up to 50 rows of every status and shows them all; the count is the row count. So a run takes two rows, and placeholders use up the 50. Paths: `class-pqm-rest-api.php` (reviews ~L668–707), `src/post-reviews/detail-panel.js` (L316–356, L458–463).
- Fact (same read): the page's wait is client-side. It starts at the first list load, not at the run's age, gives up after 3 minutes and then says the run "is still running in n8n — results will appear when it finishes". After that Details is enabled again, but the Processing badge, the exclusion from bulk selection and the setup guide's picker stay. The meta box and the setup guide already count their wait from the row's time. Paths: `src/kit/use-polling.js` (L27, L100–122, L145), `src/kit/runs.js` (L88, L250, L343), `src/kit/use-single-run.js`, `src/kit/use-review-wait.js`, `src/setup/first-review.js` (L62), `src/post-reviews-table.js` (the brief's `src/post-reviews/post-reviews-table.js` does not exist).
- Fact (same read): the outcome notice and the Dashboard's refresh fire only when the page saw the run in flight and then saw it leave. A result stored before the first refetch gives neither. The notice is also withheld while the latest row reads processing. Paths: `src/kit/runs.js`, `src/dashboard.js` (L111; the brief's `src/dashboard/dashboard.js` does not exist).
- Fact (same read): the longest single run by the template's own timeouts is about 3.5 minutes (Rewrite and Audit 180 s, plus the post update and the callback). Bulk runs can wait in n8n's queue longer (not measured).
- Fact (same read): quota is a per-user monthly counter, spent by the trigger route once n8n answered 2xx (`consume_quota()` in `postquality/includes/class-pqm-features.php`). It does not read the rows, so showing a run as failed or hiding a placeholder does not change it.
- Fact (same read): symptom 6 of the old reproduction (Insert into Post showed no visible confirmation): the code sends the message to the page's notice list, and that list is rendered on the screen. The spoken text the owner heard is the notice's own. So the notice most likely appeared. Whether it is seen is a look, not a defect found in the code.
- Fact (2026-12-22): nothing merged since the filing (2026-11-23) changed any of this.
- Tests a fix extends: `tests/harness/rest-reviews-harness.php`, `rest-posts-harness.php`, `insert-block-harness.php`; `tests/js/post-reviews-table.test.js`, `fix-next-queue.test.js`, `meta-box.test.js`, `setup-first-review.test.js`.
- Decision (owner's standing go, 2026-12-22; the session took the recommended option): a run whose callback has not arrived 15 minutes after it started is shown as failed. 15 covers the longest single run (about 3.5 minutes) and runs waiting in n8n's queue during a bulk action. A result that arrives later is still stored and shown as the run's outcome.
- Decision (owner's standing go, 2026-12-22; the session took the recommended option): the rule is applied when the plugin reads the rows. Nothing is written, deleted or migrated, and neither the schema nor the workflow template changes. Rejected: a scheduled sweep (WP-Cron is unreliable on quiet sites), deleting or updating the placeholder on callback (a data change, and runs overlap), a run id in the payload (a template bump and a re-import on every site).
- Decision (owner's standing go, 2026-12-22; the session took the recommended option): History shows one entry per run: a placeholder that a later row for the same post and command has replaced is not shown and not counted. Rows already stored on existing sites follow the same rule, with no upgrade step.
- Decision (owner's standing go, 2026-12-22; the session took the recommended option): the failure reason is generic: n8n did not call back within 15 minutes, run the command again.
- Assumption: the reason reads "n8n did not call back within 15 minutes. Run the command again." Proposed per `docs/brand.md` (an error explained gently with what to do, no accusation, no dash). The builder confirms the wording at the plan checkpoint.
- Decision (owner's standing go, 2026-12-22; the session took the recommended option): the page's own 3-minute give-up and its "still running" sentence no longer decide the outcome. The page's wait follows the run's age and takes the server's verdict. Everywhere a run in flight has an effect (the Processing badge, bulk selection, Details, the setup guide's picker, Insert into Post's refusal while a run is in flight, the meta box) the expired run counts as ended.
- Decision (owner's standing go, 2026-12-22; the session took the recommended option): symptom 6 leaves this bug. It becomes one look in the next Local walk: does the Insert into Post confirmation show on screen. It is removed from the criteria and from the reproduction.
- Decision (owner's standing go, 2026-12-22; the session took the recommended option): this stays one ticket (server reading rules plus the page's settle), not split. `hitl: false` stays. Severity P2 (results land and can be read, but History misleads and a lost callback blocks a post) and risk medium (the polling kit and the in-flight queries are shared by Post Reviews, the Dashboard, the meta box and the setup guide) stay.
- Decision (owner, 2026-11-23): filed from story 38's findings batch; does not block the WordPress.org submission.
- Refined 2026-12-22: code read on main at d7821ab; open questions answered under the owner's standing go. Overturn any decision in the PR.
