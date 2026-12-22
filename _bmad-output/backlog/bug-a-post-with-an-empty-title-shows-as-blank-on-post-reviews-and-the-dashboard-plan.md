---
title: 'A post with an empty title shows as blank on Post Reviews and the Dashboard'
type: 'bugfix'
ticket: '184'
created: '2026-12-22'
status: in-review
baseline_revision: 'a395260'
route: 'full'
route_source: 'auto'
review: ''
review_source: ''
lenses_ran: []
review_loop_iteration: 0
context: ['{project-root}/memory/admin-ui-rebuild.md']
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** A post with an empty (or spaces-only) title prints as nothing on Post Reviews (link text, checkbox name "Select: ", bulk report line ": Review requested") and on the Dashboard's Fix next queue (heading, "Review: " and "Open in Editor: " button names). The setup picker already says "(no title)" for `''`, so the screens disagree, and a screen reader meets a link with no name.

**Approach:** One helper in `src/kit/copy.js` holds the rule (blank after trimming → the existing translated "(no title)"); the table, the bulk report line, the Dashboard queue and the setup picker all call it. Client-side display only.

## Boundaries & Constraints

**Always:** The existing msgid `(no title)`, text domain `postquality`, no new string. A non-blank title is returned exactly as given (no trimming of what is shown), so labels, search, sorting and the stored title stay as before. The link target is unchanged.

**Never:** No PHP, REST, schema or template change. No change to the title match or sorting used by search and the Title column. No fallback applied to `edit_link`, other cells or actions. No helper outside `src/kit/copy.js`, no new kit file.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|--------------|---------------------------|----------------|
| Empty | `title: ''` | "(no title)" in link, checkbox name "Select: (no title)", bulk line "(no title): Review requested", queue heading and both button names | No error expected |
| Spaces only | `title: '   '` | the same as Empty | No error expected |
| Null / undefined | `title: null` or key absent | "(no title)", no throw | No error expected |
| Normal title | `title: 'My post'` | unchanged everywhere: "My post", "Select: My post", "My post: Review requested" | No error expected |
| Title "0" | `title: '0'` | "0" (a non-empty string; not treated as empty) | No error expected |
| Entity-decoded title | `title: 'A & B'` (server already decoded) | "A & B", unchanged | No error expected |
| No edit link | empty title, `edit_link: null` | plain text "(no title)", no link, no checkbox | No error expected |

</frozen-after-approval>

## Code Map

- `src/kit/copy.js` -- file both React pages share for common copy (`OPEN_IN_EDITOR`, `statusLabel`); gets the helper, appended at the end. Already imports `__`.
- `src/post-reviews-table.js` L268 (checkbox `aria-label` arg), L280 (link text), L282 (plain text); import at L68 (`import { STATUS_NONE } from './kit/copy';`).
- `src/post-reviews/bulk-bar.js` L31 (`result.title` in `outcomeLine()`); the selection copy at L53–55 is left alone. No import from `../kit/copy` yet (it imports `isConnected` from `../kit/runs`).
- `src/dashboard/fix-next-queue.js` L46 (heading), L79 and L96 (button label args); import at L14 (`OPEN_IN_EDITOR, commandLabel`).
- `src/setup/first-review.js` L78 `label: item.title || __( '(no title)', 'postquality' )`; import at L27 (`statusLabel`). After the change `__` may be unused in that file: check before dropping the import (lint says).
- Tests: `tests/js/post-reviews-table.test.js` (`item( id, title, values )` L153, `open()` L204, `selectBoxes()` L375); `tests/js/fix-next-queue.test.js` (`row()` factory sets `title` at L44); `tests/js/setup-first-review.test.js` L650 (existing `''` row).

## Tasks & Acceptance

