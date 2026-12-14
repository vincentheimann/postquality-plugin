---
title: 'The Start over dialog reads at a glance, and nothing in n8n is removed unless the user asks'
type: 'feature'
ticket: 167
created: '2026-12-14'
status: 'built'
route: 'full'
route_source: 'auto'
review: 'quick'
review_source: 'pinned'
lenses_ran: ['quick']
review_loop_iteration: 0
baseline_revision: 'a6aa8720c234eef24e101248766830fe616dfab0'
context:
  - '{project-root}/_bmad-output/backlog/story-start-over-dialog-reads-at-a-glance.md'
  - '{project-root}/_bmad-output/initiative-post-quality-manager/ux-n8n-workflow-page/EXPERIENCE.md'
  - '{project-root}/docs/brand.md'
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** The Start over dialog on the n8n Workflow page is hard to read and risky: one ~50-word sentence, the "remove in n8n" box ticked by default for a wizard-made setup, a warning notice for an adopted one, and the checkbox jammed against left-aligned buttons.

**Approach:** Rework only the dialog's rendering in the n8n connection island to the approved design (EXPERIENCE.md → Component Patterns → Start over dialog): its Copy table verbatim, the box unticked always, the adopted warning as the checkbox's help line, a medium Modal, right-aligned Cancel (tertiary) then a confirm button whose label and colour follow the box, focus rules, and spacing.

## Boundaries & Constraints

**Always:** the design section's Copy table verbatim, through `__()`/`sprintf` with domain `postquality` and translator comments for `%s`; `{host}` = the existing `mapHost` in all four variants (the setup map's host, as the "stay on" lines use today); `@wordpress/components` only (Modal `size="medium"`, `focusOnMount="firstContentElement"`, CheckboxControl `help`, Button `variant="tertiary"`); styles in `src/n8n-connection/style.css`, no inline style; the existing class names stay (`pqm-n8n-start-over`, `-modal`, `-confirm`, `-cancel`, `-stays`).

**Never:** no change to what Start over does (the `DELETE /n8n/setup` call and its `remove_from_n8n` = `canRemove && removeToo`, PHP, REST, options, the replies and outcome line, the refusal path and its `setFocusTo('closed')`); no change to when the box is offered (`canRemove`) or to the variant resolution; no change to the Update workflow dialog; no new dependency.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|--------------|---------------------------|----------------|
| A. Wizard-made | `canRemove`, `wizard_created` | Title, two body sentences, checkbox (label with host) unticked, help "n8n cannot restore them.", buttons Cancel · Start over (primary, not destructive) | — |
| B. Adopted | `canRemove`, not `wizard_created` | As A, help line (B); no warning Notice | — |
| A/B ticked | user ticks the box | confirm reads "Start over and delete in n8n", destructive; nothing else changes; confirm sends `remove_from_n8n: true` | untick → back to "Start over", not destructive |
| C. No working key | map same instance, not `connected` | no checkbox; Line (C); confirm "Start over"; sends `remove_from_n8n: false` | — |
| D. Another instance | `same_instance === false` | no checkbox; Line (D); sends `remove_from_n8n: false` | — |
| Cancel / close / Escape | any variant | nothing sent; dialog closes; focus on the Start over button | button gone → no focus call |
| Confirm busy | request in flight | confirm busy, both buttons disabled | refusal: as today |

</frozen-after-approval>

## Code Map

- `src/n8n-connection/index.js` -- state `startingOver`/`removeToo` L133-134; `canRemove` L428; `openStartOver` L429-432 (sets the ticked default: make it `false`); `cancelStartOver` L433 (add focus return); `startOver` L435-462 (unchanged); Start over Button L691-701 (add a ref); Modal L703-780 (title, body, CheckboxControl, adopted Notice L725-737 → `help`, stays-lines L739-755, action row L757-779 reorder). Reuse the Update dialog's focus pattern: `updateButtonRef` L137 and `cancelUpdate` L464-471 (`button && button.isConnected` → `focus()`); for Start over the trigger is a React Button (forwardRef), so `ref={ startOverButtonRef }`.
- `src/n8n-connection/style.css` -- `.pqm-n8n-connection-actions` L19-23 is unscoped and reaches the portaled Modal; `.pqm-n8n-connection …` scoped rules do not. Add `.pqm-n8n-start-over-modal .pqm-n8n-connection-actions { justify-content: flex-end; margin-top: 24px; }` and the paragraph/checkbox gaps (12px) the design names; check the Modal content's own margins.
- `tests/js/n8n-connection.test.js` -- mocks L20-75: CheckboxControl drops `help` (render it, e.g. `.mock-help`), Button swallows `isDestructive` (add `data-destructive`), Modal drops `size`/`focusOnMount` (add `data-size`, `data-focus-on-mount`). Start over tests L1134-1333: rewrite L1209-1218 (title, body, unticked), L1224-1232 (help instead of Notice), L1242-1244 and L1266-1268 (new lines), L1271-1296 (tick once, then confirm); L1314 refusal stays. Focus-return test pattern: L1389-1399.
- `docs/release-notes/unreleased.md` -- does not exist; create it with the heading `## Upgrading from an earlier version` (format of `4.1.0.md`) and one paragraph.
- No PHP strings, no `.pot` file in the plugin.

## Tasks & Acceptance

