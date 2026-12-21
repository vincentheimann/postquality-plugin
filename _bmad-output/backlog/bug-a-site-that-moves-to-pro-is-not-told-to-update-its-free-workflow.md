---
id: 177
type: bug
title: "A site that moves to Pro is not told to update its Free workflow"
parent: none
covers: []
after: []
assignee: ""
refined: true
hitl: true
risk: medium
severity: P2
estimate: ""
---

# A site that moves to Pro is not told to update its Free workflow

## Description

An owner sets PostQuality up on the Free build, then moves to Pro. The Sources, SEO, Audit and Rewrite buttons appear at once in Post Reviews. The workflow in n8n is still the Free one, which has no step for those commands, so they fail until the workflow is updated. The plugin knows this and offers "Update workflow", but only on the n8n Workflow page. Nothing on the Dashboard, in Post Reviews or after the license activation says so. The owner learns it by opening the n8n Workflow page by chance, or from a failed run.

## Reproduction

1. Install the Free build, set up the workflow through the guide (the Free template lands in n8n), and run a first review.
2. Install the Pro build and activate a license.
3. Open the Dashboard, then Post Reviews. Do not open the n8n Workflow page.

Actual: no notice says the workflow needs an update. The paid commands are offered. Only the n8n Workflow page says "Your workflow is the Free variant: it lacks the Sources, SEO, Audit and Rewrite branches." with Update workflow.

Expected: after the move to Pro, the owner is told, where they work, that the workflow must be updated before the paid commands can run, with the way to do it.

4. (Not run.) Trigger Sources on a post.

Expected from the code: the Free workflow answers an error ("Unknown command: sources", or "This workflow has no step for the "sources" command."); what the row shows is to be confirmed.

## Cause Hypothesis

The Free-variant state exists only as a state of the n8n Workflow page. `welcome_state()` maps it to "set up" so the first-run notice stays quiet (bug 144, deliberate), and the Dashboard's `setup_attention` is false for it. No license hook re-reads the workflow's variant, clears the stored report or posts a notice: the license hooks only record a lapse. The paid commands join the command list as soon as the premium code runs with a license, whatever the workflow's variant. Confirmed by reading the code and by the owner's account (Pro build installed; the Update workflow button seen only on the n8n Workflow page); not reproduced on a site.

## Acceptance Criteria

1. **The owner is told after the move to Pro**
   **Given** a site on the Pro build with a license, whose workflow is known to be the Free one
   **When** a user who may manage the settings opens the Dashboard or Post Reviews
   **Then** a notice says that the workflow must be updated before the Sources, SEO, Audit and Rewrite commands can run, and leads to the n8n Workflow page's action for that site: Update workflow, the n8n API key when the key is missing, or the re-import steps on a site set up by hand
2. **The paid commands are held until the workflow can run them**
   **Given** the same site
   **When** a user whose role may run a paid command looks at one in Post Reviews
   **Then** the command shows but cannot be run, and says why in its own words: the workflow must be updated first. It does not use the upgrade-to-Pro wording, and a user who may not manage the settings is told to ask an administrator
   **And** a paid command that is sent anyway is refused by the site with the same reason, sends nothing to n8n and uses no quota; a role that may not run it is refused for its role first, as today
   **And** a scheduled run of a paid command is skipped while the workflow is known to be the Free one, and inserting an already stored Sources result into a post still works
3. **The move to Pro checks the workflow once**
   **Given** a site set up on the Free build, with a saved production URL and no stored answer saying which workflow it has
   **When** the site becomes a licensed Pro site
   **Then** the site checks once which workflow answers, with the test ping that calls no AI, so criteria 1 and 2 hold without a manual test or a failed run
   **And** the check is not repeated on later page loads, it does not delay or break the license's activation, and a check that gets no answer changes nothing the owner sees today
   **And** a site that already knows its workflow is the Free one needs no check: criteria 1 and 2 hold at once
4. **An unknown workflow holds nothing**
   **Given** a Pro site whose workflow's kind is not known (never checked, or the check got no answer)
   **When** the owner opens the pages
   **Then** no such notice shows and the paid commands can be run, as today
5. **Everything clears once the workflow is the Pro one**
   **Given** the site of criterion 1
   **When** the workflow is updated or re-imported
   **Then** the notice is gone and the paid commands can be run, without waiting for another check
   **And** a site whose workflow was set up on the Pro build never sees the notice
6. **Shown on Local**
   **Given** a Local site the agent set up on the Free build, then moved to the Pro build with a license, never opening the n8n Workflow page
   **When** the owner opens the Dashboard and Post Reviews, tries a paid command, follows the notice, updates the workflow and comes back
   **Then** they see criteria 1, 2 and 5 in that order, and a paid command then runs
7. **Tests cover the condition found and fixed**
   **Given** the fix
   **When** the tests run
   **Then** a test fails on the defect and passes on the fix, for the notice, the held commands, the refusal of a paid command that is sent anyway, the skipped scheduled run, and the one check at the move
8. **Or: no change is needed, with proof**
   **Given** the reproduction
   **When** it is run on the current build
   **Then** proof that the owner is told supersedes criteria 1 to 7

## Boundaries

