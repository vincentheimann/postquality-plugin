---
id: 180
type: story
title: "Skipping the first review is announced to screen readers"
parent: none
covers: []
after: []
assignee: ""
refined: true
hitl: true
risk: low
estimate: ""
---

# Skipping the first review is announced to screen readers

## Description

When the owner presses Skip on the first-review step of the setup guide, the step changes on screen, but a screen-reader user hears nothing at the moment of the click. After this story, pressing Skip is announced as it happens, with the same words the reopened step shows: that the first review was skipped and can run any time. The announcement uses the way WordPress itself announces notices. The agent builds and tests it. The owner does one step: they listen once, with NVDA or Narrator, in the open setup guide during the next Local walk, to confirm the dialog lets the announcement through (hitl).

## Acceptance Criteria

1. **Skipping is announced**
   **Given** the first-review step of the setup guide, with a screen reader running
   **When** the owner presses Skip
   **Then** the screen reader announces the text "Skipped — run the first review any time, here or from the n8n Workflow page.", politely, without the owner moving focus to find it
2. **Once per skip**
   **Given** the owner pressed Skip
   **When** the step changes and the page redraws
   **Then** the text is announced once, not again on the redraw or on a later change of the setup state
3. **Nothing is announced when the skip could not be saved**
   **Given** the owner presses Skip and the save fails
   **When** the guide shows its error
   **Then** nothing says the first review was skipped
4. **Nothing is announced at other times**
   **Given** a skipped first review
   **When** the owner reopens the skipped step, or later runs the first review
   **Then** nothing is announced for the skip
5. **Nothing else changes**
   **Given** the setup guide
   **When** the owner skips
   **Then** the step list, the reopened step's status line and the setup state are as they are after story 172

## References

- parent — none
- found by — `_bmad-output/backlog/story-the-first-review-can-be-skipped-in-the-setup-guide-plan.md`, Review Triage Log, finding 3 (rejected there)
- story — `_bmad-output/backlog/story-the-first-review-can-be-skipped-in-the-setup-guide.md` (story 172)
- copy rules — `docs/brand.md` (the announced text is story 172's owner-approved line)

## Notes

- Fact (`main` at d7821ab, 2026-12-22, read by an agent): on Skip the setup guide saves the skipped state and moves to the next step. The step list then reads "Run your first review (skipped)", and the reopened step shows "Skipped — run the first review any time, here or from the n8n Workflow page." (owner-approved wording, story 172). Both strings are in `src/setup/index.js` (the list's "(skipped)" at ~L476–480, the status line at ~L690–697). That line sits in a status paragraph that is not on the page at the moment of the click, so nothing is announced.
- Fact (same read): the plugin has no shared helper for announcements. The notices it already shows (snackbars) announce themselves through WordPress's own `speak()` (`@wordpress/a11y`, script handle `wp-a11y`, served by WordPress core well before 6.6).
- Fact (same read): importing it adds no line to `package.json` and nothing to the plugin zip. Like `api-fetch`, `components`, `element` and `url`, it resolves to the script WordPress serves, and the page's script dependencies are read from the build's asset file. The lint rules already allow it, and tests mock it like the other WordPress packages.
- Decision (owner's standing go, 2026-12-22; the session took the recommended option): the announcement uses WordPress's own `speak()`. It is not a new dependency in the sense the old open question feared: nothing is declared and nothing is shipped. Rejected: a live region of the story's own inside the dialog (more markup, and a risk of a double announcement with the step change). That live region is the fallback if the owner's listen shows the dialog keeps the announcement from being heard.
- Decision (owner's standing go, 2026-12-22; the session took the recommended option): the announced text is exactly the reopened step's line, announced politely, once.
- Decision (owner's standing go, 2026-12-22; the session took the recommended option): `hitl: true` stays, for one step only: the owner's listen with NVDA or Narrator in the open setup guide during the next Local walk.
- How an agent verifies it: a test asserts that the announcement is called with the text on a saved skip, and is not called when the save fails, when a skipped step is reopened, or when the first review is run later.
- What stays the owner's: the listen.
- Open question: whether the open dialog lets the announcement through to a screen reader. The owner's listen answers it; if it does not, the live region above is built instead.
- Assumption: risk low. A small addition to one screen, reverted cleanly.
- Refined 2026-12-22: code read on main at d7821ab; decisions taken under the owner's standing go. Overturn any in the PR.
