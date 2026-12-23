---
title: 'Each change writes its release note in its own file'
type: 'chore'
ticket: 'PQM-68'
created: '2026-12-23'
status: 'in-progress'
route: 'quick'
---

## Intent

**Problem:** every pull request appended to `docs/release-notes/unreleased.md`; each merge put the others in conflict and GitHub runs no checks on a conflicting pull request.

**Approach:** a note is one file `docs/release-notes/unreleased/pqm-<nn>-<short-slug>.md`. `php bin/join-release-notes.php <version>` joins them (natural file-name order; sections Upgrading, What's new, What changed, Fixed; no heading = What's new) into `<version>.md`, deletes them and leaves `.gitkeep`. `tests/harness/release-notes-harness.php` fails on a note outside the folder, on `unreleased.md` coming back, and on a bad name. `release.yml` is unchanged.

## Acceptance (PQM-68)
1 new note = new file; 2 one command joins, stable order, folder empty but present; 3 harness; 4 `/release`, `docs/github.md`, `docs/distribution.md`, `AGENTS.md`, the BMad build instructions, the PR template and CONTRIBUTING name the new way; 5 `unreleased.md` was already gone after 4.3.0 (nothing to move); 6 cannot be proven before the next release: `/release` step 3 says what to check.

## Implementation Notes
Built from the workspace root by a delegated agent, skill rendered by hand not run (quick route, plan written directly), plan checkpoint passed by default on the owner's word of 2026-12-23, model Sonnet 5.5.
