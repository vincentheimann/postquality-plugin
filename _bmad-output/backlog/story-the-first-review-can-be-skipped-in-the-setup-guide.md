---
id: 172
type: story
title: "The first review can be skipped in the setup guide"
parent: none
covers: [UV4]
after: []
assignee: ""
refined: true
hitl: true
risk: medium
estimate: ""
---

# The first review can be skipped in the setup guide

## Description

The setup guide's first-review step, "Run your first review", is the only way to finish the setup. Until a review comes back scored, the step offers no Next, and the Blog Profile and Editorial Standards steps cannot be reached from the guide. The welcome notice keeps asking for the first review. An owner who does not want to spend a paid run now, or who wants to set the Blog Profile before the first review so it uses it, is stuck. After this story, the first-review step offers Skip, as the configuration steps do, and says before the choice that the review can run later. Skipping moves to the next step and counts the setup as complete. The step shows as skipped, not as done. The first review stays one click away: in the guide, on its last screen and on the n8n Workflow page.

## Acceptance Criteria

1. **The first-review step can be skipped**
   **Given** a site with a saved production URL (set up through the guide or by hand) and no review yet
   **When** the owner clicks Skip on the first-review step
   **Then** the guide moves to the next step, and the first-review step shows as skipped: no done mark, no score, and the skipped state is given as text that a screen reader announces
   **And** no review runs and no quota is used
2. **The step says what Skip means before the choice**
   **Given** the first-review step with Skip offered
   **When** the owner reads the step
   **Then** it says the review can run later and where to run it from
3. **A skipped review completes the setup**
   **Given** the owner skipped the first-review step
   **When** they reload WP Admin, or reopen the guide another day
   **Then** the welcome notice no longer asks for the first review
   **And** the guide reopens at the first open configuration step, or at "You're set up" when there is none; the skipped first-review step does not count as open
4. **The last screen offers the first review**
   **Given** a setup completed by skipping, with no scored review yet
   **When** the guide shows "You're set up"
   **Then** "Run your first review" is its primary action and opens the first-review step, with "Open Post Reviews" beside it as the secondary action
   **And** once a scored review exists, the screen is as today
5. **The first review stays available**
   **Given** a setup completed by skipping
   **When** the owner opens the first-review step from the guide's step list, or uses the n8n Workflow page's "Run your first review" where the page offers it today
   **Then** they can run it as before, and a scored result marks the step done with its score, no longer skipped
   **And** a scored review that ran anywhere else on the site (Post Reviews, the post editor, a scheduled run) also marks the step done, as on a site that completed the setup before
6. **Skip only once a production URL is saved**
   **Given** a site with no saved production URL
   **When** the owner reaches the first-review step
   **Then** Skip is not offered, and the step says what is missing, as today
7. **A skip that cannot be saved**
   **Given** the first-review step with Skip offered
   **When** the owner clicks Skip and the site cannot save it
   **Then** the step stays open and shows the error, as a configuration step does, and the setup does not count as complete
8. **Running a review still completes the setup**
   **Given** the owner runs the first review instead of skipping
   **When** it comes back scored
   **Then** the setup completes as today, and the step shows the score
9. **Shown on Local**
   **Given** the built zip on a fresh Local site, set up through the guide
   **When** the owner skips the first-review step, finishes the configuration steps, reloads, then runs a review from the n8n Workflow page
   **Then** the notice, the guide and its last screen match criteria 3 to 5, and the review lands in Post Reviews

## Boundaries

- Must not change: the run path and wait of the first-review step (gate, quota, the `processing` row, the give-up message); the configuration steps' Save and Skip, and how a skipped configuration step shows.
- Must not change: sites whose setup is already complete; `postquality_setup_complete()`'s fallback for sites connected before the dialog (a saved webhook URL and a stored result).
- Must not change: when the n8n Workflow page offers "Run your first review" (its "Set up" state, the last test passed, no scored review) and the Dashboard's first-run notice.
- Out of scope: the picker's list and labels (story 171); making the connect and workflow steps optional; a confirmation on Skip.
- Owner only: the Local walk, the merge.

## References

