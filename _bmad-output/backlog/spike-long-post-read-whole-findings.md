# Spike PQM-91 — findings: a long post, read and rewritten whole

Research run on 2026-12-23 by one orchestrating agent (Claude Opus 5.5) and two research agents (Claude Sonnet) that read the public pages listed in section 9, each that day. The orchestrator read this repository at `origin/main` 83efd4f (release 4.3.0) and re-read Anthropic's model overview and token-counting pages itself. Quotes from the research agents come through a fetch tool that summarises pages: re-check the wording at the source before quoting it in public. No paid model call was made, and no site or n8n instance was called.

**How to read the figures.**
- **Fact** — read in a named file of this repository (path and line) or on a named page on 2026-12-23.
- **Measured** — a figure this repository recorded from a real run (source named).
- **Estimate** — arithmetic on facts and measurements, shown.
- **[VERIFY]** — no page stated it, or the reading is uncertain.

## Answer in short

- **Reading a long post whole is cheap and needs no new design.** Every model the plugin offers has a context window of 200K tokens or more (1M for nine of ten), and a post of 100,000 characters is about 41,000 tokens. Review's cost on the default model rises from at most about $0.04 (today's 15,000-character cut) to at most about $0.11 for a 100,000-character post (**Estimate**, section 5). It is a change of the plugin's own limits; no workflow version raise.
- **Rewriting a long post whole is bounded by time, not by the model.** The models can answer 128K tokens (64K for Haiku 4.5), far more than a long post needs. What bounds Rewrite is the n8n node's 180-second timeout, n8n Cloud's whole-run cap (5 minutes on Starter), Anthropic's advice to stream any request that may pass 10 minutes, and the plugin's own 15-minute run limit. How many tokens a second the model writes is not documented: it has to be read from runs already stored in n8n before any limit is raised.
- **Splitting is not worth it now.** Review does not need it (the window holds the whole post), and a Rewrite split into sections takes as long in total, costs a little more, and risks the author's voice and the joins between sections.

**Recommendation (section 7):** raise what the reading agents read to 100,000 characters now; keep Rewrite at one call and refused above its limit, and raise that limit only after the model's writing speed is read from stored runs, with a guard that the answer holds every block of the post. Do not split.

## 1. What happens to a long post today

**The cuts (Fact).**
| | Limit | Where |
|---|---|---|
| Plain text in the payload (`content`) | first 15,000 characters | `POSTQUALITY_TEXT_LIMIT`, `postquality/includes/pqm-functions.php` L552; cut at L667 |
| HTML in the payload (`content_html`) | first 20,000 characters | `POSTQUALITY_HTML_LIMIT`, L554; cut at L668 |
| Audit's HTML, cut again in the workflow | first 12,000 characters (UTF-16 code units) | `POSTQUALITY_AUDIT_HTML_LIMIT`, L556; the template's Build Audit Body, `postquality/templates/n8n-workflow.json` L373 (`substring(0, 12000)`) |
| Rewrite | refused when the HTML is over 20,000 characters, before any webhook call and before the quota is spent (`pqm_post_too_long`) | `postquality/includes/class-pqm-rest-api.php` L888–903 (Pro build only) |

The plain text is the post's content run through `the_content` and stripped of tags (`postquality_post_texts()`, `pqm-functions.php` L584–591). The plugin counts characters, not bytes (`postquality_longer_than()`, L563–566); for Audit's HTML it counts the way the template's JavaScript does, an emoji as two (`postquality_longer_than_utf16()`, L574–578).

**Per command (Fact).**
| Command | Reads | Output budget `max_tokens` (`postquality_agent_max_tokens()`, `pqm-functions.php` L214–231) | n8n node timeout (template) | A long post today |
|---|---|---|---|---|
| Review (Free) | plain text, 15,000 | 2,500 | 120 s (L136) | read in part; the result says so |
| Takeaways (Free) | HTML, 20,000 | 1,000 | 60 s (L204) | read in part; the result says so |
| Sources (Pro) | plain text, 15,000 | 3,000 | 60 s (L272) | read in part; the result says so |
| SEO (Pro) | plain text, 15,000 | 1,000 | 60 s (L340) | read in part; the result says so |
| Audit (Pro) | plain text, 15,000, and HTML, 12,000 | 8,000 | 180 s (L408) | read in part; the result says so |
| Rewrite (Pro) | HTML, 20,000 | 12,000 | 180 s (L476) | refused over 20,000; nothing sent |
| Score | no post text | — | — | not affected |

