CREATE TABLE IF NOT EXISTS plugin_manual_progress_history (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 task_id INT NOT NULL, project_id INT NOT NULL, user_id INT NOT NULL,
 progress_type VARCHAR(10) NOT NULL, old_value TINYINT UNSIGNED NULL,
 new_value TINYINT UNSIGNED NOT NULL, transfer_id INT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_task_time (task_id, created_at), INDEX idx_project_time (project_id, created_at),
 INDEX idx_user (user_id), INDEX idx_transfer (transfer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
