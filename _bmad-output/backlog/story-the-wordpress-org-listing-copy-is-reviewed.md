---
id: 190
type: story
title: "The WordPress.org listing's copy is reviewed"
parent: none
covers: []
after: []
assignee: ""
refined: false
hitl: true
risk: low
estimate: ""
---

# The WordPress.org listing's copy is reviewed

## Description

The listing's Description, Installation and FAQ are checked against release 4.2.0, the brand rules and the policies, and edited where they are wrong, stale or silent on what a new reader needs. The output is a findings list, then the edited readme in a PR. The owner approves the wording, and it ships with the next release (the listing shows the tag's readme).

Owner request (2026-12-22): "Add also a backlog item to review with Fable the content of the description, FAQ and installation on WordPress.org."

Constraint: the review itself is the session model's work (Claude Fable); lower models may gather facts.

## Acceptance Criteria

(Written before refinement.)

1. **Every statement is true of 4.2.0**
   **Given** the readme's Description, Installation, FAQ and short description line
   **When** each statement is checked against the code or document that backs it
   **Then** the findings list names, for each, the source checked and the verdict (keep, change, add, remove)
2. **The copy follows the brand and the policies**
   **Given** the edited readme
   **When** it is read against `docs/brand.md`, `docs/user-paths.md`, the site `postquality.com` and `docs/policies/`
   **Then** no line breaks a brand rule or is contradicted by a policy
3. **The readme validates**
   **Given** the edited readme
   **When** it is checked by the WordPress.org validator
   **Then** it has no error and no warning, the short description is 150 characters or fewer, and the file is under the 10 KB cap
4. **The owner approves the wording**
   **Given** the findings list and the edited readme in a PR
   **When** the owner reads the card preview (`bin/directory-preview.php`)
   **Then** the owner approves the wording, or names what to change

## Boundaries

- In scope: `postquality/readme.txt` sections Description (L15), Installation (L25), Frequently Asked Questions (L33) and the short description line (L13).
- Out of scope unless the review finds a contradiction: External services, Screenshots captions, Changelog (ticket 189), the banner and icons.
- Must not change: the readme header rows and the `Stable tag` block.
- Must not change: any plugin code.
- The review is the session model's work; lower models may gather facts.

## References

- parent: none
- ticket 189 (the Changelog tab)
- bug 147 (admin copy that names fields and labels the user does not see; the same kind of check, for WP Admin)
- story 150 (site copy and Terms lines)
- `docs/distribution.md` L45 (the short description is the brand tagline, verbatim, 150 characters at most) and L67 (card preview approved 2026-11-10, story 70, by `bin/directory-preview.php`; recipe in `docs/local-verification.md`)
- `docs/brand.md`, `docs/user-paths.md`, `docs/policies/`

## Notes

- Fact (2026-12-22, main at ea8f243): the sections to review, `postquality/readme.txt`: short description L13; Description L15; Installation L25; FAQ L33 with four questions: "= What does it cost me in AI calls? =" (L35), "= Does it work on a multisite network? =" (L41), "= What does Free include, and what does Pro add? =" (L45), "= Where is the source code? =" (L49).
- Fact (2026-12-22): `docs/distribution.md` records where each section's text came from (rows L47-56): the Description from README.md "Why this exists" and "Features" and story 60 (the copywriting skill); Installation from README.md and the n8n Workflow page's steps (story 40); the FAQ from README requirements, single-site only, what Free includes and the cost (story 49).
- Checks to run, each against a cited source:
  - Commands in Free and Pro, the setup dialog and "Set up by hand", the first review, costs, multisite and where the source is: against the code and docs (the review cites each).
  - `docs/brand.md`: name, tone, words to avoid. The short description must equal the tagline there.
  - `docs/user-paths.md`: the reader is a professional blogger; what they need to decide to install.
  - The site `postquality.com` and `docs/policies/`: no claim the policies contradict.
  - The validator: no error or warning; the 150-character short description limit and the 10 KB cap, as the repo's docs record them.
- FAQ candidates, as input and not decided content (from recent tickets): what n8n is and whether it is required; what an API key costs; what data leaves the site; Free vs Pro; what happens to results on uninstall.
- Deliverable order: findings list first (keep, change, add, remove, each with reason and source checked), then the edited readme in a PR.
- Open question (owner): does the findings list go to the owner before any edit, or with the edited readme in one PR?
- Open question (owner): do ticket 189 and this one ship in the same release, since both edit `readme.txt`?
- Assumption: risk low, text only. Confirm or correct.
- Assumption: hitl true. The owner approves the wording.
