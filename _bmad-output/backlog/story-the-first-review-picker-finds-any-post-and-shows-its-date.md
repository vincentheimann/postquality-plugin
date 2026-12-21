---
id: 171
type: story
title: "The first-review picker finds any post and shows its date"
parent: none
covers: [UV4]
after: []
assignee: ""
refined: false
hitl: true
risk: low
estimate: ""
---

# The first-review picker finds any post and shows its date

## Description

The setup guide's step 3, "Run your first review", offers a plain drop-down of post titles. It shows the first 100 posts sorted by title, published ones only. On a blog with many posts, it opens on an arbitrary old post. Titles that start with quotes, brackets or digits fill the top. The newest posts, the ones an author most wants reviewed, are not in the list at all. Nothing says how old a post is or who wrote it. Titles show raw HTML entities ("SSMS 18.12.1 &amp; SQL Server 2022"), and the same raw titles reach Post Reviews and the Dashboard. After this story, the picker opens on the newest published post. The owner can search all published posts by title. Each choice shows its publication date and author, and every list shows titles as written.

## Acceptance Criteria

1. **Newest first, newest picked**
   **Given** a site with published posts
   **When** the owner reaches step 3
   **Then** the picker lists published posts newest first, and the newest is already selected
   **And** a review already running keeps its post selected, as today
2. **Every published post can be found**
   **Given** a site with more published posts than the picker shows at once
   **When** the owner types part of a title
   **Then** the picker offers the matching published posts from the whole site, newest first, and says so when none matches
3. **Each choice says what it is**
   **Given** the picker's choices
   **When** the owner reads them
   **Then** each shows the title, the publication date in the site's date format, and the author's display name. A long title is shortened on one line, not wrapped or cut mid-word without a sign, and the full title is readable on hover or focus
4. **Titles read as written**
   **Given** a post whose title holds an ampersand, quotes or another character WordPress stores as an HTML entity
   **When** it shows in the picker, in Post Reviews or on the Dashboard
   **Then** the character shows as written ("&", not "&amp;"), and no markup in a title is rendered as HTML
5. **Only posts the owner may review**
   **Given** an owner who may not edit some posts
   **When** they search or browse
   **Then** those posts are not offered, as today (bug 153)
6. **Keyboard and screen reader**
   **Given** the picker
   **When** the owner uses only the keyboard, or a screen reader
   **Then** they can search, move through the choices, pick one and run the review. The label, the date and the author are announced with each choice
7. **Shown on a large blog**
   **Given** the built zip on the owner's Local site holding a copy of a blog with thousands of posts, or at least more than 100 published
   **When** the owner runs step 3
   **Then** the newest post is selected, a post from years ago is found by search, and its review runs

## Boundaries

- Must not change: the run path (gate, quota, the `processing` row), the wait and its give-up message, `onComplete`, and the step's other states (no URL saved, no published post, load error).
- Must not change: Post Reviews' own filters, sorting and paging, beyond the decoded titles of criterion 4.
- Out of scope: other post types; picking several posts; showing a post's existing score in the picker.
- Owner only: the Local walk, the merge.

## References

- copy rules — `docs/brand.md`
- product decisions — `docs/user-paths.md` (UV4, the first review is the activation moment)
- requirements — `_bmad-output/initiative-post-quality-manager/initiative-post-quality-manager.md`, UV4 (guided activation)
- design — none. The layout notes below are the builder's guide; `bmad-ux` was not run (2026-12-21)

## Notes

- Fact (`main`, 2026-12-21): `src/setup/first-review.js` loads `GET post-quality/v1/posts` with `per_page: 100, orderby: title, order: asc` and filters to `wp_post_status === 'publish'` with an `edit_link` on the client. Published posts beyond the first 100 titles (drafts included in the 100) are never offered. It renders a `SelectControl` of bare titles and preselects the first.
- Fact (`main`, 2026-12-21): the `/posts` route (`list_posts_callback()` in `class-pqm-rest-api.php`) returns `'title' => $row['title']`, the raw `post_title` from `PostQuality_DB::get_all_posts_with_scores()`, with no publication date, no author and no search parameter; `orderby` accepts `score`, `reviewed_at`, `title`, `status`, `priority`. No file in `src/` decodes entities. Line 512 of the same class already decodes a title with `html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' )` for another response.
- Fact (owner, 2026-12-21, screenshot during the dbi services blog setup): the list opens on "'Query result cache' in Oracle 11g"; the top rows are titles starting with quotes, brackets, `#` and digits; "&amp;" shows in a title.
- Layout guide (no design): one searchable field in place of the drop-down (the WordPress components offer a combobox), with Run Review beside it as today. Each choice has the title on its first line, then the date and author in the secondary text style. Show about ten choices before scrolling. Search runs on the server as the owner types, after a short pause.
- Open question: is a new route parameter (search, a publication-date order, a published-only filter) the smallest change, or does the core `wp/v2/posts` route with `context=edit` serve the picker as is? The picker still needs `in_flight` for criterion 1's running review. Settle it in the plan; a change to the `/posts` route is a REST change and takes the full route.
- Assumption: decode the title once, in the route, so every list gets it; the client keeps rendering text, never HTML.
- Assumption: risk low. The run path does not change; a wrong list shows at once and reverts cleanly.
- hitl: the owner walks it on Local with a large blog copy and merges.
- Filed 2026-12-21 at the owner's report of step 3 ("the content is hard to read and we don't know which posts it relates to"), during the dbi services blog setup.
