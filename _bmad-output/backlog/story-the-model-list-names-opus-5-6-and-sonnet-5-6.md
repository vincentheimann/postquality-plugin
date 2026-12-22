---
id: 185
type: story
title: "The model list names Opus 5.6 and Sonnet 5.6, and the default is reviewed"
parent: none
covers: [B5]
after: []
assignee: ""
refined: true
hitl: true
risk: medium
estimate: ""
---

# The model list names Opus 5.6 and Sonnet 5.6, and the default is reviewed

## Description

Filed by `/lcm` on 2026-12-22. Anthropic's models overview now lists Claude Opus 5.6 (`claude-opus-5-6`, $4 / $20 per million tokens) and Claude Sonnet 5.6 (`claude-sonnet-5-6`, $2 / $10) as current models, with retirement not sooner than 2027-12-21. The registry's "Current models" group offers Fable 5.2, Opus 5.5, Sonnet 5.5 and Haiku 5.5 only. This story adds the two models with the request rules the provider documents for them, and moves Opus 5.5 and Sonnet 5.5 to "Earlier models". The default model stays Claude Sonnet 5.5 (Decision, Notes). Nothing is retired: every registry model is Active (earliest retirement: Sonnet 4.6, not sooner than 2027-02-17).

Both new models think on every request and cannot turn thinking off. Sonnet 5.5, today's default, is the one listed model whose request turns thinking off at low to high effort. So a request for Sonnet 5.6 has the shape of Opus 5.5's: no `thinking` key, the shared 12,000-token reserve added to the output budget.

hitl: the owner approves the spend for one paid Review on each new model (criterion 4), and merges.

## Acceptance Criteria

1. **The new models can be chosen, in the provider's order**
   **Given** the Settings → AI tab, on either build
   **When** an Administrator opens the Default Model select, and on Pro an agent's Model select
   **Then** "Current models" lists Claude Fable 5.2, Opus 5.6, Sonnet 5.6 and Haiku 5.5, in that order, and "Earlier models" lists Opus 5.5, Sonnet 5.5, Opus 4.8, Sonnet 5, Sonnet 4.6 and Haiku 4.5
   **And** each label carries the provider's list price on the day of the build ($4 / $20 for Opus 5.6, $2 / $10 for Sonnet 5.6), the two 5.5 labels lose their superlatives, and no label is repeated
   **And** one hint under the Default Model select says Claude Fable 5.2 and Opus 5.6 need 30-day data retention on the owner's Anthropic account (Notes, Fact: data retention), next to today's Fable 5.2 hint
2. **Every request a new model receives is valid for it**
   **Given** Claude Opus 5.6 or Sonnet 5.6, at each effort level its select offers
   **When** a command runs with it
   **Then** the request carries `model`, `max_tokens` and `output_config.effort` only: no `thinking`, `temperature`, `top_p` or `top_k`
   **And** `max_tokens` is the agent's budget plus the shared thinking reserve at every effort
   **And** every other listed model sends the same request as before
3. **Saved choices keep working, and the default is unchanged**
   **Given** a site that saved Opus 5.5 or Sonnet 5.5 (now under "Earlier models"), a site that saved another listed model, and a site that never saved Settings
   **When** a command runs, before and after an Administrator saves Settings
   **Then** a saved model is used as saved, and a site that never chose a model uses Claude Sonnet 5.5 (Claude Sonnet 5.5, unchanged)
4. **A review with each new model succeeds end to end**
   **Given** the built Free zip on the owner's Local showcase, connected to a disposable n8n, with the Anthropic key from the workspace's `.secrets/` folder, one level above this repo (never printed), and the owner's approval of the spend
   **When** the agent runs Review on a showcase post, once with Opus 5.6 and once with Sonnet 5.6
   **Then** each review is stored and shown, the n8n execution shows no 400 and no timeout, and the Implementation Notes record `stop_reason`, output tokens and latency against the Review node's 120 s
5. **The copies of the list agree with the registry**
   **Given** each copy listed in Notes ("places that repeat the list"), and the site's pages under its documentation-drift rule
   **When** each is read after the build
   **Then** each names the same current and earlier models, prices and default as the registry
