---
title: 'Notices render off screen, so a run\'s confirmation and outcome are not seen'
type: 'bugfix'
ticket: 183
created: '2026-12-22'
status: 'built'
baseline_revision: 'dadcc71a7e74f1c8b85ec2bf7066ee58ce35bd8e'
route: 'oneshot'
route_source: 'auto'
review: 'quick'
review_source: 'pinned'
lenses_ran: ['quick']
review_loop_iteration: 0
context:
  - '{project-root}/_bmad-output/backlog/bug-notices-render-off-screen-and-are-not-seen.md'
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** The notices on Post Reviews and the Dashboard are in the page but wholly outside the window: WordPress\'s snackbar list is absolutely positioned, so the page\'s fixed corner box has no size and the list hangs off the window\'s bottom-right corner.

**Approach:** In the kit stylesheet, put the list back in the corner box\'s flow (not absolutely positioned) so the box takes its size and stays anchored 18 px from the window\'s right and bottom edges. Nothing else changes: no restyling, no script change.

</frozen-after-approval>

## Implementation Notes

- Oneshot: 1 stylesheet, 1 declaration and a comment (about 5 lines); no script, REST, schema or template change.
- Built by the session from the Local walk of 2026-12-22 (showcase, WordPress 7.2, Free build, headless Edge with its own profile); the diagnosis and the fix are one walk.
- Cause, read from the page\'s computed styles: `wp-includes/css/dist/components/style.min.css` has `.components-snackbar-list { box-sizing: border-box; pointer-events: none; position: absolute; width: 100%; z-index: 100000 }`. Before: `.pqm-toasts` measured 0 × 0 at the window corner minus 18 px; the list was `position: absolute; top: 0; left: 0`, 94 × 149. Since which WordPress release: not established (`@wordpress/components` is a core-served external, not in `node_modules`).
- Fix: `src/kit/style.css`, `.pqm-toasts .components-snackbar-list { position: static; … }`. The z-index stays on `.pqm-toasts`. `src/kit/style.css` is RTL-processed at build (`style-index-rtl.css`): the box\'s `right: 18px` becomes `left: 18px` there as before; `position: static` is direction-neutral, so RTL is no worse (not walked in an RTL site).
- Measured in the browser (jsdom has no layout, so no unit test can prove it), `getBoundingClientRect()` of the snackbar, "Review complete — score 72, Needs revision.":
  - Before, 1400 × 1000: x 1382, y 998, 94 × 133 (right 1476, bottom 1131): outside. Before, 1366 × 768: x 1348, y 766, 94 × 133 (right 1442, bottom 899): outside.
  - After, 1400 × 1000: box fixed at x 1083, y 924, 299 × 58; snackbar x 1083, y 940, 299 × 42 (right 1382, bottom 982): 18 px from the right and bottom edges, inside. After, 1366 × 768: snackbar x 1049, y 708, 299 × 42 (right 1348, bottom 750): inside.
  - After, two notices at 1400 × 1000: snackbars y 882–924 and y 940–982, both x 1083–1382: inside, 16 px apart, no overlap.
  - Screenshots in `walk-2026-12-22/` (outside the repository): `40-notice-before-fix.png` (no notice visible), `41-notice-after-fix-1400.png`, `42-notice-after-fix-1366.png`, `43-two-notices.png`, each looked at.
- Dashboard: loaded once after the fix, no console error and nothing in `debug.log` from the plugin; its notice uses the same `<Toasts>` and rule set, not triggered there (Post Reviews only).
- Release notes: one line in `docs/release-notes/unreleased.md` (existing sites meet notices appearing that did not before). Memory: no `memory/*.md` line describes the toast position; none corrected.
- Skipped: a unit test for the position — jsdom has no layout; the browser measurement above is the proof (criterion 4).

## Plan Change Log

## Review Triage Log

Quick lens (Opus), 2026-12-22. Four findings.

- medium, patch: once the list takes part in the wrapper's flow, the wrapper has a size and would catch clicks in the gaps around a notice. The wrapper now lets clicks through (`pointer-events: none`); WordPress's own rule gives each snackbar `pointer-events: auto` (read in the showcase's `wp-includes/css/dist/components/style.min.css`). Read from the built stylesheet and core's rule, not walked again in a browser.
- low, recorded: criterion 1 was measured on Post Reviews only. The Dashboard mounts the same list with the same rules and loaded without a console error; a notice was not triggered there.
- low, patch: the check results were not recorded. After the patches: `npm run lint:js` clean, `npm run test:unit` 15 suites and 339 tests, `npm run build` compiled; the built LTR and RTL stylesheets carry the rule.
- low, patch: the release note said "visible again", which claims they once were; since when WordPress's rule holds is not established. Reworded to what was measured.

Built from the workspace root with the workflow rendered by hand: a Sonnet agent reproduced, filed and fixed; an Opus quick lens reviewed; the session patched and checked (owner rule 2026-12-07). Found by bug 142's Local walk; filed and built under the owner's default of 2026-12-22 (take the recommended option).

## Verification

**Commands:**
- `npm run lint:js` -- expected: no errors
- `npm run test:unit` -- expected: all green
- `npm run build` -- expected: compiles

**Manual checks (if no CLI):**
- Post Reviews at 1366 × 768 with a notice shown: the notice is fully inside the window, bottom-right, 18 px from the edges; two notices stack without overlap.
