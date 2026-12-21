---
id: 170
type: story
title: "The Anthropic key hint says which Console options to choose"
parent: none
covers: [UV4]
after: []
assignee: ""
refined: false
hitl: true
risk: low
estimate: ""
---

# The Anthropic key hint says which Console options to choose

## Description

The Claude Console's Create key dialog now asks first where the key will be used: "Your own machine", "Cloud or Kubernetes", "CI Pipeline" or "Somewhere else". Then it asks for the key's Expires, Linked account and Scope. The setup guide's step 2 says only "Create one on the API keys page of the Anthropic Console", so the owner has to guess. Three of those choices are wrong for n8n. The first three entry choices steer to CLI sign-in or Workload Identity Federation, which n8n cannot use. The Organization scope needs an `anthropic-workspace-id` header that the workflow does not send. After this story, the hint names the choices that work. A key whose scope would make every review fail is refused at setup, or, if that cannot be detected, named in the hint as the thing to avoid.

## Acceptance Criteria

1. **The hint names the choices that work**
   **Given** the setup guide's step 2, on either build
   **When** the owner reads the Anthropic API key field's help
   **Then** it says to click "Somewhere else" when the dialog offers other ways to connect, to set Scope to one workspace (not Organization), and to note the expiry date, because reviews stop when the key expires
   **And** it says a service account key suits a site run by a team, and a personal key stops working when its owner leaves the organization
2. **The link opens the current API keys page**
   **Given** the help's link
   **When** the owner follows it
   **Then** the Claude Console's API keys page opens in a new tab, with no redirect through another page
3. **The product's name is current**
   **Given** every string in the plugin that names Anthropic's console (the step 2 help, the refused-key and empty-key messages)
   **When** the owner reads it
   **Then** it names the Claude Console, the name Anthropic's docs use, and the same page as the link
4. **A key with the Organization scope is caught at setup**
   **Given** a valid key created with Scope set to Organization
   **When** the owner sets up the workflow
   **Then** the setup refuses the key before anything is created in n8n, and the message says to create a key scoped to one workspace
   **And** a key scoped to one workspace passes as today
5. **Shown on a real Console**
   **Given** the built zip on the owner's Local site
   **When** they follow the hint to create a key, and also try a key scoped to Organization
   **Then** the hint matches the dialog they see. The Organization key is refused with the scope message (or, per the Notes, the hint warns about it). The workspace key sets the workflow up and the test ping passes

## Boundaries

- Must not change: the key is checked with Anthropic before anything is created in n8n; the key goes into the n8n credential and the site never stores it; a refused or unchecked key leaves n8n untouched.
- Must not change: the workflow template. Calls to Claude keep their headers; no `anthropic-workspace-id` header is added (Decision below).
- Out of scope: Workload Identity Federation for n8n; the manual setup path's copy, unless it names the console the same way (then criterion 3 covers it).
- Owner only: the Local walk, the merge.

## References

- Anthropic docs — https://platform.claude.com/docs/en/get-api-key (Create a key: "If the dialog first offers other ways to connect, click **Somewhere else**", Expires, Linked account, Scope; the API keys page at `platform.claude.com/keys/api-keys`)
- Anthropic docs — https://platform.claude.com/docs/en/manage-claude/authentication (Choose your path: a Developer API key is for "a server with no identity provider or in a tool that asks for a key")
- copy rules — `docs/brand.md`
- requirements — `_bmad-output/initiative-post-quality-manager/initiative-post-quality-manager.md`, UV4 (guided activation)
- sibling — `_bmad-output/backlog/story-the-n8n-api-key-hint-names-the-scopes-the-setup-needs.md` (story 169, the same fix for step 1's n8n key)

## Notes

- Fact (`main`, 2026-12-21): the help is in `src/setup/steps.js` (the step 2 help paragraph, link `https://platform.claude.com/settings/keys`). The key check is `PostQuality_N8n::check_provider_key()` in `class-pqm-n8n.php` (L1133): `GET /v1/models?limit=1` with `x-api-key` and no workspace header; 401/403 is "Anthropic refused this API key…", and the empty-key message says "Anthropic Console under API Keys". The templates send `x-api-key` and `anthropic-version` to `/v1/messages` and no `anthropic-workspace-id` (checked 2026-12-21).
- Fact (Anthropic docs, read 2026-12-21): Expires cannot be changed after creation. Linked account is a personal key, a service account key (only organization admins can pick one) or "Not linked", a legacy workspace key the docs advise against for new integrations. Scope Organization needs the `anthropic-workspace-id` header on every request.
- Open question: what does a key scoped to Organization get from `GET /v1/models` without the workspace header, and from `POST /v1/messages`? If the models call already refuses it (401 or 403), only the message changes (criterion 4 reads the error body to tell scope from a bad key). If the models call passes and the messages call fails, the check needs a call that fails the same way without costing tokens (for example token counting). Settle it with a real key before planning. If no free call tells the two apart, criterion 4 becomes a hint-only warning; record that as a Decision.
- Open question: does `platform.claude.com/settings/keys` still open the API keys page, or redirect? The docs name `platform.claude.com/keys/api-keys`.
- Decision (agent proposal, 2026-12-21, for the owner to confirm): the plugin does not send `anthropic-workspace-id`. Supporting Organization-scoped keys would add a workspace field to the setup for a choice the hint can steer away from.
- Assumption: risk low. The copy and link are revertible at once; the check change only adds a refusal reason before anything is created.
- hitl: the owner creates the test keys in the Claude Console (one workspace-scoped, one Organization-scoped), walks it on Local, and merges.
- Filed 2026-12-21 at the owner's word ("file it as its own ticket"), after they met the dialog during the dbi services blog setup.
