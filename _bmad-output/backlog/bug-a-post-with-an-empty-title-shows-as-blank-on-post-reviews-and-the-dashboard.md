---
id: 184
type: bug
title: "A post with an empty title shows as blank on Post Reviews and the Dashboard"
parent: none
covers: []
after: []
assignee: ""
refined: true
hitl: false
risk: low
severity: P3
estimate: ""
---

# A post with an empty title shows as blank on Post Reviews and the Dashboard

## Description

On the Post Reviews page, a post whose title is empty shows a blank link in the Post cell. There is nothing to see or click by name, and a screen reader meets a link with no name. The row's checkbox label ends the same way: "Select: " with nothing after it. After a bulk review, the report lines for that post begin with ": ". The first-review picker in the setup guide shows "(no title)" for the same post, and so does WordPress's own Posts list. The Dashboard's Fix next queue has the same blank heading and button names. Expected: every place on Post Reviews and the Dashboard that names the post says "(no title)", the same as the picker.

## Reproduction

1. A site with a post that has an empty title, in a status Post Reviews lists, that the viewer can edit.
2. Open Post Reviews and find that post's row.
3. Actual: the Post cell holds a link with no text, and the row's checkbox is named "Select: ". Select the row and start "Review selected": the report line reads ": Review requested". Not run on a site; read from the code.
4. Expected: the link reads "(no title)" and opens the same place as for a titled post; the checkbox is named "Select: (no title)"; the report line reads "(no title): Review requested".

## Cause Hypothesis

The posts route returns the stored title as is, so an empty title stays empty. The Post Reviews table and the bulk bar print that value with no fallback. The setup picker adds "(no title)" on the screen itself, so the screens disagree.

## Acceptance Criteria

1. **The row names a post with an empty title**
   **Given** a post with an empty title on Post Reviews
   **When** the list is shown
   **Then** the Post cell reads "(no title)", as the link text when the viewer can edit the post, as plain text when not
2. **The link still goes to the same place**
   **Given** that row
   **When** the link is followed
   **Then** it opens the post's editor, as for a titled post
3. **The checkbox has a name**
   **Given** an untitled row that can be selected
   **When** a screen reader reads its checkbox
   **Then** the name is "Select: (no title)"
4. **The bulk report names the post**
   **Given** an untitled post is in a "Review selected" batch
   **When** the batch reports its outcome
   **Then** that post's line begins with "(no title): ", never with ": "
5. **The Dashboard queue names the post**
   **Given** an untitled post in the Dashboard's Fix next queue
   **When** the queue is shown
   **Then** its heading reads "(no title)", and its buttons are named "Review: (no title)" and "Open in Editor: (no title)"
6. **A title of only spaces counts as empty**
   **Given** a post whose title is only spaces
   **When** any of the places above shows it
   **Then** it shows "(no title)"
7. **Titled posts are unchanged**
   **Given** a post with a title
   **When** any of these places shows it
   **Then** the text, labels, bulk lines, search, sorting and the stored title are as before
8. **The setup picker uses the same rule**
   **Given** the first-review picker
   **When** it shows an untitled or space-only post
   **Then** it reads "(no title)", from the same rule as the other places
9. **Tests cover the condition found and fixed**
   **Given** the fix is in place
   **When** the tests run
   **Then** tests that fail on the defect cover criteria 1, 3, 4, 5 and 6
10. **Or: no change is needed, with proof**
   **Given** the reproduction
   **When** it is run on the current code
   **Then** the names show, with the evidence recorded in Notes; this supersedes 1 to 9

## Boundaries

- In scope: the places on Post Reviews that print a post's title (criteria 1 to 4), the Dashboard's Fix next queue (criterion 5), and the first-review picker (criterion 8), all through one shared rule.
- Out of scope: any other screen. None other reads a post title (see Notes).
- Must not change: the stored post title, the REST response, and the title match and sorting used by search and the Title column.
- Must not change: the row's other cells and actions, and the string "(no title)" and its text domain (no new string).

## References

- parent — none
- found by — the refinement of bug 181 on 2026-12-22, by reading the code; not reproduced on a site
- related — bug 181 (the first-review picker and an empty title; dropped, it names this as "a small finding of its own")
- copy rules — `docs/brand.md`

## Notes

