-- MariaDB / MySQL: run once on the intended Kanboard database, after backup.
-- Add Hold before Done, keeping Done last. Existing Hold columns are untouched.
-- Use one session; do not run concurrently with project column configuration.
DROP TEMPORARY TABLE IF EXISTS tmp_hold_columns;
CREATE TEMPORARY TABLE tmp_hold_columns (
    project_id INT PRIMARY KEY,
    hold_position INT NOT NULL
) ENGINE=InnoDB;
START TRANSACTION;
INSERT INTO tmp_hold_columns (project_id, hold_position)
SELECT p.id,
       COALESCE(MIN(CASE WHEN LOWER(TRIM(c.title)) = 'done' THEN c.position END),
                COALESCE(MAX(c.position), 0) + 1)
FROM projects p
LEFT JOIN columns c ON c.project_id = p.id
WHERE NOT EXISTS (
    SELECT 1 FROM columns h
    WHERE h.project_id = p.id AND LOWER(TRIM(h.title)) = 'hold'
)
GROUP BY p.id;
UPDATE columns c
JOIN tmp_hold_columns x ON x.project_id = c.project_id
SET c.position = c.position + 1
WHERE c.position >= x.hold_position;
INSERT INTO columns (title, position, project_id, task_limit, description, hide_in_dashboard)
SELECT 'Hold', hold_position, project_id, 0, NULL, 0
FROM tmp_hold_columns;
UPDATE projects p JOIN tmp_hold_columns x ON x.project_id = p.id
SET p.last_modified = UNIX_TIMESTAMP();
COMMIT;
DROP TEMPORARY TABLE tmp_hold_columns;

SELECT p.name AS project_name, c.id AS column_id, c.title, c.position
FROM columns c JOIN projects p ON p.id = c.project_id
ORDER BY p.id, c.position, c.id;
