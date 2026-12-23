# Plan PQM-37 (part A): pin every GitHub Action by commit sha

Route: oneshot. Files: `.github/workflows/ci.yml`, `.github/workflows/release.yml`, `docs/github.md`.

## Steps
1. Resolve each tag to its commit with `gh api repos/<owner>/<action>/git/ref/tags/<tag>` (an annotated tag is dereferenced with `.../git/tags/<sha>`).
2. Replace each `@<tag>` by `@<40-char sha> # <exact release>`; touch nothing else.
3. Correct `docs/github.md` § 2 and § 7 point 2.
4. Commit type `ci:` (not counted by release-please for a version bump).

## Out of scope
Every GitHub setting (owner's checklist in the item), a Dependabot configuration (proposal only).

## Implementation Notes
Built from the workspace root by a delegated agent, skill rendered by hand not needed for a oneshot of this size, plan checkpoint passed by default on the owner's sprint word of 2026-12-23, model Sonnet 5.5.
