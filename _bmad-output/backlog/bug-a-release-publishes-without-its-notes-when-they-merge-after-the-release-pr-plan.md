---
title: 'Bug 136 — a release publishes with its notes, or stays a draft'
type: 'bugfix'
ticket: '136'
created: '2026-12-08'
status: done
baseline_revision: 'f5814550ad248c8a97bcc285290ae39e846cefe5'
route: 'full'
route_source: 'auto'
review: 'quick'
review_source: 'pinned'
lenses_ran: ['quick']
review_loop_iteration: 0
context: ['{project-root}/memory/delivery-pipeline.md']
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** `release.yml`'s publish step reads `docs/release-notes/<version>.md` only from the checkout of the tag, and it skips a missing file without a word. So notes merged after the release PR never reach the release: 4.0.3, 4.0.4 and 4.0.6 went out without them and were completed by hand (`gh release edit`).

**Approach:** The publish step settles the notes before it attaches anything: the tag's file, else main's file as it is when the step runs (read through the GitHub API), else an error that names the file and says to re-run the failed job once the notes are on main. The release then stays a draft with no zip, and the `wporg` job never starts. The log says where the notes came from. Row 9 of the release-header harness pins these lines and their order. This is the owner's decision of 2026-11-18 (ticket Notes).

**Decisions (owner, 2026-12-08, at the plan's checkpoint, through the coordinator: "both approved as recommended"; Decision n answers the checkpoint's Open Question n, each with option A):**
1. Criterion 5's checks are text pins in Row 9 of `tests/harness/release-header-harness.php` (the exact lines and their order), each red on today's step, plus a stubbed run of the extracted step at build, recorded in Implementation Notes. Not chosen: B, a script the step calls with a harness of its own.
2. Criteria 3 and 4 are shown by that stubbed run at build: notes nowhere fails, then a second run with the file on main passes. In production they show only if a release ever misses its notes. No test tag, no dispatch, no release. Not chosen: B, holding a real release as a draft on purpose.
3. No change to the `wporg` job. `/release` step 5 says that a hand publish carries the notes. Not chosen: B, a second notes check in the `wporg` plan step.
4. The plan is kept whole (about 3,900 tokens against the template's 1,600; the size gate's "keep full plan").

## Boundaries & Constraints

**Always:**
- Only CI, harness and docs change. Nothing under `postquality/`, `src/` or `bin/` changes, because of the code freeze during the WordPress.org review.
- Values reach the script only through `env` or the runner's own variables, never through `${{ }}` inside `run:`.
- When both copies exist, the tag's file wins. The body stays as today: release-please's text, one blank line, then the notes.
- Commits use the types `ci`, `test`, `docs` and `chore` only. A `fix:` commit would open a release PR during the freeze.

**Never:**
- No change to the `release-please` job, to the `package` steps before the publish step, or to the `wporg` job. Row 12 stays as it is, and green.
- The publish step keeps its name, its `if` and its `env`, which Row 9 pins.
- No new occurrence of the word "secrets", comments included: Row 12 counts every one in the file.
- None of the options the ticket rejected: no polling for the notes, no check on the release PR, no notes committed into release-please's branch.
- The agent triggers no workflow and creates no tag, release, secret or environment.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|--------------|---------------------------|----------------|
| Notes in the tag | `<v>.md` merged before the release PR | The body is the changelog plus the tag's file. The log says "from the tag". | none |
| Notes merged after the release PR | The file is on main only when the step runs (the 4.0.3, 4.0.4 and 4.0.6 race) | The body is the changelog plus main's file, the same bytes as from a tag. The log says "from main". | none |
| Notes in both, main edited since | The file is in the tag, and a newer copy is on main | The tag's file is used. | none |
| Notes nowhere | The file is in neither | Nothing is attached, edited or published. The release stays a draft with its tag and no zip, and `wporg` is skipped. | The step goes red. An `::error::` line names the file and says to merge it to main, then re-run the failed job. |
| Re-run after the notes merge | The failed run; the file is now on main | One Freemius deployment ("already on Freemius"), one Free asset (`--clobber`), the notes once in the body, and the release published. `wporg` re-runs as a dependent and waits for the owner's approval. | none |
| Main unreadable | The API answers with an error other than 404 (a 5xx, a rate limit) | The same as "Notes nowhere", fail closed. `gh`'s own error line comes above the message. | Re-run the failed job. |
| No re-run possible | Past 30 days, or a later version is already on Freemius (`duplicate_plugin_version`) | The owner publishes by hand, notes included (`/release` step 5), then deploys to the listing by a dispatch. | owner step |
| Manual dispatch | No release | The publish step is skipped, as today. | none |

