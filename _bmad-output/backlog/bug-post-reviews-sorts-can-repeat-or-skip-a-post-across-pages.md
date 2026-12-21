---
id: 179
type: bug
title: "Post Reviews' sorts can repeat or skip a post across pages"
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

# Post Reviews' sorts can repeat or skip a post across pages

## Description

In Post Reviews, sorted by title, score, status or last reviewed (or left on the default sort), posts with equal sort values have no fixed order. The database may return such a post on page 1 and again on page 2, or on neither page. The owner sees a post twice or does not find one at all. Expected: every post appears on exactly one page for every sort.

## Reproduction

1. A site with more posts than one page holds, and several posts sharing a sort value, for example many never-reviewed posts, or many posts with the same score.
2. In Post Reviews, sort by score (then by title, status and last reviewed), and read every page in turn.
3. Actual: the order of posts with equal values is not defined, so a post can be on two pages or on none. Not reproduced here: the database may return a stable order by chance.
4. Expected: reading every page lists each post exactly once, whatever the sort.

## Cause Hypothesis

The query that lists the posts orders by the chosen column only. None of the sorts for title, score, status and last reviewed (nor the default) adds a second key, so the database is free to order equal rows differently from one page request to the next. The priority sort already ends on the post ID, and the two newest sorts carry a tie-break.

## Acceptance Criteria

1. **Every sort lists each post once across pages**
   **Given** more posts than one page holds, with equal sort values among them
   **When** the owner reads every page in turn under any sort and either direction
   **Then** each post appears on exactly one page
2. **The order is the same on every request**
   **Given** the same posts and the same sort
   **When** the same page is requested twice
   **Then** it lists the same posts in the same order
3. **Tests cover the condition found and fixed**
   **Given** the test suite
   **When** it runs
   **Then** a test that fails on the defect and passes on the fix covers equal sort values for each sort, and one covers the default sort
4. **Or: no change is needed, with proof**
   **Given** the reproduction
   **When** it is run on the current code
   **Then** the order is already fixed for equal values, or the report was mistaken, with the evidence recorded in Notes — this supersedes 1 to 3

## Boundaries

- Must not change: the order of posts whose sort values differ, in either direction.
- Must not change: the filters, the counts and the page size.

## References

- parent — none
- found by — the build of story 176 (Post Reviews shows each post's date); its files are not on this branch

## Notes

- Fact (read on this branch, 2026-12-21): in `PostQuality_DB::get_all_posts_with_scores()` (`postquality/includes/class-pqm-db.php`), the order map holds `score`, `reviewed_at` (also the default), `title` and `status`, each ordered by one expression and the direction only. The priority sort ends on `p.ID ASC`.
- Fact: stories 171 and 176 add an ID tie-break for their own new sorts (`date`, `modified`). They live on branches not yet on main, so this ticket does not rely on main's code for them. Whether the fix extends those branches' tie-break to the other sorts is for the builder to settle once they are merged.
- Not verified: the repeat or skip itself, on a live database.
- Assumption: severity P3 and risk low. The defect is intermittent and shows only on large lists with equal values; a revert is clean.
