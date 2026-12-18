# AccessGuard 1.1.0 — Subtask display and manual timer

This is an update of AccessGuard 1.0.0 from the supplied Kanboard project.
Only the AccessGuard plugin is included; core files and database tables are unchanged.

## Changes

- The status link no longer contains the title text. The existing core
  `subtask-title` wrapper, escaped title, status icons, CSRF token and AJAX
  fragment parameters are retained. Expert project roles still see a read-only
  status icon; other users need the existing edit and relevant status permissions.
  The actual task project is used when deciding the role, including on dashboards.
- The old CSS rule `a.js-subtask-toggle-status { display: none !important; }`
  is removed. The previously active expert CSS is consolidated in
  `Template/guard/clean_expert.css`, with stray comment terminators repaired.
  Subtask assignment fields stay visible. Other intended expert UI rules remain.
- Manual Start/Stop timer displays only for the assigned user
  with project access to `SubtaskStatusController/timer` (not general Edit).
  A completed subtask cannot start a fresh timer; a running timer may still be stopped.
  Time spent/estimate remain visible to users who can view the subtask.
- Manual timer actions through the core web controller also check the assignee
  in the server-side time tracking model. Automatic actions and API behavior are
  not changed by this guard.
- Existing AccessPolicy task creation/role definitions are retained. Its old
  controller:before registration is unchanged; the supplied core Runner does
  not dispatch that hook, so it must not be treated as an authorization boundary.

## Installation

1. Back up the existing `plugins/AccessGuard` outside the plugins directory
   (or in a hidden directory excluded by the loader).
2. Replace it with the `AccessGuard` folder from this zip. Do not keep a
   second non-hidden copy inside plugins.
3. Refresh the page, sign out/in if necessary, and confirm version 1.1.0.
4. In HierarchicalRoles, enable Subtasks > Subtask / Timer (permission 10193)
   only for the project roles that are meant to track time. Explicit user-level
   deny rules still take precedence. Subtask / Edit is not required for the timer.
   Do not grant general edit or delete permissions solely to show a timer.

## Acceptance tests (run against the actual Kanboard installation)

- An Expert with edit permission can see a previously hidden title in Task Details.
- An Expert without edit permission can see the title and its status.
- An authorized assignee without 10183 (Edit), but with 10193 (Timer), sees Start.
  Start changes the control to Stop; stopping updates spent time.
- An assignee without 10193 does not see an unauthorized timer; check HierarchicalRoles.
- A non-assignee (including an administrator who is not assigned) cannot use
  the manual timer link; the endpoint must reject a forged manual request.
- A Done subtask cannot start a new timer; its title and spent time remain visible.
- Status change for another permitted non-Expert retains the native AJAX behavior.
- Test the task details, board card and My subtasks list; confirm no regression
  in the existing Add a sub-task and assignment forms.

No new workflow or Done button was added in this version; those are proposed
separate features. There are no schema migrations. Existing data are not changed.
