---
title: 'PQM-23: the tabbed Settings page passes a UX and behaviour review (review from the code, small defects fixed)'
type: 'chore'
ticket: 'PQM-23'
created: '2026-12-23'
status: 'in-review'
route: 'full'
route_source: 'pinned'
review: 'quick'
review_source: 'auto'
lenses_ran: ['context-free-diff']
review_loop_iteration: 0
context: ['{project-root}/docs/north-star.md', '{project-root}/_bmad-output/initiative-post-quality-manager/plan-pqm-23-settings-review-findings.md']
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** The Settings page has five tabs over one form and has never had the review the Dashboard and Post Reviews got; its labels, saves, states and roles are unchecked against the North Star.

**Approach:** Review every tab from the code (no site, no paid call), write one findings document, fix in the same pull request only the clear small defects that carry no design choice, and propose the rest as Jira items for the session to file.

## Boundaries & Constraints

**Always:** cite the PQM-11 audit instead of repeating it; every fix has a harness row; `php -l` and every harness green.

**Never:** change the access matrix, the one-form save, the stored settings shape, the n8n templates, `postquality/readme.txt`, `vendor/freemius/`, `docs/release-notes/unreleased.md`; create Jira items; touch a WordPress site.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|--------------|---------------------------|----------------|
| Ranges held | batch 5000, score 250, age 9999, temperature 5 | 20, 100, 365, 1.0 | — |
| Below ranges | batch 0, score -5, age 0, temperature -2 | 1, 5 (absint), 1, 0.0 | — |
| Forged INF | temperature `1e999` | 1.0; the payload encodes | — |
| Forged arrays | `blog_profile[]`, `notification_url[]`, `custom_model[]` | default profile, empty URL, empty ID | no TypeError |
| Agent table | effort `xhigh`; a model without effort | "Extra high — most thorough"; "—" | — |

</frozen-after-approval>

## Code Map

- `postquality/admin/class-pqm-admin.php` -- `sanitize_settings()`, `render_settings()`, the overrides, Automation and Roles renderers, `render_agent_table()`, new `effort_labels()`.
- `postquality/admin/css/pqm-admin.css` -- the agent box summary's focus.
- `tests/harness/sanitize-matrix-harness.php`, `tests/harness/render-matrix-harness.php` -- rows for each fix.

## Tasks & Acceptance

**Execution:**
- [x] `_bmad-output/initiative-post-quality-manager/plan-pqm-23-settings-review-findings.md` -- the findings, one row each -- criterion 1.
- [x] `postquality/admin/class-pqm-admin.php` -- S1-S3 sanitisation, F1 effort labels, F2 and F3 help texts, A2 icon -- defects without a design choice.
- [x] `postquality/admin/css/pqm-admin.css` -- A1 focus ring -- WCAG 2.4.7.
- [x] both harnesses -- the matrix above and one row per render fix -- criterion 5.

**Acceptance Criteria:**
- Given the findings document, when the owner reads it, then each finding names tab, role and plan, evidence, severity, a fix and its disposition (fixed, item, declined with reason, covered elsewhere).
- Given every harness, when run, then all pass.

## Implementation Notes

- Built from the workspace root by a delegated agent, skill rendered by hand, plan checkpoint passed by default on the owner's sprint word of 2026-12-23, model Claude Opus 5.5 (`claude-opus-5-5`).
- Deviation: a review story, so the review came first and this plan was written after the fixes it drove; the fixes are only those the brief allows without the owner (clear, small, no design choice). The item's step "the owner approves the findings before any fix" is kept for every design finding: none of them is built.
- The item's default names Claude Fable 5.2 as the review model; this review ran on Opus 5.5, the model the session gave the delegated agent.
- No release-note line: no tab is renamed and no field moved (criterion 6); the copy changes and the clamps are in the pull request's "Release note" paragraph for the session.
- The branch was moved to `origin/main` at `d26af72` before the first commit, once #212 merged.
- Not done here: the owner's approval (criterion 1), the walk on built zips (criterion 4), filing the six items (criterion 2's "filed").

## Review Triage Log

- Pass 1, one context-free Sonnet subagent on the diff: 0 high, 0 medium, 2 low. Low 1 (patched): the Command hint said "(not pages)" while the query keeps only the post type `post`; now "published posts from the Posts list (not pages)". Low 2 (dismissed): a row with no score is re-picked only by age; not a realistic state for the three scheduled agents. It also noted the icon row depends on six Pro agents and the CSS row on one literal line: kept, both fail loudly if the markup changes.

## Verification

**Commands:**
- `php -l` on the three touched PHP files -- no syntax errors.
- every `tests/harness/*.php` -- 0 failed (render-matrix 528, sanitize-matrix 234).
