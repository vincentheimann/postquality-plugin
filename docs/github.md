# GitHub: workflows, release steps and settings

_What the project does on GitHub, written for the owner or a new maintainer. Every statement comes from a file of this repository or from the settings read through the GitHub API on 2026-12-23. A step no record states is marked `[VERIFY]` with where to check. Secrets appear by name only, never their value._

Other pages keep their own facts, and this one links to them: the Freemius and WordPress.org fields in [`distribution.md`](distribution.md) (§ Release order holds the Freemius table), the agent's checklist in [`../.claude/skills/release/SKILL.md`](../.claude/skills/release/SKILL.md), and the history behind the pipeline in [`../memory/delivery-pipeline.md`](../memory/delivery-pipeline.md).

## 1. Repositories

| Repository | What it is | Visibility |
|---|---|---|
| `vincentheimann/postquality-plugin` | The WordPress plugin, the n8n workflow template, the workflows below. Its plugin folder is `postquality/`. | public since 2026-11-11 (entry 4.8) |
| `vincentheimann/postquality.com` | The public website, built by GitHub Pages (no workflow file of its own). | public |

Settings of both are in § 4.

## 2. Workflows

Both files are in `.github/workflows/`. Their header comments hold the story-by-story history; this section says what they do now.

### `ci.yml` (name: CI)

- **When it runs.** On every pull request, and on a push to `main`. A push to any other branch runs nothing: its pull request's run covers it. A newer run on the same pull request cancels the older one. Runs on `main` are never cancelled.
- **No path filter.** `main` requires four checks, and a required check that a filter skipped never reports, so the merge would wait for ever.
- **Permissions and secrets.** No `permissions:` block and no secret.

