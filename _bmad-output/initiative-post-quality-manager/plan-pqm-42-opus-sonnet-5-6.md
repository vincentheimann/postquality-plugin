---
title: 'PQM-42: the model list names Opus 5.6 and Sonnet 5.6, and the default is reviewed'
type: 'feature'
ticket: 'PQM-42'
created: '2026-12-23'
status: 'built'
baseline_revision: 'b4300484fa4e70a8e300a86562eb43fa7a1d37a5'
route: 'full'
route_source: 'pinned'
review: 'quick'
review_source: 'pinned'
lenses_ran: ['quick']
review_loop_iteration: 0
context: []
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** The provider lists Claude Opus 5.6 (`claude-opus-5-6`) and Claude Sonnet 5.6 (`claude-sonnet-5-6`) as current since 2026-12-21, but an Administrator cannot pick them: `postquality_model_registry()` offers Fable 5.2, Opus 5.5, Sonnet 5.5 and Haiku 5.5 as current.

**Approach:** Add both models with the request rule the provider documents (thinking always on: no `thinking` key, the shared reserve added), move Opus 5.5 and Sonnet 5.5 to "Earlier models" without their superlatives, add the data-retention hint, update the copies, and keep the default Sonnet 5.5; the default review is a written comparison, not a change.

## Boundaries & Constraints

**Always:** Facts from the provider's pages read 2026-12-23 (below). The new entries have Opus 5.5's shape. Every other model sends the same request as before. Saved choices keep working.

