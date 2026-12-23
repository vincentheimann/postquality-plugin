---
id: 196
type: story
title: "The GitHub settings found on 2026-12-23 are decided and tidied"
parent: none
covers: []
after: []
assignee: ""
refined: false
hitl: true
risk: medium
estimate: ""
---

# The GitHub settings found on 2026-12-23 are decided and tidied

## Description

Four points about the project's GitHub repositories were found on 2026-12-23 by reading GitHub's API (nothing was changed). Each is an owner decision: keep it as it is, or change it and say how. This chore records the four answers and then applies only the changes the owner approved. A GitHub setting is changed only with the owner's word, after the current value and the documented mechanism are read (`memory/lessons.md` 2026-10-08, "Proposing a repo-settings change before verifying it").

`docs/github.md` (arriving through the pull request of branch `chore/github-docs`) lists these four as open points; after both pull requests merge, its list and this ticket must say the same, and the chore updates the document with each answer.

## Acceptance Criteria

(Written before the answers. Refinement completes them.)

1. **Each point has an answer on record**
   **Given** the four points below
   **When** the ticket is read after the owner has answered
   **Then** each says "kept" or "changed", with the owner's wording and the date
2. **A change is applied by its documented mechanism and read back**
   **Given** an answer "change"
   **When** it is applied
   **Then** the new value is read from GitHub's API afterwards and recorded next to the old one
3. **The document follows**
   **Given** `docs/github.md` once on `main`
   **When** it is read
   **Then** the four points are no longer open and state the value in force

## Boundaries

- Must not change: any GitHub setting before the owner's word on that point.
- Must not change: the release path (`release.yml`'s jobs and their order, `FREEMIUS_API_TOKEN`'s scope). A pin change keeps each action at the version it runs today.

## References

- parent: none
- `.github/workflows/ci.yml`, `.github/workflows/release.yml`
- `docs/github.md` (arriving through the pull request of branch `chore/github-docs`)
- `memory/lessons.md` 2026-10-08, "Proposing a repo-settings change before verifying it"; 2026-10-08, "Reporting CI green from workflow runs instead of the PR's checks"

## Notes

All four read through GitHub's API on 2026-12-23. The repositories are the plugin's and the website's, both under the owner's account.

**(a) Four registered workflows with no file on `main`.** Four workflows named "Story 131 … (throwaway)" are still registered as active on the plugin's repository, although their files are not on `main` (`.github/workflows/` holds `ci.yml` and `release.yml` only, read 2026-12-23, main at 99601da). Why they stay registered is `[VERIFY]` (presumably a branch once carried the files). Which mechanism removes or disables a registration with no file (a disable through the API, or none) is `[VERIFY]` in GitHub's documentation before anything is proposed.
- Open question (owner): keep them (harmless, listed as active), or have them disabled?

**(b) Actions pinned by tag, not by commit.** Read in the two files (2026-12-23):
- `ci.yml`, every action is by tag except the plugin-check action: `actions/checkout@v7` (L60, L98, L148, L170), `actions/setup-node@v7` (L62), `actions/upload-artifact@v7` (L89, L186), `shivammathur/setup-php@v2` (L105, L123, L172), `actions/download-artifact@v8` (L151, L177). Pinned by commit: `wordpress/plugin-check-action@10857da…` (L157, L192).
- `release.yml`, the `build` job (L104; it holds `FREEMIUS_API_TOKEN`, L171) uses tags: `actions/checkout@v7` (L119), `actions/setup-node@v7` (L130), `actions/upload-artifact@v7` (L156, L262, L332). The `release-please` job (L87) uses `googleapis/release-please-action@v5` (L100).
- `release.yml`, the other jobs pin by commit: `scan` (L343: `download-artifact` L351, `plugin-check-action` L369), `package` (L385: `checkout` L397, `download-artifact` L405, `attest` L424) and `wporg` (L473: `checkout` L487, `10up/action-wordpress-plugin-deploy` L538). The file's own comment says the deploy action is "pinned by commit" (L64).
- The repository does not require pinning by commit sha (read through the API; the setting is `[VERIFY]` by name before any change).
- Open question (owner): keep tags for the CI jobs and the two release jobs, or pin by commit every action of `ci.yml` and the `build` and `release-please` jobs, and turn on the repository setting that requires it? A pin by commit is read from the tag's commit and needs a comment with the version, as the pinned jobs show.

**(c) Dependabot is off on the plugin's public repository.** Dependabot alerts and Dependabot security updates are off. The repository is public and has a JavaScript build (`package.json`, `package-lock.json`).
- Open question (owner): switch on alerts, security updates, both, or neither? Alerts alone only notify; security updates open pull requests that the project's own rules then handle (a draft pull request, merge stays the owner's).

**(d) The website's repository and the plugin's differ.** The website's repository has no ruleset and allows merge commits, squash and rebase; the plugin's allows rebase only (the workspace's recorded rule: rebase-merge only, never merge `main` into a branch).
- Open question (owner): bring the website's merge methods in line with the plugin's (rebase only), and add a ruleset like the plugin's, or keep it as it is? The plugin's ruleset is read first, and the same one is proposed, not invented (what it holds is `[VERIFY]`, not read in this pass).

- Assumption: risk medium; one GitHub setting can stop a release if a pin or a required check is wrong. No setting changes before the owner's word. Confirm or correct.
- Assumption: hitl true, the owner answers four questions and approves each change.
