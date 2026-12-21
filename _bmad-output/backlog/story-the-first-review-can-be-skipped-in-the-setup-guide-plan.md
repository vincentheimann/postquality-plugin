---
title: 'The first review can be skipped in the setup guide'
type: 'feature'
ticket: 172
created: '2026-12-21'
status: 'built'
baseline_revision: '8e23e7a23db498715b90ff84b98ea43e2d54684c'
route: 'full'
route_source: 'auto'
review: 'quick'
review_source: 'pinned'
lenses_ran: ['quick']
review_loop_iteration: 0
context:
  - '{project-root}/_bmad-output/backlog/story-the-first-review-can-be-skipped-in-the-setup-guide.md'
  - '{project-root}/docs/brand.md'
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** The guide completes the setup only from a scored first review, so an owner who does not want a paid run now cannot reach the Blog Profile and Editorial Standards steps from the guide, and the welcome notice keeps asking for the review.

**Approach:** Skip on the first-review step (once a production URL is saved) stores `review_skipped` beside `complete` in `postquality_setup_progress` and sets `complete`; GET /setup derives "skipped" as that flag with no scored review anywhere, so the step shows skipped (not done, not open) until any scored review lands, and the last screen offers the first review while it is skipped.

## Boundaries & Constraints

**Always:** the configuration steps' Skip (secondary button, label "Skip"); skipped state as text; `__()`, domain `postquality`; `setup_progress()` carries the new key like `manual`; the server refuses a skip without a saved URL.

