---
title: 'Story 131 — a release stops before it publishes when Plugin Check finds an error in the Free build, or prints nothing'
type: 'feature'
ticket: '131'
created: '2026-12-08'
status: done
baseline_revision: 'b1ffba132b825d1364e4ff56979cb3b4d196ff41'
route: 'full'
route_source: 'pinned'
review: 'quick'
review_source: 'pinned'
lenses_ran: ['quick', 'adversarial']
review_loop_iteration: 0
context: ['{project-root}/memory/delivery-pipeline.md', '{project-root}/docs/distribution.md']
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** Freemius re-prints every PHP file of the Free build, and only `release.yml`'s `package` job holds that re-print. CI's two Plugin Check jobs scan trees that keep every comment, so 4.0.0 shipped 32 findings the directory's form showed and CI did not (bug 125).

**Approach** (adjusted twice on 2026-12-08: for Decision 1's renegotiation, and for the scan's isolation after PR #81's review. The earlier wordings are in `fcd48e4`, "runs WordPress.org's scan", and in `6dd910b`, "One step in the `package` job"):
- The release's `package` job splits into three jobs:
  - `build` keeps today's steps up to the Free build's upload, with the secrets, and records the Free zip's sha256 as a job output;
  - `scan` has no token permission and no secret. It downloads only that zip, checks its digest, runs Plugin Check on it with the configuration CI's "Free build Plugin Check" job proves on every PR, and then a guard;
  - `package` publishes, as today, but only after a green scan, and it attaches the Free zip only once its digest matches.
- An error, or a scan that did not report, stops the release: it stays a draft with no zip, and the `wporg` job never starts. Warnings do not stop it.
- The log names each finding's file, line and code, and the Plugin Check version.
- Release-header harness Row 13 pins the three jobs, and Row 9 pins the publish step.

**Decisions (owner, 2026-12-08, at the plan's checkpoint, through the coordinating session: "both approved as recommended"; Decision n answers the checkpoint's Open Question n, each with option A):**
1. ~~The scan runs through the action CI already pins, `wordpress/plugin-check-action@10857da14b6c2246d15402b3e69f777edcf8c12e` (v1.1.9), with the form's exact arguments and `strict: true`, as a separate `uses:` step after the Free build check. Any result fails the step: `ERROR`, `ERROR_LOW_SEVERITY`, and a `WARNING` of severity 6 or more.~~ The owner was told this differs from the literal wording of the 2026-11-16 decision (the scan inside the "Check the Free build Freemius generated" step) and approved it. Not chosen: `ignore-warnings: true`; an own WP-CLI step.
   **Renegotiated 2026-12-08** (owner, through the coordinating session: "option 1", after the proof and the diagnosis were put to them), superseding the struck text:
   - The release scans the Free tree Freemius built with the configuration CI already proves on every PR. The scan step mirrors `ci.yml`'s "Free build Plugin Check" job exactly, as read from that file: its action pin and every `with:` line but `build-dir`. `build-dir` points at the Free check's folder.
   - An `ERROR` fails the release; a `WARNING` does not (no `strict`).
   - A guard step right after the scan fails the release when the scan printed nothing.
   - The action gets `repo-token: ''`.
   - The reason, accepted by the owner: the form's command returns a silent empty first run in a fresh wp-env (runs 48092246208 and 48094864505). CI's defaults find bug 125's 32 errors on their first run. "Any finding fails" is unusable under the defaults, because 4.0.0 carries 40 warnings.
   - Not chosen: the form's arguments run twice; parking the story.
   - So Decision 3's "if the job finds anything there" reads "if the job finds an `ERROR` there". Warnings in 4.0.9 are recorded (count and codes), and the step passes. The proof adds a leg where an empty results file turns the guard red.

   **Renegotiated again 2026-12-08, on the scan's isolation** (owner, through the coordinating session: "131 option 1, amend the ticket", after the review of PR #81). The configuration above is kept; where the scan runs changes.
   - The reason: the action installs unpinned code at run time (`npm -g i @wordpress/env`, the latest Docker images, the latest Plugin Check). As built in `2ac31b8`, that code ran on the runner host, which has passwordless `sudo`, inside `package`. That is the job with `contents: write`, the token that `actions/checkout` persists on disk, `FREEMIUS_API_TOKEN` in the worker's memory and `ACTIONS_RUNTIME_TOKEN` in the environment. It ran between the Free build check and the publish step that attaches `$FREE_ZIP` from the workspace. `repo-token: ''` empties only the action's own input.
   - **Option 1:** the scan runs in its own job, with no token permission and no secret, and receives only the Free zip. The release splits into three jobs: build and Freemius (with the secrets), scan, and publish.
   - The scan's code must not be able to change what is published. An artifact is not a trust boundary by itself, so the publish job verifies the Free zip against the sha256 the build job records as a job output before attaching anything, and it fails closed.
   - The owner knows that this is a real restructure, that harness rows change, that bug 136's publish step gets new inputs, and that the full path is proven only at the first real release.
   - Not chosen: keeping the scan in the release job with `persist-credentials: false` and the residual risk recorded; parking the story.
   - The ticket is amended to match (the owner approved it).
   - The review's other patches, all accepted, are folded into this plan change: the guard means "the scan reported"; Row 13's holes; the docs; the plan's honesty (Review Triage Log).
2. Plugin Check is the latest release, as the directory and CI take it; the action's plugin list in the log names its version. Not chosen: a pinned version.
3. Criterion 4 is shown by a throwaway job in this story's PR. It runs the same action with the same inputs on the v4.0.0 and v4.0.9 Free release assets, downloaded from the public releases with no secret and no environment, after checking each asset's sha256 against the release's recorded digest. Its own commit adds it, and a later commit removes it before the PR leaves draft (about 6 Actions minutes). Freemius's re-print of the renamed 4.0.9 code has never been scanned: if the job finds anything there, the findings (file, line, code, severity) are recorded in this plan, the build stops, nothing in shipped code is fixed, and the owner decides before the merge. Not chosen: a Local replay.
4. The upload form's other checks are out of scope. Its one gap stays a known gap, recorded in Design Notes, with no ticket: the header comment's fields after the re-print, where only `Version` is checked. Not chosen: a check of `process_upload()`'s offline content checks on the Free build.

**Decisions 5–8 (owner, 2026-12-08, at the plan change's checkpoint, through the coordinating session: "plan change approved as recommended").** The plan change is approved and kept whole. Decision 4+n answers the plan change's Open Question n, each with option A:
5. The job keys are `build`, `scan` and `package`, with `package` displayed as "Publish the release". `wporg` stays byte-identical, so `package` runs on a dispatch with every step skipped. Not chosen: the key `publish` with `wporg` changed.
6. A Freemius version left pending by a red scan, guard or Free check is never set Released. Deleting it stays the owner's choice in the dashboard, with no instruction. Not chosen: asking the owner to delete it.
7. The three residual risks are accepted and recorded in `memory/delivery-pipeline.md`. Not chosen: pinning the build job's actions in this story.
   - A compromised scan can lie about its own verdict, but it can change no byte and reach no secret.
   - The runtime token can write Actions cache entries; the only cache is guarded by npm's lockfile integrity.
   - The build job's tag-pinned actions stay as they are today.
8. The proof is the five legs A–E as written, about 15 Actions minutes: a throwaway workflow in its own commit, removed by a later commit. Leg D tampers with an artifact of its own run only. Not chosen: fewer legs.

## Boundaries & Constraints

**Always:**
- Only CI, harness and docs change. Nothing under `postquality/`, `src/` or `bin/` changes (code freeze during the WordPress.org review). A finding in shipped code is recorded for a ticket, never fixed here.
- Commits use the types `ci`, `test`, `docs` and `chore` only; a `feat:` or `fix:` would open a release PR during the freeze.
- The scan reads the Free zip the build job recorded. In its own job, once the digest matches, it unzips it to `${{ runner.temp }}/freemius-free/postquality`. Its slug is that folder's name, `postquality`, the one the `wporg` job requires the listing's slug to be.
- Every `uses:` this story adds is pinned by a 40-hex commit.
- The scan step's pin and inputs equal `ci.yml`'s "Free build Plugin Check" job's, `build-dir` aside, read from that file (Decision 1 as renegotiated).
- The scan job has `permissions: {}`, no secret and no checkout.
- Write permission is held only by the publish job (`package`) and, as today, by release-please's job.
- Every checkout that no later `git` call needs sets `persist-credentials: false`.
- The publish job attaches only a file whose sha256 equals the build job's output. Job outputs it reads come from the `build` and `release-please` jobs only.

**Never:**
- No change to the "Check the Free build Freemius generated" script (its comparison with `bin/build-free.php`), the Freemius step and its re-run guard, the publish-last order, or what a red step leaves (a draft, its tag, no zip). These steps move into the `build` job unchanged.
- Bug 136's publish step keeps its script byte for byte; only its `env:` values change, from `steps.*` to `needs.build.outputs.*` and the verified download. Row 9 is updated for those lines alone.
- No change to the `wporg` job; Row 12 (story 96's guards) stays as it is, and green. No new occurrence of the word "secrets" in `release.yml`.
- No change to `ci.yml`'s Plugin Check jobs or their arguments, and no CI `strict` (owner, 2026-11-16).
- The agent triggers no workflow by hand and creates no tag, release, secret or environment; nothing runs against wordpress.org or Freemius.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|--------------|---------------------------|----------------|
| Clean build | Release run; the scan finds nothing in the Free build | The scan prints its Success line and passes; the guard passes; the log shows the Plugin Check version; `package` verifies the digest and publishes; `wporg` follows, as today | none |
| `ERROR` | A finding of type `ERROR` | The scan job goes red. Annotations give file, line and code (at most 10 per level; the log group and the `plugin-check-results` artifact hold every finding). The guard is skipped, and the `package` job with it, so the release stays a draft with its tag and no zip, and `wporg` is skipped. The Free build artifact is kept | Fix in the source, ship as the next patch (`/release` step 8) |
| Tampered artifact | The zip `package` downloads is not the one `build` recorded (replaced, deleted or altered after the build) | `package` fails at the digest check, or at the download by ID, before anything is attached; the release stays a draft | Report to the owner; never publish by hand from that run |
| Bug 125's findings | 4.0.0's case: 22 translator notes, 10 escapes | Reported as 32 `ERROR` (no severity options), so as `ERROR` | As `ERROR` |
| `WARNING` only | Warnings, any severity | The scan passes, each warning annotated in the log; the guard passes (the results file holds them); the release publishes (Decision 1 as renegotiated) | none: read them in the log |
| Scan did not report | The results file holds neither a `FILE: ` nor a `Success: ` line: empty (a silent run, as runs 48092246208 and 48094864505 showed) or unparsable | The guard goes red; `package` and `wporg` are skipped; the draft stays | Re-run the failed jobs; a second such run is reported to the owner |
| Free check red | The existing check fails (in `build`) | `scan` and `package` are skipped; as today | As today: "Re-run failed jobs" re-runs `build` (Freemius finds the version and uploads nothing), then `scan` and `package` with the new run's digest |
| Scan cannot run | wp-env, Docker or the Plugin Check download fails | The scan job goes red, as `ERROR`; the guard is skipped | "Re-run failed jobs" re-runs `scan` and then `package` on the same build: `build`'s outputs and artifact are kept, Freemius is not called |
| Notes missing (bug 136) | The publish step finds no notes | `package` goes red before the upload; the draft stays | "Re-run failed jobs" re-runs `package` alone: it downloads and verifies the same artifact against the same digest |
| Manual dispatch | No release | `build` runs (the zip as an artifact, no Freemius); `scan` is skipped; `package` runs with every step skipped, so `wporg`'s `needs.package.result == 'success'` still holds for a dispatch naming `wporg_version` | none |

</frozen-after-approval>

## Code Map

Line numbers are those of `feat/131-directory-scan-after-136` at `6dd910b`, the state as built before this plan change. They are re-read after the replay onto the main that carries chore 162.

- `.github/workflows/release.yml`
  - L1–58, the header. The story-131 sentence (L16–18) is rewritten for the three jobs. Bug 136's paragraph (L19–30) is kept, with "the publish step" now said to run in the `package` job.
  - L73–86, `release-please`: unchanged. Its permissions (`contents`, `issues` and `pull-requests: write`) are what release-please-action needs to open the release PR, tag and draft the release; they are left as they are. No checkout.
  - L88–327, today's `package`. It becomes two jobs:
    - **`build`**: the job key changes, its steps L97–299 stay in order, and its permissions go from `contents: write` to `contents: read`. On L97, `actions/checkout@v7` gains `persist-credentials: false`; nothing in the job calls `git`.
      - The Freemius step (L144–235), the Pro upload (L237–244), the Free check (L247–292) and the Free upload (L294–301): byte-identical, except that the Free upload gains `id: free_upload`.
      - A new step "Record the Free build's digest" goes between the Free check and the Free upload, with the Free check's `if`.
      - The job gains `outputs:` for `version`, `file`, `free`, `free_artifact_id` and `free_sha256`.
    - **`scan`**: new. The two story-131 steps (L303–320) move into it, after a download and a digest check of their own.
  - L329–364, bug 136's publish step, in the new **`package`** job. Only its `env:` changes: `ZIP` and `NOTES` read `needs.build.outputs.*`; `FREE_ZIP` points at the verified download. The `run:` script stays byte for byte.
  - L366–421, `wporg`: byte-identical. It keeps `needs: [release-please, package]` and `needs.package.result == 'success'`, which is why the publish job keeps the key `package`.
- `.github/workflows/ci.yml` L164–195, the `free-build` job: untouched. Its Plugin Check step (L191–195) is the configuration the scan mirrors. `plugin-check` (L142–162) has the same pin, and Row 13 checks that the two are equal.
- `tests/harness/release-header-harness.php` (94 checks at `6dd910b`)
  - Row 9 (bug 136, L212–284): `$package_job` (L234) now captures the publish job. Two pins change (Tasks); every pinned line of the script stays.
  - Row 10 (L286–311): unchanged. Its lines (`F="$RUNNER_TEMP/freemius-free/postquality"`, the `FREE_ROOTS` test, and the Pro root's `grep` between the Freemius step and the Free check) stay in `build`, in the same order.
  - Row 12 (L334–416): unchanged. The `wporg` job is byte-identical, and the file still names `secrets.FREEMIUS_API_TOKEN` once and `secrets.SVN_PASSWORD` twice.
  - Row 13 (L418–end): rewritten for the three jobs (Tasks).
- The third-party actions, read 2026-12-08:
  - `actions/download-artifact`: tag `v8` is `9000827ccba6bdab643e8b6fd33ac0654aef8333` (latest release v8.0.2; the implementer pins the release tag's commit).
    - Inputs `artifact-ids` ("Either `artifact-ids` or `name`") and `merge-multiple`.
    - `digest-mismatch`, default `error`: the service's own digest of the artifact, recorded at upload, so a replaced artifact carries its own.
    - Without `github-token` it downloads from the current run with the runtime token.
  - `actions/upload-artifact`: tag `v7` is `cf430e030ddbb5b0abf93d22962f4752f3646cd9` (latest v7.0.2).
    - `overwrite` "If true, an artifact with a matching name will be deleted before a new one is uploaded".
    - Outputs `artifact-id` and `artifact-digest`.
  - `actions/checkout`: tag `v7` is `3d3c42e5aac5ba805825da76410c181273ba90b1` (v7.0.1, the pin `wporg` already uses). `persist-credentials` defaults to true.
  - Plugin Check 2.2.0 (`6991fc47…`), `includes/CLI/Plugin_Check_Command.php`:
    - Each result file is printed as `FILE: <name>` through `WP_CLI::line` (L742–744).
    - A clean run prints `WP_CLI::success( 'Checks complete. No errors found.' )` (L332–335, message L826–827), which WP-CLI prefixes with `Success: `.
    - Whether that label carries color codes when piped through wp-env has not been seen yet: every run so far had findings. Proof leg A shows it.
- Records:
  - `.claude/skills/release/SKILL.md`, steps 4, 5 and 8 (L13, L14, L27 at `6dd910b`);
  - `docs/distribution.md` L108;
  - `AGENTS.md` L30 and its marker note L4;
  - `memory/delivery-pipeline.md` L55–96;
  - `memory/lifecycle.md` L13;
  - `memory/MEMORY.md` L18.

## Tasks & Acceptance

**Built before this plan change** (kept as history; `feat/131-directory-scan-after-136`):
- [x] `2ac31b8` `ci(release)`: the scan step with CI's configuration and the guard, both inside `package`. Superseded by the job split below.
- [x] `b145eab` `test`: Row 13 for those two steps, 8 checks. Superseded by the rewrite below.
- [x] `4efd698` `docs`: the records for that design. They are rewritten below.
- [x] Criterion 4, the scan itself, shown in run 48100210914 in a throwaway job:
  - 4.0.0's Free asset fails with bug 125's 32 errors;
  - 4.0.9's has no `ERROR` but the external `Tested up to` one, ruled out by the coordinator on 2026-12-08;
  - the guard goes red on an empty scan.

  The first proof (48092246208) did not show it: the scan printed nothing, which led to the diagnosis. What that run did and did not show is in Implementation Notes.

**Execution, after this plan change is approved** (on a fresh branch after chore 162's replay, see the last task):
- [x] `.github/workflows/release.yml`, the job split (Design Notes, "The three jobs", gives the target):
  - `build`:
    - today's `package` steps through "Upload the Freemius Free build", in order;
    - `permissions: contents: read`;
    - its checkout with `persist-credentials: false`;
    - the new step "Record the Free build's digest" (`id: free_digest`, the Free check's `if`) between the Free check and the Free upload;
    - `id: free_upload` on the Free upload;
    - `outputs:` `version`, `file`, `free`, `free_artifact_id`, `free_sha256`.
  - `scan`:
    - `needs: [release-please, build]`, `if: needs.release-please.outputs.release_created == 'true'` and `permissions: {}`, with no checkout;
    - its steps: the download by `artifact-ids` (`actions/download-artifact` pinned by commit); "Check the Free build's digest and unzip it"; the scan step as built (same name, pin and `with:`); then the guard.
  - The guard's script becomes `grep -qE '^(FILE: |Success: )' "$RUNNER_TEMP/plugin-check-results.txt" || { echo "::error::Plugin Check did not report: no result and no Success line (story 131)"; exit 1; }`.
  - `package` (the key is kept for `wporg`; display name "Publish the release"):
    - `needs: [release-please, build, scan]`;
    - the `if` `!cancelled() && needs.build.result == 'success' && (github.event_name == 'workflow_dispatch' || needs.scan.result == 'success')`;
    - `permissions: contents: write`;
    - its steps, each with the release `if`: checkout of the tag (pinned by commit, `persist-credentials: false`); the download by `artifact-ids`; "Check the Free build's digest"; bug 136's publish step with the new `env:` values.
  - The header paragraph is rewritten for the three jobs.
- [x] `tests/harness/release-header-harness.php`:
  - **Row 9 (bug 136's), exactly these pin changes, and nothing else:**
    - L226, the check "the publish step's env takes steps.freemius.outputs.free" (a regex), becomes the exact line `FREE_ZIP: ${{ runner.temp }}/free-zip/${{ needs.build.outputs.free }}`, labelled "the publish step's env takes the Free build the package job downloaded and verified".
    - L233, `NOTES: docs/release-notes/${{ steps.zip.outputs.version }}.md` becomes `NOTES: docs/release-notes/${{ needs.build.outputs.version }}.md`.
    - Docblock L25, "takes steps.freemius.outputs.free", becomes "takes the Free build the package job verified".
    - Unchanged:
      - the publish step's `if` pin;
      - the "after the Free check" order (the `build` job precedes `package` in the file);
      - `$package_job` (L234), which now captures the publish job;
      - the "no `continue-on-error` on the publish step or the `package` job" check;
      - `--draft=false` once;
      - every script block (L236–282).
  - **Row 10**: unchanged (Code Map).
  - **Row 12**: unchanged (Code Map).
  - **Row 13**, rewritten. Docblock first, then the checks:
    - **Shared helpers.** A job's text is its key's block. A step's lines are every non-blank line of its chunk down to the next step, minus the comment lines at the step indent that belong to the next step. A key is any line at the step's key indent (8 spaces), with surrounding quotes stripped, so `"continue-on-error": true` counts. Steps are compared line by line against an expected list, so a folded `if:` continuation or an extra key turns red.
    - **The jobs.** The job keys are, in order, exactly `release-please`, `build`, `scan`, `package`, `wporg`. Each new job's head (`needs`, `if`, `permissions`, `outputs`) is compared whole. No `continue-on-error`, quoted or not, appears at job or step level in `build`, `scan` or `package`. No `secrets.` and no `github.token` appear in `scan`.
    - **`build`.**
      - `permissions` is exactly `contents: read`.
      - Its checkout carries `persist-credentials: false` and the tag ref.
      - "Record the Free build's digest" comes directly after "Check the Free build Freemius generated", and directly before "Upload the Freemius Free build", which carries `id: free_upload`. Its lines are compared whole.
      - The five outputs are compared whole.
    - **`scan`.**
      - `permissions` is exactly `{}`, `needs` is exactly `[release-please, build]`, and the `if` is exact.
      - No `actions/checkout` appears in it.
      - The steps, in order and adjacent: download, digest-and-unzip, scan, guard. Each is compared whole.
      - The download's `uses:` is a 40-hex pin, with `artifact-ids: ${{ needs.build.outputs.free_artifact_id }}` and the path.
      - The digest line is `echo "$SHA256  $RUNNER_TEMP/free-zip/$FREE" | sha256sum -c -`, and the root check names `postquality`.
      - The scan step:
        - `uses:` equals the literal `wordpress/plugin-check-action@10857da14b6c2246d15402b3e69f777edcf8c12e` and `ci.yml`'s `free-build` pin, and `ci.yml`'s two pins are equal;
        - its `with:` keys come from the allow-list `repo-token`, `build-dir`, `exclude-directories`;
        - its `with:` lines equal `ci.yml`'s `free-build` Plugin Check `with:` lines, read with the same `[^\s#]` rule on both sides, `build-dir` aside, plus the two lines of its own;
        - a block or folded value (`|`, `>`) on either side turns red.
      - The guard's one script line is the `grep -qE` line above.
    - **`package`.**
      - `needs` is exactly `[release-please, build, scan]`, the `if` is the folded string compared whole, and `permissions` is exactly `contents: write`.
      - The steps, in order: the checkout (pinned, `persist-credentials: false`, `ref` = the tag, the release `if`), the download, the digest check, then the publish step.
      - The digest check comes directly before the publish step, and its lines are compared whole.
      - The publish step's `GH_TOKEN`, `TAG` and `ZIP` bindings are exact. Row 9 owns `NOTES` and `FREE_ZIP`.
    - **The checkouts.** Every `actions/checkout` in `release.yml` sets `persist-credentials: false`.
  - **The mutations.** One edit per check, turning exactly that check red (as in this story so far). The review's reproduced holes are among the edits:
    - a quoted `"continue-on-error": true`;
    - `"shell": …`;
    - `&& false` folded under `if:`;
    - a step inserted between the Free upload and the scan;
    - `ignore-errors: true`, `checks: …`, or another 40-hex pin added to both files;
    - and also: the digest step dropped or moved after the publish; `permissions: { contents: read }` on `scan`; a `secrets.` reference in `scan`; `persist-credentials` dropped on any checkout.
- [x] Proof, Decision 3's mechanism (throwaway workflow in its own commit, removed by a later commit; every job `permissions: {}`; no secret, no environment; assets checked against their release sha256). Its legs are in Verification.
- [x] Records:
  - `/release` step 4: on merge day, compare api.wordpress.org's current major with `Tested up to`, and have the latest PR's "Free build Plugin Check" green before merging the release PR (WordPress 7.2's release on 2026-12-08 is the example).
  - `/release` step 5: the three jobs and "Re-run failed jobs" (never all jobs). A hand publish only from a run whose scan and guard were green and whose `package` failed after its digest check; otherwise ship the next patch.
  - `/release` step 8:
    - the scan job's log: the version, the verdict and the guard;
    - annotations show at most 10 per level; the "Run Plugin Check" log group and the `plugin-check-results` artifact hold every finding;
    - a Freemius version orphaned by a red scan, a red guard or a red Free check stays pending and is never set Released (Open Question 2).
  - `docs/distribution.md` L108 and `AGENTS.md` L30 (marker note): the order names `build` → `scan` → `package`.
  - `memory/delivery-pipeline.md`:
    - the three jobs and what `package` trusts;
    - "Warnings fail neither" instead of "looser on warnings";
    - the token statement narrowed to what is true: the action gets no `repo-token`, and the `scan` job's `GITHUB_TOKEN` has no permission, but `ACTIONS_RUNTIME_TOKEN` is in every job;
    - the entry trimmed where it repeats this plan;
    - the silent first run of the form's command, with its run ids, cause open.
  - `memory/lifecycle.md` L13: Row 13 ties the scan's pin and inputs to `ci.yml`'s `free-build` step and checks that `ci.yml`'s two pins are equal. The new SHA pins (`download-artifact`, the publish job's checkout) are bumped with the rest.
  - `memory/MEMORY.md` L18: the three-job order.
- [x] Replay: chore 162 (`Tested up to: 7.2`) merges first. Then, as the house rule says, a fresh branch from the new main, this story's commits cherry-picked without the throwaway pairs, and the Plan Change Log noting it. Never force-push.

**Acceptance Criteria:**
- Given the PR, when the harness sweep runs (CI on 8.1 and 8.3, locally on 8.3), then every harness is green, Row 12 is unchanged, and Row 9 changes only by the two pins listed above.
- Given the diff, when it is read against main, then:
  - `git diff --stat main -- postquality src bin` is empty;
  - the Freemius step, the Free check step and the `wporg` job are byte-identical;
  - the publish step differs only in its `env:` lines;
  - `ci.yml` is unchanged at merge.
- Given the throwaway proof run, when its legs finish (Verification), then:
  - the clean build is green end to end;
  - the `ERROR` build is red at the scan, with `package` skipped;
  - the unreported scan is red at the guard, with `package` skipped;
  - the tampered artifact is red in `package` before any publish step.
- At the first release after the merge (hitl):
  - the scan job shows the Plugin Check version, a green verdict and a green guard;
  - `package` logs the digest's `OK` and publishes;
  - `wporg` follows, waiting for the owner's approval as story 96 set it.
- This build ends `built`. The story is `done` after that release (hitl).

## Implementation Notes

- The session runs from the workspace root, so the workflow is applied by hand, subagents in place of the skill's dispatches. An Opus subagent ran the plan phase in the worktree `wt-131-directory-scan` and stopped at the checkpoint. Two Opus subagents read the third-party sources, which are pinned in the Code Map.
- Sequencing: bug 136 touches `release.yml` too and merges first. 131's build starts on a fresh branch from the new main, cherry-picking this plan's commit; never force-push. The two share no hunk by design, but some sit next to each other:
  - the header: 136 edits L19–25, 131 edits L11–17;
  - the new step sits just above 136's publish step;
  - the harness docblock;
  - `memory/MEMORY.md` L18.
  Resolve these at the replay.
- Checkpoint (owner, 2026-12-08, through the coordinating session): the plan is approved and kept whole (size gate: keep the full plan). The four Open Questions are answered with option A each; the answers are Decisions 1–4 in the frozen block, and the Open Questions section is gone (its reasoning stays in `4784713`, the plan at its checkpoint, cherry-picked as `01f252b`).
- Implementation (2026-12-08) by an Opus subagent acting as step 03's implementer, directly from this plan (the coordinator's dispatch stood in for step 03's own; the subagent did not dispatch another). Step 03 says "no push"; the coordinator's brief overrides it (push and a draft PR), as in stories 96 and 160.
- Commits on `feat/131-directory-scan-on-main`:
  - `b1ffba1` `chore(tickets)`: the checkpoint's Decisions;
  - `7e5d523` `ci(release)`: the step and the header sentence;
  - `a16df29` `test`: Row 13;
  - `558d965` `ci`: the throwaway proof job, alone in its commit;
  - `43bf273` `docs`: the records;
  - `c85b633` `chore(tickets)`: the status and the ticked tasks;
  - draft PR #78.
- `release.yml`: two hunks against `adfa961`, the header line (L16 becomes L16–18) and a pure insertion after L295. So the Free check, the Freemius step, the publish step and the `wporg` job are byte-identical, and `ci.yml` is unchanged. The step's `uses:` is spelled as `ci.yml` spells it, lowercase `wordpress/`, so Row 13 compares the two strings exactly.
- Row 13 checks one thing beyond the task's list: the publish step's `if` holds no status function (`always`, `failure`, `cancelled`, `success`). That check is what covers the matrix rows "`ERROR`" and "Scan cannot run" (a red scan skips the publish step). It finds the publish step by its `--draft=false`, not by its name, so bug 136 can rename it.
- Verification (2026-12-08):
  - **YAML.** PyYAML parses `release.yml`: jobs `release-please`, `package`, `wporg`; the new step's `with` reads as written.
  - **actionlint** 1.7.12 (`uvx --from actionlint-py`, shellcheck off): no finding on `release.yml`, `ci.yml` or the throwaway workflow.
  - **Harness sweep** on PHP 8.3.32: all 27 files green. `release-header-harness.php` has 83 checks, 76 before; Row 13 adds 7, and Row 12 is unchanged.
  - **Row 13, mutation-tested.** Fourteen edits to `release.yml` or `ci.yml` each turned their target check red, and both files were restored byte for byte (same sha256 before and after). The edits:
    - a second mention of the step's name;
    - the step renamed;
    - the step moved before the Free build's upload;
    - `continue-on-error` added;
    - the `if` loosened with `always()`;
    - another commit in the step's `uses:`;
    - `ci.yml`'s first pin moved;
    - `strict: false`;
    - a `slug` added;
    - `exclude-directories: vendor` added;
    - `include-low-severity-errors` dropped;
    - `error-severity: 5`;
    - `build-dir: ./postquality`;
    - the publish step's `if` with `always()`.
  - **`git diff adfa961 HEAD -- postquality src bin`**: empty. **`git diff --check`**: clean. **`tickets.py status`**: exit 0, story 131 `in-progress`.
- **Criterion 4's proof (2026-12-08): the throwaway job contradicts the plan, and the build halts here.**
  - **The run.** Workflow `story-131-scan-proof.yml`, run 48092246208 on PR #78's head `c85b633`; jobs 147568726845 (v4.0.0) and 147568726015 (v4.0.9). The job had `permissions: {}`, no secret and no environment. Each asset matched its release's recorded digest (`sha256sum -c`: OK):
    - `post-quality-manager-4.0.0.zip`, `776cd175f513597c0282cdaaedd47a6a6b9f320c29710c3a28c1bc28d1b14c3b`, root `post-quality-manager/`;
    - `postquality-4.0.9.zip`, `c757b8f93a73cb595fe9ceec7d6f7f2c0b45af595be1b4c27b1ed60232d4ab76`, root `postquality/`.
  - **Plugin Check version.** 2.2.0 on both legs (the "Debugging information" group's plugin list: `plugin-check active none 2.2.0`), in wp-env with WordPress latest, PHP 8.3.37 and WP-CLI 3.0.1.
  - **The command.** Both legs ran `wp plugin check <slug> --format=json --exclude-checks=prefixing --categories=plugin_repo --exclude-files=.wp-env.json --error-severity=7 --warning-severity=6 --include-low-severity-errors --require=./wp-content/plugins/plugin-check/cli.php`, and the action processed the results with `STRICT: true`. The slugs were `post-quality-manager` and `postquality`.
  - **Verdict per asset.**
    - v4.0.0: the step is green, but the plan expected red with bug 125's 32 `ERROR_LOW_SEVERITY` findings. The scan took 0.635 s, and its results file (`plugin-check-results` artifact 16181896562) is 0 bytes.
    - v4.0.9: the step is green. The scan took 0.487 s, and its results file (artifact 16182262691) is 0 bytes.
    - The only annotation on each job is a warning, "Failed to post/update comment: … Resource not accessible by integration": the action's PR comment, refused for lack of permission.
  - **What the empty file means** (sources at the pins of the Code Map):
    - Plugin Check prints "Success: Checks complete. No errors found." to stdout when it finds nothing (`Plugin_Check_Command.php` L332–335). An empty stdout therefore means it found something, but the severity filter (applied at L344–391, defined at L940–959) removed every result. Only a `WARNING` below severity 6 is dropped, because `--include-low-severity-errors` keeps every `ERROR`.
    - So on 4.0.0's asset, in this environment, Plugin Check reported none of the `ERROR`s bug 125 recorded (22 `WordPress.WP.I18n.MissingTranslatorsComment`, 10 `WordPress.Security.EscapeOutput.OutputNotEscaped`).
    - The action's `main.ts` (L21–49) parses an empty file as no results and sets no failure: only a missing file fails (L21–23). So the step passes whenever Plugin Check prints nothing.
  - **Against CI on the same PR** (run 48092245876, job 147569532293 "Free build Plugin Check"): the same action and wp-env, on CI's own Free tree inside the workspace, with CI's arguments (all categories, `--exclude-directories=vendor`, no severity options). That scan took 8.808 s and printed 20 `WARNING`s.
  - **The cause is not established.** The two runs differ in the arguments (the form's category, exclusion and severity options) and in where the plugin folder sits: `$RUNNER_TEMP`, outside the workspace where wp-env's config lives, against `build/free/` inside it. The sub-second scan suggests the PHPCS-based checks (`i18n_usage`, `late_escaping`, `plugin_review_phpcs`) ran on no file or did not run, but nothing in the log shows which. Reading the CLI and the runner at the pin (`get_checks_to_run()`, `Check_Categories::filter_checks_by_categories()`, the argv parsing) showed nothing that would drop them.
  - **Consequence.** As built, the release step could pass a Free build that carries bug 125's findings: matrix rows "`ERROR`" and "`ERROR_LOW_SEVERITY` only" are not shown, and may not hold. Per step 03's matrix audit, an expectation is never edited to match, so the build halts here for the owner's decision.
    - Nothing was changed to make the proof pass. The step, Row 13 and the records stay as built.
    - The throwaway job was removed by its own commit after this record, as Decision 3 says.
    - Possible next moves, for the owner: a diagnostic throwaway run that separates the two differences (the form's arguments on CI's own Free tree in the workspace; CI's arguments on the extracted 4.0.0 asset); a guard that fails the step on an empty results file; or Decision 1's option C (the command run directly, its output parsed).
- Matrix audit (step 03), row by row:
  1. Clean build: Row 13 (the step and its place). A clean verdict looked the same as the empty results above, so this row is not shown either.
  2. `ERROR`: not shown, see the proof.
  3. `ERROR_LOW_SEVERITY` only: not shown; 4.0.0's case passed.
  4. `WARNING` only: Row 13 pins `strict: true`; `main.ts` L30–33 fails on any result with `strict`. Not run.
  5. Free check red: Row 13 pins the `if` with no status function and the order after the check.
  6. Scan cannot run: Row 13's keys check (no `continue-on-error`) and the publish step's `if`.
  7. Manual dispatch: Row 13 pins the `if` on `release_created`.
- Status (at that point): `in-progress`, halted before step 04, with criterion 4 not met. Superseded by the rebuild below.
- **The diagnosis (2026-12-08, the coordinator's request under Decision 3).**
  - **The action's source first.** `action.yml` L94 resolves `build-dir` with `realpath` and L114 maps that absolute path into `.wp-env.json`. Nothing joins it to `GITHUB_WORKSPACE`, so the source did not rule out a folder in `$RUNNER_TEMP`.
  - **The run.** Throwaway workflow `story-131-scan-diagnosis.yml` (commit `f758f05`, removed by its own later commit), run 48094864505 on head `f758f05`. Four matrix legs on v4.0.0's Free asset, sha256 `776cd175…1c3b`, `sha256sum -c` OK. Each leg had `permissions: {}`, `repo-token: ''`, no secret and no environment.
  - **After each scan,** a step with `if: always()` read the action's results file and counted the PHP files the cli container sees. It then ran six probes in the same wp-env, each with one argument group: the form's full set; `--categories=plugin_repo`; `--exclude-checks=prefixing`; the three severity options; `--checks=i18n_usage`; and none.

  | Leg | Arguments | Folder | Action's scan | Results file | Types | PHP files seen in the container |
  |---|---|---|---|---|---|---|
  | 1 (job 147578110596) | form | `$RUNNER_TEMP` | 0.691 s | 0 bytes | none | 160 |
  | 2 (job 147578110629) | form | workspace | 0.629 s | 0 bytes | none | 160 |
  | 3 (job 147578110552) | defaults | `$RUNNER_TEMP` | 9.625 s | 20,824 bytes | 32 `ERROR`, 40 `WARNING` | 160 |
  | 4 (job 147578110105) | defaults | workspace | 8.134 s | 20,824 bytes | 32 `ERROR`, 40 `WARNING` | 160 |

  - Legs 3 and 4 found the same codes:
    - 22 `WordPress.WP.I18n.MissingTranslatorsComment` and 10 `WordPress.Security.EscapeOutput.OutputNotEscaped`: the 32 `ERROR`s, bug 125's;
    - and the `WARNING`s: 17 `WordPress.DB.DirectDatabaseQuery.DirectQuery`, 16 `…NoCaching`, 2 `…SchemaChange`, 1 `WordPress.DB.SlowDBQuery.slow_db_query_meta_key`, 2 `WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound`, 1 `WordPress.Security.NonceVerification.Recommended`, 1 `PluginCheck.CodeAnalysis.AIProvider.DirectIntegration`.
  - Legs 3 and 4 went red (the action fails on `ERROR` without `strict`), as expected for 4.0.0.
  - **The probes,** identical within each pair of legs:
    - Legs 1 and 2 ran them after an empty form scan. The form's full set took 4.6 s and 5.9 s and printed 32 `ERROR_LOW_SEVERITY` (13,125 bytes). Categories alone: 32 `ERROR` and 38 `WARNING`. Exclusion alone: the same. Severity options alone: 32 `ERROR_LOW_SEVERITY` and 2 `WARNING`. `i18n_usage`: 22 `ERROR`. None: 32 `ERROR` and 40 `WARNING`.
    - Legs 3 and 4 ran them after a full default scan. The form's full set took 0.8 s and 0.7 s with 0 bytes, and the five other probes printed the same as in legs 1 and 2.
  - **Outcome: neither of the brief's two branches.**
    - The folder's place is not the cause: legs 1 and 2 match, legs 3 and 4 match, and the container saw all 160 PHP files in every leg.
    - The form's arguments are not the cause as such: the identical command found bug 125's 32 on a second run in the same environment.
    - What the data shows is that **the first run of the form's command in a wp-env exits 0 with no stdout and no stderr in under a second**, whether it is the first scan in that environment (legs 1, 2) or follows a full default scan (legs 3, 4). The release step runs once in a fresh wp-env, so it always gets that silent run.
    - By the brief, "anything else" stops the build.
  - **Not established: the mechanism.** Plugin Check's `cli.php` copies its `object-cache.php` drop-in on `after_wp_config_load` and removes it in `after_invoke`. The drop-in hooks the runner's `prepare()` on `muplugins_loaded` (`Plugin_Request_Utility::initialize_runner()` L110–129), and `prepare()` sets up the runtime environment only when the check set holds a runtime check (`Abstract_Check_Runner.php` L383–425). A silent exit that skips `after_invoke` would leave the drop-in in place for the next run, which fits the data, but nothing here proves it.
  - **For the owner, unbuilt:**
    - a guard that fails closed on an empty results file, as (a) below;
    - the scan run twice in the step, keeping the second (a workaround of unknown cause);
    - Decision 1's option C, the command run directly and its output parsed;
    - a report to Plugin Check upstream.
- **(a) Fail-closed on an empty results file, for the coordinator's decision (unbuilt).**
  - The action writes its results to `${{ runner.temp }}/plugin-check-results.txt` (`action.yml` L189) and leaves the file there. Run 48094864505's following step read it (0 and 20,824 bytes), so a later step of the same job can read it.
  - The action has no input that fails on empty output: `main.ts` L21–23 fails only on a missing file.
  - The smallest guard is one step right after the scan:
    ```yaml
          - name: The scan printed something
            if: needs.release-please.outputs.release_created == 'true'
            run: test -s "$RUNNER_TEMP/plugin-check-results.txt" || { echo "::error::Plugin Check printed nothing: the scan did not report (story 131)"; exit 1; }
    ```
  - A clean scan prints "Success: Checks complete. No errors found.", so a clean build still passes. An empty file also arises when every result is a `WARNING` below severity 6, which the form shows as clean, so the guard is stricter than the form there.
  - With today's behaviour, it would turn every release red until the silent first run is fixed. Row 13's keys check would need the step named and pinned.
- **(b) No write token for the action (built).**
  - Every diagnosis leg passed `repo-token: ''`. The composite received it empty (`INPUT_REPO_TOKEN:` empty in the "Process results" env), the action logged "No GitHub token provided, skipping PR comment", and the scans behaved as with the token (legs 1 and 2 as run 48092246208).
  - So the step now passes `repo-token: ''` (`85daa84`), and Row 13's exact `with:` list pins it (`ec24979`).
  - (On `feat/131-directory-scan-after-136` these two commits are `6dbd8c2` and `b58dd6e`.)
  - Two more mutations went red: the line dropped, and `repo-token: ${{ github.token }}`. That makes 16, and the harness still has 83 checks (Row 13 compares the whole list).
- **The rebuild (2026-12-08, Decision 1 as renegotiated), on `feat/131-directory-scan-after-136` from main `e8a39ca`, draft PR #81** (PR #78 is superseded; its body says so, and closing it is the owner's):
  - `2ac31b8` `ci(release)`:
    - The scan step is renamed "Scan the Free build with Plugin Check, as CI does". Its `with:` is `repo-token: ''`, `build-dir: ${{ runner.temp }}/freemius-free/postquality` and `exclude-directories: vendor`, which is `ci.yml`'s Free build step with `build-dir` swapped and the empty token added.
    - The guard step "The scan printed something" follows it. The guard's run is a block scalar, because the line's `": "` is not valid in a plain YAML scalar.
    - The header sentence and the step comment say the same.
  - `b145eab` `test`: Row 13 rewritten, 8 checks (7 before; the publish step's `if` check is dropped because bug 136's Row 9 pins that `if` exactly), so the harness has 94 checks.
    - The checks: both names once; the order Free check → upload → scan → guard (directly) → publish; the scan's keys and the guard's keys (no `continue-on-error`); the Free check's `if` on both; the guard's one-line script; the scan's `uses:` equal to `ci.yml`'s Free build step's; its `with:` equal to that step's, `build-dir` aside, plus the folder and the empty token (so no `strict`).
    - 17 mutations each turned their target check red, and both files were restored byte for byte. The edits:
      - the scan's name repeated;
      - the guard renamed;
      - the scan moved before the upload;
      - a step between the scan and the guard;
      - `continue-on-error` on the scan;
      - `continue-on-error` on the guard;
      - `always()` in the scan's `if`;
      - `always()` in the guard's `if`;
      - `test -f` for `test -s`;
      - a trailing `true` line;
      - another commit in the scan's `uses:`;
      - `ci.yml`'s Free build pin moved;
      - `strict: true` added;
      - the empty token dropped;
      - `exclude-directories` dropped;
      - `ci.yml`'s Free build step gaining an input;
      - `build-dir: ./postquality`.
    - All 27 harness files pass on PHP 8.3.32; actionlint and PyYAML report nothing.
  - `4efd698` `docs`: the records.
  - **The guard's `if`.** It holds no status function, so GitHub applies `success()` (GitHub docs, `expressions.md`, as read for story 96): a red scan skips it, and it never runs after a failure. The action writes the results file through a `>` redirect (`action.yml` L189), so the file exists, possibly empty, whenever the scan ran.
- **The final step's proof (2026-12-08): criterion 4 is shown, with one external ERROR recorded apart.**
  - **The run.** Throwaway `story-131-final-proof.yml` (`c4387f1`, removed by its own later commit), run 48100210914 on PR #81's head `4efd698`. Each leg ran in a fresh wp-env, with `permissions: {}`, no secret and no environment, and each asset matched its release's sha256. Plugin Check was 2.2.0 on every leg, under wp-env's latest WordPress, which is 7.2 since 2026-12-08: api.wordpress.org's version check offers 7.2.
  - **Leg 1, v4.0.0, the final step** (job 147597192109):
    - The scan took 10.307 s, and its results file is 21,328 bytes: 33 `ERROR` and 40 `WARNING`. The step went red, and the guard was skipped.
    - The `ERROR`s are bug 125's 32 (22 `WordPress.WP.I18n.MissingTranslatorsComment` and 10 `WordPress.Security.EscapeOutput.OutputNotEscaped`, each severity 5) plus 1 `outdated_tested_upto_header` (`readme.txt`, line 0, severity 7).
    - The `WARNING`s: 17 `WordPress.DB.DirectDatabaseQuery.DirectQuery`, 16 `…NoCaching`, 2 `…SchemaChange`, 1 `WordPress.DB.SlowDBQuery.slow_db_query_meta_key` and 1 `WordPress.Security.NonceVerification.Recommended` (all severity 5); 1 `PluginCheck.CodeAnalysis.AIProvider.DirectIntegration` (severity 5); 2 `WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound` (severity 6).
  - **Leg 2, v4.0.9, the final step** (job 147597191946):
    - The scan took 8.194 s, and its results file is 4,998 bytes: **1 `ERROR`** and 22 `WARNING`. The step went red, and the guard was skipped.
    - **The `ERROR`, exactly:** file `readme.txt`, line 0, code `outdated_tested_upto_header`, severity 7. The message: "Tested up to: 7.1 < 7.2. The "Tested up to" value in your plugin is not set to the current version of WordPress. This means your plugin will not show up in searches, as we require plugins to be compatible and documented as tested up to the most recent version of WordPress."
    - The `WARNING`s: 11 `WordPress.DB.DirectDatabaseQuery.DirectQuery`, 10 `…NoCaching` and 1 `PluginCheck.CodeAnalysis.AIProvider.DirectIntegration`, each severity 5.
    - No re-print finding: none of bug 125's codes and no other code error.
  - **Leg 3, v4.0.0, the form's arguments as a first run** (job 147597191447): the scan took 0.624 s, its results file is 0 bytes, and the step went green. Then **the guard went red**, with "Plugin Check printed nothing: the scan did not report (story 131)". So the guard is seen working.
  - **Criterion 4, per asset.** The external `ERROR` is counted apart from the rest:
    - v4.0.0: bug 125's 32 errors, plus the `Tested up to` error.
    - v4.0.9: 0 errors other than the `Tested up to` one.
    - Leg 3: the guard red on an empty scan.
    - Both logs name Plugin Check 2.2.0.
  - **The coordinator's ruling (2026-12-08), after the first report of this proof:**
    - The `Tested up to` ERROR is external and known: the build does not stop for it, and nothing is fixed. `postquality/readme.txt` is a shipped file under the freeze, and the owner decides on it separately.
    - The stop rule applies only to v4.0.9 ERRORs other than this one, and there are none. So criterion 4 is shown.
    - The ticket's literal "passes on the later one" does not hold while the readme says 7.1; the coordinator has the ticket amended.
  - **WordPress 7.2, a real case for the new step.**
    - On 2026-12-08, api.wordpress.org's version check (`/core/version-check/1.7/`) offers 7.2 (`upgrade` and `autoupdate`), with 7.1.5 still listed as an `autoupdate`.
    - The last green Plugin Check runs were PR #78's at 15:40 UTC. From the proof run on (48100210914, 15:59 UTC), wp-env's latest WordPress is 7.2, and `postquality/readme.txt` L5, `Tested up to: 7.1`, is an `ERROR` of severity 7 (`outdated_tested_upto_header`).
    - The directory's form flags it too, since severity 7 is not below its threshold.
    - **A release cut today would be stopped by the new step on it,** before the publish step: the step doing its job on a real case.
    - The same `ERROR` turns CI's own two Plugin Check jobs red on every PR until the header moves. On PR #81 that is run 48100210723 (jobs 147598078681, 147598078809) and, on the final head `599102b`, run 48101508928 (jobs 147602576708, 147602576755), each with the one line "Tested up to: 7.1 < 7.2. …". The coordinator saw the same on PR #80 (run 48100703614).
- Status (at that point): `in-review`, the state work awaiting step 04 carries (step 04 sets it at its start), as in story 96. The coordinating session then ran step 04's lenses on PR #81, which led to the plan change below and back to `draft`.
- **Upstream report, a draft for the owner to send (not sent).** To WordPress/plugin-check, issues:

  > **`wp plugin check` with severity, category and exclusion options prints nothing on its first run in a fresh wp-env, then reports on a second identical run**
  >
  > Plugin Check 2.2.0 (`6991fc474cefbc9867470ae272596be4ae9d1cbd`), run by `WordPress/plugin-check-action` v1.1.9 (`10857da14b6c2246d15402b3e69f777edcf8c12e`): wp-env on Docker, WordPress latest (the 7.1 branch in the first two runs, 7.2 in the third), PHP 8.3.37, WP-CLI 3.0.1, on GitHub's `ubuntu-latest`.
  >
  > Command (the one WordPress.org's upload form runs, plus the action's `--exclude-files`):
  > `wp plugin check <slug> --format=json --exclude-checks=prefixing --categories=plugin_repo --exclude-files=.wp-env.json --error-severity=7 --warning-severity=6 --include-low-severity-errors --require=./wp-content/plugins/plugin-check/cli.php`
  >
  > Observed, on a plugin with 22 `WordPress.WP.I18n.MissingTranslatorsComment` and 10 `WordPress.Security.EscapeOutput.OutputNotEscaped` errors (severity 5):
  > - The first run of this command in a fresh environment exits 0 in about 0.4–0.6 s, with nothing on stdout or stderr. We saw this seven times in three workflow runs.
  > - The identical command run again in the same environment takes 4.6–5.9 s and prints the 32 findings as `ERROR_LOW_SEVERITY`.
  > - The first run is silent even when a full `wp plugin check <slug> --format=json` ran just before it in the same environment (that one reports 32 `ERROR` and 40 `WARNING`).
  > - Each argument group alone (`--categories=plugin_repo`; `--exclude-checks=prefixing`; the three severity options) reports normally on a later run.
  > - The same happens with a single static check (`--checks=no_unfiltered_uploads`): its first run after a full scan prints nothing; after a silent run it prints `Success: Checks complete. No errors found.`
  > - Across ten observations, the silent run is the first run in an environment whose check set holds no runtime check. A full `wp plugin check` (runtime checks included) reported on its first run every time.
  > - The plugin folder's location (inside or outside the workflow's workspace) makes no difference, and the container sees every PHP file.
  >
  > Expected: the first run reports the 32 findings, or the "Success" line when there are none. A silent exit 0 reads as a clean result to wrappers such as plugin-check-action, which passes on an empty results file.
  >
  > Workflow runs (public repository vincentheimann/postquality-plugin): 48092246208, 48094864505, 48100210914, 48117428459.

- **What the proofs so far showed, and what they did not** (2026-12-08, the review's honesty patch):
  - **Shown:**
    - Run 48100210914 ran the scan step's exact inputs and the `test -s` guard in fresh wp-envs on real release assets.
    - v4.0.0 is red with bug 125's 32 errors.
    - v4.0.9 is red only on the external `Tested up to` error.
    - An empty scan turns the guard red.
  - **Not shown:**
    - The proof ran in a separate throwaway job with `permissions: {}`, not inside `package` as built.
    - Leg 1 scanned with the slug `post-quality-manager`, v4.0.0's root; the release's slug is `postquality`.
    - No run has yet shown a green scan followed by a green guard, because no clean build exists under WordPress 7.2. So the `Success:` line's exact bytes under wp-env are unseen.
    - The release workflow itself has never run with the scan.
- **The plan change of 2026-12-08** (scan isolation, the owner's "131 option 1, amend the ticket"):
  - written by the implementer subagent as the coordinator framed it, with no workflow or harness change;
  - the plan is back at its checkpoint, status `draft`;
  - the ticket is amended in the same commit series.
  - The coordinator's design frame was checked against the files and the actions' sources at their tags. Two points are added, not contradicted:
    - the publish job keeps the key `package` and must run on a dispatch with every step skipped (Open Question 1);
    - the download goes by `artifact-ids`, because a name can be re-pointed by an `overwrite` from another job.

- Checkpoint of the plan change (owner, 2026-12-08, through the coordinating session): approved and kept whole. The four Open Questions are answered with option A each; the answers are Decisions 5–8 in the frozen block, and the section is gone (its text stays in `5c03ff9`). The build starts on `feat/131-directory-scan-after-136` without waiting for chore 162; the branch is replayed once on the main that carries it, before review.

- **The build on the three-job design (2026-12-08, after Decisions 5–8),** on `feat/131-directory-scan-after-136`. The implementer subagent built directly from the plan, as before.
  - **Commits:**
    - `8a378dc` `chore(tickets)`: the approval;
    - `71ffa21` `ci(release)`: the job split;
    - `a81ce3c` `test`: Row 9's two pins and Row 13;
    - `906dad4` `ci`: the throwaway proof, alone in its commit;
    - `3924613` `docs`: the records;
    - `682fc4d` `chore(tickets)`: in progress.
  - **`release.yml` against main `e8a39ca`.**
    - Header: three sentences.
    - `package` renamed `build`, with `contents: read`, `persist-credentials: false` on its checkout and the five outputs.
    - The digest step and the upload's `id`.
    - The new `scan` and `package` jobs.
    - The publish step's `env:`. Three lines change, not the two the coordinator's message named: `ZIP` has to leave `steps.zip` too, since that step is in another job. The plan's Code Map named all three. Row 9 pins `FREE_ZIP` and `NOTES`, and Row 13 pins the whole `env:` block.
    - The publish step's script, from `run: |` to its end, hashes the same as main's: `b3fccedf8f2b1673a26fb5b23c463727b50900ed5e662f989a41c22ea87d967b`.
    - From `  wporg:` to the end of the file, the hash is `04450ba96e9d5d0d19ee4079f202957729654dd2f179a6cef4c92f5c0045157d` on main and on this branch.
    - The Freemius step and the Free check are byte-identical. `ci.yml` is unchanged.
  - **`download-artifact` v8.0.2's source at `9000827c…`** (`src/download-artifact.ts`): a download by `artifact-ids` lists the run's artifacts with `latest: true` and keeps the IDs asked for (L124–137); one artifact lands directly in `path` (L188–194). So no `merge-multiple` is needed, as leg A's `ls` shows.
  - **The harness.** All 27 files pass on PHP 8.3.32, and `release-header-harness.php` has 110 checks (94 before). Row 9 keeps its count with two changed pins; Row 13 has 24 checks, 8 before.
    - **Row 13's 30 mutations** each turned their target red, with `release.yml` and `ci.yml` restored byte for byte:
      - a quoted `"continue-on-error"` on the scan step;
      - a quoted `"shell"` on the guard;
      - `&& false` folded under the scan job's `if`;
      - `&& false` folded under the package checkout's `if`;
      - a step inserted before the scan;
      - a step inserted before the publish;
      - `ignore-errors: true` in both files;
      - `checks:` in both files;
      - another 40-hex pin in both files;
      - a multi-line value in `ci.yml`;
      - job-level `continue-on-error` on `build`;
      - `scan`'s permissions widened;
      - `build` back to `contents: write`;
      - `scan` dropped from `package`'s `needs`;
      - `package`'s `if` with `always()`;
      - `free_sha256` pointed elsewhere;
      - the package digest check removed;
      - the package digest check moved after the publish;
      - `build`'s checkout keeping credentials;
      - a secret in `scan`;
      - the job's token given to the action;
      - the build digest step removed;
      - the upload's `id` dropped;
      - the guard back to `test -s`;
      - the scan's download by name;
      - the root check dropped;
      - a checkout in `scan`;
      - Row 9's `FREE_ZIP`;
      - Row 9's `NOTES`;
      - the job order.
  - **actionlint** 1.7.12 (shellcheck off) reports nothing on `release.yml` or the two proof files.
  - **The guard's line on five fixtures:** Success → pass, `FILE:` → pass, empty → fail, garbage → fail, color-coded `Success:` → fail.
- **The three-job proof (2026-12-08, Decision 8):** run 48117428459 on head `682fc4d`. It used the throwaway caller `story-131-proof.yml` and the reusable `story-131-proof-leg.yml` (commit `906dad4`, removed by its own later commit).
  - Every job had `permissions: {}`, with no secret and no environment.
  - Each leg's stub build took v4.0.9's Free asset (sha256 `c757b8f9…ab76`, `sha256sum -c` OK). For legs A, C, D and E it set `Tested up to: 7.2` in its own copy, the current major per api.wordpress.org.
  - Plugin Check was 2.2.0 on every leg.

  | Leg | Jobs (build / scan / package) | What happened |
  |---|---|---|
  | A, clean | green / green / green | The scan took 7.3 s and printed 22 `WARNING` (11 `DirectQuery`, 10 `NoCaching`, 1 `AIProvider`) and no `ERROR`; the results file's first line is `FILE: includes/class-pqm-db.php`, so the guard passed. `build` recorded `00092e6b7b67db56ec1f64e00604f45631ce5bb7a06c6912a6198cc3be871525`; `package` downloaded by ID straight into `free-zip/`, printed `: OK`, and would attach that same sha256 |
  | B, `ERROR` | green / red / skipped | The scan took 11.1 s: 1 `ERROR` (`readme.txt`, `outdated_tested_upto_header`, "Tested up to: 7.1 < 7.2") and 22 `WARNING`; the guard was skipped, and so was `package` |
  | C, no report | green / red / skipped | The form's arguments as a first run: the results file is 0 bytes, the guard failed with "Plugin Check did not report: no result and no Success line (story 131)", and `package` was skipped |
  | D, tamper by the scan | green / green / red | After a green scan, the scan job re-uploaded `leg-d-free.zip` with `overwrite: true`: "Artifact 'leg-d-free.zip' (ID: 16191194861) deleted", and the replacement (169 bytes) took ID 16191953750. `package`'s download by the build's ID then failed: "Unable to download artifact(s): None of the provided artifact IDs were found". Nothing reached the publish step |
  | E, wrong digest | green / green / red | `package`'s digest check: "sha256sum: WARNING: 1 computed checksum did NOT match … FAILED" |

  - **Facts learned:**
    1. **A job's runtime token can delete another job's artifact in the same run.** Leg D's scan job had `permissions: {}` and still deleted the build job's artifact through `upload-artifact`'s `overwrite`. So an artifact is not a trust boundary, as the plan assumed. The trust argument holds because `package` downloads by ID and checks the sha256 from `build`'s output: a replaced artifact fails the download (leg D), and altered bytes fail the digest (leg E). Either way the release stays a draft; this is a denial, never a tampered publish.
    2. **The by-ID download** puts the single artifact directly in `path`.
    3. **The `Success:` line's bytes under wp-env piping are plain**, `Success: Checks complete. No errors found.\n` with no color codes, seen in leg C's probe. The guard matches it.
    4. **The silent run, refined.** After each scan, a probe ran `--checks=no_unfiltered_uploads` in the same wp-env. It printed nothing after a full default scan (legs A, B, D, E), and the plain `Success:` line after the form's silent run (leg C). Across the diagnosis and these runs (ten observations), the run that prints nothing is the first one in an environment whose check set holds no runtime check: the form's `plugin_repo` set, or a single static check. A set with runtime checks reported on its first run every time, CI's configuration included. So the release's scan is not exposed to it, and the guard catches it anyway. The upstream draft below is updated with this.
  - **Leg E's adjustment** (Plan Change Log): the wrong digest went to `package` only. The scan job checks the same digest first, so with a wrong `free_sha256` the leg would have stopped in `scan`, and `package`'s own check would not have run.
- **Matrix audit, the new design** (step 03):
  1. Clean build: leg A, end to end with the stubs; Row 13.
  2. `ERROR`: leg B, with `package` skipped; run 48100210914 leg 1 for 4.0.0.
  3. Tampered artifact: leg D (download by ID) and leg E (digest).
  4. Bug 125's findings: run 48100210914 leg 1 (32 `ERROR` on 4.0.0 under CI's configuration, in a standalone throwaway job with the same inputs).
  5. `WARNING` only: leg A, 22 warnings, green.
  6. Scan did not report: leg C for an empty file; the guard fixtures for garbage.
  7. Free check red: Row 13 (`scan` needs `build`, with an implicit `success()`); not run.
  8. Scan cannot run: Row 13 (no `continue-on-error`; `package` needs `scan == success`); not run.
  9. Notes missing: bug 136's Row 9; the re-run path is not run.
  10. Manual dispatch: Row 13's heads (`package`'s `if`, the steps' release `if`s); not run. It is hitl at story 96's first dispatch.
- **Left for the first real release (hitl):**
  - the real `build` job: Freemius, `artifact-id` from the real upload, the digest line;
  - the real `package` job: the tag checkout without credentials, the download, the digest, bug 136's notes step, `gh` with `contents: write`;
  - the `release-please` outputs flowing through three jobs;
  - `wporg` after the new `package`.

  The re-run paths are read only if a release needs one; the dispatch path is read at story 96's first deploy.
- Status `in-review`, the state before step 04. The coordinator replays the branch on chore 162's main before the review.
- Replayed on main after chore 162 (#82) as a new branch, `feat/131-directory-scan-on-main-162` from `11d950c`, by cherry-pick; both throwaway pairs left out (`c4387f1`/`599102b`, `906dad4`/`c164608`, each nets to nothing). The review diff starts at the replayed checkpoint `9fa1455` (was `944ff6f`).

## Plan Change Log

- 2026-12-09, the base moved for the third time: chore 162 merged (PR #82), and main is `11d950c`. A fresh branch `feat/131-directory-scan-on-main-162` was cut from it in the worktree `wt-131-on-main`, and story 131's commits were cherry-picked without both throwaway pairs (`c4387f1`/`599102b`, `906dad4`/`c164608`; each pair nets to nothing). Three conflicts, all in `memory/lifecycle.md`'s CI row, which chore 162 also changed: main's line kept, story 131's words applied to it. `944ff6f` became `9fa1455`, the base for the review's diff. Draft PR #84 replaces #81.
- 2026-12-08, the three-job proof:
  - Leg E's wrong digest goes to the stub `package` only. The `scan` job checks the same `free_sha256` before scanning, so a wrong value there would have stopped the leg in `scan`, and `package`'s own check would not have been exercised.
  - Each leg's `scan` job also ran a probe with one static check, to see the `Success:` line's bytes. Leg A could not show them: it has warnings, so its first line is `FILE:`.
  - Both changes stay inside the throwaway workflow.
- 2026-12-08, the base moved. The plan's commit `4784713` sits on `feat/131-release-runs-the-directory-scan`, cut from `f2caffd`; main moved to `adfa961` (records only: `docs/user-paths.md`, `memory/MEMORY.md` L20, `memory/user-paths.md`, the initiative files, ticket 119). By the house rule (never rebase, never force-push), the build runs on a fresh branch `feat/131-directory-scan-on-main` from `adfa961`, with the plan's commit cherry-picked as `01f252b`; the first branch stays as pushed. Every Code Map line number was re-read on `adfa961` and holds: none of the mapped files changed.
- 2026-12-08, the base moved again: bug 136 merged (PR #79), and main is `e8a39ca`. By the house rule, a fresh branch `feat/131-directory-scan-after-136` was cut from it in the same worktree, and story 131's commits were cherry-picked without the two throwaway add-and-remove pairs (`558d965`/`006a87a`, `f758f05`/`1de13e0`, which stay on `feat/131-directory-scan-on-main`):

  | Old commit | New commit |
  |---|---|
  | `01f252b` | `8524ba8` |
  | `b1ffba1` | `944ff6f` |
  | `7e5d523` | `2f44ed5` |
  | `a16df29` | `8c38340` |
  | `43bf273` | `b0c18f6` |
  | `c85b633` | `76cd55f` |
  | `a19d222` | `ec7a427` |
  | `a9e53a7` | `cfc54d6` |
  | `85daa84` | `6dbd8c2` |
  | `ec24979` | `b58dd6e` |
  | `2b0b7d2` | `08a052b` |
  | `49fa5e8` | `fcd48e4` |

  - One conflict: `memory/MEMORY.md` L18. Bug 136's line is kept whole, with story 131's insertion applied to it.
  - `release.yml`, the harness and the other records merged without conflict next to bug 136's hunks. After the replay the sweep is green: 93 checks in `release-header-harness.php`.
  - `baseline_revision` keeps its value (`b1ffba1…`), as step 03 says to preserve it. On this branch the matching replayed commit is `944ff6f53fcc4a87a74fbed6f8bbb0fc55ab4ad1`, the base for the review's diff. Diffing from `b1ffba1` would show bug 136's changes as well.
- 2026-12-08, after the review of PR #81: Decision 1 renegotiated again by the owner, on the scan's isolation ("131 option 1, amend the ticket"). The scan moves into its own job, `scan`, with `permissions: {}`. Today's `package` steps become `build`, and the publish step runs in a new `package` that verifies the Free zip's sha256 before attaching it.
  - This is a real restructure: Row 13 is rewritten for three jobs, Row 9 changes two pins, and bug 136's publish step gets new `env:` values (its script is unchanged).
  - The review's accepted patches are folded in.
  - The plan returns to its checkpoint, status `draft`, with four Open Questions.
  - The ticket is amended in the same change.
  - The implementation waits for the owner's approval, and then for chore 162's merge and this branch's replay.
- 2026-12-08, Decision 1 renegotiated by the owner (frozen block). The scan step is rebuilt to mirror `ci.yml`'s "Free build Plugin Check" step, with no `strict`. The guard step is added, Row 13 is reworked, and criterion 4 is re-proven with the final step.
- 2026-12-08, the coordinator's request (b) after the diagnosis: the scan step also passes `repo-token: ''`. This adds a `with:` line beyond the form's arguments and `strict`, and Row 13 pins it. The action uses the token only to post pull-request comments, and the package job's token has `contents: write`. The step's comment grew from two lines to three to say why.

## Review Triage Log

**Review of PR #81** (2026-12-08). The coordinating session ran the Quick and adversarial lenses at the session model, and triaged and decided the findings; they are recorded here as received.

| # | Finding | Disposition |
|---|---|---|
| 1 | The action installs unpinned code at run time (`npm -g i @wordpress/env` with caret ranges, the latest Docker images, the latest Plugin Check). As built, that code runs on the runner host (passwordless `sudo`) inside `package`. That job has `contents: write`, the token `actions/checkout` persists (L97, `persist-credentials` defaults to true), `FREEMIUS_API_TOKEN` in the worker's memory and `ACTIONS_RUNTIME_TOKEN`, and runs just before the publish step that attaches `$FREE_ZIP` from the workspace. A compromised npm release on release day could alter the zip or take the credentials, and `wporg` would deploy the altered zip to an immutable tag | Owner's decision, option 1: the scan in its own job with no permissions, the digest checked before publishing (frozen block, Design Notes) |
| 2 | The guard's `test -s` passes a file holding only garbage, and the action exits 0 on lines it cannot parse | Patch: `grep -qE '^(FILE: \|Success: )'` (Tasks; the prefixes are read in Plugin Check's source, Code Map) |
| 3 | Holes in Row 13, all reproduced at 94/94 green: a quoted key (`"continue-on-error": true`, `"shell": …`) escapes the key regex; `&& false` folded under `if:` disables both steps; a step inserted between the Free upload and the scan; `ignore-errors: true`, `checks: …` or another 40-hex pin added to both files passes | Patch: the rewrite in Tasks (keys with quotes stripped, steps compared line by line, a `with:` key allow-list, the literal pin, adjacency, the same `[^\s#]` rule on both sides, multi-line values refused), carried to the new jobs |
| 4 | Docs: `/release` steps 4, 5 and 8; memory's "looser on warnings" and its "no token" statement; the life cycle record | Patch (Tasks, Records) |
| 5 | Plan honesty: the AC4 task line contradicted itself; the matrix audit and the proof table overstated what was shown | Patch: one verdict in Tasks ("Built before this plan change"); Implementation Notes, "What the proofs so far showed"; the matrix audit is redone at implementation for the new design |
| 6 | `vendor` is ignored at any depth by Plugin Check and the Free check's `grep` (the same in CI); a second `plugin-check-results` artifact on a re-run | Deferred, recorded only (Design Notes) |

**Review of PR #84** (2026-12-09, the replay on main after chore 162; diff `9fa1455..365d1af`). The coordinating session ran the Quick lens and an adversarial lens at the session model (Opus), and triaged the findings. The adversarial lens mutated a scratch copy of the harness to prove each harness gap. Neither lens found a path that publishes a Free build that skipped the scan or differs from the scanned one. Patched in `aa5d885` and `db700b8` (harness 111/111, PR checks green on run 48257509712).

| # | Lens | Finding | Verdict | Disposition |
|---|---|---|---|---|
| 1 | Quick | `docs/distribution.md` L108 and the Upload row still gave Freemius and the Free checks to `package`; the Records task asks for `build` → `scan` → `package` | medium | Patch (`aa5d885`) |
| 2 | Quick | `/release` L8 and step 7 still said `package` deploys to Freemius, against step 5; step 7's re-run named the wrong job | medium | Patch (`aa5d885`). A skill file, but the plan's Records task already covers `/release`: a correction of facts, no new rule |
| 3 | Quick | `memory/delivery-pipeline.md` L55 still gave Freemius and the publish to `package` | medium | Patch (`aa5d885`) |
| 4 | Quick | `release.yml` L152 comment named the `package` job inside `build` | low | Patch (`aa5d885`), a direct correction |
| 5 | Quick | The Replay task unticked, no Plan Change Log entry; the Code Map's line numbers still those of `6dd910b` | low | Task and Change Log: the implementer's own replay task, done in `db700b8`. Code Map: rejected (its fix edits this plan) |
| 6 | Quick | Row 13: a job-level key placed after `steps:` in `build` falls into its last step's lines, unchecked | low | Rejected: an edit nobody makes in everyday work, and the fix needs a stricter job and step boundary than the harness's line rules |
| 7 | Adversarial | Nothing pinned what sits above `jobs:`: moving `FREEMIUS_API_TOKEN` to a top-level `env:` puts it in the scan job, harness 110/110 | medium | Patch (`aa5d885`): one Row 13 check, no `env:` or `defaults:` above `jobs:`; red on the mutation, 111/111 on the file |
| 8 | Adversarial | A two-space comment line ends the harness's view of a job, so a step after it goes unchecked (proven: a fifth `package` step swapping the asset, 110/110) | low | Rejected, with 6 and 9: deliberate edits, visible in review; the fix is a YAML parse the harness does not have |
| 9 | Adversarial | A quoted job key, or a comment after a job key, hides a job from the job-order check (proven: a `"hotfix"` job publishing through `gh api`, 110/110) | low | Rejected, as 8 |
| 10 | Adversarial | The Free check step (premium code, version, templates, the strip diff) is not pinned by any harness: neutralising it keeps 110/110, and nothing else stops premium code | medium | Deferred: the step is story 58's, untouched here (`deferred-work.md`) |
| 11 | Adversarial | A dispatch with `wporg_version` deploys a published release made before this change, never scanned at release time | medium | Deferred: story 96's path, not caused here; plan mode while `SLUG` is empty (`deferred-work.md`) |
| 12 | Adversarial | `wporg` downloads the release asset by name and only logs its sha256, never comparing it with the scanned digest | medium | Rejected here: story 161 is that ticket |
| 13 | Adversarial | The jobs holding the secret or write access use tag pins; the harness requires `actions/checkout@v7` | low | Rejected: Decision 7, the owner chose not to pin the build job's actions in this story |
| 14 | Adversarial | Plugin Check itself floats (latest on each run), so the release scan may differ from the PR's | low | Rejected: Decision 2, the latest Plugin Check is the owner's choice |

## Design Notes

**The three jobs** (the target for the plan change of 2026-12-08; `…` is today's text, unchanged):

| Job | `needs` | `if` | `permissions` | Takes | Gives |
|---|---|---|---|---|---|
| `release-please` | none | `github.event_name == 'push'` | `contents`, `issues`, `pull-requests: write` (unchanged) | the push | `release_created`, `tag_name` |
| `build` | `release-please` | today's `package` `if`: `always() && (dispatch \|\| release_created == 'true')` | `contents: read` | the tag's checkout (`persist-credentials: false`); `FREEMIUS_API_TOKEN` in the Freemius step only | artifacts: the full zip, Pro, Free. Outputs: `version`, `file`, `free` (the Free zip's name), `free_artifact_id`, `free_sha256` |
| `scan` | `release-please`, `build` | `needs.release-please.outputs.release_created == 'true'` (the implicit `success()` also needs a green `build`) | `{}` | `build`'s Free artifact by ID, and its `free`, `free_artifact_id` and `free_sha256` outputs | a verdict only: its result, and the `plugin-check-results` artifact |
| `package` | `release-please`, `build`, `scan` | `!cancelled() && needs.build.result == 'success' && (github.event_name == 'workflow_dispatch' \|\| needs.scan.result == 'success')` | `contents: write` | the tag's checkout (`persist-credentials: false`), `build`'s Free artifact by ID, `build`'s outputs, `scan`'s result | the published release |
| `wporg` | `release-please`, `package` (unchanged) | unchanged | `contents: read` (unchanged) | unchanged | unchanged |

```yaml
  build:                                    # today's package job, renamed
    name: Build, Freemius and the Free build check
    needs: release-please
    if: always() && (github.event_name == 'workflow_dispatch' || needs.release-please.outputs.release_created == 'true')
    runs-on: ubuntu-latest
    permissions:
      contents: read
    outputs:
      version: ${{ steps.zip.outputs.version }}
      file: ${{ steps.zip.outputs.file }}
      free: ${{ steps.freemius.outputs.free }}
      free_artifact_id: ${{ steps.free_upload.outputs.artifact-id }}
      free_sha256: ${{ steps.free_digest.outputs.sha256 }}
    steps:
      - uses: actions/checkout@v7
        with:
          ref: ${{ needs.release-please.outputs.tag_name }}
          persist-credentials: false
      …                                     # Versions agree … Check the Free build Freemius generated
      - name: Record the Free build's digest
        id: free_digest
        if: needs.release-please.outputs.release_created == 'true'
        env:
          FREE_ZIP: ${{ steps.freemius.outputs.free }}
        run: |
          set -euo pipefail
          SHA=$(sha256sum "$FREE_ZIP" | cut -d ' ' -f 1)
          echo "Free build $FREE_ZIP: sha256 $SHA"
          echo "sha256=$SHA" >> "$GITHUB_OUTPUT"
      - name: Upload the Freemius Free build
        id: free_upload
        …                                   # unchanged

  scan:
    name: Plugin Check on the Free build
    needs: [release-please, build]
    if: needs.release-please.outputs.release_created == 'true'
    runs-on: ubuntu-latest
    permissions: {}
    steps:
      - name: Download the Free build
        uses: actions/download-artifact@<v8.0.x commit> # v8.0.x
        with:
          artifact-ids: ${{ needs.build.outputs.free_artifact_id }}
          path: ${{ runner.temp }}/free-zip
      - name: Check the Free build's digest and unzip it
        env:
          FREE: ${{ needs.build.outputs.free }}
          SHA256: ${{ needs.build.outputs.free_sha256 }}
        run: |
          set -euo pipefail
          echo "$SHA256  $RUNNER_TEMP/free-zip/$FREE" | sha256sum -c -
          unzip -q "$RUNNER_TEMP/free-zip/$FREE" -d "$RUNNER_TEMP/freemius-free"
          [ "$(ls "$RUNNER_TEMP/freemius-free")" = postquality ] || { echo "::error::the Free build's root is not postquality/"; exit 1; }
      - name: Scan the Free build with Plugin Check, as CI does   # as built, without the release if
      - name: The scan printed something                         # the grep -qE line, without the release if

  package:
    name: Publish the release
    needs: [release-please, build, scan]
    if: >-
      !cancelled() && needs.build.result == 'success'
      && (github.event_name == 'workflow_dispatch' || needs.scan.result == 'success')
    runs-on: ubuntu-latest
    permissions:
      contents: write
    steps:
      - uses: actions/checkout@3d3c42e5aac5ba805825da76410c181273ba90b1 # v7.0.1
        if: needs.release-please.outputs.release_created == 'true'
        with:
          ref: ${{ needs.release-please.outputs.tag_name }}
          persist-credentials: false
      - name: Download the Free build
        if: needs.release-please.outputs.release_created == 'true'
        uses: actions/download-artifact@<v8.0.x commit> # v8.0.x
        with:
          artifact-ids: ${{ needs.build.outputs.free_artifact_id }}
          path: ${{ runner.temp }}/free-zip
      - name: Check the Free build's digest
        if: needs.release-please.outputs.release_created == 'true'
        env:
          FREE: ${{ needs.build.outputs.free }}
          SHA256: ${{ needs.build.outputs.free_sha256 }}
        run: |
          set -euo pipefail
          echo "$SHA256  $RUNNER_TEMP/free-zip/$FREE" | sha256sum -c -
      - name: Attach the Free build, append release notes, publish    # bug 136's step; env only:
        env:
          GH_TOKEN: ${{ github.token }}
          TAG: ${{ needs.release-please.outputs.tag_name }}
          ZIP: ${{ needs.build.outputs.file }}
          FREE_ZIP: ${{ runner.temp }}/free-zip/${{ needs.build.outputs.free }}
          NOTES: docs/release-notes/${{ needs.build.outputs.version }}.md
```

Where the download puts a single artifact fetched by ID (directly in `path`, or in `path/<name>/`) is read in `download-artifact` v8's source at implementation, and shown by the proof; `merge-multiple: true` is the fallback that forces the flat layout. Inside the scan job, the action's own steps run with `permissions: {}`. The `repo-token: ''` input stays: with no permission, the job's token could not post a comment anyway, and the empty input keeps the action from even trying.

**What `package` trusts, and why:**
- **`build`'s job outputs**, and `release-please`'s. Only their own steps set them; no other job can change another job's outputs. `build` is the job that already holds `FREEMIUS_API_TOKEN` and produced the zip, so its word on the zip is no weaker than the zip itself.
- **The Free zip's bytes, but only after `sha256sum -c` against `needs.build.outputs.free_sha256` succeeds,** in the step right before the publish step. The artifact service is not trusted for this:
  - code in `scan` holds `ACTIONS_RUNTIME_TOKEN`, and `upload-artifact`'s `overwrite` "deletes an artifact with a matching name";
  - `download-artifact`'s own digest check compares the download only against the digest the service recorded for whatever artifact is there now.
  - The download by `artifact-ids` means a same-named replacement is never fetched. A deleted original fails the download. Any other change fails the sha256. Each fails closed: the release stays a draft, which is a denial, never a tampered publish.
- **The tag's checkout:** the release notes file and `release-please-config.json`, as today. That is git content at the tag, fetched by `actions/checkout`, not an artifact. Main's notes come through the API (bug 136).
- **`scan`'s result.** It is trusted for its verdict only, and a compromised scan could lie about it (Open Question 3). It is not trusted for any byte.
- The same check runs in `scan` before scanning, so the bytes scanned are the bytes `build` recorded, and so the bytes published.

**Re-runs** (always "Re-run failed jobs". "Re-run all jobs" re-runs `release-please`, which then finds the PR already tagged, so the later jobs are skipped and the draft stays. That is bug 136's reading, not yet seen on a real run):
- **A red scan or guard.** `scan` re-runs, then `package`. `build` is not re-run, so its outputs and artifacts from the first attempt are kept, and Freemius is not called. The digest is the same.
- **Missing notes** (bug 136). `package` re-runs alone. It downloads the same artifact by the same ID and checks the same digest.
- **A red Free check or Freemius step.** `build` re-runs:
  - Freemius says "already on Freemius" and uploads nothing;
  - the builds are fetched again;
  - the uploads replace the first attempt's artifacts (`overwrite: true`, as today);
  - the new attempt's outputs carry the new `free_artifact_id` and `free_sha256`;
  - then `scan` and `package` run against those.
- **Same-named artifacts.** A second `plugin-check-results` artifact from a re-run of `scan` does not fail it: two artifacts of that name in one run did not fail CI's run 48088224522. That is deferred, below.

**The dispatch** (`workflow_dispatch`, with or without `wporg_version`):
- `release-please` is skipped.
- `build` runs, as `package` does today: it builds, zips and uploads the full zip as an artifact. Every Freemius and Free step is skipped by its own `if`.
- `scan` is skipped, because `release_created` is not `'true'` and its needs are not all green.
- `package` runs, because `build` is green and the event is a dispatch. Every step is skipped by the release `if`, and the job ends green.
- `wporg` runs as today when `wporg_version` is set. A dispatch without it ends after `package`.

**Deferred, recorded only:**
- `vendor` is ignored at any depth, both by Plugin Check's default ignore list (`Plugin_Request_Utility::get_directories_to_ignore()` L165–182) and by the Free check's `grep -rn __premium_only --exclude-dir=vendor`. The same holds in CI.
- A re-run of `scan` adds a second `plugin-check-results` artifact to the run. The evidence says this does not fail.

**What the scan adds beyond today's CI** (read from the sources above):
- **The tree.** Only the release job holds Freemius's re-print. `reprint-comments-harness.php` models two known re-print behaviours on the source; the scan covers any others.
- **The shipped commit and its date.** The release PR runs no CI, and main's pushes skip both Plugin Check jobs (ticket Notes), so the version-bumped tree that ships has no Plugin Check run of its own. Plugin Check can also change between the last PR and the release.
- **Not the arguments.** On the same tree, CI's defaults are stricter than the form's:
  - all categories, `prefixing` included;
  - no severity option, so a low-severity finding stays `ERROR`;
  - the same slug, the folder's name.
- **After approval.** The directory runs this same command on every SVN release, but only once that release is live, and only its reviewers see the `ERROR`s. Nothing at the directory stops a release. Until approval, each patch is re-uploaded through the form (story 38, Q5 A), and the scan's verdict covers the form's.

**The slug.** The step passes the build's folder name, `postquality`. The directory's assigned slug is still `post-quality-manager` (the rename was asked on 2026-12-08). Scanning with that slug gives 322 `ERROR_LOW_SEVERITY` text-domain mismatches and 1 `WARNING` (story 154's run). If the listing ends with another slug, the `wporg` job refuses the build anyway, and the rename is its own ticket.

**A red scan.** It leaves the same state as a red Free check: a draft with its tag, Freemius's pending deployment, `wporg` skipped. A transient failure is re-run. A real finding is fixed in the source and ships as the next patch, after the freeze ends; the drafted version number is never reused.

**Known gap (Decision 4):** the upload form's header checks run on the Free build only through the Free check's comparison, which drops PHP comments. So the header comment's fields after the re-print are not checked there, apart from `Version`. Before approval each patch goes through the form, which checks them; after approval no release does.

**Skipped:**
- CI `strict` (owner, 2026-11-16).
- The SVN import's own checks (`Update URI`, `Requires Plugins`): the header carries neither. Add them when it does.

## Verification

**Commands:**
- `uv run --no-project --with pyyaml python -I -c "import yaml; yaml.safe_load(open('.github/workflows/release.yml', encoding='utf-8'))"`: no error, and the jobs are `release-please`, `build`, `scan`, `package`, `wporg`.
- `uvx --from actionlint-py actionlint -shellcheck= .github/workflows/release.yml`: no finding.
- `php -l tests/harness/release-header-harness.php`, then `for f in tests/harness/*.php; do php "$f" || break; done`: all green. Each Row 13 check, and each changed Row 9 pin, goes red on its own mutated copy.
- The guard line run in bash on five fixture files: one with only `Success: Checks complete. No errors found.`, one with a `FILE: x` line and a JSON array, an empty one, one with only garbage, and one with color codes before `Success:`. Expected: pass, pass, fail, fail, fail. The fifth fixture records what a colored label would do; leg A shows whether it happens.
- `git diff --stat main -- postquality src bin`: empty. `git diff main -- .github/workflows/ci.yml`: empty.
- `uv run _bmad/method/scripts/tickets.py --project-root . status _bmad-output/backlog`: exit 0.

**Proof legs** (throwaway; one reusable workflow called once per leg, so each leg has its own three jobs and job outputs). Each leg has:
- a **stub `build`**: it downloads a released Free asset, checks it against its release sha256, optionally edits a copy, re-zips it, records its sha256, uploads it with `id`, and exposes the five outputs;
- the **real `scan` job**, lines as in `release.yml` apart from the `if`;
- a **stub `package`**: the real download by ID and the real digest check, then a step that prints the verified file's sha256 instead of calling `gh`.

| Leg | Input | Expected |
|---|---|---|
| A, clean | v4.0.9's asset with `readme.txt`'s `Tested up to` set to the current major in the stub's copy only (or a build of `main` after chore 162, if one exists by then) | scan green, with its first line `Success:` or `FILE:` shown; guard green; digest `OK`; `package` green |
| B, `ERROR` | v4.0.9's asset as released (`Tested up to: 7.1 < 7.2`) | scan red; guard and `package` skipped |
| C, no report | as A, but the scan with the form's arguments (every first run so far printed nothing: seven times in three runs) | scan green; guard red; `package` skipped |
| D, tamper by the scan | as A; after its scan, the scan job uploads a different file under the Free artifact's name with `overwrite: true`, as compromised code with the runtime token could | `package` red, at the download by ID (the original deleted) or at the digest; never at the publish step. The log shows which, and so whether the runtime token can delete another job's artifact |
| E, wrong digest | as A; the stub `build` exposes a wrong `free_sha256` | `package` red at the digest check |

The proof does not show:
- the real `build` job (Freemius, its outputs from real steps, the upload's `artifact-id`);
- the real publish with `contents: write` and bug 136's notes step;
- the `release-please` outputs;
- the re-run paths;
- the dispatch path through `package` to `wporg`.

**Manual checks (hitl, the owner's):**
- Merge the PR, after chore 162's.
- At the first release past the merge, the agent reads, in order:
  - `build`'s digest line;
  - `scan`'s Plugin Check version, verdict and guard;
  - `package`'s digest `OK` and the publish.

  `wporg` then waits for the owner's approval, as story 96 set it.
- At the first `wporg_version` dispatch (story 96's first deploy), the agent confirms that `scan` is skipped, `package` runs with every step skipped and ends green, and `wporg` starts.
- A re-run path is read only when a release needs one: "Re-run failed jobs", never all jobs.
