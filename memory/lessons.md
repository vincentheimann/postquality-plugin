# Agent Lessons Log

_Updated by the agent after any user correction. Reviewed at the start of each session and loaded into every `bmad-build` run as a persistent fact (`_bmad/custom/bmad-build.toml`). Lived in `tasks/` until 2026-10-01 (ADR 0004)._

---

<!-- The agent appends entries here as the project progresses. Format:

## [YYYY-MM-DD] — Short description of the mistake
**What happened:** ...
**Root cause:** ...
**Rule going forward:** ...

-->

## [2026-10-13] — Deferring a file without checking who else needs it
**What happened:** Story 54's plan left `readme.txt` to story 38 (the WordPress.org listing) and kept CI's `no_plugin_readme` ignore. At the story's HITL step Freemius refused the release zip: its deployment needs `readme.txt` on every upload. The owner's test stopped until a fix and a new release.
**Root cause:** The deferral was decided from the directory's point of view only; the plan never read what the other consumer of the same zip (Freemius) requires from it.
**Rule going forward:** Before deferring an artifact to a later story, list every system that consumes the deliverable it belongs to (directory, Freemius, CI, release workflow) and check each one's requirements in its docs; a requirement of any of them makes the artifact part of the current story.

## [2026-10-12] — Building on a plan's claim about code nobody had read
**What happened:** Story 54's plan (decision D1) stated that the React pages take their command list "from the server", so the Free build would render no paid button. The build ran four slices on that premise. Code review then read `src/kit/copy.js`: `COMMAND_ORDER` hard-codes all six commands, so the Free build would have shown Sources, SEO, Audit and Rewrite buttons that answer 400. The same plan also missed a memory line assigning Freemius's dual-activation pattern to this story.
**Root cause:** The plan's Code Map named the files to change and traced those; the claim about *other* code (the JS it chose not to touch) was asserted, never grepped. Reading memory for the story's own facts stopped at the ticket file.
**Rule going forward:** A plan statement of the form "X already does Y, so this change need not touch it" is a claim to verify with a grep or a read before the checkpoint, and again before building on it; it is listed under the plan's unverified assumptions until then. Before planning a story, grep `memory/` for the story's number and read every line that names it.

## [2026-10-12] — Assuming where the owner tested
**What happened:** After story 55 the owner said "no bugs found"; the agent called it "your Local pass" and offered to record it as such in the plan, memory and user paths. The owner had tested online on production (risk assumed), not on Local.
**Root cause:** Taking the plan's "Manual checks — On Local" line as the place the test happened, instead of what the owner said.
**Rule going forward:** Record a manual test with the environment the owner names. When they don't name it, ask before writing it into a plan, memory or `docs/user-paths.md`.

## [2026-10-08] — Reporting CI green from workflow runs instead of the PR's checks
**What happened:** Story 4.4 made Plugin Check non-blocking with `continue-on-error: true` on the job. The agent read `gh run list`, saw every workflow run conclude `success`, and told the owner PR #77 was all green. The owner saw both Plugin Check checks failing on the PR.
**Root cause:** A job-level `continue-on-error` only stops the workflow run from failing; the job's check run still concludes `failure`, and that is what the PR shows. The agent checked a different layer from the one the owner looks at.
**Rule going forward:** Report a PR's CI state from `gh pr checks <n> --repo …` (the check runs the owner sees), never from workflow-run conclusions alone. To make a CI finding non-blocking, put `continue-on-error` on the step that reports it, not on the job.

## [2026-10-08] — Proposing a repo-settings change before verifying it
**What happened:** To stop release-please counting each merged PR twice, the agent recommended a GitHub setting ("Default message") that was already the cause. It then asked to PATCH the repo's merge-commit settings to a combination the UI does not offer and the API docs neither allow nor forbid, without having read how release-please parses commits. The owner asked whether it had thought the command through. Reading release-please's source confirmed the mechanism, and showed that an option already enabled (rebase merging) solved the problem without any experiment.
**Root cause:** Answering from a remembered mental model of GitHub and release-please instead of checking the current setting and the tool's source. Also narrowing the options to the two first framed (squash or merge commit) instead of listing every merge method the repo already allows.
**Rule going forward:** Before proposing a change to an external system's settings (GitHub repo, Actions, n8n, hosting), read the current value through its API, confirm the mechanism in the tool's docs or source, and list every option that is already available. Never ask to apply a setting combination the documentation does not state as valid; say it is unverified and offer the documented alternative first.

