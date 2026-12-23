---
title: "What would it take for Review to read, and Rewrite to rewrite, a long post whole?"
ticket: PQM-91
status: review
---

# Plan: spike PQM-91 (a long post, read and rewritten whole)

**Goal.** Give the owner the figures to decide whether the agents' length limits rise, whether a post is split, or whether the limits stay: what each command does to a long post today, what the models and n8n allow, what a long post costs, and one recommendation with its follow-up items. No code.

**Output.** `_bmad-output/backlog/spike-long-post-read-whole-findings.md`.

## Tasks
1. Read the plugin as it is on `origin/main` (83efd4f): the limits and `postquality_read_is_partial()` in `postquality/includes/pqm-functions.php`, the per-agent output budgets and the thinking reserve, the model registry, the Rewrite refusal and the `partial_read` flag in `class-pqm-rest-api.php`, the sentence the screens show (`src/kit/review-summary.js`), the Monthly Quota (`class-pqm-features.php`), the run timeout (`class-pqm-db.php`), and every cut, timeout and write in `postquality/templates/n8n-workflow.json`.
2. Read the repository's measurements: `docs/cost-example.md` (input tokens measured with the token-count endpoint) and story 101's Rewrite measurement in `memory/llm-options-architecture.md`.
3. Read on the web, each with its page and the date: Anthropic's model overview, pricing, context windows, thinking, stop reasons, long requests, token counting and rate limits; n8n's Webhook node, execution timeouts, HTTP Request node, Loop Over Items, Code node runner timeout, memory, and n8n Cloud's plan limits.
4. Write the findings: per command today; per model limits; what n8n adds; sizes and the counting method the owner can run; the options from smallest to largest with a cost formula, risk to the author's text, points and workflow raise; the quota and the token limit; the North Star test; one recommendation, a draft ADR, the proposed follow-ups.

## Acceptance (from the item)
- Given the findings file, when the owner reads it, then questions 1 to 5 of the item are answered with sources and dates, figures read and not remembered, `[VERIFY]` where unread.
- Given the findings, then they end with one recommendation (raise, split or keep) with its cost.
- Given the proposed items, then they are listed for filing and none is created by the spike.

## Implementation Notes
- Built from the workspace root by a delegated agent, skill rendered by hand (`bmad-build`), plan checkpoint passed by default on the owner's word of 2026-12-23, model Claude Opus 5.5.
- The web reading was delegated to two research agents (Claude Sonnet); the orchestrator re-read the load-bearing pages itself the same day (Anthropic's model overview and token-counting page). Quotes that came through the research agents come from a fetch tool that summarises pages: re-check the wording at the source before quoting it in public.
- No paid model call, no call to any site or to n8n (the item's default of 2026-12-23). The one measured run the item allows "if the owner allows it" is proposed as a follow-up that needs no paid call first (reading stored n8n executions).
- Review: a second model (Claude Sonnet) checked 71 of the findings' claims about this repository and every figure against the files and the formulas. It found two problems, both patched: the 2.36 characters a token for HTML rests on an assumption (the memory records the post's length, not the answer's), now labelled so; and the 43 tokens a second is a floor, so "today's limit needs 197 s" became "would need up to 197 s only at that floor". Two line ranges were corrected.
- No Jira item created; the follow-ups are proposed in the findings and in the Jira comment.
