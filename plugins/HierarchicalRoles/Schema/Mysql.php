<?php

namespace Kanboard\Plugin\HierarchicalRoles\Schema;

use PDO;

const VERSION = 5;

function version_1(PDO $pdo)
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS plugin_hierarchical_roles (
            id INT NOT NULL AUTO_INCREMENT,
            project_id INT NOT NULL,
            title VARCHAR(150) NOT NULL,
            parent_id INT DEFAULT NULL,
            level TINYINT NOT NULL DEFAULT 1,
            description TEXT DEFAULT NULL,
            position INT NOT NULL DEFAULT 0,
            created_at INT NOT NULL DEFAULT 0,
            updated_at INT NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            KEY idx_hr_project (project_id),
            KEY idx_hr_parent (parent_id),
            KEY idx_hr_project_parent (project_id, parent_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS plugin_hierarchical_role_users (
            id INT NOT NULL AUTO_INCREMENT,
            role_id INT NOT NULL,
            user_id INT NOT NULL,
            project_id INT NOT NULL,
            created_at INT NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_project_user (project_id, user_id),
            KEY idx_hru_role (role_id),
            KEY idx_hru_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS plugin_access_modules (
            id INT NOT NULL AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL,
            slug VARCHAR(80) NOT NULL,
            description VARCHAR(255) DEFAULT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_slug (slug)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        INSERT IGNORE INTO plugin_access_modules (id, name, slug, description)
        VALUES (1, 'Organizational Structure', 'org_structure', 'Manage hierarchical roles and user assignments')
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS plugin_role_access (
            id INT NOT NULL AUTO_INCREMENT,
            role_id INT NOT NULL,
            module_id INT NOT NULL,
            project_id INT NOT NULL,
            created_at INT NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_role_module_project (role_id, module_id, project_id),
            KEY idx_ra_role (role_id),
            KEY idx_ra_module (module_id),
            KEY idx_ra_project (project_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
}

function version_2(PDO $pdo)
{
    // Extra modules for expanded access control
    $pdo->exec("
        INSERT IGNORE INTO plugin_access_modules (id, name, slug, description) VALUES
        (2, 'Project Settings', 'project_settings', 'Access to project settings'),
        (3, 'Analytics / Charts', 'analytics', 'Burndown, CFD, Sunburst and other analytics'),
        (4, 'Board Management', 'board_management', 'Edit columns, swimlanes, automatic actions'),
        (5, 'Members & Permissions', 'members', 'Manage project members and permissions'),
        (6, 'Categories', 'categories', 'Manage task categories')
    ");
}


function version_3(PDO $pdo)
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS plugin_permission_modules (
            id INT NOT NULL,
            name VARCHAR(100) NOT NULL,
            slug VARCHAR(80) NOT NULL,
            description VARCHAR(255) DEFAULT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_permission_module_slug (slug)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS plugin_permissions (
            id INT NOT NULL,
            module_id INT NOT NULL,
            code VARCHAR(160) NOT NULL,
            title VARCHAR(190) NOT NULL,
            controller VARCHAR(100) NOT NULL,
            action VARCHAR(100) NOT NULL,
            operation_type VARCHAR(20) NOT NULL DEFAULT 'other',
            access_scope VARCHAR(20) NOT NULL DEFAULT 'project',
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at INT NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_permission_code (code),
            KEY idx_permission_module (module_id),
            KEY idx_permission_type (operation_type),
            KEY idx_permission_controller_action (controller, action)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS plugin_role_permissions (
            id INT NOT NULL AUTO_INCREMENT,
            project_id INT NOT NULL,
            role_id INT NOT NULL,
            permission_id INT NOT NULL,
            created_at INT NOT NULL DEFAULT 0,
            created_by INT NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_project_role_permission (project_id, role_id, permission_id),
            KEY idx_rp_role (project_id, role_id),
            KEY idx_rp_permission (permission_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS plugin_user_permissions (
            id INT NOT NULL AUTO_INCREMENT,
            project_id INT NOT NULL,
            user_id INT NOT NULL,
            permission_id INT NOT NULL,
            effect VARCHAR(10) NOT NULL DEFAULT 'allow',
            created_at INT NOT NULL DEFAULT 0,
            created_by INT NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_project_user_permission (project_id, user_id, permission_id),
            KEY idx_up_user (project_id, user_id),
            KEY idx_up_permission (permission_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS plugin_permission_audit (
            id BIGINT NOT NULL AUTO_INCREMENT,
            project_id INT NOT NULL,
            actor_id INT NOT NULL DEFAULT 0,
            subject_type VARCHAR(20) NOT NULL,
            subject_id INT NOT NULL,
            permission_id INT NOT NULL,
            change_type VARCHAR(20) NOT NULL,
            old_effect VARCHAR(10) DEFAULT NULL,
            new_effect VARCHAR(10) DEFAULT NULL,
            created_at INT NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            KEY idx_pa_project_time (project_id, created_at),
            KEY idx_pa_subject (subject_type, subject_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $moduleStmt = $pdo->prepare('INSERT IGNORE INTO plugin_permission_modules (id, name, slug, description) VALUES (?, ?, ?, ?)');
    $modules = array(
        array(1, 'Administration', 'administration', 'Global settings and plugins'),
        array(2, 'Analytics', 'analytics', 'Charts and analytics'),
        array(3, 'Board Management', 'board_management', 'Columns, swimlanes and board'),
        array(4, 'Categories', 'categories', 'Categories and tags'),
        array(5, 'Comments', 'comments', 'Comments and activity'),
        array(6, 'Documents', 'documents', 'Files and attachments'),
        array(7, 'Projects', 'projects', 'Project lifecycle and settings'),
        array(8, 'Reports', 'reports', 'Search, export, feeds and dashboards'),
        array(9, 'Subtasks', 'subtasks', 'Subtask lifecycle'),
        array(10, 'System', 'system', 'System and miscellaneous'),
        array(11, 'Tasks', 'tasks', 'Task lifecycle and task links'),
        array(12, 'Users', 'users', 'User and group administration'),
    );
    foreach ($modules as $module) $moduleStmt->execute($module);

    $permissionStmt = $pdo->prepare('INSERT IGNORE INTO plugin_permissions (id, module_id, code, title, controller, action, operation_type, access_scope, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?)');
    foreach (\Kanboard\Plugin\HierarchicalRoles\Model\PermissionCatalog::all() as $permission) {
        $permissionStmt->execute(array(
            (int) $permission[0],
            (int) $permission[1],
            $permission[2],
            $permission[3],
            $permission[4],
            $permission[5],
            $permission[6],
            $permission[7],
            time()
        ));
    }
}

function version_4(PDO $pdo)
{
    // Multi-role: drop restrictive unique if exists
    try {
        $pdo->exec("ALTER TABLE plugin_hierarchical_role_users DROP INDEX uniq_project_user");
    } catch (\Throwable $e) {}
    try {
        $pdo->exec("ALTER TABLE plugin_hierarchical_role_users ADD UNIQUE KEY uniq_role_user_project (role_id, user_id, project_id)");
    } catch (\Throwable $e) {}

    // New columns on roles
    $cols = array(
        "ADD COLUMN is_virtual TINYINT(1) NOT NULL DEFAULT 0",
        "ADD COLUMN can_forward TINYINT(1) NOT NULL DEFAULT 0",
        "ADD COLUMN related_role_id INT NULL DEFAULT NULL",
        "ADD COLUMN is_canonical TINYINT(1) NOT NULL DEFAULT 0",
    );
    foreach ($cols as $c) {
        try { $pdo->exec("ALTER TABLE plugin_hierarchical_roles " . $c); } catch (\Throwable $e) {}
    }
    try { $pdo->exec("ALTER TABLE plugin_hierarchical_roles ADD INDEX idx_related_role (related_role_id)"); } catch (\Throwable $e) {}

    // Context table
    $pdo->exec("CREATE TABLE IF NOT EXISTS plugin_user_role_context (
        id INT NOT NULL AUTO_INCREMENT,
        user_id INT NOT NULL,
        project_id INT NOT NULL,
        role_id INT NOT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 0,
        last_used_at INT NOT NULL DEFAULT 0,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_user_project_role (user_id, project_id, role_id),
        KEY idx_user_active (user_id, is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // owner_role_id on tasks
    try { $pdo->exec("ALTER TABLE tasks ADD COLUMN owner_role_id INT NULL DEFAULT NULL"); } catch (\Throwable $e) {}
    try { $pdo->exec("ALTER TABLE tasks ADD INDEX idx_owner_role (owner_role_id)"); } catch (\Throwable $e) {}

    // Mapping table
    $pdo->exec("CREATE TABLE IF NOT EXISTS plugin_role_mappings (
        id INT NOT NULL AUTO_INCREMENT,
        holding_role_id INT NOT NULL,
        project_role_id INT NOT NULL,
        project_id INT NOT NULL,
        created_at INT NOT NULL DEFAULT 0,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_mapping (holding_role_id, project_role_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function version_5(PDO $pdo)
{
    // Idempotent: columns may already exist (manual SQL or partial migrate).
    // MUST use \Exception / \PDOException — file is namespaced.

    $hasColumn = function (PDO $pdo, $table, $column) {
        try {
            $stmt = $pdo->prepare(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = ?
                   AND COLUMN_NAME = ?"
            );
            $stmt->execute(array($table, $column));
            return ((int) $stmt->fetchColumn()) > 0;
        } catch (\Throwable $e) {
            return false;
        }
    };

    $hasIndex = function (PDO $pdo, $table, $index) {
        try {
            $stmt = $pdo->prepare(
                "SELECT COUNT(*) FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = ?
                   AND INDEX_NAME = ?"
            );
            $stmt->execute(array($table, $index));
            return ((int) $stmt->fetchColumn()) > 0;
        } catch (\Throwable $e) {
            return false;
        }
    };

    // plugin_hierarchical_roles.department_id
    if (!$hasColumn($pdo, 'plugin_hierarchical_roles', 'department_id')) {
        try {
            $pdo->exec(
                "ALTER TABLE plugin_hierarchical_roles
                 ADD COLUMN department_id INT UNSIGNED NULL DEFAULT NULL
                 AFTER project_id"
            );
        } catch (\Throwable $e) {
            // ignore duplicate / race
        }
    }
    if (!$hasIndex($pdo, 'plugin_hierarchical_roles', 'idx_hr_department')) {
        try {
            $pdo->exec(
                "ALTER TABLE plugin_hierarchical_roles
                 ADD INDEX idx_hr_department (department_id)"
            );
        } catch (\Throwable $e) {
        }
    }

    // tasks.department_id
    if (!$hasColumn($pdo, 'tasks', 'department_id')) {
        try {
            $pdo->exec(
                "ALTER TABLE tasks
                 ADD COLUMN department_id INT UNSIGNED NULL DEFAULT NULL"
            );
        } catch (\Throwable $e) {
        }
    }
    if (!$hasIndex($pdo, 'tasks', 'idx_task_department')) {
        try {
            $pdo->exec(
                "ALTER TABLE tasks
                 ADD INDEX idx_task_department (department_id)"
            );
        } catch (\Throwable $e) {
        }
    }
}