## [2026-10-07] — Treating presets as text fillers instead of as the setting
**What happened:** Story 26 built the AI Prompts & Context presets twice as mechanics around an always-visible textarea — first "fill, then Undo", then "fill when empty, otherwise offer Replace / Keep". The owner rejected both: a user picking a profile should not have to reason about text boxes, drafts or undo. The model they want is progressive disclosure — the radio *is* the setting, a selected preset shows its text read-only and muted, and the textarea appears only under Custom.
**Root cause:** Optimizing the overwrite problem inside the existing control layout instead of asking which control layout removes the problem. Also over-reading the 2026-07-23 rule ("every preset stays editable") as "presets must fill an editable field".
**Rule going forward:** For preset-driven settings here: a preset is a choice, not a fill — resolved from code when used, shown read-only when selected; **Custom is the one editable path and stays visible**, starting from the stored custom text, never pre-filled. The 2026-07-23 rule is replaced by this one; its spirit — never remove the Custom escape hatch — stays. When a UX fix needs an undo, an offer or a confirmation, first ask whether a different control removes the action that needs them.

## [2026-10-07] — Naming a feature after the requester's context instead of the persona
**What happened:** Story 26 renamed the site-wide voice field "Corporate Standards" because the owner described the need as a corporate company. The owner corrected it: the plugin also serves solo bloggers and small teams (startups), for whom "Corporate" says the field is not for them. Renamed to "Editorial Standards" before commit.
**Root cause:** Taking the framing of one request ("as a corporate company…") as the product's audience, without checking the persona in `docs/user-paths.md` (solo professional blogger, any niche).
**Rule going forward:** Name features, labels and copy for the whole persona in `docs/user-paths.md`, never for the context of the person asking. When a request names an audience narrower than the persona, check whether the name and copy still read right for a solo blogger before writing them.

## [2026-10-05] — Recommending `window.confirm()` over a WordPress `Modal`
**What happened:** The story 5.5 plan offered the bulk confirmation as native `window.confirm()` or a `@wordpress/components` `Modal`, and recommended the native one because the minimal-code ladder's rung 4 lists the browser next to WordPress core. The owner chose `Modal` and said they prefer WordPress components by default.
**Root cause:** Reading rung 4 as "the browser is the cheaper of two equals". The React pages exist to render from one WordPress component source (ADR 0005), so a browser-native dialog is an off-system exception there, not the minimal option.
**Rule going forward:** In the React admin pages, dialogs, confirmations and similar UI use `@wordpress/components` by default. Offer a browser native only with a named reason, and ask first. The durable fact lives in `memory/admin-ui-rebuild.md`.

## [2026-10-05] — `intval` as a REST sanitize_callback fatals every request using the arg
**What happened:** A story 5.3 review patch swapped `absint` for `'intval'` on the `min_score`/`max_score` args of `GET /posts`. WP calls every `sanitize_callback` as `(value, request, param)`; PHP 8 internals with fixed arity throw `ArgumentCountError` on the third argument, so any score-band request returned 500 ("Could not load your posts"). The owner found it on the real site; the harnesses were green because they call route callbacks directly, bypassing WP's arg sanitizing.
**Root cause:** Treating a PHP internal like a WP userland helper (WP functions such as `absint`/`sanitize_key` silently ignore extra args; internals do not), and trusting harness coverage for a code path the harness never exercises.
**Rule going forward:** Never put a PHP internal (`intval`, `trim`, `strtolower`…) in a REST `sanitize_callback` — use a WP helper, a closure, or omit it and let the `type` schema sanitize. `rest-posts-harness.php` now calls every registered arg's `sanitize_callback` with WP's three arguments; keep stubs at WP's real arity so that check stays honest.

## [2026-07-24] — Dismissing ADR/skill as vehicles because the practice "didn't exist yet"
**What happened:** When placing the user-paths doc, the agent reasoned "the repo has no ADR practice, skills are workflows" and wired references only into AGENTS.md + memory. The user corrected: ADRs, skills, and living memory are practices that *should* be applied in this repo — the absence of a practice was the gap to fix, not a constraint to design around.
**Root cause:** Treating the current state of the workspace as fixed. The agentic workspace is itself a product the user actively invests in; "we don't do X here" is an invitation to propose adopting X, not a reason to route around it.
**Rule going forward:** When a decision reveals a missing practice (decision records, telemetry, a recurring workflow without a skill), surface it as an adoption proposal instead of silently choosing the existing structure. For knowledge placement use the triad: ADR = why, memory = what is true now, skill = recurring how.