</frozen-after-approval>

## Code Map

- `.github/workflows/release.yml`
  - L296–322 is the publish step. The defect: `if [ -f "$NOTES" ]` (L313) comes after the upload (L310) and skips silently.
  - Settle the notes above L308, with `set -euo pipefail` as the other steps have.
  - Main's copy: `gh api -H 'Accept: application/vnd.github.raw+json' "repos/$GITHUB_REPOSITORY/contents/$NOTES?ref=main"`. `GH_TOKEN` is already in the step, and `package` has `contents: write`.
  - Header L19–25: add the notes rule and the re-run.
  - Untouched: L1–18, L26–295, and the `wporg` job (L324–382). The checkout (L90–92) stays the tag's.
- `tests/harness/release-header-harness.php`, Row 9 (L195–209) and its docblock (L23–25).
  - `$publish` (L201–205) ends at the next `\n      - `. Today that is the `wporg` job's first step, so the slice also holds that job's head. End it at the job's end as well, before pinning lines in it.
  - Pin exact trimmed lines with `in_array`, as Row 12 does: `set -euo pipefail`, the tag test, the main fetch, the error line and its `exit 1`, and the unconditional append.
  - Pin the order: the notes are settled before `gh release upload` and before `gh release edit`.
- `.claude/skills/release/SKILL.md`
  - Step 3 (L12) says "when present". Replace that with: notes merged late are read from main; with none, the job fails, and the fix is to merge them and re-run.
  - Step 5 (L14): the log line and the re-run. The hand publish is only for a run that a re-run cannot fix.
- `memory/delivery-pipeline.md`: L13 and L20 ("when present"). L14 gets the rule, the three releases it hit, and the facts below, dated. `memory/MEMORY.md` L18 gets one clause. L55 stays: it is still true, and story 131 edits it.
- Facts read on 2026-12-08, for memory:
  - On a 404, `gh api` (2.95.0) exits 1 and writes GitHub's JSON error to stdout. So use the copy only when `gh` exits 0. On success the raw reply equals the file byte for byte (checked on 4.0.9.md).
  - GitHub's re-run docs: "When you re-run failed jobs or a specific job, GitHub also re-runs the jobs that depend on them." Jobs that are not re-run keep their outputs. Re-runs are possible up to 30 days after the run, at most 50 times.

## Tasks & Acceptance

**Execution:**
- [x] `.github/workflows/release.yml` -- the publish step and the header paragraph -- criteria 1–4.
- [x] `tests/harness/release-header-harness.php` -- Row 9's new checks, each red on today's step -- criterion 5.
- [x] `.claude/skills/release/SKILL.md` -- steps 3 and 5 -- the ticket's handoff.
- [x] `memory/delivery-pipeline.md`, `memory/MEMORY.md` -- the rule and the facts -- durable facts.