**Never:** Change `default_model`, the fallback `claude-sonnet-5-5`, the agent budgets, `POSTQUALITY_THINKING_RESERVE`, `anthropic-version`, the Custom model ID path, the n8n templates or `POSTQUALITY_WORKFLOW_VERSION` (PR #194 open), `postquality/readme.txt`, ADR 0009, `vendor/freemius/`. No paid AI call, no site.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|--------------|---------------------------|----------------|
| New model, any effort | default or per-agent `claude-opus-5-6` / `claude-sonnet-5-6`, effort low–max | `model`, `max_tokens` = budget + 12,000, `output_config.effort`; no `thinking`, no `temperature` | a stored bogus effort sends `high` |
| Saved 5.5 | `default_model` `claude-sonnet-5-5` or `claude-opus-5-5`, override `claude-opus-5-5` | kept as saved by the sanitizer, same fragment as before | — |
| Fresh site | nothing stored | Sonnet 5.5, selected under "Earlier models" | — |
| Custom ID of a new model | Custom `claude-sonnet-5-6` | the listed entry's fragment | — |
| Selects | Settings → AI | Current: Fable 5.2, Opus 5.6, Sonnet 5.6, Haiku 5.5; Earlier: Opus 5.5, Sonnet 5.5, Opus 4.8, Sonnet 5, Sonnet 4.6, Haiku 4.5; one retention hint | — |

</frozen-after-approval>

## Code Map

- `postquality/includes/pqm-functions.php` L84–152 -- `postquality_model_registry()`: add two entries after Fable 5.2 (Opus 5.5's thinking rule), regroup and relabel the 5.5 pair; L81–82 comment names the new rule.
- `postquality/admin/class-pqm-admin.php` L1044 -- the Fable 5.2 hint; add the retention hint right after it.
- `tests/harness/model-registry-harness.php` -- `$CURRENT`/`$EARLIER`, Row 3, `$PROVIDER`, `$LABELS`, key/group checks.
- `tests/harness/render-matrix-harness.php` L1744–1800 -- select order, labels, hint, option count 8 → 10.
- `tests/harness/sanitize-matrix-harness.php` -- new case: posted Sonnet 5.5 / Opus 5.5 stay.
- Copies: `README.md` L33, `memory/llm-options-architecture.md`, `memory/lifecycle.md` row 7, `docs/cost-example.md` L14 (reserve sentence), `n8n/workflow-diagram.md` L71, `docs/release-notes/unreleased.md`.
- Not touched: `postquality/admin/js/pqm-admin.js` reads `supports_temperature`/`effort_levels` generically. The site (`postquality.com`) names no model list and its cost copy stays true; its `docs.md` L144 screenshot `feature-ai` and alt text show the old Sonnet 5.5 label (see Implementation Notes).

## Tasks & Acceptance

**Execution:**
- [x] `postquality/includes/pqm-functions.php` -- two entries, regroup, relabel -- AC1, AC2
- [x] `postquality/admin/class-pqm-admin.php` -- retention hint -- AC1
- [x] three harnesses -- rows above -- AC7
- [x] copies and release note -- AC5, AC6

**Acceptance Criteria:**
- Given the Settings page, when an Administrator opens the Default Model select or a Pro agent's Model select, then the groups, order and labels are those of the matrix, each label carries its list price, no label repeats, and one hint names the retention need.
- Given any listed model, when a payload is built, then every fragment is valid for that model (harness Part 2).
- AC4 (two paid live Reviews on the showcase) is the owner's step: not run by this build.

## Implementation Notes

- Built from the workspace root by a delegated agent, skill rendered by hand, plan checkpoint passed by default on the owner's sprint word of 2026-12-23, model Claude Opus 5.5 (`claude-opus-5-5`).
- Provider facts read 2026-12-23 (platform.claude.com: models overview, pricing, model-deprecations, opus-5-6 and sonnet-5-6 overviews and migration guides, api-and-data-retention): both Active, released 2026-12-21, retirement not sooner than 2027-12-21; $4 / $20 and $2 / $10; max output 128K; thinking "Adaptive (always on)"; `thinking` omitted or `adaptive`, `disabled` and `between_tools` are a 400; effort low, medium (default), high, xhigh, max; omit `temperature`, `top_p`, `top_k`. Covered Models needing 30-day retention: Fable 5.2/5.1/5, Mythos, Opus 5.6 (not Sonnet 5.6); "A Claude API organization with standard data retention already meets the 30-day requirement."
- AC4 not run (no paid call in this build). AC5's site part: the cost figures and the readme stay true (the default is unchanged; `_tools/check_cost_copy.py` against this worktree prints NO PROBLEMS), but the `feature-ai` capture on `docs.md` L144 shows the old label "Claude Sonnet 5.5 — best quality/cost balance"; a new capture needs the showcase site, which this build may not touch, so the site's draft pull request is left open for the session (alt text and capture change together).
- Deviation: implemented directly by the build agent (no separate implementation subagent), the change being small; review by one context-free Opus subagent (quick lens).
- AC numbers in the tasks are the Jira item's acceptance criteria 1–7.

## Plan Change Log

## Review Triage Log

Pass 1 (quick lens, 2026-12-23): 0 high, 0 medium, 3 low, 0 false, 0 maybe-false.
- low, defer: site `docs.md` L144 `feature-ai` capture and alt text show the old Sonnet 5.5 label. Real (the label is now "Claude Sonnet 5.5"); the default and its price are unchanged. A new capture needs the showcase site, out of this build's limits: left to the session as the site's own draft pull request.
- low, patch: `memory/llm-options-architecture.md` L11/L13 counts (eight models, one hint, largest request) now stale. Patched in place.
- low, patch: the plan's task boxes unticked, its site note wrong, the AC numbers undefined. Patched (boxes ticked, note corrected, AC numbers named as Jira's).

## Design Notes

The default stays Sonnet 5.5 (the item's decision of 2026-12-22). The comparison for the session is in the pull request.

## Verification

**Commands:**
- `php -l` on the two touched PHP files -- no syntax errors
- `for f in tests/harness/*.php; do php "$f" || break; done` -- all green
- `npm run test:unit`, `npm run lint:js` -- green

**Manual checks (if no CLI):**
- Owner's look: two paid Reviews (Opus 5.6, Sonnet 5.6) on the showcase, `stop_reason`, output tokens, latency against Review's 120 s.
