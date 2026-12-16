<?php

namespace Kanboard\Plugin\ManualProgress\Controller;

use Kanboard\Controller\BaseController;
use Kanboard\Plugin\ManualProgress\Plugin;

class ManualProgressController extends BaseController
{
    /**
     * Save self-reported (manual) progress — current owner / expert.
     */
    public function save()
    {
        $task = $this->getTask();
        $values = $this->request->getValues();
        $pct = isset($values['manual_progress']) ? (int) $values['manual_progress'] : $this->request->getIntegerParam('manual_progress', -1);
        $userId = (int) $this->userSession->getId();

        // Only current owner (assignee) or admin may set self-reported progress
        if (!$this->helper->progressPermission->canSelf($task, $userId)) {
            if ($this->request->isAjax()) {
                $this->response->json(array('ok' => false, 'message' => 'Not allowed'), 403);
                return;
            }
            $this->flash->failure(t('Only the current assignee can set self-reported progress.'));
            return $this->redirectTask($task);
        }

        if ($pct < 0 || $pct > 100) {
            if ($this->request->isAjax()) {
                $this->response->json(array('ok' => false, 'message' => 'Progress must be between 0 and 100'), 400);
                return;
            }
            $this->flash->failure(t('Progress must be between 0 and 100'));
            return $this->redirectTask($task);
        }

        $pct = max(0, min(100, $pct));
        if (!$this->storeProgress($task, 'self', $pct, $userId)) return $this->saveFailure($task);

        $this->logActivity($task, 'manual_progress', $pct);

        if ($this->request->isAjax()) {
            $payload = $this->buildProgressPayload($task['id']);
            $payload['ok'] = true;
            $payload['task_id'] = (int) $task['id'];
            $payload['manual_progress'] = $pct;
            $this->response->json($payload);
            return;
        }

        $this->flash->success(t('Self-reported progress updated'));
        return $this->redirectTask($task);
    }

    /**
     * Save Accept progress — only direct manager (last forwarder to current owner) or admin.
     * Also stores accept_by = current user id.
     */
    public function saveAccept()
    {
        $task = $this->getTask();
        $userId = (int) $this->userSession->getId();
        $values = $this->request->getValues();
        $pct = isset($values['accept_progress']) ? (int) $values['accept_progress'] : $this->request->getIntegerParam('accept_progress', -1);

        if (!$this->canAcceptProgress($task, $userId)) {
            if ($this->request->isAjax()) {
                $this->response->json(array('ok' => false, 'message' => 'Not allowed'), 403);
                return;
            }
            $this->flash->failure(t('Only the direct manager can set Accept progress.'));
            return $this->redirectTask($task);
        }

        if ($pct < 0 || $pct > 100) {
            if ($this->request->isAjax()) {
                $this->response->json(array('ok' => false, 'message' => 'Progress must be between 0 and 100'), 400);
                return;
            }
            $this->flash->failure(t('Progress must be between 0 and 100'));
            return $this->redirectTask($task);
        }

        $pct = max(0, min(100, $pct));
        if (!$this->storeProgress($task, 'accept', $pct, $userId)) return $this->saveFailure($task);

        $this->logActivity($task, 'accept_progress', $pct);

        if ($this->request->isAjax()) {
            $payload = $this->buildProgressPayload($task['id']);
            $payload['ok'] = true;
            $payload['task_id'] = (int) $task['id'];
            $payload['accept_progress'] = $pct;
            $this->response->json($payload);
            return;
        }

        $this->flash->success(t('Accept progress updated'));
        return $this->redirectTask($task);
    }

    /**
     * AJAX progress status.
     */
    public function check()
    {
        $task = $this->getTask();
        $payload = $this->buildProgressPayload($task['id']);
        $payload['ok'] = true;
        $payload['task_id'] = (int) $task['id'];
        $payload['project_id'] = (int) $task['project_id'];
        $this->response->json($payload);
    }


    protected function canAcceptProgress(array $task, $userId)
    {
        return $this->helper->progressPermission->canAccept($task, $userId);
    }

    protected function storeProgress(array $task, $type, $pct, $uid)
    {
        $model = new \Kanboard\Plugin\ManualProgress\Model\ProgressHistoryModel($this->container);
        return $model->saveProgress($task, $type, $pct, $uid);
    }

    protected function saveFailure(array $task)
    {
        if ($this->request->isAjax()) {
            $this->response->json(array('ok'=>false,'message'=>'Progress could not be saved'), 500);
            return;
        }
        $this->flash->failure(t('Progress could not be saved'));
        return $this->redirectTask($task);
    }

    protected function buildProgressPayload($taskId)
    {
        $manual = Plugin::readMetadata($this->taskMetadataModel, $taskId, Plugin::META_PROGRESS);
        $accept = Plugin::readMetadata($this->taskMetadataModel, $taskId, Plugin::META_ACCEPT);
        $acceptBy = Plugin::readMetadata($this->taskMetadataModel, $taskId, Plugin::META_ACCEPT_BY);
        $acceptByName = Plugin::readMetadata($this->taskMetadataModel, $taskId, Plugin::META_ACCEPT_BY_NAME);
        $display = Plugin::displayProgress($this->taskMetadataModel, $taskId);

        $accepterName = '';
        if ($acceptByName !== null && $acceptByName !== '') {
            $accepterName = (string) $acceptByName;
        } elseif ($acceptBy !== null && $acceptBy !== '' && (int) $acceptBy > 0) {
            $u = $this->userModel->getById((int) $acceptBy);
            if ($u) {
                $accepterName = !empty($u['name']) ? $u['name'] : $u['username'];
            }
        }

        return array(
            'manual_progress'  => ($manual === null || $manual === '') ? null : (int) $manual,
            'accept_progress'  => ($accept === null || $accept === '') ? null : (int) $accept,
            'accept_by'        => ($acceptBy === null || $acceptBy === '') ? null : (int) $acceptBy,
            'accepter_name'    => $accepterName,
            'display_progress' => $display,
            'progress'         => $display,
        );
    }

    protected function logActivity(array $task, $type, $pct)
    {
        try {
            $this->projectActivityModel->createEvent(
                (int) $task['project_id'],
                (int) $task['id'],
                (int) $this->userSession->getId(),
                \Kanboard\Model\TaskModel::EVENT_UPDATE,
                array(
                    'task' => $this->taskFinderModel->getById($task['id']),
                    'changes' => array($type => $pct . '%'),
                )
            );
        } catch (\Exception $e) {
        }
    }

    protected function redirectTask(array $task)
    {
        $this->response->redirect($this->helper->url->to('TaskViewController', 'show', array(
            'task_id' => $task['id'],
            'project_id' => $task['project_id'],
        )));
    }
}
