---
id: 167
type: story
title: "The Start over dialog reads at a glance, and nothing in n8n is removed unless the user asks"
parent: none
covers: []
after: []
assignee: ""
refined: true
hitl: false
risk: low
estimate: ""
---

# The Start over dialog reads at a glance, and nothing in n8n is removed unless the user asks

## Description

The owner finds the Start over dialog on the n8n Workflow page "very unfriendly" (2026-12-10). Its body is one sentence of about fifty words. The box that also removes the workflow and its credentials in n8n comes ticked for a setup the wizard made. The checkbox sits tight against the buttons. When this is done, the dialog says in a few lines what Start over removes and what stays, and it removes something in n8n only when the user chooses to. What Start over does on the site and in n8n does not change. The layout and copy come from the UX update in References.

## Acceptance Criteria

1. **Nothing in n8n is deleted unless the user asks**
   **Given** a setup for which the dialog offers to delete the n8n objects, made by the wizard or adopted
   **When** the dialog opens
   **Then** the box is unticked
   **And** confirming without ticking it leaves the workflow and its credentials in n8n
2. **The body says what goes and what stays, in two short sentences**
   **Given** any variant of the dialog
   **When** it opens
   **Then** its title and body read as the design's Copy table gives them: the site forgets the workflow, the webhook URL and the setup guide's progress, and the n8n API key stays
3. **The deletion offer names the instance and its consequence**
   **Given** a setup for which the deletion is offered
   **When** the dialog opens
   **Then** the box's label names the connected n8n host, and the line under it says n8n cannot restore the objects
   **And** for an adopted setup that line also says they were made by hand in n8n, and no separate warning notice shows
4. **The confirm button states the consequence**
   **Given** the dialog with the deletion offered
   **When** the user ticks or unticks the box
   **Then** the confirm button reads "Start over" as a plain primary button while unticked, and "Start over and delete in n8n" as a destructive button while ticked, and nothing else in the dialog moves
5. **Without a removal offer, one line says where the objects stay**
   **Given** a setup whose n8n API key does not pass, or whose setup was made on another n8n instance
   **When** the dialog opens
   **Then** it shows no box, and one line says the workflow and credentials stay on the setup's host; for another instance, the line adds that the plugin is not connected to it
6. **The dialog has room and works from the keyboard**
   **Given** any variant of the dialog
   **When** it opens
   **Then** it is medium width, and its buttons sit right-aligned, Cancel before the confirm button, set apart from the last line by the page's section gap
   **And** focus starts on the box, or on Cancel when there is no box; Enter alone never confirms; Cancel, the close button and Escape send nothing and return focus to Start over
7. **Tests cover the new default and copy**
   **Given** the JS unit tests
   **When** they run
   **Then** tests that fail on today's dialog cover the unticked default in both offered variants, the confirm label for each box state and the line of each variant without a box

## Boundaries

- Must not change: what Start over clears on the site (the setup map, the webhook URL, the last test, the setup guide's progress), that the n8n API key stays, the removal order in n8n, the leftovers record, and the cases where no removal is offered (another instance, no passing key).

## References

- design — `_bmad-output/initiative-post-quality-manager/ux-n8n-workflow-page/EXPERIENCE.md`, section Start over dialog (update run of 2026-12-14)
- origin — story 71 (`_bmad-output/backlog/story-n8n-setup-map-start-over.md`), its plan's decision D2
- related — bug 143 (the reply shown as the page's outcome line), bug 144 (Start over clears the setup guide's progress)

## Notes

- Decision (owner, 2026-12-10): the dialog is "very unfriendly": the n8n box comes pre-ticked for a wizard-made setup, a long sentence, a cramped checkbox and buttons. Review it with bmad-ux first.
- Story 71's plan set the ticked default for a wizard-made setup (D2) as a planner's decision "owner to confirm at the checkpoint"; no owner decision on the default or the copy is recorded.
- Decision (owner, 2026-12-14): the n8n box starts unticked in every case; it replaces story 71's D2.
- Decision (owner delegated to best practice, 2026-12-14): the dialog names the n8n instance, not the objects; the setup map stores ids only and the names may have changed in n8n.
- Decision (owner, 2026-12-14, "approved, go ahead"): the UX section as drafted, with its four former assumptions: the confirm label and colour follow the box, initial focus on the first content element, Cancel tertiary and right-aligned before the confirm button, the adopted warning becomes the box's help line.
- The unticked default is a change existing sites meet without being told: the build adds its line to the unreleased release notes.
- Out of scope: the Update workflow dialog (story 76, "Replace the workflow?") keeps its layout; aligning it with this one is a separate ticket if wanted.
