---
title: 'The project has a North Star: mission, vision and principles on one page'
type: 'chore'
ticket: ''
created: '2026-12-23'
status: 'built'
baseline_revision: '99601da07516137f07a72d17ad9a0ad206d7e815'
route: 'full'
route_source: 'auto'
review: 'quick'
review_source: 'pinned'
lenses_ran: ['quick']
review_loop_iteration: 0
context: ['{project-root}/docs/brand.md']
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** The project has no page that says what it is for. Its only vision is one README line ("automated quality control"), and the first feedback on the plugin says the opposite of that line matters most: an author must want to use the tool, must not feel judged or watched, and must keep their own voice.

**Approach:** One short page, `docs/north-star.md`, holds the mission, the vision, five principles, what the project refuses and one test question. The README's Vision line gives way to it, and agents are told to read it before any product, UX or copy decision.

**Owner decisions (2026-12-23):** the author comes first, and whoever runs the blog benefits because authors choose to use the tool; the score stays, as a guide to a post, never a ranking of people, and suggestions lead in the wording; Editorial Standards advise and never block; the feedback's source is recorded in the owner's private records and not named on this public page (the recommended option, taken at the checkpoint under the owner's standing default of 2026-12-22; the owner can overturn it in the pull request).

**The page's wording** (the owner approves it at the checkpoint):

> # North Star — PostQuality Content Review Manager
>
> _The mission, the vision and the principles every product, UX and copy decision is checked against. Owner decision 2026-12-23. Where another document of this repository disagrees with this page, this page wins and the other document is corrected._
>
> ## Mission
> Give everyone who writes on a WordPress blog a second reader for each post: one that shows what would make the post stronger and leaves the writing, and the voice, to the author.
>
> ## Vision
> Authors ask for the review because it makes them want to write. A second reader becomes as ordinary for a WordPress post as a spell-check, in any niche, and a blog's back-catalog stays sharp without anyone feeling watched.
>
> ## Principles
> 1. **The author comes first.** PostQuality is built for the person who writes. Whoever runs the blog benefits because authors choose to use it. On a solo blog the two are one person, and nothing here changes for them.
> 2. **Inspire, never monitor.** A review leaves the author wanting to write the next post. It speaks about a post, never about a person.
> 3. **The voice stays the author's.** Suggestions and rewrites strengthen what the author meant to say, in their own tone. They never smooth it out or bring it to a standard.
> 4. **Suggestions lead, the score follows.** A review first says what to do next. The score is the author's guide to a post over time, not a grade.
> 5. **House rules stay light.** A blog's Editorial Standards are few and short. They advise; they never block a post or fail it.
>
> ## What we refuse
> - Ranking or comparing authors by their scores.
> - Reports about a person instead of a post.
> - Blocking publication on a score or a rule.
> - Changing a post without its author's decision.
> - Rewriting an author into a house style.
>
> ## The test
> Before a feature, a label or a prompt ships, ask: **after this, will the author want to write more, or less?**
>
> ## Where this comes from
> The first feedback on the plugin, December 2026:
>
> > Inspire the author and make them want to try or use the plugin; avoid giving the impression of judgmental evaluation (monitoring); preserve and foster the author’s natural inspiration and motivation to write (do not smooth out or standardize the tone and voice).
> >
> > Keep corporate guidelines light and non-restrictive.
>
> "Corporate guidelines" reads here as any blog's house rules: the Editorial Standards setting.

## Boundaries & Constraints

**Always:** `docs/brand.md` § Naming (full name at first mention, then PostQuality); wording for the whole persona of `docs/user-paths.md`, a solo blogger included; the feedback quoted exactly as given; commit type `docs:`.

**Never:** change the tagline, `postquality/readme.txt`, `docs/brand.md`, any file under `postquality/`, the n8n template or postquality.com in this change (they are follow-up tickets); state a principle as a fact about what the plugin does today; name the owner's employer, sites or hosts.

</frozen-after-approval>

## Code Map

- `docs/north-star.md` -- new; the wording above. Sits beside `docs/brand.md` (copy rules) and `docs/user-paths.md` (prioritisation).
- `README.md` L15 -- the one existing vision: "**Vision:** make automated quality control as standard…". Replace this line only; L11–L13 ("Why this exists") stay.
- `AGENTS.md` L18 -- "Read `docs/brand.md` before writing any admin UI text…; read `docs/user-paths.md` before any product or UX decision." Add the North Star to this bullet. `CLAUDE.md` loads `AGENTS.md`, nothing to add there.
- `memory/MEMORY.md` -- index, one line per fact; `memory/north-star.md` -- new, frontmatter as `memory/voice-layers.md` (name, description, metadata.type: project).
- Not touched, known to disagree with the page: `docs/brand.md` L11 (tagline, "Score every post…"), L24 (value proposition, "quality control"), L58–61 (score first in the hierarchy); `postquality/readme.txt`; postquality.com. `tests/harness/release-header-harness.php` checks the tagline, so it must stay as it is here.

## Tasks & Acceptance

**Execution:**
- [x] `docs/north-star.md` -- create with the wording above, word for word -- the page itself
- [x] `README.md` -- replace L15 with the mission and the vision in two sentences and a link to `docs/north-star.md` -- one vision, not two
- [x] `AGENTS.md` -- L18: add "read `docs/north-star.md` before any product, UX or copy decision; it wins where another document disagrees" -- agents load it
- [x] `memory/north-star.md`, `memory/MEMORY.md` -- the fact (decided 2026-12-23, what the page holds, which documents still disagree and wait for tickets) and its index line, inserted right after the "User paths" line of the index, not at the end -- Definition of Done

**Acceptance Criteria:**
- Given the repository, when "Vision" is searched in `README.md`, then the only vision is the page's, with a working relative link to it.
- Given `docs/north-star.md`, when read against the frozen wording, then they match word for word, and the feedback is quoted exactly.
- Given the diff, when listed, then no file under `postquality/`, `docs/brand.md` or the n8n template is in it.

## Implementation Notes

- 2026-12-23, deviation (workspace `PROJECT.md` rule 5): the session runs from the workspace root, so `bmad-build` was rendered with `render_skill.py` and followed by hand; subagents stand in for the skill's dispatches.
- 2026-12-23, branch guard: the append step asks for a branch name on `main`. Taken without asking under the owner's standing default (recommended option, 2026-12-22): `chore/north-star`, in the worktree `.worktrees/north-star`.

- 2026-12-23, checkpoint 1: the plan's one open question (the source's name on a public page) and the approval were taken as the recommended option under the same standing default, and reported to the owner; the wording stays open to change in the draft pull request. Implementer: a Sonnet subagent; review lens: Opus (owner, 2026-12-14).