- **Thinking.** Where a model thinks by default and cannot turn it off at the effort sent, the budget gets 12,000 more tokens (`POSTQUALITY_THINKING_RESERVE`, L238; applied at L271–281). On the default model, Sonnet 5.5, at the default efforts (Review and Rewrite `high`, the others `medium`, L42–54), thinking is turned off (`between_tools`, registry L129–136), so the budgets above hold. Fable 5.2, Opus 5.6, Sonnet 5.6 and Opus 5.5 always think and get the reserve (L89–128).
- **What the author is told (PQM-66).** When a result's agent read only the start, `/save-review` adds `partial_read: true` (`class-pqm-rest-api.php` L643–651, judged on the post as it is at callback time by `postquality_read_is_partial()`, `pqm-functions.php` L601–624), and the screens show one sentence: "%s read only the beginning of this post: the post is longer than what it reads, so its end is not covered here." (`src/kit/review-summary.js` L289–305). Rewrite's refusal says: "This post is too long for Rewrite: Rewrite reads up to %1$s characters, formatting included, and this post has %2$s, so its end would be lost. Your post is unchanged: Review and the other agents still run on it." (`class-pqm-rest-api.php` L898).
- **What a Rewrite writes back.** The template sends the HTML with the instruction to keep every WordPress block wrapper (Build Rewrite Body, L441), reads the answer between `<<<CONTENT_HTML>>>` delimiters (Parse Rewrite Response, L496), and writes it over the whole post with a PATCH that also sets the post to Pending Review (Update WP Post (Rewrite), L537–566, `status: pending` at L556). A cut-off answer (`stop_reason` `max_tokens` or `model_context_window_exceeded`) and an answer without the delimiters fail before the write, so the post is not changed (L496). **Nothing checks that the answer holds as many blocks as the post**: an answer that ends early without being cut off would be written. Because Rewrite is refused above the payload's cut, a Rewrite never receives a cut post today.
- **Scheduled runs** never run Rewrite (`cron_commands__premium_only()`: review, seo, audit; `postquality/admin/class-pqm-admin.php` L669–672).

**Measured (story 101, `memory/llm-options-architecture.md` L29):** on Sonnet 5.5, a Rewrite of an 18,496-character HTML post used 7,823 of its 12,000 output tokens.

## 2. The models' limits (Fact, read 2026-12-23)

The registry lists ten models (`postquality_model_registry()`, `pqm-functions.php` L86–170); the default is `claude-sonnet-5-5` (L38). From Anthropic's model overview (re-read by the orchestrator), pricing and deprecations pages:

| Model | Context window | Max output (synchronous API) | Price in / out per million tokens | Status |
|---|---|---|---|---|
| Claude Fable 5.2 | 1M | 128K | $8 / $40 | active |
| Claude Opus 5.6 | 1M | 128K | $4 / $20 | active |
| Claude Sonnet 5.6 | 1M | 128K | $2 / $10 | active |
| Claude Haiku 5.5 | 1M | 128K | $0.10 / $0.50 up to 100K prompt tokens; $0.50 / $2.50 above | active |
| Claude Opus 5.5 | 1M | 128K | $4 / $20 | active |
| Claude Sonnet 5.5 (default) | 1M | 128K | $2 / $10 | active |
| Claude Opus 4.8 | 1M | 128K | $5 / $25 | active |
| Claude Sonnet 5 | 1M | 128K | $2 / $10 | active |
| Claude Sonnet 4.6 | 1M | 128K | $3 / $15 | active |
| Claude Haiku 4.5 | 200K | 64K | $1 / $5 | active (its retirement date, "not sooner than" 15 October 2026, has passed; the page still lists it active) [VERIFY] |