## [2026-07-23] — Removing a user-facing "Custom" option during a UX redesign
**What happened:** A settings-UX plan proposed replacing the Blog Profile radios (which include "Custom") with preset-only one-shot buttons, dropping the explicit Custom option. The user rejected it: presets are useful, but the custom possibility is *more* important than the presets.
**Root cause:** Optimizing for control-model purity (action vs. state) over the user's actual priority — full ownership of the AI prompt inputs. Presets are onboarding aids; custom input is the product.
**Rule going forward:** In any preset-driven UI here, every preset must remain fully editable AND an explicit "Custom" path must stay visible. Never remove an escape hatch to simplify a control; simplify around it. *(Replaced 2026-10-07, see the entry above: presets are read-only choices, Custom is the one editable path — the escape hatch stays.)*

## [2026-07-23] — confirm() dialog on a pre-fill that only takes effect on Save
**What happened:** The profile/voice preset pre-fill asked "Apply this profile?" via confirm() before overwriting the textareas. The user flagged it as too intrusive: the settings form is not persisted until Save, so the overwrite is reversible by simply not saving.
**Root cause:** Treating an in-form field fill like a destructive action. Confirmation dialogs are for irreversible operations; a pre-fill inside an unsaved form is not one.
**Rule going forward:** Never gate in-form, not-yet-persisted changes behind confirm(). Reserve confirmation for actions with immediate side effects (AJAX writes, deletions, resets that persist). The Save button is the real commit point.

## [2026-03-27] — Hardcoding niche dimensions in AI Prompts
**What happened:** We initially hardcoded "Neuroscience" and "Marketing" as scoring dimensions in the n8n AI workflow, making the plugin highly specific to one niche. We had to do a massive refactoring to replace them with universally applicable pillars.
**Root cause:** Overfitting the prompt to the specific use-case of the current website instead of thinking about the plugin as a distributable, agnostic WordPress tool.
**Rule going forward:** Always build AI prompts and data schemas using universally accepted content pillars (Structure, Readability, Engagement, Credibility). Any niche-specific grading should be handled dynamically via user settings (like the Brand Voice preset), not hardcoded in the core prompts.

## [2026-10-08] — Enumerating an out-of-scope project's files in a walkthrough
**What happened:** The entry 4.9 walkthrough narrative listed every file name of the deleted `_archives/turbo-drill/` folder as part of the "Archive removal" block. The owner stopped it: that project is out of scope, and only its removal belongs to this one.
**Root cause:** Treating "what the commit touched" as "what the reviewer needs to see". The ticket asked for the folder to go; its contents were never this project's material, so naming them gives the reviewer nothing and pulls a foreign project into this repo's records.
**Rule going forward:** When a change removes or quarantines material that belongs to another project, the records of this project (plans, narratives, memory, PR text) name the folder and the count, never its files or contents. Stay scoped to this project's artifacts in every write-up.

## [2026-10-12] — Advising from a stale plan file
**What happened:** Asked about the domain, the agent read story 45's plan file (status built, "DNS records to add for GitHub Pages") and guided the owner through adding them. The ticket Notes, ADR 0013 and `docs/distribution.md` had been updated on 2026-10-09 with the opposite decision (Netlify, records not added). The owner then kept GitHub Pages anyway, so no harm, but the advice contradicted the recorded decision.
**Root cause:** The plan file records what was built, not the latest decision; decisions land in the ticket Notes, the ADR and the data sheet, and the plan is not rewritten when they change.
**Rule going forward:** Before advising on anything a ticket covers, read the ticket's Notes and the decision documents it references (ADR, `docs/distribution.md`), and `git log` the ticket for changes after the plan; the plan file alone is not the current state.

## [2026-10-14] — Reaching for another project's host because it was the one on the machine
**What happened:** Asked to run entry 6.2's manual check "on the site over SSH", the agent found a single SSH host in the owner's config and inspected it (read-only) before confirming it was this project's site. It was a staging site of another project the owner runs, with none of this plugin on it. The owner stopped it: that project's hosts are never to be touched without their authorization; this project's only site is the owner's own site named in the project records.
**Root cause:** Treating a credential present on the machine as a credential for the task at hand. The owner's PC carries several projects' access; the project's own records (the plans' Verification sections, the agent-local test-instance note) say which site is this project's, and that site's access lives only in the session that was given it.
**Rule going forward:** Before any command against a remote host, match the host to this project's records; a host or key that the records do not name belongs to another project and is off limits, reads included, until the owner says otherwise. When this project's access is missing, ask for it instead of using what is there. Owner domains stay out of repo artifacts either way.

## [2026-10-16] — Writing an external system's behaviour into code comments instead of memory
**What happened:** Entry 6.7 wrote "n8n 2.x runs `activeVersion`; a save changes only the draft" into a comment of `class-pqm-n8n.php`; entry 6.9, two days later, wrote "n8n republishes a PUT workflow by itself" into another. Both sessions were right about what they had seen (the editor's save, the API's PUT), neither read the other, and the retrospective's adversarial lens flagged them as contradicting assumptions. The 6.12 walk settled it (PUT republishes).
**Root cause:** A fact about an external system (n8n, Freemius, WordPress core) was recorded where only one session reads it. Code comments carry the local why; the knowledge triad puts "what is true now" in `memory/`.
**Rule going forward:** An observed behaviour of an external system goes into `memory/` once, dated and with the version it was seen on (the `n8n-provisioning.md` findings lines are the form); a code comment that depends on it names the memory file instead of restating the fact. Before writing such a comment, grep `memory/` for the system's name.

