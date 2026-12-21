---
title: 'A missing Yoast score says why and what to do'
type: 'feature'
ticket: 173
created: '2026-12-21'
status: 'built'
baseline_revision: '8e23e7a23db498715b90ff84b98ea43e2d54684c'
route: 'full'
route_source: 'auto'
review: 'quick'
review_source: 'pinned'
lenses_ran: ['quick']
review_loop_iteration: 0
context:
  - '{project-root}/_bmad-output/backlog/story-a-missing-yoast-score-says-why-and-what-to-do.md'
  - '{project-root}/docs/brand.md'
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** On Post Reviews the Yoast SEO column shows grey dashes whose only explanation is a mouse-only native tooltip that gives the wrong instruction ("open the post") and never names the missing focus keyphrase; a screen reader hears a bare dash, and a stored zero shows "SEO 0".

**Approach:** One help button beside the column's header (`@wordpress/components` `Dropdown`) explains both cases; each dash gets a short hover text plus the same words as screen-reader text through an optional `ScoreBadge` prop only the Yoast badges pass; the Yoast badges read a zero as missing.

## Boundaries & Constraints

**Always:** strings through `__()` with domain `postquality`; `@wordpress/components` only (lessons 2026-10-05); styles in `src/post-reviews/style.css`, no inline style; the popover's rules unscoped from the table (it renders outside it); the help sits inside `th.pqm-col-yoast`, so the existing container query hides it with the column.

**Never:** no change to `PostQuality_REST_API::yoast_score()`, `list_posts_callback()`, the `post-score` route or `pqm-functions.php` (the route still answers a stored 0); no change to `scoreClass()`, the badge colours, or what `ScoreBadge` renders when the new prop is absent (Score column, Dashboard queue, detail panel, review summary, setup result); no change to the column's width (9.25em) or its container query; no n8n template change; no new dependency; no tooltip on each dash beyond the native `title`.

## I/O & Edge-Case Matrix

| Scenario | Input / State | Expected Output / Behavior | Error Handling |
|----------|--------------|---------------------------|----------------|
| Both missing | `yoast: {seo: null, readability: null}` | one grey "—", `title` "No Yoast scores", screen-reader text the same, the dash `aria-hidden` (Jest) | — |
| SEO missing | `{seo: null, readability: 45}` | "SEO —" titled "No Yoast SEO score" + SR text; "Readability 45" titled "Yoast readability score", no SR text (Jest) | — |
| Readability missing | `{seo: 72, readability: null}` | mirror of the row above, "No Yoast readability score" (Jest) | — |
| Stored zero | `{seo: 0, readability: 0}`; `{seo: 0, readability: 45}` | as "Both missing"; as "SEO missing" (Jest). The route still answers `0` (harness `rest-posts-harness.php`, new row) | — |
| Both present | `{seo: 72, readability: 45}` | "SEO 72" / "Readability 45", titles as today, no SR text, no `aria-hidden` (Jest) | — |
| Help | `yoast_active: true` | the header holds a button named "About missing Yoast scores", `aria-expanded` false; activating it shows both paragraphs (Jest, `Dropdown` mocked) | Escape, click-away, focus return, tap: Local (owner + touch emulation) |
| Quiet table | 20 items, no scores | every Yoast cell "—", no element in any `.pqm-cell-yoast` is tabbable; one button in the header (Jest) | — |
| Yoast inactive | `yoast_active: false` | no column, no help button (Jest) | — |

**Decided (owner, plan checkpoint 2026-12-21):** the plan, its length and the proposed wording are approved.

</frozen-after-approval>

## Code Map

- `src/post-reviews-table.js` -- `YoastBadges` L185-220 (the three strings and the zero rule go here: `const seo = yoast?.seo || null`, same for readability); header `th.pqm-col-yoast` L590-594 (add the `Dropdown` after the label); components import L49; file comment L27-30 (add a story 173 line).
- `src/kit/score-badge.js` -- `ScoreBadge` L27-38: add optional `srText`; when set, the visible text is wrapped `aria-hidden="true"` and `<VisuallyHidden>{ srText }</VisuallyHidden>` follows. Reuse the `VisuallyHidden` pattern of `src/post-reviews/detail-panel.js` L141-143. Do not touch `scoreClass()` L11-25. The other test files mock `@wordpress/components` without `VisuallyHidden`; harmless, they never pass `srText`.
- `src/post-reviews/style.css` -- `.pqm-col-yoast` L62-66 and the container query L80-85 stay; add `.pqm-yoast-help` (inline toggle beside the label) and `.pqm-yoast-help-content` (popover padding, max width ~280px).
- `tests/js/post-reviews-table.test.js` -- components mock L61-111 (add `Dropdown` that keeps open state and renders `renderToggle`/`renderContent`, keeps `popoverProps`/`focusOnMount` as `data-*`); `item()` L124-138 (`yoast: null`); `open()` L173-227 hard-codes `yoast_active: false` at L198: make it an option.
- `tests/harness/rest-posts-harness.php` -- Yoast block L887-942: add a post with `'0'` metas, expect `['seo' => 0, 'readability' => 0]`.
- `memory/admin-ui-rebuild.md` -- L3 "one grey '—' with a tooltip when neither score exists": rewrite for the help, the SR text and the zero rule; add the walk's Yoast finding there, dated, with Yoast's version (lessons 2026-10-16).

