<?php
namespace Kanboard\Plugin\TaskForward\Helper;

use Kanboard\Core\Base;
use Kanboard\Plugin\TaskForward\Model\TransferLogModel;
use Kanboard\Plugin\TaskForward\Model\TaskForwardChainModel;

class TransferHelper extends Base
{
    /**
     * Last active hop for a task.
     * Prefer plugin_transfer_log; fall back to plugin_task_forward_chain
     * minus number of return actions already logged.
     *
     * @return array|null keys: from_user_id, to_user_id, from_role_id?, source, id?
     */
    public function getLastActiveTaskHop($taskId)
    {
        $taskId = (int) $taskId;
        try {
            $log = new TransferLogModel($this->container);
            $hop = $log->getLastActiveHop('task', $taskId);
            if ($hop) {
                $hop['source'] = 'log';
                return $hop;
            }
        } catch (\Exception $e) {
        }

        try {
            $chainModel = new TaskForwardChainModel($this->container);
            $chain = $chainModel->getChainForTask($taskId);
            if (empty($chain)) {
                return null;
            }

            $returnCount = 0;
            try {
                $returnCount = (int) $this->db->table(TransferLogModel::TABLE)
                    ->eq('entity_type', 'task')
                    ->eq('entity_id', $taskId)
                    ->eq('action', 'return')
                    ->count();
            } catch (\Exception $e) {
                $returnCount = 0;
            }

            $activeLen = count($chain) - $returnCount;
            if ($activeLen <= 0) {
                return null;
            }
            $row = $chain[$activeLen - 1];
            return array(
                'id' => isset($row['id']) ? (int) $row['id'] : null,
                'from_user_id' => (int) $row['from_user_id'],
                'to_user_id' => (int) $row['to_user_id'],
                'from_role_id' => null,
                'to_role_id' => null,
                'action' => 'forward',
                'source' => 'chain',
            );
        } catch (\Exception $e) {
            return null;
        }
    }

    public function isAdminOrVirtual($userId = null)
    {
        $userId = $userId !== null ? (int) $userId : (int) $this->userSession->getId();
        if ($this->userSession->isAdmin()) {
            return true;
        }
        try {
            if (isset($this->helper->hierarchicalRoleHelper)
                && method_exists($this->helper->hierarchicalRoleHelper, 'userHasVirtualRole')
                && $this->helper->hierarchicalRoleHelper->userHasVirtualRole($userId)) {
                return true;
            }
        } catch (\Exception $e) {
        }
        // Direct DB fallback for virtual
        try {
            $rows = $this->db->table('plugin_hierarchical_role_users')
                ->eq('user_id', $userId)
                ->findAll();
            foreach ($rows as $r) {
                $role = $this->db->table('plugin_hierarchical_roles')->eq('id', (int) $r['role_id'])->findOne();
                if ($role && !empty($role['is_virtual'])) {
                    return true;
                }
            }
        } catch (\Exception $e) {
        }
        return false;
    }

    public function canReturnTask(array $task, $userId = null)
    {
        $userId = $userId !== null ? (int) $userId : (int) $this->userSession->getId();
        $hop = $this->getLastActiveTaskHop((int) $task['id']);
        if (!$hop || empty($hop['from_user_id'])) {
            return false;
        }
        if ($this->isAdminOrVirtual($userId)) {
            return true;
        }
        return (int) $hop['from_user_id'] === $userId;
    }
}
