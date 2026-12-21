---
id: 171
type: story
title: "The first-review picker finds any post and shows its date"
parent: none
covers: [UV4]
after: []
assignee: ""
refined: true
hitl: true
risk: low
estimate: ""
---

# The first-review picker finds any post and shows its date

## Description

The setup guide's first-review step, "Run your first review", offers a plain drop-down of post titles. It shows the published posts among the first 100 sorted by title. On a blog with many posts, it opens on an arbitrary old post. Titles that start with quotes, brackets or digits fill the top. The newest posts, the ones an author most wants reviewed, are not in the list at all. Nothing says how old a post is or who wrote it. Titles show raw HTML entities ("SSMS 18.12.1 &amp; SQL Server 2022"), and the same raw titles reach Post Reviews and the Dashboard. After this story, the picker opens on the newest published post. The owner can search all published posts by title. Each choice shows its publication date and author, and every list shows titles as written.

## Acceptance Criteria

1. **Newest first, newest picked**
   **Given** a site with published posts
   **When** the owner reaches the first-review step
   **Then** the picker lists published posts newest first, and the newest is already selected
   **And** a review already running keeps its post selected, as today, even when that post is not among the newest
2. **Every published post can be found**
   **Given** a site with any number of published posts
   **When** the owner types part of a title
   **Then** the picker offers the published posts whose title holds the typed text, from the whole site, newest first, and says so when none matches. The match is on the title as shown (typing "&" finds a title that shows "&"), anywhere in it, whatever the letter case
   **And** the choices always answer the text typed last, however fast the owner types
3. **Each choice says what it is**
   **Given** the picker's choices
   **When** the owner reads them
   **Then** each shows the title, the publication date in the site's date format and time zone, and the author's display name
   **And** a long title is shortened on one line with an ellipsis, and the full title is readable on hover or focus
   **And** a post with no title, or whose author no longer exists, is still a choice: it shows WordPress's "(no title)", or no author
4. **Titles read as written**
   **Given** a post whose title holds an ampersand, quotes or another character WordPress stores as an HTML entity
   **When** it shows in the picker, in Post Reviews or on the Dashboard
   **Then** the character shows as written ("&", not "&amp;")
   **And** markup in a title still shows as text, never rendered as HTML, as today
5. **Only posts the owner may review**
   **Given** an owner who may not edit some posts
   **When** they search or browse
   **Then** those posts are not offered, as today (bug 153), and a search whose only matches are such posts says none matches
   **And** every matching post they may edit is offered, however many matching posts they may not edit
6. **A search that runs, and one that cannot load**
   **Given** the picker with a post selected
   **When** a search is running
   **Then** the picker shows that it is searching
   **And** when a search cannot reach the site, the picker says the posts could not be loaded, keeps the selected post, and a new search can be tried without reloading the page
7. **Keyboard and screen reader**
   **Given** the picker
   **When** the owner uses only the keyboard, or a screen reader
   **Then** they can search, move through the choices, pick one and run the review. Each choice's accessible name holds its title, date and author, and the number of matches, or that there is none, is announced
8. **Shown on a large blog**
   **Given** the built zip on the owner's Local sandbox holding about 150 generated published posts, their dates spread over several years and a few titles holding "&", quotes and brackets
   **When** the owner runs the first-review step
   **Then** the newest post is selected, a post from years ago is found by search, its title reads as written, and its review runs

## Boundaries

- Must not change: the run path (gate, quota, the `processing` row), the wait and its give-up message, `onComplete`, and the step's other states (no URL saved, no published post, the first load's error).
- Must not change: Post Reviews' own filters, sorting and paging, the Dashboard's queue and the post editor's box, beyond the decoded titles of criterion 4. A request to the posts route that names none of the new parameters lists, orders and counts as today; it differs only by the decoded titles and the two added fields on each item.
- Out of scope: other post types; pending and draft posts in the picker; searching post content; picking several posts; showing a post's existing score in the picker.
- Owner only: the Local walk, the merge.

## References

