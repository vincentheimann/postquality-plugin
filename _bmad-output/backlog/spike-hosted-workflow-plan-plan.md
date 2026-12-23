---
title: "Should PostQuality offer a hosted workflow plan for sites without their own n8n?"
ticket: PQM-51
status: review
---

# Plan: spike PQM-51 (hosted workflow plan)

**Goal.** Give the owner what they need to decide go or no-go on a hosted workflow plan: the options compared with evidence, a forecast with every input marked, the risks with mitigations, a reading against the North Star, and a draft ADR. No code.

**Output.** `_bmad-output/backlog/spike-hosted-workflow-plan-findings.md`.

## Tasks
1. Read the repository's own facts: `docs/north-star.md`, ADRs 0009, 0010, 0013, 0015 and 0016, `docs/policies/privacy.md`, `docs/distribution.md`, `docs/cost-example.md`, `docs/user-paths.md` A4. Read the GitHub release download totals as the funnel's only install count.
2. Read the outside sources on the web, each with its page and the date: n8n's licence and licence FAQ, n8n Cloud's prices, small hosts' prices, Anthropic's commercial terms, usage policy, retention and DPA, OpenAI's data controls, GDPR Art. 28 and 44, the Swiss FADP Art. 16 and the Swiss-US framework, WordPress.org guidelines 5, 6, 7 and 9, Freemius's fees and features.
3. Write the findings: options (status quo; (a) a shared n8n the owner runs; a hosted n8n per customer; (b) a commercial n8n licence; (c) a hosted proxy without n8n, and the plugin calling the provider directly; (d) guidance and partner referral), each with gain, data flow, legal duties, cost per site per month, owner's load, risks, plugin changes, North Star line.
4. The forecast for low, base and high adoption at 12 and 24 months, every input marked Fact, Assumed or Estimate; the break-even.
5. The risk table (licence, data protection, security, abuse, availability and support, directory rules, brand and promise), deal-breakers marked.
6. The recommendation, the facts that would change it, the smallest demand experiment, the draft ADR, the proposed follow-ups.

## Acceptance (from the item)
- Given the findings file, when the owner reads it, then each option shows benefits, costs, risks, effort and plugin changes, with sources.
- Given the forecast, when an input is read, then it is marked sourced or assumed, and the break-even is stated.
- Given the risk table, when a risk is read, then it has likelihood, impact, mitigation and who carries it, and deal-breakers are marked.
- Given each option, then one line reads it against the North Star.
- Given the owner's decision, then an ADR records it (criterion 5: open until the owner decides; the draft is in the findings).

## Implementation Notes
- Built from the workspace root by a delegated agent, skill rendered by hand (`bmad-build`, route `full`), plan checkpoint passed by default on the owner's sprint word of 2026-12-23, model Claude Opus 5.5.
- The web reading was delegated to two research agents (Claude Sonnet); the load-bearing n8n FAQ and Anthropic usage-policy sentences were re-read by the orchestrator the same day.
- Criterion 5: the lead session took the recommended option on 2026-12-23 under the project's rule (the owner can overturn it); recorded as ADR 0020 from the findings' draft.
- No Jira item created; follow-ups are proposed in the findings and in a Jira comment.
