<?php

namespace Kanboard\Plugin\SubtaskCompletion\Model;

use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Model\SubtaskModel;
use Kanboard\Model\SubtaskTimeTrackingModel;
use Kanboard\Model\TaskModel;

class AssignedTimeTrackingModel extends SubtaskTimeTrackingModel
{
    public function logStartTime($subtask_id, $user_id)
    {
        $this->assertManualTimerAccess($subtask_id, $user_id, true);
        return parent::logStartTime($subtask_id, $user_id);
    }

    public function logEndTime($subtask_id, $user_id)
    {
        $this->assertManualTimerAccess($subtask_id, $user_id, false);
        return parent::logEndTime($subtask_id, $user_id);
    }

    private function assertManualTimerAccess($subtaskId, $userId, $starting)
    {
        // Preserve existing API, automatic actions, status transitions, and job logic.
        if (! isset($this->container['router'])
            || $this->router->getPlugin() !== ''
            || strcasecmp((string) $this->router->getController(), 'SubtaskStatusController') !== 0
            || strcasecmp((string) $this->router->getAction(), 'timer') !== 0) {
            return;
        }

        $uid = (int) $this->userSession->getId();
        $subtask = $this->subtaskModel->getById((int) $subtaskId);
        $task = $subtask ? $this->taskFinderModel->getById((int) $subtask['task_id']) : array();
        if ($uid <= 0 || $uid !== (int) $userId || empty($task) || empty($subtask)
            || ! $this->helper->subtaskCompletion->canTrack($task, $subtask)
            || ($starting && ((int) $subtask['status'] === SubtaskModel::STATUS_DONE
                || (int) $task['is_active'] !== TaskModel::STATUS_OPEN))) {
            throw new AccessForbiddenException();
        }
    }
}