| Job id | Check name | What it does | Runs on |
|---|---|---|---|
| `build` | Build admin app | Lints the JavaScript, runs the JS unit tests, builds the admin app, asserts the built files exist, uploads them as the `admin-build` artifact. | pull request and push to `main` |
| `php` | PHP lint and harness sweep | Lints every plugin PHP file and runs every harness in `tests/harness/` on PHP 8.1 (the header's `Requires PHP` floor), then again on 8.3. | pull request and push to `main` |
| `plugin-check` | Plugin Check | Runs WordPress Plugin Check on the built plugin folder, `vendor/` excluded. An error fails the job; a warning does not. | pull request only |
| `free-build` | Free build Plugin Check | Strips the premium code the way Freemius does (`bin/build-free.php`), uploads the result as the `free-build` artifact, runs Plugin Check on it with the same settings. | pull request only |

**Required.** The four check names in the second column are the ones the ruleset "main: CI checks" requires on `main` (§ 4). A new WordPress major turns `Plugin Check` and `Free build Plugin Check` red until the readme's `Tested up to` is raised.

**Release pull requests run no CI.** release-please opens them with the repository's own token, and events made with that token start no workflow. The four checks therefore show as missing on a release pull request. That is expected: it is merged past them with the admin bypass (owner, 2026-10-28). Until 2026-12-23 the owner merged it; since then the lead agent merges it itself, and the owner keeps the approval of the WordPress.org deploy.

### `release.yml` (name: Release)

- **When it runs.** On every push to `main`, and by manual dispatch (Actions → Release → Run workflow). The dispatch has two inputs: `wporg_version` (deploy that published version to WordPress.org; empty means build only) and `wporg_dry_run` (ticked by default: commit nothing).
- **Default permission.** `permissions: {}`: every job asks for exactly what it needs.
- **Order.** Five jobs, one after the other. A step that fails before the upload leaves the GitHub Release a draft.

| Job id | Name in the run | What it does | Permissions, secret |
|---|---|---|---|
| `release-please` | Release PR | Keeps one release pull request open on `main`. Merging that pull request tags `v<version>` and creates a draft GitHub Release. | contents, issues, pull-requests: write |
| `build` | Build, Freemius and the Free build check | Builds the tagged commit, zips `postquality/`, uploads that zip to Freemius as an unreleased (pending) version, fetches the Free and Pro builds Freemius generates, checks the Free build and compares it with `bin/build-free.php`, records its sha256. On a dispatch it only builds and keeps the zip as an artifact: no Freemius call, no tag, no release. | contents: read; secret `FREEMIUS_API_TOKEN` |
| `scan` | Plugin Check on the Free build | Checks the Free build's sha256, runs Plugin Check on it as CI's Free build job does. An error, or a scan that did not report, stops the release. Warnings do not. | no permission, no secret |
| `package` | Publish the release | Checks the Free build's sha256 again, attests it (a signed record that this release run made that file), attaches it to the draft as `postquality-<version>.zip`, appends `docs/release-notes/<version>.md` to the notes, publishes the release as Latest. | contents, id-token, attestations: write |
| `wporg` | Deploy to WordPress.org | After a green `package` job, and only after the owner approves the job. Proves the zip is the attested Free build. Mode `live` (a release push, or a dispatch with `wporg_dry_run` unticked, with `SVN_PASSWORD` stored) makes one SVN commit of `trunk`, `assets/` and `tags/<version>`; `dry-run` commits nothing; a version already in the listing ends in `plan` with no SVN command. | environment `wordpress-org`; secret `SVN_PASSWORD` (the environment's one secret); contents, attestations: read |

**Where the release notes come from.** Each change writes its note as one new file in `docs/release-notes/unreleased/` (`pqm-<nn>-<short-slug>.md`), so two pull requests never edit the same file. Before a release, a `docs:` pull request runs `php bin/join-release-notes.php <version>`, which writes `docs/release-notes/<version>.md` and empties the folder (`.gitkeep` stays). `release.yml` is unchanged: its `package` job still reads `docs/release-notes/<version>.md`. The harness `tests/harness/release-notes-harness.php` fails when a note sits outside the folder or `unreleased.md` comes back (PQM-68).

**What leaves a release a draft.** A red `build` or `scan`, missing or empty release notes, or a digest mismatch in `package`. The fix is in [`../.claude/skills/release/SKILL.md`](../.claude/skills/release/SKILL.md) steps 5, 7 and 8. **Re-run failed jobs, never "Re-run all jobs"**: a full re-run starts `release-please` again, which finds the pull request already tagged, so `build`, `scan`, `package` and `wporg` are skipped and the draft stays untouched. This is read from the workflow, not seen on a real run (`/release` step 5).

**What a red `wporg` job leaves.** The GitHub Release stays published. Fix the cause, then re-run that job.

**Which actions are pinned how.** Every action of `ci.yml` and `release.yml` is pinned by full commit sha, with the release it stands for in a trailing comment (`# vX.Y.Z`). Each pin is the commit the former tag pointed to on 2026-12-23, so the versions that run did not change. The repository setting that would require pinning (`sha_pinning_required`) stays off until the owner turns it on after a Release run has proven the pins. See § 7.

## 3. A release, step by step for the owner

The agent's checklist is the `/release` skill ([`../.claude/skills/release/SKILL.md`](../.claude/skills/release/SKILL.md)); the Freemius side is in [`distribution.md`](distribution.md) § Release order. Step 3, the merge, is the lead agent's since 2026-12-23 (owner's rule; until then the owner merged); steps 5 to 7 stay the owner's (6 and 7 happen outside GitHub, with the owner's own accounts), in order. A subagent never merges; no agent tags or pushes to `main`.

1. **Before the merge, the agent reports.** The agent gives its report to the owner in its session and tells the owner just before it merges; the report is about the release pull request "release <version>" on GitHub. It covers the version in the files, the changelog, the release notes `docs/release-notes/<version>.md` (`docs/release-notes/unreleased/` must hold no note: the notes are joined into `<version>.md` by `php bin/join-release-notes.php <version>`, which leaves the folder empty but present) and the readme's Changelog entry (`postquality/readme.txt` on `main` names this version, the one entry View details shows). If the notes or the entry are missing, a separate `docs:` pull request fixes it first.
2. **Check the order of merges.** Before the release pull request merges, the previous push's `Release PR` job must be done. After it merges, nothing else merges into `main` until its own Release run's `Release PR` job is done. Two merges 15 seconds apart once opened a duplicate release pull request (4.1.0).
3. **The lead agent merges the release pull request** (rebase-merge; the repository allows no other method), once its final check passed, and tells the owner just before. It shows the four checks as missing: it is merged past them with admin rights. If GitHub refuses the merge past the required checks for the session's account, the owner merges it on the session's word (GitHub, the pull request's page, "Rebase and merge").
4. **Watch the Release run** (GitHub → Actions → Release). The jobs of § 2 run in order. A draft that stays a draft: see § 2, and re-run the failed jobs only.

   **Hand publish of a draft (rare).** Only when a re-run cannot fix the run (more than 30 days after it, or a later version already on Freemius), and only for a run whose `scan` job was green and whose `package` job stopped after its digest check printed `OK` and its attest step was green. Any other run ships as the next patch version. The owner then publishes the draft by hand on the release's page on GitHub; the file to attach and the boxes to tick are in [`../.claude/skills/release/SKILL.md`](../.claude/skills/release/SKILL.md) step 5.
5. **Approve the `wporg` job** (GitHub, the same run's page, the waiting `wporg` job). Every `wporg` run waits for the owner, in every mode. Before approving, check the run's event (a push of the release, or a dispatch), the version in the run's title or inputs, and for a dispatch the `wporg_dry_run` box. Rejecting it, or never approving it, leaves the release published and untouched.
6. **Confirm the release on WordPress.org.** Release Confirmations are on for the listing: after the job's SVN commit, WordPress.org emails the owner, and the listing keeps the previous version until the owner confirms the release on its wordpress.org page (the link is in that email). `[VERIFY]` the page's exact labels on WordPress.org itself; no file of this repository records them. Check the result at `https://api.wordpress.org/plugins/info/1.2/?action=plugin_information&request[slug]=postquality`.
7. **Release the version in Freemius** (Freemius dashboard → Deployment → the version → Released). The job uploads every version as pending and never sets Released or Beta, so licensed sites get nothing until this step. "Release plans" has been on since 2026-10-28 and holds no version back.

Two rules that hold at any release:
- **After a red check or red scan,** the release stays a draft and the Freemius version stays pending. Deleting that pending version is the owner's choice in the Freemius dashboard; the fix then ships as the next patch version.
- **WordPress.org deploys are live.** 4.0.9 was deployed by hand on 2026-12-10, and 4.1.0 was the first release through the job the same day (`memory/delivery-pipeline.md`). Since 4.1.0, approving `wporg` on a release push is a live SVN commit. A dry run stays possible by dispatching `release.yml` on `main` with `wporg_version` = `<version>` and `wporg_dry_run` ticked.

## 4. Settings

Read through the API on 2026-12-23 (§ 6 gives the commands) unless a row carries another date. Where a row came from an earlier record, its date and source are kept.

### 4.1 `vincentheimann/postquality-plugin`

**Identity and community** (these rows come from the story 48 record; each carries its own date):

| Field | Value | Source / owner |
|---|---|---|
| Repository | github.com/vincentheimann/postquality-plugin (`post-quality-manager` until chore 156), public since 2026-11-11 (entry 4.8) | epic-delivery-pipeline |
| Description | the tagline in docs/brand.md (set 2026-10-09) | story 48 |
| Topics | `wordpress-plugin`, `content-quality`, `n8n`, `ai` (set 2026-10-09; topics may name integrations, the product name may not) | story 48 |
| Website | https://postquality.com (set 2026-10-09) | story 48 |
| Community files | `SECURITY.md`, `CONTRIBUTING.md`, `.github/ISSUE_TEMPLATE/` (bug, feature, config), `.github/PULL_REQUEST_TEMPLATE.md` | story 48 |
| Release conventions | release-please on Conventional Commits, rebase merges, `postquality-<version>.zip` per release (`post-quality-manager-<version>.zip` up to 4.0.8); public since 4.0.0 (entry 4.8), the zip is the Free build (pre-releases before it) | memory/delivery-pipeline.md |

**Features and merging** (read 2026-12-23):

| Setting | Value |
|---|---|
| Merge methods | rebase only (squash and merge commits off) |
| Auto-merge | off |
| Delete branch on merge | off |
| Issues, Projects | on |
| Wiki | off |
| Discussions | off, and they stay off (owner, 2026-11-11; story 48; decision at entry 4.8) |

**Default branch `main`.** Two rulesets, applied by the owner on 2026-11-11 (story 48, entry 4.8), both active when read on 2026-12-23. No classic branch protection, which would exempt admins by default (GitHub's docs).

| Ruleset | What it does | Bypass |
|---|---|---|
| "main: CI checks" | requires the checks `Build admin app`, `PHP lint and harness sweep`, `Plugin Check`, `Free build Plugin Check` (from GitHub Actions); not strict | repository role (admin), always: for release pull requests |
| "main: no force push" | blocks deletion and non-fast-forward pushes | none: admins cannot force push either |

**Environment `wordpress-org`** (set up by the owner for story 96, 2026-12-08; read 2026-12-23):

| Setting | Value |
|---|---|
| Required reviewer | `vincentheimann` |
| Prevent self-review | off (self-review allowed): the owner approves, and until 2026-12-23 also merged the release pull request (the lead agent merges it now) |
| Administrators can bypass | no |
| Deployment branches | `main` only |
| Secret | `SVN_PASSWORD` (one) |
| Variable | none |

**Secrets and variables.** Repository secret `FREEMIUS_API_TOKEN`; no repository variable. Details of each secret: § 5.

**Actions** (read 2026-12-23):

| Setting | Value |
|---|---|
| Actions | enabled, all actions allowed |
| Pin actions to a sha | not required |
| Default workflow permission | read |
| Actions may create and approve pull requests | yes |
| Registered workflows | `CI`, `Release`, and four "Story 131 … (throwaway)" workflows whose files are not on `main` (§ 7) |

**Security** (read 2026-12-23; secret scanning, push protection and private vulnerability reporting were applied on 2026-11-11, story 48, entry 4.8; owner, read back through the API, story 48; the fallback address for reports is hello@postquality.com, story 46, in `SECURITY.md`):

| Setting | Value |
|---|---|
| Secret scanning | on |
| Push protection | on |
| Private vulnerability reporting | on |
| Dependabot alerts, Dependabot security updates | off (§ 7) |
| Immutable releases | off |
| Webhooks | none |
| Pages | none |

### 4.2 `vincentheimann/postquality.com`

Read 2026-12-23. The site is built by GitHub's own `pages-build-deployment`; the repository has no workflow file. Hosting and DNS of the site: [`distribution.md`](distribution.md) § Website.

| Setting | Value |
|---|---|
| Visibility | public |
| Merge methods | merge commit, squash and rebase all allowed |
| Issues, Projects, Wiki | on |
| Discussions | off |
| Rulesets, branch protection | none |
| Pages source | deploy from branch `main`, path `/` |
| Custom domain, HTTPS | `postquality.com`, HTTPS enforced |
| Environment `github-pages` | deployment branches `main` and `gh-pages` |
| Secrets, variables | none |
| Default workflow permission | read |
| Secret scanning, push protection | on |
| Private vulnerability reporting | off |
| Webhooks | none |

## 5. Secrets

The project holds two secrets on GitHub (`FREEMIUS_API_TOKEN`, `SVN_PASSWORD`) and one plain value (`SVN_USERNAME`). Their values are never in a repository, a log or an artifact, and an agent never opens or prints one.

| Name | Kept in | Used by | Where its value comes from | How it is replaced |
|---|---|---|---|---|
| `FREEMIUS_API_TOKEN` | repository secret | `release.yml`, `build` job | the "API Bearer Authorization Token" in the Freemius product's Settings → API & Keys | Regenerating the product's secret key in Freemius invalidates it. Then set the repository secret again (GitHub → Settings → Secrets and variables → Actions). |
| `SVN_PASSWORD` | secret of the environment `wordpress-org` | `release.yml`, `wporg` job | the SVN password generated on WordPress.org under the account's Account & Security → SVN credentials (not the account password) | Generating a new one on WordPress.org invalidates every earlier one. Then replace the environment's secret (GitHub → Settings → Environments → `wordpress-org`). |
| `SVN_USERNAME` | not a secret: a plain value, `postquality`, in the `wporg` job's `env` | `release.yml`, `wporg` job | the WordPress.org account that owns the listing | A secret equal to the slug would mask every "postquality" in the log, so it stays a plain value. |

`[VERIFY]` The GitHub menu labels used on this page ("Actions → Release → Run workflow", "Settings → Secrets and variables → Actions", "Settings → Environments") are GitHub's as of 2026-12; no file of the repository records them. Check them on GitHub itself if they moved.

`SVN_PASSWORD` is never a repository or organisation secret: GitHub falls back to those, and any branch's workflow file can read a repository secret. An agent checked the secret names before the first live deploy (`docs/distribution.md`, row "SVN deploy credentials"); § 6's calls repeat that check. The full record is in [`distribution.md`](distribution.md) § WordPress.org plugin directory (row "SVN deploy credentials") and § Release order (row "Secret").

## 6. Read the settings again

Run these with the `gh` command, signed in as the owner. They only read. Use the repository name in each call as it is written.

```
gh api repos/vincentheimann/postquality-plugin
gh api repos/vincentheimann/postquality-plugin/rulesets
gh api repos/vincentheimann/postquality-plugin/rulesets/<id>
gh api repos/vincentheimann/postquality-plugin/branches/main/protection
gh api repos/vincentheimann/postquality-plugin/environments
gh api repos/vincentheimann/postquality-plugin/environments/wordpress-org
gh api repos/vincentheimann/postquality-plugin/environments/wordpress-org/secrets
gh api repos/vincentheimann/postquality-plugin/environments/wordpress-org/deployment-branch-policies
gh api repos/vincentheimann/postquality-plugin/environments/wordpress-org/variables
gh api repos/vincentheimann/postquality-plugin/vulnerability-alerts
gh api repos/vincentheimann/postquality-plugin/immutable-releases
gh api repos/vincentheimann/postquality-plugin/actions/secrets
gh api repos/vincentheimann/postquality-plugin/actions/variables
gh api repos/vincentheimann/postquality-plugin/actions/permissions
gh api repos/vincentheimann/postquality-plugin/actions/permissions/workflow
gh api repos/vincentheimann/postquality-plugin/actions/workflows
gh api repos/vincentheimann/postquality-plugin/hooks
gh api repos/vincentheimann/postquality-plugin/private-vulnerability-reporting
gh api repos/vincentheimann/postquality-plugin/pages
gh api repos/vincentheimann/postquality.com
gh api repos/vincentheimann/postquality.com/rulesets
gh api repos/vincentheimann/postquality.com/pages
gh api repos/vincentheimann/postquality.com/environments
gh api repos/vincentheimann/postquality.com/actions/secrets
gh api repos/vincentheimann/postquality.com/actions/permissions/workflow
gh api repos/vincentheimann/postquality.com/branches/main/protection
gh api repos/vincentheimann/postquality.com/environments/github-pages/deployment-branch-policies
gh api repos/vincentheimann/postquality.com/actions/variables
gh api repos/vincentheimann/postquality.com/hooks
gh api repos/vincentheimann/postquality.com/private-vulnerability-reporting
gh api repos/vincentheimann/postquality.com/vulnerability-alerts
```

Notes on the answers:
- `branches/main/protection` answers "not protected" (404): the rules are the rulesets.
- `pages` answers 404 on the plugin repository, which has no Pages.
- Secret calls list names only; GitHub never returns a value.
- Dependabot alerts are read with `vulnerability-alerts`, which answers 204 when they are on and 404 when they are off (404 on both repositories on 2026-12-23). `security_and_analysis` in the first call holds secret scanning, push protection and Dependabot security updates.

**The rule of this page.** A change to a workflow file or to a GitHub setting updates this page in the same pull request (`AGENTS.md` § Definition of Done). `/lcm` step 7 reads the settings again with these commands and corrects the page where they differ.

## 7. Open points

Found by the read of 2026-12-23. This page does not fix them; each is a question for the owner. A backlog ticket is filed separately.

1. The four "Story 131 … (throwaway)" workflows are still registered although their files are not on `main`. Remove them?
2. Pinning (a), done: every action of both workflows is pinned by commit sha (pull request of PQM-37). Requiring it (b), waiting for the owner: turn on `sha_pinning_required` only after that pull request is merged and a Release run has shown the `Release PR` and `build` jobs green.
3. Dependabot alerts and security updates are off on a public repository. Turn them on?
4. `postquality.com` has no ruleset and allows every merge method, unlike the plugin repository. Align it?
