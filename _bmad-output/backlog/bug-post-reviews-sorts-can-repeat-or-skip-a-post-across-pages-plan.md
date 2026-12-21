---
title: "Every Post Reviews sort ends on the post ID, so a post sits on one page only"
type: 'bugfix'
ticket: 179
created: '2026-12-21'
status: 'built'
baseline_revision: '1c81179'
route: 'oneshot'
route_source: 'auto'
review: 'quick'
review_source: 'pinned'
lenses_ran: ['quick']
review_loop_iteration: 1
context: ['{project-root}/_bmad-output/backlog/bug-post-reviews-sorts-can-repeat-or-skip-a-post-across-pages.md']
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** `get_all_posts_with_scores()` orders `score`, `reviewed_at` (the default, and the fallback for an unknown value), `title` and `status` by one key (`class-pqm-db.php` L354–362). Under `LIMIT … OFFSET`, tied rows have no defined order, so a post can sit on two pages or on none. The big tie blocks are never-reviewed posts (NULL score and last review, status rank 99) and duplicate titles.

**Approach:** One rule for every sort but `priority`: the key, then `p.ID` in the same direction. `date` and `modified` already follow it (stories 171, 176), so they join `$order_map` and their special cases go. `priority` keeps its fixed list, which already ends on `p.ID ASC`.

## Boundaries & Constraints

**Always:** the tie-break takes the sort's own direction; the `date`, `modified` and `priority` ORDER BY strings stay byte-identical.

**Never:** change the order of posts whose values differ, the filters, the count query or the page size; touch the REST route, its args or payload, the JS, or the cron's `get_posts_needing_review()`.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|--------------|---------------------------|----------------|
| Each sort, both directions | `orderby` score, reviewed_at, title, status; asc / desc | ORDER BY is exactly `<key> <DIR>, p.ID <DIR>` | No error expected |
| Default | no `orderby` | `latest_reviewed DESC, p.ID DESC` | No error expected |
| Unknown sort | `orderby=evil&order=sideways` | same as the default | Clamped, 200 |
| Already stable | `date`, `modified` (both directions), `priority` | unchanged, byte for byte | No error expected |
| Batch scan | `search=x&orderby=score&order=asc` | the batch's ORDER BY ends on `p.ID ASC` | No error expected |

**Decided (session, under the owner's standing go for recommended options, 2026-12-21):** the plan is approved as written, kept whole (one goal). Open question 1: the exact ORDER BY checks in the harness are the proof, and one page-1/page-2 load under `orderby=score` joins the next Local walk. Open question 2: no release-note line (a site has nothing to do).

</frozen-after-approval>

## Code Map

- `postquality/includes/class-pqm-db.php` -- `$order_map` L354–359, `$order_sql` L360–362, `date`/`modified` special cases L363–370 (delete), `ORDER BY {$order_sql}` L409, docblock L265–266 and L276–277. Count query L373–383 has no ORDER BY. `priority_order_sql()` L252–257 stays as it is.
- `postquality/includes/class-pqm-rest-api.php` -- `list_posts_callback()` is the only caller: the paged path at L1115, and the batch scan at L1117–1143. The batch scan pages 100 rows at a time by offset, so an unstable sort could keep a row twice or skip one. The picker sends `date` (`src/setup/first-review.js` L42), which is already stable; the fix covers every other sort. This file stays unchanged. Other callers of `GET /posts`: the Dashboard queue (`priority`), the meta box (`post_id`), and the stat tile link (`score asc`, which gets the fix). `n8n-workflow.json`: no `/posts`.
- `tests/harness/rest-posts-harness.php` -- `limit_args()` L148, `list_with()` L412, `pick_request()` L928. The substring checks at L299, L332, L351, L487, L490 and L951 stay true. The exact checks for `date` (L968–979), `modified` (L1048–1050) and `priority` (L660–668) must stay green. **L1053–1054 asserts that the default sort has no `p.ID` (a boundary of story 176); this bug reverses that check on purpose.**
- `memory/admin-ui-rebuild.md` -- line 3: the 5.3 paragraph, and 176's "`p.ID` tie-break (same direction)".

## Tasks & Acceptance

**Execution:**
- [x] `postquality/includes/class-pqm-db.php` -- add `'date' => 'p.post_date'` and `'modified' => 'modified_gmt'` to `$order_map`, with a comment naming 171 and 176. Outside `priority`, `$order_sql` becomes `"{$order_col} {$order_dir}, p.ID {$order_dir}"`, with the comment "Bug 179: the ID breaks ties, so paging lists each post once". Delete L363–370. Update the docblock -- one rule, in the one place every caller goes through
- [x] `tests/harness/rest-posts-harness.php` -- add `order_by(array $prepared): string`, which returns the clause between `ORDER BY ` and `LIMIT`, trimmed. Add a "Tie-break (bug 179)" block with one exact-equality check per matrix row: 4 sorts × 2 directions, the default, the unknown sort, `date` and `modified` in both directions, `priority`, and the batch. Change L1053–1054 to expect `latest_reviewed DESC, p.ID DESC` -- AC3: the sort, default, unknown and batch rows fail before the fix; the `date`, `modified` and `priority` rows guard the fold
- [x] `memory/admin-ui-rebuild.md` -- add one sentence to the 5.3 paragraph: every sort but `priority` ends on `p.ID` in its own direction (bug 179, 2026-12-21), so a post sits on exactly one page. 176's aside points to that sentence -- what is true now

**Acceptance Criteria:**
- Given equal sort values across more than one page, when every page is read under any sort and either direction, then each post appears once, and a repeated request returns the same order (ticket AC1, AC2): `p.ID` is unique, so the order is total.
- Given posts whose values differ, when listed, then their order is as before (the first key is unchanged).

## Design Notes

**Direction: the sort's own.** This is 171's and 176's pattern. Desc then lists the posts in the exact reverse of asc, ties included. `priority` ends on `p.ID ASC` only because its whole list is fixed ascending. Nothing in the code calls for a different direction.

**Proof by SQL shape:** the stub database runs no SQL, so the harness asserts the clause. Unverified, from memory of MySQL's manual ("LIMIT Query Optimization"): tied rows may come back in a different order from one plan or `LIMIT` to the next. A unique last key settles it either way.

Skipped: a tie-break in the cron's `get_posts_needing_review()` (it runs one `LIMIT` and does not page) — add it when a scheduled run is seen re-picking posts.

**Records:** no line in `docs/user-paths.md`. `unreleased.md` gets no line unless Q2 says otherwise.

**Refinement:** the ticket is `refined: false`, and step 1 does not gate on that. Two Notes are settled here. 171 and 176 are now on main (`69c2428`, `cd7e388`), so this fix extends their tie-break. AC4 does not apply: L354–362 carry no second key.

## Open Questions

1. **How AC3 is proven.** (a, recommended) The exact ORDER BY checks above, which fail before the fix and pass after; one sanity load (`orderby=score`, pages 1 and 2) joins the next combined Local walk. (b) A paging check on Local before merging: more work, and it tests MySQL rather than our code.
2. **Release note.** (a, recommended) None: there is nothing for a site to do, and the change is none of the DoD's kinds (bug 174's fix had no line). (b) One line: "Post Reviews lists each post on one page only, whatever the sort. Nothing to do." (bugs 59 and 141 had such lines).

