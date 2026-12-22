---
id: 191
type: story
title: "A writer runs commands on a post that is still a draft"
parent: none
covers: [UV1]
after: []
assignee: ""
refined: false
hitl: true
risk: medium
estimate: ""
---

# A writer runs commands on a post that is still a draft

## Description

Today every PostQuality command runs only on a post that is published or pending. A writer who is still drafting gets no review: the editor's meta box says "Reviews run on published and pending posts" and offers nothing. After this story, a writer can run the commands their plan and role allow (Review, and the others) on a post that is still a draft, before publishing it, and read the result.

The owner asked for this on 2026-12-22: "Add to the backlog: the author need to run the action on a post in draft." This is the later slice (e) that the meta-box story left open ("the review of drafts: the run route, the list and the quota", story 109, Notes).

hitl: the owner checks it on a site with a real draft, as a writer and as a user who may not edit that draft. That check is the person's part.

## Acceptance Criteria

(Written before the design is chosen, so they state the outcome, not the mechanism. Refinement completes them once the options in Notes are chosen.)

1. **A draft's owner starts Review from the editor**
   **Given** a draft post that a user may edit, and that user may run Review
   **When** they open the draft in the post editor and start Review from the PostQuality box
   **Then** the run starts and the box shows the result when it is back, as it does for a published post
2. **A draft's owner starts Review from Post Reviews and reads the result**
   **Given** the same draft
   **When** the user opens Post Reviews
   **Then** the draft can be found there (where and how is decided at refinement), can be run, and its result can be read
