---
id: 189
type: story
title: "The update preview shows what changed"
parent: none
covers: []
after: []
assignee: ""
refined: false
hitl: true
risk: low
estimate: ""
---

# The update preview shows what changed

## Description

A site owner who opens "View details" before updating the plugin reads, on the Changelog tab, what the offered version changes, in the plugin's words. Today the tab shows the first release only. After this story it names the offered version first, with a line or two on what changed, and a few earlier versions below it. Which of those the tab carries is decided at refinement (Notes).

Owner request (2026-12-22, with a screenshot of the "View details" window): "Is it possible to add also the Changelog to the WordPress update preview?" The window says Version 4.2.0. Its Changelog tab shows only "4.0.0 — First release on WordPress.org: AI reviews and Key Takeaways for every post, scored and tracked in WP Admin through your own n8n workflow." and the line "Every release with its notes is on GitHub Releases."

## Acceptance Criteria

(Written before the option is chosen, so they state the outcome, not the mechanism. Refinement completes them.)

1. **The tab names the offered version first**
   **Given** a site on the previous version
   **When** the owner opens View details for the update
   **Then** the Changelog tab names the offered version first and says what changed
2. **The readme stays valid**
   **Given** the readme with the new entry
   **When** it is checked by the WordPress.org readme validator
   **Then** it has no error and no warning
3. **A release without the entry stops**
   **Given** a release PR whose readme has no changelog entry for the proposed version
   **When** `/release` reviews it
   **Then** `/release` stops before the merge and reports the gap

## Boundaries

- Must not change: the `Stable tag` block and its release-please markers.
- Must not change: the readme's other sections.
- Must not change: any plugin code.
- The text follows `docs/brand.md`.

## References

- parent: none
- story 150 (the readme's Changelog rule; its criterion 2 is still open, state backlog)
- story 95 (wrote `= 4.0.0 =`), audit D8 (`_bmad-output/backlog/story-wordpress-org-directory-listing-audit.md` row 26)
- ticket 190 (the copy review of the listing's other sections)
- `docs/distribution.md` L56 (the recorded Changelog rule)
- `.claude/skills/release/SKILL.md` step 3 (the `docs:` notes PR)

## Notes

- Fact (2026-12-22, main at ea8f243): the tab is rendered by WordPress.org from the `== Changelog ==` section of `postquality/readme.txt` L75-77: "= 4.0.0 =", "* First release on WordPress.org: AI reviews and Key Takeaways for every post, scored and tracked in WP Admin through your own n8n workflow.", then the line "Every release with its notes is on [GitHub Releases](https://github.com/vincentheimann/post-quality-manager/releases)." (L79). The link still names the old repository; the old address redirects (workspace CLAUDE.md, chore 156).
- Fact (2026-12-22): the recorded rule, `docs/distribution.md` L56: "| Changelog | the current release only, in one or two lines, with a link to GitHub Releases, and no Upgrade Notice (audit D8; story 95 wrote `= 4.0.0 =`, "First release on WordPress.org"). The full notes stay in docs/release-notes/<version>.md and the release-please CHANGELOG (story 15); the entry for each later release is story 150's (owner, 2026-12-08, story 96's Decision 7) |".
- Fact (2026-12-22): the readme is behind its own rule. The section holds `= 4.0.0 =` only, while 4.0.3 to 4.2.0 shipped. `git log -S"= 4.0.0 =" --all -- '*readme.txt'` finds two commits: 577f14f (2026-10-29, story 95) wrote it, and 3475f93 (2026-11-10, story 70, card preview) touched the text. `git log -G"Changelog|= 4.0.0 =" -- postquality/readme.txt` finds a8961f8 (2026-12-07, the folder move) only. No later commit touched the section. The readme's later commits (19056e1, 2ec284b, 1c81179, b027ed1, 2f0331f and the release-please commits) edited other lines. Story 150 (state backlog) was meant to set the rule and its `/release` step; it is not built.
- Fact (2026-12-22): the D8 decision. "Decision (owner, 2026-10-24, audit D8): the Changelog is one short entry with a link to GitHub Releases; no Upgrade Notice. Story 15's upgrade notes speak to 3.x upgrad…" in `_bmad-output/backlog/story-free-build-meets-the-directory-rules-before-submission.md` L76; the audit row: "26 | R Upgrade Notice (optional) | none | meets (optional) | cosmetic | Skip for the first listing (D8)" in `story-wordpress-org-directory-listing-audit.md` L38. The `== Upgrade Notice ==` section is what WordPress shows in the Plugins list's update row. It is absent on purpose.
- Fact (2026-12-22): where release text lives today: `CHANGELOG.md` (release-please); `docs/release-notes/<version>.md` (the "Upgrading from an earlier version" entries; 4.0.4 to 4.2.0 exist); the GitHub Release body (the `package` job appends the notes file, `.claude/skills/release/SKILL.md` step 3 and 5).
- Fact (2026-12-22): release-please edits `postquality/readme.txt` as a `generic` extra file (`release-please-config.json`, `extra-files`). The readme carries a block `Release-please: x-release-please-start-version` (L7) to `x-release-please-end` (L9) around `Stable tag`. The generic updater rewrites the version number inside that block only. It cannot write a changelog entry, because it replaces a version string and has no text to insert. A changelog entry needs a person or a script.
- Fact (2026-12-22): `/release` step 3 asks for a separate `docs:` PR to `main`, merged before the release PR, that adds or renames `docs/release-notes/<version>.md`. A readme entry could ride in that PR. The `wporg` deploy job ships the tag's readme (`docs/distribution.md` § Release order), so an entry merged before the release PR reaches the listing with the release.
- Fact (2026-12-22): the readme is capped at 10 KB (`docs/distribution.md` L32) and the repo checks its header rows in `release-header-harness.php` Row 7. The readme text must follow `docs/brand.md`. The validator is the WordPress.org form (recipe in `story-free-build-meets-the-directory-rules-before-submission-plan.md`). The directory's guideline on changelog length is not recorded in the repo's docs beyond the L56 rule; not established, not browsed.
- Fact (2026-12-22): Freemius. `docs/distribution.md` records that Freemius re-uploads the readme in the Free build (it only extends `Contributors`, L113). It does not say whether the Pro build's update window reads the same readme. Not established.
- Options to weigh at refinement, none chosen:
  - (a) Keep "current release only", and write it at each release: the notes PR adds two lines. Writer: the agent, in the `docs:` PR. Guard: a `/release` step-3 check that the readme's top changelog entry equals the proposed version.
  - (b) The last few releases (say 3 to 5), each in one or two lines, older ones behind the GitHub link. Writer: the agent, in the `docs:` PR, trimming the oldest. Guard: the same `/release` check, plus a size check against the 10 KB cap.
  - (c) A section generated from `docs/release-notes/<version>.md` or `CHANGELOG.md` by a script the notes PR runs. Writer: the script, with a person reading the result. Guard: a harness that fails when the top entry is not the version, and a CI check that the generated section is current.
- Open question (owner): which option? (b) and (c) change the L56 rule, so the owner decides.
- Open question (owner): is an `== Upgrade Notice ==` line wanted now (it reverses D8)?
- Open question (owner): are the missing 4.0.3 to 4.2.0 entries back-filled?
- Open question: does story 150 criterion 2 fold into this ticket?
- Assumption: risk low, text and one skill step; no code. Confirm or correct.
- Assumption: hitl true. The owner looks at the window on a site after the next release.