- Fact (2026-12-22, main at 113da7e plus branch `chore/file-blank-title-link`, which only adds this ticket): the Post cell renders `item.title` as the link text when the row has an edit link, and as plain text otherwise, with no fallback (`src/post-reviews-table.js` L277–283).
- Fact (same state): the row's checkbox label is built from `item.title`, so it reads "Select: " for an empty title (`src/post-reviews-table.js` L264–268). The checkbox exists only when the row has an edit link (L262).
- Fact (same state): the bulk bar copies `title` from the selection (L53–55) and prints it in each report line, `"%1$s: %2$s"` (`src/post-reviews/bulk-bar.js` L24–33, title at L31). With an empty title the line begins with ": ".
- Fact (same state): the posts route passes the stored title through `decode_title()` only, with no fallback and no trim (`postquality/includes/class-pqm-rest-api.php` L1185; `decode_title()` at L1003–1005, `html_entity_decode` alone). Run on `"   "` it returns the three spaces. The query selects `p.post_title` as is (`postquality/includes/class-pqm-db.php` L417).
- Fact (same state): the setup picker labels the post `item.title || __( '(no title)', 'postquality' )` (`src/setup/first-review.js` L78); its test is at `tests/js/setup-first-review.test.js` L650. That test covers `''` only, not spaces.
- Fact (same state): every other place that reads a post title from the REST data, by grep of `.title` under `src/`:
  - `src/dashboard/fix-next-queue.js` L46 (heading), L79 ("Review: %s" label), L96 ("Open in Editor: %s" label): in scope (decision below).
  - `src/setup/index.js` L488: a setup step's title, not a post title. Not affected. L533 and L549: also step titles.
  - `src/post-reviews/detail-panel.js`, `src/post-reviews/result-view.js` and `src/meta-box/` never read a post title. Not affected.
- Decision (2026-12-22, session under the owner's default-recommended rule): fix in the display, on the client. The stored title, the REST response, search and sorting stay unchanged.
- Decision (2026-12-22, session under the owner's default-recommended rule): the Dashboard's Fix next queue is in scope, not a follow-up ticket: same defect, same data, one helper; a second ticket would cost more than the three call sites. Its test is `tests/js/fix-next-queue.test.js`, which fits (its post factory sets `title` at L44).
- Decision (2026-12-22, session under the owner's default-recommended rule): scope is every place on Post Reviews that prints a post's title to the user or a screen reader: the title link or plain text, the checkbox label, and the bulk-bar report lines. The bulk bar is a criterion, not a note.
- Decision (2026-12-22, session under the owner's default-recommended rule): the text is the existing translated string `(no title)`, as WordPress's Posts list shows. No new string.
- Decision (2026-12-22, session under the owner's default-recommended rule): a title of only spaces counts as empty; the rule trims before testing. The code gives no reason against it: `decode_title()` does not trim, and the picker's `item.title || …` would show a blank for spaces, so it changes too.
- Decision (2026-12-22, session under the owner's default-recommended rule): one shared helper holds the rule, used by the table (link, plain text, checkbox label), the bulk-bar report line, the Dashboard queue, and the setup picker (a clean reuse: one line at `first-review.js` L78, which already imports from `../kit/copy`). It lives in `src/kit/copy.js`, the file both React pages share for common copy (it already holds `OPEN_IN_EDITOR`, `statusLabel`); no new kit file.
- Note (builder guidance): the bulk bar should apply the helper where it builds the line, or where the selection is copied; either is one place. Tests extend `tests/js/post-reviews-table.test.js` (its `item( id, title, values )` factory and the `selectBoxes()` helper at L388 already exist): a row with `title: ''` and one with `'   '` render a link named "(no title)"; the checkbox's accessible name is "Select: (no title)"; a batch with an untitled post reports "(no title): Review requested". That file has no bulk-report test yet, so the builder adds one. Extend `tests/js/fix-next-queue.test.js` with an untitled post (heading and both button names), and `tests/js/setup-first-review.test.js` L650 with a space-only title. Jest, jsdom.
- Decision (2026-12-22, session under the owner's default-recommended rule): route full, because the change touches five source files (`src/kit/copy.js`, `src/post-reviews-table.js`, `src/post-reviews/bulk-bar.js`, `src/setup/first-review.js`, `src/dashboard/fix-next-queue.js`), plus tests. No schema, REST or template change.
- Assumption: severity P3, risk low. The post is still reachable by its row's other controls, and an empty title is rare.
