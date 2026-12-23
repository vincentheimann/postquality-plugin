# Spike PQM-11: findings. Do the screens and the AI prompts keep the North Star?

This was one read-only pass on 2026-12-23. It read the plugin at `e32f14f` against `docs/north-star.md`. Nothing was run: not the plugin, not n8n, not a paid API.

A Sonnet subagent gathered the strings of the screens. The session model (Opus 5.5) read the workflow template itself and wrote every verdict. It also re-read every quoted line at the cited place.

Each surface was asked the five questions of "What we refuse", then the test:
1. Does anything rank or compare people by their scores?
2. Does anything report on a person instead of a post?
3. Does anything block a post on a score or a rule?
4. Does anything change a post without its author's decision?
5. Does anything push a text toward a house style or a standard tone?

The test: after this, will the author want to write more, or less?

Paths are relative to the repository root. `template` means `postquality/templates/n8n-workflow.json`, and `free template` means `n8n-workflow-free.json`. A prompt lives on one line of the template; its line number is given.

**Status: proposed.** The owner accepts or rejects each finding and answers the open question. The section *Owner's acceptance* records both. No Jira item was created by this spike. The proposed items are listed, numbered, at the end, for the owner's word.

## Verdict in one paragraph

Nothing in the product ranks authors or reports on a person. Nothing blocks publication on a score. The refusals 1 to 3 hold.

Two refusals do not hold:
- **Rewrite** changes a post without its author's decision. It overwrites the content and excerpt in one click, and it takes a published post off the site.
- **The prompts set a standard tone.** When the blog sets none, they send "Professional yet accessible"; they ask for an "expert tone"; and they treat the Editorial Standards as "rules".

Principle 4 is broken in the words more than in the numbers. The statuses read as grades ("Ready to ship", "Major revision"), and the scale calls a post "Poor (unpublishable draft quality)". PQM-61 already fixes the order of the Review summary; the words are still open.

Two choices work against principle 1:
- Who is capped by the Monthly Quota: the writers.
- Who reads whose scores: every Author reads every other author's scored reviews (the open question).

## Findings, ranked by how much they work against the North Star

| # | Finding | Principle or refusal | Verdict | Covered by |
|---|---|---|---|---|
| F1 | Rewrite overwrites the post and unpublishes it, in one click, on any post its runner may edit | Refusal 4, refusal 5, principle 3 | Breaks | Nothing: proposed item 1 |
| F2 | The prompts and Settings set a standard tone and frame house rules as rules | Principles 3 and 5 (refusal 5 through Rewrite, F1) | Breaks | PQM-29 in part (author voice); proposed item 2 |
| F3 | Status names and the score scale read as grades | Principle 4, principle 2 | Breaks | PQM-61 moves the pill, PQM-20 limits it to Review/Audit; names: proposed item 3 |
| F4 | The score still comes first in the toast, the chat report and the Dashboard | Principle 4 | Breaks (toast, chat), tension (Dashboard) | PQM-61 (summary, meta box, setup line); rest: proposed item 4 |
| F5 | Every Author reads every other author's scored reviews, author name beside the score | Principle 2, principle 1 (refusal 1 by hand) | Open question | Proposed item 5, if the owner answers "no" |
| F6 | The Monthly Quota caps the writers, not the editors | Principle 1 | Works against | PQM-24 keeps it unchanged; proposed item 6 |
| F7 | Takeaways enforces one house format and teaches an invented figure | Principle 5, niche-agnostic rule | Works against | PQM-20 hides its pill only; proposed item 7 |
| F8 | The chat report posts each post's grade to a team channel | Principle 2 | Tension | Proposed item 4 (its wording) |
| F9 | Scheduled reviews are sold as "scoring" the back catalog | Principle 4 (copy) | Tension, keeps the refusals | Proposed item 3 (its wording) |
| F10 | The SEO prompt forces a curiosity gap or call to action | Principle 3 | Low | Proposed item 2 |

