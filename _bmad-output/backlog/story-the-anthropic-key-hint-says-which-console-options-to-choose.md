---
id: 170
type: story
title: "The Anthropic key hint says which Console options to choose"
parent: none
covers: [UV4]
after: []
assignee: ""
refined: true
hitl: true
risk: low
estimate: ""
---

# The Anthropic key hint says which Console options to choose

## Description

The Claude Console's Create key dialog now asks first where the key will be used, with "Somewhere else" as one of the choices. Then it asks for the key's Expires, Linked account and Scope. The setup guide's workflow step says only "Create one on the API keys page of the Anthropic Console", and the set-up-by-hand steps on the n8n Workflow page say the same. The owner has to guess, and some choices are wrong for n8n. Anthropic's docs send a tool that asks for a key to "Somewhere else". A key with the Organization scope needs an `anthropic-workspace-id` header that the workflow does not send, so every review would fail; by the docs' wording, today's setup would answer such a key with "Could not check the Anthropic API key… Try again in a moment", which points the wrong way. After this story, the hint names the choices that work, in both places, and its link opens the current API keys page. A key with the Organization scope is refused at setup with a message that says what to create instead. The owner proves that refusal with a real key in the Local walk.

## Acceptance Criteria

1. **The hint names the choices that work**
   **Given** the Anthropic API key's help in the setup guide's workflow step, or in the set-up-by-hand steps on the n8n Workflow page, on the Free and the Pro build
   **When** the owner reads it
   **Then** it says to click "Somewhere else" when the dialog first offers other ways to connect, and to set Scope to one workspace, not Organization
   **And** it says the expiry cannot be changed later and reviews stop when the key expires
   **And** it says which Linked account to choose: a key linked to the owner stops working when they leave the organization; for a site a team runs, an organization admin can link the key to a service account; "Not linked" is to be avoided
2. **The link opens the current API keys page**
   **Given** the help's link, in either place
   **When** the owner follows it
   **Then** the Claude Console's API keys page opens in a new tab, at the address Anthropic's docs give, with no redirect through another address. The by-hand link opens in the same tab today; the new tab is part of this story
3. **The product's name is current**
   **Given** every string in the plugin that names Anthropic's console (the two helps, the refused-key and empty-key messages, and the new Organization refusal)
   **When** the owner reads it
   **Then** it names the Claude Console, the name Anthropic's docs use
4. **A key with the Organization scope is refused at setup**
   **Given** a valid key created with Scope set to Organization
   **When** the owner sets up the workflow through the guide, the one path where the plugin checks the key
   **Then** the setup refuses the key before anything is created in n8n, and the message says to create a key scoped to one workspace. The case is Anthropic's answer that the key is not scoped to a workspace; no other answer is read as this case
   **And** a key scoped to one workspace passes, a wrong or expired key gets the refused-key message, and an answer the check cannot read gets the could-not-check message, all as today
5. **Shown on a real Console**
   **Given** the built zip on the owner's Local site
   **When** the owner follows the hint to create a key scoped to one workspace, and also tries a key scoped to Organization
   **Then** the hint matches the dialog they see, the Organization key is refused with the scope message, and the workspace key sets the workflow up and the test ping passes
   **And** if the Organization key is not refused that way, the walk stops there and the fallback in Notes applies

## Boundaries

- Must not change: the key is checked with Anthropic before anything is created in n8n; the key goes into the n8n credential and the site never stores it; a refused or unchecked key leaves n8n untouched.
- Must not change: no message repeats Anthropic's answer or the key. Anthropic's answer is read only to recognise the Organization case; the message is the plugin's own sentence.
- Must not change: the workflow template. Calls to Claude keep their headers; no `anthropic-workspace-id` header is added.
- Out of scope: sign-in methods other than an API key; a warning before a key expires (the site keeps nothing about the key); the header the key is sent in (chore 175).
- Owner only: creating the two test keys in the Claude Console and deleting them after the walk, the Local walk, the merge.

## References

- Anthropic docs — https://platform.claude.com/docs/en/get-api-key (Create a key: "If the dialog first offers other ways to connect, click **Somewhere else**", Expires, Linked account, Scope; the API keys page at `platform.claude.com/keys/api-keys`)
- Anthropic docs — https://platform.claude.com/docs/en/manage-claude/authentication (Choose your path: a Developer API key is for "a server with no identity provider or in a tool that asks for a key")
- Anthropic docs — https://platform.claude.com/docs/en/manage-claude/api-keys (Key types, Scope, Key expiration, "Select a workspace": the answer to a request that leaves the header out)
- records — `memory/n8n-provisioning.md`, the provider-key rule (the key is used in the models request and the credential body only, never stored, never in a reply or an error message)
- copy rules — `docs/brand.md`
- requirements — `_bmad-output/initiative-post-quality-manager/initiative-post-quality-manager.md`, UV4 (guided activation)
- sibling — `_bmad-output/backlog/story-the-n8n-api-key-hint-names-the-scopes-the-setup-needs.md` (story 169, the same fix for the n8n key)
- design — none. The layout guide in Notes is the builder's guide; the owner judges the result in the walk