**Execution:**
- [ ] `src/kit/copy.js` -- append `postTitle( title )` (body in Design Notes) with a docblock -- the one rule.
- [ ] `src/post-reviews-table.js` -- import `postTitle`; wrap `item.title` at L268, L280, L282 -- link, plain text and checkbox name.
- [ ] `src/post-reviews/bulk-bar.js` -- import `postTitle` from `../kit/copy`; `outcomeLine()` passes `postTitle( result.title )` (one place, covers every report line).
- [ ] `src/dashboard/fix-next-queue.js` -- import `postTitle`; wrap `item.title` at L46, L79, L96.
- [ ] `src/setup/first-review.js` -- L78 becomes `label: postTitle( item.title )`; drop the `__` import only if now unused.
- [ ] `tests/js/post-reviews-table.test.js` -- tests below.
- [ ] `tests/js/fix-next-queue.test.js` -- test below.
- [ ] `tests/js/setup-first-review.test.js` -- test below.
- [ ] `memory/admin-ui-rebuild.md` -- one line (see Design Notes).

**Tests to add (each must fail on a395260, checked as bug 137's plan did):**
- `post-reviews-table.test.js`: (a) `test.each( [ [ '' ], [ '   ' ], [ null ] ] )` an untitled row renders a link whose text is "(no title)", `href` equal to the item's `edit_link` (criteria 1, 2, 6), and `selectBoxes()` equals `[ 'Select: (no title)' ]` (3, 6); (b) an untitled row with `edit_link: null` renders "(no title)" as plain text in `.pqm-cell-title`, no `<a>`; (c) a titled row and a `'0'` title keep "Select: My post" / link text "0" (7); (d) a bulk batch: select the untitled row, click "Review selected", confirm in the modal, and the report line reads "(no title): Review requested" (4, 6) — no bulk-report test exists yet, so the builder reads the modal's markup in `bulk-bar.js` and mocks the POST /trigger-review answer as the file's other tests do; a titled post's line still reads "My post: Review requested".
- `fix-next-queue.test.js`: an untitled row (`''` and `'   '`) shows heading "(no title)" and buttons named "Review: (no title)" and "Open in Editor: (no title)" (5, 6); a titled row is unchanged (7).
- `setup-first-review.test.js`: extend L650's test with a `'   '` post (label "(no title)") (8).

**Acceptance Criteria:**
- Given the ticket's criteria 1–9, when `npm run test:unit` runs, then the new rows pass and fail on the baseline.
- Given a titled post, when any of the four screens shows it, then output is byte-identical to before.

## Implementation Notes

Built by hand from the workspace root (owner rule 2026-10-16): the session rendered bmad-build and dispatched a Sonnet implementer and an Opus review lens in place of the skill's own dispatches.

Plan approved (session, under the owner's default-recommended rule, 2026-12-22): both open questions taken as recommended (a title with content is returned untrimmed; the rule is applied in `outcomeLine()`).

Plan written from `a395260` against the render folder `postquality-plugin-c71d8dde7705/82e84749062eb7f8fef2` (read from the main clone: `_bmad/render/` is not in the worktree).

Built 2026-12-22 as planned. Differences: (1) `post-reviews-table.test.js`'s `Modal` mock returned null, so the bulk confirmation could not be clicked; it now renders its children as `.mock-modal` (only present while open, no other test affected). (2) No baseline worktree (owner instruction): the "fails on a395260" proof is a mutation, `postTitle` returning its argument unchanged: 8 tests fail (the three untitled-link cases `''`, `'   '`, null; the plain-text row; the bulk report; the queue's two cases; the picker's extended test), the titled/"0" tests pass as they should. Helper restored, all green. (3) `eslint --fix` formatted the new test code and one JSX line in the table.

## Plan Change Log

## Review Triage Log

- **Quick lens (Opus, 2026-12-22):** no defect. It reran 352 tests and two mutants: old behaviour, 8 tests fail; trim dropped (`title.trim()` returned), 5 fail.
  - Patched: (1) a test pins that a real title is returned exactly as given (`' My post '` link text and `'Select:  My post '`); it fails with `postTitle` returning `title.trim()`. (2) the titled queue row also asserts the editor button's accessible name `'Open in Editor: Post 1'`. (3) `memory/admin-ui-rebuild.md`, story 171's line: an empty title stays empty on the server and the screens print it through `postTitle()` (bug 184), not "(no title)" from the route.
  - Rejected: a title made only of zero-width characters (U+200B and the like) still reads blank; WordPress's own Posts list does the same, and the ticket's rule is "empty or spaces".
  - Recorded: the server's trigger-review success message carries the raw title, but no screen shows it.

## Design Notes

**Helper** (end of `src/kit/copy.js`):

```js
/**
 * A post's title as the screens show it (bug 184): a title that is empty,
 * spaces only, or missing reads "(no title)", as WordPress's Posts list
 * does. A real title is returned exactly as given.
 *
 * @param {string|null|undefined} title Post title, already entity-decoded by the server.
 * @return {string} The title, or the translated "(no title)".
 */
export function postTitle( title ) {
	return typeof title === 'string' && title.trim()
		? title
		: __( '(no title)', 'postquality' );
}
```

`__()` runs at call time (as in the picker today), so it needs no import change in `copy.js`. The msgid and domain are those of `first-review.js` L78, so the translation catalogue gains no string; the picker's own call goes away, leaving one occurrence in `copy.js`.

**Why not the server:** the REST route returns the stored title (`decode_title()` alone) and search/sorting use it; a fallback there would change the response and the Title column's match. The ticket decided display-side.

**Why the bulk line, not the selection copy:** `outcomeLine()` is the only place the title is printed; one call there covers every report line.

**Skipped:** a PHP twin of the helper — add when a server-rendered screen prints a post title. A separate `isBlankTitle()` export — add when a second consumer needs the test without the text.

**Release notes: none.** The Definition of Done asks for a line only for "a change existing sites meet without being told (a new default, a new permission, a removed screen, a workflow re-import)". A blank link becoming "(no title)" is a display fix users meet without needing to act or learn anything; no upgrade step. I see no reason to disagree with the owner's view.

**Memory: yes, one line** in `memory/admin-ui-rebuild.md` (the page that records `src/kit/` conventions): "A post's title is printed through `postTitle()` in `src/kit/copy.js` (bug 184, 2026-12-22); never print `item.title` raw." It is a convention a later screen would otherwise break. No other memory file.

## Verification

**Results (2026-12-22):** `npm ci --offline` ok; `npm run lint:js` clean; `npm run test:unit` 15 suites, 352 tests pass (343 before); `npm run build` compiled successfully; `(no title)` with domain `postquality` occurs once under `src/` (`src/kit/copy.js`); PHP untouched, harness sweep not run.

**Commands:**
- `npm run lint:js` -- expected: clean (watch the unused `__` import in `first-review.js`).
- `npm run test:unit` -- expected: all pass, the new rows included.
- `npm run build` -- expected: succeeds.
- PHP is not touched, so `php -l` and the harness sweep are not required; running `for f in tests/harness/*-harness.php; do php "$f" || break; done` is harmless.
- Baseline check: with the three test files copied onto a detached worktree of `a395260`, the new rows fail there (as in bug 137's plan); record it in Implementation Notes.

**Manual checks (if no CLI):**
- None required (the ticket records that the defect was read from code, not reproduced on a site). Optional on Local: an untitled draft-turned-published post shows "(no title)" on Post Reviews, in the bulk report and in the Fix next queue.

## Open questions

1. **Return the title untrimmed when it has content** (recommended) vs trim it. Recommended: untrimmed, so criterion 7 ("as before") holds to the byte; the ticket only says the rule trims "before testing".
2. **Bulk-bar place:** `outcomeLine()` (recommended, one call) vs the selection copy at L53–55; the ticket allows either.
3. None blocking.
