---
title: 'PQM-76 and PQM-77: scheduled reviews run only when due, and skip a post nobody changed'
type: 'bugfix'
ticket: 'PQM-76, PQM-77'
created: '2026-12-23'
status: 'in-progress'
route: 'quick'
route_source: 'pinned'
review: ''
review_source: ''
lenses_ran: []
review_loop_iteration: 0
context: ['{project-root}/docs/north-star.md', '{project-root}/docs/brand.md']
---

<frozen-after-approval reason="human-owned intent — do not modify unless human renegotiates">

## Intent

**Problem:** (PQM-76) Every Settings save in the Pro build calls `PostQuality_Cron::schedule()`, which clears the event, drops a batch being sent and re-makes the event with `wp_schedule_event( time(), … )`, so each save starts a paid batch at once. (PQM-77) `get_posts_needing_review()` picks a post again on every run while its latest score stays below the Min Score Threshold, though nothing in the post changed.

**Approach:** `schedule_if_changed( $old, $new )` re-times only when `cron_enabled` or the frequency changed (called by the Settings save hook and the setup dialog's REST save). The low-score reason becomes `score < min AND (failed or placeholder row OR GREATEST(post_modified_gmt, post_date_gmt) > reviewed_at)`, GMT on both sides, in the same query.

## Boundaries & Constraints

**Always:** a real change of on, off or frequency takes effect at once; off clears the event and the batch; never-run posts and the age reason unchanged; one query, no per-post query; release notes as files under `docs/release-notes/unreleased/`.
**Never:** touch the uninstall code (PQM-89), the Settings words (PQM-78 to PQM-81), deactivation clearing, the 10-second spacing, the order or size of a batch.

## I/O & Edge-Case Matrix

| Case | Result |
|---|---|
| Save, cron_enabled and frequency unchanged (any other value changed) | next run and batch untouched |
| Off to on, on to off, daily to weekly | re-timed / cleared as before |
| Low score, unedited since the result | skipped |
| Low score, edited (or status changed) after the result | picked |
| Low score, latest row failed (error or empty) or placeholder | picked as before |
| Never reviewed / result older than Max Result Age | picked as before |
| Result of another command | not read: the latest result is per command |

</frozen-after-approval>

## Implementation Notes
- Root cause (PQM-76): `on_settings_updated()` ran `schedule()` on every save; `schedule()` always clears first and re-schedules at `time()`.
- Built from the workspace root by a delegated agent, skill rendered by hand not run (route quick, small change), plan checkpoint passed by default on the owner's word of 2026-12-23, model Claude Sonnet 5.5.
- Found while testing: a failed Review is stored with score 0 and the failed-run row must still be retried (start-spacing-harness), so the change rule does not apply to error, empty and processing rows.
- Not fixed: the REST/Danger Zone reset still call `schedule()` (a reset goes to defaults, cron off).
- Review by a second model (Claude Opus 5.5): `reviewed_at` is written in GMT everywhere (`save_review()` defaults to `current_time( 'mysql', true )`, the categories pass passes `gmdate()`), so the comparison is like with like. The query was run as a SQLite translation on 16 hand-made posts: the truth table holds. Patched: an unchanged save still mends a schedule that does not match Enable (on with no event, off with an event left behind), as every save did before; the setup dialog's scheduled-reviews line, the Min Score hint, the README line, the release note and `docs/local-verification.md` step 5 now say "updated since", true to `post_modified_gmt`.