- product decisions — `docs/user-paths.md`, A5 "First review (the aha moment)", Current Value (the guide's last n8n step runs the first review, then marks the setup complete; this story moves that end, so the build updates the Current Value lines of A3, A5 and A6 that say so)
- requirements — `_bmad-output/initiative-post-quality-manager/initiative-post-quality-manager.md`, UV4
- experience — `_bmad-output/initiative-post-quality-manager/ux-n8n-workflow-page/EXPERIENCE.md`, state 4 "Set up" (the page's "Run your first review", which this story keeps)
- sibling — `_bmad-output/backlog/story-the-first-review-picker-finds-any-post-and-shows-its-date.md` (story 171, the same step's picker)
- copy rules — `docs/brand.md`
- design — none for the setup dialog. Skip is the configuration steps' Skip (a secondary button beside the step's primary action); `bmad-ux` was not run (2026-12-21)

## Notes

- Fact (`main`, 2026-12-21, checked against the code at refinement): the guide completes the setup only from the first review's scored result (`onComplete` → `POST /setup { complete: true }` in `src/setup/index.js`). Next on the first-review step shows only once `complete`; Skip exists only for configuration steps (`step.config`). `stepDone()` ticks every non-configuration step once `complete`, the first-review step included, and its status then reads "Done — the first result is in.", which would be false after a skip. `update_setup_callback()` in `postquality/includes/class-pqm-rest-api.php` takes `complete`, `manual` and `{ step, done }`, and stores them in the option `postquality_setup_progress`. A skipped configuration step is stored exactly as a saved one (`steps[step] = true`); nothing records "skipped" today.
- Fact (same check): `postquality_setup_complete()` (`postquality/includes/pqm-functions.php` L606) reads the stored `complete`, else a webhook URL plus a stored result. The welcome notice (`postquality/admin/class-pqm-admin.php`, `welcome_state()` L134 and `admin_notices()` L157–L210) reads it. The n8n Workflow page's "Run your first review" button (L1773) does not: it shows in the page's "Set up" state when the last test passed and no scored review exists (`PostQuality_DB::has_result()`), so a skipped site keeps it with no change there. The Dashboard's "You are all set — run your first review." notice reads the review counts, not completion, and stays too.
- Fact (same check): the first-review step can run as soon as a production URL is saved (`connected` in `GET /setup`); nothing else gates it. The step's number differs by path and build: third on the guided path, second by hand, and the Free build has no schedule step. The guide's last screen, "You're set up", says "Setup complete. Reviews now run from Post Reviews and the Dashboard." and offers only "Open Post Reviews".
- Fact: the guided setup already proves the round trip without a paid run: provisioning sends a test ping that n8n answers back to the site. The by-hand path's connect step is "Save and test", and the n8n Workflow page offers Test.
- Decision (owner, 2026-12-21): "The first review must also be optional, not mandatory like it is the case now."
- Decision (owner, 2026-12-21): Skip is offered once a production URL is saved, on both paths, the condition the step's Run Review has today. A passed test is not required.
- Decision (owner, 2026-12-21): a skipped first-review step shows no done mark. Opening it shows the picker and Run Review as usual, with one line saying it was skipped and that the review can run at any time, there or from the n8n Workflow page. The builder proposes the final wording at the plan checkpoint, per `docs/brand.md`.
- Decision (owner, 2026-12-21): three practices are part of the story: the step says what Skip means before the click (criterion 2), the guide's last screen offers the first review while none is scored (criterion 4), and the skipped state is text, not only a mark (criterion 1). The button stays "Skip", the label the configuration steps use; no "Skip for now".
- Decision (owner, 2026-12-21): on the guide's last screen of a skipped setup with no scored review, "Run your first review" is the primary button and opens the guide's first-review step; "Open Post Reviews" stays as the secondary button.
- Decision (owner, 2026-12-21): the first-review step shows done as soon as any scored review exists on the site, wherever it ran. Only a site with no scored review shows it as skipped.
- Decision (owner, 2026-12-21): the skip is stored as its own key in `postquality_setup_progress`, beside `complete`, so the step can show "skipped" and a later scored review can mark it done. The plan picks the key's name; the option gains a key, no schema change.
- Decision (owner, 2026-12-21): risk medium. Completion is read by the welcome notice and by the guide's reopening step and last screen; a wrong reading shows a finished setup as open, or the reverse. Revertible, no data lost.
- Collision: story 171 changes the same step's picker (`first-review.js`). This story changes the guide's actions and completion (`index.js`, the setup route). No order between them; whichever builds second rebases.
- Scope of the checks: the owner's walk (criterion 9) covers the guided path. The by-hand path and the Free build's shorter step list are the builder's to show in the guide's tests.
- For the build's `docs/user-paths.md` edit: A5's Signal counts activations that reach a first result; say there that a skipped setup is complete without one.
- hitl: the owner walks it on a fresh Local site and merges.
- Filed 2026-12-21 at the owner's word, during the dbi services blog setup. Refined 2026-12-21: checked against the code and validated by agents outside the conversation, approved by the owner.