- copy rules — `docs/brand.md`
- product decisions — `docs/user-paths.md`, A5 "First review (the aha moment)" (the first review is the activation moment)
- requirements — `_bmad-output/initiative-post-quality-manager/initiative-post-quality-manager.md`, UV4 (guided activation)
- sibling — `_bmad-output/backlog/story-the-first-review-can-be-skipped-in-the-setup-guide.md` (story 172, the same step's actions and completion)
- design — none. The layout guide below is the builder's guide; `bmad-ux` was offered and declined (owner, 2026-12-21)

## Notes

- Fact (`main`, 2026-12-21, checked against the code at refinement): `src/setup/first-review.js` loads `GET post-quality/v1/posts` with `per_page: 100, orderby: title, order: asc` and filters to `wp_post_status === 'publish'` with an `edit_link` on the client. The route lists published and pending posts, so published posts beyond the first 100 titles are never offered. It renders a `SelectControl` of bare titles and preselects the first. A review already running is found through the item's `in_flight`.
- Fact (same check): the `/posts` route (`list_posts_callback()` in `postquality/includes/class-pqm-rest-api.php`) returns `'title' => $row['title']`, the raw `post_title` from `PostQuality_DB::get_all_posts_with_scores()` (SQL on the posts table, `post_status IN ('publish','pending')`), with no publication date, no author, no search parameter and no published-only filter; `orderby` accepts `score`, `reviewed_at`, `title`, `status`, `priority`. Rights are not filtered on the server: an item the viewer may not edit has a null `edit_link`, and the client drops it. `display_date()` in the same class already formats a date in the site's date format.
- Fact (same check): Post Reviews, the Dashboard's Fix-next queue and the picker all take titles from this route and render them as text, never as HTML; the post editor's box shows no title. No file in `src/` decodes entities. Line 512 of the same class decodes a title with `html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' )` for the payload sent to n8n; `get_the_title()` also applies WordPress's typographic changes, which this story does not want.
- Fact (owner, 2026-12-21, screenshot during the dbi services blog setup): the list opens on "'Query result cache' in Oracle 11g"; the top rows are titles starting with quotes, brackets, `#` and digits; "&amp;" shows in a title.
- Layout guide (no design): one searchable field in place of the drop-down, with Run Review beside it as today. Each choice has the title on its first line, then the date and author in the secondary text style. Show about ten choices before scrolling. Search runs on the server as the owner types, after a short pause.
- Fact (read 2026-12-21 in the Gutenberg `wp/6.6` branch, `packages/components/src/combobox-control/`; a summary read, not a test): WordPress 6.6, the plugin's floor, ships `@wordpress/components` 28.0.3. Its `ComboboxControl` has `onFilterValueChange` (the hook for a server search) and `__experimentalRenderItem` (a custom row), and announces the result count and "No results." to screen readers. It has no `isLoading` at 6.6, so a loading state must show outside the control. It filters the options again itself by the typed text against each option's label, so a row whose label does not contain the typed text is hidden; a title-only search fits that. The README documents no server-side use. The builder confirms this on a WordPress 6.6 site before relying on it, or builds the field from a search input and a list.
- Decision (owner, 2026-12-21): the picker's data comes from the plugin's own `/posts` route, extended with a title search, a newest-first order by publication date, a published-only filter, and the publication date and author's display name on each item. WordPress core's posts route is not used: it lacks `in_flight` and `edit_link`, searches post content too, and checks another capability. This is a REST change, so the build takes the full route with its plan checkpoint, extends `tests/harness/rest-posts-harness.php`, and checks the n8n workflow template for a matching change.
- For the plan: rights are filtered on the client today, after paging. With a server search that would leave short or empty pages while posts the viewer may edit match further on, which criterion 5 rules out; the plan says where the rights filter runs for the picker's request. A new route argument follows the 2026-10-05 lesson in `memory/lessons.md`: `type` only in `args`, sanitized inside the callback, never a PHP internal as `sanitize_callback`.
- Decision (owner, 2026-12-21): the title is decoded once, in the route, as a plain decoding of the stored title, so every list gets it and no typographic change is applied. The client keeps rendering text, never HTML.
- Decision (owner, 2026-12-21): the layout guide above stands in for a design; the owner judges the result on the Local walk.
- Decision (owner, 2026-12-21): the walk runs on the owner's Local sandbox with about 150 published posts the agent generates with WP-CLI (dates spread over years, a few titles with "&", quotes and brackets). No real blog's content is used.
- Decision (owner, 2026-12-21): risk low. The run path does not change; a wrong list or title shows at once and reverts cleanly.
- Collision: story 172 changes the same step's actions and completion (`index.js`, the setup route). This story changes the picker (`first-review.js`) and the posts route. No order between them; whichever builds second rebases.
- hitl: the owner walks it on Local and merges.
- Filed 2026-12-21 at the owner's report of the first-review step ("the content is hard to read and we don't know which posts it relates to"), during the dbi services blog setup. Refined 2026-12-21: checked against the code and validated by agents outside the conversation, approved by the owner.
