---
title: 'Every GitHub workflow and setting the project uses is documented on one page'
type: 'chore'
ticket: ''
created: '2026-12-23'
status: 'built'
baseline_revision: '99601da07516137f07a72d17ad9a0ad206d7e815'
route: 'full'
route_source: 'auto'
review: 'quick'
review_source: 'pinned'
lenses_ran: ['quick']
review_loop_iteration: 0
context: ['{project-root}/docs/distribution.md', '{project-root}/.claude/skills/release/SKILL.md', '{project-root}/.github/workflows/ci.yml', '{project-root}/.github/workflows/release.yml']
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** What the project does on GitHub is written in five places (workflow comments, `docs/distribution.md`, the `/release` skill, `memory/delivery-pipeline.md`, `CONTRIBUTING.md`), mostly as dated history or as steps for an agent. The owner asked (2026-12-23) that every workflow and setting used in GitHub be documented in the repository, the Freemius and WordPress.org release processes included.

**Approach:** One page, `docs/github.md`, written for the owner or a new maintainer: what each workflow does, what the owner does at a release (GitHub, Freemius, WordPress.org), every repository setting as read through the API on 2026-12-23, each secret by name with its source and how it is replaced, and the commands that read the settings again. Existing text is linked or moved, not copied.

## Boundaries & Constraints

**Always:** every statement comes from a file of this repository or from the API values in the Code Map; a step no record states is marked `[VERIFY]` with where to check; secrets by name only; plain sentences a person who does not use git daily can follow; commit type `docs:`.

**Never:** change a workflow file, a GitHub setting or anything under `postquality/`; print or guess a secret's value; name the owner's sites, employer or private repositories; restate `docs/distribution.md` § Release order's Freemius table (link it); invent a dashboard step.

</frozen-after-approval>

## Code Map

- `docs/github.md` -- new. Sections: 1 Repositories (plugin, website); 2 Workflows (`ci.yml`: triggers, four jobs, which are required; `release.yml`: the five jobs in order, what leaves a release a draft); 3 A release, step by step for the owner (from `.claude/skills/release/SKILL.md` steps and `docs/distribution.md` § Release order: merge order, the Release run, the approval of the `wordpress-org` job, Release Confirmations on WordPress.org, "Released" in Freemius); 4 Settings, one table per repository; 5 Secrets (name, where it is kept, where its value comes from, how it is replaced: `docs/distribution.md` L30 and the "Secret" row of § Release order); 6 Read the settings again (the `gh api` calls below) and the rule of this page; 7 Open points.
- `docs/distribution.md` -- § "GitHub repository (story 48)" moves into `docs/github.md` § 4 with its dates and sources kept; one line stays, pointing to the page. § Release order and § Website stay and are linked.
- `AGENTS.md` -- "Where things are", the `.github/workflows/ci.yml` bullet: name `docs/github.md`. Definition of Done: "a change to a workflow file or to a GitHub setting updates `docs/github.md` in the same PR".
- `.claude/skills/lcm/SKILL.md` step 7 -- add: read the settings again with the commands of `docs/github.md` § 6 and correct the page where they differ.
- `memory/MEMORY.md` -- one index line for the page, inserted right after the "Delivery pipeline" line, not at the end.
- **Read through the API on 2026-12-23** (`gh api repos/<owner>/<repo>…`; write these, do not call the API):
  - `postquality-plugin`: public; merge by rebase only (squash and merge commits off); auto-merge off; branches not deleted on merge; Issues on, Projects on, Wiki off, Discussions off. Rulesets on the default branch, both active: "main: CI checks" (required checks `Build admin app`, `PHP lint and harness sweep`, `Plugin Check`, `Free build Plugin Check`; not strict; bypass: repository role, always) and "main: no force push" (deletion and non-fast-forward blocked, no bypass). No classic branch protection. Environment `wordpress-org`: required reviewer `vincentheimann`, self-review allowed, admins cannot bypass, deployments from `main` only, one secret `SVN_PASSWORD`, no variable. Repository secret `FREEMIUS_API_TOKEN`; no variable. Actions: enabled, all actions allowed, sha pinning not required, default workflow permission read, Actions may create and approve pull requests. Secret scanning and push protection on; private vulnerability reporting on; Dependabot alerts and security updates off; immutable releases off; no webhook; no Pages. Registered workflows: `CI`, `Release`, and four "Story 131 … (throwaway)" workflows whose files are not on `main`.
  - `postquality.com`: public; merge commit, squash and rebase all allowed; Issues, Projects and Wiki on; Discussions off; no ruleset, no branch protection; no workflow file, GitHub's own `pages-build-deployment` builds the site; Pages: deploy from branch `main`, path `/`, custom domain `postquality.com`, HTTPS enforced; environment `github-pages` (branches `main` and `gh-pages`); no secret, no variable; default workflow permission read; secret scanning and push protection on; private vulnerability reporting off; no webhook.
