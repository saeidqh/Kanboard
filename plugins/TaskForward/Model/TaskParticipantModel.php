<?php

namespace Kanboard\Plugin\TaskForward\Model;

use Kanboard\Core\Base;

class TaskParticipantModel extends Base
{
    const TABLE = 'plugin_task_participants';

    /**
     * Add participant (idempotent – unique task_id+user_id).
     */
    public function add($taskId, $projectId, $userId, $role = 'receiver', $addedAt = null)
    {
        $taskId = (int) $taskId;
        $projectId = (int) $projectId;
        $userId = (int) $userId;
        if ($taskId <= 0 || $userId <= 0) {
            return false;
        }

        $existing = $this->db->table(self::TABLE)
            ->eq('task_id', $taskId)
            ->eq('user_id', $userId)
            ->findOne();

        if ($existing) {
            // Keep strongest role priority: creator > forwarder > assignee > receiver
            $priority = array('creator' => 4, 'forwarder' => 3, 'assignee' => 2, 'virtual_assigner' => 3, 'receiver' => 1);
            $old = isset($priority[$existing['role']]) ? $priority[$existing['role']] : 0;
            $new = isset($priority[$role]) ? $priority[$role] : 0;
            if ($new > $old) {
                return $this->db->table(self::TABLE)
                    ->eq('id', $existing['id'])
                    ->update(array('role' => $role));
            }
            return true;
        }

        return $this->db->table(self::TABLE)->persist(array(
            'task_id'    => $taskId,
            'project_id' => $projectId,
            'user_id'    => $userId,
            'role'       => $role,
            'added_at'   => $addedAt !== null ? (int) $addedAt : time(),
        ));
    }

    public function getUserIdsForTask($taskId)
    {
        return $this->db->table(self::TABLE)
            ->eq('task_id', (int) $taskId)
            ->findAllByColumn('user_id');
    }

    public function getTaskIdsForUser($userId)
    {
        return $this->db->table(self::TABLE)
            ->eq('user_id', (int) $userId)
            ->findAllByColumn('task_id');
    }

    public function getAllForTask($taskId)
    {
        return $this->db->table(self::TABLE)
            ->eq('task_id', (int) $taskId)
            ->asc('added_at')
            ->findAll();
    }

    public function isParticipant($taskId, $userId)
    {
        return $this->db->table(self::TABLE)
            ->eq('task_id', (int) $taskId)
            ->eq('user_id', (int) $userId)
            ->exists();
    }
}
