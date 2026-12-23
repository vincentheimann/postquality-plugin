# Webhook contract: driving the workflow from a chat tool

This page is the contract between a caller (a Slack, kChat or Teams bot, or any automation),
WordPress and the n8n workflow, field by field. It describes **workflow template version 12, revision 2**
(`POSTQUALITY_WORKFLOW_VERSION` and `POSTQUALITY_WORKFLOW_REVISION` in `postquality/postquality.php`; both templates stamp them) as written
on the code of `main` at commit adc22c1, updated for revision 2 (PQM-71, 73, 74, 85, 86). A newer template changes the contract: check the version a site reports
before relying on a detail. The flow, version by version, is in [workflow-diagram.md](workflow-diagram.md);
this page does not repeat it.

Sources are named as `file` + function, or **Template node** (`postquality/templates/n8n-workflow.json`
= Pro template, `n8n-workflow-free.json` = Free template; node names are the same in both unless said).
Paths of PHP files are under `postquality/includes/`.

## 1. The two ways in

| | (a) Through WordPress (recommended for a chat tool) | (b) The n8n webhook directly |
|---|---|---|
| Call | `POST /wp-json/post-quality/v1/trigger-review` | `POST` the production webhook URL of the workflow (`/webhook/<path>`, not `/webhook-test/`) |
| Body | `{post_id, command}` | the payload of section 2 |
| Authentication | WordPress: a signed-in user, for a tool an Application Password (HTTP Basic) | header `X-PQM-Token: <token>` (the site's webhook token) |
| What WordPress checks | capability, post, plan, role, monthly quota (section 6) | nothing: n8n only checks the header |
| Who builds the payload | the plugin | the caller |

**(a) `POST /trigger-review`.** Arguments: `trigger_review_args()` (`class-pqm-rest-api.php` L730):

| Field | Type | Required | Default | Note |
|---|---|---|---|---|
| `post_id` | integer | yes | none | |
| `command` | string | no | `review` | one of the keys of `PostQuality_Features::registry()` (`class-pqm-features.php`): Free build `review`, `takeaways`, `score`; the Pro build adds `rewrite`, `sources`, `seo`, `audit` (`paid_registry__premium_only()`). Any other value, `apply` included (removed in PQM-85: no route ever ran it), is refused by WordPress as an invalid parameter. `ping` is not in the list: it is not available through (a). |

Permission (`check_can_trigger_post()`, L323): the user holds any `postquality_run_*` capability
(`check_can_trigger()`, L306) **and** `edit_post` on the post. The callback (`trigger_review_callback()`,
L745) then:

1. refuses with `400 pqm_not_configured` when the site has no n8n webhook URL (L755);
2. refuses a command the user's role or plan does not allow, `403 pqm_feature_gated` (`why_not()`, L769, `gate_error()`);
3. refuses when the monthly quota is spent, `429 pqm_quota_exceeded` (L777; no quota for a user who holds `postquality_run_paid_agents`, or when the limit is 0: `quota_state()`);
4. accepts only a post of type `post` in status `publish`, `pending` or `draft`, else `404 pqm_invalid_post` (L798); a draft takes `review` only (`400 pqm_review_only_on_draft`, L808) and needs a title and some text (`400 pqm_draft_empty`, L815);
5. on the Pro build only, refuses `rewrite` for a post whose HTML is longer than `POSTQUALITY_HTML_LIMIT` (20000 characters), `400 pqm_post_too_long` (L829): Rewrite writes its answer over the whole post and is sent only that many characters, so a longer post would lose its end. Nothing is sent and no quota is spent; the other commands still run on that post;
6. builds the payload (`postquality_n8n_payload()`) and POSTs it to the webhook with a 5 second timeout (L849); an unreachable n8n is `502 pqm_n8n_error`;
7. when n8n answers 2xx: spends one quota unit, writes a `processing` placeholder row for the post and command (L875 onward), and answers `200 {"success": true, "message": "...", "n8n_status": <http code>, "quota_remaining": <int or null>}`. When n8n answers anything else, `success` is `false`, nothing is spent and nothing is written (the answer is still HTTP 200: read `success`).

The result is **not** in this answer: it arrives later (section 5).

**(b) The n8n webhook.** `postquality_n8n_headers()` (`pqm-functions.php` L630) sends `Content-Type: application/json` and
`X-PQM-Token: <token>` (`PostQuality_N8n::TOKEN_HEADER`, `class-pqm-n8n.php` L50). The **Webhook Trigger**
node (`httpMethod` POST, `authentication` `headerAuth`) checks that header against its n8n credential; n8n
refuses a call without the right one and no step runs (the HTTP status is n8n's own, not in this repository). Since revision 2
the trigger answers through the Respond to Webhook nodes after **Parse Input** (response mode "Using Respond to Webhook
node"), so a call the workflow cannot run is refused in the answer itself (section 4).

## 2. The payload the workflow receives

Built by `postquality_n8n_payload()` (`pqm-functions.php` L574). The workflow's **Parse Input** node reads
`command` and `post_id` (the only required fields, see below) and gives every other field a default when absent
or empty (same code in both templates, but for the variant stamp):

| Field | Type | Required | Default when absent (Parse Input) | What the plugin sends |
|---|---|---|---|---|
| `command` | string | **yes** | none; lower-cased and trimmed | the command |
| `post_id` | integer | **yes** (except for `ping`) | none | the post ID |
| `callback_url` | string | needed to get a result stored | `''` | `rest_url('post-quality/v1/save-review')` |
| `auth_token` | string | needed to get a result stored | `''` | the site's webhook token |
| `notification_url` | string | no | `''` | the Settings value; `''` for a draft (`pqm-functions.php` L595) |
| `slug` | string | no | `''` | post slug |
| `post_type` | string | no | `'post'` | post type |
| `title` | string | no | `''` | post title, HTML entities decoded |
| `link` | string | no | `''` | permalink |
| `post_rest_url` | string | no | `''` | REST address of the post (`''` when its type is not in REST); Rewrite PATCHes it |
| `excerpt` | string | no | `''` | excerpt or the first 55 words |
| `content` | string | no | `''` | plain text, cut at `POSTQUALITY_TEXT_LIMIT` (15000 characters) |
| `content_html` | string | no | `''` | HTML, cut at `POSTQUALITY_HTML_LIMIT` (20000 characters) |
| `seo_score` | number | no | `0` | Yoast SEO score; `null` without Yoast |
| `readability_score` | number | no | `0` | Yoast readability score; `null` without Yoast |
| `focus_keyphrase` | string | no | `''` | Yoast, `''` without it |
| `meta_description` | string | no | `''` | Yoast, `''` without it |
| `seo_title` | string | no | `''` | Yoast, `''` without it |
| `brand_voice` | string | no | `''` | the resolved Editorial Standards text |
| `website_context` | string | no | `''` | the resolved Website Context text |
| `agent_prompts` | object | no | `{}` | per-agent prompt overrides |
| `llm` | object | no | `{}` | per-agent model request fragments (`postquality_llm_map()`) |

Rules in **Parse Input** (both templates):

- `command` is lower-cased and trimmed before use.
- A call with no `command` is refused at once (section 4).
- `ping` is handled next: the item keeps only `callback_url` and `auth_token` and needs no `post_id`. The plugin's own test ping calls back `…/post-quality/v1/ping/<id>` (`ping_callback()`, L665), not `/save-review`.
- A command no PostQuality template knows (anything but `score`, `review`, `takeaways`, `sources`, `seo`, `audit`, `rewrite`, `ping`; `apply` included since PQM-85), or a missing `post_id` (and not `ping`), is refused at once (section 4). A paid command on the Free template is known: it goes on to Error Fallback (section 3).
- Both templates stamp `workflow_version` and, since PQM-58, `workflow_revision` (a fix that needs no re-import raises the revision, one that does raises the version). The Free template also stamps `workflow_variant: 'free'`.

## 3. The commands, and what any other one does

Read from **Route Command** (a Switch on `command`):

| Template | Commands routed | Other commands |
|---|---|---|
| Pro (`n8n-workflow.json`) | `score`, `review`, `takeaways`, `sources`, `seo`, `audit`, `rewrite`, `ping` | **Error Fallback** |
| Free (`n8n-workflow-free.json`) | `score`, `review`, `takeaways`, `ping` | **Error Fallback** |

**Error Fallback** builds an item with `error: true`, a message (`This workflow has no step for the "<command>" command.` unless Parse Input gave one; do not match on the wording), `overall_score` 0, empty `status` and `result` `{}`. It goes to **POST Result to WordPress**, so a site that knows the command stores an error row. Example: `sources` on the Free template.

`score` reads only the Yoast values already in the payload (no AI call). `ping` makes no AI call either. `rewrite` (Pro) is the only command that writes to the post: it PATCHes `post_rest_url` with an n8n Basic Auth credential (an Application Password) and sets the post to `pending`.

## 4. The immediate reply

Since revision 2 (PQM-86) the answer comes right after **Parse Input**, before any AI call: **Call Accepted?** sends
the item to one of two Respond to Webhook nodes.

- **Respond Accepted** (HTTP 200), then the run goes on to **Route Command**:
  - Pro: `{"ok":true,"workflow_version":12,"workflow_revision":2}`
  - Free: `{"ok":true,"workflow_version":12,"workflow_revision":2,"workflow_variant":"free"}`
- **Respond Refused** (HTTP 400), and the run ends there, with no callback to WordPress and no notification:
  `{"ok":false,"error":"<plain message>"}`, for a call with no `command`, a command no PostQuality template knows, or
  no `post_id` (not `ping`). The message names the case and lists the commands; it never repeats the token or the
  payload. Do not match on its wording.

Revision 1 and older answered `{"ok":true,…}` on receipt from the trigger's Response Data option, whatever the call held.

The 200 answer only says the workflow took the call. **The result comes later**, as the callback of section 5, usually within seconds to minutes. WordPress treats a `processing` row older than 15 minutes as failed (`PostQuality_DB::RUN_TIMEOUT`, `class-pqm-db.php` L16).

## 5. The callback to WordPress, and how a chat channel gets the result

**POST Result to WordPress** (node, 10 s timeout, continues on error) posts to the payload's `callback_url` with headers `Content-Type: application/json` and `X-PQM-Token: <auth_token>`:

| Body field | Type | Value |
|---|---|---|
| `post_id` | integer | the payload's |
| `command` | string | the payload's |
| `overall_score` | integer | the result's score, `0` when none |
| `status` | string | set by the command's Parse node: `ship`, `needs_revision` or `major_revision` for the scored commands (SEO: the first two only; Takeaways too before revision 2), `rewritten` for Rewrite, `''` for Takeaways (a proposal with no score since revision 2, PQM-74: `overall_score` 0, `result` holds `block_found`, `current_items`, `notes`, `rewritten_items`), ping and errors |
| `result` | object | the command's result (parsed JSON), `{}` for ping and errors |
| `workflow_version` | integer | `12` |
| `workflow_variant` | string | Free template only: `free` |
| `workflow_revision` | integer | `2` (stamped since PQM-58 at `1`, `2` since revision 2); absent in a workflow from before the stamp (read as `0`) |
| `error_message` | string | `''` on success; the failure message when the item has `error: true`. Since v12 the Parse nodes say why nothing could be saved, for example an answer cut off before it ended, a refusal by the model, an empty answer, or an answer that could not be read. The wording is for people: do not match on it |

**`/save-review`** (`save_review_args()` L546, `save_review_callback()` L590):

- Authentication: only the `X-PQM-Token` header, compared with the site's token (`check_webhook_token()`, L389). No header, an empty or a wrong token: refused before the callback, nothing is written; being signed in is not enough.
- `post_id` (integer) and `command` required; `command` must be a key of the plugin's registry (the Free build refuses `sources`, `seo`, `audit`, `rewrite`). `overall_score` default 0, `status` default `''`, `workflow_version` default 0, `workflow_variant` `free` or `pro`, default `pro`, `workflow_revision` default 0.
- `404 pqm_invalid_post`, unknown post (L596).
- A non-empty `error_message` or `status` `error` stores an error row (`result` becomes `{"error": …}`).
- `400 pqm_invalid_result` when `result` is not a JSON object and the call reports no error (L614).
- A successful result for a post longer than what its agent reads gets `"partial_read": true` added to `result` (L624; `postquality_read_is_partial()`, `pqm-functions.php` L544): the agent read only the start. The limits are `POSTQUALITY_TEXT_LIMIT` (15000, plain text: Review, Sources, SEO, Audit), `POSTQUALITY_HTML_LIMIT` (20000, HTML: Takeaways) and `POSTQUALITY_AUDIT_HTML_LIMIT` (12000, the HTML Audit's prompt carries). It is judged on the post as it is when the callback arrives, never added to an error, and never for `score`, `rewrite` or `ping`.
- Success: `201 {"success": true, "id": <row id>, "message": "..."}`. A `workflow_version` above 0 is recorded for the version check, with its `workflow_revision` (absent reads 0). The revision is bounded wherever it arrives, here and in the ping's reply (`postquality_workflow_revision_of()`): a negative or non-numeric value reads 0 and a value above 1,000,000 is capped, so it never fails the callback, never stores an unbounded number and never offers an update to a newer workflow.

**How a chat channel gets the result.** Two ways, both after the callback has been stored:

1. **Send Notification.** After **POST Result to WordPress**, **Has Notification URL?** tests the payload's `notification_url`; when it is not empty, **Send Notification** POSTs `{"text": "<chat message>"}` (`Content-Type: application/json`, 10 s timeout) to it. The text is the node's `chat_message` (Markdown with emoji) or, when absent, `❌ ` plus the error message. For way (a) the address is the site's `notification_url` Setting (`esc_url_raw`, `class-pqm-admin.php` L532), and is empty for a draft. For way (b) the caller sets `notification_url` itself. A chat tool's incoming-webhook URL that accepts `{"text": …}` works as it is. This step runs whether or not WordPress accepted the callback.
2. **Read it.** `GET /wp-json/post-quality/v1/reviews/<post_id>` (`get_reviews_callback()`, L701): the post's stored rows, newest first (at most 50), each with `command`, `status`, `overall_score` (integer), `result_data` (decoded) and `reviewed_at_display`. A run still `processing` after 15 minutes is returned as an error row. Permission: `postquality_view_reviews` plus the right to read the post (`check_read_reviews()`, L270).

## 6. Worked examples

Placeholders only: `example.com`, `<token>`, `<application-password>`.

**Way (a), start a review through WordPress**

```
curl -X POST "https://example.com/wp-json/post-quality/v1/trigger-review" \
  -u "chatbot:<application-password>" \
  -H "Content-Type: application/json" \
  -d '{"post_id": 42, "command": "review"}'
```
```json
{"success": true, "message": "Review started for \"Example title\".", "n8n_status": 200, "quota_remaining": null}
```

**Way (b), the payload the plugin sends to the n8n webhook** (a caller sends the same shape; every field except `command` and `post_id` may be left out, but without `callback_url` and `auth_token` nothing is stored):

```
curl -X POST "https://n8n.example.com/webhook/<path>" \
  -H "Content-Type: application/json" \
  -H "X-PQM-Token: <token>" \
  -d '{
    "command": "review",
    "post_id": 42,
    "callback_url": "https://example.com/wp-json/post-quality/v1/save-review",
    "auth_token": "<token>",
    "notification_url": "https://chat.example.com/hooks/<hook-id>",
    "title": "Example title",
    "link": "https://example.com/example-title/",
    "content": "The plain text of the post…",
    "content_html": "<p>The HTML of the post…</p>"
  }'
```
```json
{"ok":true,"workflow_version":12,"workflow_revision":2}
```
The same call without `post_id` answers HTTP 400:
```json
{"ok":false,"error":"The call has no post_id. Every command but ping needs the ID of a post."}
```

**The callback n8n sends to WordPress** (a Review that succeeded, then one that failed):

```
POST https://example.com/wp-json/post-quality/v1/save-review
X-PQM-Token: <token>
Content-Type: application/json

{"post_id": 42, "command": "review", "overall_score": 72, "status": "ship",
 "result": {"overall_score": 72, "status": "ship", "top_edits": ["…"]},
 "workflow_version": 12, "workflow_revision": 2, "error_message": ""}
```
```json
{"success": true, "id": 118, "message": "Review saved for post 42 (review)."}
```
```
{"post_id": 42, "command": "review", "overall_score": 0, "status": "",
 "result": {}, "workflow_version": 12, "workflow_revision": 2, "error_message": "<the failure message>"}
```

**The chat notification** (**Send Notification**):

```
POST https://chat.example.com/hooks/<hook-id>
Content-Type: application/json

{"text": "### ✍️ Content Review Report\n…"}
```

## 7. Security

The webhook token is **one secret for both directions** ([ADR 0010](../docs/adr/0010-one-token-authenticates-both-directions.md)): the same `X-PQM-Token` starts a run on the n8n webhook **and** lets its holder write results to `/save-review`, for any post. Anyone you give it to can store a review row on any post of the site, spend your Claude API credit by calling the webhook, and, with the Pro Rewrite command, make the workflow replace a post's content with a pending draft. Treat it like a password; it is not for a third-party chat service.

Give a chat tool **way (a)** instead, through an Application Password of a WordPress user who holds only the capability it needs (for example `postquality_run_free_agents` for Review and Takeaways, and `edit_post` on the posts it may run). Way (a) keeps the plugin's checks: the user's capability, the plan and the workflow tier (`why_not()`, `trigger_review_callback()` L769), the monthly quota (`quota_state()`, L777) and the post-type and draft rules. The tool never sees the token. Way (b) skips all of them; use it only for what the plugin itself sends, or for a system you trust as you trust the site. Application Passwords need HTTPS on the site (or a `local` environment type), a WordPress core rule.

To rotate the token, change it in Settings and in the n8n Header Auth credential together ([ADR 0015](../docs/adr/0015-plugin-provisions-n8n-via-public-api.md)).

## 8. Known limits

Stated as the code does today (workflow 12, revision 2); none is changed by this page.

- **A workflow before revision 2 answers "ok" to any call.** Its trigger answers on receipt, so a call without `command` or `post_id`, or with an unknown command, is told `{"ok":true,…}`; WordPress then refuses the callback, which lacks a field or names a command it does not know, and the failure shows only in the n8n execution log (and in the notification, when the call gave a `notification_url`). Updating the workflow to revision 2 makes the answer say so (section 4).
- **The ping calls back its own path.** The test ping's `callback_url` is `…/post-quality/v1/ping/<id>` (`ping_callback()`, L665), a one-time id the plugin wrote before sending, not `/save-review`. A caller that sends `command: ping` with a `/save-review` address gets no stored row.
