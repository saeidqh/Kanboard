# SubtaskCompletion 1.1.0

Standalone plugin for the supplied customized Kanboard project. This replaces the
subtask-specific functionality previously supplied by AccessGuard. Do not run the
two plugins together because both override the native timer template/model.

## Install
1. Back up the database and current plugin folder.
2. Move the entire `plugins/AccessGuard` directory OUTSIDE of `plugins`.
   Do not merely rename it to a different non-hidden name inside plugins.
3. Move any existing `plugins/SubtaskCompletion` folder outside `plugins` as a backup.
   Extract this ZIP into `plugins` so the exact path is
   `plugins/SubtaskCompletion/Plugin.php`.
4. Refresh/sign in again. No schema migration, core file replacement, or
   permission auto-grant is included.
5. In HierarchicalRoles, grant the intended project roles the standard permission
   Subtask / Change (10192) and Subtask / Timer (10193). The standard task view
   permission (10282) is also required. A user-level explicit deny remains effective.
   Edit permission (10183) is not necessary for either the new Done action or timer.
   To disallow actual task creation, independently verify TaskCreation / Save
   (10245) and TaskCreation / Show (10246); do not confuse these with Subtask creation.

## Behavior
- Task Details: escaped title, standard status badge, visible completion
  checkbox, and a green Done button for the assigned user with permission.
  A completed subtask has an orange Reopen button for the same authorized assignee.
  The checkbox is a read-only indicator; the buttons submit the actual change.
- One POST, native CSRF token, native project/task checks, actual task/subtask
  relationship, current logged-in assignee, open parent and status permission
  are all validated. The action does not depend on general subtask edit access.
  The subtask status becomes native value 2, after stopping its assignee's active
  timer, if one exists. Repeat clicks do not create another completion event.
  The native subtask event is dispatched after commit. Parent task status,
  Accept and Self progress are not changed directly by this plugin.
- Reopen changes Done (2) to Todo (0), preserves recorded time, and does not
  automatically start the timer. Both operations are idempotent.
- The native timer is visible only to its assignee with timer permission.
  A Done subtask cannot start a new timer; a previously running timer can be
  stopped. Diagnostic messages distinguish non-assignee, missing timer
  authorization, closed task and completed subtask. The timer no longer
  depends on the original template's Subtask Edit permission.
- The original status-start action is separately exposed to an assignee with
  native Edit and Change permissions (and restriction modal access if necessary).
- Native edit menus and hooks are retained. Board and dashboard status editing,
  other existing core update/API/automation permissions, and DefinitionOfDone
  remain unchanged. This is not a full rewrite of all native subtask authorization.
  Old timers belonging to previous assignees are outside this change.
- No separate forward/return history or dedicated creator notification is
  introduced; the existing activity stream/notification settings apply.
- Removing AccessGuard restores visual navigation/filter elements that it hid.
  Existing server ACLs are not automatically changed. Verify all relevant user
  roles and any project-specific overrides before removal from production.

## Local acceptance checklist
- Test the task details as the assigned user, the creator, and a different user.
- Verify a title with `<`, `&`, and Persian letters displays as text.
- Ensure a Todo or In progress assigned to the logged-in authorized user shows Done.
- Press Done: verify the same subtask has status=2; checkbox is checked after reload;
  other subtasks and task status remain unchanged.
- Press Reopen as assignee: verify status=0, checkbox unchecked, Done and timer
  available again, spent time preserved, timer not auto-started.
- Check that another user cannot reopen this subtask.
- Start/stop timer with 10193 granted but 10183 denied. Complete while timer is
  running; verify the timer row closes and spent time is retained.
- Test with 10192 denied, 10193 denied, non-assignee, public view, closed parent;
  no unauthorized button/action may complete work.
- Confirm an ordinary project member cannot submit the new completion route with
  a mismatched task/subtask ID or without the form token.
- Verify My tasks, existing Forward/Return, Accept/Self, task creation restrictions,
  analytics permissions, menu navigation, native activity stream and editing.
- Optionally run PHP syntax checks on each PHP file locally before deployment.

## Rollback
Move SubtaskCompletion outside plugins, then restore the previous working
plugin folder from backup (not both AccessGuard and SubtaskCompletion). No DB migration to reverse. A subtask deliberately marked
Done is standard business data, and removing the plugin does not undo it.
