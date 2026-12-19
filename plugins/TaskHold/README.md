# TaskHold 2.1.0 (for the supplied customized Kanboard / MariaDB project)

This replaces the old TaskHold 1.1.0's after-move pending form. It uses the supplied native BoardDragAndDrop prototype and BoardAjaxController save endpoint. No core file replacement.

## 2.1.0 changes
- Show a Description-style Hold reasons accordion with full escaped reason, recorded creation and release date, actor, state and duration for each period.
- Display total known hold time and live current time with a client-side elapsed counter based on server-rendered duration. Released periods are frozen. No per-second DB updates. No history is shown for tasks without authorized Hold records.
- No changes to the previously working drag, mandatory reason, database schema or report model.

## Installation
- Back up the existing TaskHold folder and DB. Move the old folder completely outside plugins and extract this replacement so plugins/TaskHold/Plugin.php exists.
- Run install-hold-columns.sql in the intended database to create an exact Hold column in every project before Done. Back up first. Existing Hold columns are skipped. Do not edit columns concurrently.
- Existing plugin_task_holds schema from v1 is reused. If it does not already exist, the existing MySQL version_1 migration creates it. The supplied DB has the table and zero rows. No existing hold records are deleted.
- Sign out/in and hard refresh to reload the assets.

## Behavior
- Drag an open task to Hold: card is returned visually to its previous column, modal appears, one required reason (1–2000 characters after trimming). Cancel/Escape sends no request. Save sends the native AJAX move request with reason; server checks real source, destination, ownership of the project columns and swimlane, current board/project permissions and the authenticated request. Invalid reasons or stale moves fail without changes.
- Hold boundary moves use one MySQL/InnoDB transaction with row locks to normalize native positions, update date_moved/date_modification, close any stale open interval, and on entry insert the new interval. Native task/swimlane transition events are dispatched after commit, preserving native activity and transitions. Events cannot be part of this transaction; errors are logged. Ordinary board moves are delegated to native TaskPositionModel.
- Leaving Hold ends the interval. Native closing a task also ends the interval. Reordering within Hold does not create another record. A later entry from another column starts a new record. Native recorded work (task/subtask time_spent) is not changed by this plugin.
- Existing history schema: title = first 255 characters, description = full reason, created_at / released_at = Unix seconds, is_active = 1 while the interval is open. Report duration is derived from these timestamps, using now for open intervals. Task history and report are retained; report rows are filtered by project and conservative task access (admin, virtual role, creator, current assignee, recorded actor or participant). Direct public views do not expose hold history.
- Scope: board drag and native TaskPositionModel transitions. Bulk move into Hold is rejected because it cannot supply the required reason. Task creation directly into Hold, direct SQL, other plugins writing column_id directly, external imports/API paths bypassing TaskPositionModel, and cross-project transfer are not covered; do not use those to enter Hold. A closed task reopened while remaining in Hold does not automatically begin another interval; move out then back to Hold with a reason. Test existing custom forward/return/automation before production.
- Report date filters are Gregorian dates as in the old plugin; displayed dates use native date helper.

## Local acceptance
1. Verify Hold before Done in every project; run SQL twice and verify no duplicate columns.
2. Drag to Hold, cancel: source column/timestamps unchanged, no interval.
3. Drag, save empty or spaces: no request/transfer. Try direct board request with missing reason: server refuses.
4. Drag, enter reason, save: task placed in intended swimlane, one active hold, native transition and board updated.
5. Reorder within Hold: same active interval. Leave Hold: release timestamp set and duration correct. Reenter: distinct new interval.
6. Test two users moving the same task, stale source, unauthorized role, closed task and invalid destination. Verify other task positions and history.
7. Test time tracking, forwarding, accepting progress, report permissions and board refreshing.
8. PHP/runtime integration testing requires the actual MariaDB/PHP environment; the JS files have syntax and isolated behavior checks.


### 2.1.1 – task-detail template access fix

The Kanboard Template magic getter resolves **registered helpers**, not
container model services. Register HoldDetailsHelper and retrieve authorized
records and actor labels through it. An empty view shows "No visible hold
records"; unexpected failures are logged and show a generic unavailable message.
No new migration, changes to hold persistence, or access-policy relaxation.
