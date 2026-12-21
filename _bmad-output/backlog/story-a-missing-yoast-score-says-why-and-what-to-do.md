---
id: 173
type: story
title: "A missing Yoast score says why and what to do"
parent: none
covers: []
after: []
assignee: ""
refined: true
hitl: true
risk: low
estimate: ""
---

# A missing Yoast score says why and what to do

## Description

When Yoast SEO is active, Post Reviews shows a Yoast SEO column. Yoast computes a post's SEO and readability scores in the editor and stores them only when the post is saved from it, and an SEO score only when the post has a focus keyphrase. On a blog whose posts predate Yoast, almost every row shows a grey "—". The explanation exists only as a native browser tooltip on that dash ("No Yoast analysis yet. Open the post in the editor to generate one."). It appears after a mouse hover delay, never with the keyboard or on a touch screen. It tells the owner to open the post, when the post must be updated for Yoast to store its scores. A post with a readability score but no SEO score shows "SEO —" with the tooltip "Yoast SEO score", which does not say that the focus keyphrase is missing. After this story, one help beside the column's header explains each missing score and what to do. The owner can open it with a mouse, the keyboard or a touch screen, and a screen reader hears what each dash stands for. The agent prepares the test posts on the owner's Local sandbox; the owner looks and merges.

## Acceptance Criteria

1. **The column's help explains a missing score**
   **Given** Post Reviews with the Yoast SEO column shown, whether or not any row lacks a score
   **When** the owner opens the help beside the column's header, with a mouse, the keyboard or a tap
   **Then** it says that a dash means Yoast has stored no score for the post, that Yoast stores its scores when the post is updated in the editor with Yoast active, and what to do: open the post in the editor and update it
   **And** it says that a missing SEO score beside a readability score usually means the post has no focus keyphrase: set one in the editor and update the post
2. **The help behaves like a help**
   **Given** the help beside the column's header
   **When** the owner uses it with the keyboard or a screen reader
   **Then** its button has a name that says what it explains, Escape closes it and returns the focus to the button, and opening it does not change the column's width or move the table
3. **Each dash says what it stands for**
   **Given** a row with a missing Yoast score: a bare "—" when both are missing, "SEO —" or "Readability —" when one is
   **When** the owner points at it
   **Then** its hover text names what is missing: "No Yoast scores", "No Yoast SEO score" or "No Yoast readability score". It no longer says to open the post to generate one
   **And** a screen reader reading the row hears the same words, not a bare dash
4. **A stored zero reads as missing**
   **Given** a post whose stored Yoast score is zero
   **When** its row shows in the Yoast SEO column
   **Then** that score shows as a dash with the same words, as Yoast's own posts list reads a zero as not available
5. **Scores present**
   **Given** a post with both scores
   **When** the owner points at a badge
   **Then** it names the score as today ("Yoast SEO score", "Yoast readability score"), and nothing else changes
6. **The table stays as quiet as today**
   **Given** a page of 20 rows with no Yoast scores
   **When** the owner looks at it, or moves through it with the keyboard
   **Then** the column shows the same grey "—" as today and no message text is added to the rows
   **And** no dash is a keyboard stop; the help is the one stop the column adds
7. **Shown on Local, and the instruction works**
   **Given** the built zip on the owner's Local sandbox with Yoast active, at a width where the column shows, and three posts the agent prepared (no scores, readability only, both)
   **When** the owner opens the help with the mouse and with the keyboard, then follows its instruction on the post with no scores without editing its content
   **Then** the help and the dashes read as criteria 1 to 3 say, and after the update that post shows its Yoast scores in Post Reviews, on the Yoast version installed there

## Boundaries

- Must not change: which Yoast values the column reads (the two score post meta), when it shows (only while Yoast is active), the badge colours and the Score column. The one change is criterion 4, and it is display only, in this column only: the route still answers the stored zero, and the score badge shows a zero as today everywhere else.
- Must not change: the other places that use the score badge (the Score column, the Dashboard's queue, the detail panel, the review summary, the setup's result).
- Must not change: the column still hides at narrow widths, as today, and its help leaves with it.
- Out of scope: computing Yoast scores. Yoast runs its analysis in the editor, so the plugin cannot compute them. Also out: a bulk re-save of old posts; Yoast scores anywhere else than Post Reviews; reading Yoast's settings to say that an analysis is switched off.
- Owner only: the look on Local, the merge.

## References

