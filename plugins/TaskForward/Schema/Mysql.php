<?php

namespace Kanboard\Plugin\TaskForward\Schema;

const VERSION = 1;

function version_1($pdo)
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS plugin_task_forward_chain (
          id INT UNSIGNED NOT NULL AUTO_INCREMENT,
          task_id INT NOT NULL,
          project_id INT NOT NULL,
          from_user_id INT NOT NULL,
          to_user_id INT NOT NULL,
          note TEXT NULL,
          forwarded_at INT NOT NULL DEFAULT 0,
          PRIMARY KEY (id),
          KEY idx_tfc_task (task_id),
          KEY idx_tfc_project (project_id),
          KEY idx_tfc_from (from_user_id),
          KEY idx_tfc_to (to_user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS plugin_task_participants (
          id INT UNSIGNED NOT NULL AUTO_INCREMENT,
          task_id INT NOT NULL,
          project_id INT NOT NULL,
          user_id INT NOT NULL,
          role VARCHAR(32) NOT NULL DEFAULT 'receiver',
          added_at INT NOT NULL DEFAULT 0,
          PRIMARY KEY (id),
          UNIQUE KEY uniq_task_user (task_id, user_id),
          KEY idx_tp_user (user_id),
          KEY idx_tp_project (project_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
}
