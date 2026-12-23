---
title: 'The Terms and the cost sentence match the plugin; the vendor scan acceptance is recorded (PQM-57, plugin side)'
type: 'chore'
ticket: 'PQM-57'
created: '2026-12-23'
status: 'built'
route: 'full'
route_source: 'pinned'
review: 'quick'
review_source: 'pinned'
lenses_ran: ['quick']
review_loop_iteration: 0
context: []
baseline_revision: 'ff553afe352b817e3ab090f6e9b66921852b6a8b'
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** Three leftovers of the WordPress.org submission pass disagree with the plugin. Terms §7 says only "the Pro features" need n8n and an AI provider account, while Free's Review and Key Takeaways run through the same n8n webhook. The cost source says "at most $0.03 … at most $0.04 …, about 3 to 4 cents", two ways of saying one figure. The owner's acceptance of Plugin Check's errors in the vendored Freemius SDK (2026-10-29, 525 errors) was never extended to the two codes found later.

**Approach:** Text only, at the source in this repository: Terms §7 and its date, the cost source's one paragraph, and the "SDK version and vendor folder" row of `docs/distribution.md`. The website's copies follow in their own pull request.

## Boundaries & Constraints

**Always:** every changed sentence true to the code on `origin/main` (file and line in the Implementation Notes); the measured cost figures and the `cost-figures` block unchanged; the item's recorded defaults applied (Terms wording as proposed, "Insert into Post" as the plugin labels it, the cost clause dropped, the acceptance covering the new codes).

**Never:** any other section of the Terms; `postquality/readme.txt` grown (its FAQ already carries no "about 3 to 4 cents": no change there); `postquality/vendor/freemius/`; the workflow templates; CI's or the release scan's `vendor/` exclusion; `docs/release-notes/unreleased.md` (brief correction; no release-note line per the item); the website repository.

</frozen-after-approval>

## Code Map

- `docs/policies/terms.md` L3 (date), L39 (§7) -- the Terms source; the site's `terms.md` copies it (project rule 10).
- `docs/cost-example.md` L7 -- "In one paragraph", the source of the cost copies; `_tools/check_cost_copy.py` (site) compares the copies' first sentence with this paragraph's first sentence only, so the change is outside what it compares.
- `docs/distribution.md` L102 -- row "SDK version and vendor folder".
- Proof of "Free needs n8n too": `postquality/includes/class-pqm-features.php` L110–111 (`review`, `takeaways` tier `free`); `postquality/includes/class-pqm-rest-api.php` L753 (no webhook URL, no run) and L849 (`wp_remote_post` to `n8n_webhook_url`); `postquality/readme.txt` L37–39 ("Do I need n8n? Yes.").
- Proof of the label: `src/post-reviews/insert-block.js` L116, L149 (`__( 'Insert into Post', 'postquality' )`).
- Source of 525/527: `_bmad-output/backlog/story-free-build-meets-the-directory-rules-before-submission-plan.md` L125 (owner's acceptance of 525, 2026-10-29); story 150 (commit `da62990`, removed at `99601da`) L36: Plugin Check 2.2.0 with `vendor/` reporting 527 errors, codes `inlined_react`, `inlined_react_dom` new.

## Tasks & Acceptance

**Execution:**
- [ ] `docs/policies/terms.md` -- §7 first sentence names the plugin, Free and Pro; "Insert into post actions" → "Insert into Post actions"; date 2026-12-23 -- AC1.
- [ ] `docs/cost-example.md` -- drop ", about 3 to 4 cents" -- AC3.
- [ ] `docs/distribution.md` -- the row records the acceptance's scope, the codes, the count, the date, "decided by default at refinement, PQM-57" -- AC4.

**Acceptance Criteria:**
- Given the Terms, when a Free user reads §7, then it says the plugin, Free and Pro, needs n8n and an AI provider account, and the date reads 2026-12-23.
- Given the cost source, when the site's check runs against it, the readme and the site's current copies, then it prints NO PROBLEMS.
- Given the readme, when `php tests/harness/release-header-harness.php` runs, then 0 failed and the file is byte for byte unchanged.

## Implementation Notes

- Built from the workspace root by a delegated agent, skill rendered by hand, plan checkpoint passed by default on the owner's sprint word of 2026-12-23, model Claude Opus 5.5.
- The item's AC3 names `postquality/readme.txt` L37 and a size of 9,632 bytes; on `origin/main` (ff553af) the readme is 10,230 bytes and its cost FAQ (L43) already says "at most $0.03 for a 600-word post and $0.04 for a 1,300-word or 2,500-word post" with no "about 3 to 4 cents": nothing to change there.
- The website part of the item (AC2, and AC3's `docs.md` L189) is left to the site's own pull request.
- Implemented directly, not by an implementation subagent: three sentences of legal and public text, which the session keeps (project rule 7). Files: `docs/policies/terms.md` L3, L39; `docs/cost-example.md` L7; `docs/distribution.md` L102; and, from review, `README.md` L44.
- Evidence per sentence: Terms §7 "The plugin, Free and Pro, needs…": `postquality/includes/class-pqm-features.php` L110–111 (`review`, `takeaways` tier `free`), `postquality/includes/class-pqm-rest-api.php` L753 and L849 (a run needs `n8n_webhook_url` and is sent there). "Insert into Post": `src/post-reviews/insert-block.js` L116, L149. Cost: `docs/cost-example.md` table and the `cost-figures` block (short at most $0.03, average and long at most $0.04, measured 4 November 2026), unchanged. Vendor row: story 95's plan L125 (owner, 2026-10-29, 525 errors), story 150 L36 (commit `da62990`, 2026-11-23: 527 errors with Plugin Check 2.2.0, two new codes). Story 150's file was removed at `1460009`, not at `99601da` as the Code Map says; `99601da` is where the item says to read it.
- Not re-measured today: the 527 count (needs a WordPress install with Plugin Check; recorded as read on 2026-11-23).
- Results on the worktree (baseline ff553af): `release-header-harness.php` 116 passed, 0 failed; all 31 harnesses in `tests/harness/` exit 0; `postquality/readme.txt` 10,230 bytes, unchanged; the site's `check_cost_copy.py` (origin/main) prints NO PROBLEMS against this source and readme and the site's `docs.md` and `index.html` at origin/main.

## Review Triage Log

Pass 1 (quick lens, Claude Opus 5.5): high 0, medium 0, low 1, false 0, maybe-false 0, rejected as plan edits 3.
- low, patch: `README.md` L44 still said "a review costs about 3 to 4 cents", the clause the change removes from the source, and looser than the "at most" record. Patched to "at most $0.03 to $0.04".
- rejected (fix edits this plan): the plan's three acceptance criteria leave out the `docs/distribution.md` row; the row itself meets the item's AC4.
- rejected (fix edits this plan): the Code Map names `99601da` as where story 150 was removed; it was removed at `1460009`. Corrected in the Implementation Notes.
- rejected (fix edits this plan): file-and-line evidence sat in the Code Map and no results were recorded; both added to the Implementation Notes.

## Verification

**Commands:**
- `php tests/harness/release-header-harness.php` -- expected: 0 failed.
- every harness in `tests/harness/`, `npm run test:unit`, `npm run lint:js` -- expected: green (no code touched).
- `python -I _tools/check_cost_copy.py --source <worktree>/docs/cost-example.md --readme <worktree>/postquality/readme.txt --docs <site docs.md at origin/main> --index <site index.html at origin/main>` -- expected: NO PROBLEMS.