### F1. Rewrite overwrites the post and unpublishes it, in one click, on any post its runner may edit

- **What happens.** The node `Update WP Post (Rewrite)` PATCHes the post with `content`, `excerpt` and `"status"` `"value": "pending"` (template l.556). A published post is taken off the site until someone publishes it again. The only notices come after the run:
  - "Rewrite complete — the post is saved as Pending Review." (`src/kit/runs.js` l.280)
  - "Rewrite applied — Pending Review" (template l.581)
- **No confirmation.** `use-single-run.js` l.109 says: "Single run: no confirm". Insert into Post, by contrast, shows a modal first.
- **Who can run it.** Rewrite is a paid agent with the capability `postquality_run_paid_agents` (`postquality/includes/class-pqm-features.php` l.126). That capability goes to Administrator and Editor only (l.35). So by default an Author cannot rewrite their own post, but an Editor can rewrite any author's post they may edit, in one click. That is exactly "changing a post without its author's decision".
- **The prompt** (template l.441) brings the post toward a house voice:
  - "Rewrite the article improving structure, readability, and engagement while preserving the original meaning."
  - "Tone & Voice Rules:" followed by the blog's Editorial Standards, or "- Professional yet accessible\n- Active voice preferred".
  - Nothing tells the model to keep the author's own voice. That is refusal 5.
- **The test:** an author who finds their published post rewritten and offline will write less.
- **Remedy:** Rewrite returns a proposal (a revision, a draft copy or a side-by-side) that the author applies. It never changes the status of a published post, and it asks before it runs.
- **Covered by:** nothing. PQM-29 sends the author's voice to Rewrite but leaves the write path alone. Proposed item 1.

### F2. The prompts and Settings set a standard tone and frame house rules as rules

- **Review prompt** (template l.101; free template l.89). It puts the Editorial Standards under "TONE & VOICE RULES:". When none are set, it sends "- Professional yet accessible\n- Active voice preferred": a standard tone by default.
- **Rewrite prompt** (l.441): the same fallback.
- **The Credibility pillar** asks for "Trustworthiness, evidence-backed claims, and expert tone." "Expert tone" is a tone, not evidence.
- **Settings** say the same:
  - `postquality/admin/class-pqm-admin.php` l.1117: "Empty: the AI falls back to "professional yet accessible, active voice"." The setup guide repeats it (`src/setup/config-steps.js` l.153).
  - The Editorial Standards hint: "The voice and rules every post follows: your own if you write alone, the shared ones for a team." (`class-pqm-admin.php` l.1070 and l.1073)
  - The setup guide: "The voice and rules every post follows. Reviews check them, rewrites apply them." (`config-steps.js` l.140)
  
  Principle 5 says house rules "advise; they never block a post or fail it". Here they are rules that every post "follows" and that the review "checks".
- **The voice presets** (`postquality/includes/pqm-functions.php` l.289, l.293, l.297) are three fixed tones written in code: "Professional and authoritative: …", "Casual and conversational: warm, first-person tone; …" and "Direct and action-oriented: …". The one picked in Settings goes to every post as `brand_voice`, under the same "TONE & VOICE RULES" heading.
  - On a solo blog it is the author's own choice, and principle 3 holds.
  - On a blog with several authors it is one tone for every author's post. Review judges each post against it, and Rewrite writes each post into it (F1).
  - PQM-29 adds each author's own voice beside it, but the blog-wide preset still reaches every post as a rule. Item 2's labelling ("the blog's advice") is the remedy here too.
- **No instruction to keep the voice.** Neither the Review prompt nor the Rewrite prompt tells the model to speak about the post rather than the writer, or to keep the author's voice. The Review prompt casts the model as "a Senior Content Reviewer" (l.101).
- **Remedy:**
  - Send no tone when the blog set none.
  - Label the Editorial Standards in the prompts and in Settings as the blog's advice.
  - Replace "expert tone" with words about evidence and experience.
  - Add one neutral line to Review and Rewrite: keep the author's own voice, and speak about the post.
  
  None of this adds a niche, tone or style term (plugin `AGENTS.md`, lesson 2026-03-27).
