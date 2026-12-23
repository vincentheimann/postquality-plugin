---
title: 'Reviews started in bulk are spaced, one every 10 seconds (PQM-67, plugin side)'
type: 'bugfix'
ticket: 'PQM-67'
created: '2026-12-23'
status: 'built'
route: 'full'
route_source: 'auto'
review: 'quick'
review_source: 'pinned'
lenses_ran: ['quick']
review_loop_iteration: 0
context: []
baseline_revision: 'b4300484fa4e70a8e300a86562eb43fa7a1d37a5'
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** About 141 Reviews started within about 2 minutes on a test copy; 58 failed with n8n's own 429 hint ("Try spacing your requests out using the batching settings under 'Options'"). Every start reaches n8n as fast as the site can send it: the Post Reviews bulk bar awaits only n8n's immediate webhook answer (`src/post-reviews/bulk-bar.js:65-68`), the scheduled batch sends all its posts in one loop (`postquality/includes/class-pqm-cron.php:124-126`), and the workflow's Claude nodes have no retry (`retryOnFail` unset, `onError: continueRegularOutput`).

**Approach:** The plugin spaces the starts it sends in a row: the bulk bar sends the first post at once and each next one 10 seconds after the previous send began; the scheduled batch sends its first post and hands the rest to a chained single WP-Cron event, one post every 10 seconds. A single Review is never delayed. The retry on 429 and the plain message belong to the workflow and travel with the version PQM-65 raises (PR #194), as a ready-to-apply proposal.

## Boundaries & Constraints

**Always:** one gap value, 10 s (at most 6 starts a minute), in PHP (`PostQuality_Cron::START_GAP`) and JS (`START_GAP_MS`), a harness row asserting they agree; every start still goes through its current path (POST /trigger-review with gate and quota for the bulk bar; `trigger_single_review()` for cron), so nothing about gates, quota or placeholders changes; the cron chain re-checks the URL and the plan gate before each send; a queued post shows "Waiting to start" in the bulk report, never a state it does not have.

**Never:** no new setting, no new REST route, no DB change; no edit to `postquality/templates/n8n-workflow*.json` or `POSTQUALITY_WORKFLOW_VERSION` (PR #194 owns them); no edit to `postquality/readme.txt` or `postquality/vendor/freemius/`; no change to single runs (row buttons, Dashboard queue, meta box, setup's first review).

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|--------------|---------------------------|----------------|
| Bulk, 3 posts | Review selected (3), confirm | post 1 sent at once, post 2 at +10 s, post 3 at +20 s; report lists 2 and 3 "Waiting to start" until sent | none |
| Bulk, slow answer | a send takes longer than 10 s | next send starts right after it answers (gap counts from the previous send's start) | none |
| Bulk, refusal mid-batch | post 2 answers 429 quota / 502 | its line shows the server's message; post 3 still sent | as today |
| Bulk, leave page | navigation while posts wait | the browser's leave-page prompt; posts not yet sent stay unstarted (nothing stored) | none |
| Cron, 3 posts | scheduled run | 1 webhook now, one single event `postquality_cron_send_next` at +10 s with the other 2; each run sends one and schedules the rest | none lost: every id sent exactly once |
| Cron, late WP-Cron | the chained event runs late | it still sends one post and schedules the next 10 s from its own run, never a burst | none |
| Cron, gate lapses mid-chain | site loses Pro, or URL cleared, before the next event | chain stops, nothing sent | silent, as a skipped batch today |
| Failed Review re-run | a Review stored as error (429) | Run again starts it as before; the next scheduled batch picks it again (score 0 < min) | as today |

</frozen-after-approval>

## Code Map

- `src/post-reviews/bulk-bar.js` -- the bulk loop (L52-71), hint (L73-94), report Notice (L122-143), Modal text (L150-160).
- `postquality/includes/class-pqm-cron.php` -- `run_scheduled_review()` L96-127 (gates L112-120, loop L124-126), `trigger_single_review()` L132-149 (fire-and-forget, `blocking => false`).
- `postquality/postquality.php` L200-207 -- the Pro-only cron block where hooks are added.
- `tests/harness/cron-gate-harness.php` -- rows expect 3 webhook calls per run; give it a `wp_schedule_single_event` stub that runs the chained event at once so its rows keep proving the gates.
- `tests/js/post-reviews-table.test.js` L1285-1319 -- the bulk report test; needs fake timers once sends are spaced.
- Not changed: `src/kit/runs.js` (`requestRun`), `class-pqm-rest-api.php` (`trigger_review_callback` L735-891), `pqm-functions.php`.

## Tasks & Acceptance

**Execution:**
- [ ] `postquality/includes/class-pqm-cron.php` -- add `START_GAP = 10`, `SEND_HOOK = 'postquality_cron_send_next'`, a private `command_may_run()` (the two gates, moved), public `send_next( array $post_ids, string $command )`; `run_scheduled_review()` calls `send_next()` with the ids.
- [ ] `postquality/postquality.php` -- `add_action( 'postquality_cron_send_next', ['PostQuality_Cron', 'send_next'], 10, 2 )` in the Pro cron block.
- [ ] `src/post-reviews/bulk-bar.js` -- export `START_GAP_MS = 10000`; wait out the gap between sends; the report lists the whole batch with "Waiting to start" for unsent posts; hint and Modal say one every 10 seconds and to keep the page open; `beforeunload` guard while posts wait.
- [ ] `tests/harness/start-spacing-harness.php` -- new: the cron rows of the matrix with a fake clock and a WP-Cron queue; PHP and JS gap agree; a failed row's post is selected again.
- [ ] `tests/harness/cron-gate-harness.php` -- the one stub.
- [ ] `tests/js/bulk-bar.test.js` -- new: spacing, waiting lines, refusal mid-batch, leave-page guard; adjust the existing bulk test for fake timers.
- [ ] `docs/release-notes/unreleased.md` -- one paragraph.

**Acceptance Criteria:**
- Given 20 selected posts, when the batch runs, then 20 POST /trigger-review calls are made, no two within 10 s of each other, and each post's line ends as "Review requested" or the server's message.
- Given a cron batch of N posts, when WP-Cron runs every due event, then N webhooks are sent, one per run, at least 10 s apart.

## Implementation Notes

Built from the workspace root by a delegated agent, skill rendered by hand, plan checkpoint passed by default on the owner's sprint word of 2026-12-23, model Claude Opus 5.5. The workflow-side part (retry on 429 honouring `retry-after`, plain message) is written as a proposal for PR #194 in the agent's report, not built here.

- Step 3 implemented directly by the session agent, not by a fresh subagent: the investigation was already in this context and the change is small; the review (step 4) ran in a separate Opus subagent.
- Files: `class-pqm-cron.php` (`START_GAP`, `SEND_HOOK`, `send_next()`, `command_may_run()`; `wp_unschedule_hook( SEND_HOOK )` at the start of each batch and in `clear_scheduled_events()`), `postquality.php` (one `add_action`), `bulk-bar.js`, `tests/harness/start-spacing-harness.php` (new), `cron-gate-harness.php` (two stubs), `tests/harness/lib/wp-stubs.php` (a guarded no-op `wp_unschedule_hook`), `tests/js/bulk-bar.test.js` (new), `post-reviews-table.test.js` (the bulk test on a fake clock), `memory/rate-limits.md` (new) and its index line, `docs/release-notes/unreleased.md`.
- Surprise: the provider's tiers are now Start/Build/Scale with limits far above a blog's needs (Sonnet 4.6, Start: 1,000 RPM, 2,000,000 ITPM); the 429s of the test copy fit the ramp limit or the Evaluation tier, both unpublished.
- Not done: `PostQuality_Activator::uninstall()` does not clear `postquality_cron_send_next` (PQM-9 edits that file); deactivation, which always precedes deletion, does. A stale event left by an older state would only fire a hook with no callback once.

## Plan Change Log

## Review Triage Log

Pass 1 (quick lens, Opus): 6 findings — medium 2, low 3, false 0, maybe-false 0, rejected 1 as already met.
- medium, patch — overlapping cron batches (a settings save reschedules the batch at once; posts still waiting have no row and are picked again, so two chains run). Verified: `schedule()` runs `clear_scheduled_events()` and `wp_schedule_event( time(), … )` on every save. Fixed: `run_scheduled_review()` drops any waiting chain before starting (`wp_unschedule_hook`); harness row "one chain waiting, not two" and "every post sent exactly once".
- medium, patch — switching scheduled reviews off or deactivating does not stop a chain. Verified: `clear_scheduled_events()` cleared only `HOOK`. Fixed: it also runs `wp_unschedule_hook( SEND_HOOK )`; two harness rows. Uninstall left as named in Implementation Notes.
- low, patch — the harness stub's one-second tolerance could hide a gap of `START_GAP - 1`. Fixed: raw delays kept; a row requires the maximum to be exactly the gap and most delays exact.
- low, patch — the bulk report said "Waiting to start" for a post whose request was in flight, and counted a refused post as "started". Fixed: a `sent` flag, the line "Requesting…", the hint counts "requested".
- low, patch — "at most six a minute" is per batch, not per site. Fixed in the release note and `memory/rate-limits.md`.
- low, patch — AC1 (20 posts) asserted only on the cron path. Fixed: a 20-post JS test.

## Design Notes

Why 10 s: the provider's rate-limit page (read 2026-12-23) says a sharp increase, or "a burst of requests within a few seconds", can return 429 under a ramp limit even below the per-minute limits, and to "start scheduled or bulk jobs at a low rate and spread requests evenly". The ramp limit's starting amount and the Evaluation tier's limits are not published [VERIFY]. The failing run absorbed about 83 of 141 starts in about 2 minutes (~40 a minute); 6 a minute stays far under that, and a page of 20 posts starts in 3 min 10 s. No setting: a site on a high tier loses only time on bulk runs, never on a single Review. The chain (one event that reschedules itself) rather than N events at fixed offsets because WP-Cron runs every overdue event in one request on a quiet site, which would be the burst again.

## Verification

**Commands:**
- `for f in tests/harness/*.php; do php "$f" || break; done` -- expected: all green
- `npm run test:unit` and `npm run lint:js` -- expected: green
- `php -l` on touched PHP files -- expected: no syntax errors

## Workflow half (branch fix/pqm-67-rate-limit-message)

Six Parse nodes return the plain rate-limit message when the error item has `httpCode` or `statusCode` 429, or n8n's hint text "spacing your requests out"; every other error is unchanged; Free re-derived; no version raise. Harness rows: three shapes of rate-limit item and one 503 per parser. Implementation Notes: built from the workspace root by a delegated agent, BMad skill not rendered (small change, plan written directly), plan checkpoint passed by default on the owner's sprint word of 2026-12-23, model Sonnet 5.5. Not verified: a live 429.
