<?php

namespace Kanboard\Plugin\SubtaskCompletion\Controller;

use Kanboard\Controller\BaseController;
use Kanboard\Core\Controller\AccessForbiddenException;

class SubtaskCompletionController extends BaseController
{
    public function complete()
    {
        $this->changeCompletion(false);
    }

    public function reopen()
    {
        $this->changeCompletion(true);
    }

    private function changeCompletion($reopening)
    {
        if (! $this->request->isPost()) {
            throw new AccessForbiddenException();
        }
        $this->checkCSRFForm();

        // Native lookups also validate the relationship between project, task and subtask.
        $task = $this->getTask();
        $subtask = $this->getSubtask($task);

        $allowed = $reopening
            ? $this->helper->subtaskCompletion->canReopen($task, $subtask)
            : $this->helper->subtaskCompletion->canComplete($task, $subtask);
        if (! $allowed) {
            throw new AccessForbiddenException();
        }

        $saved = $reopening
            ? $this->subtaskCompletionModel->reopen($task, (int) $subtask['id'])
            : $this->subtaskCompletionModel->complete($task, (int) $subtask['id']);
        if ($saved) {
            $this->flash->success($reopening ? t('Subtask reopened.') : t('Subtask marked as done.'));
        } else {
            $this->flash->failure(t('Unable to update your sub-task.'));
        }

        $this->response->redirect($this->helper->url->to('TaskViewController', 'show', array(
            'project_id' => (int) $task['project_id'],
            'task_id' => (int) $task['id'],
        ), 'subtasks'));
    }
}