## Tasks & Acceptance

**Execution:**
- [ ] `src/kit/score-badge.js` -- add `srText` as above; comment names story 173 -- AC 3 without changing the five other users.
- [ ] `src/post-reviews-table.js` -- `YoastBadges`: zero → null, the three hover/SR texts; header: `Dropdown` with a `Button` (`icon="editor-help"`, `size="small"`, `label` = the button name, `aria-expanded` from `isOpen`), `className="pqm-yoast-help"`, `contentClassName="pqm-yoast-help-content"`, focus set to land in the popover on open (see Design Notes) -- AC 1-6.
- [ ] `src/post-reviews/style.css` -- the two help rules -- AC 2 (no width change, no table move).
- [ ] `tests/js/post-reviews-table.test.js` -- extend the mock and `open()`; one test per matrix row marked Jest -- the matrix.
- [ ] `tests/harness/rest-posts-harness.php` -- the stored-zero row -- Boundary: the route is unchanged.
- [ ] `memory/admin-ui-rebuild.md` -- the L3 update; after the walk, the Yoast finding -- what is true now.

**Acceptance Criteria:**
- Given the built zip on Local with Yoast active and the three prepared posts, when the owner opens the help with mouse and keyboard and updates the no-score post without editing it, then the ticket's criteria 1-3 and 7 hold.
- Given the help open, when Escape is pressed, then it closes and focus is on the help button; the column's width and the table do not move.

## Implementation Notes

- Deviation (workspace rule, 2026-10-16): the session runs from the workspace root, so bmad-build was rendered by hand and its steps followed in order; subagents stood in for the skill's dispatches: investigation and plan draft on Opus, the step-03 implementer and its patch round on Sonnet, the quick review lens on Opus, the matrix audit and verification run on Sonnet (owner rule 2026-12-07; "Sonnet build, Opus review", 2026-12-14). Built in a git worktree in parallel with other tickets (owner, 2026-12-21). The review triage was decided by the session under the owner's 30-minute go for recommended options (2026-12-21, 16:35-17:05).
- Verification after the patch round (session): 27 harnesses green; `npm run test:unit` 15 suites, 270 tests; `npm run lint:js` clean; `npm run build` compiles; every touched file LF.
- Matrix audit: every row a test can cover has a passing test.
- Focus: the help takes focus through `popoverProps={ { focusOnMount: true } }` alone (the duplicate `focusOnMount` prop was removed in the patch round). `@wordpress/components` is not installed in the repository, so Escape, click-away, focus return, tap and the popover's 280px box are unproven until the Local look.
- The header cell carries `aria-label` "Yoast SEO", so the help button's name does not join the column header's name.
- Open: the Local walk (the three prepared posts, the toggle within the column width, whether an unchanged post can be updated, which decides between the main paragraph and the fallback), in the combined walk after the build run; the walk's finding then goes into `memory/admin-ui-rebuild.md`.

## Plan Change Log

## Review Triage Log

