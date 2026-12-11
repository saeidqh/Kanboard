-- Seed plugin_access_modules (required for canAccessModule / Analytics menu)
-- Safe to re-run (INSERT IGNORE).

INSERT IGNORE INTO plugin_access_modules (id, name, slug, description) VALUES
(1, 'Organizational Structure', 'org_structure', 'Manage hierarchical roles and user assignments'),
(2, 'Project Settings', 'project_settings', 'Access to project settings'),
(3, 'Analytics / Charts', 'analytics', 'Burndown, CFD, Sunburst and other analytics'),
(4, 'Board Management', 'board_management', 'Edit columns, swimlanes, automatic actions'),
(5, 'Members & Permissions', 'members', 'Manage project members and permissions'),
(6, 'Categories', 'categories', 'Manage task categories');

-- Example: grant Analytics module (id=3) to hierarchical role_id=ROLE_ID on project_id=1
-- Replace ROLE_ID with the hierarchical role that should see Sunburst/Analytics:
--
-- INSERT IGNORE INTO plugin_role_access (role_id, module_id, project_id, created_at)
-- VALUES (ROLE_ID, 3, 1, UNIX_TIMESTAMP());
--
-- Or use UI: Project → Hierarchical Roles → Module Access (access matrix)
-- and tick "Analytics / Charts" for the desired roles.
