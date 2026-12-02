-- =============================================================================
-- HierarchicalRoles v4 – Multi-Role + Related Role + Role Context + owner_role
-- Compatible with MySQL 5.7 / MariaDB 10.x (no IF NOT EXISTS on ADD COLUMN)
-- Run AFTER backup.
-- =============================================================================

-- -----------------------------------------------------------------------------
-- 1) Allow multiple roles per user per project
-- -----------------------------------------------------------------------------
SET @exist := (
  SELECT COUNT(*) FROM information_schema.statistics
  WHERE table_schema = DATABASE()
    AND table_name = 'plugin_hierarchical_role_users'
    AND index_name = 'uniq_project_user'
);
SET @sqlstmt := IF(@exist > 0,
  'ALTER TABLE plugin_hierarchical_role_users DROP INDEX uniq_project_user',
  'SELECT 1');
PREPARE stmt FROM @sqlstmt;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @exist2 := (
  SELECT COUNT(*) FROM information_schema.statistics
  WHERE table_schema = DATABASE()
    AND table_name = 'plugin_hierarchical_role_users'
    AND index_name = 'uniq_role_user_project'
);
SET @sqlstmt2 := IF(@exist2 = 0,
  'ALTER TABLE plugin_hierarchical_role_users ADD UNIQUE KEY uniq_role_user_project (role_id, user_id, project_id)',
  'SELECT 1');
PREPARE stmt2 FROM @sqlstmt2;
EXECUTE stmt2;
DEALLOCATE PREPARE stmt2;

-- -----------------------------------------------------------------------------
-- 2) New columns on plugin_hierarchical_roles
-- -----------------------------------------------------------------------------

-- is_virtual
SET @col := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE()
    AND table_name = 'plugin_hierarchical_roles'
    AND column_name = 'is_virtual'
);
SET @sql := IF(@col = 0,
  'ALTER TABLE plugin_hierarchical_roles ADD COLUMN is_virtual TINYINT(1) NOT NULL DEFAULT 0 AFTER position',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- can_forward
SET @col := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE()
    AND table_name = 'plugin_hierarchical_roles'
    AND column_name = 'can_forward'
);
SET @sql := IF(@col = 0,
  'ALTER TABLE plugin_hierarchical_roles ADD COLUMN can_forward TINYINT(1) NOT NULL DEFAULT 0 AFTER is_virtual',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- related_role_id
SET @col := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE()
    AND table_name = 'plugin_hierarchical_roles'
    AND column_name = 'related_role_id'
);
SET @sql := IF(@col = 0,
  'ALTER TABLE plugin_hierarchical_roles ADD COLUMN related_role_id INT NULL DEFAULT NULL COMMENT ''Role ID in Holding that this role mirrors'' AFTER can_forward',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- is_canonical
SET @col := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE()
    AND table_name = 'plugin_hierarchical_roles'
    AND column_name = 'is_canonical'
);
SET @sql := IF(@col = 0,
  'ALTER TABLE plugin_hierarchical_roles ADD COLUMN is_canonical TINYINT(1) NOT NULL DEFAULT 0 COMMENT ''1 = canonical/master role'' AFTER related_role_id',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- Index idx_related_role
SET @idx := (
  SELECT COUNT(*) FROM information_schema.statistics
  WHERE table_schema = DATABASE()
    AND table_name = 'plugin_hierarchical_roles'
    AND index_name = 'idx_related_role'
);
SET @sql := IF(@idx = 0,
  'ALTER TABLE plugin_hierarchical_roles ADD INDEX idx_related_role (related_role_id)',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- -----------------------------------------------------------------------------
-- 3) User active role context
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS plugin_user_role_context (
  id INT NOT NULL AUTO_INCREMENT,
  user_id INT NOT NULL,
  project_id INT NOT NULL,
  role_id INT NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 0,
  last_used_at INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_user_project_role (user_id, project_id, role_id),
  KEY idx_user_active (user_id, is_active),
  KEY idx_user_project (user_id, project_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4) owner_role_id on tasks
-- -----------------------------------------------------------------------------
SET @col := (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE()
    AND table_name = 'tasks'
    AND column_name = 'owner_role_id'
);
SET @sql := IF(@col = 0,
  'ALTER TABLE tasks ADD COLUMN owner_role_id INT NULL DEFAULT NULL COMMENT ''Hierarchical role this task is assigned to'' AFTER owner_id',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @idx := (
  SELECT COUNT(*) FROM information_schema.statistics
  WHERE table_schema = DATABASE()
    AND table_name = 'tasks'
    AND index_name = 'idx_owner_role'
);
SET @sql := IF(@idx = 0,
  'ALTER TABLE tasks ADD INDEX idx_owner_role (owner_role_id)',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- -----------------------------------------------------------------------------
-- 5) Mapping table Holding ↔ Project roles
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS plugin_role_mappings (
  id INT NOT NULL AUTO_INCREMENT,
  holding_role_id INT NOT NULL COMMENT 'Role in Holding project',
  project_role_id INT NOT NULL COMMENT 'Role in child project (MIS / KISH)',
  project_id INT NOT NULL,
  created_at INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_mapping (holding_role_id, project_role_id),
  KEY idx_holding (holding_role_id),
  KEY idx_project_role (project_role_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Done
SELECT 'HierarchicalRoles v4 migration completed successfully' AS result;
