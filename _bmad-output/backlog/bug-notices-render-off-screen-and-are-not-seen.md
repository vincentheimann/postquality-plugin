---
id: 183
type: bug
title: "Notices render off screen, so a run's confirmation and outcome are not seen"
parent: none
covers: []
after: []
assignee: ""
refined: true
hitl: false
risk: low
severity: P2
estimate: ""
---

# Notices render off screen, so a run's confirmation and outcome are not seen

## Description

The short notices PostQuality shows in a corner of the page ("Review requested", the outcome of a run, a failure, Insert into Post's confirmation) are in the page and are read out to screen readers, but they are not visible: they start at the window's bottom-right corner and extend beyond it. A blogger sees nothing after clicking, and learns the result only from the table or Details. This is also the cause of bug 142's symptom 6 (Insert into Post showed no visible confirmation).

## Reproduction

1. On Post Reviews, have a post with a review result and a newer review in progress (a row reading Processing). Window 1400 × 1000.
2. Let the review finish (its result is stored), without reloading the page.
3. Actual: within about a second the page holds the notice "Review complete — score 72, Needs revision.", but nothing appears. Measured in a headless Edge on WordPress 7.2: the notice starts at x 1382, y 998, is 94 px wide and 133 px tall in a 1400 × 1000 window, so it lies wholly outside the window. At 1366 × 768 the same: x 1348, y 766, 94 × 133, wholly outside. The screenshot shows no notice.
4. Expected: the notice is fully visible in the bottom-right corner of the window, for about five seconds.

## Cause Hypothesis

The notice list sits in a fixed box anchored to the window's bottom-right corner. WordPress's own stylesheet makes the list itself absolutely positioned at full width, so the fixed box has no size (measured 0 × 0) and the list is laid out from the box's top-left corner, which is 18 px from the window's right and bottom edges. The list's own rule is in `wp-includes/css/dist/components/style.min.css` (`.components-snackbar-list`). Since which WordPress release: not established. The plugin's stylesheet widens and caps the list but does not take it out of that absolute positioning.

## Acceptance Criteria

1. **A notice is fully inside the window**
   **Given** a notice is shown on Post Reviews or the Dashboard
   **When** the window is 1366 × 768 or larger
   **Then** the whole notice is inside the window, in its bottom-right corner, with a margin to the edges
2. **Several notices stack inside the window**
   **Given** two notices are shown at once
   **When** the page is looked at
   **Then** both are fully inside the window and do not overlap
3. **Nothing else changes**
   **Given** the fix is in place
   **When** a notice appears and disappears
   **Then** nothing else on the page moves or is covered after it is gone, the notice looks as before, and the announcement to screen readers is unchanged
4. **The condition is proved in a browser**
   **Given** the unit tests run in jsdom, which has no layout
   **When** the fix is checked
   **Then** the proof is the measured position of the notice in a browser at two window sizes, recorded in the plan; the existing tests stay green
5. **Or: no change is needed, with proof**
   **Given** the reproduction
   **When** it is run on the current code
   **Then** the notice is inside the window, with the measurement recorded in Notes — this supersedes 1 to 4

## Boundaries

- Must not change: the notices' text, colours, five-second life, click to dismiss, and their announcement through the page's live region.

## References

- bug 142 — symptom 6, the owner's report of 2026-11-23 (Insert into Post showed no visible confirmation)
- found by — the 2026-12-22 Local walk of bug 142 (WordPress 7.2, headless Edge)

## Notes

- Fact (measured 2026-12-22, main at dadcc71, Free build, WordPress 7.2, headless Edge): the page's notice box is `position: fixed` with right and bottom 18 px and measures 0 × 0 at (window width − 18, window height − 18); the list inside it is `position: absolute; top: 0; left: 0` (computed), 94 px wide (`width: auto` on an absolute box) and 149 px tall. WordPress's rule: `.components-snackbar-list { position: absolute; width: 100%; ... }`.
- Fact: two screens mount the notices, Post Reviews (`src/post-reviews-table.js`) and the Dashboard (`src/dashboard.js`), both with `<Toasts>` from `src/kit/toasts.js` and its one rule set in `src/kit/style.css` (`.pqm-toasts`); Insert into Post's confirmation is a Post Reviews notice. The post editor's meta box mounts none.
- Assumption: severity P2, risk low. The result is still readable in the table and Details.
