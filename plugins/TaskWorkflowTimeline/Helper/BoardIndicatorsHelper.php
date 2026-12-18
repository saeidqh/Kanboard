<?php

namespace Kanboard\Plugin\TaskWorkflowTimeline\Helper;

use Kanboard\Core\Base;

/**
 * Request-local cache: at most two SELECTs per rendered project, not per card.
 * Data is only consumed by the authorized private board card template.
 */
class BoardIndicatorsHelper extends Base
{
    private $projects = array();

    const FORWARD_SQL = "
SELECT t.id AS task_id, h.created_at, h.from_user_id,
       u.name AS from_name, u.username AS from_username
FROM tasks t
JOIN plugin_transfer_log h ON h.id = (
    SELECT MAX(x.id)
    FROM plugin_transfer_log x
    WHERE x.entity_type = 'task'
      AND x.entity_id = t.id
      AND x.is_undone = 0
      AND x.action IN ('assign', 'forward')
)
LEFT JOIN users u ON u.id = h.from_user_id
WHERE t.project_id = ?
  AND h.action = 'forward'
  AND COALESCE(h.to_user_id, 0) = COALESCE(t.owner_id, 0)
  AND (
      COALESCE(t.owner_id, 0) > 0
      OR (
          COALESCE(t.owner_role_id, 0) > 0
          AND COALESCE(h.to_role_id, 0) = t.owner_role_id
      )
  )";

    // Match RequestPlugin::RequestModel::getBySourceTask exactly:
    // requests raised from this task, including all statuses.
    const REQUEST_SQL = "
SELECT r.source_task_id AS task_id, COUNT(*) AS request_count
FROM tasks t
JOIN requests r ON r.source_task_id = t.id
WHERE t.project_id = ? AND r.is_deleted = 0
GROUP BY r.source_task_id";

    public function getIndicators(array $task)
    {
        if (empty($task['id']) || empty($task['project_id'])
            || !$this->userSession->isLogged()
            || strtolower($this->router->getAction()) === 'readonly') {
            return null;
        }

        $projectId = (int) $task['project_id'];
        $taskId = (int) $task['id'];
        if (!array_key_exists($projectId, $this->projects)) {
            $this->projects[$projectId] = $this->loadProject($projectId);
        }
        $data = $this->projects[$projectId];

        return array(
            'forward' => isset($data['forwards'][$taskId]) ? $data['forwards'][$taskId] : null,
            'requests' => isset($data['requests'][$taskId]) ? $data['requests'][$taskId] : 0,
        );
    }

    private function loadProject($projectId)
    {
        $data = array('forwards' => array(), 'requests' => array());
        try {
            $statement = $this->db->execute(self::FORWARD_SQL, array($projectId));
            if ($statement !== false) {
                foreach ($statement->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                    $data['forwards'][(int) $row['task_id']] = $row;
                }
            }
        } catch (\Throwable $e) {
            $this->logger->error('TaskWorkflowTimeline: board forward indicators unavailable for project #' . $projectId);
        }

        // An absent RequestPlugin table must not suppress the Forward badge.
        try {
            $statement = $this->db->execute(self::REQUEST_SQL, array($projectId));
            if ($statement !== false) {
                foreach ($statement->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                    $data['requests'][(int) $row['task_id']] = (int) $row['request_count'];
                }
            }
        } catch (\Throwable $e) {
            $this->logger->error('TaskWorkflowTimeline: board request indicators unavailable for project #' . $projectId);
        }

        return $data;
    }
}