- **Covered by:** PQM-29 in part. It labels the two parts only when an author has a voice, and it leaves the fallback text out of its scope on purpose ("a lead for PQM-11"). Proposed item 2.

### F3. Status names and the score scale read as grades

- **Status labels** (`src/kit/copy.js` l.82-84): "Ready to ship", "Needs revision", "Major revision". They show on the Dashboard tiles, the filter chips, the list, the summary and the toast.
- **The workflow's chat labels:** "🟢 Ready to ship", "🟠 Needs revision", "🔴 Major revision needed" (template l.156, Review; l.428, Audit).
- **The Review prompt's rubric** (l.101):
  - "90-100  Exceptional (publish-ready, top 1%)"
  - "0-39    Poor (unpublishable draft quality)"
  
  It compares a post with every other post ("top 1%") and declares a post unpublishable. The Audit prompt repeats "0-39 Poor" (l.373).
- **The Dashboard's empty state:** "Nothing to fix next — every analyzed post is ready to ship." (`src/dashboard.js` l.209).
- **Why it matters.** Principle 4 says the score is "the author's guide to a post over time, not a grade". These words are verdicts, and "unpublishable" and "Major revision" speak to the writer's draft as a mark.
- **Remedy:**
  - Rename the three statuses after the next step, not a verdict. The stored keys `ship`, `needs_revision` and `major_revision` stay; only the labels change. The owner picks the words.
  - Drop "publish-ready, top 1%" and "unpublishable" from the rubric.
- **Covered by:** PQM-61 moves the pill and explicitly leaves the names to this spike. PQM-20 limits the pill to Review and Audit rows. Proposed item 3.

### F4. The score still comes first outside the Review summary

- **Already filed.** `ReviewSummary` renders `ResultMeta` (status, score) at `src/kit/review-summary.js` l.178 and "Top edits" last (l.183). The meta box and the setup guide's line ("Review complete — score %1$d, %2$s. The full result is in Post Reviews.", `src/setup/first-review.js` l.461) follow the same order. PQM-61 fixes these three.
- **Left over:**
  - **The toast** "%1$s complete — score %2$d, %3$s." (`src/kit/runs.js` l.291). PQM-61 flagged it for this spike. PQM-20 drops it for non-Review agents only.
  - **The chat report** `Parse Review Result` builds the score table first, then "🔧 **Top edits:**", then "**Overall: …** (x.x/10)" (template l.156). PQM-61 also flagged it.
  - **The Dashboard** opens on the "Average score" tile (`src/dashboard/stat-tiles.js` l.59). The tile links to the list sorted lowest score first (l.56). Then come "Fix next" (`src/dashboard.js` l.245) and "Average score — last %d weeks" (l.276). The Dashboard is the blog's overview, and a blog-wide average is a guide over time, so this is a tension, not a break.
- **Remedy:** the toast and the chat report lead with the next step, and the score follows. The Dashboard is left as it is until PQM-30 adds the author's own card.
- **Covered by:** PQM-61 (three surfaces). Proposed item 4 for the toast and the chat report.

### F5. Every Author reads every other author's scored reviews (the open question)

- **The facts:**
  - Post Reviews shows each post's author under its title (`src/post-reviews-table.js` l.297), in the same row as the score.
  - Score is a sortable column (`ORDERBYS`, l.93).
  - The list covers every published and pending post, for every holder of `postquality_view_reviews`: Administrator, Editor and Author by default (`class-pqm-features.php` l.33).
  - An Author may open the review of any post they can read (`can_read_content()`, `postquality/includes/class-pqm-rest-api.php` l.283).