6. **Existing sites are told**
   **Given** the Definition of Done in `AGENTS.md`
   **When** the release notes are read
   **Then** one line tells existing sites that Opus 5.6 and Sonnet 5.6 can be chosen, that Opus 5.5 and Sonnet 5.5 moved to Earlier models and still work, and that nothing is removed
7. **Tests cover the list and the request shape**
   **Given** the harness sweep
   **When** it runs
   **Then** rows check each listed model's request against the provider's rules (the two new models included), the select's groups, order, labels and hints, and a saved Sonnet 5.5 and Opus 5.5 kept as saved

## Boundaries

- Must not change: the Custom model ID path and its conservative profile (story 123). A Custom ID equal to a listed ID already gets that entry (`postquality_model_caps()`).
- Must not change: the per-agent effort, `anthropic-version: 2023-06-01`, the agent output budgets, the shared thinking reserve (12,000), the request shape of every other listed model.
- Must not change: the n8n templates (`n8n-workflow.json`, `n8n-workflow-free.json`), their version (11) and the Build nodes' fallback model `claude-sonnet-4-6` (a template line: changing it needs a version bump, which the facts here do not force). No new dependency, no new registry field.
- Must not change: `default_model` (Claude Sonnet 5.5), the literal fallback `claude-sonnet-5-5` for an empty Custom ID, the cost example's figures, `postquality/readme.txt`, ADR 0009.
- If a live run stops at `max_tokens` with no text, the build stops and the owner decides; a per-model reserve (story 164's Decision 6) is out of scope until then.
- Out of scope: other providers (ADR 0009); API version `2026-10-21`; listing more earlier models (Fable 5.1, Opus 5); a per-model thinking reserve; streaming.
- Owner only: the spend before each live run, the merge. The owner's production site is not walked.

## References

- precedent — `_bmad-output/backlog/story-the-model-list-names-anthropic-s-current-models-fable-included.md` (story 164) and its plan `…-plan.md`; story 101 (`story-model-registry-follows-the-provider.md`, moved the default to Sonnet 5.5 on 2026-11-04)
- related — story 123 (Custom model ID)
- source — `memory/llm-options-architecture.md`: "The provider's current models (story 101)", "Claude Fable 5.2 listed (story 164)"
- record — `memory/lifecycle.md`, the "AI models (Anthropic)" row
- decision — `docs/adr/0017-life-cycle-management-by-a-recurring-check.md` (the models rule: "the default model is reviewed at each check")
- decision — `docs/adr/0009-multi-provider-models-and-token-limit.md`
- copy — `docs/cost-example.md`; copy rule: https://github.com/vincentheimann/postquality.com/blob/main/README.md, "Documentation drift"
- process — `AGENTS.md`, Definition of Done (the release-notes line); `.claude/skills/release/SKILL.md`, step 3
- source — https://platform.claude.com/docs/en/about-claude/models/overview, https://platform.claude.com/docs/en/about-claude/model-deprecations, https://platform.claude.com/docs/en/about-claude/pricing, https://platform.claude.com/docs/en/models/sonnet-5-6/overview, https://platform.claude.com/docs/en/models/sonnet-5-6/whats-new-sonnet-5-6, https://platform.claude.com/docs/en/models/opus-5-6/overview, https://platform.claude.com/docs/en/build-with-claude/effort, https://platform.claude.com/docs/en/manage-claude/api-and-data-retention (all read 2026-12-22; `docs.claude.com/en/docs/...` redirects to these)

## Notes

- Decision (2026-12-22, session under the owner's default-recommended rule; the owner may overturn it in the PR): the default stays Claude Sonnet 5.5 in this story. Reason: Sonnet 5.6 cannot turn thinking off, so as default it would think on every request and add the 12,000-token reserve to every budget; the cost example's premise (thinking off, output capped at the budget) and its copies would need re-measuring, at the same $2 / $10 prices. Sonnet 5.5 is Active until at least 2027-09-28. A follow-up to move the default is filed only after criterion 4's measured run shows the thinking-token cost; it is not filed now.
- Decision (2026-12-22, same basis): Opus 5.5 and Sonnet 5.5 move to "Earlier models", as story 101 did for the models the 5.5 generation replaced. They stay selectable and saved choices keep working. The provider's overview now lists only Fable 5.2, Opus 5.6, Sonnet 5.6 and Haiku 5.5 as latest.
- **Assumption: the hint.** Confirm at the plan checkpoint. Opus 5.6 is a Covered Model: the data retention page says "Claude Opus 5.6 requires 30-day data retention unless your organization is eligible to use it with zero data retention. On the Claude API, a request that doesn't meet this requirement returns a 400 error." (Opus 5.6 overview, read 2026-12-22). Story 164 added only a cost hint for Fable 5.2 because the owner's organization is not under zero data retention. This story adds one sentence for both Covered Models the registry lists. The builder drops it if the provider's page no longer says so on build day.
- **Assumption: labels.** "Claude Opus 5.6 — very high quality" and "Claude Sonnet 5.6 — best quality/cost balance"; the 5.5 labels become "Claude Opus 5.5" and "Claude Sonnet 5.5". The builder may reword if a label is repeated or untrue on the build day.
- **Assumption: risk medium.** The registry feeds the selects, the sanitizer, the admin JS and every request; a wrong rule shows only as a 400 at run time. A revert is clean.
- **Route (for the build plan): full.** More than three files (registry, admin hint, three harnesses, README, release notes, two memory records), a paid live run, and a site drift check. Not `oneshot`.
- Fact (2026-12-22, main at c053df8; models overview, "Latest models" table): "Claude API ID `claude-opus-5-6`", "`claude-sonnet-5-6`"; "Claude API alias `claude-opus-5-6`", "`claude-sonnet-5-6`" (the alias row repeats the ID: "Dateless IDs are their own pinned snapshot"). The registry never adds a date suffix.
- Fact (2026-12-22; models overview; model pages "Latest. Released December 21, 2026."): display names "Claude Opus 5.6" and "Claude Sonnet 5.6". Status "Active (latest)". The pages show no preview or beta flag: generally available.
- Fact (2026-12-22; models overview, pricing page "Model pricing"): Opus 5.6 "$4 / input MTok, $20 / output MTok"; Sonnet 5.6 "$2 / input MTok, $10 / output MTok". Both: "Context window 1M tokens", "Max output 128K tokens". Pricing page: no long-context surcharge ("Claude 4.6 and later models (except Claude Haiku 5.5) … include the full 1M token context window at standard pricing"). Same prices as Opus 5.5 and Sonnet 5.5. The tokenizer note ("approximately 30% more tokens for the same text") applies to 4.7 and later models, which includes 5.5.
- Fact (2026-12-22; model-deprecations "Model status"): `claude-opus-5-6` and `claude-sonnet-5-6` "Active … Not sooner than December 21, 2027"; `claude-opus-5-5` "Not sooner than September 22, 2027"; `claude-sonnet-5-5` "Not sooner than September 28, 2027". Nothing in the registry is deprecated (Haiku 4.5's listed "Not sooner than October 15, 2026" has passed, state still Active; Opus 4.5 is deprecated and not in the registry).
- Fact (2026-12-22; models overview "Thinking" row): Opus 5.6 and Sonnet 5.6 "Adaptive (always on)". Sonnet 5.6 migration guide: "Omit `thinking`, or set its type to "adaptive". You can't turn thinking off or set a thinking budget." Sonnet 5.6 what's-new: "`thinking: {"type": "between_tools"}`, returns a 400 error". Effort page: Opus 5.6 "Sending `thinking: {"type": "disabled"}` returns a 400 error at every effort level"; Sonnet 5.6 "A thinking type of "disabled" or "between_tools" returns a 400 error at every effort level." Registry shape for both: `by_default` true, `off` null, `off_up_to` null (Opus 5.5's entry).
- Fact (2026-12-22; effort page): "Claude Opus 5.6 supports all five effort levels", "Claude Sonnet 5.6 supports all five effort levels" (`low`, `medium`, `high`, `xhigh`, `max`). Default effort `medium` for both (Sonnet 5.5 defaulted to `high`). The plugin always sends the agent's effort, so the provider default changes nothing here.
- Fact (2026-12-22; Sonnet 5.6 migration guide, "Request requirements"): "Sampling parameters: Omit `temperature`, `top_p`, and `top_k`"; "Tool choice: Use `auto` or `none`"; "Prefill: Don't end `messages` with a prefilled assistant turn." Opus 5.6's migration guide says the same for Opus 5.5 → 5.6 ("Omit temperature, top_p, and top_k", "Don't end messages with a prefilled assistant turn", tool choice `auto` or `none`). The workflow sends none of these (story 164's check of the Build nodes). Entry: `supports_temperature` false.
- Fact: data retention (2026-12-22; models overview, Opus 5.6 overview, API and data retention page): "Claude Opus 5.6 requires 30-day data retention unless your organization is eligible to use it with zero data retention. On the Claude API, a request that doesn't meet this requirement returns a 400 error." The page's Covered Models list: "Claude Fable 5.2, Claude Fable 5.1, and Claude Fable 5", Mythos, "Claude Opus 5.6". Sonnet 5.6 and Opus 5.5 are not on it. The owner's organization is not under zero data retention (story 164, Decision 9).
- Fact (2026-12-22; Sonnet 5.6 what's-new): "On Claude Sonnet 5.6, a response can start with `thinking` blocks, and thinking counts toward `max_tokens`." The Parse nodes read the first `text` block (story 164 checked this), and a reply with no text block is stored as an error (`template-failure-harness.php` rows from story 164), so no template change. Also "Claude Sonnet 5.6 returns each summary after the reasoning ends" applies to streaming only; the workflow does not stream.
- Fact (2026-12-22; models overview): latency "Fast" for Sonnet 5.6, "Moderate" for Opus 5.6 (Sonnet 5.5's row is not on the current table). The Review node waits 120 s, Takeaways, Sources and SEO 60 s, Audit and Rewrite 180 s. Whether a review fits is for criterion 4 to measure: not established.
- Not established (no page states it): the output tokens and latency of this plugin's prompts on either model; whether `claude-opus-5-6` or `claude-sonnet-5-6` answer with the capabilities above on the Models API (`GET /v1/models/<id>`; the builder checks, as 164's build-day check did); a zero-data-retention carve-out for Opus 5.6 beyond "check whether your organization is eligible".
- Fact (`main`, c053df8): the registry entry shape fits both models without a new field. Today: `postquality_model_registry()` `pqm-functions.php` L84 (docblock L56–82) lists the eight models; `'claude-opus-5-5'` is the template for both new entries.
- Fact: places a model ID, label, price, tier or default lives (`main`, c053df8), and whether this story touches each:
  - `postquality/includes/pqm-functions.php` L84–150: registry (ID, label, price string, `group`, `supports_temperature`, `effort_levels`, `thinking` rule). **Touched:** two new entries, two entries' `group` and labels.
  - same file L38: `'default_model' => 'claude-sonnet-5-5'`. Touched only by a later default move (Notes). L184: literal fallback `claude-sonnet-5-5` for an empty Custom ID, and `postquality/admin/class-pqm-admin.php` L332 (same literal, the JS `defaultModel`). Touched only by a later default move (Notes).
  - same file L160 `postquality_model_caps()`, L176 `postquality_effective_model()`, L218 `POSTQUALITY_THINKING_RESERVE`, L225 `postquality_llm_params()`: all read the registry. Per-model knobs live only in the registry entry (temperature flag, effort list, thinking rule); the agent budgets (L196ff) and the reserve are shared. **Untouched.**
  - `postquality/admin/class-pqm-admin.php`: Default Model select L1032–1046, its hints L1043–1044 (**touched:** one hint line added); `render_model_options()` L2060 (optgroups, " (%s per MTok)" suffix: reads the registry, untouched); sanitizer `$registry_keys` L516, L540, L619 (read the registry: untouched, so a saved 5.5 ID stays valid); `$effort_labels` L1203 (lists all five levels: untouched); `modelRegistry` localize L337 (untouched). `postquality/admin/js/pqm-admin.js` L246: reads the localized registry (untouched).
  - Cost or price tables: none in code; prices live only in the registry's `pricing` strings and `docs/cost-example.md` (default model's prices and thinking premise, L7–16, measured on 2026-11-04). `bin/count-cost-example.py` L53 `DEFAULT_MODEL`. All three touched only under a later default move.
  - Templates: `postquality/templates/n8n-workflow.json` (six `claude-sonnet-4-6` fallbacks, e.g. L101, version 11) and `n8n-workflow-free.json` (two, L89, derived by `bin/derive-free-template.php`): **untouched**. They name no listed model.
  - Harnesses: `tests/harness/model-registry-harness.php` (`$CURRENT` L34, Rows 1–5 L81–187, custom rows L205–215, `$PROVIDER`/`$LABELS` and the list checks L220–262, the sweep L264ff, the "Sonnet 5.5 and Haiku 5.5 turn thinking off" row near the end): **touched** (new keys, groups, labels, prices, thinks-always rows, Sonnet 5.5's existing rows stay as it still turns thinking off; the Custom row for each new ID). `tests/harness/render-matrix-harness.php` L1751–1790 (current and earlier ID lists, labels with prices, "per MTok" option count, the Fable hint, the selected default): **touched**. `tests/harness/sanitize-matrix-harness.php` (earlier IDs as inputs, no Sonnet 5.5 or Opus 5.5): add one row that a posted `claude-sonnet-5-5` and `claude-opus-5-5` stay as saved. `tests/harness/template-failure-harness.php`, `free-build-harness.php`, `template-guard-harness.php`: name no registry model, untouched. Jest tests (`tests/js/`) and `src/` name no model: untouched.
  - Docs and records: `README.md` L33 (the feature line naming every model: **touched**); `docs/release-notes/unreleased.md` (does not exist on `main` after 4.2.0: re-create under `## Upgrading from an earlier version`; **touched**); `memory/llm-options-architecture.md` L11–13 and `memory/lifecycle.md` L7 (the "In use" and "Latest seen" cells: **touched**); `docs/adr/0009-multi-provider-models-and-token-limit.md` L14 (names the default: a later default move only); `n8n/workflow-diagram.md` L71 ("Claude Opus 5.5" as an example of a thinking model: reword to the current Opus, **touched**, v11 waits unchanged); `docs/cost-example.md` L14 (the thinking-reserve sentence names Fable 5.2 and Opus 5.5 as models that cannot turn thinking off: add Opus 5.6 and Sonnet 5.6; figures untouched) **touched**. `postquality/readme.txt` L37 (names the default only): a later default move only.
  - `docs/user-paths.md` names no model (checked 2026-12-22): nothing to change.
  - The site (`postquality.com`, separate repo, draft PR only if a copy changes): the AI-tab capture's alt text in `features.md` quotes Sonnet 5.5's label and price (per story 164's Notes), and Sonnet 5.5's label changes here, so the drift check is expected to find one change. `_tools/check_cost_copy.py` must end "NO PROBLEMS".
- Fact (story 164, as precedent): it listed Fable 5.2 first, kept the default (Sonnet 5.5) and the cost example, changed no template, added a hint, and wrote one release-notes line. Story 101 moved the default (Sonnet 4.6 → 5.5) on 2026-11-04 and re-measured the cost example in the same story. The default is not stored by activation: only a Settings form save stores `default_model` (`memory/llm-options-architecture.md` L11), so a site that saved Settings keeps its model and a site that never did follows the registry's default at run time.
- Later default move (not in this story, for the follow-up): moving the default to Sonnet 5.6 would touch `default_model` and the two literal fallbacks, the harness rows that say Sonnet 5.5 (`model-registry-harness.php` L164–187, `render-matrix-harness.php` L1777–1778), `bin/count-cost-example.py` L53 and a re-run, `docs/cost-example.md` (model, prices, the thinking premise), `postquality/readme.txt` L37, the site's cost copies under the drift check, ADR 0009 L14, and a second release-notes line telling sites that never saved Settings what changed. No template change or version bump, since the plugin sends the model in each request.
- hitl, in order:
  1. Owner: approves the criteria and confirms the hint Assumption at the plan checkpoint (done for the two Decisions above).
  2. Agent (the build): the registry, the hint, the harness rows, the copies and the release-notes line, in a draft pull request; the site's copy in its own draft pull request.
  3. Agent: build-day check of both IDs against the Models API (key from `.secrets/`, never printed) and the three docs pages.
  4. Owner: approves the spend. Then the agent runs criterion 4's two Reviews on the Local showcase.
  5. Owner: merges.
