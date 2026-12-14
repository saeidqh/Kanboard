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
        if (!$this->userSession->isAdmin() && (int) $task['owner_id'] !== $userId) {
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
        $this->writeMeta($task['id'], Plugin::META_PROGRESS, (string) $pct);
        $this->writeMeta($task['id'], Plugin::META_PROMPT, '0');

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
        $this->writeMeta($task['id'], Plugin::META_ACCEPT, (string) $pct);
        $this->writeMeta($task['id'], Plugin::META_ACCEPT_BY, (string) $userId);
        $u = $this->userModel->getById($userId);
        $accepterName = '';
        if ($u) {
            $accepterName = !empty($u['name']) ? $u['name'] : $u['username'];
            $this->writeMeta($task['id'], Plugin::META_ACCEPT_BY_NAME, (string) $accepterName);
        }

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
     * AJAX check — always needs_prompt = false (popup disabled).
     */
    public function check()
    {
        $task = $this->getTask();
        $payload = $this->buildProgressPayload($task['id']);
        $payload['ok'] = true;
        $payload['task_id'] = (int) $task['id'];
        $payload['project_id'] = (int) $task['project_id'];
        $payload['needs_prompt'] = false;
        $this->response->json($payload);
    }

    public function prompt()
    {
        // Popup disabled — redirect to task
        $task = $this->getTask();
        return $this->redirectTask($task);
    }

    /**
     * Direct manager = last user who forwarded TO current owner.
     * Fallback: creator if no forward chain. Admin always allowed.
     * Hierarchical parent role of owner also allowed.
     */
    protected function canAcceptProgress(array $task, $userId)
    {
        if ($this->userSession->isAdmin()) {
            return true;
        }
        if ($userId <= 0) {
            return false;
        }

        try {
            if (isset($this->taskForwardChainModel)) {
                $row = $this->taskForwardChainModel->getDirectForwarderTo($task['id'], (int) $task['owner_id']);
                if ($row && (int) $row['from_user_id'] === $userId) {
                    return true;
                }
            }
        } catch (\Exception $e) {
        }

        // If never forwarded: creator may accept (when not the owner)
        if ((int) $task['creator_id'] === $userId && (int) $task['owner_id'] !== $userId) {
            return true;
        }

        // Hierarchical: current user holds a parent role of the owner's role
        try {
            $helper = new \Kanboard\Plugin\HierarchicalRoles\Helper\HierarchicalRoleHelper($this->container);
            $roleUserModel = new \Kanboard\Plugin\HierarchicalRoles\Model\HierarchicalRoleUserModel($this->container);
            $roleModel = new \Kanboard\Plugin\HierarchicalRoles\Model\HierarchicalRoleModel($this->container);

            $ownerRoleId = $roleUserModel->getRoleIdForUser($task['project_id'], (int) $task['owner_id']);
            $myRoleId = $roleUserModel->getRoleIdForUser($task['project_id'], $userId);
            if ($ownerRoleId && $myRoleId) {
                $ownerRole = $roleModel->getById($ownerRoleId);
                $walk = $ownerRole;
                while ($walk && !empty($walk['parent_id'])) {
                    if ((int) $walk['parent_id'] === (int) $myRoleId) {
                        return true;
                    }
                    $walk = $roleModel->getById($walk['parent_id']);
                }
            }
        } catch (\Exception $e) {
        }

        return false;
    }

    protected function buildProgressPayload($taskId)
    {
        $manual = $this->taskMetadataModel->get($taskId, Plugin::META_PROGRESS, null);
        $accept = $this->taskMetadataModel->get($taskId, Plugin::META_ACCEPT, null);
        $acceptBy = $this->taskMetadataModel->get($taskId, Plugin::META_ACCEPT_BY, null);
        $acceptByName = $this->taskMetadataModel->get($taskId, Plugin::META_ACCEPT_BY_NAME, null);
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

    protected function writeMeta($taskId, $name, $value)
    {
        try {
            $this->taskMetadataModel->save($taskId, array($name => $value));
        } catch (\Exception $e) {
        }

        $read = $this->taskMetadataModel->get($taskId, $name, null);
        if ((string) $read === (string) $value) {
            return;
        }

        try {
            $this->db->table('task_has_metadata')
                ->eq('task_id', $taskId)
                ->eq('name', $name)
                ->remove();
            $this->db->table('task_has_metadata')->insert(array(
                'task_id' => $taskId,
                'name' => $name,
                'value' => $value,
            ));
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
