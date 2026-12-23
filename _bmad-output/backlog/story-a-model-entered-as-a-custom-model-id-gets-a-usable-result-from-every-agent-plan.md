---
title: 'PQM-35 A model entered as a Custom model ID gets a usable result from every agent'
type: 'feature'
created: '2026-12-23'
status: 'in-review'
route: 'full'
---

# Plan: PQM-35, an unlisted Custom model ID gets room to think

## Facts read on 2026-12-23 (provider's documentation, platform.claude.com)
Source pages: Models overview, "Thinking configuration" (thinking types by model, output limit, sampling parameters).

- Served and **not in the registry** (on `origin/main`; PR #212 / PQM-42 will list Opus 5.6 and Sonnet 5.6): Claude Opus 5.6, Claude Sonnet 5.6, Claude Fable 5.1, Claude Fable 5, Claude Opus 5, Claude Opus 4.7, Claude Opus 4.6, Claude Opus 4.5; Claude Mythos 5.2, 5.1, 5 (limited availability, verified organisations only).
- Think when the `thinking` key is omitted ("No `thinking` field: Adaptive"): Opus 5.6, Sonnet 5.6, Fable 5.1, Fable 5, Mythos 5.2/5.1/5, Opus 5. Off when omitted ("Off"): Opus 4.7, Opus 4.6, Opus 4.5.
- `"disabled"` is "400 error" on Opus 5.6, Sonnet 5.6, Fable 5.1, Fable 5, Mythos; so the profile never sends `thinking`.
- Maximum output: 128K tokens for all of them except Opus 4.5 (64K). The largest request (Rewrite 12,000 + 12,000 = 24,000) is under every maximum: the owner's condition does not trigger.
- "`max_tokens` covers thinking and text together, and Claude doesn't write past it."
- Sampling, API version 2023-06-01: "Claude 4.7 and later models ... temperature: Only 1, top_p: Only 0.99, top_k: None"; "Any other value returns a 400 error." So `temperature` is never sent to an unknown model.
- The Models API (`capabilities.thinking.types`) reports what a model accepts; it is a new outside call and the item does not ask for it: not used.

## Decision (default recorded in the item, confirmed by the facts)
The unlisted profile of `postquality_model_caps()` says `by_default: true, off: null`: the builder sends `model` and `max_tokens` = budget + `POSTQUALITY_THINKING_RESERVE` (12,000), nothing else, for every agent and effort. Over-reserving a non-thinking model (Opus 4.x) is harmless: only used tokens are billed.

## Tasks
1. `postquality/includes/pqm-functions.php`: the unlisted profile (done).
2. `postquality/admin/class-pqm-admin.php`: the Default Model hint says thinking is not sent and each answer gets extra room (done).
3. Harness: `model-registry-harness.php` Row 7 (unlisted: budget + reserve; other unlisted ids; listed `claude-fable-5-2` unchanged), `render-matrix-harness.php` hint text (done).
4. `memory/llm-options-architecture.md` (done). Release note: in the pull request description (brief of 2026-12-23).

## Not done / not verifiable here
Criterion 3 (the paid live run on Local with a disposable n8n, a licensed Pro build): needs the owner's approval of the spend and the license step.

## Implementation Notes
Built from the workspace root by a delegated agent, skill rendered by hand, plan checkpoint passed by default on the owner's sprint word of 2026-12-23, model Claude Sonnet 5.5. No workflow change: the template (version 12) and the Free template are untouched. `npm run test:unit` could not run: the shared clone's `node_modules` has no `wp-scripts`; no JS file changed.
