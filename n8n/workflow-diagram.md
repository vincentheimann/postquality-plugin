# n8n Workflow — Flow Diagram

The canonical workflow template ships with the plugin at
`postquality/templates/n8n-workflow.json` and is downloaded pre-configured
from the **PostQuality → n8n Workflow** page. Triggers are agnostic: the WordPress
plugin (dashboard button or WP-Cron) POSTs to the webhook; any chat tool or automation
can call the same contract. Results go back to the WordPress callback endpoint
(`/save-review`) and, optionally, to a notification webhook (Slack, kChat, Teams, …).

Contract details, by the workflow version that introduced them:

- **LLM request params ride the payload (v2).** The plugin sends a per-agent `llm` map
  (`model`, `max_tokens`, and — only where the chosen model supports them —
  `temperature`, `output_config.effort`, `thinking`). The "Build … Body" Code nodes
  spread that fragment into the Claude request as-is, so model/effort changes in
  WP settings apply on the next command without re-importing the workflow.
- **Version handshake (v2).** `Parse Input` stamps the template's `workflow_version` and
  the `/save-review` callback echoes it; the plugin flags an outdated import on the
  n8n Workflow page when the bundled template is newer. Since PQM-58 the template also
  stamps `workflow_revision` beside it (in Parse Input, the trigger's reply and the
  callback): a fix that needs no re-import raises the revision only, and a workflow at the
  current version with a lower revision (none = 0) is offered the update as optional.
- **Failures are reported, not hidden (v3).** The Claude and WordPress HTTP nodes
  "continue on error", so a failed call arrives as an item with `json.error`. The
  Parse nodes, `Format Score`, `Format Rewrite Confirmation` and `Error Fallback` turn
  each failure (empty post, model API error, unparseable agent output, failed rewrite
  save, command without a branch) into an item with `error: true` and a plain
  `message` naming what failed. `POST Result to WordPress` sends
  `error_message: $json.error ? ($json.message || 'The workflow could not complete this command. Run it again.') : ''`;
  the plugin stores a non-empty one as a review with status `error` and the kit shows
  "Could not complete". Boundary: only failures with a post and a command the plugin
  accepts reach `/save-review`. A call with a missing `command`/`post_id` or an unknown command
  cannot be stored: since revision 2 it is refused in the immediate answer (HTTP 400, below); a command the workflow has
  no step for (a paid one on the Free template) goes on with its callback fields to
  Error Fallback, so the site stores the error. `Rewrite Parsed?` keeps a failed rewrite
  away from `Update WP Post (Rewrite)`, so the post is never PATCHed (or unpublished
  to `pending`) when the agent's output could not be parsed.
- **Authenticated trigger, host-agnostic rewrite (v4).** One token, both directions:
  the plugin sends the webhook token as an `X-PQM-Token` header on every call (Run,
  cron, test ping), and the `Webhook Trigger` checks it with n8n Header Auth
  (credential `PostQuality webhook - <site host>`, header Name field `X-PQM-Token`,
  Value = the token; picked in the Webhook Trigger only — the Anthropic Header Auth
  credential goes in the six Claude nodes); n8n refuses a call without it (401/403) and
  no agent runs. The same header goes back on `/save-review`. Any other client must send
  the header too. The payload carries `post_rest_url` (the post's own REST address from
  `rest_url()`, right for any scheme, port, subdirectory install, permalink setting and
  REST-enabled post type), and `Update WP Post (Rewrite)` PATCHes it as-is — `''` when
  the post type is not in REST, so the node fails and the run reports "Could not save
  the rewrite". The rewrite still needs HTTPS (or a `local` environment type): the node
  signs in with an Application Password, which WordPress core offers only there. Known
  limitation: a v3 import ignores the header and the new field, so it keeps working
  but its trigger stays unauthenticated until you re-import.
- **The test ping reads the version (v5).** The Webhook Trigger answered on receipt with
  `{"ok":true,"workflow_version":12,"workflow_revision":1}` (its Response Data option; since revision 2,
  Respond Accepted gives the same answer, below), so the
  plugin's test ping learns which workflow runs. An older import answers n8n's default
  body without a version, and the plugin reports it as an older version.
- **The test ping proves the way back (v7, story 2).** Parse Input's ping item carries
  `callback_url` (`…/post-quality/v1/ping/<id>`, a one-time id the plugin wrote before
  sending) and `auth_token`; `Ping OK` passes it on, and `POST Result to WordPress` calls
  the site back through the very node, header and timeout a review uses (`command: ping`,
  no `post_id`, score 0, empty result). The plugin waits up to 8 s for that call: received
  with the right token = the round trip works; a wrong token or no call = a failed test
  with the fix in its message. An older workflow still answers the ping without calling back.
