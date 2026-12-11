<?php
namespace Kanboard\Plugin\TaskHold\Schema;

use PDO;

const VERSION = 1;

function version_1(PDO $pdo)
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS plugin_task_holds (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            task_id INT NOT NULL,
            project_id INT NOT NULL,
            column_id INT NOT NULL DEFAULT 0,
            user_id INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            description TEXT NULL,
            created_at INT NOT NULL,
            released_at INT NULL DEFAULT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (id),
            KEY idx_task (task_id),
            KEY idx_project (project_id),
            KEY idx_active (project_id, is_active),
            KEY idx_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}
