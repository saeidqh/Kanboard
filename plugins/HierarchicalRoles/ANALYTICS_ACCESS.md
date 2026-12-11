# Analytics / Sunburst access (OR logic)

A user can open Analytics (and Sunburst under its sidebar) when **any** of these is true:

1. System **Admin**
2. Core Kanboard **Project Manager** (`hasProjectAccess` on `AnalyticController`)
3. Hierarchical role has module **`analytics`** in `plugin_role_access`
4. Hierarchical role has an `analytics.*` action permission in the permissions matrix

## Code change

- `Helper/HierarchicalRoleHelper.php` → new method `canViewAnalytics($projectId)`
- Menu: `Template/project_header/dropdown.php` uses `canViewAnalytics` (no longer AND of PM + module)
- Page gate: `Template/analytic/layout.php` uses `canViewAnalytics`

## Database

1. Ensure modules exist:

```sql
SOURCE plugins/HierarchicalRoles/Schema/seed_access_modules_analytics.sql;
```

(or run the INSERT IGNORE block)

2. Grant module to a hierarchical role (example for role 157 on project 1):

```sql
INSERT IGNORE INTO plugin_role_access (role_id, module_id, project_id, created_at)
VALUES (157, 3, 1, UNIX_TIMESTAMP());
```

`module_id = 3` is **Analytics / Charts** after seeding.

3. Prefer UI: **Project → Org / Hierarchical Roles → Module Access** and tick **Analytics / Charts**.

## Optional finer control

In **Action Permissions** for that role, grant e.g.:

- `analytics.analyticcontroller.taskdistribution`
- `analytics.analyticcontroller.userdistribution`

These alone are enough (via `canViewAnalytics`) even without the module tick.
