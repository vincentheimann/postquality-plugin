---
title: 'docs/brand.md follows the North Star'
type: 'chore'
ticket: 'PQM-15'
created: '2026-12-23'
status: 'built'
baseline_revision: 'e32f14f3622e4b4948d5e8b945a27add9a509e1b'
route: 'oneshot'
route_source: 'auto'
review: 'quick'
review_source: 'pinned'
lenses_ran: ['quick']
review_loop_iteration: 0
context: ['{project-root}/docs/north-star.md', '{project-root}/docs/brand.md']
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** `docs/brand.md` is the file every agent reads before writing UI text or copy, and its audience line, voice, value proposition, copy rules and visual hierarchy pull that writing toward a grader: job titles before the author, "optimize", "quality control", "Requires revision", the score first. The North Star (`docs/north-star.md`, owner decision 2026-12-23) wins where another document disagrees.

**Approach:** Rewrite, line by line, each line Jira PQM-15 lists (L12 category, L13 audience, L16, L18, L24, L26, L34, L35, L39, L58 to L61), add the three missing rules (no ranking or talk about a person; Editorial Standards advise; the author decides on any change to a post) and a pointer to the North Star at the top. The text states the rule for copy, never that the plugin already behaves that way. The hierarchy L58 to L61 is a priority of messages, not a screen layout (PQM-61 owns the screens' order). Untouched: the tagline row L11, § Naming and its Rules, the Icon, Lockup and Imagery sections; the label `**Tagline (readme short description):**` stays exact for `tests/harness/release-header-harness.php`. Defaults taken: L12 becomes "AI content review for WordPress posts" (the item's recorded default); L24 takes the item's proposed sentence, the owner's word at merge.

</frozen-after-approval>

## Implementation Notes

Oneshot: one document, about 30 lines, no code, no schema, REST or template change. Built from the workspace root by a delegated agent, skill rendered by hand, plan checkpoint passed by default on the owner's sprint word of 2026-12-23, model Opus 5.5 (`claude-opus-5-5`).

## Review Triage Log

Pass 1 (quick lens): 3 findings; 1 low patched, 1 low deferred to the report, 1 false.
- low, patched: the priority list in § Visual Design said "what the copy says first" while its item 2 names buttons; reworded as an order of messages ("what the author can do next: the actions").
- low, not fixed here: the branch `docs/pqm-15-14-north-star-wording` does not use the `feat/`, `fix/`, `chore/` prefixes of AGENTS.md § Policy; the branch and its worktree were set by the sprint's coordinator, named in the build report.
- false: "the before and after table is missing": it belongs in the pull request description, written when the pull request opens.

## Verification

**Commands:**
- `php tests/harness/release-header-harness.php` -- expected: every row passes (the tagline row is read by its exact label).
- `for f in tests/harness/*.php; do php "$f" || break; done` -- expected: every harness passes.
- `git diff e32f14f -- docs/brand.md` -- expected: no hunk in the tagline row, § Naming and its Rules, or the Icon, Lockup and Imagery sections.
