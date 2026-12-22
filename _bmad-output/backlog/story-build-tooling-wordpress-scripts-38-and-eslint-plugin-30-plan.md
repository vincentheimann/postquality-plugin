---
title: 'The build tooling moves to @wordpress/scripts 38 and @wordpress/eslint-plugin 30'
type: 'chore'
ticket: '186'
created: '2026-12-22'
status: in-review
route: 'full'
route_source: 'auto'
review: 'quick'
review_source: 'pinned'
lenses_ran: []
review_loop_iteration: 0
baseline_revision: 'ea8f243'
context: ['{project-root}/memory/lifecycle.md', '{project-root}/memory/admin-ui-rebuild.md']
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** `@wordpress/scripts` is on 37.1.0 (latest 38.0.1) and `@wordpress/eslint-plugin` on 28.1.0 (latest 30.0.1). ADR 0017 keeps the build current. Scripts 38 itself depends on eslint-plugin `^30.0.1`, so moving only scripts would leave npm two copies of the plugin.

**Approach:** Move the two devDependency ranges (`^38.0.1`, `^30.0.1`) and regenerate the lock file with one npm command. Prove the shipped admin app is untouched: all eight files in `postquality/admin/build/` hash the same on main's baseline and on the branch, each built from a clean `npm ci`. Rehearsed on 2026-12-22 outside the repo (ticket Notes): lint 0 errors and 5 warnings, 353 of 353 tests, eight identical hashes, audit 0.

## Boundaries & Constraints

**Always:** Only the two ranges in `package.json` change. The lock file changes only what those two majors require. Node stays 22.23.4 here, 22 in CI. Held back as in chore 103: `typescript` `~6.0.3`, `@babel/core` 7, `@wordpress/babel-preset-default` 8.55.0, Jest and its three companions 30.5.0, `react` and `react-dom` 18.3.1.

**Never:** Nothing that ships changes: no file under `postquality/`, `bin/`, `src/`, `tests/`, `jest.config.cjs` or the workflows. No rule disabled, no `eslint-disable`, no drive-by fix of the five warnings (merging their strings would change translations). No `npm update`, no other package bumped. No `git stash`; no other worktree touched. If `npm ci` warns EBADENGINE, stop and name the Node needed.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|--------------|---------------------------|----------------|
| Build identical | baseline and branch builds | the eight SHA-256 lines equal | none |
| A hash differs | any of the eight | the shipped app changed | Stop, report, no merge. A Local walk of the Free and Pro builds becomes owed (`docs/local-verification.md`, as chore 103) and `hitl` becomes true |
| New lint error | `lint:js` exit 1 | fix in code, name file and rule here | Never disable a rule |
| Offline cannot resolve | `npm ci --offline` / `--prefer-offline` fails on the new packages | fall back to the network `npm install`, registry only | Record in Implementation Notes |

</frozen-after-approval>

## Code Map

- `package.json` -- L16 `@wordpress/eslint-plugin` `^28.1.0` → `^30.0.1`; L18 `@wordpress/scripts` `^37.1.0` → `^38.0.1`.
- `package-lock.json` -- regenerated; about 1,970 lines change and 73 fewer `node_modules/` entries (rehearsal).
- `memory/lifecycle.md` -- the Build row (L12): scripts 38.x and eslint-plugin 30.x, check date.
- `memory/admin-ui-rebuild.md` -- L18 "Build tooling (chore 103…)" bullet: "scripts 37" wording.
- `postquality/admin/build/` -- gitignored; the comparison runs here, nothing committed.
- `eslint.config.cjs` -- untouched unless a new error forces it.

## Tasks & Acceptance

**Execution:**
- [ ] Scratch -- `mkdir -p C:/Users/vhe/AppData/Local/Temp/claude/s/178287642624/scratchpad/build186/{before,after}` -- hashes live there, not in the repo
- [ ] Baseline, worktree untouched (ranges still 37/28) -- `node --version` (v22.23.4); `npm ci`; `rm -rf postquality/admin/build`; `npm run build`; `cd postquality/admin/build && sha256sum * > <scratch>/before/sha256.txt` (8 lines); copy the two `*.asset.php` to `before/` -- the baseline without stash or another worktree
- [ ] Baseline lint/tests (cheap, same tree) -- `npm run lint:js` (expect 0 problems) and `npm run test:unit` (353) -- proves the rehearsal's starting state
- [ ] `package.json`, `package-lock.json` -- `npm install --save-dev "@wordpress/scripts@^38.0.1" "@wordpress/eslint-plugin@^30.0.1" --package-lock-only` -- AC 1; see Design Notes for why this command
- [ ] `git diff package.json` -- exactly two lines changed, ranges `^38.0.1` and `^30.0.1`; `git diff --stat` shows only the two files -- AC 1
- [ ] Branch install -- `npm ci` (validates the lock against `package.json`; it removes `node_modules` first); no EBADENGINE -- AC 1
- [ ] Branch checks -- `npm ls @wordpress/scripts @wordpress/eslint-plugin`; `npm run lint:js`; `npm run test:unit`; `npm audit --omit=dev` -- AC 1, 2, 5
- [ ] Branch build -- `rm -rf postquality/admin/build`; `npm run build`; `sha256sum * > <scratch>/after/sha256.txt`; copy the two `*.asset.php` to `after/`; `diff before/sha256.txt after/sha256.txt` -- AC 3
- [ ] `memory/lifecycle.md`, `memory/admin-ui-rebuild.md` -- Build row and L18 bullet name scripts 38.x and eslint-plugin 30.x (versions as installed), check date 2026-12-22, story 186; keep the hold reasons -- AC 6
- [ ] Harness sweep -- `for f in tests/harness/*.php; do php "$f" || break; done` (PHP untouched; harmless)
- [ ] Hand-over -- `git status` shows only `package.json`, `package-lock.json`, the two memory files and this plan; no commit, push or PR (the session does that)