- **The notification gets the result (v8, bug 97).** Every result node (`Format Score`,
  the five Parse … Result nodes, `Format Rewrite Confirmation`, `Error Fallback`,
  `Ping OK`) feeds `Result Ready`, a No Operation node, which feeds `POST Result to
  WordPress`. After the callback, `$json` is WordPress's `/save-review` reply, so
  `Has Notification URL?` and `Send Notification` read the address and the text from
  `$('Result Ready').first().json`; an item without `chat_message` (a Parse node's error,
  `Format Score`'s missing post) sends `'❌ ' + message`. The callback still continues on
  error, so a refused save still notifies. A v7 workflow saves results but never notifies.
- **Longer waits for Claude (v9, story 101).** The Claude nodes wait up to 120 s (Review),
  60 s (Takeaways, Sources, SEO) and 180 s (Audit, Rewrite) for the answer, so a model
  that thinks before it answers (Claude Opus 5.5 then; Fable 5.2, Opus 5.6 and Sonnet 5.6 since) and long posts finish; the output
  budgets themselves ride the payload (`max_tokens`, v2). A v8 workflow keeps the
  older waits (Takeaways and Sources 30 s, Audit and Rewrite 120 s).
- **The Parse nodes read the object out of the reply around it (v10, bug 117).** The five Parse … Result
  nodes share two lines: drop the `<thinking>…</thinking>` passages that open the reply
  (only those, so a JSON string quoting the tags stays whole), then parse the text from
  its first `{` to its last `}`. A fence, a closing sentence or a passage before the
  object no longer fails the run; a reply with no object still reports "<Agent> returned
  invalid JSON.". A v9 workflow can fail that way on any of the five: each of its Parse
  nodes strips only a leading and a trailing fence, and its Parse Audit Result removes
  `<thinking>` only after the fence regexes have run. One reply fails on v10 that v9's
  Parse Audit Result parsed in its bare form: a passage after the object that holds a
  brace (the Audit prompt asks for the object last).
- **A reply without results is an error (v11, bug 121).** Right after the parse, each of
  the five Parse … Result nodes checks the fields its score and status come from (Review
  `overall_score` and `status`; Takeaways `block_found`, `position_correct`, `count_ok`
  and `items_are_specific`; Sources `overall_verdict`; SEO `keyphrase_assessment` and
  `metadesc_assessment`; Audit `review.overall_score` and `review.status`). A reply
  lacking one, such as `{}`, a sentence holding `{}` or `{"error": "no content"}`, gives
  the error item "<Agent> Agent returned no usable result. Run the command again.".
  What counts as lacking depends on the field: a score (Review, Audit) that is neither a
  number nor a string holding one, such as `null`, `""`, `true` or `"72/100"`; a status
  (Review, Audit) other than exactly `ship`, `needs_revision` or `major_revision`, the
  prompt's three values (owner, 2026-11-10), since `/save-review` takes only a string,
  rewrites it with `sanitize_text_field()` and stores it in a 20-character column (an
  empty one would have been stored as `needs_revision`); Takeaways' `block_found` when
  absent or `null`, and the other three checks only when `block_found` is `true` and the
  check is absent, since `null` is an answer read as false (any other `block_found`
  leaves the score to its expression, 50 without a block, so the three may be absent);
  any other field (Sources, SEO) when `undefined` or `null`. A score is sent rounded to a
  whole number, the only kind `/save-review` takes (`72.5` → 73). The report building
  after the check runs in a `try` that returns the same item, and a missing display list
  reads as empty, so no reply that parses ends the run before the callback. A Sources
  verdict or an SEO assessment outside the prompt's set keeps its fallback (a verdict
  outside the list scores 50, an assessment other than `ok` 55). A v10 workflow stores
  such a reply as a result with a default score (Review, Sources, SEO), or ends the run
  without a callback and leaves the post `processing` (Takeaways, Audit); it also sends a
  Review or Audit score such as `72.5`, or a status that is not a string or is longer
  than 20 characters once the site sanitizes it (`needs_revision (<50)` becomes 23), as
  it is, which `/save-review` refuses (400, or 500 when the column cannot hold the
  status), so that post stays `processing` too.
- **The Parse nodes read `stop_reason` first (v12, PQM-65 part 1).** After the model-error
  check and before the parse, all six Parse nodes (the five Parse … Result nodes and
  Parse Rewrite Response) read the reply's `stop_reason`: `max_tokens` (or
  `model_context_window_exceeded`) gives "<Agent> Agent returned an answer that was cut off
  before it ended, so nothing was saved. Run the command again; if it stops again, the post
  may be too long for one run."; `refusal` gives "<Agent> Agent: Claude declined to answer
  for this post, so nothing was saved. Run the command again, or ask an administrator to
  pick another model in Settings → AI."; a reply with no non-blank text block gives
  "<Agent> Agent returned an empty answer, so nothing was saved. Run the command again.";
  a text that does not parse gives "<Agent> Agent returned an answer that could not be
  read, so nothing was saved. Run the command again." (Rewrite: "so your post was not
  changed" in the first three, its delimiter message unchanged for an unreadable answer).
  Before v12 all four read "returned invalid JSON." (Rewrite: the delimiter message).