- Workflow facts (from the files): `ci.yml` has no `permissions:` block and no secret; `plugin-check` and `free-build` run on pull requests only. `release.yml`: `release-please` → `build` (uses `FREEMIUS_API_TOKEN`) → `scan` (no permission, no secret) → `package` (attests and publishes) → `wporg` (environment `wordpress-org`, `SVN_PASSWORD`); `workflow_dispatch` inputs `wporg_version`, `wporg_dry_run`. Actions are pinned by tag in some jobs and by commit sha in others.

## Tasks & Acceptance

**Execution:**
- [x] `docs/github.md` -- create with the seven sections -- the page
- [x] `docs/distribution.md` -- move § GitHub repository into the page, leave the pointer -- one home per fact
- [x] `AGENTS.md`, `.claude/skills/lcm/SKILL.md`, `memory/MEMORY.md` -- the pointers and the rule -- the page stays true

**Acceptance Criteria:**
- Given `.github/workflows/`, when each file name, each job id and each `secrets.` name is searched in `docs/github.md`, then every one is found.
- Given § 3, when read beside the `/release` skill and § Release order, then no step contradicts them and every owner action names where it is done.
- Given the diff, then no file under `.github/` or `postquality/` is in it, and `docs/distribution.md` loses no fact that `docs/github.md` does not now hold.

## Implementation Notes

- 2026-12-23, deviation (workspace `PROJECT.md` rule 5): `bmad-build` rendered with `render_skill.py` and followed by hand from the workspace root; subagents stand in for the skill's dispatches.
- 2026-12-23: branch `chore/github-docs` (worktree `.worktrees/github-docs`) and checkpoint 1 taken as the recommended option under the owner's standing default of 2026-12-22, reported to the owner. Implementer: a Sonnet subagent; review lens: Opus (owner, 2026-12-14). The API values were read by the coordinating session.
- 2026-12-23, implementation: created `docs/github.md` (seven sections); moved `docs/distribution.md` § GitHub repository into its § 4.1 (all eight rows kept with dates and sources; the section keeps one pointer line); added the `docs/github.md` bullet and the Definition of Done clause to `AGENTS.md`, the re-read sentence to `/lcm` step 7, the index line after "Delivery pipeline" in `memory/MEMORY.md`. Two `[VERIFY]` marks in the page: the exact labels of WordPress.org's Release Confirmations page, and the endpoint for Dependabot/secret scanning. The `gh api` commands in § 6 were written, not run. The three-secret table lists `SVN_USERNAME` as a plain value, not a secret.
- 2026-12-23, review patches to `docs/github.md`: § 5 says two secrets and one plain value; § 3 step 1 (the agent reports in its session), step 2 (both halves of `/release` step 4), a hand-publish paragraph after step 4, and the WordPress.org deploys as live since 4.1.0; § 2 `wporg` modes, the "read from the workflow, not seen" qualifier, and the pinning sentence from `release.yml`'s `uses:` lines; § 4.1 heading note; § 5 the secret-name check in the past and one `[VERIFY]` for GitHub's menu labels; § 6 ten more read calls, the Dependabot note without `[VERIFY]`; § 7 item 2 rewritten. `docs/distribution.md`'s pointer line corrected. `AGENTS.md` line 4's comment logs the hand edit.

