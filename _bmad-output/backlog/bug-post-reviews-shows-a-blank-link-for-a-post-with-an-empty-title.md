---
id: 184
type: bug
title: "Post Reviews shows a blank link for a post with an empty title"
parent: none
covers: []
after: []
assignee: ""
refined: false
hitl: false
risk: low
severity: P3
estimate: ""
---

# Post Reviews shows a blank link for a post with an empty title

## Description

On the Post Reviews page, a post whose title is empty shows a blank link in the Post cell. There is nothing to see or click by name, and a screen reader meets a link with no name. The row's checkbox label ends the same way: "Select: " with nothing after it. The first-review picker in the setup guide shows "(no title)" for the same post, and so does WordPress's own Posts list. Expected: the Post cell shows "(no title)" as the link text, the same as the picker.

## Reproduction

1. A site with a post that has an empty title and a review (or none), in a status Post Reviews lists.
2. Open Post Reviews and find that post's row.
3. Actual: the Post cell holds a link with no text. Not run on a site; read from the code.
4. Expected: the link reads "(no title)" and opens the same place as for a titled post.

## Cause Hypothesis

The posts route returns the stored title as is, so an empty title stays empty. The Post Reviews table prints that value as the link text and has no fallback. The setup picker adds "(no title)" on the screen itself, so the two screens disagree.

## Acceptance Criteria

1. **The row names a post with an empty title**
   **Given** a post with an empty title on Post Reviews
   **When** the list is shown
   **Then** the Post cell's link text is "(no title)", the same words as the setup picker
2. **The link still goes to the same place**
   **Given** that row
   **When** the link is followed
   **Then** it opens the post's editor, as for a titled post
3. **The checkbox has a name too**
   **Given** that row can be selected
   **When** a screen reader reads its checkbox
   **Then** the label reads "Select: (no title)"
4. **Titled posts are unchanged**
   **Given** a post with a title
   **When** the list is shown
   **Then** the link text, the checkbox label, search, sorting and the bulk-review messages are as before
5. **Tests cover the condition found and fixed**
   **Given** the fix is in place
   **When** the tests run
   **Then** a test that fails on the defect covers a row with an empty title
6. **Or: no change is needed, with proof**
   **Given** the reproduction
   **When** it is run on the current code
   **Then** the link shows a name, with the evidence recorded in Notes — this supersedes 1 to 5

## Boundaries

- Must not change: the stored post title, and the title match and sorting used by search and the Title column.
- Must not change: the setup picker's label, which is the wording to match.
- Must not change: the row's other cells and actions.

## References

- parent — none
- found by — the refinement of bug 181 on 2026-12-22, by reading the code; not reproduced on a site
- related — bug 181 (the first-review picker and an empty title; dropped, it names this as "a small finding of its own")

## Notes

- Fact (2026-12-22, main at 113da7e): the Post cell renders `item.title` as the link text when the row has an edit link, and as plain text otherwise, with no fallback (`src/post-reviews-table.js` L277–283).
- Fact (2026-12-22, main at 113da7e): the row's checkbox label is built from `item.title` too, so it reads "Select: " for an empty title (`src/post-reviews-table.js` L264–268).
- Fact (2026-12-22, main at 113da7e): the posts route passes the stored title through `decode_title()` only, with no fallback (`postquality/includes/class-pqm-rest-api.php` L1185; `decode_title()` at L1003–1005). The database query selects `p.post_title` as is (`postquality/includes/class-pqm-db.php` L417).
- Fact (2026-12-22, main at 113da7e): the setup picker labels the same post `item.title || __( '(no title)', 'postquality' )` (`src/setup/first-review.js` L78).
- Fact (2026-12-22, main at 113da7e): the Details panel has no heading built from the post title; `src/post-reviews/detail-panel.js` and `src/post-reviews/result-view.js` never read `item.title`. So the Details panel is not affected. The bulk bar copies `title` from the selection into its result messages ("{title}: Review requested", `src/post-reviews/bulk-bar.js` L29–31, L53–55), so with an empty title they begin with ": ".
- Assumption: severity P3, risk low. The post is still reachable by its row's other controls, and an empty title is rare.
- Assumption: the fallback is best applied where the table shows the title, so the REST value, search and sorting stay on the stored title. The builder decides, and may also use it in the bulk messages (criterion 4 then needs a matching line).
- Assumption: the wording "(no title)" and its text domain `postquality` are the same as the picker's, so the existing translation is reused.
