---
id: 194
type: story
title: "docs/brand.md follows the North Star"
parent: none
covers: []
after: []
assignee: ""
refined: false
hitl: true
risk: low
estimate: ""
---

# docs/brand.md follows the North Star

## Description

The value proposition, the audience line, the visual hierarchy and the voice and copy rules of `docs/brand.md` are read against the North Star's five principles, and each line that disagrees is rewritten to say what the North Star asks, so an agent that reads `docs/brand.md` before writing UI text is no longer pulled away from the North Star.

Source: `docs/north-star.md` (arriving through the pull request of branch `chore/north-star`; owner decision 2026-12-23). It says that where another document disagrees, the North Star wins and the other document is corrected. The five principles: 1 the author comes first; 2 inspire, never monitor; 3 the voice stays the author's; 4 suggestions lead, the score follows; 5 house rules stay light.

## Acceptance Criteria

(Written before the wording is chosen. Refinement completes them.)

1. **Each disagreeing line is corrected**
   **Given** the list of lines in Notes
   **When** `docs/brand.md` is read after the change
   **Then** no listed line still says what the list says it said, and each now agrees with the principle named beside it
2. **The naming rules are untouched**
   **Given** the diff
   **When** § Naming and its Rules are compared with `main`
   **Then** they are identical
3. **The tagline row is untouched here**
   **Given** the diff
   **When** L11 (the tagline) is compared with `main`
   **Then** it is identical, because ticket 193 owns it and the harness reads it
4. **The harness stays green**
   **Given** the edited file
   **When** the harness loop runs
   **Then** it passes

## Boundaries

- Must not change: § Naming and its Rules (no rewrite of the naming rules), the Icon, Lockup and Imagery sections' specifications.
- Must not change: the tagline row (L11), owned by ticket 193.
- The new text states what the North Star asks. It does not claim that the plugin already behaves that way (the North Star's own rule); where a screen still disagrees, ticket 195's findings carry it.

## References

- parent: none
- `docs/north-star.md` (arriving through the pull request of branch `chore/north-star`)
- `docs/brand.md`
- ticket 193 (the public wording: tagline, readme, banners, site), ticket 195 (the spike over screens and prompts), ticket 53 (`docs/messaging.md` will replace the value proposition as the canon for public surfaces)

## Notes

### Lines that disagree (read 2026-12-23, main at 99601da; line numbers of `docs/brand.md`)

| Line | Says today | North Star principle | What the North Star asks instead |
|---|---|---|---|
| L13 | Target audience: "Professional Bloggers, Content Editors, SEO Specialists" | 1 The author comes first | the person who writes comes first; whoever runs the blog benefits because authors choose to use it; a solo blog is one person with both roles. `docs/user-paths.md` holds the personas, so the line points there instead of listing job titles |
| L16 | Voice: "Professional & Analytical: Users are here to work and optimize content." | 2 Inspire, never monitor; 3 The voice stays the author's | "analytical" and "optimize" set the tone of an audit. The tone asked for is that of a second reader who wants the author to write the next post |
| L18 | Voice: "Action-Oriented: Focus on what they can do next to improve quality." | 4 Suggestions lead | kept in substance (it already leads with what to do next); "improve quality" becomes "make the post stronger" and says the suggestion comes first |
| L24 | Value proposition: "Streamline your content quality control. Spot issues instantly, automate the review process, and maintain high standards effortlessly." | 2, 4, 5 | "quality control", "spot issues" and "maintain high standards" read as monitoring and as a standard imposed; the North Star's mission is a second reader that shows what would make the post stronger and leaves the writing to the author |
| L26 | "story 53 … writes them to `docs/messaging.md`, which then replaces this line as the canon" | none | stays true; add that the messaging file also answers to the North Star |
| L34 | Do: "Frame everything as **optimization and enhancement**." | 3 The voice stays the author's | "optimization" leans toward a standard; ask for framing as strengthening what the author meant to say |
| L35 | Do: "Focus on the actual data (scores, issues, takeaways)." | 4 Suggestions lead, the score follows | lists scores first; the order becomes suggestions and takeaways, then the score |
| L39 | Don't: "… Replace with constructive feedback (e.g., "Requires revision")." | 2 Inspire, never monitor | "Requires revision" is a verdict on the post. The example becomes a next step, such as what to change first |
| L58-61 | Visual hierarchy: "1. The overall score or status 2. Actionable takeaways/issues 3. Action buttons" | 4 Suggestions lead, the score follows | the order becomes: the suggestions (what to do next), the action buttons, then the score and status |
| (missing) | no rule on rankings, comparisons or reports about a person | 2; "What we refuse" | add a Don't: no ranking or comparing of authors, no copy that speaks about a person instead of a post |
| (missing) | no rule on house rules | 5 House rules stay light | add: Editorial Standards copy says "advise", never "required", "must" or "fails" |
| (missing) | no rule on changing a post | "What we refuse" | add: copy for any action that changes a post says the author decides |

Lines that already agree and stay: L17 ("Casual & Encouraging … a friendly 'colleague' tone"), L33 (clear actionable verbs), L36 (errors gently), L40-41, the UX Writing Examples table (L45-49).

L12 ("Category: WordPress content quality dashboard") is the directory-style category word; whether "dashboard" still fits is part of the owner's question below.

### Owner questions

- Open question (owner): the value proposition's new wording (L24). One sentence; it replaces the line until story 53's `docs/messaging.md` exists.
- Open question (owner): is "Category: WordPress content quality dashboard" (L12) kept as a discovery keyword, or reworded toward a review helper?
- Assumption: risk low, one document, no code. Confirm or correct.
- Assumption: hitl true, because the owner approves the value proposition's wording.
- Assumption: this ticket builds after ticket 193's tagline is decided, or at least does not touch L11; the two can be built in either order.