## Implementation Notes

- Deviation (workspace rule, 2026-10-16): the session runs from the workspace root, so bmad-build was rendered by hand and its steps followed; subagents stood in for the skill's dispatches: investigation and plan on Opus, the implementer and its patch round on Sonnet, the quick review lens on Opus (owner rule 2026-12-07). Built in a git worktree. The plan checkpoint and the review triage were decided by the session under the owner's standing go for recommended options (2026-12-21).
- Verification after the patch round (session): `php -l` clean; 27 harnesses green (`rest-posts-harness.php` at 279 checks); `npm run test:unit` 15 suites, 335 tests; `npm run lint:js` clean; `npm run build` compiles; every touched file LF.
- Fail before, pass after (implementer): with only the `class-pqm-db.php` change undone, 12 of the new exact-clause checks fail (the 8 sort and direction checks, the default, the unknown sort, the batch, and the changed default-order check); the `date`, `modified` and `priority` checks pass on both, which shows the move into the map changed nothing.
- Seen on a real database the same day (the session's Local walk of story 176 on the showcase, 59 posts with groups of four equal dates): `orderby=modified` over three pages listed each post once. The four older sorts were not loaded on Local; their proof is the clause text (`p.ID` is unique).
- Open: one page-1/page-2 load under `orderby=score` in the next Local walk.

- Route: oneshot by the house rule (about 40 lines, 3 files, no schema, REST or template change). Deviation: the plan keeps Boundaries, the matrix and the Code Map, because the coordinator asked for a cited investigation and the fix reverses a check of story 176. Status stays `draft` until the questions are answered. The investigation and this draft were done by a subagent (Opus); bmad-build was rendered by hand (workspace rule, 2026-10-16).

## Plan Change Log

## Review Triage Log

| # | Lens | Finding | Verdict | Evidence | Route |
|---|------|---------|---------|----------|-------|
| 1 | quick | `order_by()` in the harness takes the first `ORDER BY`, a subquery's if one ever appears | low | No subquery has one today; now `strrpos` | patch |
| 2 | quick | A check label leaves out the sort key | low | Label now names key and direction | patch |
| 3 | quick | The REST docblock names the tie-break for `modified` only | low | True but incomplete; the plan's Never list keeps the REST file untouched | reject |
| 4 | quick | The `$orderby` docblock list omits `date` and `modified` | low | Added (comment only) | patch |

## Verification

**Commands:**
- `php -l` on both touched PHP files -- expected: no syntax errors
- `for f in tests/harness/*.php; do php "$f" || break; done` -- expected: all green. Before the fix, the new block's sort, default, unknown and batch checks fail
- `npm run test:unit` -- expected: green (no JS touched)