**Execution:**
- [ ] `src/n8n-connection/index.js` -- the dialog per the design: Copy table strings, unticked default, `help` lines for A and B (Notice removed), lines C and D, `size="medium"`, `focusOnMount="firstContentElement"`, action row Cancel (tertiary) then confirm (label and `isDestructive` follow `removeToo` when `canRemove`), Start over ref and focus return in `cancelStartOver` (used by `onRequestClose` too); update the file's story-71 comment where it states the default -- the approved design.
- [ ] `src/n8n-connection/style.css` -- the modal's spacing and right-aligned actions -- the cramped layout.
- [ ] `tests/js/n8n-connection.test.js` -- extend the mocks; rewrite the breaking Start over tests; add tests for: unticked in A and B, help lines, confirm label and destructive flag for each box state, button order (Cancel first), C and D lines, `remove_from_n8n` for unticked and ticked, focus on Start over after Cancel, `data-size="medium"` and `data-focus-on-mount="firstContentElement"` -- ticket AC 7.
- [ ] `docs/release-notes/unreleased.md` -- create; one paragraph: Start over's n8n box now starts unticked, for a wizard-made setup too; tick it to delete the workflow and its credentials in n8n as before. Nothing to do. -- a new default existing sites meet.

**Acceptance Criteria:**
- Given the built plugin on a Local site with a wizard-made setup, when Start over opens, then the dialog matches the mock `ux-n8n-workflow-page/mockups/key-start-over-dialog.html` panel A (medium width, 24px above right-aligned buttons, focus on the checkbox).
- Given the ticket's criteria 1-7, when the build is done, then each holds.

## Implementation Notes

- Deviation (workspace rule, 2026-10-16): the session runs from the workspace root, so bmad-build was rendered by hand and its steps followed in order; subagents stood in for the skill's dispatches: the step-03 implementer on Sonnet, the quick review lens on Opus (owner's pick at the checkpoint, 2026-12-14).
- The implementer's verification: `npm run lint:js`, `npm run test:unit` (15 suites), `npm run build`. No PHP changed, so the harness loop has nothing new to cover.
- Matrix audit (session): every row has a passing test; the "Confirm busy" row had none, so the session added "while the request runs: Cancel and the confirm button are both disabled".
- The test mocks `Modal`, so `size="medium"` and the first-content focus are checked as props only; the real dialog is checked by hand on Local against mock panels A and A2.
- Local check, 2026-12-14 (agent-run at the owner's go, Sonnet walker, session reviewed the screenshots): Free build of ae0b39c installed with `--force` on the showcase (wizard-made setup on the owner's n8n; the plugin's own 4.0.9 zipped before and reinstalled after), rendered headlessly at 1280×800 and 782×800; only open, tick, untick, Cancel and Escape were used, never the confirm. Passed: medium width (560 px at both widths), text and order as panels A and A2, box unticked on open and again on reopen, focus on the checkbox on open, ticking turns the confirm into "Start over and delete in n8n" (destructive) without moving the body, help line 8 px under the label and 24 px above the right-aligned buttons, Cancel and Escape (box ticked) close and return focus to Start over. Console: no errors or warnings; no `debug.log` written by the page (logging turned on for the walk, `wp-config.php` restored byte-identical after). Differences from the mock are WordPress 7.2's own styling (help text grey not green-grey, blue focus ring on the checkbox), none a defect.

## Plan Change Log

## Review Triage Log

| # | Lens | Finding | Verdict | Evidence | Route |
|---|------|---------|---------|----------|-------|
| 1 | quick | `.pqm-n8n-start-over-modal p` also matches CheckboxControl's help `<p class="components-base-control__help">` and overrides WordPress's help margins | medium | 0,1,1 beats the emotion class's 0,1,0 inside the modal; the design keeps WordPress's own help styling | patch |
| 2 | quick | The story-71 header comment says the adopted help line states the unticked default; it does not | low | The adopted help reads "You made them by hand in n8n, and n8n cannot restore them." | patch |
| 3 | quick | Row C (no working key) has no confirm assertion: label "Start over", `remove_from_n8n: false` | low | The test 'no passing key…' checks only the line and the missing checkbox | patch |
| 3b | quick | AC 7: the C line test passes on today's dialog | false | The approved Copy table keeps line C as today's string; AC 7's fail-on-today applies to the changed lines; C's default and dialog shape are covered by the A/B tests | reject |
| 4 | quick | Implementation Notes empty | false | Its fix edits this build's plan (rejected by rule); the session filled them as the workspace rule asks | reject |

## Design Notes

The box's default and the warning Notice were story 71's D2, a planner's choice the owner never confirmed; the owner set "unticked always" on 2026-12-14. `focusOnMount="firstContentElement"` lands on the checkbox in A/B and on Cancel in C/D because the body holds no other tabbable element; keep it that way. The confirm stays non-destructive in C and D (no deletion possible there).

## Verification

**Commands:**
- `node --check` is not applicable to JSX; `npm run lint:js` -- expected: no errors on the touched files.
- `npm run test:unit` -- expected: all green, the new Start over tests included.
- `npm run build` -- expected: builds; `postquality/admin/build/style-index.css` carries the new rules.
- `for f in tests/harness/*.php; do php "$f" || break; done` -- expected: all green (nothing PHP changes; sanity).

**Manual checks (if no CLI):**
- Local (`docs/local-verification.md`): open Start over on a wizard-made setup; compare with the mock's panel A and A2 (tick the box); Escape returns focus to Start over; no console error, no `debug.log` warning.
