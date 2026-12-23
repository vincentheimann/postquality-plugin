---
id: 195
type: spike
title: "Do the screens and the AI prompts keep the North Star's five principles?"
parent: none
covers: []
after: []
assignee: ""
refined: false
hitl: true
risk: low
estimate: ""
---

# Do the screens and the AI prompts keep the North Star's five principles?

## Description

One pass over the admin screens and the workflow's prompts finds where PostQuality Content Review Manager, as it is today, ranks or compares people, reports on a person instead of a post, blocks on a score or a rule, changes a post without its author's decision, or pushes a text toward a house style or a standard tone. The output is a findings list and one backlog ticket per real finding. Tickets 193 (public wording) and 194 (`docs/brand.md`) wait on nothing here; the findings tickets wait on this spike.

Source: `docs/north-star.md` (arriving through the pull request of branch `chore/north-star`; owner decision 2026-12-23), its five principles and its "What we refuse" list. The plan of that pull request names this check as a follow-up.

## Approach

Time box: one session. A good-enough answer is a findings list that names, for every item below, what was read and the verdict (keeps the principle, breaks it, not applicable), with each "breaks it" backed by the line or the screen that shows it.

For every surface, ask the five questions of the North Star's "What we refuse":

1. Does anything rank or compare people (authors, editors) by their scores?
2. Does anything report on a person instead of a post?
3. Does anything block a post on a score or a rule?
4. Does anything change a post without its author's decision?
5. Does anything push a text toward a house style or a standard tone?

And the test: after this, will the author want to write more, or less?

**Surfaces to read (the screens):**

- Dashboard (average score, trend, the posts to fix next)
- Post Reviews (the list, its sorting and filters, the bulk bar, the detail panel)
- the meta box in the post editor
- Settings → Editorial Standards (and the Blog Profile beside it)
- the Roles tab (who sees what; whether a reviewer can see another author's reviews, and how a review names its author)
- the setup guide's first review and the "Insert into Post" action

**Surfaces to read (the prompts):** the six agents in `postquality/templates/n8n-workflow.json`: review, takeaways, sources, seo, audit, rewrite (the nodes "Build … Body" and "Claude - … Agent"), and the same in `n8n-workflow-free.json` where the Free template carries them. For the rewrite agent, read also the node "Update WP Post (Rewrite)" and the path that decides when a post is changed.

**Constraint:** the prompts stay niche-agnostic (`memory/lessons.md` 2026-03-27): a finding never fixes a prompt by naming a niche, a tone or a style.

**Method:** read, do not run. Lower models may gather the text of each screen and each prompt into one table; the verdicts are the session model's.

## Acceptance Criteria

1. **Every surface is read against the five questions**
   Verify: the findings list names each screen and each of the six prompts in Approach, the question it was read against, and the verdict
2. **Each real finding is a ticket**
   Verify: one backlog ticket per finding (type by size: bug when the product breaks a principle it states, story otherwise), each quoting the line or screen and the principle, and the list links them
3. **The prompts are not made niche-specific**
   Verify: no ticket from the list proposes a niche, tone or style term in a prompt
4. **The owner has accepted the findings**
   Verify: the owner's answer to the open question below, recorded in the findings list with the date

## References

- parent: none
- `docs/north-star.md` (arriving through the pull request of branch `chore/north-star`)
- `postquality/templates/n8n-workflow.json`, `n8n-workflow-free.json`
- `docs/brand.md` (the copy rules; ticket 194 aligns them)
- `docs/user-paths.md` (the personas: a solo blogger, an editor of several authors)
- `memory/lessons.md`, 2026-03-27 "Hardcoding niche dimensions in AI Prompts"

## Notes

- Open question (owner): where is the findings list recorded: a file under `_bmad-output/backlog/` beside the tickets, or `docs/`? Assumed the former, so the list travels with the tickets it creates.
- Open question (owner): the audit agent compares posts of one blog. Is a comparison of posts allowed to name their authors? (The North Star refuses ranking authors; it does not say whether a post list may show who wrote each post.) The spike reports what is shown today and asks.
- Assumption: risk low, read-only; the findings tickets carry their own risk. Confirm or correct.
- Assumption: hitl true, because the owner accepts the findings and answers the questions above.
- Not established (2026-12-23): which screens show an author's name next to a score today. The spike establishes it; no finding is written from memory.
