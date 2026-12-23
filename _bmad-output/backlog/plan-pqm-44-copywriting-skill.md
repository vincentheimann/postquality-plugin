---
title: 'PQM-44: a copywriting skill writes every public surface from one messaging source'
type: 'chore'
ticket: 'PQM-44'
created: '2026-12-23'
status: 'in-review'
route: 'full'
route_source: 'pinned'
review: 'quick'
review_source: 'auto'
lenses_ran: ['self']
review_loop_iteration: 0
context: ['{project-root}/docs/north-star.md', '{project-root}/docs/brand.md']
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** The plugin's words live on many surfaces (the WordPress.org listing, the banners, the README, the release notes, the GitHub About text, postquality.com, Freemius, the plugin's own screens), each written in its own story; nothing records where each text lives and what binds it, so they drift (the website's tagline and the GitHub description still carry the score-first tagline replaced by PQM-14).

**Approach:** One inventory, `docs/copy-surfaces.md`: every public surface, the file or dashboard field that owns its text, the item that last wrote it, its constraints and which canon statements it carries (by pointer, never by copy). One prompt-and-checklist skill, `.claude/skills/copywriting/SKILL.md`, that writes or reviews one named surface from the canon (North Star, `docs/brand.md`, `docs/messaging.md` once PQM-43 writes it, the persona of `docs/user-paths.md`) and refuses what the canon does not carry. Recorded where the other project skills are named.

## Boundaries & Constraints

**Always:** the North Star wins; each constraint in the inventory is cited from a file of the repository or marked `[VERIFY]`; the skill lists disagreements and leaves the decision to the owner; docs only.

**Never:** rewrite a surface (readme, banners, website, Freemius, screens); create or fill `docs/messaging.md` (PQM-43 owns it); edit `docs/brand.md`, `docs/north-star.md`, `docs/policies/`, `postquality/readme.txt`, the workflow templates, `postquality/vendor/freemius/`; a private person's name or a site address of the owner in any file; edit `docs/release-notes/unreleased.md`.

</frozen-after-approval>

## Code Map

- `docs/north-star.md`, `docs/brand.md` (Tagline row L11, Value Proposition L24–26, Copy Rules, Naming) -- the canon, read only.
- `docs/cost-example.md` -- the one measured figure (cost per review), copied by the readme FAQ and the site; the site's `_tools/check_cost_copy.py` proves the copies.
- `tests/harness/release-header-harness.php` L171 (readme under 10,240 bytes), L201–202 (short description = brand.md tagline, at most 150 characters) -- the existing guards the inventory names.
- `docs/distribution.md` (Freemius rows L75–116, L86: only the checkout's title, language and CSS are documented as editable) -- Freemius surfaces, lengths `[VERIFY]` until PQM-49.
- postquality.com `README.md` § Documentation drift, § Sharing card -- the word-for-word rule for `docs.md` and `features.md`, the og card source `_tools/og-card.html`.
- `.claude/skills/{adr,lcm,prioritize,release}/SKILL.md` -- house format: frontmatter `name` + `description` (what + "Use when …"), a numbered checklist.
- `AGENTS.md` L29 (inside the managed block) and `CLAUDE.md` § How work flows, `docs/adr/README.md` L11, `docs/adr/0004-adopt-bmad-method.md` Decision bullet on project skills -- where skills are named.
- `memory/north-star.md` -- the fact file on the public wording; gets one paragraph.

## Tasks & Acceptance

**Execution:**
- [x] `docs/copy-surfaces.md` -- new inventory -- AC1.
- [x] `.claude/skills/copywriting/SKILL.md` -- new skill: canon, write, review, refusals -- AC2, AC3, AC4.
- [x] `AGENTS.md`, `CLAUDE.md`, `docs/adr/README.md`, `docs/adr/0004-adopt-bmad-method.md` -- name the skill -- AC5.
- [x] `memory/north-star.md`, `memory/MEMORY.md` -- the durable fact.

**Acceptance Criteria:**
- Given a writer asks for a surface, when they open `docs/copy-surfaces.md`, then they find its owning file or field, its last writer, its limits and the statements it carries.
- Given the skill is asked to write a claim no canon file carries, when it checks the sentence, then it refuses and names the missing source.
- Given the skill reviews an existing text, then it returns one row per breaking sentence (rule, rewrite, reason) and changes nothing itself.
- AC1's owner confirmation and AC6's owner-verified first run are owner's looks, left open in Jira.

## Implementation Notes

Built from the workspace root by a delegated agent, skill rendered by hand, plan checkpoint passed by default on the owner's sprint word of 2026-12-23, model Opus 5.5.

- `docs/messaging.md` does not exist on `main` (PQM-43, To Do). Decided by default: the skill names it as the canon for value statements and, while it is missing, falls back to `docs/brand.md` § Value Proposition and the readme's own lines, writing no benefit line beyond them. The inventory points at the canon statements, it copies none (the item's default 2026-12-23).
- AC5 names the managed context refresh for `AGENTS.md`. A full `bmad-project-context refresh` is a conversational re-verification of the whole block; this build changed only the skills line inside the block and recorded it in the block's header comment, as the earlier hand edits were. Left as an owner's look: run the full refresh when convenient.
- Skill name `copywriting`, not `copy`: Claude Code has a built-in `/copy` command.

## Review Triage Log

- Pass 1 (self, quick): every file path named in the inventory checked to exist on `origin/main` of each repository; every limit traced to its file or marked `[VERIFY]`; no private name or owner site address in the diff (grep).

## Verification

**Commands:**
- `for f in tests/harness/*.php; do php "$f" || break; done` -- expected: every harness green (docs-only change; `release-header-harness.php` reads `docs/brand.md`, untouched).