| # | Lens | Finding | Verdict | Evidence | Route |
|---|------|---------|---------|----------|-------|
| 1 | quick | The popover's size and padding are set on the outer `.components-popover`, not on the visible content box | maybe-false | `@wordpress/components` is not installed here; core's own dropdowns size `.<contentClassName> .components-popover__content`, so the rule moved there with an explicit width; the Local look settles it | patch |
| 2 | quick | `focusOnMount` passed twice | low | `Dropdown` spreads `popoverProps` after its own prop, so the first did nothing | patch |
| 3 | quick | The help button's name joins the column header's name | medium | The button sits in the `th`; a screen reader would read each cell under "Yoast SEO About missing Yoast scores"; one `aria-label` on the `th` fixes it | patch |
| 4 | quick | No space between the label and the button | low | JSX drops the newline; no margin was set | patch |
| 5 | quick | An open help can outlive its column when the window narrows | low | Needs the help open while the window is resized past the breakpoint; closing it then needs new listeners; unlikely in everyday use | reject |
| 6 | quick | Implementation Notes empty, task boxes unticked | false | Its fix edits this build's plan (rejected by rule); the session filled the notes | reject |
| 7 | quick | The plan's two acceptance criteria are not verified yet | false | Both are the Local walk's, open by design and named under Open in the notes | reject |
| 8 | quick | The memory passage sat inside story 5.10's paragraph and stored "pending" | low | `memory/admin-ui-rebuild.md` L3; moved after the paragraph, the pending sentence deleted | patch |

## Design Notes

**Proposed wording (for the owner's approval):**
- Help button name (also its hover tooltip): "About missing Yoast scores"
- Help text, paragraph 1: "A dash means Yoast has stored no score for this post. Yoast stores its scores when the post is updated in the editor while Yoast is active. To get them, open the post in the editor and update it."
- Help text, paragraph 2: "SEO — beside a readability score usually means the post has no focus keyphrase. Set one in the editor, then update the post."
- Dashes (hover and screen reader), from the ticket: "No Yoast scores", "No Yoast SEO score", "No Yoast readability score".
- Fallback for paragraph 1, used only if the walk shows the editor's update stays inactive on an unchanged post: "A dash means Yoast has stored no score for this post. Yoast stores its scores when the post is updated in the editor while Yoast is active. To get them, open the post in the editor, make a small change so you can update it, then update it."

The help never names the editor's button (its label differs between editors and WordPress versions) and does not claim the post was never saved with Yoast (the ticket's Local count found such posts).

**Focus:** the popover holds text only, so with `Dropdown`'s default first-element focus, focus would stay on the toggle and Escape would not reach the popover. Set `focusOnMount` so the popover's container takes focus (expected: `true`, through `Dropdown`'s `focusOnMount` or `popoverProps`); the dialog hook then closes on Escape and returns focus to the toggle.

**Unverified assumptions:**
- `Dropdown`'s `focusOnMount` prop, Escape close and focus return behave as above on WordPress 6.6 and on Local's version (`@wordpress/components` is a WordPress-provided external, not installed in the repo; the source was not read). Checked on Local; if a prop name differs, the build uses the one that gives that behaviour and records it here.
- The editor lets the owner update an unchanged post, and Yoast 28.6 stores its scores on that update (the ticket's open point). Criterion 7's walk decides: the update is inactive without a change → ship the fallback paragraph and record it here; the update succeeds but stores no score → stop and return to the owner (the story's instruction would be false).
- The toggle fits beside "Yoast SEO" in 9.25em at 14px (~113px of text room for ~70px of label + 24px of button); a longer translation wraps inside the header. Checked on Local.

**Skipped:** a component test of `ScoreBadge` alone -- the table tests render it through every Yoast state.

**Records:** no `docs/release-notes/unreleased.md` line (no new default, permission, removed screen or re-import); no `docs/user-paths.md` change (L73 stays true); `memory/admin-ui-rebuild.md` as above; no n8n template change.

## Open Questions

None. The ticket's Notes decide the help's place, the dash texts, the zero rule and the scope; the owner approves the wording above at the checkpoint.

## Verification

**Commands:**
- `npm ci` once in the worktree (it has no `node_modules`).
- `php -l tests/harness/rest-posts-harness.php` -- expected: no syntax errors.
- `for f in tests/harness/*.php; do php "$f" || break; done` -- expected: all green, the new zero row included.
- `npm run test:unit` -- expected: all suites green, the new Yoast tests included.
- `npm run lint:js` -- expected: no errors on the touched files.
- `npm run build` -- expected: builds; `postquality/admin/build/style-index.css` carries the help rules.

**Manual checks (if no CLI):**
- Local (`docs/local-verification.md`), Yoast active, a width where the column shows: the agent creates three posts with WP-CLI (no Yoast metas; `_yoast_wpseo_content_score` only; both metas), installs the built zip, checks the tap with the browser's touch emulation and the console (no error), and removes the three posts after the walk.
- The owner's look: opens the help with the mouse and with the keyboard (Escape returns focus, click-away closes, the table does not move), reads the dashes' hover texts, updates the no-score post without editing it and sees its scores in Post Reviews. Record the result and Yoast's version in Implementation Notes and `memory/admin-ui-rebuild.md`.
