---
title: 'Do the screens and the AI prompts keep the North Star''s five principles?'
type: 'chore'
ticket: 'PQM-11'
created: '2026-12-23'
status: 'built'
route: 'oneshot'
route_source: 'auto'
review: 'quick'
review_source: 'pinned'
lenses_ran: ['quick']
review_loop_iteration: 0
baseline_revision: 'e32f14f3622e4b4948d5e8b945a27add9a509e1b'
context: ['{project-root}/docs/north-star.md']
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** The owner set the North Star on 2026-12-23 (`docs/north-star.md`): five principles and five things the project refuses. Nobody has yet read the plugin's screens and the workflow's AI prompts against it, so nobody knows where the product grades, compares, monitors, rewrites or blocks against it.

**Approach:** One read-only pass, no code changed, over the surfaces the Jira item PQM-11 lists (screens 1 to 5, the six prompts, the Rewrite path, the notification). Each surface gets a verdict against the five refusals and the North Star's test, with the exact words and their file and line. The result is one findings file, `_bmad-output/backlog/spike-north-star-findings.md`: the findings ranked by how much they work against the North Star, the verdict on each lead, the open question for the owner, and the proposed new Jira items, numbered, for the owner's word.

</frozen-after-approval>

## Implementation Notes

- Built from the workspace root by a delegated agent, skill rendered by hand, plan checkpoint passed by default on the owner's sprint word of 2026-12-23, model Opus 5.5 (`claude-opus-5-5`).
- Route `oneshot`: two documents and no code. No schema, REST route, payload or workflow template changes. The findings file runs past 100 lines, but the 100-line rule counts code. A spike's result is documentation (the item's Build notes: "a spike, no code"), so the full route's coding subagent has nothing to build.
- The plan sits beside the findings, as `spike-*-plan.md`. The other spikes in `_bmad-output/backlog/` (php-floor-review, n8n-provisioning-api, funnel-measurement) set that precedent. The workflow's default place, the initiative folder, is not used.
- Branch: the worktree came as `docs/pqm-11-north-star-spike`. It was renamed `chore/pqm-11-north-star-findings` before the first commit, because acceptance 1 of the item asks for a `chore/` branch and the repository's `AGENTS.md` names only `feat/`, `fix/` and `chore/`.
- Deviation from acceptance 4 of the item: no Jira item was created. The sprint brief forbids a build agent to create items, links or sprint changes. The findings file lists the proposed items, numbered, for the owner to file. Acceptance 6 (the owner's acceptance and answer, with the date) is left for the owner. The findings file has the place for it.
- Gathering and verdicts: a Sonnet subagent gathered the strings of screens 1 to 5 (project rule 7, delegation). The session model read the six prompts, the Rewrite path and the notification in the template itself. The session model also wrote every verdict, and re-read each line it quotes in the worktree at the baseline revision.
- Files: `_bmad-output/backlog/spike-north-star-findings.md` (new), this plan (new). Nothing else.

## Review Triage Log

Quick review by a context-free subagent on the same model. It checked 50 quotes and found every one word for word at its cited place. Verdicts: 0 high, 2 medium, 5 low, 0 false. All 7 were patched in this change.

- **medium, patch.** The voice presets were judged "the blog's own choice", which keeps refusal 5. That is wrong on a team blog: the preset is one tone for every author's post. F2 now holds the presets, row 4 is corrected, and item 2 labels them as advice.
- **medium, patch.** This log was empty while the status said `built`. It is now filled.
- **low, patch.** Row 4 cited the preset lines without naming their file. They are now cited as `pqm-functions.php`.
- **low, patch.** F2 listed refusal 5 for the Review prompt, but Review rewrites nothing. F2 now cites principles 3 and 5, and refusal 5 only through Rewrite (F1).
- **low, patch.** F7 said only a missing block scores 50. Any failed check scores 50 (template l.224). The wording is widened.
- **low, patch.** F1's title said "on anyone's post". The trigger also needs `edit_post`, so the title now reads "on any post its runner may edit".
- **low, patch.** F8 said every message carries the "Overall" line. Only Review and Audit messages do. F8 now says so, and "around l.156" is now "l.156".

## Verification

**Manual checks (if no CLI):**
- Every quoted string is found at the cited file and line of `e32f14f` (spot-checked with `grep -n` during the read).
- The file names no private person, no site address of the owner and no Jira site address (the repository is public).
