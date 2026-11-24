# HierarchicalRoles 2.0.1 (Kanboard 1.2.x)

## Included in this release

- Preserves the supplied organizational role tree and user-to-role assignment.
- Preserves legacy module-access tables.
- Adds a catalog of 373 public controller methods extracted from the supplied `Controller.zip`.
- Gives each catalog entry a stable numeric ID (10001–10373), code, module, controller, action, operation type, and scope.
- Adds role-permission assignments, user override storage, and an audit-table schema.
- Adds an Action Permissions page with module and operation dropdowns, global search, per-column search, and select/unselect visible controls. The link is exposed from the Organizational Structure page and project header.
- Records role permission grants/revocations in the existing permission audit table.
- Changes the existing board/dashboard task query scope for non-admin users to `creator_id = current_user OR owner_id = current_user`. Application administrators retain full visibility.

## Important security status

**This is a permission-catalog and role-assignment foundation with board/dashboard visibility filtering. It is not a complete enforcement release.**

The helper `hasPermission($projectId, $code)` is implemented. This ZIP does **not** automatically enforce all 373 controller actions, API procedures, task detail URLs, file downloads, search, exports, public links, or every plugin endpoint. An optional core integration patch is included at `patches/ProjectRoleHelper.action-permissions.patch` for project-controller authorization only; API and resource-level enforcement still require dedicated integration and testing. See `patches/README.md`.

Board/dashboard query hooks are only one layer. They are not a universal resource-level security boundary. The supplied analytics models are scoped to the current user's owner/assignee ID; creator-owned tasks assigned to another user may not be counted in those charts until the analytics query is updated to apply the same creator-OR-assignee predicate.

Before using this for confidential organizational data, a follow-up enforcement pass must wire `hasPermission()` into Kanboard's authorization path and resource checks (task, subtask, document, comments, analytics, API), then test direct requests and cross-project IDs. Until then, keep existing Kanboard project permissions restrictive and test only on a staging copy.

## Visibility rule in this release

For non-application-admin users, the board/dashboard query uses:

`creator_id = current_user OR owner_id = current_user`

A user sees tasks they created **or** tasks assigned to them. It does not include subordinate users. Application administrators keep full visibility.

Note: current hook coverage is board/dashboard query coverage only. It is not a universal resource-level security boundary.

## Database changes

Schema migration version 3 creates:

- `plugin_permissions`
- `plugin_role_permissions`
- `plugin_user_permissions`
- `plugin_permission_audit`

It also seeds modules and 373 controller/action records. Existing tables are not dropped or renamed.

Manual SQL: `Schema/upgrade_action_permissions_v3.sql`

If Kanboard plugin schema migrations are enabled, the plugin migration creates and seeds these tables when the plugin is loaded.

## Installation

1. Back up the database and current `plugins/HierarchicalRoles` directory.
2. Extract this ZIP so the final path is `plugins/HierarchicalRoles/Plugin.php` (not `plugins/HierarchicalRoles/HierarchicalRoles/Plugin.php`).
3. Ensure the web-server user can read the plugin files.
4. Enable/reload the plugin from Kanboard.
5. Open a project → Organizational Structure.
6. Create/verify roles and assign project users to roles.
7. Open Organizational Structure. The **Action Permissions** link appears in the page links and project header. Select a role and grant project-scope permissions.
8. Verify on a staging database before production.

Do not run manual SQL and automatic migration twice as a substitute for checking schema state. Take a backup first.

## Catalog notes

- IDs are deterministic in this generated catalog: 10001–10373.
- `code` is the stable application key; use it in PHP rather than relying only on numeric IDs.
- `operation_type` is a best-effort classification based on controller/method names. Ambiguous methods are `other`; review the CSV before treating it as the final business permission matrix.
- `access_scope=application` entries are visible in the catalog but disabled in project-role assignment. Application-level policies need a separate global-admin design.
- The catalog is based only on public methods found in the supplied `Controller.zip`. It does not include API procedure methods, model methods, controllers from plugins not included in that archive, or actions added by other installed plugins.

## Helper usage

```php
$allowed = $this->helper->hierarchicalRoleHelper
    ->hasPermission($projectId, 'tasks.tasksuppressioncontroller.remove');
```

Use this only after action/resource enforcement has been wired and tested.

## Compatibility

Declared compatibility: Kanboard `>=1.2.20`. The target is the Kanboard 1.2.x family. Test against the exact installed patch version before production use.