**Never:** no change to the run path and wait (`first-review.js` untouched: story 171's file), the configuration steps' Save/Skip, `postquality_setup_complete()`, `welcome_state()`/`admin_notices()`, the page's "Run your first review" rule, the Dashboard notice; no confirmation on Skip; no schema change; connect and workflow steps stay mandatory.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|--------------|---------------------------|----------------|
| A. Skip, guided | key path, URL saved, no result, review step | hint line + Skip shown; click → `POST /setup { review_skipped: true }`; lands on "Step 4 of 6"; nav shows the skipped text, no Done icon | — |
| B. Skip, by hand / Free | `handMadeSite`, `build: 'free'` | as A; by hand Free: "Step 2 of 4" → "Step 3 of 4" | — |
| C. No URL | `connected: false` | no Skip, the warning as today | POST without URL → 400 `pqm_setup_not_connected`, nothing written |
| D. Skip cannot save | POST rejects | step stays, error Notice, Skip still offered, `complete` false | message from REST, else "Could not save your progress. Try again." |
| E. After a skip | stored `{complete, review_skipped}`, no result | GET: `complete` true, `review_skipped` true, `steps.review` false; guide resumes at first open config step, else FINISH; no welcome notice | — |
| F. Last screen, skipped | E, config steps done | skipped text; primary "Run your first review" → review step; secondary "Open Post Reviews" | — |
| G. Reopen skipped step | E, click the step | picker + Run Review as today, skipped status line, Next shown, no Skip | — |
| H. Scored review anywhere | flag + `has_result()` | `review_skipped` false, `steps.review` true: Done mark, "Done — the first result is in.", FINISH as today | — |
| I. Run instead / already complete | today's flow; `{complete: true}` without flag | as today: score, step done, no Skip | — |
| K. Flag kept | connect route, provision, step tick, `manual` write | `review_skipped` still stored | — |
| L. Start over / uninstall | — | whole option deleted, as today | — |

</frozen-after-approval>

## Code Map

- `postquality/includes/class-pqm-rest-api.php` -- args L156-161; `setup_progress()` L1281-1292 rebuilds the option from `steps`/`complete`/`manual` only, so every later write (connect L1482, provision L1713, ticks) would drop a new key: carry it like `manual`; `setup_state()` L1302, L1317-1322 (`$derived['review'] = $complete`), L1350 (`first_result` = `has_result()`, reuse); `update_setup_callback()` L1424-1457.
- `postquality/includes/pqm-functions.php` -- option docblock L588-596; `postquality_setup_complete()` L606 unchanged.
- `src/setup/index.js` -- `stepDone()` L89, `resumeAt()` L108, `save()` L248, `next()` L393, nav L425-454, FINISH L531-537, footer L546-584, `StepStatus` L603-651, header L1-31.
- `src/setup/steps.js` -- `NextSteps()` L553-567, `STEPS` comment L500-504.
- Unchanged, verified: `welcome_state()` L134 / `admin_notices()` L157-210 read `postquality_setup_complete()`; the page button L1767-1774 reads `has_result()`; Start over (`class-pqm-n8n.php` L1690) and uninstall delete the whole option.
- Tests: `setup-harness.php` (`site()`, `post_setup()`, `$wpdb->has_result`; pattern L395-406); `render-matrix-harness.php` L1422; `n8n-managed-harness.php` L781; `tests/js/setup-provision.test.js` (`provisionedSite`, `handMadeSite`, `openDialog(state, answers, step)`).

## Tasks & Acceptance

**Execution:**
- [ ] `postquality/includes/class-pqm-rest-api.php` -- arg `review_skipped` (`type: boolean`); in `update_setup_callback()` after the `complete` branch: `true === review_skipped` → 400 `pqm_setup_not_connected` ("Save the production URL before you skip the first review.") when `n8n_webhook_url` is empty, else store `complete` and `review_skipped` true; `setup_progress()` keeps `review_skipped`; `setup_state()` adds `'review_skipped' => stored flag && ! $first_result` and `'review' => $complete && ! $review_skipped`; docblocks -- AC 1, 3, 5, 6, 7.
- [ ] `postquality/includes/pqm-functions.php` -- option docblock names the key -- the shape's one description.
- [ ] `src/setup/index.js` -- helper `skipped( state, step )` (`review` + `state.review_skipped`); `stepDone()` keeps it out of the `complete` shortcut; `resumeAt()` passes over done and skipped steps; nav: no icon, skipped text in `.pqm-muted`; Skip on `review` when `state.connected && ! complete`, handler `save( { review_skipped: true } )` then `next()` on success; `StepStatus` review: hint while Skip is offered, skipped line when skipped; FINISH passes `reviewSkipped` and `onRunReview={ () => goTo( 'review' ) }`; header comment -- AC 1-5, 7.
- [ ] `src/setup/steps.js` -- `NextSteps( { reviewSkipped, onRunReview } )`: skipped text, primary "Run your first review", secondary "Open Post Reviews"; else as today -- AC 4.
- [ ] `tests/harness/setup-harness.php` -- rows C (400, nothing written), E, H, I (flag absent), K (connect route, step tick, `manual: true`), `postquality_setup_complete()` true after a skip -- matrix.
- [ ] `tests/harness/render-matrix-harness.php` -- row: progress `{complete, review_skipped}`, URL saved, no result (Post Reviews screen) → no notice -- AC 3.
- [ ] `tests/harness/n8n-managed-harness.php` -- add `review_skipped` to the L781 fixture -- row L.
- [ ] `tests/js/setup-provision.test.js` -- `describe( 'Story 172' )`: rows A (key path), B (by hand + Free counts), C, D, E (resume to config step and to FINISH), F (button order, click lands on review), G, H, I (no Skip after `complete`) -- matrix.
- [ ] `docs/user-paths.md` -- A3 CV (notice until complete, a skip completes it), A5 CV (story 36 line: the step can be skipped, story 172) and Signal (a skipped setup is complete without a first result), A6 CV ("after the first review, or after skipping it") -- ticket References.
- [ ] `memory/admin-ui-rebuild.md` -- L15 (completion: `complete` or a skip; `review_skipped`), L16 (`stepDone()`, FINISH panel offers the first review when skipped) -- durable facts.

**Acceptance Criteria:**
- Given the ticket's criteria 1-8, when the build is done, then each holds and its matrix row has a passing test.
- Given the built zip on a fresh Local site, when the owner walks criterion 9, then notice, guide and last screen match criteria 3-5.

## Implementation Notes

- Deviation (workspace rule, 2026-10-16): the session runs from the workspace root, so bmad-build was rendered by hand and its steps followed in order; subagents stood in for the skill's dispatches: investigation and plan draft on Opus, the step-03 implementer and its patch round on Sonnet, the quick review lens on Opus, the matrix audit and verification run on Sonnet (owner rule 2026-12-07; "Sonnet build, Opus review", 2026-12-14).
- Verification after the patch round (session): `php -l` clean on both PHP files; 27 harnesses green; `npm run test:unit` 15 suites, 273 tests; `npm run lint:js` clean; `npm run build` compiles; every touched file LF (the implementer's first writes were CRLF and were converted back).
- Matrix audit: every row has a passing test after the patch round (B on both builds by hand, D with and without a REST message, G with the picker answered, K's provision write in `n8n-provisioning-harness.php`, L by the existing Start over assertion on the whole option).
- Unverified assumptions settled: `useReviewWait` clears its interval on unmount (`src/kit/use-review-wait.js`), so a skip during a run leaves no stray poll. The skipped state is text in the step list's button name and in the reopened step's status line; nothing announces it at the moment of the click, because a live announcement needs `@wordpress/a11y`, which the repo does not install (a new dependency is the owner's to allow).
- Added beyond the plan (review finding 4): `POST /setup { review_skipped: true }` on a setup already complete writes nothing and answers 200 with the current state.
- Open: the owner's Local walk (criterion 9), in the combined walk after the build run.

## Plan Change Log

## Review Triage Log

| # | Lens | Finding | Verdict | Evidence | Route |
|---|------|---------|---------|----------|-------|
| 1 | quick | Matrix row K: the provision write is not tested | low | The write goes through `setup_progress()` and keeps the key; no row proved it | patch |
| 2 | quick | Matrix row G: the picker and Run Review are not asserted on the reopened skipped step | low | The picker's request had no answer in the test, so the step showed a spinner | patch |
| 3 | quick | Criterion 1: nothing announces the skip at the moment of the click | low | The state is text in the nav button's name and in the reopened step's `role="status"` line, which is what the criterion and the owner's decision ask; a live announcement needs `@wordpress/a11y`, not installed (new dependency) | reject |
| 4 | quick | The server accepts a skip on a setup already complete | low | The branch checked only the saved URL; a direct POST could flag a site completed before (Boundary); one condition fixes it | patch |
| 5 | quick | Stale docblock of `postquality_setup_complete()` | low | It named only the first review as what sets the flag | patch |
| 6 | quick | Stale `STEPS` docblock in `src/setup/steps.js` | low | It named only the first result for `review` | patch |
| 7 | quick | `docs/user-paths.md` A5 and A6 not amended as planned | low | A5's story 36 line was unchanged; A6's added sentence said the same thing twice | patch |
| 8 | quick | Implementation Notes empty | false | Its fix edits this build's plan (rejected by rule); the session filled them as the workspace rule asks | reject |
| 9 | audit | Matrix rows B and D partly asserted (POST body, nav text, Pro by hand; the REST message) | low | The session's matrix audit; tests extended | patch |

## Design Notes

**Wording (approved by the owner at the plan checkpoint, 2026-12-21; the plan's length, about 2,300 tokens, was kept at the owner's word):**
- Before the click (review step, Skip offered, `role="status"` line replacing today's): "This step ticks itself when the first result arrives. Not now? Skip it: the setup is complete, and you can run the first review any time from this step or the n8n Workflow page."
- Nav, skipped (visible, read with the title): "Run your first review" + muted " (skipped)".
- Reopened skipped step (`role="status"`): "Skipped — run the first review any time, here or from the n8n Workflow page."
- Last screen, skipped, no scored review: "Setup complete. Your first review has not run yet: run it now, or later from Post Reviews or the n8n Workflow page." Buttons: "Run your first review" (primary), "Open Post Reviews" (secondary).

Derivation on the server (one reader): `review_skipped` = stored flag and no `has_result()`. The flag is never cleared: a later scored review outranks it, Start over deletes the option. No release-notes line: no existing site changes without acting (sites already complete never carry the flag).
Skipped: hiding Skip while a run is in flight — `FirstReview` owns the phase; a skip then only moves on and the landing result marks the step done.

Unverified assumptions: the nav's visible " (skipped)" plus the reopened step's status line meet "a screen reader announces" (the nav change itself is not a live region); `useReviewWait` unmounting on Skip leaves no stray poll (read before building).

## Verification

**Commands:**
- `php -l` on the two PHP files -- expected: no syntax errors.
- `node --check` not applicable to JSX; `npm run lint:js` -- expected: no errors.
- `npm run test:unit` -- expected: all green, the story 172 tests included.
- `for f in tests/harness/*.php; do php "$f" || break; done` -- expected: all green, new rows included.
- `npm run build` -- expected: builds.

**Manual checks (if no CLI):**
- Owner's Local walk (criterion 9, `docs/local-verification.md`): fresh site, guided path, Skip, finish the config steps, reload (no notice, guide resumes at "You're set up" with "Run your first review"), run a review from the n8n Workflow page; it lands in Post Reviews and the step shows done.