- **Verdict.** No screen ranks authors (refusal 1 holds). Still, any Author can line up colleagues' posts by score and read their weaknesses, which is how "feeling watched" starts. PQM-47 (filter by author) would make that comparison two clicks away.
- **Remedy, recommended answer:**
  - Yes, a post list may name its author, as WordPress's own Posts screen does. It is a fact about the post.
  - But an Author sees the reviews of their own posts only. Editors and Administrators keep the full list. This reuses PQM-30's `mine`.
- **Covered by:** PQM-30 adds an own-posts card but leaves Post Reviews unchanged. Proposed item 5, only if the owner agrees. PQM-47 should wait for the answer.

### F6. The Monthly Quota caps the writers, not the editors

- **The facts:**
  - The quota applies to every user without `postquality_run_paid_agents` (`is_quota_subject()`, `class-pqm-features.php` l.229-231), which by default means Authors. The default is 20 (`postquality/includes/pqm-functions.php` l.37).
  - The Free build says so plainly: "Monthly limit of manual AI actions for each Author; Editors and Administrators have no limit. Set 0 for unlimited." (`class-pqm-admin.php` l.1155)
  - The message itself is neutral and about the action, not the person (`class-pqm-rest-api.php` l.773).
- **Verdict.** Principle 1 says the author comes first. Here the person who writes is the one rationed, and the people who manage are not. On a solo blog nothing changes, since the owner is an Administrator.
- **Remedy:** the quota default becomes 0 (unlimited), or one site-wide limit applies to every role alike. PQM-24's token limit is the site-wide cost guard.
- **Covered by:** PQM-24, which keeps the quota unchanged on purpose. Proposed item 6, a product decision for the owner.

### F7. Takeaways enforces one house format and teaches an invented figure

- **The prompt** (template l.169; free template l.157) hard-codes:
  - "Must exist in the article"
  - "Must be the very first element"
  - "Must contain 3 to 5 items"
- **The score.** A post scores 50, "needs_revision", unless the block is found, comes first, has 3 to 5 items and the model judges them specific (l.224: "all checks pass = 80, else 50"). So a post without the block, with the block second, or with six items is marked down alike. This is a house rule written in code, not chosen by the blog, and it marks a post down for not following it (principle 5).
- **The example.** Its "Good" example is "Prioritize 8 hours of sleep to improve cognitive function by 20%." That is a niche example with an unsourced figure, the opposite of what the Credibility pillar asks.
- **Remedy:**
  - The agent proposes takeaways. Whether a block must exist, and where, is the blog's Editorial Standards' choice.
  - A post is not marked down for lacking one.
  - The example is neutral and carries no figure.
- **Covered by:** PQM-20 hides the pill on Takeaways rows; the stored 50 stays. Proposed item 7.

### F8. The chat report posts each post's grade to a team channel

- **What happens.** `Send Notification` posts the chat message to the notification URL (template l.695). In Settings that is "Optional. kChat/Slack/Teams webhook for formatted reports." (`class-pqm-admin.php` l.1018). It posts for every run, scheduled ones included. Each Review or Audit message carries the title, the link and "**Overall: 🔴 Major revision needed** (3.5/10)" (built at l.156 and l.428).
- **Verdict.** It names no author, so refusal 2 holds. But it broadcasts a grade of someone's post to a team without the author choosing. That reads as monitoring (principle 2), more so for a scheduled run nobody asked for.
- **Side note:** the report shows scores out of 10, while every screen shows them out of 100.
- **Remedy:** the report leads with the next step and drops the grade words (with F3 and F4).
- **Covered by:** proposed item 4.

### F9. Scheduled reviews are sold as "scoring" the back catalog

- **What happens.** Automated Reviews run Review, SEO or Audit (`class-pqm-admin.php` l.656) on published posts only (`postquality/includes/class-pqm-db.php` l.590). They pick posts never run, scoring below `cron_min_score` (60) or older than 30 days. They change nothing in the post: the cron only sends the webhook, and Rewrite cannot be scheduled. The refusals hold. The vision itself wants "a blog's back-catalog stays sharp without anyone feeling watched".
- **The copy:** the Dashboard nudge says "Let reviews run themselves." and "Scheduled reviews keep scoring your back catalog automatically — you pick the frequency and batch size." (`src/dashboard.js` l.309, l.312).
- **Remedy:** the copy says the back catalog stays sharp, not that it is scored. The notifications are F8.
- **Covered by:** proposed item 3 (wording).

