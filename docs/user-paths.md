# User Paths — PostQuality Content Review Manager

_A Product Owner tool: the two journeys a solo professional blogger takes through the product, with the Current Value (CV) delivered and the Unrealized Value (UV) still on the table at each stage, following the Evidence-Based Management (EBM) approach. Agents: read this before any product or UX decision — effort goes where UV is highest, not where code is easiest._

- **Persona:** solo professional blogger, any niche (marketing, technical/IT, lifestyle). Self-hosts or controls their WordPress; comfortable following a setup guide; not necessarily an n8n or API expert.
- **Evidence status:** no real users yet (owner, 2026-10-07) and no telemetry. CV claims are verified by the owner in development (manual passes, last one 2026-10-07: epic-ui-rebuild 5.9, backlog stories 1 and 6, stories 34–36), not observed in use. Every "Signal" below is a *candidate* measure. Treat CV as owner-verified until real usage confirms or contradicts it.
- **Maintenance:** update this file when a stage's friction is removed (move it from UV to CV) or when real usage contradicts a claim. Backlog references point to the BMad ticket tree in `_bmad-output/`; open tickets are in Jira (space `PQM`) since 2026-12-23, and the map from old numbers to keys is `_bmad-output/backlog/README.md` (the ranked UV table below is the initiative's requirement source, ids UV1–UV7; since 2026-10-01, ADR 0004).

---

## Path A — New user: from problem to habit

The path the setup wizard must eventually orchestrate. The critical moment is **A4→A5**: everything before the first successful review is cost; everything after is value.

### A1. Problem recognition
The blogger notices the back-catalog is aging — older posts drift out of date, quality varies — and realizes SEO plugins score keywords, not editorial quality.

- **CV:** the README articulates this gap well ("which posts need editorial attention, and why"); since story 86 (2026-10-23) postquality.com says it in the site's own design with four real captures of the plugin, lean copy and both launch states ready behind one flag (owner-approved page by page). Story 100 (live 2026-11-03, postquality.com#12) adds a Features page under the documentation: every command, Insert into Post and each Settings tab in a sentence or two and a capture of the Pro build, the Pro parts marked and linked to the pricing comparison. Story 166 (live 2026-12-11) shortens the site: a home page of five blocks whose "Get the free plugin" opens the WordPress.org listing, a Features page that sells Pro by outcome with a path to pricing, the per-command reference moved to the documentation, and the 1-site pack as the default on pricing. Since story 41 (2026-10-24) the WordPress.org listing's banners, screenshots and header description are ready for story 38's upload; since 2026-12-08 the banners (story 159) and the Dashboard screenshot (story 160) carry the PostQuality name, owner-approved.
- **UV:** discoverability is near zero — GitHub Releases only until the WordPress.org listing is approved. Story 38 submitted the Free build on 2026-11-24 (4.0.8, the automated scan passed); the review team's pre-review of 2026-11-25 was answered on 2026-12-08 with the 4.0.9 Free build under the new name PostQuality Content Review Manager, asking for the slug `postquality`, and the submission awaits the reviewers. Story 96's deploy job to the listing is built (checks only until the slug is set) and waits for the approval. Since story 86 (2026-10-23) postquality.com presents the plugin in its own design with four real captures, and since story 49 (2026-10-24) the launch plan (`docs/distribution.md` § Launch plan) names each channel and day; but nothing leads a blogger there yet: no directory listing, no announcement until entry 4.8, and the repository, public since 2026-11-11, holds 4.0.0, its first public release (2026-11-11). A blogger with this problem will not find this plugin.
- **Signal:** GitHub release downloads before the listing (running totals, snapshotted weekly), then WordPress.org downloads per day and the active-install band; Freemius opt-in installs (its dashboard, ADR 0013 D8); interest emails received at hello@postquality.com, each naming the page it was sent from; postquality.com among the repository's top referrers (GitHub traffic, read before its 14-day window closes). No site analytics: postquality.com sets no cookies and runs no tracker, so visits stay unmeasured (ADR 0016).

### A2. Evaluation
They read the README and weigh the requirements: an n8n instance **and** a Claude API key.

