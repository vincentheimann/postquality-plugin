---
id: 182
type: story
title: "Yoast's scores and their help show on Post Reviews at laptop widths"
parent: none
covers: []
after: []
assignee: ""
refined: false
hitl: true
risk: low
estimate: ""
---

# Yoast's scores and their help show on Post Reviews at laptop widths

## Description

On Post Reviews, the Yoast SEO column shows only when the table's area is wider than 87.5em (1400 px). At a 1400 px browser window with the admin menu expanded, the area is narrower, so the column is hidden. The help button beside its header, "About missing Yoast scores" (story 173), is hidden with it. A 2026-12-22 Local walk needed an 1800 px window to see the column. On a common laptop width the user sees neither Yoast's scores nor the help that explains a missing one. After this story, on a laptop-width window the user can read a post's Yoast scores on Post Reviews and open the help. The owner decides how (hitl): the lower limit and the way are open questions for refinement.

## Acceptance Criteria

1. **Scores and help are reachable at a laptop width**
   **Given** Post Reviews with Yoast SEO active and a 1366 px wide window with the admin menu expanded
   **When** the user looks at a post's row
   **Then** the user can read the post's Yoast SEO and readability scores, and can open the help about a missing score
2. **The table stays whole**
   **Given** the same window
   **When** the table shows
   **Then** nothing in it overlaps, the post title stays readable, and the table does not scroll sideways
3. **Narrower windows behave as today**
   **Given** a window narrower than the lower limit the refinement chooses
   **When** Post Reviews shows
   **Then** the columns shown, and the order in which columns leave, are as they are today
4. **Nothing else changes**
   **Given** Post Reviews at 1800 px, and with Yoast SEO inactive
   **When** the table shows
   **Then** it looks and works as it does today

## Boundaries

- Must not change: the Yoast badges' meaning and colours, and the help's wording (story 173).
- Must not change: the page at 800 px and below (bug 146 owns it).

## References

- parent: none
- story 173 (the help beside the header; its walk found this)
- bug 146 (Post Reviews breaks at 800 px, in RTL and on translated sites)
- design source: story 5.10's plan, `_bmad-output/initiative-post-quality-manager/epic-ui-rebuild/story-post-reviews-yoast-column-and-pending-marker-plan.md` (the owner-requested fold-in of 2026-10-05 sets the drop order); story 176's plan, `_bmad-output/backlog/story-post-reviews-shows-each-post-s-date-plan.md` (recomputed the breakpoints, 2026-12-21)
- found by: a Local walk of story 173 on 2026-12-22 (WordPress 7.1.4, Yoast SEO 28.6, a build of main); the 2026-12-22 walk's screenshots, kept by the owner

## Notes

- Fact (main at dadcc71, 2026-12-22): the rule is a container query on the table's scroll box (`container-type: inline-size`, `src/post-reviews/style.css` L20-21): `@container (max-width: 87.5em)` hides `.pqm-col-yoast` and `.pqm-cell-yoast` (L109-114). The column is 9.25em wide (L64-66). The table's own floor is `min-width: 51em` (L36).
- Fact (same read): every breakpoint that hides a Post Reviews column, widest first: Agents run at 104.5em or less (L102-107); Yoast SEO at 87.5em or less (L109-114); Updated at 76.5em or less (L116-121); Last reviewed at 65em or less (L123-128). The container is the table's area, not the window: with the admin menu expanded, a 1400 px window leaves roughly 1200 px. So at 1366 px the table shows neither Agents run, Yoast SEO nor Updated; it keeps Post, Score, Status, Last reviewed and Actions.
- Fact (history): the Yoast column and its hiding came in commit 5f55ab0 (2026-10-05), as an owner-requested fold-in to story 5.10 ("apply best UX practices"): column widths in em, and container queries dropping "the columns other places cover as room shrinks": Agents run under 93em, Yoast SEO under 75.5em, Last reviewed under 65em, "worst-case breakpoints, bulk + Yoast on". The story's plan records that the owner's site check of that follow-up, "resize order" included, was green on 2026-10-05. Story 176 (cd7e388, 2026-12-21) added the Updated column and recomputed the breakpoints (Yoast 75.5em to 86em); the look fix ba24786 (2026-12-21) widened Updated from 9em to 10.5em and moved Yoast to 87.5em, Agents run to 104.5em and Updated to 76.5em. Both moves are in the commits' plans as arithmetic ("visible widths + 20px padding per column + the 16em Post floor"), with no look at the laptop width.
- Fact (same read): the Yoast score is not shown anywhere else in the plugin when the column is hidden. The Details panel, the post editor's meta box and the Dashboard have no Yoast code (grep for "yoast" in `src/` finds only `src/post-reviews-table.js`, `src/post-reviews/style.css` and `src/kit/score-badge.js`; `postquality/admin/class-pqm-meta-box.php` has none). The server sends Yoast's scores only to `GET /posts` and `post-score` (`postquality/includes/class-pqm-rest-api.php`). Yoast's own screens show them, outside this plugin. Assumption: no other plugin screen was missed (read of the code only, not browsed).
- Type: story. The drop order, with Yoast SEO leaving before Updated and Last reviewed, is a recorded and owner-checked design decision (2026-10-05). The 87.5em number is a side effect of the arithmetic: each added column pushed it up from 75.5em, and nobody decided the result for a 1400 px window. Fixing it changes the design, so it is a story, not a bug. The owner's choice is the hitl step.
- Difference from bug 146: that bug is about the layout breaking at 800 px and narrower, in RTL and on translated sites. This ticket is about a column and its help absent at ordinary desktop widths, where nothing breaks.
- Open question (for refinement): the exact lower limit, as a window width with the menu expanded (for example 1366 px) and with it collapsed. Options, none chosen: (a) lower the Yoast threshold, so Yoast outlasts Updated and Last reviewed; (b) drop or narrow another column first (Updated, Last reviewed, Status), or narrow the Yoast column itself; (c) move the two scores into another cell, such as under the title or the Score cell, or into the Details panel; (d) keep the column hidden at these widths but reach the help elsewhere, such as beside the Score header or in the Details panel.
- Assumption: risk low. A style or small layout change on one screen, reverted cleanly. The 1366 px width stands for a common laptop and is the owner's to confirm.
- Assumption: the container at 1366 px is about 73em (1366 px minus the 160 px menu and the page margins); read from the arithmetic, not measured. The walk saw the column at 1800 px and not at 1400 px.
- hitl (owner): choose the way and the lower limit at refinement, and look at the result on Local at laptop widths.
