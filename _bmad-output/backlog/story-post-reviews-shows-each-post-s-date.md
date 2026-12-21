---
id: 176
type: story
title: "Post Reviews shows each post's date"
parent: none
covers: []
after: [171]
assignee: ""
refined: false
hitl: true
risk: low
estimate: ""
---

# Post Reviews shows each post's date

## Description

Post Reviews lists every post with its title, score, status and last review, but not when the post was published or last updated. On a blog with thousands of posts, the owner cannot tell a post from last month from one written ten years ago, and cannot decide which reviews matter first. After this story, each row of Post Reviews shows the post's date. Story 171 already brings the publication date to the route the table reads, so this story is about showing it.

## Acceptance Criteria

1. **Each row shows the post's date**
   **Given** Post Reviews with posts listed
   **When** the owner reads a row
   **Then** it shows the post's date in the site's date format, and a screen reader announces it with the row
2. **The table keeps its room**
   **Given** a narrow window, where the table already drops columns
   **When** the owner resizes it
   **Then** the title, the score and the row's actions stay readable, and the table does not jump when its data refreshes
3. **Shown on Local**
   **Given** the built zip on the owner's Local sandbox with posts from several years
   **When** the owner opens Post Reviews at a wide and at a narrow width
   **Then** each row shows its date and the owner accepts the layout

## Boundaries

- Must not change: the table's filters, paging, bulk actions and existing columns' content.
- Out of scope: the Dashboard's queue and the post editor's box; the first-review picker (story 171).
- Owner only: the look on Local, the merge.

## References

- prerequisite — `_bmad-output/backlog/story-the-first-review-picker-finds-any-post-and-shows-its-date.md` (story 171: the posts route gains the publication date and the author on each item, and a newest-first order)
- design — `_bmad-output/initiative-post-quality-manager/ux-dashboard-post-reviews/DESIGN.md` (the Post Reviews table; no date is drawn there)
- records — `memory/admin-ui-rebuild.md` (the table stays `fixed`, columns drop as room shrinks)
- copy rules — `docs/brand.md`

## Notes

- Fact (2026-12-21, from story 171's refinement): the table reads `GET post-quality/v1/posts`, which returns no date of the post today. Story 171 adds the publication date in the site's date format and the author's display name to every item, and an order by publication date. The table has a fixed layout and hides its widest optional column (Yoast SEO) first as the window narrows.
- Open question: which date: the publication date, the last-updated date, or both? The updated date would be one more field on the route, beside story 171's.
- Open question: where: its own column, or a second line under the title as the first-review picker shows it? A second line costs no width.
- Open question: can the table be sorted by this date? Story 171's newest-first order makes it cheap.
- Open question: does the author show too, since story 171 brings it on the same item?
- Assumption: `covers` is empty; no initiative requirement asks for it. The owner's request is the source.
- Assumption: risk low. Display only; a wrong layout shows at once and reverts cleanly.
- Assumption: `after: [171]`, a real prerequisite: the date comes from story 171's route change.
- hitl: the owner judges the layout on Local and merges.
- Filed 2026-12-21 at the owner's word ("Is it a hard job to add the published (or updated) date of the post in the Post Reviews array?" … "File it").
