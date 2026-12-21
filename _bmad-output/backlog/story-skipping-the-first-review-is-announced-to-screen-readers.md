---
id: 180
type: story
title: "Skipping the first review is announced to screen readers"
parent: none
covers: []
after: []
assignee: ""
refined: false
hitl: true
risk: low
estimate: ""
---

# Skipping the first review is announced to screen readers

## Description

When the owner presses Skip on the first-review step of the setup guide, the step changes on screen, but a screen-reader user hears nothing at the moment of the click. After this story, pressing Skip is announced as it happens, with the text that the first review was skipped and can run later. A person who needs the owner's decision to add a dependency must settle it first (hitl).

## Acceptance Criteria

1. **Skipping is announced**
   **Given** the first-review step of the setup guide, with a screen reader running
   **When** the owner presses Skip
   **Then** the screen reader announces that the first review was skipped, without the owner moving focus to find the message
2. **Nothing else changes**
   **Given** the setup guide
   **When** the owner skips
   **Then** the step list, the reopened step's status line and the setup state are as they are after story 172

## References

- parent — none
- found by — `_bmad-output/backlog/story-the-first-review-can-be-skipped-in-the-setup-guide-plan.md`, Review Triage Log, finding 3 (rejected there)
- story — `_bmad-output/backlog/story-the-first-review-can-be-skipped-in-the-setup-guide.md` (story 172)

## Notes

- Fact (story 172's plan, 2026-12-21): the skipped state is text in the step list button's name and in the reopened step's status line. Nothing announces it at the click. `@wordpress/a11y` is not in the repo's `package.json`, and a live announcement needs it or an equivalent.
- Open question (for the owner): may the repo add `@wordpress/a11y` as a dependency? It is a new dependency, which is the owner's decision. If not, the other way is a live region of the story's own; the builder proposes it, and the owner chooses.
- Assumption: risk low. A small addition to one screen, reverted cleanly.
- hitl (owner): decide the dependency before the build starts.
