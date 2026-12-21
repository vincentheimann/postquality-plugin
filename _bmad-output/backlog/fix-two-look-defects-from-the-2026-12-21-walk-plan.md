---
title: 'Fix two look defects from the 2026-12-21 walk'
type: 'bugfix'
ticket: '' # no ticket: found in a walk, fixed as a oneshot
created: '2026-12-21'
status: 'built'
route: 'oneshot'
route_source: 'pinned'
review: 'quick'
review_source: 'pinned'
lenses_ran: []
review_loop_iteration: 0
baseline_revision: '1c811795fb791bcbd2c140034f916d1a1795b18a'
context:
  - '{project-root}/AGENTS.md'
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** In Post Reviews the Updated column (9em) is too narrow: "November 12, 2024" wraps onto two lines, though story 176 promised "September 30, 2026" on one. In the first-review picker the highlighted row's second line ("Published May 19, 2024 by Demo") keeps its muted grey on the blue highlight and is nearly unreadable.

**Approach:** Widen the Updated column to 10.5em and move the three container-query breakpoints that include it up by 1.5em (104.5em, 87.5em, 76.5em). Add one rule so the second line takes the row's own text colour on the highlighted row.

</frozen-after-approval>

## Tasks & Acceptance

**Execution:**
- [x] `src/post-reviews/style.css` -- Updated width 10.5em; breakpoints 103/86/75em to 104.5/87.5/76.5em
- [x] `src/setup/style.css` -- `.components-form-token-field__suggestion.is-selected .pqm-setup-pick-row .pqm-muted { color: inherit; }`
- [x] `memory/admin-ui-rebuild.md` -- the sentence naming 9em and the breakpoints

**Acceptance Criteria:**
- Given a post updated on "November 12, 2024", when Post Reviews renders, then the date stays on one line.
- Given the picker's highlighted row, when it shows, then its second line reads in the row's white text.

## Implementation Notes

- Proven in a browser (session's agent, Local showcase, Free build of this branch, 2026-12-21): the Updated column measures 147px at 1920, 1700 and 1500px; all 50 cells over 48 distinct dates sit on one line; "September 30, 2026" measures 114.7px (12px spare). Columns leave in order (Agents run, Updated, Last reviewed; Yoast absent on that site), Post never under 446px, no horizontal scroll. Picker: the highlighted row's two lines share one colour at 6.00:1 on the blue; a non-highlighted second line keeps the muted grey (5.53:1). Site restored ("same").
- Review: the session read the 13-line CSS diff itself; no lens was dispatched for a change this small (oneshot).
- Verification (session): 27 harnesses, JS tests, lint and build as the PR states.

Deviation: rendered by hand from the workspace root; a Sonnet subagent implemented; the session reviewed the diff. Found in the session's Local walk of stories 171 and 176 on 2026-12-21 (screenshots outside the repo).

Arithmetic: 10.5em = 147px at 14px, minus 20px cell padding = 127px visible; "September 30, 2026" at 13px is estimated at about 115-120px. Not proven without a browser. The story 176 plan keeps its historical 9em record, untouched.

## Verification

**Commands:**
- `npm run build`, `npm run lint:js`, `npm run test:unit` -- expected: pass

**Manual checks (if no CLI):**
- Browser: Updated dates on one line at wide widths; breakpoints hide Agents run, Yoast SEO and Updated in order; picker highlighted row's second line readable.