- **Takeaways proposes, scores nothing (v12 revision 2, PQM-74).** Its prompt asks for a proposal the
  author may use or leave, states no place or number of items the post must have (the blog's editorial
  advice decides when it says so; otherwise 3 to 5 proposed items) and has a neutral example with no
  figure. The reply is `block_found`, `current_items`, `notes`, `rewritten_items`; Parse Takeaways Result
  needs a non-empty `rewritten_items` (else "no usable result", replacing v11's check of `block_found`
  and the three checks below) and stores score 0 with an empty status. Before revision 2 a post scored
  80 or 50 by a fixed format (block first, 3 to 5 items). The Audit's own takeaways step is unchanged.
- **The prompts keep the author's voice (v12 revision 2, PQM-71).** No tone is sent when the blog set no
  Editorial Standards; set ones reach Review, Takeaways, Rewrite and SEO in the system prompt under "THE
  BLOG'S EDITORIAL ADVICE (follow where it fits the author's voice)", apart from the post, which only the
  user message carries. Review and Rewrite say "Keep the author's own voice, and speak about the post, not
  the writer."
- **The chat report leads with the next step (v12 revision 2, PQM-73).** Parse Review Result and Parse
  Audit Result build the report as "What would make this post stronger" (the top edits), then the overall
  line with the status label, then the pillar table; every score reads out of 100 (`72/100`), as on the
  screens. Before revision 2 the table came first and scores read out of 10. The Score command's Yoast
  report keeps its own format.
- **A call the workflow cannot run is refused in the answer (v12 revision 2, PQM-86).** The Webhook Trigger
  answers through Respond to Webhook nodes (response mode "Using Respond to Webhook node"). Parse Input marks
  `refused` a call with no `command`, a command no PostQuality template knows (`apply` since PQM-85) or no
  `post_id` (not `ping`), with only a plain `message`; `Call Accepted?` sends it to `Respond Refused`, which answers
  HTTP 400 `{"ok":false,"error":<message>}` and ends the run: no callback, no notification. Every other call goes
  to `Respond Accepted`, which answers `{"ok":true,"workflow_version":12,"workflow_revision":2}` (Free: plus
  `"workflow_variant":"free"`) and passes the item on to `Route Command`, before any AI call. A paid command on
  the Free template is known, so it still reaches Error Fallback and is stored. Revision 1 answered "ok" to every
  call and such a call failed only in n8n's execution log.

Solid edges are the connections in the template; dotted edges show the failure items
travelling the same connections into `/save-review` and the notification.

```mermaid
flowchart TD
    A[Webhook Trigger<br>POST from WP plugin or any client<br>Header Auth: X-PQM-Token<br>answers through a Respond node] --> B[Parse Input<br>stamps workflow_version 12, workflow_revision 2]
    B --> CA{Call Accepted?}
    CA -->|true| RA[Respond Accepted<br>200 ok, version, revision] --> C{Route Command}
    CA -->|false: no command, unknown command, no post_id| RF([Respond Refused<br>400 ok false + error<br>no callback])

    C -->|score| SC[Format Score] --> RR
    C -->|review| B1[Build Review Body] --> H1[Claude - Review Agent] --> P1[Parse Review Result] --> RR
    C -->|takeaways| B2[Build Takeaways Body] --> H2[Claude - Takeaways Agent] --> P2[Parse Takeaways Result] --> RR
    C -->|sources| B3[Build Sources Body] --> H3[Claude - Sources Agent] --> P3[Parse Sources Result] --> RR
    C -->|seo| B4[Build SEO Body] --> H4[Claude - SEO Agent] --> P4[Parse SEO Result] --> RR
    C -->|audit| B5[Build Audit Body] --> H5[Claude - Audit Agent] --> P5[Parse Audit Result] --> RR

    C -->|rewrite| B6[Build Rewrite Body] --> H6[Claude - Rewrite Agent] --> P6[Parse Rewrite Response] --> RP{Rewrite Parsed?}
    RP -->|true| UP[Update WP Post Rewrite<br>PATCH post_rest_url: content, excerpt, status pending] --> FR[Format Rewrite Confirmation]
    RP -->|false| FR
    FR --> RR

    C -->|ping| PO[Ping OK<br>webhook already answered: the item goes on] --> RR
    C -->|fallback| EF[Error Fallback] --> RR

    SC -.->|empty post:<br>error true + message| RR
    P1 & P2 & P3 & P4 & P5 -.->|empty post, model API error, invalid JSON or no usable result:<br>error true + message| RR
    FR -.->|empty post, model API error, parse failure or save failure:<br>error true + message| RR
    EF -.->|command without a branch:<br>error true + message| RR

    RR[Result Ready<br>No Operation: the item the notification reads] --> CB
    CB[POST Result to WordPress<br>/save-review, error_message when error is true] --> HN{Has Notification URL?<br>Result Ready's notification_url}
    HN -->|true| NOTIFY([Send Notification<br>Result Ready's chat_message, or ❌ + message<br>optional webhook: Slack / kChat / Teams])
```