- Long context: "A 900k-token request is billed at the same per-token rate as a 9k-token request" (pricing page); Haiku 5.5 is the only model with a higher price above a prompt size (100K tokens).
- Thinking: "Thinking tokens are a subset of your `max_tokens` parameter, are billed as output tokens, and count toward rate limits." (context-windows page)
- Stop reasons: `max_tokens` "Claude stopped because it reached the `max_tokens` limit specified in your request"; `model_context_window_exceeded` "Claude stopped because it reached the model's context window limit" (stop-reasons page).
- Long requests: "Consider using the streaming Messages API or Message Batches API for long-running requests, especially those over 10 minutes." and "Avoid setting a large `max_tokens` value without using the streaming Messages API or Message Batches API: Some networks might drop idle connections after a variable period of time" (errors page, "Long requests").
- Batch API: 50 % off input and output; Opus 5.5, Sonnet 5.5, Sonnet 5, Haiku 5.5, Opus 4.8 and Sonnet 4.6 can answer up to 300K tokens there with a beta header (model overview). Its turnaround time was not read [VERIFY].
- Rate limits, lowest standard tier ("Start"): 2,000,000 input and 400,000 output tokens a minute for the Sonnet, Opus and Haiku rows; Fable 5.2 500,000 and 100,000 (rate-limits page). A long post does not come near them; a bulk run of long posts is already spaced 10 s apart (`memory/rate-limits.md`).
- **Not documented:** how many output tokens a second a model writes [VERIFY]. The repository records only the Anthropic SDKs' client-side guard, which assumes the worst case of 128,000 tokens in an hour (`memory/llm-options-architecture.md` L11).

## 3. What n8n adds (Fact, read 2026-12-23)

- **The plugin's "answer at once, work after" design.** The Webhook Trigger answers the plugin on receipt with a fixed body (`n8n-workflow.json` L10); n8n's page: Immediately "returns the response code and the message Workflow got started". The plugin waits 5 s for that answer (`class-pqm-rest-api.php` L915–919) and then polls; a run that has not called back after 15 minutes is shown as failed (`PostQuality_DB::RUN_TIMEOUT`, `postquality/includes/class-pqm-db.php` L16). So the plugin's HTTP call never waits for the model: a longer model call is bounded only by n8n and by those 15 minutes.
- **Webhook body:** "The webhook maximum payload size is 16MB" (`N8N_PAYLOAD_SIZE_MAX`, default 16 MiB). A 100,000-character post sent as text and HTML is well under 1 MB (**Estimate**).
- **Self-hosted run time:** `EXECUTIONS_TIMEOUT` default `-1`, no timeout; `EXECUTIONS_TIMEOUT_MAX` default 3600 s for a per-workflow timeout. The template sets no workflow timeout (L1126–1128).
- **n8n Cloud run time:** "Max execution duration | 5 min | 40 min | 40 min" (Starter, Pro, Enterprise) and a 180-second timeout on the trial (n8n pricing page). A Starter site cannot run any Rewrite, split or not, that takes more than 5 minutes in total.
- **HTTP Request node:** "The node aborts requests that exceed this value for the initial response." The template's calls are not streamed and the answer comes in one piece, so the node's timeout bounds the whole model call. Whether the node can read a streamed (server-sent events) answer was not found [VERIFY]; the Webhook's "Streaming" response needs nodes "with streaming support … (for example, the AI agent node)".
- **Code nodes:** `N8N_RUNNERS_TASK_TIMEOUT` default 60 s per Code node task. Splitting or joining a post in a Code node takes far less [**Estimate**].
- **Loops:** Loop Over Items "saves the original incoming data, and with each iteration, returns a predefined amount of data", then returns all processed data "through the done output". Whether an HTTP Request node runs several items one after the other or at once was not stated [VERIFY].
- **Memory and stored data:** "n8n doesn't restrict the amount of data each node can fetch and process"; executions are saved by default (`EXECUTIONS_DATA_SAVE_ON_SUCCESS` `all`, pruned after 336 hours). **This is useful:** the n8n of a site that ran Rewrite holds each run's model reply (with its `usage.output_tokens`) and each node's duration for 14 days, which gives the writing speed without a new paid call (follow-up 3).