- Must not change: the n8n Workflow page's own states and actions; the Free build, where none of this shows.
- Must not change: bug 144's rules. The Free workflow alone still does not read as "set up the workflow first", and the Dashboard still shows at most one first-run message; the new notice is for a site that is set up.
- Must not change: what a plan-locked command means and says ("Available with Pro"), and that a role hides a command before anything else applies.
- Must not change: the review and takeaways commands, which the Free workflow runs; they stay available throughout.
- Out of scope: a Pro workflow on a Free build; a license that lapses; updating the workflow without the owner's click.
- Owner only: the Local walk, the merge.

## References

- parent — none
- prior fix — `_bmad-output/backlog/bug-the-setup-guide-and-first-run-notices-disagree-with-what-is.md` (bug 144: it made the Free variant read as set up for the welcome notice, and allows one first-run message on the Dashboard)
- prior fix — `_bmad-output/backlog/bug-update-workflow-fails-after-free-to-pro.md` (bug 113: the Free → Pro → Update workflow walk, done 2026-11-05, so the update itself is proven)
- neighbour — `_bmad-output/backlog/story-freemius-notice-matches-what-the-site-needs.md` (story 65: the license notice on a move from Free to Pro; it does not cover the workflow)
- neighbour — `_bmad-output/backlog/story-in-plugin-nudges-free-to-pro.md` (story 61, upgrade moments; it does not mention the workflow)
- records — `memory/llm-options-architecture.md` (the template variant, `workflow_variant: 'free'`), `memory/freemium-and-roles.md` (two builds, licensing, the gate: a role hides, a plan locks)
- copy rules — `docs/brand.md`

## Notes

- Fact (`main`, 2026-12-21, read by an agent): on the Pro build, `workflow_page_state()` in `postquality/admin/class-pqm-admin.php` (L1546–L1581) reports `needs-attention` with problem `free` when the stored report's variant is `free`; the page shows the Free-variant sentence (L1693) and Update workflow, Enter your n8n API key or Re-import the workflow, by how the site was set up. `welcome_state()` (L140–L142) maps that state to `set-up`. `postquality.php` (L145–L147) hooks the license's activation, change and deactivation only to record or forget a lapse. The paid commands are added to the registry in `class-pqm-features.php` (L108–L130) when the premium code runs.
- Fact (same read): the variant is learned only from a ping (Test the connection, or a setup, update or rotation) and from a command's callback, and stored in `postquality_workflow_version_seen`. With no stored report, the page cannot know the variant, so a site that never tested since its setup shows nothing even there.
- Fact (same read): the Free template refuses a command it does not know in its Parse Input step and routes it to its Error Fallback; the callback carries an error and `workflow_variant: free`. What Post Reviews shows for it was not traced end to end.
- Fact (owner, 2026-12-21, on a production blog): "I updated to Pro and the Update workflow button was seen when navigating on the n8n Workflow page only."
- Decision (owner, 2026-12-21): the owner is told by a notice on the Dashboard and Post Reviews, and the paid commands are held until the workflow can run them: shown, not runnable, saying why. An action known to fail is not offered.
- Decision (owner, 2026-12-21): the move to Pro checks the workflow once by itself, with the test ping that calls no AI, so the Free workflow is known without a manual test or a failed run.
- Decision (owner, 2026-12-21): on a site set up by hand, the notice leads to the re-import steps the n8n Workflow page already has.
- Decision (owner, 2026-12-21): bug 144's decision stays. The Free workflow alone never reads as "set up the workflow first".
- Decision (owner, 2026-12-21): severity P2 (the paid commands fail until the workflow is updated; the workaround exists once the owner finds the page), risk medium (notices and the command list are shared code, and bug 144 shows how easily first-run notices contradict each other).
- Decision (owner, 2026-12-21): the agent prepares the Free-to-Pro state on Local; the owner walks it and merges.
- Fact (`main`, 2026-12-21, read by the validating agent): a paid command can be started from Post Reviews' detail panel, the trigger route, and the schedule when its command is a paid one. The bulk bar, the post editor's box, the Dashboard's queue and the setup run Review only. The gate knows two reasons today, role (hidden) and plan (locked, with the upgrade wording); a licensed site held for its workflow is a third reason with its own wording. The stored answer about the workflow is cleared by Update workflow, a URL change and a template download, and stays empty while n8n is still switching after an update.
- Decision (owner, 2026-12-21, proposed by the agent): a scheduled run of a paid command is skipped while the workflow is known Free; inserting a stored Sources result is not held, since it calls no workflow; right after Update workflow the hold is released even if n8n needs a few seconds to switch, because the workflow's kind is then unknown and an unknown workflow holds nothing (criterion 4).
- For the plan: the new reason is paid code and sits in the premium-only blocks, so the Free build carries none of it. The one check needs a record that it ran; a new stored option is the owner's to allow at the plan checkpoint. The plan names the one place that owns the notice (the page's data or the admin notice), and traces what a failed paid run shows today.
- Filed 2026-12-21 at the owner's report during the dbi services blog setup: "When I switch to the Pro license, I haven't been asked to update the n8n workflow to use the Pro one." Refined 2026-12-21: cause confirmed in the code and by the owner's account, validated by an agent outside the conversation, approved by the owner.
