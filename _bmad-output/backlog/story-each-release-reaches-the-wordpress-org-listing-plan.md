---
title: 'Each release reaches the WordPress.org listing, and sites see the update'
type: 'feature'
ticket: '96'
created: '2026-12-08'
status: done
baseline_revision: '74268a8020d8f3b0ed92c03fd50c91ffc6468658'
route: 'full'
route_source: 'pinned'
review: 'quick'
review_source: 'pinned'
lenses_ran: ['quick']
review_loop_iteration: 0
context: ['{project-root}/memory/delivery-pipeline.md', '{project-root}/docs/distribution.md']
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** Once story 38's listing is approved, nothing brings a release's checked Free build to the listing's SVN, so sites never see an update (UV7, A3). The listing's slug is not known yet (asked: `postquality`), and a deploy from a public repository can publish to every install: it must not reach SVN before approval, never deploy an unchecked or older build, and keep its one secret away from every branch and pull request.

**Approach:** A new last job in `release.yml`, after the `package` job (Freemius upload, Free build check, GitHub Release published), takes that release's checked Free build and the eight directory files and picks a mode: `plan` while the listing's slug is unset (no SVN command at all), `dry-run` while no SVN password exists or a manual dispatch asks for one, `live` otherwise. Outside `plan` it runs `10up/action-wordpress-plugin-deploy` pinned by commit. A manual dispatch deploys a named published version (the first deploy); Release Confirmations hold each tag until the owner confirms it. This build merges in `plan` mode; the slug, the password and the first deploy follow approval (hitl).

