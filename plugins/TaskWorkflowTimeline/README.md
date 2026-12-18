# Task Workflow Timeline 1.1.2

A read-only detail-page extension for the custom Kanboard installation (Kanboard 1.2.20+). The existing TaskForward, ManualProgress and HierarchicalRoles plugins are unchanged.

## Install
Extract the containing TaskWorkflowTimeline directory under kanboard/plugins/. Refresh the task detail with Ctrl+F5. No database migration is required. Remove just this directory to uninstall.

## Data sources
- tasks: current owner/role, creator, creation date, open/closed status.
- plugin_transfer_log: all recorded assign/forward/return actions in ID order, including undone records; undone_by/undone_at identifies a return operator when matched to its reversed hop.
- project_activities: task.create snapshot for the original assignee; explicit native assignment changes before the first transfer, or while there is no transfer. Native update events after the first logged transfer are deliberately not recast as transfer events. If current holder differs from the recorded route, the current task owner is still shown, with a warning.
- users and plugin_hierarchical_roles: display names only.

Older or missing activity does not create invented history. No use of the legacy Forward Chain table and no database writes. No history is added to the public token-based task page.

## Layout
The standard task details bottom hook supplies the section; a scoped script moves only this section into the existing four-column summary on wide layouts. The green current-holder card stays visible while long histories scroll. On narrow layouts or if the expected columns are absent, the panel falls back below the summary. Dates use the user's configured PHP timezone; when supported, the browser formats the same timestamp in the Persian calendar.

## Verify after deployment
1. Open task 415 in Summary and Activity stream. Verify creation/initial owner, forward and current owner against SQL.
2. Return the last transfer using the existing TaskForward operation, then reopen the details. The prior forward is retained with the label Forward and a muted dashed border; the new Return card is amber; the current holder follows tasks.owner_id.
3. Forward again and verify both events remain visible.
4. Open a task with no transfer, a closed task, and a public token link (internal history must not appear on the public link).
5. On a narrow screen or a long chain, verify the scroll buttons and pinned current card.

## Version 1.1.0 — private board indicators
- Red Forward badge on expanded private cards only when the most recent non-undone assign/forward hop is a forward and its target matches the task's current holder (including vacant owner role when applicable). A Return can reveal an earlier still-active forward; if no forward remains the badge disappears.
- The date/time under the badges is the active forward time, not the creation or due date. Existing PersianBoard board-render localization handles the date when present. Hover shows the previous sender and timestamp.
- Blue Request/Requests count uses `requests.source_task_id`, the same link definition as RequestPlugin's task-details Request links (including all statuses, excluding requests that only produced this task via linked_task_id). No badge for zero.
- Only the former TaskForward chain-count board badge is overridden, to avoid duplicates; no core file, other plugin, progress, permissions, transfer operation, or database is changed.
- Request-local project cache with at most two additional prepared SELECTs per project in an expanded private board render, regardless of card count. Uses existing indexes; no migration. Collapsed cards and public token boards do not expose these indicators.
- Reopen or reload the board after changing a request link. A request-only update may not trigger the core board's automatic modified-project polling because the request operation does not necessarily modify tasks.
- Check: initial assignment (no Forward), active forward, return to initial holder (no Forward), return to an earlier active forward (Forward remains), re-forward, zero/one/multiple request links, and unchanged ManualProgress labels.

## Version 1.1.1 — simplified labels
- Every forward history event is labelled Forward, and every return is labelled Return. The previous Reversed text is removed from cards and tooltips. The muted dashed style and complete underlying transfer history remain unchanged. All private board indicators from 1.1.0 are included.

## Version 1.1.2
Count only non-deleted requests. Requires RequestPlugin schema version 8 (is_deleted column). All timeline and forward behavior unchanged.
