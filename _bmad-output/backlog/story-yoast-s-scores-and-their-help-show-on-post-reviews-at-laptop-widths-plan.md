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

## Review Triage Log

Quick lens (Opus, 2026-12-22), no blocking defect; the lens recomputed every limit and the cascade.

- Patched: the stylesheet comment no longer said the Agents run limit assumes the Yoast column.
- Patched: the release-notes line said Updated gives way "first"; Agents run still leaves first.
- Recorded, accepted limit: a browser with container queries but without `:has()` (Firefox 110 to 120, ESR 115 included) drops the 87.5em rule, so Yoast and Updated both show between about 76.5em and the page's 1200px cap and the Post column is squeezed (about 100px at a 1100px container). Before this story Yoast was hidden there. These versions are outside `@wordpress/browserslist-config`; no extra CSS was added for them.
- Recorded: no automated check covers the stylesheet's behaviour.

## Local look

- On the site (The Brain Marketer, Yoast SEO 28.6): not done. The Free build installs under a new slug and stops at the Freemius opt-in screen; the walker did not skip it, restored the site and proved it unchanged. The owner's look (hitl) at 1366 and 1440 px stays open.
- On a static page in headless Chrome (the component's own markup from a Jest render, WordPress's admin stylesheets, the built plugin stylesheet, the container width set directly; no admin menu, no components styling, no script): with the Yoast column, Updated is hidden at or below 1225px (87.5em) and shown from 1226px, Yoast hidden at or below 1057px (75.5em) and shown from 1058px, Agents run hidden at 1463px, Last reviewed at 910px. Without the Yoast column, Updated is hidden at or below 1071px (76.5em), as before. At 1063, 1149 and 1223px (windows of 1280, 1366, 1440 by the ticket's arithmetic) Yoast and Last reviewed show and Updated does not; at 1319px Updated shows too; at 1703px all show. The Post column stayed above 306px between 1040 and 1240px and nothing scrolled sideways. Not checked there: the window-to-container figures, the help popover, the real page.

## Verification

**Commands:**
- `npm run lint:js` -- no errors
- `npm run test:unit` -- all green
- `npm run build` -- compiles; built LTR and RTL CSS carry the 87.5em and 75.5em rules and the `:has(` selector

**Manual checks (owner, hitl):**
- Post Reviews on a Local site with Yoast at 1366 px and 1440 px: Yoast scores and help show, Updated is hidden, nothing overlaps, no sideways scroll. At 1536 px and wider: as before. Without Yoast: as before.
