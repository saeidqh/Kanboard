<?php

namespace Kanboard\Plugin\SubtaskCompletion\Helper;

use Kanboard\Core\Base;
use Kanboard\Model\TaskModel;

class CompletionHelper extends Base
{
    public function isAssignee(array $task, array $subtask)
    {
        $uid = (int) $this->userSession->getId();
        return $this->userSession->isLogged() && $uid > 0
            && isset($subtask['user_id'], $subtask['task_id'], $task['id'])
            && (int) $subtask['user_id'] === $uid
            && (int) $subtask['task_id'] === (int) $task['id'];
    }

    public function canViewTask(array $task)
    {
        if (empty($task['project_id']) || ! $this->userSession->isLogged()) {
            return false;
        }
        // Public token views are read-only, even if a logged-in visitor opens one.
        if (strcasecmp((string) $this->router->getAction(), 'readonly') === 0) {
            return false;
        }
        return $this->helper->user->hasProjectAccess('TaskViewController', 'show', (int) $task['project_id']);
    }

    public function canComplete(array $task, array $subtask)
    {
        return $this->canChangeCompletion($task, $subtask, 'complete');
    }

    public function canReopen(array $task, array $subtask)
    {
        return $this->canChangeCompletion($task, $subtask, 'reopen');
    }

    private function canChangeCompletion(array $task, array $subtask, $action)
    {
        return $this->isAssignee($task, $subtask)
            && isset($task['is_active']) && (int) $task['is_active'] === TaskModel::STATUS_OPEN
            && $this->canViewTask($task)
            && $this->helper->user->hasProjectAccess('SubtaskStatusController', 'change', (int) $task['project_id'])
            && $this->helper->user->hasProjectAccess('SubtaskCompletionController', $action, (int) $task['project_id']);
    }

    public function canTrack(array $task, array $subtask)
    {
        return $this->isAssignee($task, $subtask)
            && $this->canViewTask($task)
            && $this->helper->user->hasProjectAccess('SubtaskStatusController', 'timer', (int) $task['project_id']);
    }
}