## Plan Change Log

## Review Triage Log

**Pass 1, 2026-12-23, quick lens (Opus).** Verdicts: 0 high, 5 medium, 9 low, 1 false. Each real finding was checked by the coordinating session against `.claude/skills/release/SKILL.md`, `release.yml`'s `uses:` lines, `docs/distribution.md` L30 and `memory/delivery-pipeline.md` L96-97, then patched by the implementer. After the patches: every workflow file, job id and `secrets.` name is on the page, every relative link opens a file, no file under `.github/` or `postquality/` is in the diff, 27 harnesses green.

| # | Finding | Verdict | Route | Evidence |
|---|---|---|---|---|
| 1 | § 5 said three secrets | low | patch | The table holds two secrets and one plain value; `release.yml` sets `SVN_USERNAME` under `env:`. |
| 2 | § 3 step 2 lost half of the merge-order rule | medium | patch | `/release` step 4 gives two conditions (the previous push's `Release PR` job done before the merge; nothing else merged until the run's own job is done). Both are now stated. |
| 3 | § 3 step 1 placed the agent's report on the pull request | low | patch | `/release` steps 3 and 4: the agent reports to the owner. |
| 4 | The hand publish of a draft was missing | medium | patch | `/release` step 5 names it as the owner's action with its conditions; a short paragraph links that step. |
| 5 | The `wporg` row showed the SVN commit as unconditional | low | patch | `/release` step 9: `live`, `dry-run`, `plan`. |
| 6 | "Re-run failed jobs" had lost its qualifier | low | patch | `/release` step 5: "read from the workflow, not seen on a real run". |
| 7 | § 6 lacked the calls for ten rows of § 4 | medium | patch | Ten read-only calls added; the coordinating session had run each on 2026-12-23. |
| 8 | The Dependabot `[VERIFY]` pointed at the wrong block | low | patch | `vulnerability-alerts` answered 404 on both repositories on 2026-12-23; GitHub documents 204 for on. |
| 9 | § 7 item 2 said `release-please` holds a secret | low | patch | `release.yml` L100, L119, L130, L156, L262, L332 pin by tag; only `build` references a secret. |
| 10 | § 4.1's heading note was wrong | low | patch | The first row has no rename date; the note now says each row carries its own. |
| 11 | The pointer in `docs/distribution.md` misstated what moved | low | patch | Only the settings table moved. |
| 12 | § 3 step 7 and § 5 restate rows of `docs/distribution.md` | false | rejected | The frozen Approach asks the page for "what the owner does at a release (GitHub, Freemius, WordPress.org)" and "each secret by name with its source and how it is replaced". The rows are one-line summaries beside a link to the full record; the Freemius table itself is not restated. |
| 13 | The first WordPress.org deploy read as still to come | medium | patch | `memory/delivery-pipeline.md` L96-97: 4.0.9 by hand and 4.1.0 through the job, both 2026-12-10. |
| 14 | The `AGENTS.md` hand edits were not logged on L4 | medium | patch | L4: "edits inside this block are replaced on refresh". The sentence is appended. A separate bullet instead of the `ci.yml` bullet is equivalent and kept. |
| 15 | GitHub's menu labels are in no record | low | patch | One `[VERIFY]` note in § 5. |

## Design Notes

§ 7 Open points lists what the 2026-12-23 read found and this change does not fix, one line each, as questions for the owner: the four throwaway workflows still registered; actions pinned by tag in jobs that hold a secret; Dependabot alerts off on a public repository; the website's repository has no ruleset and allows every merge method. A backlog ticket is filed separately.

## Verification

**Commands:**
- `for f in tests/harness/*.php; do php "$f" || break; done` -- expected: all green
- `git diff --stat 99601da` -- expected: the five files of the tasks and this plan

**Manual checks (if no CLI):**
- Every relative link in `docs/github.md` opens a file that exists.
