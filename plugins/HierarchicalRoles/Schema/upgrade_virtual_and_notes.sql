-- Optional standalone upgrade (same as package SQL section 1)
-- Run if you only need the virtual column

ALTER TABLE plugin_hierarchical_roles
  ADD COLUMN is_virtual TINYINT(1) NOT NULL DEFAULT 0 AFTER position;
