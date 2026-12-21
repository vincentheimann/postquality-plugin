---
id: 177
type: bug
title: "A site that moves to Pro is not told to update its Free workflow"
parent: none
covers: []
after: []
assignee: ""
refined: false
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
   **When** the owner opens the Dashboard or Post Reviews
   **Then** they are told that the workflow must be updated before the paid commands can run, with a way to do it from there
2. **Nothing is said once the workflow is the Pro one**
   **Given** the same site after Update workflow, or a site whose workflow was set up on the Pro build
   **When** the owner opens those pages
   **Then** no such message shows
3. **A paid command on a Free workflow says what to do**
   **Given** a Pro site whose workflow is still the Free one
   **When** the owner triggers a paid command
   **Then** what they see names the cause and the fix (update the workflow), not only an unknown-command error
4. **First-run notices stay as bug 144 left them**
   **Given** a site in any of bug 144's cases
   **When** its notices show
   **Then** they read as today; the Free variant alone still does not read as "set up the workflow first"
5. **Tests cover the condition found and fixed**
   **Given** the fix
   **When** the tests run
   **Then** a test fails on the defect and passes on the fix, for the message and for the paid command on a Free workflow
6. **Or: no change is needed, with proof**
   **Given** the reproduction
   **When** it is run on the current build
   **Then** proof that the owner is told supersedes criteria 1 to 5

## References

- parent — none
- prior fix — `_bmad-output/backlog/` bug 144, "The setup guide and first-run notices disagree with what is set up" (it made the Free variant read as set up for the welcome notice)
- prior fix — `_bmad-output/backlog/` bug 113, "Update workflow fails on a Pro site whose workflow was set up on the Free build" (the Free → Pro → Update workflow walk)
- neighbour — `_bmad-output/backlog/story-in-plugin-nudges-free-to-pro.md` (story 61, upgrade moments; it does not mention the workflow)
- records — `memory/llm-options-architecture.md` (the template variant, `workflow_variant: 'free'`), `memory/freemium-and-roles.md` (two builds, licensing)
- copy rules — `docs/brand.md`

## Notes

- Fact (`main`, 2026-12-21, read by an agent): on the Pro build, `workflow_page_state()` in `postquality/admin/class-pqm-admin.php` (L1546–L1581) reports `needs-attention` with problem `free` when the stored report's variant is `free`; the page shows the Free-variant sentence (L1693) and Update workflow, Enter your n8n API key or Re-import the workflow, by how the site was set up. `welcome_state()` (L140–L142) maps that state to `set-up`. `postquality.php` (L145–L147) hooks the license's activation, change and deactivation only to record or forget a lapse. The paid commands are added to the registry in `class-pqm-features.php` (L108–L130) when the premium code runs.
- Fact (same read): the variant is learned only from a ping (Test the connection, or a setup, update or rotation) and from a command's callback, and stored in `postquality_workflow_version_seen`. With no stored report, the page cannot know the variant, so a site that never tested since its setup shows nothing even there.
- Fact (same read): the Free template refuses a command it does not know in its Parse Input step and routes it to its Error Fallback; the callback carries an error and `workflow_variant: free`. What Post Reviews shows for it was not traced end to end.
- Fact (owner, 2026-12-21, on a production blog): "I updated to Pro and the Update workflow button was seen when navigating on the n8n Workflow page only."
- Open question: where and how is the owner told: a notice on the plugin's pages, a line beside the paid buttons, a step after the license activation, or the paid buttons held back until the workflow is the Pro one? The owner decides at refinement; bug 144's decision stays.
- Open question: should the move to Pro re-check the workflow by itself (a ping), so the variant is known without a test or a failed run?
- Open question: a site set up by hand has no one-click update; what does the message offer there? Default: the link to the re-import steps the page already has.
- Assumption: severity P2. The paid commands fail until the workflow is updated; the workaround exists once the owner finds the page. Risk medium: notices and the command list are shared code, and bug 144 shows how easily first-run notices contradict each other.
- Assumption: `hitl: true`, a walk from a Free setup to Pro on Local.
- Filed 2026-12-21 at the owner's report during the dbi services blog setup: "When I switch to the Pro license, I haven't been asked to update the n8n workflow to use the Pro one."