**Acceptance Criteria:**
- Given the branch, when `package.json` and the lock are read, then scripts resolves to 38.x and eslint-plugin to 30.x, one copy each, and no other devDependency range changed.
- Given the installed tree, when lint, unit tests and build run, then lint exits 0, 353 tests pass and the build compiles.
- Given baseline and branch builds from a clean `npm ci`, when the eight files are hashed, then every line matches and both `*.asset.php` `dependencies` lists are equal.
- Given the draft PR, when `gh pr checks` runs (the session's step), then Build admin app, PHP lint and harness sweep, Plugin Check and Free build Plugin Check pass.
- Given `eslint.config.cjs`, when compared with main's, then it is unchanged and the new warnings are listed below.

## Implementation Notes

Built by hand from the workspace root (owner rule 2026-10-16): the session rendered bmad-build and dispatched a Sonnet implementer and an Opus review lens in place of the skill's own dispatches.

Plan approved (session, under the owner's default-recommended rule, 2026-12-22): all three open questions taken as recommended.

Plan written 2026-12-22 from `ea8f243`, against the render folder `postquality-plugin-c71d8dde7705/82e84749062eb7f8fef2` (read from the main clone: `_bmad/render/` is not in the worktree). `node_modules/` and `postquality/admin/build/` are absent in the worktree at planning time.

The five warnings to confirm at build time (`@wordpress/i18n-no-concatenation`, left alone, shipped strings): `src/dashboard.js` L233 and L311, `src/kit/not-connected-notice.js` L44, `src/setup/first-review.js` L169, `src/setup/steps.js` L300. List the actual output here, with any difference.

**No release-notes line:** nothing that ships changes. The devDependencies are not in the zip, and the eight built files are byte-identical (proved by the hashes). If a hash differs this reason fails and the line, the Local walk and `hitl: true` are owed.

## Plan Change Log

## Review Triage Log

Quick lens (Opus, 2026-12-22): no blocking defect. It parsed both lock files (83 added or changed entries, all from registry.npmjs.org with sha512 integrity, no new package name, no new install script or bin), reran lint and the 353 tests, re-hashed the 8 built files, and checked the publish date of all 80 new versions.

- Patched: the two memory inaccuracies (`@wordpress/element` 10.4.1, not 10.1.0; "scripts 37" as current state; the 38.0.0 note widened) and the Code Map line numbers (L16 and L18, checked against `package.json`).
- Recorded, the owner decides the merge date: six transitive versions were published within 72 hours of the lock. serialize-javascript 7.1.6 (2026-12-22T12:33Z, about four hours before the lock; pulled in by copy-webpack-plugin 14, so it runs in `npm run build`, CI and the release's build job), browserslist 4.30.0, baseline-browser-mapping 2.11.46 and electron-to-chromium 1.5.514 run in the build; tldts-core and tldts-icann 7.6.10 only on the unused e2e path. The lens read the 7.1.5 → 7.1.6 diff (index.js escaper rewritten as a linear scan; no new require, network call, env read or eval) and the lock's integrity equals the registry's. Session recommendation: merge after 2026-12-25T12:34Z (72 hours after the newest publish), and re-run `npm audit` then.
- Recorded: CI's four jobs run on the draft PR.

## Design Notes

**The npm command.** `npm install --save-dev "@wordpress/scripts@^38.0.1" "@wordpress/eslint-plugin@^30.0.1" --package-lock-only`.
- Naming the two packages with their ranges edits exactly those two `package.json` lines and re-resolves only their subtrees; every other locked version stays (npm keeps a lock entry that still satisfies its range). `npm update` is refused: it would move everything within range.
- `--package-lock-only` rewrites the lock without touching `node_modules`, so the next `npm ci` is also the proof the lock and `package.json` agree, and the install tested is the clean one CI runs.
- `--save-dev` keeps both in devDependencies (no new direct package, so AGENTS.md's owner-yes rule is not triggered). Declaring the plugin directly keeps npm to one copy, since scripts 38 wants `^30.0.1` too.
- The rehearsal used a plain `npm install` after editing the ranges and got the same two versions.
- Offline fallback: try `--prefer-offline` on the command first; if the cache lacks the new packages, run it online (registry only, no other source). `npm ci` then needs the network once too. Record which was used.

**Order matters:** the baseline is built first, from the untouched tree, because no stash and no other worktree is allowed; the ranges change only after `before/` is saved.

## Verification

**Results (2026-12-22, built; Node 22.23.4, npm 11.1.0):**
- Command run as planned (lock-only, online; `--prefer-offline` not needed). `package.json`: `@wordpress/eslint-plugin` `^28.1.0` → `^30.0.1`, `@wordpress/scripts` `^37.1.0` → `^38.0.1`; nothing else.
- Resolved: scripts 38.0.1, eslint-plugin 30.0.1, one copy each (`npm ls`: scripts' copy deduped). `npm ci` clean, no EBADENGINE.
- Lock: 271 changed `resolved` lines, all `registry.npmjs.org`; `node_modules/` entries 1,547 → 1,474 (1 added: `@wordpress/stylelint-config/node_modules/@wordpress/theme-build-tools` 1.3.1; 74 removed; 82 changed version).
- `lint:js` exit 0, 0 errors, 5 warnings, all `@wordpress/i18n-no-concatenation` (left): `src/dashboard.js` L233, L311; `src/kit/not-connected-notice.js` L44; `src/setup/first-review.js` L169; `src/setup/steps.js` L300. As rehearsed.
- `test:unit` 353 of 353, 15 suites (baseline also 353, lint 0 problems). `npm audit --omit=dev` 0. Harness sweep: no failure. Build: webpack 5.112.2 compiled.
- Hashes (before = main ea8f243 on scripts 37.1.0, after = branch): all eight equal; both `*.asset.php` identical (`diff` empty). Lists in `...\scratchpad\build186\{before,after}\sha256.txt`.
  index.asset.php 1f0ea7e8…0025; index.js 23a719d4…bb1d; meta-box.asset.php 12bd372c…1b50; meta-box.js 07b72633…db4e; style-index-rtl.css 8e28d1bf…3d98; style-index.css 1b23e94a…a0fc; style-meta-box-rtl.css and style-meta-box.css 9b749443…0c50.
- Memory: `lifecycle.md` Build row and `admin-ui-rebuild.md` L18 updated. CI's four jobs: the session's, on the draft PR.

**Commands (Node 22.23.4):**
- `sha256sum` of the 8 files, `before/` vs `after/`: `diff` empty -- pass: eight equal lines (`index.js`, `index.asset.php`, `style-index.css`, `style-index-rtl.css`, `meta-box.js`, `meta-box.asset.php`, `style-meta-box.css`, `style-meta-box-rtl.css`). Any difference: stop, report.
- `dependencies` arrays of `index.asset.php` and `meta-box.asset.php`, `before/` vs `after/` -- pass: equal (WordPress 6.6 floor); implied by identical hashes, shown explicitly.
- `npm run lint:js` -- pass: exit 0, 0 errors, exactly the 5 `i18n-no-concatenation` warnings above; any other warning or any error is listed or fixed in code.
- `npm run test:unit` -- pass: 353 of 353, 15 suites.
- `npm ls @wordpress/scripts @wordpress/eslint-plugin` -- pass: 38.x and 30.x, one copy each (deduped), no `invalid`.
- `npm audit --omit=dev` -- pass: 0 vulnerabilities.
- `for f in tests/harness/*.php; do php "$f" || break; done` -- pass: no failure (untouched, run for completeness).
- `gh pr checks <n>` -- the session's, after the draft PR: Build admin app, PHP lint and harness sweep, Plugin Check, Free build Plugin Check all pass.

**Manual checks (if no CLI):**
- None while the hashes are equal (owner's KISS rule 2026-11-19).

## Open questions

1. **Lock-only regeneration then `npm ci`** (recommended) vs plain `npm install`. Recommended: lock-only plus a clean `npm ci` (proves the lock, matches CI); the rehearsal's plain `npm install` gave the same versions.
2. **Newer 38.x/30.x patch at build time:** accept it if criteria 2 and 3 hold (recommended, per the ticket) vs pin to 38.0.1 / 30.0.1.
3. **The five `i18n-no-concatenation` warnings:** leave and report (recommended); the owner may file a follow-up story, since fixing them changes shipped strings and the German translation.
4. None blocking.