## 4. Sizes that matter

**Characters to tokens.**
- Anthropic: "1M tokens is roughly 555k words or 2.5M Unicode characters on the current tokenizer (introduced with Claude Opus 4.7); models before it fit about 750k words in 1M tokens." (model overview) That is about 2.5 characters a token (**Estimate**, from the quote). The pricing page: the newer tokenizer "produces approximately 30% more tokens for the same text"; Sonnet 4.6 and earlier, Haiku 4.5 among them, use the previous one.
- English prose, measured here: the cost example's long post (14,181 characters sent) took 5,287 input tokens for a Review and the short one 1,864 (`docs/cost-example.md` L15 and L22–24); the difference is about 3.1 characters a token for the post text on Sonnet 5.5 (**Estimate** from the measurement; the short post's sent length is read from its source file, 3,616 characters with its Markdown).
- Gutenberg HTML, from story 101's run: a Rewrite of an 18,496-character post used 7,823 output tokens. The memory does not record the answer's own length; **assuming** the rewritten HTML was about as long as the post, that is about 2.36 characters a token (**Estimate** on an assumption; the excerpt's few tokens are inside the 7,823, so adding 150 for it below counts them twice, a small overstatement). Anthropic states nothing on how markup tokenizes [VERIFY]; the free token-count endpoint settles it for a real post.
- Other languages tokenize differently [VERIFY]; count them with the free token-count endpoint ("Token counting is free to use but subject to requests per minute rate limits", token-counting page), which `bin/count-cost-example.py` already uses.
- The figures below use 2.5 characters a token for text (more tokens than measured, so costs are upper bounds) and 2.36 for HTML. At 2.5, the cost example's long Review would be 1,000 + 14,181 ÷ 2.5 ≈ 6,700 tokens against 5,287 measured.

| Post | Plain text tokens (÷ 2.5) | HTML tokens (÷ 2.36) |
|---|---|---|
| 15,000 characters (today's text cut) | 6,000 | — |
| 20,000 characters (today's HTML cut) | 8,000 | 8,500 |
| 50,000 characters | 20,000 | 21,200 |
| 100,000 characters (about 22,000 English words, from Anthropic's words-to-characters ratio) | 40,000 | 42,400 |

**What share of real posts a limit covers: the method.** There is no site to measure here. The owner can run, on a site of their own, with WP-CLI (read-only; it counts the stored content, without rendering it, because rendering a post looks up its embedded links and calls outside sites):

```sh
wp db query "SELECT COUNT(*) AS posts,
  SUM(CHAR_LENGTH(post_content) > 20000)  AS html_over_20k,
  SUM(CHAR_LENGTH(post_content) > 50000)  AS html_over_50k,
  SUM(CHAR_LENGTH(post_content) > 100000) AS html_over_100k,
  SUM(CHAR_LENGTH(REGEXP_REPLACE(post_content, '<[^>]*>', '')) > 15000)  AS text_over_15k,
  SUM(CHAR_LENGTH(REGEXP_REPLACE(post_content, '<[^>]*>', '')) > 100000) AS text_over_100k
  FROM $(wp db prefix)posts WHERE post_type = 'post' AND post_status = 'publish';"
```

`REGEXP_REPLACE` needs MySQL 8.0 or MariaDB 10.0.5 [VERIFY on the site]; it strips tags and block comments roughly (entities such as `&nbsp;` count as several characters, so the text counts run a little high). The HTML count is what Rewrite and Takeaways measure; the text count approximates what Review, Sources and SEO measure. Divide each column by `posts` for the share.

## 5. Cost per run (formula and examples)

Prices are Anthropic's list prices read on 2026-12-23 (section 2): `p_in` and `p_out` dollars per million tokens. `P` is the fixed prompt (instructions, Website Context, Editorial Standards or voice, title, excerpt): about 1,000 tokens (**Estimate**: the template's Build … Body code is 1,365 to 2,819 characters, L101–441, plus the site's settings text).

- **Review:** `cost ≤ ((P + T ÷ 2.5) × p_in + 2,500 × p_out) ÷ 1,000,000`, `T` = characters of plain text read. Add up to 12,000 × `p_out` on a model that always thinks.
- **Rewrite:** `cost ≈ ((P + H ÷ 2.36) × p_in + (H ÷ 2.36 + 150 + θ) × p_out) ÷ 1,000,000`, `H` = characters of HTML, 150 for the excerpt, `θ` thinking tokens (0 on Sonnet 5.5 at `high`; up to the 12,000 reserve on a model that always thinks).

| | Default, Sonnet 5.5 ($2 / $10) | Cheapest listed, Haiku 5.5 ($0.10 / $0.50) |
|---|---|---|
| Review, 15,000 characters (today) | ≤ $0.039 | ≤ $0.002 |
| Review, 50,000 | ≤ $0.067 | ≤ $0.003 |
| Review, 100,000 | ≤ $0.107 | ≤ $0.005 |
| Rewrite, 20,000 (today's limit) | ≈ $0.11 | ≈ $0.005 |
| Rewrite, 50,000 | ≈ $0.26 | ≈ $0.013 |
| Rewrite, 100,000 | ≈ $0.51 | ≈ $0.026 |

(**Estimate**; Review's figures charge the whole output budget, so they are upper bounds, as in `docs/cost-example.md`.) On the dearest model, Fable 5.2 ($8 / $40), a 100,000-character Rewrite is about $2.05 plus up to $0.48 of thinking. Every prompt in the table stays under Haiku 5.5's 100K-token price step.

**Largest Rewrite one call could return, by tokens:** (128,000 − 12,000 reserve − 150) × 2.36 ≈ 273,000 characters of HTML; Haiku 4.5, (64,000 − 150) × 2.36 ≈ 151,000 (**Estimate**). Not the binding limit.

**Largest Rewrite one call could return, by time:** `H_max ≈ T × v × 2.36`, `T` the seconds allowed, `v` the output tokens a second. `v` is not published [VERIFY]. Story 101's run returned 7,823 tokens inside the node's timeout, so on Sonnet 5.5 `v` ≥ 43 tokens a second if that run had 180 s (≥ 65 if it had the 120 s of templates before version 9) (**Estimate**). At that floor: 180 s → about 18,000 characters, 5 minutes (n8n Cloud Starter) → about 30,000, 10 minutes (Anthropic's streaming advice) → about 61,000. At 100 tokens a second, the same three are about 42,000, 71,000 and 142,000. 43 tokens a second is a floor, not the speed: the real speed is higher, by an unknown margin. Only if the model were as slow as that floor would today's 20,000-character limit need up to about 197 s, past the 180 s node timeout; at any speed above about 44 tokens a second it fits. The speed must be read before the limit moves (follow-up 3), which also confirms today's limit.

## 6. The options, smallest to largest

| # | Option | What it takes | Model spend per run | Risk to the author's text | Points | Workflow |
|---|---|---|---|---|---|---|
| 0 | Keep today's limits | nothing | as today | none: Rewrite refuses, the others say they read the start | 0 | — |
| 1 | **The reading agents read up to 100,000 characters** | raise `POSTQUALITY_TEXT_LIMIT` and the payload's HTML cut to 100,000; Rewrite's refusal moves to its own constant, kept at 20,000; the long-post harness and the webhook contract follow | Review formula above: input grows linearly, output unchanged | none: these agents never write the post | 2 | none (plugin only) |
| 2 | Audit reads the HTML as far | Build Audit Body's `substring(0, 12000)` follows the payload's cut; `POSTQUALITY_AUDIT_HTML_LIMIT` follows | Audit input grows by up to 88,000 characters of HTML ÷ 2.36 × `p_in` | none | 2 | revision raise (an optional update, PQM-58) |
| 3 | Send clean text instead of HTML | Takeaways needs the HTML to find its block and Rewrite must answer HTML; only Audit's HTML half could become text | saves Audit's HTML tokens; the saving is not measured [VERIFY] | none | 2 | revision raise |
| 4 | **Rewrite, one call, a measured higher limit** | after follow-up 3: Rewrite's `max_tokens` grows with the post (`H ÷ 2.36 × 1.25 + 150`, plus the reserve where the model thinks); the Rewrite node's timeout rises, at most to 10 minutes; a guard before the write refuses an answer whose sequence of block names differs from the post's; the plugin refuses a longer post on a workflow older than the new version | Rewrite formula above | low with the guard: a cut-off answer already fails (L496); the guard catches an answer that stops early on its own. A longer call widens the window in which an edit the author makes meanwhile is overwritten (the PATCH replaces the whole post) | 5 | version raise (the plugin must know the site's workflow waits longer) |
| 5 | Refuse a Rewrite of a post read in part | already built (PQM-66) | — | none | 0 | — |
| 6 | Review in sections, findings joined | split by headings, one call per section, one more call to join | k × `P` more input, plus a joining call; no saving, since the whole post fits the window | none, but the review loses the whole post's view: structure, flow, how the end answers the opening | 5 | version raise |
| 7 | Rewrite section by section | split the Gutenberg HTML at top-level blocks (core's `parse_blocks()` and `serialize_blocks()` can split and join without breaking a block), one call per section in a loop, one write at the end, none if any section fails | ≈ the one-call cost plus k × `P` input | medium: each section is rewritten without the others, so voice and transitions may drift; nested blocks must never be cut. Total time is the same as one call when the calls run one after the other, so n8n Cloud Starter's 5 minutes and the 15-minute run limit still bound it | 8, after its own spike | version raise |
| 8 | Batch API | half price, up to 300K output tokens on most listed models | 50 % of the formulas | as 4 | 8 | version raise; does not fit a run that must call back within 15 minutes [VERIFY its turnaround] |
| 9 | Rewrite answers changes per block, not the whole post | the answer lists the blocks it changes; untouched blocks stay as the author wrote them | output only for the changed blocks | lowest: the end of a post cannot be lost by construction | 8, after its own spike | version raise |

**The North Star test** ("after this, will the author want to write more, or less?", `docs/north-star.md` L26):
- **0 Keep:** a long-form author gets a review of the start and a refused Rewrite: told the truth, but their whole post never gets its second reader. Less.
- **1 and 2 Read more:** the author of a long post gets a review of all of it, the end and the conclusion included. More.
- **3 Clean text:** neutral for the author.
- **4 Rewrite measured:** more, if the guard holds: a Rewrite that dropped a section would cost the author's trust more than a refusal. Principle 3 ("the voice stays the author's") is unchanged.
- **6 Review in sections:** a review that misses how the post holds together reads as a checklist. Less, at a higher cost.
- **7 Rewrite in sections:** a rewrite whose sections sound different is the "smoothed-out" text the North Star refuses. Less, unless a spike shows otherwise.
- **8 Batch:** an answer hours later. Less.
- **9 Changes per block:** the closest to "leaves the writing, and the voice, to the author"; worth its own spike once Rewrite is used on long posts.

**The Monthly Quota and the PQM-24 token limit.**
- The Monthly Quota counts one action per command the webhook accepted, whatever the post's length (`consume_quota()`, `postquality/includes/class-pqm-features.php` L264–274). It should stay that way: an author is not charged more actions for writing more. With any design that makes several model calls, one command is still one action.
- PQM-24 (not built) counts the tokens each callback reports. A long post rightly counts more: the limit is a spend cap for the site. Its acceptance names "the input and output tokens the provider reported for that call"; with a split design the callback must carry the sum of all the run's calls. Options 1, 2 and 4 make one call per run and need no change to PQM-24. The usage it shows is per agent and model, never per person (its "Must not change").

## 7. Recommendation

**Raise what the reading agents read to 100,000 characters now (options 1 and 2); keep Rewrite at one call and refused above its limit, and raise that limit (option 4) only once the writing speed is read from stored runs; do not split.**

- **Why 100,000:** about 22,000 English words, longer than nearly any blog post [VERIFY with the counting method of section 4]; about 41,000 tokens, a fifth of the smallest window (Haiku 4.5) and under Haiku 5.5's 100K-token price step; well under n8n's 16 MB.
- **Its cost:** Review on the default model rises from at most $0.039 to at most $0.107 for the longest posts, and is unchanged for posts under 15,000 characters. Haiku 5.5: at most $0.005.
- **Why Rewrite waits:** its bound is the model's writing speed, which no page states; story 101's run gives only a floor (43 tokens a second), at which even today's limit would be near the 180 s node timeout. Reading the speed from stored runs costs nothing.
- **Why no split:** Review needs none; a split Rewrite takes as long in total, adds risk to the voice, and its 8 points buy less than option 4's 5.

**Facts that would change it:** the counting method shows many posts over 100,000 characters (raise the reading limit further: the window allows it); the measured speed allows less than 20,000 characters in 180 s (lower Rewrite's limit, or raise its timeout first); the measured speed leaves common posts out even at 10 minutes (then spike option 9 before option 7).

## 8. Draft ADR (a proposal; the session decides)

> **00NN. A long post is read whole by the reading agents; Rewrite stays one call under a measured limit**
>
> - Status: proposed (spike PQM-91)
> - Date: 2026-12-23
>
> **Context.** Since PQM-66 the agents read the first 15,000 characters of a post's text and 20,000 of its HTML (Audit 12,000), say so when they read only the start, and Rewrite refuses a longer post. Spike PQM-91 read, on 2026-12-23: every listed model has a context window of 200K tokens or more and an output limit of 64K or more; a 100,000-character post is about 41,000 tokens; n8n has no run timeout by default when self-hosted, n8n Cloud caps a run at 5 minutes on Starter, and Anthropic advises streaming any request that may pass 10 minutes; the plugin shows a run as failed after 15 minutes. The model's writing speed is not published.
>
> **Decision.**
> - Review, Takeaways, Sources, SEO and Audit read up to 100,000 characters; a longer post keeps the "read only the beginning" sentence.
> - Rewrite stays one model call that answers the whole post. Its limit has its own constant and rises only to what a measured writing speed fits within the Rewrite node's timeout, never past 10 minutes; before the write, an answer whose blocks differ from the post's is refused.
> - No post is split into sections for Review or Rewrite.
>
> **Consequences.**
> - **Easier:** long posts get a whole review at a cost linear in their length; no loop in the workflow; the Monthly Quota and PQM-24 count as designed.
> - **Harder:** posts over Rewrite's measured limit still cannot be rewritten; a Review of a 100,000-character post costs about three times today's longest.
> - **Reopens when:** real sites show many posts over the limits, or the measured speed leaves common posts out of Rewrite (then a spike on Rewrite answering changes per block).

## 9. Sources

**This repository, at 83efd4f:** `postquality/includes/pqm-functions.php` (L38, L42–54, L86–170, L214–231, L238, L245–284, L552–556, L563–578, L584–591, L601–624, L667–668); `postquality/includes/class-pqm-rest-api.php` (L643–651, L888–903, L898, L915–919); `postquality/includes/class-pqm-db.php` L16; `postquality/includes/class-pqm-features.php` L264–274; `postquality/admin/class-pqm-admin.php` L669–672; `postquality/templates/n8n-workflow.json` (L10, L101, L136, L204, L272, L340, L373, L408, L441, L476, L496, L537–566, L1126–1128); `src/kit/review-summary.js` L289–305; `docs/cost-example.md`; `docs/north-star.md`; `memory/llm-options-architecture.md` (L11, L29); `memory/rate-limits.md`; Jira PQM-24 and PQM-66 as filed.

**Outside, all read 2026-12-23:**
- Anthropic models overview: https://platform.claude.com/docs/en/about-claude/models/overview (served at /docs/en/models/overview)
- Anthropic pricing: https://platform.claude.com/docs/en/about-claude/pricing
- Anthropic model deprecations: https://platform.claude.com/docs/en/about-claude/model-deprecations
- Anthropic context windows: https://platform.claude.com/docs/en/build-with-claude/context-windows
- Anthropic thinking and its pricing: https://platform.claude.com/docs/en/build-with-claude/thinking , https://platform.claude.com/docs/en/build-with-claude/thinking/pricing
- Anthropic stop reasons: https://platform.claude.com/docs/en/build-with-claude/handling-stop-reasons
- Anthropic errors, long requests: https://platform.claude.com/docs/en/api/errors
- Anthropic token counting: https://platform.claude.com/docs/en/build-with-claude/token-counting
- Anthropic rate limits: https://platform.claude.com/docs/en/api/rate-limits
- n8n Webhook node: https://docs.n8n.io/integrations/builtin/core-nodes/n8n-nodes-base.webhook/
- n8n endpoint variables: https://docs.n8n.io/hosting/configuration/environment-variables/endpoints/
- n8n execution variables: https://docs.n8n.io/hosting/configuration/environment-variables/executions/
- n8n task runner variables: https://docs.n8n.io/hosting/configuration/environment-variables/task-runners/
- n8n HTTP Request node: https://docs.n8n.io/integrations/builtin/core-nodes/n8n-nodes-base.httprequest/
- n8n Loop Over Items: https://docs.n8n.io/integrations/builtin/core-nodes/n8n-nodes-base.splitinbatches/
- n8n memory errors: https://docs.n8n.io/hosting/scaling/memory-errors/
- n8n execution data: https://docs.n8n.io/hosting/scaling/execution-data/
- n8n Cloud prices and limits: https://n8n.io/pricing/

**Not verified:** the models' output tokens a second; how HTML and languages other than English tokenize; Haiku 4.5's status past its date; the Batch API's turnaround and Batch output limits of Fable 5.2, Opus 5.6 and Sonnet 5.6; whether n8n's HTTP Request node reads a streamed answer or runs several items at once; the share of real posts over each limit (method in section 4); `REGEXP_REPLACE` on the site's database.

## 10. Proposed follow-ups (not created)

1. **Story — the reading agents read a post up to 100,000 characters.** Acceptance: given a published post of 100,000 characters, Review, Takeaways, Sources and SEO receive it whole and their results carry no "read only the beginning" sentence, while Rewrite still refuses any post over 20,000 characters on its own constant. 2 points, plugin only.
2. **Story — Audit reads the post's HTML as far as the payload carries it.** Acceptance: given a post of 100,000 characters on a workflow with the new revision, Audit's prompt holds the whole HTML and its result carries no partial sentence; the Free template is re-derived. 2 points, revision raise.
3. **Chore — read Rewrite's writing speed from stored n8n runs (no paid call).** Acceptance: from the last Rewrite executions kept in n8n, the output tokens and the Rewrite node's duration are recorded in `memory/llm-options-architecture.md` as tokens a second per model, and today's 20,000-character limit is confirmed to fit in 180 s, or lowered. 1 point, owner's look (the executions are on the owner's n8n).
4. **Story — Rewrite takes posts up to a measured limit and never loses the end.** Acceptance: given a post under the new limit, Rewrite's budget and node timeout fit it and the post is written whole; given an answer whose block sequence differs from the post's, nothing is written and the author is told the post is unchanged; given a workflow older than the new version, a post over 20,000 characters is still refused. 5 points, version raise; after 3.
5. **Spike, only if 3 leaves common posts out of Rewrite — Rewrite answers changes per block instead of the whole post.** Acceptance: a findings file compares it with section-by-section rewriting on cost, risk to the author's text and the North Star, with one recommendation. 3 points.
6. **ADR** from the draft of section 8, if the session accepts the recommendation.
