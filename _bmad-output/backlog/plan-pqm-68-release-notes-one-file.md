---
title: 'Each change writes its release note in its own file'
type: 'chore'
ticket: 'PQM-68'
created: '2026-12-23'
status: 'built'
route: 'quick'
---

## Intent

**Problem:** every pull request appended to `docs/release-notes/unreleased.md`; each merge put the others in conflict and GitHub runs no checks on a conflicting pull request.

**Approach:** a note is one file `docs/release-notes/unreleased/pqm-<nn>-<short-slug>.md`. `php bin/join-release-notes.php <version>` joins them (natural file-name order; sections Upgrading, What's new, What changed, Fixed; no heading = What's new) into `<version>.md`, deletes them and leaves `.gitkeep`. `tests/harness/release-notes-harness.php` fails on a note outside the folder, on `unreleased.md` coming back, and on a bad name. `release.yml` is unchanged.

## Acceptance (PQM-68)
1 new note = new file; 2 one command joins, stable order, folder empty but present; 3 harness; 4 `/release`, `docs/github.md`, `docs/distribution.md`, `AGENTS.md`, the BMad build instructions, the PR template and CONTRIBUTING name the new way; 5 `unreleased.md` was already gone after 4.3.0 (nothing to move); 6 cannot be proven before the next release: `/release` step 3 says what to check.

## Implementation Notes
Built from the workspace root by a delegated agent, skill rendered by hand not run (quick route, plan written directly), plan checkpoint passed by default on the owner's word of 2026-12-23, model Sonnet 5.5.

## Review Triage Log
Review by a second model (Opus 5.5), 2026-12-23, on draft pull request #237. Patched on the branch:
- High: a version typed with a trailing newline passed the check (`$` in the pattern), the write failed and the notes were deleted anyway (exit 0). The version is now matched with `\A…\z`, and the notes are deleted only after `<version>.md` is on disk whole.
- Medium: a heading typed in another case or after a UTF-8 BOM, or with a typo, made a stray section or fell under What's new with the heading in its text. Headings are now matched whatever the case; a BOM and Windows line endings are dropped; an unknown heading, a second heading or a heading alone is refused before anything is written.
- Medium: no instruction told a note's author which first line to write; the Definition of Done (`AGENTS.md`, `_bmad/custom/bmad-build.toml`), `CONTRIBUTING.md` (with an example) and the pull request template now say it.
- Low: the joined file now always opens with Upgrading from an earlier version, as every `<version>.md` has since 4.0.0.
- Low, not patched: this plan is shorter than the full route's (no I/O & Edge-Case Matrix); the harness carries the cases instead.
