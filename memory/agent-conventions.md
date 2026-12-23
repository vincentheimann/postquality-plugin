---
name: agent-conventions
description: How agents must work in this workspace — BMad Method delivery, KISS, lessons log, commit + push + PR without asking (2026-10-29), the lead agent merges reviewed, green PRs since 2026-12-23 (the WordPress.org release stays the owner's)
metadata:
  type: feedback
---

The project owner runs a disciplined agentic setup defined in `AGENTS.md` and delivered with the BMad Method since 2026-10-01 (ADR 0004, see [[bmad-setup]]).

**Why:** Agent guidelines are first-class project artifacts and must be followed, including the self-improvement loop.

**How to apply:**
- KISS principle everywhere; proven WordPress patterns only; prefix every name the plugin defines in code `PostQuality_` / `postquality_` / `POSTQUALITY_` / `postquality-` (story 88, 2026-10-26; stored names moved too, story 91, 2026-10-26, with a one-time upgrade — the rules are in `docs/brand.md` § Naming, the check is `tests/harness/prefix-harness.php`).
- Work flows through BMad: `bmad-build` for a change (its "full" route's plan checkpoint is where the user approves work before code — `_bmad/custom/bmad-build.toml` sends anything beyond a small change there), `bmad-spec` + `bmad-ticket` for work bigger than a session, `bmad-retrospective` per epic. The old `tasks/todo.md` plan file no longer exists.
- Log every user correction in `memory\lessons.md`; review that file at session start (it is also loaded into every build as a persistent fact).
- Never commit to `main` directly; feature branches `feat/`/`fix/`/`chore/`; Conventional Commits. **Owner rule 2026-10-29:** the agent commits, pushes and opens the PR without asking, when it judges the work ready; merging a PR stayed the owner's until 2026-12-23. **Owner rule 2026-12-23:** the session's lead agent merges a PR itself, by rebase-merge, once it passed the final check and its checks are green (a code PR also needs its second-model review passed and patched); that holds for every kind of PR (data leaving a site, permissions, public or legal text: decided by named best practices, each decision recorded in the PR and in Jira); the owner keeps the release on WordPress.org only (and, until the owner says otherwise, the release-please PR that starts a release); a subagent never merges. The 2026-10-29 rule replaces "commits and pushes require asking first" (2026-10-01) and the per-sprint "on the owner's word" grants. File deletions and renames still need asking first.
- AI prompts in the n8n workflow must stay niche-agnostic (universal pillars: Structure, Readability, Engagement, Credibility) — see [[workspace-layout]].
- Read `docs\brand.md` before writing any admin UI copy.
- Project memory lives in-repo under `memory\` (canonical); any agent-local memory store is a redundant mirror — when a durable fact changes, update the repo copy first.
- Knowledge stores, no duplication (AGENTS.md, `docs\adr\0001`, `0004`): ADRs in `docs\adr\` = why we decided (draft via `/adr`, supersede never rewrite); `memory\` = what is true now (links its ADRs); `_bmad-output\` = what we are doing (tickets, specs, plans); skills in `.claude\skills\` = recurring how. `/prioritize` runs EBM grooming against [[user-paths]] and picks the next epic or ticket.
- **Real-site verification (owner, 2026-10-05):** during builds the owner walks each story's manual checks in the browser and reports the result; the plan's Verification section records it. At the end of the project the same checks are re-run programmatically / agentically by an agent with direct access to this workspace and a local WordPress running in Local (the pre-production pass in backlog story 38; its tooling came with story 9, done 2026-10-27: the walk in `docs\local-verification.md`, where things are in [[local-verification]]). So: write each story's manual checks as concrete, reproducible steps (inputs, expected copy, expected state) in its plan — they are the script for that run.
