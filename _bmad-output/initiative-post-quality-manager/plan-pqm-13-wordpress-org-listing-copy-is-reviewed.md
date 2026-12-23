---
title: "The WordPress.org listing's copy is reviewed"
type: 'chore'
ticket: 'PQM-13'
created: '2026-12-23'
status: 'built'
baseline_revision: 'c65eb825e50756ead651787dbfe1f9bb77f9ecca'
route: 'oneshot'
route_source: 'auto'
review: 'quick'
review_source: 'pinned'
lenses_ran: ['quick']
review_loop_iteration: 0
context: ['{project-root}/docs/north-star.md', '{project-root}/docs/brand.md']
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** The listing (`postquality/readme.txt`) is the first page a new site owner reads. Its last Description paragraph, Installation and FAQ were written one story at a time and were never checked, sentence by sentence, against release 4.2.0's code, the North Star, `docs/brand.md` and the directory's rules.

**Approach:** Read every sentence of the readme, check each claim against the plugin's code and strings, and edit the sections PQM-13 owns (the Description's last paragraph, Installation, FAQ) where a sentence is wrong, stale, unclear or silent on what a new reader needs, inside the 10,240-byte cap. Report, without changing them, the findings on the lines other items own (PQM-14's opening, the privacy lines, the Changelog). The findings list and the before/after table go to the owner in the pull request's description.

</frozen-after-approval>

## Implementation Notes

Route oneshot: one shipped file, text only, as the item's build notes say. Built from the workspace root by a delegated agent, skill rendered by hand, plan checkpoint passed by default on the owner's sprint word of 2026-12-23, model Claude Fable 5.2 (the owner asked that the review itself be done by this model: no subagent read or judged the listing). Stacked on `docs/pqm-15-14-north-star-wording` (pull request #173).

Sources checked, per claim:

- The page's button reads "Set up n8n" (`postquality/admin/class-pqm-admin.php` L1825, states not-set-up and connected); "Set up the workflow" is the welcome notice's link (L213) and the guide's second step and its button (`src/setup/steps.js` L356, L542). The readme named the wrong one.
- Both directions must work, and a local or password-protected site cannot be called back from another network: `src/setup/steps.js` L161.
- The n8n key's advice (this site alone, expiration date, scopes listed): `src/n8n-connection/index.js` L475. The Anthropic key is checked, passed into the n8n credential and never stored: `src/setup/steps.js` L313.
- Set up by hand: `class-pqm-admin.php` L1868 (the link), L1915 (the section), L2132 to L2199 (import, credentials, check, publish and connect with the production URL).
- Blog Profile and Editorial Standards after the first review: `src/setup/config-steps.js` L274 and L280, after `review` in `STEPS` (`steps.js` L551).
- Only Anthropic is wired: the model registry and the template's nodes (`includes/pqm-functions.php` L38, `templates/n8n-workflow.json`, six "Claude" nodes). "Your own AI provider key" promised a choice that does not exist.
- Rewrite writes the post's content and excerpt and sets status `pending`: node "Update WP Post (Rewrite)" of `templates/n8n-workflow.json`; no confirmation step in `src/` (Insert into Post has one, `src/post-reviews/insert-block.js`); the result line says "the post is saved as Pending Review" (`src/kit/runs.js` L280). Paid tier, capability `postquality_run_paid_agents`, Editors and Administrators by default (`includes/class-pqm-features.php` L35, L126).
- Free and Pro lists: `class-pqm-features.php` L108 to L131; the locked sections of Settings (`class-pqm-admin.php` L1188, L1341, L1452).
- Monthly Quota: default 20, 0 = no limit, Authors only by the default role map (`pqm-functions.php` L37, `class-pqm-features.php` L229, `class-pqm-admin.php` L1155; tab "Usage & Limits" L877).
- Cost FAQ: equal, word for word, to `docs/cost-example.md` "In one paragraph"; untouched.
- Multisite: no code refuses a network; the sentence is a statement of support and stays.
- Captions 1 to 3: read against `assets/screenshot-1.png` to `-3.png`; each says what its picture shows.

Decisions taken by default:

- Of the three FAQ candidates the item records, "Do I need n8n?" is added (n8n is the largest step for a blogger and the listing never said what it is). "What leaves my site?" is not: External services sits on the same page and its lines belong to `fix/pqm-33-18-privacy-policy`. "What happens to my reviews if I remove the plugin?" is true and written (deactivating keeps everything; deleting drops the table and the options, `includes/class-pqm-activator.php` L95 to L141, and nothing is removed in n8n) but left out for the byte budget, which the privacy branch and PQM-59 share.
- The FAQ says what Rewrite does to a post. The item asks that every statement be true and that a new reader learns what they need; a command that replaces a post's text is that.
- The n8n FAQ links n8n's hosting guide and does not say "self-hosted only" or "cloud works": the README says "self-hosted or cloud", the site says self-hosted, the guide's string says "run it on your own server", and no code decides it.
- Cut for the byte budget: "and with the scopes the setup guide lists" in step 2 (the guide lists the scopes beside the key field, `src/n8n-connection/index.js` L475) and the multisite answer's repeated half.
- `docs/distribution.md`'s FAQ row and `memory/north-star.md` follow.

Size: 9,748 bytes before, 10,106 after (cap 10,240, 134 bytes of room left for the sibling branches).

Not done here: the website's restatements (the item's criterion 5, a site pull request after the release); the WordPress.org online validator and the `bin/directory-preview.php` card (the owner's look; Plugin Check runs in CI).

## Review Triage Log

Quick lens, one pass: 7 findings, 5 patched, 2 recorded.

- medium, patch: the Free and Pro answer did not say that Rewrite takes a published post offline (the node always writes `status: pending`; no confirmation in `src/post-reviews/detail-panel.js`). Rewrite now has its own sentence, which says so and that the reader publishes it again.
- medium, patch: the same sentence did not say where the author decides (`docs/brand.md` Copy Rules). It now names the one point the code gives: reading the post and publishing it again. That Rewrite has no confirmation step is a product finding of the sibling audit, reported, not built here.
- low, patch: the Rewrite clause sat in the middle of a list. Own sentence.
- low, patch: the by-hand paragraph did not say where the link is or when it applies. It now says "In step 2 ... on the same page".
- low, patch: `memory/north-star.md` dropped PQM-13 from what is still owed; the site's restatements are back in the list.
- low, recorded: the scopes advice left step 2; the reason is in the notes above (byte budget, the guide lists them).
- low, recorded: the Changelog's link still names the old repository address; the Changelog belongs to PQM-59 and PQM-57, and the finding is in the pull request's list.

## Verification

**Commands:**
- `for f in tests/harness/*.php; do php "$f" || break; done` -- expected: every harness green, Row 7 "readme.txt is under 10 KB (10106 bytes)"
- `gh pr checks <n> --repo vincentheimann/postquality-plugin` -- expected: all green, Plugin Check included

**Manual checks (if no CLI):**
- The owner reads the before/after table and the card and More Details preview of `bin/directory-preview.php` (`docs/local-verification.md`, "Add Plugins preview").
