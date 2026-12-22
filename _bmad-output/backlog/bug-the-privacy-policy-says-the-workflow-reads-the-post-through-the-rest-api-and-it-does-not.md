---
id: 192
type: bug
title: "The privacy policy says the workflow reads the post through the REST API, and it does not"
parent: none
covers: []
after: []
assignee: ""
refined: false
hitl: true
risk: low
severity: P3
estimate: ""
---

# The privacy policy says the workflow reads the post through the REST API, and it does not

## Description

The privacy policy tells a reader that after the plugin calls the n8n webhook, "your n8n workflow then reads the post through the plugin's REST API", and that "your workflow can read the same post data again through the plugin's REST API". What happens is different: the plugin puts the post's text in the webhook call itself, and the workflow the plugin provides never fetches anything from the site; its only calls to the site write a result back. The readme says the same thing, so the claim is on the WordPress.org listing too. The owner approves policy wording (`hitl`): the policy, the readme and the site copy are corrected to say how the post really reaches the workflow.

## Reproduction

Read from the code on main at 01ddc0f; no site was run.

1. Open `docs/policies/privacy.md`, section "What the plugin sends, and to whom", L11 and L13: the two sentences above.
2. Open `postquality/templates/n8n-workflow.json` (Pro) and `postquality/templates/n8n-workflow-free.json` and list the HTTP Request nodes (Notes, first fact). None sends a GET. None calls the site to read a post.
3. Open `postquality/includes/pqm-functions.php` L511–553: the payload built for the webhook carries the post's title, excerpt, plain text (first 15,000 characters) and HTML (first 20,000). The template's "Parse Input" node copies those fields (`n8n-workflow.json` L32 onward) and the agents use them from there.
4. Actual: the policy says the workflow reads the post through the REST API. Expected: it says the plugin sends the post to the workflow in the call that starts the run.

## Finding on what is sent

Verified against the code (Notes): every field the plugin builds for the webhook is covered by the policy's list, with two small gaps in the other direction. The list names "the post's ID, title, slug, link, excerpt and content (text and HTML), the command, your site's addresses…, the settings text…, the webhook token…, Yoast…". The payload also holds `post_type` and `post_rest_url` (the post's own REST address, which the Rewrite step writes to), and the policy names neither. Both are about the post and the site, not extra content. Nothing is listed that is not sent. The character caps are not in the policy. So the defect is a wrong sentence about how the post gets to the workflow; the list of what leaves the site is complete apart from those two items, and nothing undisclosed is sent.

## Cause Hypothesis

The sentence came with the first draft of the policies (story 46, 2026-10-09) and was never true of a shipped template: that draft's template already carried the post in the payload and had no read node. It was probably written from the intent that the workflow can fetch a post (`GET /post-score` was the source its notes name), not from what the template does. Later stories (169, 177) edited other lines of the same section and left it as it was.

## Acceptance Criteria

1. **The policy says how the post reaches the workflow**
   **Given** the privacy policy's "What the plugin sends, and to whom" section
   **When** a reader looks for how the post gets to the workflow
   **Then** it says the plugin sends the post in the call to the webhook, in the plugin's own words, true of both the Free and the Pro workflow
2. **No sentence says the workflow reads the post from the site**
   **Given** the policy, the readme's External services section and the in-plugin privacy text
   **When** each is searched for a claim that the workflow reads, or can read, the post through the plugin's REST API
   **Then** none makes it, or each says only what is true after the check in Notes (the open question on the Pro write-back)
3. **Every copy says the same**
   **Given** the copies listed in Notes
   **When** they are compared
   **Then** the same account of how the post reaches the workflow stands in each, and the site's copy follows by its own pull request
4. **The list of data matches the payload, field for field**
   **Given** the payload's fields
   **When** each is checked against the policy's list
   **Then** each is named there, `post_type` and `post_rest_url` included, and nothing is named that is not sent
5. **No promise a user's edit can break**
   **Given** a user edits the workflow in n8n
   **When** a sentence describes what the workflow does
   **Then** it says "the workflow the plugin provides", or makes no claim about the workflow's calls
6. **The date moves**
   **Given** the policy changes
   **When** it is saved
   **Then** its "Last updated" line shows the day of the change
