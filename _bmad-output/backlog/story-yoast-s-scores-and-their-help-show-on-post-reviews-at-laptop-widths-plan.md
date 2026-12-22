---
title: 'Yoast\'s scores and their help show on Post Reviews at laptop widths'
type: 'feature'
ticket: 182
created: '2026-12-22'
status: 'in-review'
route: 'oneshot'
route_source: 'auto'
context:
  - '{project-root}/_bmad-output/backlog/story-yoast-s-scores-and-their-help-show-on-post-reviews-at-laptop-widths.md'
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** On Post Reviews with Yoast SEO active, the Yoast column (and the help beside its header) shows only above 87.5em of table width, so at a 1366 px window the user sees neither Yoast's scores nor the help.

**Approach:** In the stylesheet only, change the order columns leave when the Yoast column exists: Agents run, Updated (at or below 87.5em), Yoast SEO (at or below 75.5em), Last reviewed. Without the Yoast column, Updated keeps its limit of 76.5em.

</frozen-after-approval>

## Implementation Notes

- Oneshot: `src/post-reviews/style.css` only (container queries and the priority comment), plus `memory/admin-ui-rebuild.md` ("Table layout" sentence) and one line in `docs/release-notes/unreleased.md`. No markup, script or Jest change.
- The 87.5em Updated rule is scoped with `.pqm-posts-table:has(.pqm-col-yoast)`: the Yoast header and cells are rendered only when `yoastActive` (`src/post-reviews-table.js`), so the class is absent from the DOM without Yoast and the old 76.5em rule applies there.
- 75.5em checked: visible columns (select 2.2 + score 5.75 + Yoast 9.25 + status 10.75 + date 12.75 + actions 9.25 = 50em) + 16em Post floor + padding of 7 columns (20px each, the select column has no right padding: 130px = 9.29em) = 75.29em, rounded up to 75.5em.
- Built by hand from the workspace root (owner rule 2026-10-16): the session rendered bmad-build and dispatched a Sonnet implementer and an Opus review lens in place of the skill's own dispatches.

## Plan Change Log

## Review triage

## Verification

**Commands:**
- `npm run lint:js` -- no errors
- `npm run test:unit` -- all green
- `npm run build` -- compiles; built LTR and RTL CSS carry the 87.5em and 75.5em rules and the `:has(` selector

**Manual checks (owner, hitl):**
- Post Reviews on a Local site with Yoast at 1366 px and 1440 px: Yoast scores and help show, Updated is hidden, nothing overlaps, no sideways scroll. At 1536 px and wider: as before. Without Yoast: as before.
