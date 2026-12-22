---
id: 181
type: bug
title: "The first-review picker cannot find a post with an empty title by typing"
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

# The first-review picker cannot find a post with an empty title by typing

## Description

In the setup guide's first-review picker (story 171), a published post whose title is empty is listed as "(no title)". Typing "no title", or anything else, does not find it, because the search matches on the post's title and the title is empty. The post can be picked only while it is among the 20 newest shown before any typing. Expected: either the post can be found by typing, or the gap is accepted as too rare to matter. Decision: the gap stays, because the post is reachable another way and the case is rare.

## Reproduction

1. A site with a published post that has an empty title, and more than 20 newer published posts.
2. Open the setup guide's first-review step. The picker lists the 20 newest posts; the empty-title post is not among them.
3. Type "no title", or any part of the post's content. Actual: the list does not offer the post. Not run in a browser; read from the code.
4. Expected: the post can be found, or the limit is a decision.

## Cause Hypothesis

The picker sends `search` to the posts list (`pickPath()`, `src/setup/first-review.js` L56–57). The server keeps a row only when the folded, decoded title contains the folded search text (`postquality/includes/class-pqm-rest-api.php` L1126–1134). An empty title holds no text, so no search matches it. The label "(no title)" is added only on the screen, from `item.title || __( '(no title)', 'postquality' )` (`first-review.js` L77), after the server has answered.

## Acceptance Criteria

1. **A decision is recorded**
   **Given** a published post with an empty title beyond the 20 newest
   **When** the refinement settles the open question
   **Then** the ticket either says the gap stays (low-value edge case), or the post can be found by the way chosen
2. **Tests cover the condition found and fixed**
   **Given** the choice is to fix it
   **When** the tests run
   **Then** a test that fails on the defect covers a search that should find an empty-title post
3. **Or: no change is needed, with proof**
   **Given** the reproduction
   **When** it is run on the current code
   **Then** the post is found, or the decision is to leave it, with the evidence recorded in Notes — this supersedes 1 and 2

## Boundaries

- Must not change: the title match for posts that have a title (case and accents ignored, as story 171 built it).
- Must not change: the 20 newest shown before any typing.

## References

- parent — none
- found by — the 2026-12-21 build run, while building story 171 (the first-review picker)
- related — story 171

## Notes

- Fact (read on main at d7821ab, 2026-12-22): the picker's request is `POSTS_PATH` (`src/kit/runs.js` L15, `/post-quality/v1/posts`) plus `post_status=publish`, `orderby=date`, `order=desc`, `editable=1`, `per_page=20`, plus `search` when text is typed (`src/setup/first-review.js` L37–57). The server matches `search` on the decoded title only.
- Decision (owner's default of 2026-12-22, the session took the recommended option; overturn it in this PR): option (a), the gap stays. A published post with an empty title, beyond the 20 newest, that the owner wants as the first review is rare. The post is still reachable: it shows among the newest when recent, the owner can give it a title, or the first review can be run later from Post Reviews, which lists every post. Option (b), search by post ID, and option (c), match "no title", would add matching rules a user cannot guess: nobody knows to type an ID or the words "no title". The owner's rule of 2026-11-19 is little effort on low-value work.
- Criterion 3 applies (supersedes 1 and 2): no change is needed, and the proof is the two ways to reach the post below. Criterion 1 is met by this decision; criterion 2 does not apply because nothing is fixed.
- Fact (read on the worktree at origin/main, 2026-12-22), way 1: Post Reviews lists a post with an empty title and a Review can be started on it. The list query has no title filter without a search: `PostQuality_DB::get_all_posts_with_scores()` filters title only through `search` (`postquality/includes/class-pqm-db.php` L362–364), and the REST list applies none when `search` is empty (`postquality/includes/class-pqm-rest-api.php` L1131–1134 filter only if a needle is set). The title cell renders `item.title` as the link text, so an empty title shows a blank link, not "(no title)" (`src/post-reviews-table.js` L277–283; the picker's "(no title)" label is only in `src/setup/first-review.js` L78). The row still has its checkbox for bulk Review (L257–271), a Details toggle (L335 onward) and the row's Review actions. The run endpoint accepts any published or pending post and does not read the title (`postquality/includes/class-pqm-rest-api.php` L784–791). A blank title cell is a small finding of its own, not filed here.
- Fact, way 2: the setup guide's first review can be skipped and run later (story 172). Skip is offered on the review step once a production URL is saved and the setup is open (`src/setup/index.js` L369–371); it posts `review_skipped` and completes the setup (L32–35); the skipped line says "run the first review any time, here or from the n8n Workflow page" (L118–121).
- Assumption: severity P3, risk low. Another way to reach the post exists (it shows among the newest, or the owner titles it).
- Dropped: 2026-12-22, no change needed; the decision above stands, the gap is accepted. Dropped on the owner's refine request and the recorded decision.
