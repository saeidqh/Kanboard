<?php
namespace Kanboard\Plugin\TaskHold\Model;

use Kanboard\Core\Base;

class TaskHoldModel extends Base
{
    const TABLE = 'plugin_task_holds';

    public function create(array $data)
    {
        return $this->db->table(self::TABLE)->persist(array(
            'task_id'     => (int) $data['task_id'],
            'project_id'  => (int) $data['project_id'],
            'column_id'   => (int) (isset($data['column_id']) ? $data['column_id'] : 0),
            'user_id'     => (int) $data['user_id'],
            'title'       => trim($data['title']),
            'description' => isset($data['description']) ? trim($data['description']) : null,
            'created_at'  => time(),
            'released_at' => null,
            'is_active'   => 1,
        ));
    }

    public function getById($id)
    {
        return $this->db->table(self::TABLE)->eq('id', (int) $id)->findOne();
    }

    public function getByTask($taskId)
    {
        return $this->db->table(self::TABLE)
            ->eq('task_id', (int) $taskId)
            ->desc('created_at')
            ->findAll();
    }

    public function getActiveByTask($taskId)
    {
        return $this->db->table(self::TABLE)
            ->eq('task_id', (int) $taskId)
            ->eq('is_active', 1)
            ->desc('created_at')
            ->findOne();
    }

    public function releaseActiveByTask($taskId)
    {
        return $this->db->table(self::TABLE)
            ->eq('task_id', (int) $taskId)
            ->eq('is_active', 1)
            ->update(array(
                'is_active' => 0,
                'released_at' => time(),
            ));
    }

    public function getPendingTaskIdsForUser($userId)
    {
        $ids = array();
        try {
            $rows = $this->db->table('task_has_metadata')
                ->eq('name', 'hold_pending')
                ->eq('value', '1')
                ->findAll();
            foreach ($rows as $r) {
                if (!empty($r['task_id'])) {
                    $ids[] = (int) $r['task_id'];
                }
            }
        } catch (\Exception $e) {
            // fallback raw query
            try {
                $rq = $this->db->execute("SELECT task_id FROM task_has_metadata WHERE name = ? AND value = ?", array('hold_pending', '1'));
                if ($rq) {
                    foreach ($rq->fetchAll(\PDO::FETCH_ASSOC) as $r) {
                        $ids[] = (int) $r['task_id'];
                    }
                }
            } catch (\Exception $e2) {
            }
        }
        return array_values(array_unique($ids));
    }

    public function getReport($projectId = 0, $onlyActive = false, $fromTs = null, $toTs = null)
    {
        $q = $this->db->table(self::TABLE)
            ->columns(
                self::TABLE . '.*',
                'tasks.title AS task_title',
                'tasks.reference AS task_reference',
                'users.name AS user_name',
                'users.username AS username'
            )
            ->join('tasks', 'id', 'task_id')
            ->join('users', 'id', 'user_id')
            ->desc(self::TABLE . '.created_at');

        if ($projectId > 0) {
            $q->eq(self::TABLE . '.project_id', (int) $projectId);
        }
        if ($onlyActive) {
            $q->eq(self::TABLE . '.is_active', 1);
        }
        if ($fromTs) {
            $q->gte(self::TABLE . '.created_at', (int) $fromTs);
        }
        if ($toTs) {
            $q->lte(self::TABLE . '.created_at', (int) $toTs);
        }

        return $q->findAll();
    }
}