- **CV:** honest requirements list; niche-agnostic pitch widens the audience. What Pro adds can be weighed feature by feature, each with its screen, on postquality.com's Features page (story 100, live 2026-11-03; story 166, live 2026-12-11: the page sells Pro by outcome and the reference moves to `/docs/`).
- **UV:** the n8n + API-key prerequisite is the single biggest adoption filter. The cost guidance exists since story 49 (2026-10-24): the measured example on the site FAQ (`/docs/#cost`), the readme FAQ and `docs/cost-example.md`; the loop (trigger → review → fix next) is told in three captures (story 86, postquality.com; the readme's Screenshots order). What stays unrealized: no evaluator has been observed yet, so whether the guidance stops the bounce is unknown.
- **Signal:** WordPress.org downloads vs. active installs, and Freemius opt-in installs vs. Pro sales (the drop-off from evaluating to installing, then to buying); Freemius checkout carts, abandoned vs. completed; interest emails vs. installs after launch. Read weekly, as totals: no source tells which page or prompt led to a sale (ADR 0016). No site analytics (ADR 0013 D8).

### A3. Install & activate
Download the zip from the latest GitHub Release, upload it (Plugins → Add New Plugin → Upload Plugin), activate. Since 4.0.0 (2026-11-11) that zip is the Free build, downloadable without signing in.

- **CV:** standard WP install, clean activation; a welcome notice offers "Set up the workflow" and opens the setup guide directly until a webhook URL is saved, and every other signpost (dashboard setup CTA, error notices) routes to it (2026-07-24 and story 36, owner-verified 2026-10-07); once a URL is saved and until setup is complete, the notice names the first review and opens the Dashboard, or, while the n8n workflow needs attention, opens the n8n Workflow page (bug 129, 4.0.2, 2026-11-16); skipping the guide's first-review step completes the setup too, so the notice stops (story 172). No activation redirect by choice — the notice greets.
- **UV:** no update channel (GitHub releases don't surface in WP's updater).
- **Signal:** activation → n8n Workflow page visit rate.

### A4. Connect the chain (the friction wall)
Type three values into the plugin (the n8n URL, an n8n API key, the Anthropic key) and let it provision n8n; or, without the n8n API, follow Set up by hand (import the workflow, three credentials, paste the production webhook URL back).

- **CV (epic n8n-provisioning, ADR 0015, owner-verified 2026-10-16 on their Local sandbox against their own n8n instance):** the setup dialog provisions n8n itself — Connect your n8n (URL + API key, the instance probed), Set up the workflow (the Anthropic key typed once, validated against the provider, forwarded into an n8n credential, never stored), then the first review; three values typed, no n8n UI visit. A failed run rolls itself back and says which step stopped (verified with a forced activation refusal: nothing left in n8n). A hand-made setup is adopted by the plugin (nothing on n8n changes), a test ping names a mis-wired credential in one sentence with the fix, a template update is one click in place, and the webhook token rotates from the plugin. Since story 74 (built 2026-10-20; walked 2026-11-19 by an agent in story 38's pre-production pass, rows P109–P110: Free 4.0.5 on the clean WordPress 6.6 Local site against a disposable n8n 2.48.5) a key revoked in n8n stops the page, the wizard and the n8n connection section from saying connected at the next Check again or managed call, and Rotate, Update and the adoption offer wait for a new key; a key whose scopes exclude the setup is named as such. Since story 2 (template v7; owner-verified 2026-10-22 on their production site) the test ping proves the whole loop: n8n calls the site back with its token, a wrong token in the callback node is named as refused with the fix, and a callback that never comes is a failed test naming the address n8n must reach. The manual path stays, by choice or when the API is unavailable: the Workflow File section carries a novice through it with a Copy on every value (agent-verified 2026-10-14 from the rendered page on the owner's production site, at the owner's request; the Copy click itself not walked in a browser). Since story 111 (3.13.1) its first step imports the downloaded file, which n8n 2.36+ ("Import" → "From file") and n8n 3 ("Import JSON") both offer, so the manual path survives n8n 3's removal of Import from URL (agent-walked 2026-11-10 on the showcase against a disposable n8n 2.46.7: the workflow lands; n8n 3 rests on its source, story 119). The page the setup lands on shows one next step per site state (story 67, in 3.10.0: the status block, one primary action, the rest behind collapsed disclosures); the owner named each state's next step from the six state screenshots of the 2026-10-28 agent walk on the showcase site against the owner's own n8n instance (AC6). Right after Update workflow the test ping retries the 404 of n8n's publication window (bug 84, 3.10.0) and a late callback (bug 138, 4.0.6) instead of reporting a failure. The owner expects setup to be a **one-time cost**, not recurring pain.
- **UV:** the first review landing on a *fresh* site is not walked yet (the landed reviews so far are the owner's production site's); the 2026-10-16 walk ran on a Local sandbox the n8n instance cannot call back, where the dialog waited without end. Story 2 closed both halves of that gap: the round-trip test proves the way back before the first review (owner-verified, see CV), and on a site n8n cannot call back the dialog now gives up 3 minutes after the run started, naming the webhook URL, the site address n8n must reach, Executions and Test again (goal (b), PR #169; agent-verified 2026-10-22 on the Local sandbox against a stub webhook that never calls back). n8n 3 is stable since 3.4.1 (2026-11-26; `memory/lifecycle.md`, checked 2026-12-07); the guided setup, Update workflow and a review are not proven on it yet (story 119, open). The n8n Cloud path (sign-up step, Cloud URL) is untested — no Cloud instance.
- **Signal:** % of activations reaching a first successful `/save-review` callback — **the activation metric**.

### A5. First review (the aha moment)
Run a review on one post from the Post Reviews page; see the score on four pillars plus top edits.

- **CV:** async trigger (UI never blocks), stored result, score + issues + suggested edits visible.
- **CV (story 36, owner-verified 2026-10-07):** the setup guide's last step runs the first review on a published post from the dialog, waits for the score, then marks the setup complete and offers the Blog Profile and scheduled reviews (the step can be skipped since story 172, which also completes the setup); the dashboard shows a "Run your first review" CTA until the first result lands.
- **CV (story 172):** the first-review step can be skipped once a production URL is saved: Skip completes the setup (the step shows "skipped", not done), the guide's last screen offers "Run your first review" until a scored review exists, and the n8n Workflow page's button stays; a scored review anywhere marks the step done.
- **CV (story 171):** the first-review picker opens on the newest published post and finds any published post by a title search on the server; each choice shows its title, publication date and author, and titles read as written (entities decoded once, in `GET /posts`). Awaiting the owner's Local walk.
- **UV:** time to first review is not measured (UV1 telemetry).
- **Signal:** time from activation to first stored review. A skipped setup is complete without a first result (story 172), so activations that reach a first result are counted from stored results, not from setup completion.

### A6. Habit formation
Pick a Blog Profile and an Editorial Standards preset (or Custom), enable scheduled reviews.

- **CV:** a Blog Profile and an Editorial Standards preset are one click each, Custom opens the text field (progressive disclosure — story 26, 2026-10-07); cron with batch size, minimum score, and post-age knobs turns the plugin from a tool into a system.
- **CV (story 55, 2026-10-12, owner test on production, no bugs found):** the setup guide offers all three right after the first review, or after skipping it (story 172), inside the same dialog — Blog Profile, Editorial Standards (preset read-only, Custom from the stored text) and a one-click switch for scheduled reviews with the stored knobs (Pro + "Manage agents"; a free site is told it is Pro). Each step is skippable and writes only its own keys.
- **UV:** nothing pulls the blogger back — no digest, no notification, no "3 posts dropped below 60 this week". Results wait silently in wp-admin. This is where new users silently churn. *(2026-07-24: small step — after the first review the dashboard nudges enabling scheduled reviews; the actual pull-back mechanism (digest/notifications) remains open.)* *(2026-10-29: the Notification URL posts each command's report, scheduled runs included, to a chat webhook since workflow version 8 (bug 97); a digest and trend alerts are still missing.)*
- **Signal:** % of installs with cron enabled; dashboard visits per week after week 2.

---

## Path B — Existing user: the ongoing quality loop

The owner's intended usage (no real users yet): cron batches do the routine inflow, manual per-post triggers happen ad hoc; the agents expected to matter are **review, takeaways/sources, seo/audit** — rewrite is not part of the habit.

### B1. Review inflow
WP-Cron reviews batches on schedule; manual triggers fill the gaps.

- **CV:** the scheduler works (owner-verified); since 2026-07-23 cron sends the same full payload as manual triggers (brand voice, prompts, LLM map). A schedule can run Review, SEO or Audit — one command per schedule, posts picked by their latest result of that command; results land in the post's tab and row chips, the dashboard stays review-only (ticket 3, owner-verified 2026-10-06).
- **UV:** one command per schedule — running review and seo/audit both on a schedule is not possible yet; scheduled seo/audit results do not feed the dashboard counts or trend.
- **Signal:** share of reviews originating from cron vs. manual.

### B2. Triage in the dashboard
Scan scores, statuses, and top edits, with Yoast's SEO and readability scores alongside while Yoast is active (the Yoast column and the "— Pending" title marker, story 5.10).

- **CV:** the global overview exists and informs — this is the plugin's core delivered value.
- **CV (epic-ui-rebuild, owner-verified 2026-10-07 in the 5.9 pass):** the Dashboard prioritizes — a "Fix next" queue of 5 ordered by status severity, then score, then staleness, each row with Review + Open in Editor; tiles open the matching Post Reviews chip; an 8-week average-score sparkline. On a blog with two authors or more, a "Your posts" card above it lists the viewer's own reviewed posts, each with the next step its latest review suggests, then its score (PQM-30). Takeaways/sources/seo/audit results are visible and triggerable per post; progress chips show what actually ran.
- **UV:** traffic and Yoast are not priority inputs — no analytics source yet; Yoast standing at review time isn't snapshotted, so past reviews lose their context (epic-yoast-context).
- **Signal:** which sort/filter actions get used; % of dashboard sessions that lead to opening a post.

### B3. Act on a post
Edit the flagged post guided by the top edits (or, in theory, run rewrite).

- **CV:** suggested edits are concrete enough to guide manual editing; "Open in Editor" is the primary action on the Review tab; "Insert into Post" puts Takeaways and Sources into the post in the owner's pattern (story 23) — owner-verified.
- **CV (story 109, in 3.13.0; agent-walked 2026-11-09 on the showcase site in the block editor and the Classic Editor, Pro and Free builds):** the review comes to where the writing happens — a PostQuality meta box under the post's content shows its latest review with the top edits, runs Review there (Save and review in the block editor; a published or pending post only) and links to that post's review on Post Reviews.
- **CV (PQM-52, built 2026-12-23, not yet owner-verified):** a writer controls what PostQuality stored about a post: "Delete results" in the post's Details, after a confirmation, deletes every stored result of that post for good (the post is never changed); the post starts afresh and can be reviewed again at once.
- **CV (PQM-40, built 2026-12-23, not yet owner-verified; Pro):** a blogger with a long back-catalog finds the posts that belong in a more precise category without reading them one by one: on Posts, Categories a person who may edit categories gives a category the names that point to it, the Categories page (under PostQuality) runs a pass in batches on the site and lists, per post, the categories it does not have yet with the names found and where. It proposes only: no AI, no n8n call, no cost, and no post, category or tag changes. Accepting a proposal and a later check of new posts are the next two stories (PQM-63, PQM-64).
- **UV — the biggest gap in the whole product:** the loop from insight to action is unproven. The owner's answer is "varies / too early to say", and the rewrite agent goes unused. There is no way to mark an edit applied, no tracking of whether reviews cause edits at all. **If reviews don't lead to edits, the product's core promise is unrealized regardless of how good the scores are.** The meta box's later slices are listed in story 109's Notes and not built: the other commands in the box, Takeaways and Sources inserted into the open editor, Rewrite, and the review of drafts.
- **Signal:** % of reviewed posts edited within 14 days; score delta on the following review.

### B4. Verify improvement
Re-review an edited post; compare against history.

- **CV:** full review history is stored per post; since story 109 (3.13.0) an edited post is re-reviewed from its own edit screen (Re-run Review in the meta box).
- **UV:** history is stored; since PQM-62 (4.3.0) a re-reviewed post's latest Review says how its score and pillars moved since the previous one (a before/after comparison of the two reviews, in neutral words, not a claim that an edit caused it). Still missing: edit tracking, no automatic re-review after a post update, no "your blog average moved from 62 → 71" trend. The motivational payoff of the loop is invisible. *(Story 109's slice (d), the before/after score, is built by PQM-62.)*
- **Signal:** re-review rate after edits; blog-level average score over time.

### B5. Maintain the system
Tune models, effort, prompts; keep the n8n workflow current.

- **CV:** since the 2026-07-23 LLM-options pivot, model/effort/prompt changes ride the webhook payload — **no re-import needed**; the version handshake shows an "update available" notice when the template itself changes.
- **CV (UV2, owner-verified 2026-10-07 in backlog stories 1 and 6):** the UI says it — a custom save notice on Settings plus inline reassurance in the AI Model and Agent Overrides sections: *"saved — applies on the next command, no re-import"*.
- **UV:** genuine re-imports (template structure changes) still mean manual n8n round-trips, and the handshake only reports after a real command runs.
- **CV (PQM-58, 2026-12-23, harness-proven, not walked on a real n8n):** a template fix that needs no re-import raises a revision beside the version, and the n8n Workflow page offers it as optional (one line, a secondary button): one click (Update workflow) on a site the plugin set up, the download in Set up by hand otherwise; nothing is blocked meanwhile and nothing changes in n8n without that click.
- **Signal:** re-imports performed per template version bump (should approach exactly 1).

---

## EBM summary — where the effort should go

Unrealized Value ranked by size of the gap between the current and the desired experience:

| # | Unrealized Value | Path stage | Why it ranks here |
|---|---|---|---|
| 1 | Insight → action loop (edit tracking, deep-links, proof that reviews cause edits) | B3–B4 | The core promise; currently unmeasured and unproven even for the owner *(2026-11-09: in part — story 109's meta box shows the latest review and runs Review on the post's edit screen, and links to that post's review on Post Reviews; edit tracking and the proof that reviews cause edits remain)* *(2026-12-23: in part — PQM-62 shows, with a post's latest review, how its score and pillars moved since the previous review; edit tracking and the proof that reviews cause edits remain)* |
| 2 | Perceived no-re-import (validate the pivot, say it in the UI) | B5 | *(2026-10-07: converted — owner-verified, backlog stories 1 and 6)* |
| 3 | Pull-back mechanism (digest / notifications) | A6, B1 | Retention; silent results are unrealized value by definition |
| 4 | Guided activation (welcome screen → checklist → first review) | A3–A5 | Converts evaluators into activated users *(2026-10-07: converted — the guided setup dialog, story 36, owner-verified)* |
| 5 | Round-trip connection test | A4 | Removes the scariest silent failure for new users *(2026-10-22: converted — template v7, story 2, owner-verified on the production site)* |
| 6 | Cron for seo/audit commands | B1 | Owner ask *(2026-10-06: converted — one command per schedule, ticket 3; several commands per schedule remain open)* |
| 7 | Distribution (WordPress.org, updater) | A1–A2 | Largest long-term UV, deliberately deferred post-MVP *(2026-10-24: in progress — the launch pack toward entry 4.8, `/prioritize` pick A; postquality.com live with real captures since story 86. 2026-11-11: entry 4.8 done, 4.0.0 is public on GitHub Releases (the Free build) and Released in Freemius; the site points installs there; the WordPress.org listing is backlog story 38. 2026-12-08: story 38 submitted 2026-11-24, the pre-review answered 2026-12-08 with 4.0.9 under the name PostQuality Content Review Manager and the slug `postquality` asked, awaiting the reviewers; story 96's deploy job built and waiting for the approval; `/prioritize` pick: the release guard, story 131 (the release runs the directory form's scan on the Free build) with bug 136 (a release carries its notes when they merge after the release PR), signal: the first release after approval passes the scan in CI and carries its notes with no hand edit)* |

**Current Value in one line:** an installed, configured system that continuously scores the back-catalog and shows where to look — verified by the owner in development; no real users yet, so none of it is observed in use.

**Unrealized Value in one line:** proof and reinforcement that those scores change the blog — acting, verifying, and being pulled back.

### Notes for the future setup wizard (Path A)
Ordered by what the path shows: (1) welcome screen on activation linking straight into the checklist; (2) the existing n8n Workflow page steps, ending with a **full round-trip test** rather than a one-way ping; (3) "run your first review now" on a real post as the final step, landing on the populated dashboard; (4) offer Blog Profile choice and cron enablement immediately after the first result, while motivation is highest. *(2026-10-07: (1) as the welcome notice opening the guide, (3) and (4) shipped in the setup dialog, story 36 — (4) as steps inside the dialog since story 55; (2)'s round-trip test was built 2026-10-21 as template v7 (story 2), owner-verified 2026-10-22 on the production site.)*
