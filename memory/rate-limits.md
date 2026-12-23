---
name: rate-limits
description: How starts reach the AI provider in a row, and what the provider's and n8n's documentation say about 429 (PQM-67)
---

# Rate limits (PQM-67, 2026-12-23)

**What the plugin does.** Starts sent in a row are spaced 10 seconds apart, at most six a minute, the first at once: the Post Reviews bulk bar (`START_GAP_MS`, `src/post-reviews/bulk-bar.js`) and the scheduled batch (`PostQuality_Cron::START_GAP`, a chained single event `postquality_cron_send_next` that sends one post and schedules itself for the rest). `tests/harness/start-spacing-harness.php` checks that the two numbers agree. The pace is per batch, not per site: two batches at once (two tabs, bulk during a scheduled batch) each send six a minute. One scheduled batch at a time: a new run, and `clear_scheduled_events()` (every settings save, deactivation), drop a batch still being sent (`wp_unschedule_hook`). Single runs are never delayed. No setting.

**The provider's documentation, read 2026-12-23** (platform.claude.com/docs/en/api/rate-limits):
- Limits per organization and model class in RPM, ITPM (uncached input only) and OTPM; token bucket; "a rate of 60 requests per minute (RPM) might be enforced as 1 request per second".
- Ramp limits: a sharp increase, or "a burst of requests within a few seconds", can return 429 below the per-minute limits; the advice is to "start scheduled or bulk jobs at a low rate and spread requests evenly". The step and the starting amount are not published.
- New organizations may start in an Evaluation tier below the published limits, not published either.
- A 429 carries `retry-after` (seconds) except the spend-cap 429 (`error.details.error_code` `enforced_spend_limit_reached`), which never does; a ramp 429 has `error_code` `ramp_limit_exceeded`.

**n8n's documentation, read 2026-12-23** (docs.n8n.io, handle-rate-limits): Retry On Fail allows at most five tries, at most 5000 ms apart, and the HTTP Request node does not honour `retry-after`; longer waits need a Wait node in a loop. For a 429 with `onError: continueRegularOutput`, the item's `error.description` is n8n's own hint ("Try spacing your requests out using the batching settings under 'Options'"), which template v11's Parse nodes pass through as the reason; the provider's body and headers are not on that item.

**The plain message (PQM-67, 2026-12-23).** Each Parse node answers "<Agent> Agent: the AI provider's rate limit was reached, so nothing was saved. Run the command again in a few minutes." (Rewrite: "so your post was not changed") when the error item shows `httpCode` or `statusCode` 429, or n8n's hint text "spacing your requests out" (n8n's `NodeApiError` sets `httpCode` as a string and gives 429 the message "The service is receiving too many requests from you"). Any other error keeps its text. A live 429 has not been seen; the harness feeds the three shapes. No workflow version raise (still 12).