3. **A user who may not edit the draft cannot run or read it**
   **Given** a draft written by someone else, and a user who may not edit it (for example an Author, for another author's draft)
   **When** that user tries to run a command on it or to read its reviews
   **Then** the run is refused before anything is sent to n8n, and no title, score or review of that draft is shown to them
4. **A run never publishes**
   **Given** a draft
   **When** any command runs on it, including Rewrite and Insert into Post
   **Then** the post is still a draft afterwards, is not visible to visitors, and its status was not changed by the run
5. **Published posts and schedules do not change**
   **Given** published and pending posts, and a schedule set on a site
   **When** commands and scheduled batches run
   **Then** they behave as today, and a scheduled batch picks the same statuses as today unless the owner decides otherwise
6. **A draft that is not saved yet is handled in plain words**
   **Given** a draft with unsaved changes in the editor
   **When** the writer starts a run
   **Then** the box saves first or says what it will read, as it does for a published post (decided at refinement)
7. **The privacy text says it**
   **Given** the plugin sends an unpublished post's content to the n8n instance
   **When** a user reads the privacy policy and the readme's External services
   **Then** both say that the content of a draft can be sent too, in the same sentences that say what is sent

## Boundaries

- Must not change: what published and pending posts do, in the editor, in Post Reviews, on the Dashboard and in a scheduled batch.
- Must not change: who may run what (the capabilities, the plan gate, the Author quota). A draft does not give anyone a command their role or plan does not allow.
- Must not change: a user who may not edit a post cannot read its content or its reviews (bug 153).
- Must not change: no post is ever published, scheduled or shown to visitors because of a run.
- Privacy: today's policy says what leaves the site when a command runs on a post. See Notes for the sentences. Sending unpublished content may need a line in `docs/policies/privacy.md`, in the site's copy, and in the readme's External services. The privacy change ships with the code that makes it true.
- Out of scope until refinement says otherwise: other post types than `post`; the other commands' own results in the box (slices (a) to (d) of story 109).

## References

- parent: none
- story 109 (the post editor's meta box; its Notes list the later slices, (e) is this one; `_bmad-output/backlog/story-post-editor-meta-box-shows-and-runs-the-review.md`)
- bug 153 (an Author can run agents on other authors' posts; the run route checks `edit_post`; `_bmad-output/backlog/bug-an-author-can-run-agents-on-other-authors-posts.md`)
- story 171 (the first-review picker lists published posts only; `_bmad-output/backlog/story-the-first-review-picker-finds-any-post-and-shows-its-date.md`)
- ADR 0008 (the plugin writes agent output into posts; `docs/adr/0008-plugin-writes-agent-output-into-posts.md`)
- the roles: `memory/freemium-and-roles.md`; ADR 0012 and the Roles tab (story 42)
- the user paths: `docs/user-paths.md`, UV1 (insight to action), B3 "Act on a post"
- the policies: `docs/policies/privacy.md`, `docs/policies/terms.md`; the readme's External services (`postquality/readme.txt`)
- the n8n credentials per build: `memory/n8n-provisioning.md`

## Notes

All facts below were read on 2026-12-22, main at ea8f243. Paths are under `postquality/` unless they start with `src/`, `memory/`, `docs/` or `_bmad-output/`.

### 1. Where a draft appears today: nowhere

- Fact: Post Reviews' list reads `get_all_posts_with_scores()`, whose first clause is `p.post_status IN ('publish', 'pending') AND p.post_type = 'post'` (`includes/class-pqm-db.php` L333). The facet counts use the same two statuses (`count_posts_by_status()`, L467). So does the score trend (L525). `GET /posts` has one status filter, `post_status=publish`, which narrows to published only; any other value means publish and pending (`includes/class-pqm-rest-api.php` L1106; docblock L1056).
- Fact: the Dashboard's Fix next queue is `GET /posts?orderby=priority&per_page=5` (`src/dashboard.js` L37-40), so it draws on the same two statuses. The empty state reads "No published or pending posts yet. Publish a post to start reviewing." (`src/dashboard.js` L204).
- Fact: the setup's first-review picker asks for `post_status: 'publish'` (`src/setup/first-review.js` L42) and keeps only items whose `wp_post_status` is `publish` (L93). Pending and draft posts are out of scope there on purpose (story 171 Notes: "Out of scope: other post types; pending and draft posts in the picker").
- Fact: the older Post Reviews and Dashboard plans say "published and pending" as the listable set (`_bmad-output/initiative-post-quality-manager/epic-ui-rebuild/story-post-reviews-yoast-column-and-pending-marker-plan.md` adds the pending marker). A single line that sets this as an owner decision for `pending` was not found; the first slice was "published or pending" from the start. Not established: who decided to leave drafts out, and why.

### 2. The editor's box and the run route

- Fact: the meta box registers on `add_meta_boxes_post` for any user holding `postquality_view_reviews` (`admin/class-pqm-meta-box.php` L32-46, hook at `postquality.php` L190). Its script loads on `post.php` and `post-new.php` (L59-67). So the box is on a draft and on a new post (an `auto-draft` until first saved). It receives the saved status as `status` (L108).
- Fact: the box offers no action on a draft. `REVIEWABLE = [ 'publish', 'pending' ]` (`src/meta-box/editor.js` L15); when the status is not in it, the box shows "Reviews run on published and pending posts." and no button (`src/meta-box/meta-box.js` L143-181). The block editor's "Save and review" also refuses unless the saved status is reviewable (`editor.js` L50-56).
- Fact: the run route is `POST /trigger-review` (`includes/class-pqm-rest-api.php` L79-85). Its permission callback is `check_can_trigger_post()`: `return self::check_can_trigger() && current_user_can( 'edit_post', (int) $request->get_param( 'post_id' ) );` (L323-325). `check_can_trigger()` is true when the user holds any command capability (L305-316). So an Author can start a run on their own draft and not on another author's.
- Fact: the route then checks the post's status. In the callback: `if ( ! $post || 'post' !== $post->post_type || ! in_array( $post->post_status, [ 'publish', 'pending' ], true ) )` it answers 404 `pqm_invalid_post`, "Post not found. Only published or pending posts can be run." (L783-790). That one condition is what keeps a draft out of the run.
- Fact: before that, the callback checks the command gate (`PostQuality_Features::why_not()`, L730-740 region) and the Author quota (`quota_state()`, `includes/class-pqm-features.php` L239). The quota is per user per month and only for users without `postquality_run_paid_agents` (`is_quota_subject()`, L229). Opening drafts to Authors raises their use of the quota; whether a draft run counts is not decided.
- Fact: the default capabilities are `postquality_view_reviews`, `postquality_run_free_agents`: Administrator, Editor, Author; `postquality_run_paid_agents` and `postquality_manage_agents`: Administrator, Editor; `postquality_manage_settings`: Administrator (`includes/class-pqm-features.php` L31-38). Free commands (review, takeaways, score, apply) need `run_free_agents`; paid ones (rewrite, sources, seo, audit) need `run_paid_agents` and a Pro plan (registry, L110-129).
- Fact: reading reviews, `GET /reviews/<post_id>`, needs `postquality_view_reviews` and `can_read_content()`: the post exists, the user may `read_post`, and `edit_post` when the post has a password (`includes/class-pqm-rest-api.php` L270-290, route at L72-77). WordPress maps `read_post` on the author's own non-public post to `read` and on anyone else's pending post to `edit_post` (core's `map_meta_cap`, recorded in `memory/freemium-and-roles.md`). Not established: what `read_post` maps to on another author's draft (that mapping is core's and was not read here); `GET /posts` lists other authors' pending posts by owner decision (bug 153 plan, Decision 6, 2026-12-07: "other authors' pending posts stay listed in `GET /posts` ... Run and Details are hidden on them"). Whether another author's draft title may be listed the same way is an open question.
- Fact: `GET /post-score` (the slug route) filters `post_status` to `[ 'publish', 'pending' ]` (L468) and, before reading content, calls `can_read_content()` (L488-496).

### 3. What the workflow reads: the payload, not the REST API

- Fact: the plugin sends the post in the webhook body. `postquality_n8n_payload()` carries `title`, `excerpt`, `content` (plain text, first 15,000 characters), `content_html` (first 20,000), `link`, `slug`, `post_type`, `post_rest_url`, the Yoast fields, the voice, context, prompts and model map (`includes/pqm-functions.php` L511-553). It reads the post from the database (`get_post_field`), so a draft's content is in the payload as soon as the run route lets the run start. The same function builds the cron payload.
- Fact: the template's "Parse Input" node copies `title`, `excerpt`, `content`, `content_html` and `post_rest_url` from the body (`templates/n8n-workflow.json` L29). The agent nodes read those fields. The "Build ... Body" nodes stop with "Post not found or empty." when `title` or `content` (`content_html` for Audit and Rewrite) is empty (L101, L305, L373, L441). No node reads `/wp/v2/posts/<id>` to fetch the post. The only call back to the post is the Rewrite's write-back (point 4). The policy says "Your n8n workflow then reads the post through the plugin's REST API" (`docs/policies/privacy.md` L11); that sentence does not match the shipped template. Not for this ticket to fix, but a refinement that touches the privacy text should correct it.
- Per command, for a draft that the run route would let through: Review, Takeaways, Sources, SEO, Audit and Rewrite all read the payload fields, so a draft's content would reach the workflow. Insert into Post is plugin-side and calls no workflow (point 4). Score and Apply: not read in detail; not established.
- Per build: the Free workflow (`templates/n8n-workflow-free.json`) holds the webhook, the Review agent and the Takeaways agent, each with one credential type (`httpHeaderAuth`: the webhook token and the Anthropic key). It has no WordPress credential and no step that calls the site. The Pro workflow adds Sources, SEO, Audit and Rewrite, and one `httpBasicAuth` credential, "WordPress - <site host>", used only by the Rewrite's "Update WP Post (Rewrite)" node (L539). The setup creates that credential with a new Application Password of the administrator who clicks (`memory/n8n-provisioning.md`; readme External services). So on Free, a draft's Review and Takeaways need no WordPress credential. On Pro, only Rewrite does, and it writes; it does not read.
- Not established: the model's reply on text that is clearly unfinished (a short or empty draft). A draft with no title or no content gets "Post not found or empty." from the template; the box should say something plainer.
- Not established: `get_permalink()` on a draft returns a `?p=<id>` link, not the final address, and the report prints it. Not read on a live site.

### 4. Write-back commands on a draft

- Fact: Rewrite is a PATCH of the post's REST address from n8n with the Application Password. Its body is `content`, `excerpt` and `"status": "pending"` (`templates/n8n-workflow.json` L539-556). So a Rewrite on a draft would turn the draft into a pending post. That breaks criterion 4. The template's status line is a gap the build must close, and closing it changes the template, so its version (`POSTQUALITY_WORKFLOW_VERSION`, now 11) and the update path for existing sites (story 187) come into play. A Rewrite on a published post today also sets it to pending (a publish-to-pending change); that is today's behavior and is not changed here.
- Fact: Rewrite overwrites the saved post. It does not know about the editor. WordPress core saves a revision on a REST update; whether the open editor then keeps its older copy and overwrites the rewrite on the next save or autosave is not established here. Story 109 left Rewrite as its own slice, "(c) Rewrite, which needs its own design for unsaved edits" (Notes, Decision 2026-11-09).
- Fact: Insert into Post is `POST /insert-block`, plugin-side, no n8n call and no quota (`includes/class-pqm-rest-api.php` L1250; `includes/class-pqm-blocks.php` L63-95). Its permission is `edit_post` on the post plus the command's gate (L330-345). It does not check the post's status, so it works on a draft through the API today. It uses `wp_update_post()`; the code comment says "status is kept, a revision is saved" (`class-pqm-blocks.php` L88). Story 109 Notes (b) say a server-side insert "would race the writer's unsaved edits" in an open editor.
- Not established: how an autosave of an open draft interacts with a server-side insert. WordPress keeps an autosave as a separate revision for a user; the insert writes the post itself.

### 5. Schedules and the score endpoint

- Fact: a scheduled batch picks posts with `p.post_status = 'publish'` only (`includes/class-pqm-db.php` L590, `get_posts_needing_review()`), and the cron sends a post only if `post_status` is `publish` (`includes/class-pqm-cron.php` L134). Pending posts are not scheduled today, and drafts are not either. Criterion 5 keeps that.
- Fact: `GET /post-score` takes `publish` and `pending` (point 2).

### 6. The roles, and what "author" means

- Fact: the Author role holds `postquality_view_reviews` and `postquality_run_free_agents`, so it can run Review and Takeaways, within a monthly quota (default 20, set by the Admin) (`includes/class-pqm-features.php` L31-38; `memory/freemium-and-roles.md`, Roles and Author quota lines). Contributor holds nothing. The Roles tab (ADR 0012, story 42) lets a site change the mapping.
- Fact: WordPress lets an Author edit their own drafts and not those of others; the run route enforces it with `edit_post` (bug 153).
- Reading 1: "the author" is the WordPress Author role. The story is then: an Author, and others holding the command capabilities, run commands on their own drafts.
- Reading 2: "the author" is the person writing the post, in any role that may edit it (an Editor, an Administrator, an Author). The story is then: whoever edits a draft may run on it.
- Both readings are served by the same rule (`edit_post` on that draft plus the existing gates). They differ in what the owner checks and in quota, because the Author is the quota subject. Open question below.

### 7. Existing tickets and decisions

- Story 109 (done; its Notes): "Decision (owner, 2026-11-09): a run accepts only published and pending posts, as today. On a draft, a new post or any other status, the box says so and offers no action. Reviewing drafts is a later slice (e)." And: "(e) the review of drafts (the run route, the list and the quota)."
- Story 171 (done): the picker's "Out of scope: other post types; pending and draft posts in the picker".
- Bug 153 (done): "Decision (owner, 2026-12-07): other authors' pending posts stay listed in `GET /posts` (OQ6), with title, score and status ... Run and Details are hidden on them."
- No backlog title carries "draft" for this. Titles about "pending", "status", "meta box" and "author" were read: none overlaps beyond the three above.

### Design gaps the build must close (found in points 2 to 4)

1. The run route's status condition (point 2) lets only publish and pending through.
2. The box and the block editor's save-then-run check use the same two statuses (point 2).
3. Every list, count and queue uses the same two statuses (point 1).
4. Rewrite's write-back sets the post to pending (point 4).
5. Insert into Post has no status check and races an open editor (point 4).
6. The quota: whether a draft run counts (point 2).
7. The privacy text and the readme need a line for unpublished content (point 3 and Boundaries).

### Options to weigh at refinement, none chosen

- Where drafts appear:
  - (a) only in the editor's meta box;
  - (b) also in Post Reviews behind a status filter;
  - (c) a separate "Drafts" view in Post Reviews.
- Which statuses: `draft` only; or `draft` plus `future` (scheduled) and `private`; `auto-draft` is never included (a new post nobody has saved).
- Which commands on a draft: Review only; the free commands; every command the plan and role allow; with or without Rewrite and Insert into Post, which write to the post.
- Whether the workflow template changes (for example the Rewrite's status line) and so whether the template version bumps (story 187 is about how a fix reaches existing sites).
- Whether a draft run counts against the Author quota.

### Open questions

- Open question (owner): which reading of "author", the Author role or the person writing (point 6)? Recommended: reading 2, the rule is the same and no role is excluded; confirm.
- Open question (owner): which commands on a draft? Recommended to weigh: Review and Takeaways first, Rewrite and Insert after the write-back questions in point 4 are settled.
- Open question (owner): where do drafts appear (editor only, a filter in Post Reviews, a Drafts view)?
- Open question (owner): do scheduled reviews ever include drafts? Assumed no (criterion 5).
- Open question (owner): is sending unpublished content to n8n and the AI provider acceptable under the policy as written, with a line added, or does it need a visible consent step? It touches what content leaves the site before publication.
- Open question: may another author's draft title appear in Post Reviews for a user who cannot edit it (as pending posts do, bug 153 Decision 6)? Assumed no (criterion 3).
- Open question: what the editor does with the result when the draft changed after the run started (a stale review). Story 109 handles this for published posts; not read again here.

### Assumptions and decisions

- Assumption: `covers: [UV1]`, the insight-to-action loop, as story 109 does. It is the closest id in `docs/user-paths.md` (B3, "Act on a post"). Confirm or correct.
- Assumption: risk medium. It changes which content leaves the site before publication and who may send it. Confirm or correct.
- Assumption: hitl true, for the owner's check on a real draft as a writer and as a user who may not edit it.
- Assumption: a draft means status `draft` of post type `post`. `auto-draft`, `future` and `private` wait for the owner's answer.
- Assumption: no UX document records the draft state of the box or a Drafts view. Refinement decides whether `bmad-ux` runs first, since the ticket is user-facing.
- Decision (2026-12-22): this ticket takes id 191, because tickets 189 and 190 belong to an open PR that is not on main yet; `tickets.py status` on main at ea8f243 shows 188 as the highest.
