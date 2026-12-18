<?php

namespace Kanboard\Plugin\AccessGuard\Model;

use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Model\SubtaskModel;
use Kanboard\Model\SubtaskTimeTrackingModel;

/**
 * Restrict manual web timer actions to the actual assignee on the server.
 * Native automatic actions, status changes, API and scheduled jobs keep their
 * existing behavior. The core middleware still enforces the timer permission.
 */
class AssignedSubtaskTimeTrackingModel extends SubtaskTimeTrackingModel
{
    public function logStartTime($subtask_id, $user_id)
    {
        $this->checkManualTimerAssignee($subtask_id, $user_id, true);
        return parent::logStartTime($subtask_id, $user_id);
    }

    public function logEndTime($subtask_id, $user_id)
    {
        $this->checkManualTimerAssignee($subtask_id, $user_id, false);
        return parent::logEndTime($subtask_id, $user_id);
    }

    private function checkManualTimerAssignee($subtaskId, $userId, $starting)
    {
        if (! isset($this->container['router'])
            || $this->router->getPlugin() !== ''
            || strcasecmp($this->router->getController(), 'SubtaskStatusController') !== 0
            || strcasecmp($this->router->getAction(), 'timer') !== 0) {
            return;
        }

        $currentUserId = (int) $this->userSession->getId();
        $subtask = $this->subtaskModel->getById((int) $subtaskId);

        if ($currentUserId <= 0 || $currentUserId !== (int) $userId
            || empty($subtask) || $currentUserId !== (int) $subtask['user_id']
            || ($starting && (int) $subtask['status'] === SubtaskModel::STATUS_DONE)) {
            throw new AccessForbiddenException(t('Only the assigned user can use this subtask timer.'));
        }
    }
}
