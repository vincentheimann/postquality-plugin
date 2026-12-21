---
id: 176
type: story
title: "Post Reviews shows each post's date"
parent: none
covers: []
after: [171]
assignee: ""
refined: true
hitl: true
risk: low
estimate: ""
---

# Post Reviews shows each post's date

## Description

Post Reviews lists every post with its title, score, status and last review, but not when the post was last updated or who wrote it. On a blog with thousands of posts and many authors, the owner cannot tell a post touched last month from one left alone for ten years, and cannot decide which reviews matter first. After this story, each row shows the date the post was last updated, in its own column that sorts the table, and the author's name under the title. Story 171 brings the author to the data the table reads; this story adds the last-updated date and shows both. The owner judges the layout on Local.

## Acceptance Criteria

1. **Each row shows when the post was last updated**
   **Given** Post Reviews with posts listed, published or pending
   **When** the owner reads a row
   **Then** a column shows the date the post was last updated, date only, in the site's date format and time zone
   **And** a post never changed since it was published shows its publication date there, and a post with no usable date shows a dash
2. **The table sorts by that date**
   **Given** the column's header
   **When** the owner activates it, with the mouse or the keyboard
   **Then** the whole list, not only the page shown, sorts by the last-updated date and returns to its first page; the header behaves and is announced as the other sortable headers are: oldest first on the first activation, most recent first on the second
   **And** posts updated at the same moment keep one fixed order, so no post shows twice or is skipped from one page to the next
3. **The sort survives a reload and a shared link**
   **Given** the table sorted by the last-updated date, with or without filters
   **When** the owner reloads the page or opens its address again
   **Then** the same sort and filters apply
   **And** an address that names a sort the table does not know falls back to the default sort, as today
4. **Each row shows the author**
   **Given** Post Reviews with posts listed
   **When** the owner reads a row
   **Then** the author's display name shows on its own line under the title, in small text, shortened on one line when long, and a post whose author no longer exists shows no name
5. **The table keeps its room**
   **Given** a narrow window, where the table already drops columns
   **When** the owner resizes it
   **Then** the new column drops after Agents run and Yoast SEO and before Last reviewed, the title keeps at least the width it has today, and the author's line does not widen the table
6. **Shown on Local**
   **Given** the built zip on the owner's Local sandbox with more than 20 posts, updated over several years and by more than one author
   **When** the owner opens Post Reviews at a wide and at a narrow width, and sorts by the new column both ways
   **Then** each row shows its date and author, the order is right across two pages, and the owner accepts the layout

## Boundaries

- Must not change: the table's filters, paging, bulk actions, default sort and existing columns' content and sorting; the table still does not jump when its data refreshes.
- Must not change: the Dashboard's queue, the post editor's box and the first-review picker. A request to the posts route that names no new sort lists, orders and counts as before (story 171's own rule, which this story keeps).
- Out of scope: filtering or sorting by author (story 39, scores by author, is in the backlog); the publication date in this table; a different first direction for this one header.
- Owner only: the look on Local, the merge.

## References

- prerequisite — `_bmad-output/backlog/story-the-first-review-picker-finds-any-post-and-shows-its-date.md` (story 171: the posts route gains the publication date and the author's display name on each item, and an order by publication date)
- design — `_bmad-output/initiative-post-quality-manager/ux-dashboard-post-reviews/DESIGN.md` (the Post Reviews table; no date or author is drawn there, so the layout guide in Notes is the builder's guide)
- records — `memory/admin-ui-rebuild.md` (the table stays `fixed`, columns drop as room shrinks, the React pages use `@wordpress/components`)
- copy rules — `docs/brand.md`

## Notes

- Fact (2026-12-21, from story 171's refinement, checked against the code then): the table reads `GET post-quality/v1/posts`, which returns no date of the post and no author today. Its `orderby` accepts `score`, `reviewed_at`, `title`, `status` and `priority`, sorted in the database over the whole list. Story 171 adds the publication date, the author's display name and an order by publication date. The last-updated date and an order by it are not in story 171, so this story adds them to the same route: a REST change, which takes the build's full route with its plan checkpoint and extends `tests/harness/rest-posts-harness.php`. `display_date()` in the route's class formats a date in the site's format and time zone, with or without the time.
- Fact (`main`, 2026-12-21, read by the validating agent): the sortable columns are Post, Score, Status and Last reviewed; the default sort is Last reviewed, most recent first. A header that is not the current sort sorts ascending on its first activation and descending on the second, and announces it. A new sort returns to page 1, and the sort lives in the page's address, checked against a list of known sorts. The database order has no tie-break except for the priority order. The table has a fixed layout with a minimum width sized for today's columns; as the window narrows it hides Agents run first, then Yoast SEO, then Last reviewed. The title cell holds the linked title and the "— Pending" marker, with no second line today. The classes named `date` in the table already belong to the Last reviewed column, so the new column takes another name.
- Layout guide (no design): a narrow column headed "Updated", sortable like the Score and Last review columns, placed where it reads naturally beside Last review. The author's name sits under the title in the secondary text style, on one line, shortened with an ellipsis when long. The plan says in which order the optional columns drop.
- Decision (owner, 2026-12-21): the row shows the last-updated date, not the publication date.
- Decision (owner, 2026-12-21): the date has its own sortable column; the sort covers the whole list.
- Decision (owner, 2026-12-21, proposed by the agent): the new header sorts as the other headers do, oldest first on the first activation and most recent first on the second. Most recent first on the first activation would need this one header to behave differently from the others. The column drops after Agents run and Yoast SEO and before Last reviewed. The date shows without the time.
- Decision (owner, 2026-12-21): the author's display name shows under the title. It is not sortable or filterable in this story.
- Decision (owner, 2026-12-21): `after: [171]`, a real prerequisite: the author comes from story 171's route change, and both stories change the same route.
- Decision (owner, 2026-12-21): `covers` is empty; no initiative requirement asks for it. The owner's request is the source.
- Decision (owner, 2026-12-21): risk low. A wrong layout or order shows at once and reverts cleanly.
- Decision (owner, 2026-12-21): the owner judges the layout on Local at a wide and a narrow width, and merges.
- hitl: the owner judges the layout on Local and merges.
- Filed 2026-12-21 at the owner's word ("Is it a hard job to add the published (or updated) date of the post in the Post Reviews array?" … "File it"). Refined 2026-12-21: checked against the code and validated by an agent outside the conversation, approved by the owner.