## [2026-10-14] — Mimicking a third party's rewrite observed once, on a different path
**What happened:** Story 54's diff of 3.5.1 found Freemius adding `freemius` to the readme Contributors; the stripper copied that rewrite and the release check compared the readme byte for byte. 3.5.1 had been uploaded through the Freemius dashboard; 3.7.0 went through the API (story 58) and Freemius left the line alone, so the 3.7.0 release run failed on a cosmetic line. The agent also first reported that run as having happened without reading its result.
**Root cause:** One observation of a vendor's cosmetic edit, made through a different entry point than production, was treated as a contract. And `diff -rq` reported "differ" without the line, so the cause needed the owner's download.
**Rule going forward:** Mimic a third party's rewrite only when it carries meaning; tolerate cosmetic ones in the comparison instead. Compare with an output that names the differing lines. Read a run's conclusion (`gh run list`) before saying a step ran.

## [2026-10-19] — Appending to a record with a string replace that matched nothing
**What happened:** Story 67's plan was first written without the template's Implementation Notes, Plan Change Log and Review Triage Log sections. Every later append targeted those headings with a string replace, matched nothing, wrote the file back unchanged and reported success; the plan merged in PR #150 without its build notes or its review log, noticed only when a later append was grepped for.
**Root cause:** The write was judged by the script finishing, not by the file changing. A replace on a missing anchor is a silent no-op.
**Rule going forward:** After any programmatic edit to a record (plan, ticket, memory), confirm the change landed before moving on: `git status --short` shows the file, or a grep finds the new text; a replace asserts its anchor exists. Fill the whole template at the first write, empty sections included, so later appends have their anchors.

## [2026-10-22] — Recommending a slice without saying what the visitor will see
**What happened:** At story 57's refinement the agent recommended "a hygiene slice now" (story 85) and deferred content, visuals and conversion. The owner accepted; when the preview screenshots came, the site looked like the old one, the logo (story 51) was on no page, and the large UX pass the owner had set as lane 2's goal on 2026-10-21 had not started. The owner asked where it was.
**Root cause:** The option was described by what it fixes (dead links, policies, favicon), not by what a visitor would see after it, and not against the goal the owner had stated for the lane. A logo with no decided placement (`docs/brand.md`: lockup "not decided yet") had no ticket to place it.
**Rule going forward:** When proposing a slice of a user-facing goal, say in one line what the user or visitor will see after it ships and what still will not change, and check it against the goal the owner set for the lane (`priorities-*` memory). An asset that exists but is shown nowhere is a gap to name, not a detail to leave to a later story.

## [2026-10-24] — Rewriting source files from a shell heredoc on Windows
**What happened:** Bug 59's first edits went through Python's `pathlib.Path.write_text()` from a shell heredoc. On Windows that writes CRLF, so four render-matrix rows that compare PHP source text failed while having nothing to do with the change, and the first reading blamed the change. The same heredocs also lost one level of backslashes on the way to Python, so the escapes meant for a newline and a carriage return became real control characters inside this lessons entry and inside a harness `echo` line. The review caught both.
**Root cause:** Python's text mode translates newlines to the platform's separator on write, while the repository's files are LF; and a command string passed through the shell tool does not keep backslash escapes intact.
**Rule going forward:** Edit repository files with the Edit tool, which takes text literally. When a script must write a file, use `read_bytes()` / `write_bytes()` and keep backslash escapes out of the script text. When a harness fails in rows an edit cannot reach, count line endings in the touched files with Python's byte count before reading the failures; a shell `grep -c` for a carriage return inside a command substitution can count every line instead.

