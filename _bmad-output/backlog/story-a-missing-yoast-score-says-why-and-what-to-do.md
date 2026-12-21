---
id: 173
type: story
title: "A missing Yoast score says why and what to do"
parent: none
covers: [O3]
after: []
assignee: ""
refined: false
hitl: true
risk: low
estimate: ""
---

# A missing Yoast score says why and what to do

## Description

When Yoast SEO is active, Post Reviews shows a Yoast SEO column. Yoast stores a post's SEO and readability scores only when the post is saved in the editor with Yoast active, and an SEO score only when the post has a focus keyphrase. On a blog whose posts predate Yoast, almost every row shows a grey "—". The explanation exists only as a native browser tooltip on that dash ("No Yoast analysis yet. Open the post in the editor to generate one."). It appears after a mouse hover delay, never with the keyboard or on a touch screen. It tells the owner to open the post, when the post must be updated for Yoast to store its scores. A post with a readability score but no SEO score shows "SEO —" with the tooltip "Yoast SEO score", which does not say that the focus keyphrase is missing. After this story, every missing Yoast score says why it is missing and what to do, in a way the owner can reach with a mouse, the keyboard, a touch screen or a screen reader.

## Acceptance Criteria

1. **No Yoast score at all**
   **Given** a post with neither Yoast score stored
   **When** the owner points at, focuses or taps its Yoast cell
   **Then** a message says that Yoast stores its scores when the post is updated in the editor with Yoast active, and asks them to open the post in the editor and update it
2. **No SEO score, readability present**
   **Given** a post with a readability score and no SEO score
   **When** the owner points at, focuses or taps the SEO badge
   **Then** a message says that Yoast computes the SEO score once the post has a focus keyphrase, and asks them to set one in the editor and update the post
3. **Scores present**
   **Given** a post with both scores
   **When** the owner points at, focuses or taps a badge
   **Then** it names the score as today ("Yoast SEO score", "Yoast readability score"), and nothing else changes
4. **Reachable without a mouse**
   **Given** the Post Reviews table
   **When** the owner moves through it with the keyboard, or uses a screen reader
   **Then** each badge with a message can be reached, and the message is shown or announced with it
5. **The table stays as quiet as today**
   **Given** a page of 20 rows with no Yoast scores
   **When** the owner looks at it without pointing at anything
   **Then** the column shows the same grey "—" as today; no message text is added to the rows
6. **Shown on Local**
   **Given** the built zip on Local with Yoast active and three posts (no scores, readability only, both)
   **When** the owner checks each badge with the mouse and with the keyboard
   **Then** each shows the message of criteria 1–3

## Boundaries

- Must not change: what the column reads (the Yoast post meta), when it shows (only while Yoast is active), the badge colours and the Score column.
- Out of scope: computing Yoast scores. Yoast runs its analysis in the editor, so the plugin cannot compute them. Also out: a bulk re-save of old posts; Yoast scores anywhere else than Post Reviews.
- Owner only: the Local walk, the merge.

## References

- copy rules — `docs/brand.md`
- requirements — `_bmad-output/initiative-post-quality-manager/initiative-post-quality-manager.md`, O3 (Yoast scores)
- precedent — `_bmad-output/initiative-post-quality-manager/epic-ui-rebuild/tickets.toml`, entry "Post Reviews: Yoast column and Pending marker" (story 5.10)

## Notes

- Fact (`main`, 2026-12-21): `YoastBadges` in `src/post-reviews-table.js` (L191) renders one `ScoreBadge` with `score={ null }` and the `title` "No Yoast analysis yet. Open the post in the editor to generate one." when both scores are null, else an SEO and a Readability badge titled "Yoast SEO score" / "Yoast readability score". `ScoreBadge` (`src/kit/score-badge.js`) renders a `span` with a native `title` attribute: no focus, no touch. The scores come from `PostQuality_REST_API::yoast_score()` (`_yoast_wpseo_linkdex`, `_yoast_wpseo_content_score`; '' reads as null).
- Fact (owner, 2026-12-21, screenshot of the dbi services blog, 4,025 posts): only the recently edited Pending posts show Yoast scores; the published ones show "—".
- Assumption: a focusable badge with the WordPress components' tooltip, or an equivalent the builder picks, meets criterion 4; `ScoreBadge` is shared with the Score column and the setup's result, so the change keeps those as they are.
- Assumption: `covers: [O3]`, the owner request the Yoast column serves.
- Assumption: risk low. Copy and focus behaviour on one column; revertible at once.
- hitl: the owner walks it on Local with Yoast active and merges.
- Filed 2026-12-21 at the owner's word ("yes, file the Yoast hover text ticket"), after asking why the Yoast column was empty on most posts.
- Decision (owner, 2026-12-21): no story computes Yoast scores in bulk (running Yoast's open-source analysis in the browser and writing its post meta). Declined because the plugin would write another plugin's data on every post, and its scores could differ from what Yoast shows. Scores fill in as authors update their posts; this story says how.
