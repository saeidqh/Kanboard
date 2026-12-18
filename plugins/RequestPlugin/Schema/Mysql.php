<?php

namespace Kanboard\Plugin\RequestPlugin\Schema;

const VERSION = 9;

function version_1($pdo)
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS requests (
            id INT NOT NULL AUTO_INCREMENT,
            reference VARCHAR(32) NOT NULL,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            requester_id INT NOT NULL,
            assignee_id INT NOT NULL,
            project_id INT NOT NULL,
            category VARCHAR(64) DEFAULT 'general',
            priority TINYINT DEFAULT 2,
            status VARCHAR(32) NOT NULL DEFAULT 'submitted',
            due_date DATE NULL,
            needed_by DATE NULL,
            acceptance_note TEXT NULL,
            rejection_reason TEXT NULL,
            linked_task_id INT NULL,
            converted_by INT NULL,
            converted_at DATETIME NULL,
            current_holder_id INT NOT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            submitted_at DATETIME NULL,
            closed_at DATETIME NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uk_reference (reference),
            KEY idx_assignee (assignee_id),
            KEY idx_requester (requester_id),
            KEY idx_holder (current_holder_id),
            KEY idx_status (status),
            KEY idx_project (project_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS request_comments (
            id INT NOT NULL AUTO_INCREMENT,
            request_id INT NOT NULL,
            user_id INT NOT NULL,
            comment TEXT NOT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY idx_request (request_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS request_history (
            id INT NOT NULL AUTO_INCREMENT,
            request_id INT NOT NULL,
            user_id INT NOT NULL,
            action VARCHAR(64) NOT NULL,
            from_user_id INT NULL,
            to_user_id INT NULL,
            note TEXT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY idx_request (request_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

function version_2($pdo)
{
    try { $pdo->exec("ALTER TABLE requests ADD COLUMN source_task_id INT NULL DEFAULT NULL AFTER linked_task_id"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE requests ADD INDEX idx_source_task (source_task_id)"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE requests ADD COLUMN owner_role_id INT NULL DEFAULT NULL AFTER assignee_id"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE requests ADD INDEX idx_owner_role (owner_role_id)"); } catch (Exception $e) {}
}

function version_3($pdo)
{
    // Request type + score + external reference
    try { $pdo->exec("ALTER TABLE requests ADD COLUMN request_type VARCHAR(64) NOT NULL DEFAULT 'other' AFTER category"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE requests ADD COLUMN score_total DECIMAL(8,2) NULL DEFAULT NULL AFTER priority"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE requests ADD COLUMN external_reference VARCHAR(128) NULL DEFAULT NULL AFTER reference"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE requests ADD INDEX idx_request_type (request_type)"); } catch (Exception $e) {}

    // Configurable request types
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS request_types (
            id INT NOT NULL AUTO_INCREMENT,
            code VARCHAR(64) NOT NULL,
            title VARCHAR(128) NOT NULL,
            description TEXT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            form_schema VARCHAR(64) NOT NULL DEFAULT 'generic',
            PRIMARY KEY (id),
            UNIQUE KEY uk_code (code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    // Impact / scoring dimensions per type (weights sum ideally 100)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS request_score_dimensions (
            id INT NOT NULL AUTO_INCREMENT,
            type_code VARCHAR(64) NOT NULL,
            code VARCHAR(64) NOT NULL,
            label VARCHAR(128) NOT NULL,
            weight DECIMAL(8,2) NOT NULL DEFAULT 16.67,
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (id),
            UNIQUE KEY uk_type_dim (type_code, code),
            KEY idx_type (type_code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    // Level coefficients (low / medium / high) — shared, editable
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS request_score_levels (
            id INT NOT NULL AUTO_INCREMENT,
            code VARCHAR(32) NOT NULL,
            label VARCHAR(64) NOT NULL,
            coefficient DECIMAL(8,4) NOT NULL DEFAULT 1.0000,
            sort_order INT NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            UNIQUE KEY uk_level (code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    // Per-request chosen scores
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS request_impact_scores (
            id INT NOT NULL AUTO_INCREMENT,
            request_id INT NOT NULL,
            dimension_code VARCHAR(64) NOT NULL,
            level_code VARCHAR(32) NOT NULL,
            dimension_weight DECIMAL(8,2) NOT NULL,
            level_coefficient DECIMAL(8,4) NOT NULL,
            contribution DECIMAL(8,2) NOT NULL,
            PRIMARY KEY (id),
            KEY idx_request (request_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    // Attachments (max size enforced in app; default 10MB)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS request_attachments (
            id INT NOT NULL AUTO_INCREMENT,
            request_id INT NOT NULL,
            user_id INT NOT NULL,
            filename VARCHAR(255) NOT NULL,
            path VARCHAR(512) NOT NULL,
            mime_type VARCHAR(128) NULL,
            size INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY idx_request (request_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    // Seed types
    $types = array(
        array('project', 'Project Request', 'New project / project change request', 10, 'project'),
        array('document', 'Document Request', 'Document create / review / approval', 20, 'document'),
        array('technical', 'Technical Request', 'Technical support or engineering change', 30, 'technical'),
        array('risk', 'Risk Request', 'Risk identification and treatment', 40, 'risk'),
        array('issue', 'Issue Register', 'Issue register with multi-factor impact scoring', 50, 'issue'),
        array('other', 'Other Request', 'General request', 60, 'generic'),
    );
    foreach ($types as $t) {
        $pdo->exec(sprintf(
            "INSERT IGNORE INTO request_types (code, title, description, sort_order, is_active, form_schema) VALUES (%s, %s, %s, %d, 1, %s)",
            $pdo->quote($t[0]), $pdo->quote($t[1]), $pdo->quote($t[2]), $t[3], $pdo->quote($t[4])
        ));
    }

    // Seed levels (equal coefficients for now)
    foreach (array(
        array('low', 'Low', 1.0, 10),
        array('medium', 'Medium', 2.0, 20),
        array('high', 'High', 3.0, 30),
    ) as $lv) {
        $pdo->exec(sprintf(
            "INSERT IGNORE INTO request_score_levels (code, label, coefficient, sort_order) VALUES (%s, %s, %s, %d)",
            $pdo->quote($lv[0]), $pdo->quote($lv[1]), $lv[2], $lv[3]
        ));
    }

    // Issue dimensions — equal weight ~16.67 so 6 * 16.67 ≈ 100 when medium coeff normalized
    // Scoring formula: contribution = (dimension_weight) * (level_coefficient / max_coeff)
    // With equal weights 100/6 and coeffs 1,2,3: high on all = 100
    $dims = array('time'=>'Time', 'cost'=>'Cost', 'scope'=>'Scope', 'quality'=>'Quality', 'hse'=>'HSE', 'emergency'=>'Emergency');
    $i = 0;
    foreach ($dims as $code => $label) {
        $i += 10;
        $pdo->exec(sprintf(
            "INSERT IGNORE INTO request_score_dimensions (type_code, code, label, weight, sort_order, is_active) VALUES ('issue', %s, %s, 16.67, %d, 1)",
            $pdo->quote($code), $pdo->quote($label), $i
        ));
    }

    // Risk dimensions (professional defaults)
    $riskDims = array('likelihood'=>'Likelihood', 'severity'=>'Severity', 'detectability'=>'Detectability', 'exposure'=>'Exposure');
    $i = 0;
    foreach ($riskDims as $code => $label) {
        $i += 10;
        $pdo->exec(sprintf(
            "INSERT IGNORE INTO request_score_dimensions (type_code, code, label, weight, sort_order, is_active) VALUES ('risk', %s, %s, 25.00, %d, 1)",
            $pdo->quote($code), $pdo->quote($label), $i
        ));
    }
}

function version_4($pdo)
{
    // Rename Issue Request → Issue Register
    try {
        $pdo->exec("UPDATE request_types SET title = 'Issue Register', description = 'Issue register with multi-factor impact scoring' WHERE code = 'issue'");
    } catch (Exception $e) {}
}


function version_5($pdo)
{
    $updates = array(
        array('document', 'Document/Activity Change Request', 'Request for additional removal/change of document/Activity related to WBS'),
        array('technical', 'Technical Request', 'Request for any technical information'),
        array('issue', 'Issue Register', 'Register for issue/problem that affect any activity'),
    );
    foreach ($updates as $u) {
        try {
            $pdo->exec(sprintf(
                "UPDATE request_types SET title = %s, description = %s WHERE code = %s",
                $pdo->quote($u[1]), $pdo->quote($u[2]), $pdo->quote($u[0])
            ));
        } catch (Exception $e) {}
    }
}




function version_6($pdo)
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS request_document_types (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(120) NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (id),
            UNIQUE KEY uk_name (name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS request_areas (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(120) NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (id),
            UNIQUE KEY uk_name (name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS request_disciplines (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(120) NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (id),
            UNIQUE KEY uk_name (name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $addCol = function ($table, $col, $def) use ($pdo) {
        try {
            $st = $pdo->query("SHOW COLUMNS FROM `$table` LIKE " . $pdo->quote($col));
            if ($st && !$st->fetch()) {
                $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$col` $def");
            }
        } catch (Exception $e) {
        }
    };

    $addCol('requests', 'doc_subtype', "VARCHAR(32) NULL DEFAULT NULL");
    $addCol('requests', 'document_type_id', "INT UNSIGNED NULL DEFAULT NULL");
    $addCol('requests', 'area_id', "INT UNSIGNED NULL DEFAULT NULL");
    $addCol('requests', 'discipline_id', "INT UNSIGNED NULL DEFAULT NULL");
    $addCol('requests', 'department_id', "INT UNSIGNED NULL DEFAULT NULL");
    $addCol('requests', 'man_hours', "DECIMAL(10,2) NULL DEFAULT NULL");
    $addCol('requests', 'start_date', "DATE NULL DEFAULT NULL");
    $addCol('requests', 'external_reference', "VARCHAR(255) NULL DEFAULT NULL");

    // Seed sample lookup values (safe IGNORE)
    foreach (array('Procedure', 'Drawing', 'Report', 'Policy', 'Specification', 'Other') as $i => $name) {
        $pdo->exec(sprintf(
            "INSERT IGNORE INTO request_document_types (name, sort_order, is_active) VALUES (%s, %d, 1)",
            $pdo->quote($name), ($i + 1) * 10
        ));
    }
    foreach (array('Site', 'Office', 'Plant', 'Camp', 'Other') as $i => $name) {
        $pdo->exec(sprintf(
            "INSERT IGNORE INTO request_areas (name, sort_order, is_active) VALUES (%s, %d, 1)",
            $pdo->quote($name), ($i + 1) * 10
        ));
    }
    foreach (array('Civil', 'Electrical', 'Mechanical', 'Piping', 'Instrumentation', 'HSE', 'Other') as $i => $name) {
        $pdo->exec(sprintf(
            "INSERT IGNORE INTO request_disciplines (name, sort_order, is_active) VALUES (%s, %d, 1)",
            $pdo->quote($name), ($i + 1) * 10
        ));
    }

    // Document type label
    try {
        $pdo->exec("UPDATE request_types SET title = 'Document/Activity Change Request', description = 'Request for additional removal/change of document/Activity related to WBS' WHERE code = 'document'");
    } catch (Exception $e) {}
}

/**
 * Version 7 is already recorded in the deployed database snapshot.
 * Use version 8 so existing installations run this additive migration.
 */
function version_8($pdo)
{
    $columns = array(
        'is_deleted' => 'TINYINT(1) NOT NULL DEFAULT 0',
        'deleted_by' => 'INT NULL DEFAULT NULL',
        'deleted_at' => 'DATETIME NULL DEFAULT NULL',
    );
    foreach ($columns as $name => $definition) {
        $statement = $pdo->query("SHOW COLUMNS FROM requests LIKE " . $pdo->quote($name));
        if (!$statement->fetch(\PDO::FETCH_ASSOC)) {
            $pdo->exec("ALTER TABLE requests ADD COLUMN " . $name . " " . $definition);
        }
    }
    $statement = $pdo->query("SHOW INDEX FROM requests WHERE Key_name = 'idx_requests_source_deleted'");
    if (!$statement->fetch(\PDO::FETCH_ASSOC)) {
        $pdo->exec("CREATE INDEX idx_requests_source_deleted ON requests (source_task_id, is_deleted)");
    }
}


/** Additive attachment audit migration; old files stay active. */
function version_9($pdo)
{
    $columns = array(
        'is_deleted' => 'TINYINT(1) NOT NULL DEFAULT 0',
        'deleted_by' => 'INT NULL DEFAULT NULL',
        'deleted_at' => 'DATETIME NULL DEFAULT NULL',
    );
    foreach ($columns as $name => $definition) {
        $statement = $pdo->query("SHOW COLUMNS FROM request_attachments LIKE " . $pdo->quote($name));
        if (!$statement->fetch(\PDO::FETCH_ASSOC)) {
            $pdo->exec("ALTER TABLE request_attachments ADD COLUMN " . $name . " " . $definition);
        }
    }
    $statement = $pdo->query("SHOW INDEX FROM request_attachments WHERE Key_name = 'idx_req_att_active'");
    if (!$statement->fetch(\PDO::FETCH_ASSOC)) {
        $pdo->exec("CREATE INDEX idx_req_att_active ON request_attachments (request_id, is_deleted)");
    }
}
