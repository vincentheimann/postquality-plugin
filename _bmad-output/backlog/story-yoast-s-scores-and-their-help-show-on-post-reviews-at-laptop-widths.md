---
id: 182
type: story
title: "Yoast's scores and their help show on Post Reviews at laptop widths"
parent: none
covers: []
after: []
assignee: ""
refined: true
hitl: true
risk: low
estimate: ""
---

# Yoast's scores and their help show on Post Reviews at laptop widths

## Description

On Post Reviews, the Yoast SEO column shows only when the table's area is wider than 87.5em, which needs a window about 1442 px wide with the admin menu open (about 1318 px with it collapsed). The help button beside its header, "About missing Yoast scores" (story 173), is hidden with it. On a common laptop window, such as 1366 px, the user sees neither Yoast's scores nor the help that explains a missing one. Since story 176, the Updated column leaves after Yoast, so it outlasts Yoast although its date is also on the WordPress Posts list. The owner decided on 2026-12-22 that Yoast SEO outlasts Updated when the window narrows. After this story, at 1366 px the user reads a post's Yoast scores and opens the help, and Updated gives way. The owner (hitl) looks at the result on a Local site with Yoast at 1366 px and at 1440 px.

## Acceptance Criteria

1. **Scores and help are reachable at a laptop width**
   **Given** Post Reviews with Yoast SEO active and a 1366 px wide window with the admin menu open
   **When** the user looks at a post's row
   **Then** the user reads the post's Yoast SEO and readability scores and can open the help about a missing score
2. **The table stays whole**
   **Given** the same window
   **When** the table shows
   **Then** the Updated column is not shown, nothing overlaps, the post title stays readable, and the table does not scroll sideways
3. **Columns leave in the new order**
   **Given** Post Reviews with Yoast SEO active
   **When** the window narrows
   **Then** the columns leave in this order: Agents run, Updated, Yoast SEO, Last reviewed
4. **Wide screens look as today**
   **Given** Post Reviews with Yoast SEO active and a window 1536 px wide or wider
   **When** the table shows
   **Then** it shows the same columns as before this story
5. **No Yoast, no change**
   **Given** Post Reviews on a site without Yoast SEO
   **When** the window is any width
   **Then** the table shows the same columns as before this story
6. **Narrow windows behave as today**
   **Given** Post Reviews with Yoast SEO active and a window narrower than the width where Yoast SEO leaves
   **When** the table shows
   **Then** it behaves as it does today

## Boundaries

- Must not change: the table's markup, the script and the Jest tests. The change is in the stylesheet only.
- Must not change: the Yoast badges' meaning and colours, and the help's wording (story 173).
- Must not change: the page at 800 px and below (bug 146 owns it).
- Must not change: how the table looks from a 1536 px window up.

## References

- parent: none
- story 173 (the help beside the header; its walk found this)
- story 176 (added the Updated column and decided its place in the order, 2026-12-21)
- bug 146 (Post Reviews breaks at 800 px, in RTL and on translated sites)
- design source: story 5.10's plan, `_bmad-output/initiative-post-quality-manager/epic-ui-rebuild/story-post-reviews-yoast-column-and-pending-marker-plan.md` (the owner-requested fold-in of 2026-10-05 sets the drop order); story 176's plan, `_bmad-output/backlog/story-post-reviews-shows-each-post-s-date-plan.md` (recomputed the breakpoints, 2026-12-21)
- found by: a Local walk of story 173 on 2026-12-22 (WordPress 7.1.4, Yoast SEO 28.6, a build of main); the 2026-12-22 walk's screenshots, kept by the owner

## Notes

- Decision (owner, 2026-12-22, asked with four options): Yoast SEO outlasts Updated when the window narrows. The new order of leaving is Agents run, Updated, Yoast SEO, Last reviewed. This replaces the order in story 176's decision of 2026-12-21 for sites where Yoast is active. Rejected by the owner's choice: moving the scores under the post title (taller rows, changes wide screens, 60 to 100 lines), showing them in Details (a click per post), and leaving it as is.
- Fact (2026-12-22, main at 6a87537): the table's unit is 14 px. The container `.pqm-table-scroll` sets `font-size: 14px` and is the query container (`src/post-reviews/style.css` L18-24), so the limits are in 14 px em. This corrects the ticket as filed: 87.5em is 1225 px of table container, not 1400 px. It needs a window about 1442 px wide with the admin menu open, or about 1318 px with it collapsed (container = window minus 217 px with the menu open, minus 93 px collapsed: menu, page padding and margins, a 15 px scrollbar; computed, not measured).
- Fact (2026-12-22, main at 6a87537): at a 1366 px window with the menu open the container is about 1149 px, which is 82.1em. The ticket as filed said about 73em and said Updated is hidden there. Both are wrong: at 1366 px Updated and Last reviewed show today, and Agents run and Yoast do not.
- Fact (2026-12-22, main at 6a87537): today's limits, a column hidden at or below: Agents run 104.5em, Yoast SEO 87.5em, Updated 76.5em, Last reviewed 65em (L91-125). The table floor is `min-width: 51em` (L35-37). Each limit is the sum of the columns still showing, plus cell padding, plus 16em for the Post column.
- Fact (2026-12-22, main at 6a87537): history. Story 5.10 (the owner's site check of 2026-10-05, resize order included) hid Yoast at 75.5em, so Yoast showed at a 1366 px window until 2026-12-21. Story 176 (owner decision of 2026-12-21, proposed by the agent) placed the new Updated column to leave after Yoast and before Last reviewed, which raised Yoast's limit to 86em. The look fix ba24786 widened Updated and raised the limit to 87.5em.
- Fact (2026-12-22, main at 6a87537): no other screen of the plugin shows Yoast's scores. Details, the meta box and the Dashboard do not. Updated's date is also on the WordPress Posts list.
- Fact (2026-12-22, main at 6a87537): columns visible today with the menu open, by window width: 1280: Last reviewed. 1366: Updated, Last reviewed. 1440: Updated, Last reviewed (Yoast misses by 2 px). 1536: Yoast, Updated, Last reviewed. 1680: the same. 1920: all.
- Decision (consequences, computed, to confirm at the build's Local look): with the order changed, Updated is hidden at or below 87.5em and Yoast at or below 75.5em. Agents run and Last reviewed keep their limits. Yoast and its help then show from a window of about 1275 px with the menu open (about 1150 px collapsed). Updated shows from about 1442 px with the menu open. Between about 1288 and 1442 px with the menu open, Updated gives way to Yoast.
- Decision: on a site without Yoast SEO nothing changes. The Updated column keeps today's limit there, so the builder's rule must apply only when the Yoast column exists.
- Note for the builder: update the priority comment in the stylesheet and the "Table layout" sentence in `memory/admin-ui-rebuild.md` in the same change. One release-notes line is needed: existing sites with Yoast see Updated give way at some widths. No UX document records the order, so none changes.
- Assumption: the px figures are arithmetic from the stylesheet and WordPress's admin paddings, not measured. The Local look confirms them.
- Assumption: risk low. A style change on one screen, reverted cleanly.
- hitl (owner): after the build, look at Post Reviews at 1366 px and at 1440 px on a Local site with Yoast (the sandbox has it).
