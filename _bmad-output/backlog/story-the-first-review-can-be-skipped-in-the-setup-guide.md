---
id: 172
type: story
title: "The first review can be skipped in the setup guide"
parent: none
covers: [UV4]
after: []
assignee: ""
refined: false
hitl: true
risk: medium
estimate: ""
---

# The first review can be skipped in the setup guide

## Description

The setup guide's step 3, "Run your first review", is the only way to finish the setup. Until a review comes back scored, step 3 offers no Next, and the Blog Profile and Editorial Standards steps cannot be reached from the guide. The welcome notice keeps asking for the first review, and the n8n Workflow page keeps offering "Run your first review". An owner who does not want to spend a paid run now, or who wants to set the Blog Profile before the first review so it uses it, is stuck. After this story, step 3 offers Skip, as the configuration steps do. Skipping moves to step 4 and counts the setup as complete. The first review stays one click away, in the guide and on the page.

## Acceptance Criteria

1. **Step 3 can be skipped**
   **Given** a site whose workflow is set up (guided or by hand) and that has no review yet
   **When** the owner clicks Skip on step 3
   **Then** the guide moves to the Blog Profile step, and step 3 shows as skipped, not as done with a score
   **And** no review runs and no quota is used
2. **A skipped review completes the setup**
   **Given** the owner skipped step 3
   **When** they reload WP Admin, or reopen the guide another day
   **Then** the welcome notice no longer asks for the first review, the guide reopens at the first open configuration step (or "You're set up" when there is none), and every place that counts the setup as complete counts it so
3. **The first review stays available**
   **Given** a setup completed by skipping step 3
   **When** the owner opens step 3 from the guide's step list, or uses the n8n Workflow page's offer to run a first review
   **Then** they can run it as before, and a scored result marks step 3 done
4. **Skip only once the workflow is ready**
   **Given** a site whose workflow is not set up yet (no passing setup, no saved production URL)
   **When** the owner reaches step 3
   **Then** Skip is not offered, and the step says what is missing, as today
5. **Running a review still completes the setup**
   **Given** the owner runs the first review instead of skipping
   **When** it comes back scored
   **Then** the setup completes as today, and step 3 shows the score
6. **Shown on Local**
   **Given** the built zip on a fresh Local site, set up through the guide
   **When** the owner skips step 3, finishes steps 4 and 5, reloads, then runs a review from the n8n Workflow page
   **Then** the notice and the page match criteria 2 and 3, and the review lands in Post Reviews

## Boundaries

- Must not change: the run path and wait of step 3 (gate, quota, the `processing` row, the give-up message); the configuration steps' Save and Skip.
- Must not change: sites whose setup is already complete; `postquality_setup_complete()`'s fallback for sites connected before the dialog (a saved webhook URL and a stored result).
- Out of scope: the picker's list and labels (story 171); making steps 1 and 2 optional.
- Owner only: the Local walk, the merge.

## References

- product decisions — `docs/user-paths.md` (UV4: the guided activation ends at the first review; this story moves that end, so the build updates UV4's wording)
- requirements — `_bmad-output/initiative-post-quality-manager/initiative-post-quality-manager.md`, UV4
- sibling — `_bmad-output/backlog/story-the-first-review-picker-finds-any-post-and-shows-its-date.md` (story 171, the same step's picker)
- copy rules — `docs/brand.md`

## Notes

- Fact (`main`, 2026-12-21): the guide completes the setup only from the first review's scored result (`onComplete` → `POST /setup { complete: true }` in `src/setup/index.js`). Next on step 3 shows only once `complete`; Skip exists only for configuration steps (`step.config`). `stepDone()` ticks every n8n step once `complete`, step 3 included. `update_setup_callback()` in `class-pqm-rest-api.php` takes `complete`, `manual` and `{ step, done }`. `postquality_setup_complete()` (`pqm-functions.php` L606) reads the stored `complete`, else a webhook URL plus a stored result. The welcome notice (`class-pqm-admin.php` L131–L196) and the n8n Workflow page's "Run your first review" button (L1773) and "Finish setting up" line (L1788) read it.
- Fact: the guided setup already proves the round trip without a paid run: provisioning sends a test ping that n8n answers back to the site. The by-hand path offers Test on the n8n Workflow page.
- Decision (owner, 2026-12-21): "The first review must also be optional, not mandatory like it is the case now."
- Assumption: Skip is stored as its own fact (step 3 skipped) beside `complete`, so step 3 can show "skipped" and a later scored review can mark it done. The plan picks the shape; the stored option gains a key, not a schema change.
- Open question: on the by-hand path, is a saved production URL enough to offer Skip, or must the page's Test have passed? Default: a saved URL, as step 3 needs today to run.
- Open question: what does the guide show for step 3 when skipped (a mark, a line "Skipped: run it any time from…")? Settle the copy with `docs/brand.md` in the plan.
- Assumption: risk medium. Completion is read by the notice, the page and the guide's reopening step; a wrong reading shows a finished setup as open, or the reverse. Revertible, no data lost.
- Collision: story 171 changes the same step's picker (`first-review.js`). This story changes the guide's actions and completion (`index.js`, the setup route). No order between them; whichever builds second rebases.
- hitl: the owner walks it on a fresh Local site and merges.
- Filed 2026-12-21 at the owner's word, during the dbi services blog setup.