7. **Tests cover the condition found and fixed**
   **Given** the test suite
   **When** it runs
   **Then** a check fails if a copy of the text in the plugin (the readme, the in-plugin privacy text) states that the workflow reads the post through the REST API, or if a payload field is missing from the policy's list; or Notes record why a test adds nothing for a wording change
8. **Or: no change is needed, with proof**
   **Given** the reproduction
   **When** it is run on the current code
   **Then** a node of a shipped workflow does read the post through the plugin's REST API, with the node and the route recorded in Notes, and the ticket becomes "reword the sentence to say exactly what is read" — this supersedes 1 and 2

## Boundaries

- In scope: the sentences about how the post reaches the workflow, the list of data to match the payload, and every copy of them.
- Out of scope: what the plugin sends. No field is added or removed.
- Out of scope: the rest of the policy's wording, and any legal claim; none is added.
- Must not change: the template, the REST routes and the stored data.
- The wording is approved by the owner before it merges. The final text is not decided here.

## References

- parent — none
- found by — the owner's request of 2026-12-22 ("file a ticket for the privacy policy sentence"), checked by reading the code on main at 01ddc0f
- related — story 191, which raises sending unpublished content: it will touch the same section
- related — story 190, the review of the WordPress.org listing copy, which includes the readme's External services section
- policy source — `docs/policies/privacy.md`; the site copy follows from it

## Notes