### F10. The SEO prompt forces a curiosity gap or call to action

- **The prompt:** "MUST contain a strong curiosity gap or Call To Action (e.g. 'Read more to find out...')" (template l.305). It imposes one marketing style on every blog's meta description. It is only a proposal, and the author copies it by hand, so the harm is low.
- **Remedy:** drop the "MUST" and the example phrase, and let the Editorial Standards guide the style.
- **Covered by:** proposed item 2.

## One row per surface

The questions are the five refusals (R1 rank people, R2 report on a person, R3 block, R4 change without the author, R5 house style or tone) and the test (T). "Keeps" means no refusal is broken.

| # | Surface | Read against | Verdict | Where, and the words |
|---|---|---|---|---|
| 1 | Dashboard (`src/dashboard.js`, `stat-tiles.js`, `sparkline.js`, `fix-next-queue.js`, `dashboard_callback()`, `priority_order_sql()`) | R1, R2, T | Keeps R1-R5; principle 4 tension | Blog-wide average, no per-person figure; "Fix next" lists posts, no author (`fix-next-queue.js`); score first: F4; "ready to ship": F3; nudge "scoring": F9 |
| 2 | Post Reviews (`src/post-reviews-table.js`, `post-reviews/*`, `kit/*`) | R1, R2, T | Open (F5); breaks principle 4 (F3, F4) | Author under the title, l.297; Score sortable, l.93; labels `copy.js` l.82-84; summary order `review-summary.js` l.178-183 (PQM-61) |
| 3 | Meta box (`class-pqm-meta-box.php`, `src/meta-box/`) | R4, T | Breaks principle 4 (PQM-61) | Same `ReviewSummary`; nothing else against the North Star |
| 4 | Settings (`class-pqm-admin.php`, `pqm-functions.php`, `class-pqm-features.php`, `class-pqm-cron.php`, Roles, `check_view_reviews()`/`can_read_content()`) | R5, R2, principle 1, principle 5 | Breaks principles 3 and 5 (F2); works against principle 1 (F6); open (F5) | Empty-field line l.1117; "every post follows" l.1070/1073; quota l.1155, `pqm-functions.php` l.37; the voice presets (`pqm-functions.php` l.289/293/297) are one blog-wide tone for every author's post on a team blog (F2) |
| 5 | Setup guide's first review (`src/setup/first-review.js`, `steps.js`) and Insert into Post (`class-pqm-blocks.php`) | R1, R4, T | Keeps; principle 4 in the result line (PQM-61) | Picker "Published %1$s by %2$s" (l.109) shows no score; Insert is a button with a modal: "The post is saved right away and keeps its status. The previous version stays in Revisions." (`insert-block.js` l.131) |
| 6a | `Build Review Body` (l.101) | R5, principle 4, T | Breaks | "TONE & VOICE RULES", fallback tone, "expert tone" (F2); "top 1%", "unpublishable" (F3) |
| 6b | `Build Takeaways Body` (l.169) | R5, principle 5 | Works against | "Must be the very first element"; score 50 (l.224); invented figure (F7) |
| 6c | `Build Sources Body` (l.237) | R5, T | Keeps | "Language appropriately cautious?" is about one claim's accuracy, not a tone; the severity scale grades claims, not the post's writer |
| 6d | `Build SEO Body` (l.305) | R5 | Low | "MUST contain a strong curiosity gap or Call To Action" (F10) |
| 6e | `Build Audit Body` (l.373) | Principle 4 | Breaks (words only) | "0-39 Poor", the three statuses (F3); no tone fallback |
| 6f | `Build Rewrite Body` (l.441) | R5, principle 3 | Breaks | Fallback tone, "Tone & Voice Rules", no instruction to keep the author's voice (F1, F2) |
| 7 | `Parse Rewrite Response`, `Rewrite Parsed?`, `Update WP Post (Rewrite)` (l.556) | R4, R3 | Breaks R4 | Writes `content`, `excerpt`, `status: pending` on any parsed reply; a published post goes offline (F1) |
| 8 | `Send Notification` (l.695) | R2, T | Keeps R2; tension | Grade per post to a team channel, scheduled runs included; out of 10 (F8) |