- 2026-12-23, implementation (Sonnet): created `docs/north-star.md` (frozen wording word for word, the feedback quoted exactly with its curly apostrophe), replaced README L15 with the mission and vision in two sentences plus the link, added the North Star to the AGENTS.md L18 bullet, added `memory/north-star.md` and its index line right after "User paths". No deviation from the plan. Not run: the PHP harness loop (nothing it reads changed).
- 2026-12-23, review fixes (Sonnet): the earlier note's statement that the PHP harness loop need not run because "nothing it reads changed" was wrong: `tests/harness/caps-harness.php` reads `README.md`. The coordinating session and the review lens each ran the full loop on 2026-12-23 and all 27 harnesses passed. After the README label edit I ran `php tests/harness/caps-harness.php`: 362 passed, 0 failed. Also: the AGENTS.md sentence moved out of the `bmad:context` block into a `## North Star` section after its closing marker (L18 restored to baseline); the README label is now "Mission and vision"; the memory lists of disagreeing documents now agree (brand.md, readme.txt, postquality.com) and no longer name the n8n template, which nobody checked.

## Plan Change Log

## Review Triage Log

**Pass 1, 2026-12-23, quick lens (Opus).** Verdicts: 0 high, 1 medium, 4 low, 1 false. The lens also confirmed the three acceptance criteria (the page matches the frozen wording byte for byte; no forbidden file in the diff; no name, employer or site).

| # | Finding | Verdict | Route | Evidence |
|---|---|---|---|---|
| 1 | The `AGENTS.md` sentence sat inside the `bmad:context` block | medium | patch | `AGENTS.md` L4: "edits inside this block are replaced on refresh", and every earlier hand edit is logged there. The sentence moved to a `## North Star` section after the closing marker; the block is unchanged against the baseline. This replaces the Code Map's "L18" line, and keeps this change clear of the block, which a parallel change edits. |
| 2 | The note "harness loop not run, nothing it reads changed" was wrong | low | patch | `tests/harness/caps-harness.php` L328 reads `README.md`. The coordinating session and the lens each ran the loop: 27 harnesses green; `caps-harness.php` again after the README patch, 362 passed. A correcting note was appended. |
| 3 | `README.md` L15 labelled the mission "Vision" | low | patch | The line's first sentence is the page's Mission. Label changed to "Mission and vision". |
| 4 | `memory/north-star.md` named the n8n template among the documents that disagree; the three lists differed | low | patch | Nobody read the template for this change. The claim is removed; description, body and index line now give the same three documents. |
| 5 | The plan's task boxes were not ticked | low | patch | Four boxes ticked. |
| 6 | "Where things are" does not list the page | false | rejected | The page is named in `AGENTS.md`'s own `## North Star` section, outside the block, which every agent loads. |

## Design Notes

"Private guide" from the owner's answer became "the author's guide to a post", with the refusals "ranking authors" and "reports about a person": the Dashboard and Post Reviews show a post's score to whoever may edit that post, so "private" would promise what the product does not do.

Follow-ups to propose, not built here: the public wording (tagline, readme, site) leads with suggestions; `docs/brand.md` hierarchy and value proposition; a check of screens and prompts against the five principles.

## Verification

**Commands:**
- `for f in tests/harness/*.php; do php "$f" || break; done` -- expected: all green (nothing they read changed)
- `git diff --stat origin/main` -- expected: only the five files of the tasks and this plan

**Manual checks (if no CLI):**
- Open `README.md` and follow the link to `docs/north-star.md`.