## Notes

- Fact (`main`, 2026-12-21, checked against the code at refinement): the guided help is in `src/setup/steps.js` (the workflow step's help paragraph under the "Anthropic API key" field, link `https://platform.claude.com/settings/keys`). The same sentence and link are in the set-up-by-hand steps of the n8n Workflow page (`postquality/admin/class-pqm-admin.php`, L2099–L2101). The by-hand path of the guide has no Anthropic key field. The workflow step is the second on the guided path.
- Fact (same check): the key check is `PostQuality_N8n::check_provider_key()` in `postquality/includes/class-pqm-n8n.php` (L1133): `GET /v1/models?limit=1` with `x-api-key` and `anthropic-version`, no workspace header. It reads the status code only: 2xx passes; 401 or 403 is "Anthropic refused this API key. Copy it again from the Anthropic Console under API Keys…"; anything else, a 400 included, is "Could not check the Anthropic API key (HTTP …). Try again in a moment." The empty-key message says "Anthropic Console under API Keys". The templates' Claude nodes call `/v1/messages` with `anthropic-version`; the key reaches them as `x-api-key` from the n8n credential the plugin creates. No `anthropic-workspace-id` is sent anywhere.
- Fact (same check): `tests/js/setup-provision.test.js` pins the help text and the refused-key message; `tests/harness/render-matrix-harness.php` pins the by-hand sentence with its link; `tests/harness/n8n-provisioning-harness.php` pins the check's codes, not its message text.
- Fact (Anthropic docs, read by an agent 2026-12-21): the docs name the product "Claude Console" and the API keys page `platform.claude.com/keys/api-keys`; The old address `platform.claude.com/settings/keys` answered a redirect to it when the agent requested it without signing in on 2026-12-21; the docs do not mention the old address. Of the dialog's entry choices the docs name only "Somewhere else". Expires cannot be changed after creation, and Anthropic emails the key's creator before a key that lasts at least three days expires. Linked account is a personal key (it stops working when its owner leaves the organization), a service account key (only organization admins can pick one) or "Not linked", a legacy workspace key the docs advise against. An expired key answers 401, like a wrong one.
- Fact (same read): with Scope set to Organization, "each Claude API request must name a workspace in the `anthropic-workspace-id` header". A request that leaves it out answers 400 `invalid_request_error` with a message that starts "This API key is not scoped to a workspace". The docs do not name the models call in that sentence, so that today's check gets this answer is inferred, and the walk proves it with a real key.
- Layout guide (no design): the help keeps its first sentence with the link. The choices follow as a short list, one line each (Somewhere else, Scope, Expires, Linked account), in the wording `docs/brand.md` asks for. The same text serves both places. The guided help is one paragraph the key field is described by today, and the by-hand sentence is built around one link, so both change shape: a sentence, then a list, still announced with the field. The messages write "API keys" as the Console does.
- For the plan: the build makes the refusal first and removes it if the walk's Organization key is not refused the documented way. No release-notes line is needed: the key is checked only when a workflow is set up, so no existing site meets the change.
- Decision (owner, 2026-12-21): the plugin does not send `anthropic-workspace-id`. Keys scoped to Organization stay unsupported and are refused with a message; supporting them would add a workspace field to the setup and change the workflow template.
- Decision (owner, 2026-12-21): the set-up-by-hand steps on the n8n Workflow page get the same full advice as the guided step, not only the corrected name and link.
- Decision (owner, 2026-12-21): every string names the "Claude Console", as Anthropic's docs do.
- Decision (owner, 2026-12-21): the owner proves the Organization refusal in the Local walk with two keys they create, one scoped to a workspace and one scoped to Organization with a 3-hour expiry, and deletes both afterwards. Fallback: if the models call does not refuse the Organization key the documented way, criterion 4 is dropped, the hint warns against the Organization scope instead, and the plan records it.
- Decision (owner, 2026-12-21): risk low. The copy and link are revertible at once; the check change only adds a refusal reason before anything is created.
- hitl: the owner creates the test keys in the Claude Console, walks it on Local, and merges.
- Filed 2026-12-21 at the owner's word ("file it as its own ticket"), after they met the dialog during the dbi services blog setup. Refined 2026-12-21: checked against the code and Anthropic's docs and validated by agents outside the conversation, approved by the owner.