## [2026-10-24] — Committing a screenshot taken on the owner's production site
**What happened:** The portfolio's hero image `assets/portfolio/dashboard.png` (committed 2026-10-16 in `7d91589`, carried by the portfolio PDF) was captured on the owner's production site: the admin bar showed the site's title and the Fix-next queue the owner's post titles. Story 66's first pass searched the records for the owner's domain only, so it missed the image and a memory `description:` that spelled the site's title with a hyphen; the review found both by looking at the image and by searching the title with an optional separator.
**Root cause:** The owner's rule (records name the owner's site, hosts and accounts only generically) was applied as a text search for one domain pattern. A site is also named by its title, in any spelling, and by what a screenshot shows; a text search reads no pixels.
**Rule going forward:** Captures committed to the repository (portfolio, docs, tickets, store assets) come from the showcase site (the owner's Local demo site "Post Quality Showcase", sample posts), never from the owner's production site or its Local copy. (Since 2026-12-23 the portfolio itself lives in the private workspace, no longer in this repository; the rule holds for every capture that stays.) Look at every image before committing it for a site title, post titles, user names and URLs. A hygiene search covers the site's title with and without a separator as well as the domain; the pattern stays in the agent's private notes, never in a repository file.

## [2026-10-26] — Confirming a leak at the function that sends, without the path that reaches it
**What happened:** Bug 90's review pass 2 reported that a site which had shared usage data, answered the deactivation form and then opted out of Freemius "Communication" would send the administrator's name and email at deletion. Triage verified it by reading the SDK functions that send (`sync_install()`, `send_install_update()`), which put those fields with no tracking check, graded it real, and the owner chose a fix and new privacy wording for it (loop 2). Pass 3 read the path from its entry point, `_uninstall_plugin_hook()` (SDK 2.13.5 L9866–9876), whose guard keeps that site's state from sending them: the leak did not exist, and loop 3 amended the owner's wording again.
**Root cause:** The verification started at the sending function and checked its body, not whether the claimed state reaches it. The guards upstream, which step 4's triage asks to follow, were never read.
**Rule going forward:** Before grading a finding that claims data leaves, or a state changes, under a given condition, trace the call path from its entry point (the hook, route or cron that starts it) to the send, and write each guard on the path with its line into the triage evidence. A finding read only at the sending function stays `maybe-false` until then, above all when its verdict goes to the owner as a decision.

## [2026-11-03] — Printing a diff of a file that holds secrets
**What happened:** Closing story 98's production walk, the agent wanted to show that `wp-config.php` differed from its backup only in the debug lines. It printed `diff backup live`, masking one constant with `sed`. WP-CLI's `config set` had changed the file's line endings, so `diff` printed every line of both files: the database credentials and the keys and salts reached the session transcript. Nothing reached the repository. The owner was told at once and accepted the risk.
**Root cause:** The redaction assumed `diff` would print only the lines that changed, and masked one known line, instead of never letting the file's content reach the output.
**Rule going forward:** Never print the content of a file that holds secrets (`wp-config.php`, `.env`, key files, a `.secrets/` file, a database dump), not even through `diff`, `grep` or `head`. Compare with `cmp` or a hash. When the changed constants must be named, print only their names (for example, PHP that reads both files and lists the keys whose values differ). A masking `sed` is not a safeguard.

## [2026-11-11] — Forcing every cron event on a site kept at an old WordPress
**What happened:** In story 38's Free walk, `wp cron event run --all` on the clean WordPress 6.6 site ran core's `wp_maybe_auto_update`. New installs have major auto-updates on, so WordPress upgraded itself to 7.1.4 (files and database) mid-walk. One criterion ran on the wrong version, and the walk's restore brought back only the database; the core files had to be put back by hand.
**Root cause:** "One WP-Cron run" was treated as harmless, without reading what the site's own scheduled events do. A site pinned to an old version for a test is not protected by default.
**Rule going forward:** A site kept at a WordPress version for a test carries `AUTOMATIC_UPDATER_DISABLED` in `wp-config.php` before any walk. Run only the cron events a check names (`wp cron event run <hook>`), never `--all` on a pinned site. Check `wp core version` at the start and the end of every walk.

## [2026-11-05] — Writing a walk prompt's expected results from memory of the plan
**What happened:** For story 106's showcase walk, the agent wrote a prompt for the owner's Claude in Chrome with an expected result per step. Step 3 expected the dialog to stay open on its Set up by hand step after "Set up by hand instead"; the dialog closed, as EXPERIENCE.md L79 and the code (`onByHand` → `close( BY_HAND_ID )`) have said since story 67. The walk stopped on a false failure and the owner ran it twice.
**Root cause:** The expected results came from the agent's picture of the flow, not from the spec row and the handler each step exercises.
**Rule going forward:** Before handing a walk prompt to anyone, check each step's expected result against the EXPERIENCE.md row and the handler that step runs; when a step reaches a path the story did not change, quote its existing behaviour. A walker's "fail" is triaged against the spec before it is called a bug.

## [2026-11-17] — Pushing walk results that named private Freemius ids, and a license prompt that stopped too late
**What happened:** Story 38's Pro walk merged its stage results into the plan with the frame label "licensed (sandbox <license id>)" and wrote the license, the owner's other license and the subscription ids into the Implementation Notes. The commit was pushed to the public repository before any search for them; the purchase record says those ids stay in the agent's private notes for chore 81. A follow-up commit removed them, but the first one stays on the branch. Earlier the same day, the Chrome prompt for the activation stopped "at the key field" after clicking into it, and a saved key plus Enter activated the owner's earlier lifetime license instead of the sandbox one; the license had to be swapped.
**Root cause:** Values from the agent's private notes were used as labels in a record without the hygiene search that commits of walk records need, and the search ran only after the push. The prompt guarded the click on the button, not the field's own submit.
**Rule going forward:** Before committing walk results, search the diff for every id in the private notes (license, user, subscription, purchase) and for emails and keys, and refer to them generically ("the sandbox license"). A prompt that leaves a key field to the owner says: do not click into the field, the owner types the key and presses nothing until the agent confirms which license is meant; after activation, read the license id from the site before anything else.

## [2026-11-19] — Briefing agents to pre-measure what the owner judges by eye
**What happened:** For story 38's E looks, the setup agents were briefed to measure every width and user in headless Edge before the owner's own Chrome look, which decides those rows anyway. The owner said: "Mind about KISS principles, don't put too much effort on low valuable tasks; stay also in the BMad method build process."
**Root cause:** Thoroughness was applied to every row alike, without weighing what each row's verdict rests on: an owner-judged look is decided by the owner's eye, so an agent's measurements of the same screens duplicate it.
**Rule going forward:** For owner-judged rows, an agent builds the state and makes at most one sanity load; the owner gets one combined Chrome prompt per sitting, and the coordinator checks its facts. Measure only where the owner's look cannot reach (a width the browser cannot show). Note each finding in one line for the `bmad-ticket` batch; analyse or fix it only inside a ticket.

## [2026-11-24] — Reading a third party's gate only at the part the story was about
**What happened:** On 2026-11-24 WordPress.org's "Add your plugin" form refused the v4.0.7 Free zip: "Error: Your plugin and author URIs are the same." Story 45 had set both headers to https://postquality.com. Story 95 had read the form's Plugin Check scan in WordPress.org's source (`jobs/class-plugin-scan.php`), and story 38's pass list ran that exact scan. The upload handler (`shortcodes/class-upload-handler.php`) was cited too (story 38's F1, bug 125), but only at `check_plugin()`, the scan's part, never from `process_upload()`, where the header checks run first. Story 38's practices audit even noted that the Author URI equals the Plugin URI (row 28) and graded the row against the handbook's text only. The submission waits on 4.0.8 (bug 151).
**Root cause:** The gate was read only at the part the story was about (the scan, `check_plugin()`), not from its entry point (`process_upload()`), so the checks that run before that part were never listed.
**Rule going forward:** Before submitting to a third party's gate (an upload form, a review queue, a store's checks), read it from its entry point (the function the form's post runs, here `process_upload()`) to its last check, and list every check with its result on our build in the story's records before submitting. A check that cannot be read from outside is named as such.

## [2026-11-27] — Opening another project's tracker to file an idea that came from it
**What happened:** The owner pasted an item written for another project and asked to add it to the backlog. The pasted text cited that project's ticket keys, so the agent opened that project's tracker, read two of its tickets and asked which backlog was meant, with options to edit there. The owner: "you are another project not related to Jira; don't go out of your scope." The idea was to be taken and adapted for this project.
**Root cause:** A key in pasted text was read as a pointer to follow, instead of as part of material from elsewhere. "The backlog" in this workspace was `_bmad-output/backlog/` (changed 2026-12-23: it is now the project's own Jira space `PQM`).
**Rule going forward:** "The backlog" means this project's own Jira space `PQM` (since 2026-12-23; before it, this repository's ticket tree, and `_bmad-output/backlog/` now keeps only the closed tickets and the map from old ids to keys). Text pasted from another project is source material: adapt it to the plugin (niche-agnostic, no names, keys or figures from the other project) and file it with `bmad-ticket`. Never read or write another project's tracker, wiki or site from here unless the owner asks for it by name.

## [2026-12-09] — A `fix:` commit for review patches that shipped nothing opened a release PR
**What happened:** The coordinating session briefed story 131's implementer to commit the review patches (docs, the release workflow's comment, a harness check) as `fix(release): story 131's review patches`. When PR #84 merged, release-please opened release PR #86 "release 4.0.10" during the review freeze, listing those patches under Bug Fixes. Nothing in `postquality/` had changed. The owner closed #86, and a `BEGIN_COMMIT_OVERRIDE` block in #84's description makes release-please read those commits as `ci(release): …`.
**Root cause:** The commit type was chosen for the review step ("patches"), not for what the change does to the shipped plugin; release-please releases on every `feat:` or `fix:` reaching `main`.
**Rule going forward:** Pick a commit's type from its effect on the shipped plugin. Workflow, harness, docs and records changes are `ci:`, `test:`, `docs:` or `chore:`, and so are their review patches; `fix:` and `feat:` only when code under `postquality/` changes for users. A brief that names a commit message names its type by this rule. If a wrong type reaches `main`, put a `BEGIN_COMMIT_OVERRIDE` block in the merged PR's description and close the release PR.

## [2026-12-10] — Two merges seconds apart opened a second release PR
**What happened:** With release PR #99 ready, the coordinating session told the owner to merge the tickets PR #109 "afterwards, whenever you like". The owner merged #109, then #99 15 seconds later. #109's Release run read the old manifest while #99 merged, and release-please opened #110, a duplicate "release 4.1.0" labelled `autorelease: pending`. 4.1.0 itself released normally; the owner removed the label and closed #110.
**Root cause:** Each push to `main` runs release-please; two runs that overlap the release PR's merge read different states of the repository.
**Rule going forward:** When the go for a release PR is given, name the order: the release PR merges alone, nothing else merges until its Release run's `Release PR` job is done, and anything merged before it has its own `Release PR` job done first. A second release PR appearing right after a release is closed unmerged, its `autorelease: pending` label removed first.

## [2026-12-23] — The readme's size was taken from a Jira item
**What happened:** PQM-59 said `postquality/readme.txt` was at 9,632 bytes; the file was at 10,233, 7 under the 10,240-byte limit of `tests/harness/release-header-harness.php`. Earlier the same day PQM-46's one new sentence met the wording change of PQM-13 to 15 and put the file over the limit twice before a trim fitted.
**Root cause:** A byte count written into an item is true only for the commit it was read at; several branches added to the readme in one day.
**Rule going forward:** Before adding text to `readme.txt`, read its size from the file on the current `main` (`wc -c`), and again after joining with `main`. Room is made by shortening other sentences without dropping a fact, each one shown before and after in the pull request.

## [2026-12-23] — An HTML change was checked by its changed lines only
**What happened:** The session's final check of a website page change read the added and removed lines only; the count of opening and closing tags was not made and had to be done afterwards.
**Root cause:** A diff shows lines, not structure: a closing tag removed or kept one level off reads as correct line by line.
**Rule going forward:** When checking an HTML or JSX change, count the opening and closing tags of the changed block in the resulting file, not only in the diff.

## [2026-12-23] — `git stash` in a clone shared by several agents
**What happened:** An agent used `git stash` and `git stash pop` while other agents worked in worktrees of the same clone. Its own entry came back, and one older entry of another branch was found in the list.
**Root cause:** The stash is one list for the clone and all its worktrees: a pop can take another agent's work.
**Rule going forward:** Never `git stash` in this clone, reading the list included. Set work aside with a commit on the branch.

## [2026-12-23] — An item named a test script that does not call its route
**What happened:** A refined item named an existing harness as the proof for a route; the harness did not exercise that route, and the build found it only when the proof was needed.
**Root cause:** Refinement took the harness's name as its coverage without opening it.
**Rule going forward:** When refinement names a harness or a test as the proof of an acceptance criterion, open it and confirm it calls the route or function meant; otherwise the criterion says "a new harness".

## [2026-12-23] — A new kind of row in a shared table was guarded by a source count
**What happened:** The Categories pass stores proposal rows (command `categories`, score 0) and a marker row (post id 0) in the reviews table. The main risk was a row leaking into an average, a "latest review" or a worst-first list. The harness only counted `command = 'review'` in the source of `class-pqm-db.php`. The review added rows to `tests/harness/categories-harness.php` that run each reader and assert every statement it sends names `review`, and showed they catch a leak by breaking one reader on purpose.
**Root cause:** Counting a condition in the source proves it is written somewhere, not that every reader applies it.
**Rule going forward:** When a new kind of row enters a table other features read, add a test that runs every reader of that table and asserts none returns the new rows. Prove the test by breaking one reader on purpose and seeing it fail.

## [2026-12-23] — A number from outside reached a typed function unbounded
**What happened:** A forged `workflow_revision` of the smallest integer, in a ping reply or in a token-checked result callback, ended in a fatal TypeError: `absint()` of that value returns a float, and the `int` parameter of `postquality_record_workflow_version()` refuses it. On the callback the review was lost, because the recording runs before the save. The fix is `postquality_workflow_revision_of()` in `postquality/includes/pqm-functions.php`. The same weakness remains for `workflow_version` (`absint()` at `class-pqm-rest-api.php`, not fixed yet, to be filed).
**Root cause:** `absint()` was taken as a bound; it only removes the sign, and for the smallest integer it returns a float.
**Rule going forward:** A number that arrives from outside (a request, a callback, a stored option) goes through one helper that returns a bounded whole number before any typed function sees it. When one such field is fixed, grep the siblings that arrive the same way.

## [2026-12-23] — A new Settings tab changed what other test scripts expect
**What happened:** The Danger Zone tab (PQM-16) needed changes in `tests/harness/render-matrix-harness.php` (the tab panels, and the check that counts the uses of `self::app_built()`) and in `tests/harness/free-build-harness.php`. A change to what `uninstall()` removes must update `tests/harness/danger-zone-harness.php`, which checks that exact list. Sibling fact: `tests/harness/reprint-comments-harness.php` allows exactly one `phpcs:disable` in the activator (and one `phpcs:enable`), so a second need uses `phpcs:ignore` on its own line.
**Root cause:** These scripts check the shape of the source (counts, lists, tab names), so they fail on any addition that is correct but new.
**Rule going forward:** Before building a Settings tab, a use of `app_built()` or a change to `uninstall()`, grep `tests/harness/` for the thing being changed and update those scripts in the same change.

## [2026-12-23] — A worktree's `node_modules` junction made with `mklink` in the Bash tool
**What happened:** Two build agents ran `cmd /c mklink /J` from the Bash tool, chained with other commands; it hung or failed without a word.
**Root cause:** On this Windows setup the Bash tool's quoting and chaining do not reach `cmd` reliably.
**Rule going forward:** Make the junction with PowerShell, `New-Item -ItemType Junction`, alone in its call, and check that the link exists before running anything that needs it.

## [2026-12-23] — A query's selection was about to change without a look at the rows that test its edges
**What happened:** PQM-77 taught scheduled reviews to skip unchanged posts. The harness row "a failed Review is picked again" depended on the old selection and would have broken silently.
**Root cause:** The change was designed from the happy path; the retry and edge rows live in the harnesses, not in the query's own code.
**Rule going forward:** Before changing which rows a query selects, grep `tests/harness/` for its retry and edge rows (failed, empty, equal timestamps) and decide for each what the new selection does.

## [2026-12-23] — A fix that stopped a routine from running also stopped its repair
**What happened:** PQM-76's first fix stopped re-timing the schedule on every Settings save. That also dropped the repair of a site whose setting and schedule had drifted apart (reviews off, yet an event still sending paid batches). The review by a second model found it.
**Root cause:** The routine did two jobs, and only the first was named when it was cut back.
**Rule going forward:** Before stopping a routine from running on every save or request, list what else it repaired as a side effect, and keep each repair behind its own condition.

## [2026-12-23] — A script deleted its inputs after a write that had failed
**What happened:** The first release-notes join script (PQM-68) deleted the notes after its output write failed, and exited 0. Its argument check used `^…$`, which accepts a trailing line break. The review found both.
**Root cause:** The output's existence was assumed, not proved, before the inputs went; and `$` matches before a final newline.
**Rule going forward:** A script that deletes its inputs first reads its output back from disk and compares it, and exits non-zero otherwise. Check an argument with `\A…\z`, never `^…$`.

## [2026-12-23] — Animating `display` in CSS keyframes, for a fallback that must show content
**What happened:** A fallback meant to show content when a script fails animated `display` in keyframes. Firefox, which WordPress supports, does not animate it, so the content stayed hidden (PQM-80, found by the review).
**Root cause:** `display` is not an animatable property in every supported browser.
**Rule going forward:** Content must be visible by default, or shown by a few lines of inline script when the main script fails. Never rely on a keyframe that changes `display`; test a no-JavaScript fallback in Firefox too.

## [2026-12-23] — A value printed into an inline script, decoded and unhardened
**What happened:** PQM-82 printed a post title into an inline script from the raw value. A confirmation showed `&amp;`, and a title holding `</script>` would have closed the script (found by the review).
**Root cause:** The title came out of storage HTML-encoded, and was echoed without a JSON encoder that guards the tags.
**Rule going forward:** A value printed into an inline script is decoded first (`html_entity_decode`) and encoded with `wp_json_encode( $v, JSON_HEX_TAG | JSON_HEX_AMP )`; add a test row with `&` and `</script>` in it.

## [2026-12-23] — A length limit raised without the model's writing speed
**What happened:** The spike on long posts (PQM-91) had to size the workflow's node timeout for a longer answer, and neither the provider nor n8n publishes how fast the model writes.
**Root cause:** The timeout depends on tokens per second, a number nobody states; it is easy to guess it instead.
**Rule going forward:** Before raising a limit on what a model writes, read the writing speed from the runs n8n already stores (output tokens over run time), then set the node timeout from that figure with a margin.