**Decisions (owner, 2026-12-08, at the plan's checkpoint; Decision n answers the checkpoint's Open Question n, so the matrix's "Open Question 3" and "Open Question 4" read as Decisions 3 and 4):**
1. The slug is set in the workflow by a PR: `SLUG: ''` in the `wporg` job's `env` now; an approval PR sets it and adds the README's "Install from WordPress.org" link and the issue forms' support link. Not chosen: a repository variable.
2. No extra dry-run switch: slug empty → `plan`; slug set and no password → `dry-run`; password present → `live`, unless a manual dispatch keeps `wporg_dry_run` ticked (default ticked). Not chosen: a dry-run/live repository variable.
3. The SVN password lives in a GitHub environment `wordpress-org` limited to `main`, holding only `SVN_PASSWORD`, ~~with no required reviewers~~; `SVN_USERNAME` is the plain value `postquality`. This changes criterion 6's "repository secrets" and hitl step 1 (the ticket is updated separately). Not chosen: repository secrets; ~~the environment plus the owner as required reviewer~~.
   **Amended 2026-12-08, after the review** (owner: "required reviewer yes"), superseding the struck parts of the checkpoint answer above:
   - The environment has the owner as its required reviewer, in addition to the `main`-only deployment branch rule. "Prevent self-review" is off, because the owner both merges the release PR and approves. "Allow administrators to bypass configured protection rules" is off.
   - So no run of the `wporg` job can use the password until the owner approves that run on GitHub.
   - Reason: the adversarial review found three gaps once the password is stored. Anyone with write access could replace a release's zip, or create a release, and start a live deploy on `main`. A re-run of an earlier automatic run would go live. Nothing enforced a dry run before an automatic live run.
   - The YAML does not change.
4. The deploy reads the published release's `postquality-<v>.zip` on both paths, replacing the owner's 2026-10-29 Q3 A (the run artifact, which expires).
5. The eight directory files stay in `assets/`; the job copies them by name. No file moves. Not chosen: a `.wordpress-org/` folder.
6. The screenshots' recapture becomes a ticket of its own that gates the first live deploy (filed separately on 2026-12-08); it is not part of this build. Not chosen: a second build of this story.
7. The readme's Changelog upkeep stays with story 150; this story does not touch the readme. Not chosen: 150 joins `after` and this story adds the step.

## Boundaries & Constraints

**Always:** the version is passed explicitly, matched against `^\d+\.\d+\.\d+$`, and reaches scripts only through `env`, never through `${{ }}` inside `run:`. The slug is one value in one place, and while it is empty no SVN command runs. The SVN password reaches only the deploy step and only in `live`; a dry run gets `dry-run: true` and a placeholder that cannot commit. Every `uses:` in the new job is pinned by full commit SHA. Commits use types release-please does not release (`ci`, `test`, `docs`, `chore`): no release PR during the review's code freeze.

**Never:** no change to a file the zip ships (`postquality/`), to the `release-please` and `package` jobs, to `ci.yml` or to release-please's files. The agent triggers no workflow without the owner's go and creates no tag, release, secret, variable or environment, runs no `svn` against wordpress.org and never holds the SVN password. No readme or asset update between releases (audit D4), no Live Preview (D5), no website change (story 92), no `.distignore` or `.gitattributes` (with `BUILD_DIR` the action ignores both).

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|--------------|---------------------------|----------------|
| Release before approval | slug empty; release published | the Free build checked and the eight files staged, log "mode plan"; the deploy step skipped, no SVN command | none |
| Release after approval, no password yet | slug set; no `SVN_PASSWORD` | action dry run against the listing: `svn status` logged, nothing committed, a warning says why | none |
| Release after approval | slug and password set | one commit: trunk = the Free build, SVN `assets/` = exactly the eight files, `tags/<v>`; Release Confirmations hold the tag | an SVN error fails the job only; the GitHub Release stays published; re-run the job |
| Free build check failed | `package` red | deploy job skipped; the release stays a draft with no zip | none |
| Dispatch for a version not published | `wporg_version` names a draft or no release | refused before any download | red job naming the version |
| Version already in the listing | `tags/<v>` exists | action prints "Version <v> of plugin <slug> was already published", exits 0, changes nothing | none |
| Dispatch for an older version | `<v>` below the newest SVN tag | refused before the action runs | red job naming both versions |
| Slug and build folder differ | slug = a fallback, build root `postquality/` | refused before SVN | red job naming both |
| Malformed input | `wporg_version` not `x.y.z` | refused | red job |
| Approved version's run older than 90 days | run artifact expired | the published release's zip is used (Open Question 4) | none |
| Dispatch on a branch | ref other than `main` | the environment refuses the job; no secret reaches it (Open Question 3) | red job |

</frozen-after-approval>

## Code Map

- `.github/workflows/release.yml` -- L1–28 header (add the deploy paragraph; L27–28's dispatch sentence gains the `wporg_version` case); L32–35 `on:` (two dispatch inputs); after L296, the new job. Reuse `needs.release-please.outputs.release_created` and `tag_name`. L273–296 publishes last, after the Free check, which is why the published zip is the checked build. Do not touch the `release-please` and `package` jobs.
- `tests/harness/release-header-harness.php` -- docblock L1–37, Row 12 after Row 11 (file ends L249); reads `release.yml` as text, as Rows 9 and 10 do.
- `.claude/skills/release/SKILL.md` -- step 9 (L18, "story 38"); L24 stays true.
- `docs/distribution.md` -- L30 (the SVN row), L58 ("story 38 uploads … from a `.wordpress-org/` folder"), L106 ("story 38 AC7"), L111 ("story 38's SVN deploy reads the Free artifact").
- `docs/brand.md` -- L98 ("story 38's deploy syncs those").
- `docs/adr/0014-two-builds-from-one-source.md` -- L21–22: one amendment line, as the 2026-10-28 one.
- `memory/delivery-pipeline.md` -- L57, L63 (story 38 named as the deploy's owner), a new paragraph; `memory/MEMORY.md` L18.
- Read, unchanged: the eight files in `assets/` (`icon.svg`, `icon-128x128.png`, `icon-256x256.png`, `banner-772x250.png`, `banner-1544x500.png`, `screenshot-1.png` … `-3.png`; `docs/brand.md` L98); `bin/directory-preview.php` L222–227 (file names under a URL); no harness or CI step reads `assets/`.
- Approval PR (hitl, later): `SLUG`; `README.md`; `.github/ISSUE_TEMPLATE/config.yml`; `docs/distribution.md` L27 (slug approved), L149 (launch row 0).

## Tasks & Acceptance

**Execution:**
- [x] `.github/workflows/release.yml` -- the two dispatch inputs and the `wporg` job of Design Notes; the header paragraph (what it reads, the three modes, the dispatch) -- criteria 1–6.
- [x] `tests/harness/release-header-harness.php` -- Row 12, reading `release.yml` and `assets/`: every `uses:` of `wporg` pinned by a 40-hex SHA; `secrets.SVN_PASSWORD` named in `.github/` only in that job (the plan step's boolean and the deploy step's live-bound `env`); the deploy step's `if` is `mode != 'plan'` and `dry-run` is `mode != 'live'`; the staged list holds eight names, each in `assets/`, the icons 128 and 256 square and the banners 772 × 250 and 1544 × 500 (`getimagesize`) -- pins what a later edit could drop.
- [x] `.claude/skills/release/SKILL.md` -- step 9: the job and its modes, what its log says, the owner's confirmation, the dispatch for a version; story 96 replaces story 38 -- the ticket's consumer line.
- [x] `docs/distribution.md` -- the SVN row (username `postquality`, plain; `SVN_PASSWORD` from Account & Security → SVN credentials, scoped per Decision 3); Release order: the listing after the GitHub Release; L58 and L111 name story 96 and what it reads -- the ticket's Fix and Records.
- [x] `docs/brand.md` -- L98: story 96's deploy stages exactly these eight files.
- [x] `docs/adr/0014-two-builds-from-one-source.md` -- the amendment line: the SVN step is story 96's job, after the GitHub Release, reading its Free build.
- [x] `memory/delivery-pipeline.md`, `memory/MEMORY.md` -- the deploy paragraph with the action's facts, dated, at 2.3.0 (lessons 2026-10-16); L57 and L63 name story 96.

**Acceptance Criteria:**
- At build (this PR): given the merged workflow with the slug empty, when a release runs or a dispatch names a published version, then the deploy step is skipped and the log reads mode `plan`; the harness sweep, Row 12 included, is green; no file under `postquality/` or `src/` changed.
- After approval, the first deploy by hand (hitl): criteria 2, 5 and 6 (the owner reads the dry run's `svn status` before the password exists), then criterion 4 (the same dispatch again).
- At the first release after approval: criterion 1, and criterion 7. The only earlier Free build in folder `postquality/` is 4.0.9, so with 4.0.9 approved the update offer, and the Pro site's non-offer, can show only once a newer version is in the listing.
- The plan ends this build `built`; the story is `done` after criteria 1 and 7.

## Implementation Notes

- Build run by hand from the workspace root, in a git worktree; plan phase by an Opus subagent.
- Checkpoint (owner, 2026-12-08): the plan approved and kept whole. The owner answered the seven Open Questions as recommended; the answers are Decisions 1–7 in the frozen block, and the Open Questions section is gone (its reasoning stays in `74268a8`, the plan at its checkpoint). Decision 3 changes criterion 6's "repository secrets" and hitl step 1; another agent updates the ticket.
- Implementation by an Opus subagent in the worktree; the coordinating session (Fable 5.2) set the frame, read the plan's job line by line and runs the final checks.
- Commits (2026-12-08):
  - `171f3dc` `chore(tickets)`: the approval record;
  - `8a59d4c` `ci(release)`: the workflow;
  - `6c1bccc` and `6c8ad5f` `test`: Row 12;
  - `32e466b` `docs`: the skill, the data sheet, brand.md, ADR 0014 and memory;
  - draft PR #70. Step 03 says "no push"; the coordinator's brief and the project's commit rule (`workflow.md` append step) had the implementer push and open the draft PR here.
- Release-please (read 2026-12-08 in release-please 17.6.0, the version `release-please-action@v5`'s lockfile pins):
  - The config sets no `changelog-sections`, so the defaults in `src/util/filter-commits.ts` apply. Visible: `feat`, `fix`, `perf`, `revert`. Hidden: `chore`, `docs`, `style`, `refactor`, `test`, `build`, `ci`, unless a commit carries a breaking-change note.
  - With only hidden commits since the last release, the notes are empty, and `src/strategies/base.ts` L331–337 skips the release PR ("No user facing commits found").
  - None of this build's commits carries `!` or a `BREAKING CHANGE` footer.
- Pins, read through the GitHub API on 2026-12-08:
  - `10up/action-wordpress-plugin-deploy` tag `2.3.0` is the commit `54bd289b…66529c2` (a lightweight tag). Its `deploy.sh` and `action.yml` at that commit are byte-identical to the copies the plan read.
  - `actions/checkout` tag `v7.0.1` is the commit `3d3c42e5…ba90b1`.
- `release.yml`: the job is the Design Notes block line for line, except the three lines under deviation 1. `git diff` shows additions only, apart from the dispatch inputs and two header-comment lines: the dispatch sentence lost "only" and gained the `wporg_version` case.
- Deviations from the plan:
  1. Cosmetic lines in the job. Two step names were added, `Pick the build, the directory files and the mode` and `Deploy to the listing's SVN`, so the log the owner reads names both steps. The `environment:` comment says what the environment holds, instead of "Decision 3". Behaviour is unchanged.
  2. Row 12 checks more than the task lists:
     - `ASSETS_DIR: build/wporg-assets`. Without it the staged list proves nothing: a later `ASSETS_DIR: assets` would mirror `assets/src/`, the lockups and `portfolio/` into SVN.
     - From step 03's matrix audit, the job's condition: `needs: [release-please, package]`, a green `package` on a release, `wporg_version` on a dispatch. This covers the row "Free build check failed".
     - Also from the audit, `environment: wordpress-org` with `permissions: { contents: read }`. This covers the row "Dispatch on a branch"; the refusal itself is GitHub's and stays unverified.
  3. `memory/delivery-pipeline.md` L57: "that ticket" became "story 38's ticket", because the line now names two stories.
- Verification:
  - **YAML.** PyYAML parses the file: jobs `release-please`, `package`, `wporg`.
  - **actionlint** 1.7.12 (PyPI `actionlint-py`, run through `uvx` from uv's cache) reports no finding on `release.yml` or `ci.yml`, with its shellcheck integration off. With the integration on (`-shellcheck <path>`), actionlint hung twice on this Windows machine, so it was stopped: once by its background task, once by `timeout 60`.
  - **shellcheck** 0.11.0 (PyPI `shellcheck-py`, uv's cache) ran directly on every `run:` script of the final file, with `${{ }}` blanked as actionlint does, `--shell=bash` and actionlint's exclusions.
    - The `wporg` plan step reports nothing, with or without the exclusions.
    - Two `package` steps report SC2116 (style) and SC2086 (info) on `$(echo $PRO_ROOTS)` and `$(echo $FREE_ROOTS)`. Their scripts are byte-identical on `db0f5cf` and stay untouched (Boundaries).
  - **Harness sweep** (PHP 8.3.32): all 27 files green. `release-header-harness.php` has 58 checks, 43 before; Row 12 adds 15.
  - **Row 12, mutation-tested.** Eleven edits were made to a copy of `release.yml`, and each turned one check red. The file was restored byte for byte. The edits:
    - an unpinned checkout;
    - the secret named in another job;
    - a loosened `if`;
    - a flipped `dry-run`;
    - `ASSETS_DIR: assets`;
    - a dropped file;
    - an unbound password;
    - no green-`package` clause;
    - `needs` without `package`;
    - no environment;
    - `contents: write`.
  - **The plan step, stubbed.** The script was extracted with PyYAML from the committed `release.yml` (`8a59d4c`, unchanged since) and run with `bash -eo pipefail` in Git Bash. It read the published 4.0.9 release asset, downloaded 2026-12-08 (sha256 `c757b8f9…ab76`, the same as the plan's artifact copy). `gh`, `sudo` and `svn` were stubbed, each logging its calls. Nine cases:
    1. slug empty: `plan`, rc 0, sha256 logged, eight names, 0 `svn`/`sudo` calls;
    2. slug set, no password: `dry-run` with the warning;
    3. slug and password: `live`;
    4. password, box ticked: `dry-run`, no warning;
    5. tags 4.0.8 and 4.0.9: `live`, after which the action's bail applies (read, not run);
    6. tags up to 4.0.10: refused, "4.0.9 is older than 4.0.10 in the listing";
    7. slug `postquality-content-review-manager`: refused, the folder differs, 0 `svn` calls;
    8. 9.9.9: refused, "v9.9.9 is not a published release";
    9. `4.0.9; echo pwned`: refused, "not a version", nothing executed.
  - **`npm run test:unit`**: not run, because no JavaScript changed.
  - **`git diff --stat db0f5cf HEAD -- postquality src`**: empty. **`git diff --check db0f5cf HEAD`**: clean. **`tickets.py status`**: exit 0.
  - **Hygiene search of the added lines.** No email and no local path. The only hex ids are the two pins and the baseline revision. The only URL is the public SVN address.
- Matrix audit (step 03), row by row:
  1. Release before approval: case 1 and Row 12.
  2. No password: case 2.
  3. Release after approval: case 3; the commit itself waits for a run.
  4. Free build check failed: Row 12's condition check.
  5. Version not published: case 8.
  6. Version already tagged: case 5, plus `deploy.sh` L110–116, read only.
  7. Older version: case 6.
  8. Slug and folder differ: case 7.
  9. Malformed input: case 9.
  10. Run older than 90 days: every case reads the release asset, and the job has no artifact path.
  11. Dispatch on a branch: Row 12's environment check; GitHub's refusal waits for the owner's environment and a run.

  The stubbed run lives in the scratchpad, not in `tests/harness/`, as the plan's Verification designed it. That is a point for the review.
- CI on PR #70 at `6c8ad5f` (`gh pr checks`): Build admin app, PHP lint and harness sweep, Plugin Check, and Free build Plugin Check all pass. `release.yml` runs on no pull request, so CI proves the job's structure through Row 12 (on PHP 8.1 and 8.3), not its run; its first run is the owner's dispatch on `main` after the merge (Manual checks).
- Aligned on 2026-12-08 with the ticket's update (draft PR #71, at the coordinator's request; no built file changed):
  - Decision 6's ticket is story 160, "The Dashboard screenshot carries the PostQuality name". The frozen block still says "a ticket of its own", because step 03 makes it read-only.
  - The owner's order now gates the password on story 160 and Release Confirmations, since a stored password makes every release run live.
  - The Collisions line names story 160's edit of `docs/distribution.md` L58.
  - Story 161 gates hitl step 3 beside story 160 (owner, 2026-12-08, "161 gates 96, keep story"); it is not in `after`, like story 160.
  - `/release` step 9, the SVN row of `docs/distribution.md` and `memory/delivery-pipeline.md` say the same.
- Status `in-review`, the state work awaiting step 04 carries, which `tickets.py` reads as review. Superseded by `built` below.
- Step 04 (2026-12-08): the lenses.
  - Both lenses ran on Fable 5.2 as read-only subagents launched by the coordinating session.
  - The method's Quick lens is recorded in `lenses_ran`. The adversarial lens is not one of this method's lens ids (`quick`, `edge-case-hunter`, `verification-gap`). It was an extra read ordered by the coordinator for a high-risk change, so it is named here and in the Review Triage Log, not in the frontmatter.
- Owner's decision after the review (2026-12-08, "required reviewer yes"), on Adversarial 1–3:
  - The `wordpress-org` environment gets the owner as its required reviewer, with "Prevent self-review" and the administrators' bypass off.
  - Decision 3 is amended in the frozen block, with the earlier answer struck through, not deleted.
  - The YAML does not change.
  - Records updated: the owner's order (here), `/release` step 9, `docs/distribution.md`'s SVN row and release order, `memory/delivery-pipeline.md`, the PR body.
  - The ticket file is not edited here: its criterion 6 and hitl step 1 get the reviewer through a separate PR.
- Status `built` (step 05). The story is `done` only after the listing's approval, the first deploy and the first release after it (criteria 1 and 7), as Tasks & Acceptance says.
- Step 04, the patches (2026-12-08). The coordinating session ran two lenses, its Quick lens and an adversarial one that read `deploy.sh` at the pinned commit; it triaged every finding and routed ten patches. Done by the implementer:
  1. **The job's `if`** is `!cancelled() && needs.package.result == 'success' && ((push && release_created) || (dispatch && wporg_version))`. A cancelled run never deploys, and a dispatch needs a green `package` too.
     - GitHub's docs (`content/actions/reference/workflows-and-actions/expressions.md`, `github/docs` at `b32e08f`, read 2026-12-08): "A default status check of `success()` is applied unless you include one of these functions." The same page recommends `if: ${{ !cancelled() }}` as the alternative to `always()`.
     - The `needs` reusable says a skipped need skips the job "unless the jobs use a conditional expression that causes the job to continue". So a skipped `release-please` on a dispatch no longer skips the job.
  2. **Fail closed.** `EVENT: ${{ github.event_name }}` was added. The mode is `live` only when `HAS_PASSWORD` is exactly `true` and either `EVENT` is exactly `push` or it is `workflow_dispatch` with `DRY` exactly `false`. The warning fires when `HAS_PASSWORD` is not exactly `true`.
  3. **A pre-release is refused:** `--json isDraft,isPrerelease -q '.isDraft or .isPrerelease'`, "vX is not a published stable release".
  4. **A version already tagged** (newest or not) says "v<v> is already in the listing: nothing to deploy", keeps `MODE=plan` and ends green, before the older-version guard. The action's own bail stays as the second line of defence.
     - The frozen matrix row "Version already in the listing" names the action's message. The outcome (exit 0, nothing changed, it says the version is there) is kept, and the message is now the job's own. The frozen text is unchanged.
  5. **One deploy at a time:** `concurrency: { group: wordpress-org, cancel-in-progress: false }`. GitHub's docs (`actions-group-concurrency.md`) say a newer queued job cancels an older pending one in the group; `queue: max` would keep both and is not used (recorded in memory).
  6. **The header** now says the password "is passed only to the deploy step". It also says the listing's `assets/` mirrors the eight files, so a hand-added SVN asset is removed at the next deploy, and that a dispatch for a version older than the run's ref stages that ref's directory files.
  7. **Row 12** grows from 15 checks to 33 (the harness from 58 to 76), with 19 new or rewritten checks:
     - the job's `if` compared whole, and `needs` split out of it;
     - concurrency, and `SLUG` bound to `''` or a slug (so the approval PR needs no harness edit);
     - the word `secrets` in the file only as `secrets.FREEMIUS_API_TOKEN` ×1 and `secrets.SVN_PASSWORD` ×2;
     - the bindings `V`, `DRY`, `EVENT`, `VERSION` and `BUILD_DIR` (`HAS_PASSWORD` and `ASSETS_DIR` were already pinned);
     - eight guard lines: `set -euo pipefail`, the version, draft or pre-release, Stable tag, `MODE=plan`, root = slug, older, the mode rule;
     - the already-there branch and its place before the older guard.

     One edit per new check, on a copy of the file, turns exactly that check red: 20 edits for 19 checks, since the secrets check got both a `toJSON(secrets)` and a `secrets['…']` edit. The first round's 7 edits still redden theirs.
  8. **Records:** `docs/distribution.md` L56 names story 150 (Decision 7); `memory/lifecycle.md`'s CI row names the 10up action and the `wporg` job's checkout pin.
  9. **Checks (a) and (b)** were added to the owner's order here, to `/release` step 9, to the SVN row and to the PR body.
  10. **`AGENTS.md` L30** is not edited: an entry was appended to the initiative's `deferred-work.md`.
- Re-verified after the patches:
  - YAML parses. actionlint 1.7.12 reports no finding (shellcheck integration off, as before).
  - shellcheck 0.11.0 reports nothing on the plan step, with or without the exclusions. The two pre-existing `package` notes are unchanged.
  - All 27 harnesses are green.
  - Sixteen stubbed cases ran on the plan step extracted from the committed file (`39fc1c1`), with the 4.0.9 asset; the `gh` stub answers v4.0.8 as a pre-release:
    1. push, slug empty: `plan`, 0 `svn` calls;
    2. push, no password: `dry-run` with the warning;
    3. push with the password: `live`;
    4. dispatch, box ticked: `dry-run`;
    5. dispatch, box unticked: `live`;
    6. `DRY` empty: `dry-run`;
    7. `DRY=True`: `dry-run`;
    8. event `schedule`: `dry-run`;
    9. `HAS_PASSWORD=True`: `dry-run` with the warning;
    10. tagged and newest: green, `plan`, "already in the listing";
    11. tagged but not newest: green, `plan`, "already in the listing";
    12. older than 4.0.10: refused;
    13. fallback slug: refused;
    14. 9.9.9: refused, "not a published stable release";
    15. a pre-release: refused;
    16. malformed version: refused.
  - A cancelled or red `package` is decided by the job's `if`, not by the script: `!cancelled()` is false on a cancelled run, and `needs.package.result == 'success'` is false when `package` failed, was skipped or was cancelled. Either way the job is skipped.
- Not changed, for the record: `docs/distribution.md` L158, a dated open marker of 2026-10-09 ("story 38 uploads them"); the ticket lists it among its records at done. ADR 0014 L21 stays as written; ADRs are amended, never rewritten.
- **After the merge: the environment and the two test runs (2026-12-08):**
  - The owner created the environment `wordpress-org` before the merge. Check (a), read back by the coordinating session through the API: required reviewer the owner, "Prevent self-review" off, the administrators' bypass off, one deployment branch rule, the branch `main`, no environment secret. The repository's only secret is `FREEMIUS_API_TOKEN`, so `SVN_PASSWORD` exists nowhere.
  - The owner merged PR #70 (main `4c6b696`) and gave the go for the two runs. The coordinating session dispatched them on `main`, one after the other, each with `wporg_dry_run` ticked; the owner approved each deploy job on its run page.
  - Run 48072036064, `wporg_version` 4.0.9: `package` succeeded, the release-please job was skipped, the `wporg` job waited for the owner's approval, then succeeded. Its line read `v4.0.9, slug 'none yet', mode plan, build postquality/, files: banner-1544x500.png banner-772x250.png icon-128x128.png icon-256x256.png icon.svg screenshot-1.png screenshot-2.png screenshot-3.png`. The zip's sha256 was `c757b8f93a73cb595fe9ceec7d6f7f2c0b45af595be1b4c27b1ed60232d4ab76`. The step "Deploy to the listing's SVN" was skipped.
  - Run 48074454379, `wporg_version` 9.9.9: `package` succeeded, the `wporg` job waited for the owner's approval, then failed at the plan step with "v9.9.9 is not a published stable release" (exit 1). The deploy step was skipped.
  - What these runs settle from the Design Notes' "Unverified" list: `environment:` works with `contents: read` alone; the job waits for the required reviewer in plan mode too; on a dispatch the skipped release-please job does not skip `wporg` under `!cancelled()`; the expressions for `V`, `DRY`/`EVENT` and the deploy step's `if` render as designed in plan mode.
  - Still unverified until the listing exists: the dry-run and live modes on a real SVN repository, the SVN server's own commit checks, WordPress.org's update matching, whether a pending release can be discarded, and a branch dispatch being refused by the environment (not tried).
- Fact (2026-12-10, first live deploy, hitl step 3): the owner enabled Release Confirmations on the listing (permanent). Read-only checks before the deploy: (a) environment `wordpress-org`: deployment branches `main` only, required reviewer the owner, prevent self-review off, administrators cannot bypass, no secret before the password; (b) after the owner stored the password: `SVN_PASSWORD` exists only in environment `wordpress-org`, the only repository secret is `FREEMIUS_API_TOKEN`, no other environment, no Dependabot secret. Dry run: Release dispatch run 48515213587 (main `68d65b8`, 4.0.9, dry-run ticked) green, nothing committed. Live deploy: Release dispatch run 48520096960 (main `68d65b8`, `wporg_version` 4.0.9, dry-run unticked), approved by the owner; mode live; story 161's two checks passed (no premium code; 4.0.9's pinned sha256); SVN "Committed revision 3858595": trunk, `tags/4.0.9`, `assets/` with exactly the eight directory files. The owner confirmed the 4.0.9 release (rollout Immediate). https://wordpress.org/plugins/postquality/ is public: version 4.0.9, icon and banners at rev 3858595, three screenshots, download `postquality.4.0.9.zip`, the plugin API answers; "Tested up to" shows 7.1.5 until the next release carries chore 162's 7.2. Story 96: criterion 2 passed (the approved version deployed once by hand). Owner decision 2026-12-10: the story stays in review (this plan stays `built`, not done) until the next release passes criterion 1 (a release run deploys its checked Free build) and criterion 7 (sites see the update), per the 2026-10-29 decision in the ticket's Notes. That next release is also the first real run of story 161's attestation path.

## Plan Change Log

## Review Triage Log

Review of 2026-12-08. Two lenses ran on Fable 5.2 as read-only subagents launched by the coordinating session: the method's Quick lens, and an adversarial read that also read `deploy.sh` at the pinned commit. Verdicts are the coordinator's. Rows marked with several findings group the same claim made by more than one lens. Counts by row: high 0, medium 9, low 9, false 0, maybe-false 0.

| # | Lens | Finding | Verdict | Route | Evidence |
|---|---|---|---|---|---|
| 1 | Quick 1, Adversarial 9, 10 | The job's `always()` stays true on a cancelled run, and the dispatch path ignores `package` | medium | patch | Under `always()` a cancelled run or a red dispatch still reached the deploy step. The `if` is now `!cancelled() && needs.package.result == 'success' && (…)`. GitHub's `expressions.md` says a default `success()` "is applied unless you include one of these functions", so a skipped `release-please` still lets a dispatch run (`39fc1c1`). |
| 2 | Quick 3 | A published pre-release would be deployed as stable | low | patch | The guard tested `isDraft` only. No `prerelease` key exists today, so the risk is low. The guard now tests `.isDraft or .isPrerelease` (`39fc1c1`; stubbed case 15). |
| 3 | Quick 2 | A repeat deploy of a version that is tagged but no longer the newest ends red ("older than"), against criterion 4 | low | patch | The older-version guard ran before any tag check. An already-there branch now precedes it: "already in the listing: nothing to deploy", green, mode `plan` (`39fc1c1`; cases 10–11). |
| 4 | Quick 4 (first half), Adversarial 13 | Row 12 pins the job's structure but none of the script's guards, bindings, the whole `if`, `BUILD_DIR` or wider secret use | medium | patch | A guard could be deleted or weakened, or `\|\| …` appended to the `if`, and the sweep stayed green. Row 12 now has 33 checks, and one edit per new check reddens exactly that check (`31a4cb1`). |
| 5 | Quick 5 | `docs/distribution.md` L56 still gives each later release's Changelog entry to story 96, against Decision 7 | low | patch | It now names story 150 (`a54f672`). |
| 6 | Quick 7 | `memory/lifecycle.md`'s CI row lists every action in use but not the 10up action, nor the `wporg` job's commit-pinned checkout | low | patch | A SHA pin never moves by itself, so this row is what prompts a later bump. Both are now added (`a54f672`). |
| 7 | Quick 6 | `AGENTS.md` L30's release order does not name the new job | low | defer | The fix edits an agent-context file, which the method defers. An entry was appended to the initiative's `deferred-work.md` (`5fa037b`). |
| 8 | Adversarial 1 | Once the password is stored, anyone with write access can replace a release's zip, or create a release, and start a live deploy on `main` | medium | intent_gap → owner | Root cause shared with rows 9 and 10: the secret's use was not gated. The fix changed Decision 3. The owner decided "required reviewer yes" (2026-12-08): every `wporg` run now waits for the owner's approval. |
| 9 | Adversarial 2 | A re-run of an earlier automatic push run goes live once the password exists | medium | intent_gap → owner | Same root cause and decision as row 8. A re-run also waits for the owner's approval. |
| 10 | Adversarial 3 | Nothing enforces a dry run before an automatic live run | medium | intent_gap → owner | Same root cause and decision as row 8. The owner's approval of each run is the enforced gate, after the dry-run dispatch of the owner's order. |
| 11 | Adversarial 4 | `DRY` fails open: live was chosen by `[ "$DRY" != true ]` | medium | patch | Any other rendering went live. The script now binds `EVENT`, and chooses live only when `HAS_PASSWORD` is exactly `true` and either a push, or a dispatch with `DRY` exactly `false` (`39fc1c1`; cases 6–9 give dry-run). |
| 12 | Adversarial 5 | A repository or organisation secret named `SVN_PASSWORD` would be used, since GitHub falls back to those, and a repository secret is readable from any branch's workflow file | medium | patch | The file cannot prevent it. Read-back (b) of the repository's secret names, before the first live deploy, was added to the owner's order, `/release` step 9 and the SVN row (`a54f672`, `5fa037b`). |
| 13 | Adversarial 6 | The environment's configuration cannot be enforced from the file | medium | patch | Read-back (a) of the environment was added, before any password. Since Decision 3's amendment it also checks the reviewer and the two switches. |
| 14 | Adversarial 7 | The runner holds the secret in every mode, not only the deploy step's env | low | patch | The header said the password "reaches only the deploy step"; it now says it "is passed only to the deploy step" (`39fc1c1`). Residual accepted: code running in the job could read it from the runner, and both `uses:` are SHA-pinned. |
| 15 | Adversarial 8 | Two overlapping deploys can roll trunk back to the older build | medium | patch | The action rsyncs with `--delete` after its own checkout. The job now has `concurrency: { group: wordpress-org, cancel-in-progress: false }` (`39fc1c1`). GitHub cancels an older pending job in the group; recorded in memory. |
| 16 | Adversarial 11 | The SVN `assets/` mirror removes files added there by hand | low | patch | The action rsyncs `assets/` with `--delete` (L180). A header sentence now says so (`39fc1c1`). |
| 17 | Adversarial 12 | A dispatch for an older version stages the directory files of the run's ref | low | patch | The job copies `assets/` from its checkout. A header sentence now says so (`39fc1c1`). |
| 18 | Quick 4 (second half) | The nine-case stubbed run is not in the repository | low | rejected | Row 12 now pins every guard line, so any edit to the script fails the sweep. The script is short, and the 16-case run is recorded in Implementation Notes. |

## Design Notes

**The action, read at its latest release 2.3.0 (2025-01-21; tag on commit `54bd289b8525fd23a5c365ec369185f2966529c2`; read 2026-12-08).** `action.yml` is composite: one step runs `deploy.sh`, with no nested `uses:`.
- Inputs: `dry-run` skips only `svn commit` (L219–224); `generate-zip` is not used. Env `SLUG` defaults to the repository name (`postquality-plugin`). `VERSION` defaults to `GITHUB_REF`'s tag (L60–63), which is `main` on a push. So both are always set. `ASSETS_DIR` is read as `$GITHUB_WORKSPACE/$ASSETS_DIR/` (L179), so it must be relative. `BUILD_DIR` may be absolute (L77–82). When set, it is rsynced into trunk with `--delete --delete-excluded`, and `.distignore`/`.gitattributes` are ignored (L173–176).
- `SVN_USERNAME` and `SVN_PASSWORD` must be non-empty before anything runs, dry run included (L39–47). The develop branch's unreleased #164 drops this for dry runs, which audit row #38's "Doesn't require SVN secret" describes.
- The checkout is anonymous (L88–93). If `tags/$VERSION` exists, it says so and exits 0 before any change (L110–116): criterion 4. `assets/` is rsynced with `--delete` (L180), so it mirrors the folder: criterion 1. It sets the image MIME types (L201–212). It makes one commit with `--no-auth-cache --non-interactive` and the password on the command line, never echoed (L223). It runs `set -eo` without pipefail (L7).
- svn is installed by `sudo apt-get install subversion` when it is missing (L15–33). The `ubuntu-latest` image (Ubuntu 26.04, 20261129.15.1) lists no Subversion. It has rsync, unzip, jq and gh 2.106.0.

**Action or plain svn (ladder rung 5).** About 15 lines of `svn` could replace the action and need no dry-run placeholder. The action stays, as the owner decided on 2026-10-24. Its sequence (deletions with the `@` peg, MIME types, `svn update` before the commit, the tag bail) is used by many plugins. A released tag is a one-way door. Pinned by commit, the 228 lines read here are what runs. The guard step is the same either way.

```yaml
  workflow_dispatch:
    inputs:
      wporg_version: { description: 'Deploy this published version to WordPress.org (empty: package only)', default: '' }
      wporg_dry_run: { description: 'Dry run: commit nothing', type: boolean, default: true }
# …
  wporg:
    name: Deploy to WordPress.org
    needs: [release-please, package]
    if: >-
      always() && ((github.event_name == 'push' && needs.release-please.outputs.release_created == 'true'
      && needs.package.result == 'success') || (github.event_name == 'workflow_dispatch' && inputs.wporg_version != ''))
    runs-on: ubuntu-latest
    environment: wordpress-org          # Decision 3
    permissions: { contents: read }
    env:
      SLUG: ''                          # the listing's slug, set when the review team approves it
      SVN_USERNAME: postquality
    steps:
      - uses: actions/checkout@3d3c42e5aac5ba805825da76410c181273ba90b1 # v7.0.1
        with: { persist-credentials: false }
      - id: plan
        env:
          GH_TOKEN: ${{ github.token }}
          V: ${{ inputs.wporg_version || needs.release-please.outputs.tag_name }}
          DRY: ${{ github.event_name == 'workflow_dispatch' && inputs.wporg_dry_run }}
          HAS_PASSWORD: ${{ secrets.SVN_PASSWORD != '' }}
        run: |
          set -euo pipefail
          V=${V#v}; [[ $V =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]] || { echo "::error::'$V' is not a version"; exit 1; }
          [ "$(gh release view "v$V" --json isDraft -q .isDraft)" = false ] || { echo "::error::v$V is not a published release"; exit 1; }
          gh release download "v$V" -p "postquality-$V.zip" -D "$RUNNER_TEMP"; sha256sum "$RUNNER_TEMP/postquality-$V.zip"
          unzip -q "$RUNNER_TEMP/postquality-$V.zip" -d "$RUNNER_TEMP/free"; ROOT=$(ls "$RUNNER_TEMP/free")
          grep -qx "Stable tag: $V" "$RUNNER_TEMP/free/$ROOT/readme.txt" || { echo "::error::readme.txt's Stable tag is not $V"; exit 1; }
          mkdir -p build/wporg-assets && cp assets/{icon.svg,icon-128x128.png,icon-256x256.png,banner-772x250.png,banner-1544x500.png,screenshot-1.png,screenshot-2.png,screenshot-3.png} build/wporg-assets/
          MODE=plan
          if [ -n "$SLUG" ]; then
            [ "$ROOT" = "$SLUG" ] || { echo "::error::the build's folder $ROOT is not the listing's slug $SLUG"; exit 1; }
            sudo apt-get update -qq && sudo apt-get install -y -qq subversion > /dev/null
            NEWEST=$(svn ls "https://plugins.svn.wordpress.org/$SLUG/tags/" | tr -d / | sort -V | tail -n 1)
            [ -z "$NEWEST" ] || [ "$(printf '%s\n' "$NEWEST" "$V" | sort -V | tail -n 1)" = "$V" ] || { echo "::error::$V is older than $NEWEST in the listing"; exit 1; }
            MODE=dry-run; if [ "$HAS_PASSWORD" = true ] && [ "$DRY" != true ]; then MODE=live; fi
            [ "$MODE" = live ] || [ "$DRY" = true ] || echo "::warning::no SVN password in the wordpress-org environment: dry run"
          fi
          echo "v$V, slug '${SLUG:-none yet}', mode $MODE, build $ROOT/, files: $(cd build/wporg-assets && echo *)"
          { echo "mode=$MODE"; echo "version=$V"; echo "build=$RUNNER_TEMP/free/$ROOT"; } >> "$GITHUB_OUTPUT"
      - if: steps.plan.outputs.mode != 'plan'
        uses: 10up/action-wordpress-plugin-deploy@54bd289b8525fd23a5c365ec369185f2966529c2 # 2.3.0
        with: { dry-run: "${{ steps.plan.outputs.mode != 'live' }}" }
        env:
          VERSION: ${{ steps.plan.outputs.version }}
          BUILD_DIR: ${{ steps.plan.outputs.build }}
          ASSETS_DIR: build/wporg-assets
          SVN_PASSWORD: ${{ steps.plan.outputs.mode == 'live' && secrets.SVN_PASSWORD || 'dry-run' }}  # 2.3.0 exits on an empty one
```

**Checked at planning (2026-12-08, scratch copy only).** The block spliced into `release.yml` parses, and actionlint 1.7.12 and shellcheck report nothing. The plan step was run in Git Bash on the real 4.0.9 release zip, with `gh`, `sudo` and `svn` stubbed. Slug empty gave `plan`, with sha256 `c757b8f93a73…` and the eight names. Slug set gave `dry-run` without a password (with the warning), `live` with one, and `dry-run` when the box stayed ticked. Equal to the newest tag gave `live`, and the action bails from there. Refused: 4.0.10 tagged (older), a fallback slug (folder differs), 9.9.9 (not published) and `4.0.9; echo pwned` (not a version).

**Why it holds.** Criterion 3: the job needs `package` to succeed, and the zip exists only once the Free check has passed and the release is published. A dispatch refuses a draft. Forks cannot dispatch or push here. `release.yml` never runs on pull requests, and nothing uses `pull_request_target`. The `main`-only environment keeps the password from every other ref. On a deploy dispatch, `package` still builds the dispatched ref: that makes no release and no Freemius call (criterion 2).

**What a mistake could publish.** A commit publishes trunk and `assets/` at once. Release Confirmations hold only the tag, which no longer changes once confirmed, readme included. So the guards run before the action: a published release, the Stable tag, root = slug, and no version below the newest tag. The owner reads the dry run before the first live run. A leaked password can change the listing's images and propose tags. The owner discards it by generating a new one (the handbook: every earlier SVN password is invalidated).

**The owner's order (replaces hitl 1–2; since 2026-12-08 the ticket's hitl steps 1–4 say the same).**
1. Before this build is merged, create the environment `wordpress-org` (Decision 3 as amended 2026-12-08):
   - deployment branches limited to `main`;
   - required reviewer: the owner;
   - "Prevent self-review" off;
   - "Allow administrators to bypass configured protection rules" off;
   - no secret yet.

   A run that names a missing environment creates it without those rules (GitHub docs).

   Check (a), by the coordinating session with a read-only `gh api` call, recorded, and before any password is stored: the environment is read back. It exists, its deployment branch policy is exactly `main`, its required reviewer is the owner, both switches are off, and it holds no secret yet.

   **Approval.** From the merge on, every `wporg` job run waits for the owner's approval on the run's page, in every mode, `plan` included: the environment gates the job, not the mode. A release before the listing's approval therefore also shows a waiting deploy job, and approving it there only runs the checks. A job that is rejected, or never approved, leaves the release published and untouched.

   The job prints its mode line only after approval. So before approving, the owner checks the run's event, the version in its title or inputs and, for a dispatch, the dry-run box.
2. After story 38's approval:
   - merge the approval PR;
   - dispatch a dry run for the approved version, approve the job, and read `svn status`.
3. Once story 160 (the Dashboard screenshot's recapture, Decision 6) and story 161 (the deploy refuses any zip but the checked Free build; owner, 2026-12-08) are done:
   - Turn on Release Confirmations. Per the Meta Trac help text this is on the plugin page's Advanced view, and turning them off takes a request to the plugins team.
   - Check that the account's mailbox reaches the owner directly. The handbook rules out shared and support inboxes, and that mailbox is also the support address.
   - Then generate the SVN password and store it as the environment's one secret.

   From then on every approved release run is live, the automatic one included. That is why stories 160 and 161 gate this step, not only the first dispatch.
4. Right after step 3, before another release is published:
   - check (b), by the coordinating session, read-only, recorded: the repository's secret names are read back before the first live deploy. `SVN_PASSWORD` must never exist as a repository or organisation secret, because GitHub falls back to those and any branch's workflow file can read a repository secret;
   - dispatch with `wporg_dry_run` unticked, approve the job once its event, version and box read right, then confirm from the email: criteria 2 and 5;
   - dispatch it again and approve: criterion 4;
   - at each later release, approve its deploy job and confirm the new version from the emailed link; at the first release after approval, check criteria 1 and 7.

**Records.** Not in this PR: the approval PR's lines (Code Map), and at done `docs/user-paths.md` A1 and A3 and the initiative's parked update-channel line (L96). No `docs/release-notes/unreleased.md` line: nothing that ships changes, and WordPress itself announces the update to GitHub installs. No new ADR: the choices are reversible workflow settings, recorded in this plan, the data sheet and memory; ADR 0014 gets its amendment line.

**Collisions.** Story 131 edits `package`'s Free-check step: other lines, and a scan that fails there keeps `wporg` skipped. Chore 158 edits the harness's Row 10 and its docblock: a textual conflict only, and whichever PR merges second rebases. Story 160 edits `docs/distribution.md` L58 too, the assets line this PR rewords: a textual conflict only; whichever PR merges second rebases and keeps both changes on that line. Story 150: Decision 7. release-please's files are untouched. Both rulesets cover only `main`: its four required CI contexts do not include the new job's name.

**Skipped:** a concurrency group (add it when two releases land minutes apart); `generate-zip`; actionlint in CI.

**Unverified (decided by runs, not by reading):**
- WordPress.org's update matching: the folder plus the main file.
- Whether a pending release can be discarded.
- Whether `environment:` works with `contents: read` alone.
- Whether a branch dispatch runs that branch's workflow file.
- The plugin SVN server's own commit checks, which cannot be read from outside. A dry run shows only the client side; a refusal would first show at the first live commit.

## Verification

**Commands:**
- `uv run --no-project --with pyyaml python -I -c "import yaml; yaml.safe_load(open('.github/workflows/release.yml', encoding='utf-8'))"` -- expected: no error.
- `uvx --from actionlint-py actionlint .github/workflows/release.yml` -- expected: no finding (the tool stays in uv's cache).
- `php -l tests/harness/release-header-harness.php` and `for f in tests/harness/*.php; do php "$f" || break; done` -- expected: every harness green, Row 12 included.
- `npm run test:unit` -- expected: green (no JavaScript changes).
- `git diff --name-only main -- postquality src` -- expected: empty.
- `uv run _bmad/method/scripts/tickets.py --project-root . status _bmad-output/backlog` -- expected: exit 0.
- Search the diff for email addresses, ids and local URLs -- expected: only the two pinned SHAs and the sha256 prefix.

**Manual checks (if no CLI):**
- After the merge, with the owner's go, two dispatches on `main`. `wporg_version` 4.0.9: green, mode `plan`, the sha256 above, eight file names, the deploy step skipped. `wporg_version` 9.9.9: red, "v9.9.9 is not a published release" (since the review's patches: "not a published stable release").
- Each of the two waits for the owner's approval of the `wporg` job (Decision 3 as amended), and both need the owner's go first. Done 2026-12-08, both as expected: see Implementation Notes, "After the merge".