- copy rules — `docs/brand.md`
- design — `_bmad-output/initiative-post-quality-manager/ux-dashboard-post-reviews/DESIGN.md` (finding F4 lists "tooltip-only help" among the accessibility gaps the rebuild removes; no help for this column is drawn there)
- precedent — `_bmad-output/initiative-post-quality-manager/epic-ui-rebuild/tickets.toml`, entry "Post Reviews: Yoast column and Pending marker" (story 5.10, which wrote the current tooltip)
- records — `memory/admin-ui-rebuild.md` (the React pages use `@wordpress/components`; the table stays `fixed`)

## Notes

- Fact (`main`, 2026-12-21, checked against the code at refinement): `YoastBadges` in `src/post-reviews-table.js` (L191) renders one `ScoreBadge` with `score={ null }` and the `title` "No Yoast analysis yet. Open the post in the editor to generate one." when both scores are null, else an SEO and a Readability badge titled "Yoast SEO score" / "Yoast readability score", whichever of the two is null. `ScoreBadge` (`src/kit/score-badge.js`) renders a `span` with a native `title` attribute: no focus, no touch, no screen-reader text. Only the Yoast badges pass it a label or a title; five other places use it without. The column's header is a plain cell with no help. No file in `src/` renders a tooltip or popover component yet, and no JS test renders the Yoast column. The column, header included, is hidden below a set width (`src/post-reviews/style.css`).
- Fact (same check): the scores come from `PostQuality_REST_API::yoast_score()` (`_yoast_wpseo_linkdex`, `_yoast_wpseo_content_score`): a missing meta reads as null, any stored value as a number, so a stored zero shows "SEO 0" in grey today. "Yoast active" is the `WPSEO_VERSION` constant.
- Fact (2026-12-21, read by an agent in Yoast SEO's public source, `trunk` and tag 21.0; not run): Yoast computes the scores in the editor's JavaScript and writes them only when a post is saved from the editor with Yoast's fields in the request. A save by quick edit, bulk edit, WP-CLI, an import or a plain REST call writes none. Opening a post stores nothing. Yoast's indexing tool copies stored scores; it computes none. Yoast's own posts list reads a zero as "Not available" and a post without a focus keyphrase as "Focus keyphrase not set". A save with an analysis switched off deletes that score.
- Fact (2026-12-21, read-only count by an agent on the owner's Local sandbox, Yoast SEO 28.6, 49 posts, numbers only): the 47 posts with a focus keyphrase all hold both scores. Of the two posts saved with Yoast and without a focus keyphrase, both hold no SEO score at all, not a zero; one holds a readability score, the other holds neither. So "readability, no SEO score" is the missing-keyphrase case, and "no score at all" also happens on a post saved with Yoast, which the help's wording must not rule out.
- Fact (owner, 2026-12-21, screenshot of the dbi services blog, 4,025 posts): only the recently edited Pending posts show Yoast scores; the published ones show "—".
- Layout guide (no design for this help): a small help button beside the "Yoast SEO" header, from the WordPress components, that opens a short text with the two cases. It closes with Escape and by clicking away, and it does not change the column's width.
- Unverified: whether the editor lets the owner update a post that has no change, and that Yoast 28.6 stores the scores on that update (the source was read on other versions). Criterion 7 proves both; if an update needs a change first, the help's instruction says so and the plan records the wording.
- Scope of the checks: the owner walks mouse and keyboard. The agent checks the tap with the browser's touch emulation and the screen-reader text in the tests.
- Decision (owner, 2026-12-21): the explanation lives once, in a help beside the column's header, not as a tooltip on every dash. Each dash keeps a short hover text and gets a screen-reader text.
- Decision (owner, 2026-12-21): the agent prepares the three test posts on the owner's Local sandbox with WP-CLI and removes them after the walk; the owner looks with mouse and keyboard, follows the instruction once, and merges.
- Decision (owner, 2026-12-21): `covers` is empty. O3 is about Yoast scores as context for the agents, not about this column; no initiative requirement asks for this story.
- Decision (owner, 2026-12-21): risk low. Copy and one help on one column; revertible at once.
- Decision (owner, 2026-12-21): the message for a missing SEO score names the focus keyphrase only. The plugin does not read Yoast's settings to say that an analysis is switched off.
- Decision (owner, 2026-12-21): no story computes Yoast scores in bulk (running Yoast's open-source analysis in the browser and writing its post meta). Declined because the plugin would write another plugin's data on every post, and its scores could differ from what Yoast shows. Scores fill in as authors update their posts; this story says how.
- hitl: the owner looks at it on Local with Yoast active and merges.
- Filed 2026-12-21 at the owner's word ("yes, file the Yoast hover text ticket"), after asking why the Yoast column was empty on most posts. Refined 2026-12-21: checked against the code, Yoast's source and a count on the Local sandbox, validated by agents outside the conversation, approved by the owner.
