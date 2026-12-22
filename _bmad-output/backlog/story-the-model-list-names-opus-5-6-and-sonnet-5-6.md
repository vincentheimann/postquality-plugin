---
id: 185
type: story
title: "The model list names Opus 5.6 and Sonnet 5.6, and the default is reviewed"
parent: none
covers: [B5]
after: []
assignee: ""
refined: false
hitl: true
risk: medium
estimate: ""
---

# The model list names Opus 5.6 and Sonnet 5.6, and the default is reviewed

## Description

Filed by `/lcm` on 2026-12-22. Anthropic's models overview now lists Claude Opus 5.6 (`claude-opus-5-6`, $4 / $20 per million tokens) and Claude Sonnet 5.6 (`claude-sonnet-5-6`, $2 / $10) as current models, with retirement not sooner than 2027-12-21. The registry's "Current models" group offers Fable 5.2, Opus 5.5, Sonnet 5.5 and Haiku 5.5 only. This story adds the two models with the request rules the provider documents for them, and reviews whether the default model (Sonnet 5.5) moves to Sonnet 5.6; the owner decides that. Nothing is retired: every registry model is Active (earliest retirement: Sonnet 4.6, not sooner than 2027-02-17).

## Acceptance Criteria

1. **The new models can be chosen**
   **Given** the Settings → AI tab
   **When** an Administrator opens the model select
   **Then** Opus 5.6 and Sonnet 5.6 are offered with the provider's list price, and the request for each carries only parameters the provider accepts for it
2. **The default is decided and recorded**
   **Given** the owner's decision on the default model
   **When** a site that never chose a model runs a command
   **Then** it uses the model the decision names, and a site that saved a model keeps it

## Boundaries

- Open question: does the default move to Sonnet 5.6, and does Sonnet 5.5 move to "Earlier models"? The cost example is measured on the default and is re-run if the default moves.
- Precedent: story 164 (Fable 5.2); related: story 123 (Custom model ID).

## References

- source — https://platform.claude.com/docs/en/models/overview and https://platform.claude.com/docs/en/about-claude/model-deprecations (read 2026-12-22)
- record — `memory/lifecycle.md`, the "AI models (Anthropic)" row
- decision — `docs/adr/0017-life-cycle-management-by-a-recurring-check.md`
