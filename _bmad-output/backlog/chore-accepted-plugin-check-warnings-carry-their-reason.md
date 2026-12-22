---
id: 188
type: story
title: "Accepted Plugin Check warnings carry their reason at the line"
parent: none
covers: []
after: []
assignee: ""
refined: true
hitl: false
risk: low
---

# Accepted Plugin Check warnings carry their reason at the line

## Description

The release's Plugin Check scan of the Free build reports 0 errors and 22 warnings, and the owner has accepted every one: 21 direct-database findings (`WordPress.DB.DirectDatabaseQuery.DirectQuery` and `.NoCaching`) on the plugin's own reviews table, and 1 `PluginCheck.CodeAnalysis.AIProvider.DirectIntegration` on the one-time Anthropic key check. Today the reason sits only in a plan file and in a memory note, never at the code, so the scan's warning list never shrinks and a new finding hides among the 22. This chore puts each accepted finding's reason on its line as a `phpcs:ignore <sniff> -- <reason>` comment, the style the file already uses for other sniffs, so the warning list shows only new findings and a reviewer reads the reason where the code is. No query and no behaviour changes.

## Acceptance Criteria

1. **The accepted warnings are gone from the scan**
   **Given** the Free build of this change
   **When** Plugin Check scans it with the settings CI's Free build job uses
   **Then** it reports 0 errors and 0 warnings, with no `DirectQuery`, no `NoCaching` and no `AIProvider.DirectIntegration` finding

2. **Every added sniff is named in full and has a reason**
   **Given** the `phpcs:ignore` comments this change adds or edits
   **When** they are read
   **Then** each names every sniff it adds by full code (sniff names already in a comment stay as they are), and gives a reason after ` -- `; none is bare, none is a `phpcs:disable`, none is file-level or block-level

3. **One reason wording per kind**
   **Given** the 10 reads, the 1 write and the key check
   **When** their comments are compared
   **Then** every read's reason ends with the same read sentence, the write and the key check each carry their own sentence, and a statement that already had an ignore keeps its old sniffs first in the same comment, with its old reason's words unchanged

4. **Each comment sits where the scan and the re-print both honour it**
   **Given** each flagged statement
   **When** the source is read
   **Then** its comment is alone on the line directly above the statement's first line, never trailing code and never inside an argument list, before a ternary branch, a concatenation operand or an array item

5. **Nothing but comments changes**
   **Given** the diff against main
   **When** both versions of each touched file are compared as code
   **Then** the comparison finds no difference, and the diff holds only comment lines

6. **The scan is not blinded**
   **Given** a scratch copy of the Free build with one new direct read that has no comment
   **When** Plugin Check scans it
   **Then** that read shows as a `DirectQuery` and a `NoCaching` warning

## Boundaries

- Must not change: any query, any caching behaviour, the scan's severity settings and inputs in `ci.yml` and `release.yml`, `vendor/`, and the bare `phpcs:ignore WordPress.DB.DirectDatabaseQuery` lines that already exist in the activator and in the n8n client (they raise no finding; touching them is another chore).
- Out of scope: a caching layer, rewriting a query onto a WordPress API, `wp_ai_client_prompt()` (needs WordPress 7.0, above the 6.6 floor), and adding reasons to the unchanged inside-call `WordPress.DB.PreparedSQL` ignores.
- The Free build's line numbers differ from the source's, and Freemius re-prints the code (comments before a ternary branch or an array item are dropped, a trailing `// …` moves to the next line): the builder identifies each call by its method and function name, and puts each comment on its own line above the statement.
- Never pushed: the blinded-scan copy of criterion 6 reaches no branch and no push.
- The gates (`php -l`, the harness sweep with the re-print harness) must pass; they are run under Proof, not a criterion of their own.
- The `ci.yml` header's sentence "Accepted warnings are triaged in the 4.5 plan" stays: no workflow file is touched (Decision below).
- Route: oneshot (about 12 comment lines in 2 PHP files, plus one memory sentence; no schema, REST or template change).
- No release-notes line: nothing changes for a site or a user.

## References