**Acceptance Criteria:**
- Given this PR, when the harness sweep runs (CI's `php` job on 8.1 and 8.3, and locally on 8.3), then every harness is green. Each new Row 9 check goes red when its line on a copy of the file is put back as it is on `main`, one edit per check.
- Given the step extracted from the committed file and run in Git Bash with `gh` stubbed, when the three cases run, then:
  - tag gives the tag's notes;
  - main only gives main's notes;
  - nowhere gives exit 1 with the message, and no `gh release upload` or `edit` call.

  A second run of the last case, with the file now "on main", makes one upload and one edit, with the notes once.
- Given the diff, `git diff --stat main -- postquality src bin` is empty, and the `wporg` job's lines are unchanged.
- This build ends the plan `built`. The bug is `done` once a real release has published with its notes and no hand edit (Manual checks).

## Implementation Notes

- The session runs from the workspace root, so the workflow is applied by hand, subagents in place of the skill's dispatches. An Opus subagent ran the plan phase in the worktree `wt-136-release-notes` and stopped at the checkpoint.
- 2026-12-08, approval: the owner approved the plan through the coordinator, every Open Question at option A, the plan kept whole (Decisions 1–4 in the frozen block). An Opus subagent builds it in the same worktree, standing in for step 3's implementation dispatch, and stops before step 4's review. Step 3's rule "No push. No remote ops." is overridden by the coordinator's brief: the build is pushed and opened as a draft PR, as in stories 96 and 160.
- 2026-12-08, build (baseline `f5814550ad248c8a97bcc285290ae39e846cefe5`), three commits: `ci(release)` (`release.yml`), `test(harness)` (Row 9), `docs:` (`/release`, memory).
  - `release.yml`: the publish step's script now starts with `set -euo pipefail` and the settle block of the Design Notes sketch, written out one statement per line; the append is unconditional (`printf '\n'`, then `cat "$FILE"`). Final error wording: "::error::$NOTES was found neither in $TAG nor on main, so the release stays a draft: merge it to main, then re-run the failed job" ("found", so it also reads right after a 5xx, where `gh`'s own line above says why). Two comment lines above the step name bug 136 and `memory/delivery-pipeline.md`. The header paragraph (L19–28 now, 10 lines for 7) says the rule and the re-run. The step's name, `if` and `env` are unchanged; L1–18, the old L26–295 and the whole `wporg` job are byte-identical to `main` (`diff` of the slices). The word "secrets" still appears on 3 lines, as on `main`.
  - Harness Row 9: `$publish` now ends at the next step or at the next two-space line (the job's end), whichever comes first, so it no longer holds the `wporg` job's head. Six checks (76 → 82 in this harness): `set -euo pipefail`; the tag test (`FILE="$NOTES"`, then `if [ -f "$FILE" ]; then`, then the "from $TAG" log line); main's read (the exact `elif gh api …` line, then `FILE="$RUNNER_TEMP/notes.md"`, the "from main" log line, `else`); the error line, then `exit 1`, `fi`; the error line before `gh release upload` and `gh release edit`; `cat "$FILE" >> "$BODY"` at the script's own indentation (inside no `if`) right after `printf '\n' >> "$BODY"`.
  - Criterion 5's red runs (scratchpad, a copy of the tree, the harness run once per edit on `release.yml`): set -euo removed → its check red; the tag test put back to `main`'s `if [ -f "$NOTES" ]; then` → the tag check red (and main's read, which pins the order after it); main's read removed → its check red (and the error check, which pins the order after it); the error line removed → its check red (and the order check, which uses it); the upload block moved back above the settle block, as on `main` → the order check red alone; the append put back to `main`'s indented `cat "$NOTES"` → the append check red alone. `main`'s whole `release.yml` → exactly the six new checks red, every other check (the old Row 9 pair and Row 12 included) green.
  - The stubbed run (second criterion; Decisions 1 and 2). The publish step's `run:` script was extracted from the committed `release.yml` (HEAD `831738d2699c709452ca68f85e9e0b2ebd3f3298`, 24 lines) and run as the runner runs it (`bash -e`), in Git Bash, from a fake tag checkout holding `release-please-config.json`, with `TAG=v9.9.9`, `NOTES=docs/release-notes/9.9.9.md`, a fresh `RUNNER_TEMP` per run, and a stub `gh` first on `PATH` (checked with `command -v`) that logs every call and keeps a fake draft (body, flags, assets). The stub answers main's read from a fake `main` folder, or as `gh` 2.95.0 does on a 404 (JSON on stdout, "gh: Not Found (HTTP 404)" on stderr, exit 1), or with a 502. `jq` is stubbed too (not installed in Git Bash here; it answers only the step's `.prerelease // false` call from the real config, `false`). The real API was never written to. 31 expectations, all ok:
    1. Notes in the tag: exit 0, log "Release notes: docs/release-notes/9.9.9.md from v9.9.9", no main read, one upload, one edit, body = changelog + blank line + the tag's notes, `--draft=false --prerelease=false`, the Free build attached under the zip's name.
    2. Notes in the tag and a newer copy on main: exit 0, log "from v9.9.9", the body holds the tag's file, not main's.
    3. Notes on main only: exit 0, log "… from main (merged after the release PR)", one read of `repos/vincentheimann/postquality-plugin/contents/docs/release-notes/9.9.9.md?ref=main` with the raw media type, one upload, one edit, a body byte-identical to case 1's, published.
    4. Notes nowhere: exit 1, "gh: Not Found (HTTP 404)" above the `::error::` line, no `gh release upload`, `view` or `edit` call, the draft untouched (no asset, body and flags unchanged).
    5. Re-run of case 4 once the file is "on main" (same draft, same tag checkout, fresh `RUNNER_TEMP`): exit 0, log "from main", one upload, one edit, one asset (the Free build), the notes once in the body, byte-identical to case 1's, published.
    6. Main unreadable (502): exit 1, `gh`'s "Server Error (HTTP 502)" line above the `::error::` line, no upload, view or edit, the draft untouched.
    The same six cases on `main`'s step: 16 of 31 fail. Cases 1 and 2 lack only the log line; cases 3 to 6 publish with the changelog alone and exit 0 (the defect).
  - A read-only check of the exact command against the public repository (the session's own token, not the job's): `docs/release-notes/4.0.9.md` → `gh` exit 0, bytes equal to `main`'s file; `docs/release-notes/9.9.9.md` → "gh: Not Found (HTTP 404)" on stderr, GitHub's JSON on stdout, exit 1. The job token's read on the runner stays unverified until a real run (Design Notes).
  - Matrix audit. Covered by the stubbed run: the tag (case 1), main only (3), both (2), nowhere (4), the re-run (5) and main unreadable (6), with Row 9's pins on the lines behind each. Not covered by a test, by design: in the re-run row, Freemius's "already on Freemius" path and the `wporg` job running again are code this build does not touch (story 58's re-run of 3.10.2; Row 12, green and unchanged) and the latter is listed as unverified until a real run; "wporg is skipped" in the nowhere row is Row 12's pinned `if` (`needs.package.result == 'success'`); "No re-run possible" is an owner step, written in `/release` step 5; "Manual dispatch" is the step's unchanged `if`.
  - Verification: the YAML parses (pyyaml); `actionlint` (actionlint-py, no shellcheck on `PATH`) reports nothing; `php -l` clean on every harness; the sweep (`for f in tests/harness/*.php; do php "$f" || break; done`, PHP 8.3.32) green in all 26 harnesses, `release-header-harness.php` 82 passed; `git diff --stat main -- postquality src bin` empty; `git diff main -- .github/workflows/release.yml` has hunks in the header (new L21–28) and the publish step only (new L302–330); `tickets.py status` exits 0; the six touched files hold no CR byte. `npm run test:unit` not run: no JavaScript changes.
  - Memory: `delivery-pipeline.md` L13 and L20 lose "when present"; L14 gets the rule, the three releases (4.0.3 and 4.0.4 seconds after the release PR, 4.0.6 after it, from story 38's plan), the `gh` and re-run facts and the two unverified points; `MEMORY.md` L18 gets one clause. L55 is untouched (story 131).
  - Nothing left incomplete. Risk: the first real proof is the next release (Manual checks); a release with no notes file now stays a draft until one is merged, by the owner's rule.
- Status `in-review` was never written: step 04 ran outside this session. The coordinating session ran two lenses by hand on `adfa961..9ebdccc`, both at the session model: the method's Quick lens and an adversarial read. Only the Quick lens is recorded in `lenses_ran`. The adversarial read is not one of this method's lens ids, so it is named here and in the Review Triage Log, as in story 96. The coordinator triaged every finding: six patches, three deferrals, one rejection, no high. The implementer applied the patches in three commits: `ci(release)` `55fa57b`, `test(harness)` `4f5f88d`, `docs:` `18dfbbe`.
  - **P1, symlink.** The tag test refuses a symlink.
  - **P2, empty notes.**
    - An `::error::` line after the `fi` fails on an empty settled file.
    - Deviation from the brief's literal line, for the coordinator to confirm: the tag test also requires `-s`, so it reads `if [ -f "$FILE" ] && [ -s "$FILE" ] && [ ! -L "$FILE" ]; then`.
    - Reason: with the brief's `if [ -f "$FILE" ] && [ ! -L "$FILE" ]`, an empty file in the tag would win over main's copy on every re-run. A re-run could then never recover the release, only a hand publish could. That is the review's own scenario (a renamed, emptied `unreleased.md`).
    - With `-s`, an empty tag file counts as none, like a symlink. Main's copy is read instead, and an empty copy on main fails with "… is empty on main, …". So the remedy "merge the notes to main, then re-run the failed job" holds in every case.
    - The frozen block's "When both copies exist, the tag's file wins" is read as "a tag file with notes in it" (Plan Change Log).
    - The owner's OK (2026-12-08): the owner accepted this deviation. An empty or symlinked notes file in the tag falls back to main's copy.
  - **P3, the ref.** Main is read at `?ref=refs/heads/main`. A read-only GET with that ref returned `4.0.9.md` byte-identical to main's file, and a 404 (exit 1) for a missing path.
  - **P4, Row 9's pins.** Row 9 now pins:
    - the step's `if:` and `NOTES:` lines exactly;
    - no `continue-on-error` on the publish step, nor at the `package` job's level (a 4-space key anywhere in the job);
    - `--draft=false` once in the file, in the publish step;
    - the whole script, in six blocks. Each block is found by its first line, and must directly follow the line before it, from `run: |` to the edit line. The edit must be the script's last line.

    The old order check and the indentation check of the append were dropped: the consecutive tail block covers both. The `$next_are` helper went with them; the block loop compares slices directly.

    The harness has 86 checks (82 after the build, 76 on main). Of Row 9's ten bug-136 checks, six are red on main's `release.yml`. The other four (`if`/`NOTES`, `continue-on-error`, `--draft=false`, the last line) hold on main too, because they guard against letting the defect back in.
  - **P5, the header.** "A red step before the upload, the notes check included, leaves the release a draft …". The notes are "appended once" only "when the failed run stopped before the upload". The header also says "re-run the failed jobs, never all jobs".
  - **P6, the docs.** `/release` step 5 and `memory/delivery-pipeline.md` now say:
    - (a) Re-run failed jobs, never Re-run all jobs, with the reason; this is read from the workflow and not seen on a real run, as both say.
    - (b) A hand publish attaches the run's Free artifact only, never the run's `postquality-<version>.zip` artifact, which is the full build.
    - (c) Untick "Set as the latest release" when a later version is already published.
  - **Red runs.** 22 edits of the committed `release.yml` (`55fa57b`), on a scratch copy of the tree, one edit per run. Every edit turns its intended check red, and no check outside the bug-136 set:
    - the build's six, re-run against the new lines;
    - P1–P3: the symlink guard dropped; the tag test as first built; `-s` dropped; the empty check removed; the ref put back to `main`;
    - the lenses' eleven: `--notes-file` dropped; the view moved below the append; `FILE=/dev/null` after the `fi`; `touch "$NOTES"` before the settle; `NOTES: README.md`; `if: always() && …`; `continue-on-error` on the step; `continue-on-error` on the job; `command gh release edit … --draft=false` before the block; `gh release edit … --draft=false` in the Free check step; `set +e` after the `fi`.

    Main's whole `release.yml` turns exactly six checks red.
  - **The stubbed run, re-run on HEAD `18dfbbe`.** The step is extracted from the committed file (25 lines). The stub now expects `?ref=refs/heads/main`. 42 expectations, all ok. Cases 1–6 hold as before. The new cases:
    7. The tag's file is a symlink to a stand-in for `/proc/self/environ`, and main has notes: exit 0, the log says "from main", and the body holds main's notes and none of the stand-in's text.
    8. A symlink in the tag, nothing on main: exit 1 with the not-found error, the draft untouched.
    9. A 0-byte file in the tag, nothing on main: exit 1 with the not-found error, the draft untouched.
    10. A 0-byte file in the tag, notes on main: exit 0, "from main", published with main's notes (the recovery).
    11. A 0-byte file on main, none in the tag: exit 1 with "… is empty on main, …", the draft untouched.

    The symlinks are MSYS symlinks (`MSYS=winsymlinks:sys ln -s`), because a native Windows symlink needs a privilege this machine refuses ("Operation not permitted"). Bash's `-L`, `-f`, `-s` and `cat` treat them as symlinks, which is what the step's test exercises.

    The same new cases on the first build's step (`831738d`):
    - case 7 published the stand-in's text in the body (P1 was real);
    - case 9 published with empty notes (P2 was real);
    - case 11 failed only because the stub refused `?ref=main`.
  - **Verification on the patched tree.** The YAML parses. `actionlint` reports nothing. `php -l` is clean on every harness. The sweep is green on PHP 8.3.32: 27 files, the 26 harnesses plus `fs-stub.php`, with `release-header-harness.php` at 86 checks. `git diff --stat main -- postquality src bin` is empty. The `wporg` job is byte-identical to main's. The word "secrets" is on 3 lines, as on main. The touched files hold no CR byte.
  - **Deferred.** D1–D3 are appended to `_bmad-output/initiative-post-quality-manager/deferred-work.md`. Story 131, built in parallel, may append there too: a textual conflict at the file's end is possible at merge.

## Plan Change Log

- 2026-12-08, the base moved (no review finding). The plan commit `b3a44463677e18c303d7592ca385c9df433e9bac` sits on `fix/136-release-publishes-with-its-notes`, cut from `f2caffdbb575f9f4484376018a209586f04815e6`; `main` moved to `adfa961ab85a3131faa3067add07fc84623a97a3` with records only (`docs/user-paths.md`, `memory/MEMORY.md`, `memory/user-paths.md`, initiative files, ticket 119). Per the house rule (no rebase, no force push) the build runs on a fresh branch `fix/136-release-notes-on-main` cut from the fetched `main`, with the plan commit cherry-picked; the first branch stays as pushed. The Code Map's line numbers were re-read on the new base and hold: `release.yml`, the harness, `/release` and `memory/delivery-pipeline.md` are unchanged; in `memory/MEMORY.md` only L20 (n8n provisioning) changed, so L18 is still the delivery-pipeline line. KEEP: the whole plan as approved.
- 2026-12-08, the review's patches (no loopback, `review_loop_iteration` stays 0).
  - The coordinator's decision of row 2 overrides the Design Notes' "Skipped: counting an empty notes file as missing", which is struck through there.
  - The implementer's adjustment, for the coordinator to confirm:
    - The tag test requires a non-empty file (`-s`), beside the brief's `-f` and `! -L`. So an empty or symlinked file in the tag counts as none, and main's copy is read.
    - The frozen block's "When both copies exist, the tag's file wins" is read as "a tag file holding notes"; an empty file holds none.
    - Known-bad state avoided: an empty file in the tag, which a re-run can never get past.
  - KEEP: the settle-before-upload order, the unconditional append, the log lines, and the error text of the build.

## Review Triage Log

Review of 2026-12-08 on `adfa961..9ebdccc`.
- Two lenses ran at the session model, by hand, in the coordinating session: the method's Quick lens and an adversarial read. Their mutation copies were in the scratchpad.
- Routes are the coordinator's. Severity grades are the implementer's reading of each verified outcome; the coordinator reported no high finding.
- A row naming several findings groups the same claim made by both lenses.
- Counts by row: high 0, medium 5, low 5, false 0, maybe-false 0; one of the low rows rejected. The brief named the lens for rows 1–4 only; the others say "not named".

| # | Lens | Finding | Verdict | Route | Evidence |
|---|---|---|---|---|---|
| 1 | Adversarial 2 | `[ -f ]` and `cat` follow symlinks, so a `docs/release-notes/<v>.md` symlink in the tag to `/proc/self/environ` writes the step's environment, `GH_TOKEN` included, into the public release body | medium | patch | Shown on the first build's step: stubbed case 7 published the stand-in's text. The tag test now refuses a symlink (`55fa57b`); Row 9 pins it; cases 7 and 8 pass. |
| 2 | Quick, Adversarial | Empty notes publish a release with no notes (a renamed, emptied `unreleased.md` reproduces the bug) | medium | patch (coordinator's decision: overrides the Design Note that deferred it; the check is one line) | Shown on the first build's step: case 9 published empty notes. An empty copy on main now fails before the upload, and an empty tag file counts as none (implementer's adjustment, Plan Change Log) (`55fa57b`); cases 9–11 pass. Not accepted: "the path on main is a directory, the API returns JSON" (the version is regex-forced; too far-fetched). |
| 3 | Adversarial 8 | `?ref=main` reads a tag named `main` if one exists | low | patch | Now `?ref=refs/heads/main` (`55fa57b`). A read-only GET with it returned `4.0.9.md` byte-identical to main's file, and a 404 for a missing path. Pin and memory updated. |
| 4 | Quick, Adversarial | Row 9 lets the defect back in: the lenses' mutations stayed 82/82 green | medium | patch | Row 9 pins the step's `if` and `NOTES`, the whole script block after block, no `continue-on-error`, and `--draft=false` once (`4f5f88d`). All 22 edits, the lenses' eleven included, turn their check red. |
| 5 | not named | Header L25–26: "A red step anywhere leaves the release a draft with its tag and no zip" is false after the upload and for the `wporg` job; "appended once" holds only when the failed run stopped before the upload | low | patch | Reworded (`55fa57b`). |
| 6 | not named | The failure path in `/release` step 5 and memory is incomplete or wrong in three places | medium | patch | Three gaps: "Re-run all jobs" leaves the draft untouched with a green run (release-please finds the PR tagged; plausible, not tested on a real run); a hand publish could attach the full build, which holds premium code, under the release asset's name; "Latest" would move back to an older version. All three are now written in step 5 and memory (`18dfbbe`). |
| 7 | not named | The notes are appended twice when `gh release edit` succeeds on GitHub but exits non-zero and the job is re-run, or when a green `package` job is re-run | low | defer | Pre-existing: the old step appended the same way. Entry in the initiative's `deferred-work.md`. |
| 8 | not named | The error says "found neither … nor on main" also on a 5xx or a rate limit | low | defer | `gh`'s own line above the error names the cause (stubbed case 6). Entry in `deferred-work.md`. |
| 9 | not named | `wporg` checks no premium code in the zip it deploys, so a hand-published full build would pass its guards | medium | defer | Outside this bug by the owner's Decision 3 (no change to `wporg`). The coordinator raises it with the owner as a possible ticket. Entry in `deferred-work.md`. |
| 10 | not named | The exact-line pins break on a harmless reformat | low | rejected | The accepted cost of Decision 1 (text pins on exact lines); a reformat fails the sweep loudly, never silently. |

## Design Notes

**The step's head, as a sketch.** The implementer finalises the wording. The existing lines follow, with `cat "$FILE"` unconditional.

```bash
set -euo pipefail
FILE="$NOTES"
if [ -f "$FILE" ]; then echo "Release notes: $NOTES from $TAG"
elif gh api -H 'Accept: application/vnd.github.raw+json' "repos/$GITHUB_REPOSITORY/contents/$NOTES?ref=main" > "$RUNNER_TEMP/notes.md"; then
  FILE="$RUNNER_TEMP/notes.md"; echo "Release notes: $NOTES from main (merged after the release PR)"
else echo "::error::$NOTES is in neither $TAG nor main, so the release stays a draft: merge it to main, then re-run the failed job"; exit 1; fi
```

**The re-run (the ticket's open question, settled by reading the job).**
- "Re-run failed jobs" runs the whole `package` job again, plus its dependents. The release-please job's outputs are kept.
- Each step before the publish step ran before, and a re-run repeats it with the same outcome:
  - The zip is rebuilt from the same tag, and its artifacts are overwritten (`overwrite: true`).
  - The Freemius step finds the version as the newest deployment and uploads nothing (L182–184). 3.10.2's re-run showed this (story 58).
  - The Free build is fetched from that same deployment and checked again.
  - The publish step uploads with `--clobber`.
- Since the notes are now settled before the upload, a failed run leaves the draft untouched. Its body holds no notes, so the re-run appends them once.
- One limit: Freemius's lookup sees only the newest deployment. Once a later version is on Freemius, the re-run stops on Freemius's refusal (matrix row "No re-run possible").

**The listing (story 96).** A release without notes cannot reach the `wporg` job:
- On a push, the job needs `needs.package.result == 'success'`, and the publish step is the last step of `package`.
- On a dispatch, the plan step refuses a draft ("not a published stable release").

Both are Row 12's lines, unchanged. After the re-run, `wporg` runs again as a dependent and waits for the owner's approval in `wordpress-org`. It stays in plan mode until the slug is set. Only a release published by hand could go out without notes and reach the listing by a dispatch (Decision 3).

**Collisions with story 131 (sequencing).**
- This PR touches:
  - `release.yml` L19–25 (the header's publish paragraph) and L296–322 (the publish step's comment and script; its name, `if` and `env` stay);
  - the harness docblock L23–25 and Row 9 (L195–209);
  - `/release` steps 3 and 5;
  - `memory/delivery-pipeline.md` L13, L14 and L20, and `memory/MEMORY.md` L18.
- Story 131 edits the Free-check step (L239–285), and probably the header's L11–17, `/release` step 8, memory L55 and a new harness row.
- No shared hunk is expected, except textually in the header and in MEMORY.md L18.
- 136 merges first. Story 131 then starts a fresh branch from the new `main` and cherry-picks its commits; it never force-pushes.

**Records.**
- No ADR: the rule is the owner's decision of 2026-11-18 in the ticket's Notes, and it is reversible workflow logic. Memory and `/release` carry it.
- No `docs/release-notes/unreleased.md` line: nothing that sites meet changes.
- `docs/distribution.md` stays as it is: its release order does not mention the notes.

**Skipped:**
- A helper script with a behaviour harness (Decision 1).
- ~~Counting an empty notes file as missing: add it when an empty file ever ships.~~ Superseded at review (coordinator's decision, 2026-12-08, Review Triage Log row 2): an empty file in the tag counts as none, and an empty copy on main fails the step.
- A CI check on release PRs: they run no CI (ticket Notes).

**Unverified until a real run:**
- The `gh api` read with the job's token on the runner.
- Whether GitHub re-runs the `wporg` job, which was skipped after a red `package`, as a dependent. The docs say dependents are re-run, but do not mention skipped ones.

## Verification

**Commands:**
- `uv run --no-project --with pyyaml python -I -c "import yaml; yaml.safe_load(open('.github/workflows/release.yml', encoding='utf-8'))"` -- expected: no error.
- `uvx --from actionlint-py actionlint .github/workflows/release.yml` -- expected: no finding. The shellcheck integration stays off, as in story 96.
- `php -l tests/harness/release-header-harness.php`, then `for f in tests/harness/*.php; do php "$f" || break; done` -- expected: all green.
- The stubbed run of the publish step (second acceptance criterion), in the scratchpad -- expected: as stated there.
- `git diff --stat main -- postquality src bin` -- expected: empty. `git diff main -- .github/workflows/release.yml` -- expected: hunks in L19–25 and the publish step only.
- `uv run _bmad/method/scripts/tickets.py --project-root . status _bmad-output/backlog` -- expected: exit 0.
- `npm run test:unit` is not run: no JavaScript changes.

**Manual checks (hitl, the owner's):**
- At the first release after the merge: the publish step's log says where the notes came from, the published body ends with the notes, and nobody edits it by hand. In practice this is the first release after the directory's approval, the signal of `/prioritize` 2026-12-08. Then the bug is `done`.
- Only if a release ever fails on missing notes:
  - the owner merges the notes;
  - the owner re-runs the failed job (the agent re-runs nothing without the owner's go);
  - the owner approves the `wporg` job;
  - the coordinator records criteria 3 and 4.
