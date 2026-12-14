---
id: 167
type: story
title: "The Start over dialog reads at a glance, and nothing in n8n is removed unless the user asks"
parent: none
covers: []
after: []
assignee: ""
refined: false
hitl: false
risk: low
estimate: ""
---

# The Start over dialog reads at a glance, and nothing in n8n is removed unless the user asks

## Description

The owner finds the Start over dialog on the n8n Workflow page "very unfriendly" (2026-12-10). Its body is one sentence of about fifty words. The box that also removes the workflow and its credentials in n8n comes ticked for a setup the wizard made. The checkbox sits tight against the buttons. When this is done, the dialog says in a few lines what Start over removes and what stays, and it removes something in n8n only when the user chooses to. What Start over does on the site and in n8n does not change. The layout and copy come from the UX update in References.

## Acceptance Criteria

To be written from the approved UX update before this story is refined (a standalone story carries numbered criteria).

## Boundaries

- Must not change: what Start over clears on the site (the setup map, the webhook URL, the last test, the setup guide's progress), that the n8n API key stays, the removal order in n8n, the leftovers record, and the cases where no removal is offered (another instance, no passing key).

## References

- design — `_bmad-output/initiative-post-quality-manager/ux-n8n-workflow-page/EXPERIENCE.md`, section Start over dialog (update run of 2026-12-14)
- origin — story 71 (`_bmad-output/backlog/story-n8n-setup-map-start-over.md`), its plan's decision D2
- related — bug 143 (the reply shown as the page's outcome line), bug 144 (Start over clears the setup guide's progress)

## Notes

- Decision (owner, 2026-12-10): the dialog is "very unfriendly": the n8n box comes pre-ticked for a wizard-made setup, a long sentence, a cramped checkbox and buttons. Review it with bmad-ux first.
- Story 71's plan set the ticked default for a wizard-made setup (D2) as a planner's decision "owner to confirm at the checkpoint"; no owner decision on the default or the copy is recorded.
- Assumption: the n8n box starts unticked in every case, since removing objects in n8n cannot be undone from the plugin. To confirm in the UX update.
- Open question: whether the dialog names the n8n objects it would remove (workflow and credential names) or speaks of them in general.
