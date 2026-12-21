---
id: 175
type: story
title: "The Anthropic key is sent in the header the docs recommend"
parent: none
covers: []
after: []
assignee: ""
refined: false
hitl: false
risk: medium
estimate: ""
---

# The Anthropic key is sent in the header the docs recommend

## Description

The plugin's key check and the n8n workflow send the Anthropic API key in the `x-api-key` header. Anthropic's docs, as read on 2026-12-21, show `Authorization: Bearer` as the main form and call `x-api-key` a legacy fallback. Both work today. This ticket first checks that reading, then decides whether the key check and the workflow's credential move to the recommended header, and what existing setups need when they do.

## Acceptance Criteria

1. **The claim is checked**
   **Given** Anthropic's API docs on authentication
   **When** the builder reads them
   **Then** the ticket records, with the page and the date, which header the docs recommend, what they say about `x-api-key`, and any date they give for its end
2. **A decision is recorded**
   **Given** the checked claim
   **When** the owner decides
   **Then** a dated Decision line says move now, move later with a named trigger, or stay, and `memory/lifecycle.md` carries the fact

## Boundaries

- Out of scope until the Decision: any change to the key check, the workflow template or the credential in n8n.
- Must not change: the key is never stored by the site.

## References

- Anthropic docs — https://platform.claude.com/docs/en/manage-claude/api-keys and the API overview's header table (not opened at filing; an agent's summary is in Notes)
- records — `memory/lifecycle.md` (what the plugin uses from each tracked part)
- sibling — `_bmad-output/backlog/story-the-anthropic-key-hint-says-which-console-options-to-choose.md` (story 170, where the finding came up)

## Notes

- Fact (2026-12-21, an agent's read of Anthropic's docs during story 170's refinement, not checked a second time): "the docs now show `Authorization: Bearer <key>` as the primary form. They call `x-api-key` a 'legacy fallback' and say 'Send only one.'"
- Fact (`main`, 2026-12-21): `PostQuality_N8n::check_provider_key()` sends `x-api-key`. The Anthropic credential the plugin creates in n8n is a header credential named `x-api-key`, and the Claude nodes of both templates read the key from it. A move would change the credential's header name, so existing setups would need their credential updated or re-created.
- Open question: do the docs give an end date for `x-api-key`? Without one, this is housekeeping, not urgent.
- Open question: is this one ticket, or a spike followed by a build? Settle at refinement.
- Assumption: risk medium, because a move touches the credential every existing setup holds.
- Filed 2026-12-21 at the owner's word, from story 170's refinement.
