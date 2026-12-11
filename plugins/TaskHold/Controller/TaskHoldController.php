<?php
namespace Kanboard\Plugin\TaskHold\Controller;

use Kanboard\Controller\BaseController;
use Kanboard\Plugin\TaskHold\Plugin as TaskHoldPlugin;

class TaskHoldController extends BaseController
{
    public function form()
    {
        $task = $this->getTask();
        $this->response->html($this->template->render('TaskHold:hold/form', array(
            'task' => $task,
            'values' => array('title' => '', 'description' => ''),
            'errors' => array(),
        )));
    }

    public function save()
    {
        $task = $this->getTask();
        $values = $this->request->getValues();
        $title = isset($values['title']) ? trim($values['title']) : '';
        $description = isset($values['description']) ? trim($values['description']) : '';

        $errors = array();
        if ($title === '') {
            $errors['title'] = array(t('Title is required'));
        }

        if (!empty($errors)) {
            $this->response->html($this->template->render('TaskHold:hold/form', array(
                'task' => $task,
                'values' => array('title' => $title, 'description' => $description),
                'errors' => $errors,
            )));
            return;
        }

        // Release previous active hold on same task (history kept)
        $this->taskHoldModel->releaseActiveByTask((int) $task['id']);

        $holdId = $this->taskHoldModel->create(array(
            'task_id' => (int) $task['id'],
            'project_id' => (int) $task['project_id'],
            'column_id' => (int) $task['column_id'],
            'user_id' => (int) $this->userSession->getId(),
            'title' => $title,
            'description' => $description,
        ));

        $this->taskMetadataModel->remove((int) $task['id'], 'hold_pending');
        $this->taskMetadataModel->remove((int) $task['id'], 'hold_pending_from_column');

        if ($this->request->isAjax()) {
            $this->response->json(array('ok' => true, 'hold_id' => $holdId));
            return;
        }

        $this->flash->success(t('Hold reason saved.'));
        $this->response->redirect($this->helper->url->to('TaskViewController', 'show', array(
            'task_id' => $task['id'],
            'project_id' => $task['project_id'],
        )));
    }

    /**
     * Cancel hold form: move task back to previous column.
     */
    public function cancel()
    {
        $task = $this->getTask();
        $taskId = (int) $task['id'];
        $from = $this->taskMetadataModel->get($taskId, 'hold_pending_from_column', '');
        $fromColumnId = (int) $from;

        $this->taskMetadataModel->remove($taskId, 'hold_pending');
        $this->taskMetadataModel->remove($taskId, 'hold_pending_from_column');

        if ($fromColumnId > 0 && $fromColumnId !== (int) $task['column_id']) {
            $this->taskPositionModel->movePosition(
                $task['project_id'],
                $taskId,
                $fromColumnId,
                $task['position'],
                $task['swimlane_id'],
                false
            );
        }

        if ($this->request->isAjax()) {
            $this->response->json(array('ok' => true, 'reverted' => $fromColumnId > 0));
            return;
        }

        $this->flash->success(t('Hold cancelled. Task moved back.'));
        $this->response->redirect($this->helper->url->to('BoardViewController', 'show', array(
            'project_id' => $task['project_id'],
        )));
    }

    public function show()
    {
        $holdId = $this->request->getIntegerParam('hold_id');
        $hold = $this->taskHoldModel->getById($holdId);
        if (!$hold) {
            $this->response->status(404);
            return;
        }
        $task = $this->taskFinderModel->getById($hold['task_id']);
        $user = $this->userModel->getById($hold['user_id']);

        $this->response->html($this->helper->layout->app('TaskHold:hold/show', array(
            'title' => t('Hold reason'),
            'hold' => $hold,
            'task' => $task,
            'user' => $user,
        )));
    }

    public function report()
    {
        $projectId = $this->request->getIntegerParam('project_id', 0);
        $values = $this->request->getValues();
        if (!empty($values['project_id'])) {
            $projectId = (int) $values['project_id'];
        }
        $onlyActive = false;
        if (isset($values['only_active']) && $values['only_active']) {
            $onlyActive = true;
        } elseif ($this->request->getStringParam('only_active') === '1') {
            $onlyActive = true;
        }

        $from = isset($values['from_date']) ? $values['from_date'] : $this->request->getStringParam('from_date', '');
        $to = isset($values['to_date']) ? $values['to_date'] : $this->request->getStringParam('to_date', '');
        $fromTs = $this->parseDate($from, false);
        $toTs = $this->parseDate($to, true);

        $rows = $this->taskHoldModel->getReport($projectId, $onlyActive, $fromTs, $toTs);

        $projects = array();
        try {
            if ($this->userSession->isAdmin()) {
                $projects = $this->projectModel->getAllByStatus(\Kanboard\Model\ProjectModel::ACTIVE);
            } elseif (method_exists($this->projectModel, 'getAllByUser')) {
                $projects = $this->projectModel->getAllByUser($this->userSession->getId());
            }
        } catch (\Exception $e) {
            $projects = array();
        }

        $this->response->html($this->helper->layout->app('TaskHold:report/index', array(
            'title' => t('Hold report'),
            'rows' => $rows,
            'projects' => $projects,
            'filters' => array(
                'project_id' => $projectId,
                'only_active' => $onlyActive ? 1 : 0,
                'from_date' => $from,
                'to_date' => $to,
            ),
        )));
    }


    /**
     * JSON: tasks waiting for hold reason (for AJAX board after drag).
     */
    public function pending()
    {
        if (!$this->userSession->isLogged()) {
            $this->response->json(array('pending' => array()), 403);
            return;
        }
        $list = array();
        try {
            $ids = $this->taskHoldModel->getPendingTaskIdsForUser($this->userSession->getId());
            foreach ($ids as $tid) {
                $task = $this->taskFinderModel->getById($tid);
                if (!$task) {
                    continue;
                }
                $list[] = array(
                    'id' => (int) $task['id'],
                    'project_id' => (int) $task['project_id'],
                    'title' => $task['title'],
                    'form_url' => $this->helper->url->to(
                        'TaskHoldController',
                        'form',
                        array('plugin' => 'TaskHold', 'task_id' => $task['id'], 'project_id' => $task['project_id'])
                    ),
                    'cancel_url' => $this->helper->url->to(
                        'TaskHoldController',
                        'cancel',
                        array('plugin' => 'TaskHold', 'task_id' => $task['id'], 'project_id' => $task['project_id'])
                    ),
                );
            }
        } catch (\Exception $e) {
            $list = array();
        }
        $this->response->json(array('pending' => $list));
    }

    protected function parseDate($value, $endOfDay = false)
    {
        $value = trim(str_replace('.', '/', (string) $value));
        if ($value === '') {
            return null;
        }
        if (preg_match('/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})/', $value, $m)) {
            return mktime($endOfDay ? 23 : 0, $endOfDay ? 59 : 0, $endOfDay ? 59 : 0, (int)$m[2], (int)$m[3], (int)$m[1]) ?: null;
        }
        $ts = strtotime($value);
        return $ts ?: null;
    }
}
