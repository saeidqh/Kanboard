# Optional Kanboard core integration patch

`ProjectRoleHelper.action-permissions.patch` adds action-level checks for the 291 catalog entries marked `access_scope=project`, after Kanboard's native project ACL succeeds. It relies on the plugin's `plugin_permissions` table and `hierarchicalRoleHelper->hasPermission()`. Application-scope catalog rows are deliberately not applied to project roles.

## Apply

1. Back up `app/Helper/ProjectRoleHelper.php`.
2. From the Kanboard repository root, run:

   `patch -p1 < plugins/HierarchicalRoles/patches/ProjectRoleHelper.action-permissions.patch`

3. Run `php -l app/Helper/ProjectRoleHelper.php`, clear Kanboard cache if enabled, and test on staging.

## Critical scope limitation

This patch only enforces catalogued project-controller actions at Kanboard's project authorization check. It does not implement API procedure authorization, global/application permission administration, resource-level creator/assignee checks on every task endpoint, file/download authorization, exports, public links, or third-party plugin routes. The supplied 373-entry catalog is extracted from public controller methods and is not an API catalog. Do not represent this patch as complete API or resource security. Those integrations require their own API catalog and resource-level checks.
