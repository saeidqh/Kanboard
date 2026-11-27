<?php

namespace Kanboard\Plugin\TaskForward\Model;

use Kanboard\Core\Base;

class TaskForwardChainModel extends Base
{
    const TABLE = 'plugin_task_forward_chain';

    public function add($taskId, $projectId, $fromUserId, $toUserId, $note = null)
    {
        return $this->db->table(self::TABLE)->persist(array(
            'task_id'      => (int) $taskId,
            'project_id'   => (int) $projectId,
            'from_user_id' => (int) $fromUserId,
            'to_user_id'   => (int) $toUserId,
            'note'         => $note,
            'forwarded_at' => time(),
        ));
    }

    public function getChainForTask($taskId)
    {
        return $this->db->table(self::TABLE)
            ->eq('task_id', (int) $taskId)
            ->asc('forwarded_at')
            ->asc('id')
            ->findAll();
    }

    /**
     * Last person who forwarded TO the current owner (direct manager for Accept).
     */
    public function getDirectForwarderTo($taskId, $ownerId)
    {
        return $this->db->table(self::TABLE)
            ->eq('task_id', (int) $taskId)
            ->eq('to_user_id', (int) $ownerId)
            ->desc('forwarded_at')
            ->desc('id')
            ->findOne();
    }

    /**
     * Who currently "holds" the task for timeline (last to_user, else owner).
     */
    public function getCurrentHolderInfo($taskId)
    {
        $last = $this->db->table(self::TABLE)
            ->eq('task_id', (int) $taskId)
            ->desc('forwarded_at')
            ->desc('id')
            ->findOne();

        return $last;
    }
}