## The leads

| Lead | Verdict |
|---|---|
| Status names that read as grades | **Breaks principle 4** (F3) |
| Rewrite writes content and excerpt and sets Pending Review | **Breaks refusal 4** (F1) |
| Automated Reviews on a batch picked by low score | **Keeps** the refusals and the vision's "back-catalog stays sharp"; its copy (F9) and notifications (F8) are the tension |
| Monthly Quota limits Authors only | **Works against principle 1** (F6) |
| "TONE & VOICE RULES" and the "Professional yet accessible" fallback | **Breaks principles 3 and 5** (F2) |
| "Poor (unpublishable draft quality)" and "expert tone" | **Breaks principles 4 and 3** (F3, F2) |
| Post Reviews shows the author next to the score, to every viewer | **Open question** (F5) |

## Open question for the owner

May a list of posts show who wrote each post next to its score?

- **Recommended:** yes. Naming the author is a fact about the post, as on WordPress's Posts screen. But an Author sees the reviews of their own posts only, and Editors and Administrators keep the full list (proposed item 5).
- **Alternative 1:** keep everything as it is.
- **Alternative 2:** drop the author name from the list.

## Proposed new Jira items (for the owner's word, none created)

Each item relates to PQM-11. Type per the item's rule: Bug when the product breaks a principle it states, Story otherwise. None proposes a niche, tone or style term in a prompt.

1. **Bug: Rewrite proposes a new version, and the author decides.** The post is not overwritten, a published post keeps its status, and Rewrite asks before it runs. (F1)
2. **Bug: The prompts and Settings stop setting a standard tone.** It covers:
   - no fallback tone;
   - the Editorial Standards and the voice presets labelled as the blog's advice;
   - "expert tone" out;
   - the SEO "MUST" out;
   - one neutral line in Review and Rewrite: keep the author's voice, and speak about the post.
   
   It is a template change and needs a re-import. (F2, F10)
3. **Story: The status names and the score scale's words name the next step, not a grade.** It covers the labels in `copy.js`, the rubric words, the chat labels, the Dashboard's empty state and the nudge's "scoring". The stored keys stay the same. (F3, F9)
4. **Story: The run toast and the chat report lead with what to do next.** The chat report shows scores out of 100, as the screens do. (F4 remainder, F8)
5. **Story (only if the owner answers as recommended): An Author sees the reviews of their own posts only on Post Reviews.** (F5)
6. **Story (owner's decision): The Monthly Quota no longer caps only the writers.** Either the default becomes 0, or one limit applies to every role. (F6)
7. **Story: Takeaways advises on a block the blog chose.** A post is not marked down for lacking one, and the example carries no invented figure. (F7)

## Not read, and limits

- Read in part:
  - `src/setup/steps.js` l.87-499: the n8n connection copy, which is about setup and has no review content.
  - The Settings section "Agent overrides" (`class-pqm-admin.php` around l.1185-1330). The administrator's "ADDITIONAL INSTRUCTIONS" are appended to every prompt. They are the blog's own text, and principle 5 applies to how the screen frames them.
- Not read: the n8n Workflow page body. It is about setup.
- The verdicts are from the code. How a model actually words a review under these prompts was not run (out of scope: no paid API).

## Owner's acceptance

- Answer to the open question: _pending_
- Findings accepted, rejected or changed (F1-F10), with the date: _pending_
- Items filed from the list above, with their keys: _pending_