- Fact (2026-12-22, main at 01ddc0f): the HTTP Request nodes of the Pro workflow (`postquality/templates/n8n-workflow.json`), all on the command that names them. The six agent nodes POST to `https://api.anthropic.com/v1/messages`, credential "Anthropic - __PQM_SITE_HOST__" (header auth): Review L140, Takeaways L208, Sources L276, SEO L344, Audit L412, Rewrite L480. "Update WP Post (Rewrite)" (L565): PATCH to `Parse Input`'s `post_rest_url`, credential "WordPress - __PQM_SITE_HOST__" (basic auth), body `content`, `excerpt` and `status: pending`; it writes, it reads nothing. "POST Result to WordPress" (L655): POST to the payload's `callback_url` (the plugin's `save-review` route; the ping's callback uses the same node), no credential, header `X-PQM-Token` (L641) from the payload's `auth_token`. "Send Notification" (L719): POST to the notification address, only if one is set. There is no GET node and no node that fetches a post or a score. "Format Score" (L91) builds the score report from the Yoast values already in the payload.
- Fact (same state): the Free workflow (`n8n-workflow-free.json`) has four HTTP Request nodes: Review (L128) and Takeaways (L196) to Anthropic, "POST Result to WordPress" (L286, header `X-PQM-Token` L272) and "Send Notification" (L350). It has no WordPress credential and no write-back to the post.
- Fact (same state): "Parse Input" (`n8n-workflow.json` L32; the Free file L32) reads its fields from the webhook body (`post_id`, `title`, `excerpt`, `content`, `content_html`, `slug`, `post_type`, `link`, `post_rest_url`, the Yoast fields, `brand_voice`, `website_context`, `agent_prompts`, `llm`, and the callback fields). The ping path sends back only `callback_url` and `auth_token`.
- Fact (same state): the payload is built in `postquality_n8n_payload()` (`postquality/includes/pqm-functions.php` L511–553): `callback_url`, `auth_token`, `notification_url`, `command`, `post_id`, `slug`, `post_type`, `title`, `link`, `post_rest_url`, `excerpt`, `content` (plain text, cut at 15,000 characters, L542), `content_html` (cut at 20,000, L543), the five Yoast fields (null or empty when Yoast is not active, L544–548), `brand_voice`, `website_context`, `agent_prompts`, `llm`. The token also travels as the `X-PQM-Token` request header (`postquality_n8n_headers()`). The policy's list covers all of these except `post_type` and `post_rest_url`; it does not mention the two caps (not a defect, a precision).
- Fact (same state): which routes accept the webhook token (`postquality/includes/class-pqm-rest-api.php`). `POST /save-review` (L55–60, `check_webhook_token()` at L389) and `POST /ping/{id}` (L63–67, `check_ping_token()` at L407) accept it, and both only write. `GET /workflow?token=` (L86–99, `check_workflow_token()` at L424) accepts it and returns the workflow template, not post data. `GET /post-score` (L47–52), `GET /posts` (L101–106) and `GET /reviews/{id}` (L70–75) need a signed-in user with the plugin's view capability; the token alone does not open them. So "your workflow can read the same post data again through the plugin's REST API" is false as a capability of the token, and the shipped workflow does not try. On Pro, the workflow holds a WordPress credential (a username and an Application Password), which WordPress's own `wp/v2` API accepts for reading and writing posts the user may edit; that is WordPress's API, not the plugin's, and only the Pro workflow holds it.
- Fact (history): the sentences were added by `08c5629` (2026-10-09, story 46, the first policy draft; `git log -S` finds both there, and no later commit). The template at that commit already had the nine HTTP Request nodes listed above (the six Anthropic calls, the PATCH, `callback_url` and `notification_url`), no GET and no `post-score` reference, so the sentence was not true when written. Story 46's notes say the facts were traced to the payload function and `GET /post-score`. Story 169 (`1c81179`, 2026-12-21) rewrote one bullet, "To your n8n instance's API": the connection check's calls with IDs that match nothing, the ping's read of the workflow, and the setup's creating and activating the workflow and its credentials. Bug 177 (`e0f10ed`, 2026-12-21) moved the "Last updated" line from 2026-12-07 to 2026-12-21 and added, to the connection-test sentence in the data-sent bullet, the case of the Pro version's first run with an active license; neither touched the two sentences.
- Fact (same state): the copies of the claim.
  - `docs/policies/privacy.md` L11: "Your n8n workflow then reads the post through the plugin's REST API and calls the AI provider you configured in n8n." And L13: "Your workflow can read the same post data again through the plugin's REST API." Same claim. "Last updated 2026-12-21" is on L3.
  - The site, `postquality.com/privacy.md` (site repo, origin/main) L16 and L18: the same two sentences, and the same date line on L8. Same claim. The site's `docs.md` makes no such claim.
  - `postquality/readme.txt` L57, External services: "Your workflow can read the same post data through the plugin's REST API and writes the result back." Same claim, softer (the first sentence of the policy is not there).
  - In-plugin privacy text (`PostQuality_Admin::privacy_policy_content()`, `postquality/admin/class-pqm-admin.php`, text from about L750 on): it says the post's title, excerpt, content and link and the settings text are sent to the user's own n8n instance, whose workflow sends them to Anthropic. It makes no claim that the workflow reads the post. Not affected. (Its list is shorter than the policy's, and its code comment says to keep it in step with the policy.)
  - `docs/distribution.md` L54: a table row about External services; no such claim. `docs/policies/terms.md`, `refund.md`, `support.md` and `readme-external-services.md` (a pointer): none.
- Fact (same state): the rule for a change. `docs/policies/` is the source and the site's pages are copies, so the policy changes first and the site follows by its own pull request, from the same merge (workspace `CLAUDE.md`, `docs/distribution.md` L139). The readme and the in-plugin text ship in the plugin, so a change to them reaches users with the next release; `docs/policies/` itself does not ship. The story 46 note in `memory/release-readiness.md` records the owner's approval of policy wording as the open step for that draft.
- Fact (2026-12-22, same state): the site clone's checked-out branch is behind its `origin/main` by one commit; the copy was read from `origin/main`.
- Assumption: severity P3, risk low. The sentence misdescribes the mechanism but, by the finding above, every item of content that leaves the site is named, so no reader is misled about what is shared or with whom. It is a policy and a listing, so the wording should be right.
- Assumption: the corrected text states the mechanism, for example "the plugin sends the post to your workflow in that call, and the workflow the plugin provides only writes the result back." This is a suggestion, not decided wording.
- Open question: on Pro the workflow holds a WordPress credential and the Rewrite step writes to the post. The policy already names that credential; should the corrected sentence also say that the Rewrite step changes the post (it saves a rewrite as pending)? The owner decides.
- Open question: should the policy name the two caps (15,000 characters of text, 20,000 of HTML)? They are not a defect, and they change if the code does.
- Open question: should the readme change wait for the listing review (story 190), or go with this ticket?
- Open question: should the in-plugin privacy text carry the same full list as the policy? It is shorter today; the ticket treats that as out of scope.