- record — _bmad-output/backlog/story-free-build-meets-the-directory-rules-before-submission-plan.md (W1, W2, D3: the acceptance)
- record — memory/delivery-pipeline.md (Plugin Check jobs, accepted warnings, the Free build re-print rules)
- record — docs/distribution.md (the release order and the scan step)
- record — docs/local-verification.md (running Plugin Check on a Local site)

## Notes

### Facts

- Fact (2026-12-22, main at ea8f243): release 4.2.0, run 51106840060, Plugin Check 2.2.0 on the Free build: 0 errors, 22 warnings. Read from the run's results file: `DirectQuery` at lines 58, 86, 108, 134, 182, 209, 409, 438, 472, 519, 601 of the built `class-pqm-db.php` (11); `NoCaching` at the same lines except 58 (10); `AIProvider.DirectIntegration` at `class-pqm-n8n.php` line 1393 of the built file (1). The results file carries no `WordPress.DB.PreparedSQL` and no `PluginCheck.Security.DirectDB.UnescapedDBParameter` finding.
- Fact (2026-12-22, main at ea8f243): the 11 source lines of the `$wpdb->` calls equal the built file's numbers; the finding sits on the line holding `$wpdb` (column 16 on `return $wpdb->…`, 21 on `$inserted = $wpdb->…`). The AI finding sits on the line holding the URL string (column 36 of the built file's line 1393); in the source the only such string in a call is the key check's `wp_remote_get( 'https://api.anthropic.com/v1/models?limit=1', [` (L1239 of `class-pqm-n8n.php`, first line of its statement; L714 only compares a string and is not a URL, so the sniff, which needs `http(s)://` before the host, skips it). The built file's 1393 does not match a source line, so the mapping is by the string.
- Fact (2026-12-22, `git blame`): the count went from 20 at submission (Plugin Check 2.1.0, 2026-10-29: 10 `DirectQuery`, 9 `NoCaching`, 1 AI) to 22 because of one new query: `latest_id()` (commit 9e1af92, 2026-11-18, "a run that fails within a second shows its result"), which adds one `DirectQuery` and one `NoCaching`. Bug 142 (046394b, 2026-12-22) rewrote the SQL and arguments of two existing calls (`get_reviews_for_post`, `get_in_flight_for_posts`) and added no call. The scanner also moved from 2.1.0 to 2.2.0, which this does not rule out as a second cause.
- Fact (2026-12-22): CI's `plugin-check` and `free-build` jobs and the release's `scan` job run `wordpress/plugin-check-action` v1.1.9 with `exclude-directories: vendor`; an error fails the job, a warning never does. No `phpcs.xml*` and no `.distignore` exist in the repo.
- Fact (2026-12-22, Plugin Check source on GitHub, `main`): the AI check is a PHPCS sniff, `phpcs-sniffs/PluginCheck/Sniffs/CodeAnalysis/AIProviderSniff.php` (since 2.1.0). It listens for string tokens, matches `https?://` plus a listed host (`api.anthropic.com` among them) and reports with `addWarning( …, 'DirectIntegration' )` at the string. A PHPCS sniff's warning obeys `phpcs:ignore`, the same as any other sniff's. The runner that runs PHPCS (`Abstract_PHP_CodeSniffer_Check.php`) passes `standard`, `extensions`, `exclude` and `--ignore` patterns for directories and files, and no `--ignore-annotations`, so no ignore comment is switched off.
- Fact (2026-12-22, repo): ignores of this kind already work in the scan. The activator and the n8n client carry `// phpcs:ignore WordPress.DB.DirectDatabaseQuery` (the parent name, no reason) alone on the line above a statement, in the activator (7) and in `class-pqm-n8n.php` (2: the provisioning lock's multi-line `$wpdb->query( $wpdb->prepare(` and its twin); the 4.2.0 scan reports none of those 9 calls, though each is a direct query (the `get_var` ones would also raise `NoCaching`). The ignores for `WordPress.DB.PreparedSQL` and `PluginCheck.Security.DirectDB.UnescapedDBParameter` in `class-pqm-db.php`, including the multi-sniff, ` -- reason` form on the count query and the composed list query, leave no finding either. When bug 125's re-print dropped or moved 10 ignores, 4.0.0's scan showed them as findings: the scan obeys the comment where it survives.
- Fact (2026-12-22, repo docs and Plugin Check's own docs read): the repo's docs say nothing on whether WordPress.org discourages ignores; `docs/distribution.md` records only the scan's place in the release order. Plugin Check's README, `docs/checks.md` and `docs/CLI.md` say nothing about `phpcs:ignore` for plugin authors (they document `--ignore-codes`, `--exclude-directories` and `.pcpignore`). Plugin Check's own source uses reasoned and bare `phpcs:ignore` lines for `WordPress.DB.PreparedSQL.InterpolatedNotPrepared` and `WordPress.WP.AlternativeFunctions` (the same team).
- Fact (2026-12-22, tried in this worktree and reverted): one own-line `phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- …` above the key check's statement passes `php -l` and the re-print harness (45 passed, 0 failed), so the rule that flags an ignore above a multi-item array does not fire on it (the array opens on that line with no item).
- Fact (2026-12-22): CI run 51110060508 on main shows the same 22 findings in both the `Plugin Check` and the `Free build Plugin Check` jobs and nothing else: the baseline for "no other new finding". The AI finding is at L1239 in the Pro tree and L1225 in the Free build.
- Fact (2026-12-22): CI's Free build job strips with `bin/build-free.php`, which keeps every comment; only the release's `scan` job reads Freemius's re-print. `bin/compare-php-trees.php` drops whitespace and comments before comparing, so comment-only changes pass the Free build comparison (its own header says so). The warning list of a CI Plugin Check job is in the job log and in the `plugin-check-results` artifact (`ci.yml`'s header comment); the check annotations are capped at 10, so read the artifact's `plugin-check-results.txt`, whose per-file JSON lists every finding.
- Owner's request (2026-12-22): "file a chore ticket for the ignore comments".
- Id note: 187 is taken by a ticket on an open PR not yet on main.

### The calls

The finding is reported on the line holding `$wpdb`, and an own-line `phpcs:ignore` covers the line below it, so each comment sits alone on the line above the statement's first line. Kinds: R = a read, W = the write. Reasons (one wording per kind, a full sentence, reused as is):

- R: `The plugin's own table has no WordPress API; it holds live review state, so a cache would show stale runs.`
- W: `Write to the plugin's own table, which has no WordPress API.`
- AI: `The key check sends no prompt; wp_ai_client_prompt() needs WordPress 7.0, above the 6.6 floor.`

The codes are `WordPress.DB.DirectDatabaseQuery.DirectQuery` and `WordPress.DB.DirectDatabaseQuery.NoCaching` (written out in full, never the parent name), and `PluginCheck.CodeAnalysis.AIProvider.DirectIntegration`. The builder finds each call by its method, not its line number; lines are main at ea8f243.

| Method (`class-pqm-db.php`) | Call | Comment goes | Existing ignore | Sniffs in the new comment |
|---|---|---|---|---|
| `save_review` L58 | `insert` | alone above `$inserted = $wpdb->insert(` | none | DirectQuery -- W (an insert is not cacheable: no `NoCaching`) |
| `get_reviews_for_post` L86 | `get_results` | above `return $wpdb->get_results(` | none | DirectQuery, NoCaching -- R |
| `latest_id` L108 | `get_var` | above `return (int) $wpdb->get_var(` | none | DirectQuery, NoCaching -- R |
| `get_commands_for_posts` L134 | `get_results` | above the `$rows` assignment (`$wpdb->get_results(`) | `PreparedSQL` on L135, directly before the `prepare()` argument | DirectQuery, NoCaching -- R; L135 stays as it is, a second comment on its own line |
| `get_in_flight_for_posts` L182 | `get_results` | above the `$rows` assignment (`$wpdb->get_results(`) | `PreparedSQL` on L183, same shape | as L134 |
| `has_result` L209 | `get_var` | the existing L208 comment is extended | `// phpcs:ignore WordPress.DB.PreparedSQL` (no reason) | merged: `WordPress.DB.PreparedSQL, …DirectQuery, …NoCaching -- The SQL holds the table name and constants only. ` + R |
| `get_all_posts_with_scores` L409 (the count) | `get_var` | the existing L408 comment is extended | `// phpcs:ignore WordPress.DB.PreparedSQL, PluginCheck.Security.DirectDB.UnescapedDBParameter -- every fragment is prepare()d or a code constant.` | merged: the same two sniffs, then DirectQuery, NoCaching; reason = the old sentence, then R |
| `get_all_posts_with_scores` L438 (the list) | `get_results` | the existing L437 comment is extended | `// phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- every fragment is prepare()d or a code constant; ORDER BY comes from $order_map.` | merged: that sniff, then DirectQuery, NoCaching; reason = the old sentence, then R; the `PreparedSQL` ignore on L439 stays |
| `count_posts_by_status` L472 | `get_results` | the existing L471 comment is extended | `// phpcs:ignore WordPress.DB.PreparedSQL, PluginCheck.Security.DirectDB.UnescapedDBParameter -- no input: table names and constants only.` | merged: the same two sniffs, then DirectQuery, NoCaching; reason = the old sentence, then R |
| `get_score_trend` L519 | `get_results` | above `$rows = $wpdb->get_results(` | none | DirectQuery, NoCaching -- R |
| `get_posts_needing_review` L601 | `get_results` | above `return $wpdb->get_results(` | `PreparedSQL` on L602, same shape as L134 | DirectQuery, NoCaching -- R; L602 stays |

- The count query (L409) is `$total = $args['count'] ? (int) $wpdb->get_var( $count_sql ) : 0;` on one line: the comment goes above the statement, as the existing one does. It must not be moved into the ternary: the re-print drops a comment before a ternary branch, and a multi-line ternary would break the rule.
- A statement with an existing ignore takes one comment, not two stacked ones: an own-line ignore covers only the line below it, so the upper of two stacked comments would cover the lower comment and the statement would stay open. The merged text keeps the old sniffs first and the old reason's words unchanged.
- The inside-call `PreparedSQL` lines (L135, L183, L372 inside a `prepare()` that is not a flagged call, L439, L602) are unchanged: they sit directly before a call argument, which the re-print keeps, and the call line above them gets its own comment.
- The AI call, `check_provider_key` in `class-pqm-n8n.php` (L1239): one comment above `$response = wp_remote_get( 'https://api.anthropic.com/v1/models?limit=1', [` : `// phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- ` + AI. The string is the call's first argument, on the statement's first line; the array after it opens on that line, so the re-print keeps the string with the call line.

### Decisions

- Decision (2026-12-22, session under the owner's default-recommended rule; the owner may overturn it in the PR): the AI warning is silenced by a comment, like the others. The check is a PHPCS sniff, so `phpcs:ignore` applies (Fact above); criterion 1 counts 0 `AIProvider` findings. If the CI Plugin Check jobs still show it after the comment sits as the table says, the builder stops and reports the run: no workaround (no `--ignore-codes`, no change to the string). Fallback then: leave that one warning, with its reason recorded in the plan, and count "0 from the two DB sniffs, 1 accepted AI warning".
- Decision (2026-12-22, same rule): the full codes `DirectQuery` and `NoCaching`, not the parent `WordPress.DB.DirectDatabaseQuery` the activator uses. A reviewer sees which finding is accepted, and a future finding under the same sniff but another code (`SchemaChange`) still shows.
- Decision (2026-12-22, same rule): one reason wording per kind (R, W, AI), identical on every call, so a reader finds the reason by sight and a later edit is one find-and-replace. A query-specific note stays only where one already exists (merged comments keep their old sentence first).
- Decision (2026-12-22, same rule): a statement with an existing ignore gets one merged comment; an ignore inside the call stays apart (it sits before a call argument, which is a different line).
- Decision (2026-12-22, same rule): `has_result`'s comment gains one note, "The SQL holds the table name and constants only.", because its `PreparedSQL` ignore had no reason; it is the only added query-specific note.
- Decision (2026-12-22, same rule): if the AI fallback applies, criterion 1 is amended in the PR to "0 from the two DB sniffs, 1 accepted AI warning", with the reason recorded in the plan.
- Decision (2026-12-22, same rule): `ci.yml`'s header sentence stays untouched (no workflow file changes in this chore).
- Decision (2026-12-22, same rule): the reasons describe what the code is, not that the owner accepted it; "accepted" stays in the plan and in `memory/delivery-pipeline.md`.
- Decision (2026-12-22, same rule): the memory sentence is owed. `memory/delivery-pipeline.md`'s "Accepted warnings" sentence under Plugin Check (story 4.4) is updated in the same PR to say the accepted findings are silenced at the line with their reasons, and that the scan's warning list now shows only new findings. No release-notes line: no site or user sees a change.

### Proof the builder runs

1. `php -l` on `class-pqm-db.php` and `class-pqm-n8n.php` (PHP 8.3 at its full path in a stale shell), then `for f in tests/harness/*.php; do php "$f" || break; done`; the re-print harness is part of the sweep (criterion 4 and the gates).
2. Criterion 5: write main's two files and the changed two into two scratch folders (`git show main:<path>`) and run `php bin/compare-php-trees.php <main-folder> <changed-folder>` (exit 0; it ignores comments and whitespace), then read `git diff` for comment lines only. Also `php bin/build-free.php` into a scratchpad folder (not the worktree; `npm run build` first if `admin/build/` is missing) runs clean on the change, as CI's Free build job does.
3. Criterion 1: open the draft PR; CI's `plugin-check` and `free-build` jobs run Plugin Check 2.2.0. Read the job log and the `plugin-check-results` artifact's `plugin-check-results.txt` (not the annotations, capped at 10): expect no `DirectQuery`, `NoCaching` or `AIProvider` line, and no other new finding. CI scans a tree that keeps every comment; the release's `scan` job scans Freemius's re-print, which only a release shows; the re-print harness is the guard until then, and the first release after the merge is the proof (say so in the PR; if its scan shows the findings again, a comment the re-print moved is the cause, so file a bug).
4. Criterion 6, cheapest route: on the Local showcase, build the Free tree with `bin/build-free.php` in a scratch folder, add one unannotated `$wpdb->get_var( $wpdb->prepare( 'SELECT 1 FROM %i', $wpdb->posts ) )` to a function in the copy, install it as the showcase's `postquality` the way `docs/local-verification.md` does, run the walk frame of `docs/local-verification.md` (walk step 1, step 2 with this edited Free build as the build, then `plugin check postquality --exclude-directories=vendor` from `$S`, then walk steps 10 and 11, the export first and the restore last), expect `DirectQuery` and `NoCaching` on that line and nothing else outside `vendor/`. Nothing is committed, and the copy is deleted by its exact path. If no showcase is available, a throwaway commit that adds the line and runs CI is not allowed: report the criterion as unproven rather than push it.

### Assumptions

- Assumption: the WordPress.org directory team accepts reasoned, single-line ignores for these sniffs and does not read them as hiding findings. Not established by the repo's docs or by Plugin Check's docs (Fact above); the only support is that Plugin Check's own source and the plugin's existing ignores use the form, and that the scan, which is the team's own tool, obeys it. What would falsify it: a review email from the team asking for an ignore to be removed or for the finding to be fixed; the listing is public since 2026-12-10 with the findings unsuppressed, so no reviewer answer on ignores exists yet. Owner: if the team ever objects, the cost is deleting these comments, since nothing else changes.
- Assumption: the re-print keeps the string of the key check on the call's first line, so the comment above the statement covers it. Read from the re-print rules (a multi-line expression is printed on one line; own-line comments before a statement stay) and not seen on a real Free build; the first release after the merge shows it.
- Assumption: the plan's wording (W1, W2, D3) is the reason the owner accepted: the plugin's own reviews table has no WordPress API; admin reads of live review state; the key check sends no prompt.
