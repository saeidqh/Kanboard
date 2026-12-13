<?php

namespace Kanboard\Plugin\TaskForward\Controller;

use Kanboard\Controller\BaseController;
use Kanboard\Model\TaskModel;

/**
 * Forward a task down the organizational hierarchy (or unrestricted if role is_virtual=1).
 */
class TaskForwardController extends BaseController
{
    public function show()
    {
        $projectIdEarly = $this->request->getIntegerParam('project_id');
        if ($projectIdEarly && !$this->assertCanForward($projectIdEarly)) {
            return;
        }

        $task = $this->getTask();
        $userId = (int) $this->userSession->getId();

        if (!$this->canForward($task, $userId)) {
            $this->flash->failure(t('You cannot forward this task.'));
            $this->response->redirect($this->helper->url->to('TaskViewController', 'show', array(
                'task_id' => $task['id'],
                'project_id' => $task['project_id'],
            )));
            return;
        }

        $targets = $this->getForwardTargets((int) $task['project_id'], $userId);

        // Exclude current owner and self
        unset($targets[$userId]);
        if (!empty($task['owner_id'])) {
            unset($targets[(int) $task['owner_id']]);
        }

        // Role targets from HierarchicalRoles v4
        // NOTE: isset($this->helper->xxx) is unreliable for Kanboard magic helpers
        $roleTargets = array();
        $hrAvailable = class_exists('\\Kanboard\\Plugin\\HierarchicalRoles\\Helper\\HierarchicalRoleHelper');
        try {
            $hrHelper = $this->helper->hierarchicalRoleHelper;
            if ($hrHelper) {
                $hrAvailable = true;
                // TASK forward = TOP-DOWN (getAssignableRoleTargets). Never getRequestableRoleTargets.
                $roleTargets = $hrHelper->getAssignableRoleTargets($userId, (int) $task['project_id']);
                if (empty($roleTargets)) {
                    $roleTargets = $hrHelper->getAssignableRoleTargets($userId, null);
                }
            }
        } catch (Exception $e) {
            // keep hrAvailable true if class exists so UI still shows role fields
            if (function_exists('error_log')) {
                error_log('TaskForward HR helper: ' . $e->getMessage());
            }
        }

        $this->response->html($this->template->render('TaskForward:task/forward_form', array(
            'task'         => $task,
            'targets'      => $targets,
            'role_targets' => $roleTargets,
            'hr_available' => $hrAvailable,
            'title'        => t('Forward task'),
        )));
    }

    public function save()
    {
        $projectIdEarly = $this->request->getIntegerParam('project_id');
        if ($projectIdEarly && !$this->assertCanForward($projectIdEarly)) {
            return;
        }

        $task = $this->getTask();
        $userId = (int) $this->userSession->getId();
        $values = $this->request->getValues();

        if (!$this->canForward($task, $userId)) {
            $this->flash->failure(t('You cannot forward this task.'));
            return $this->redirectToTask($task);
        }

        $toUserId = isset($values['to_user_id']) ? (int) $values['to_user_id'] : 0;
        $ownerRoleId = isset($values['owner_role_id']) ? (int) $values['owner_role_id'] : 0;
        $note = isset($values['note']) ? trim($values['note']) : '';

        // Allow to_user_id = 0 when assigning to a vacant role
        if ($toUserId <= 0 && $ownerRoleId <= 0) {
            $this->flash->failure(t('Please select a role or a recipient.'));
            return $this->redirectToTask($task);
        }

        // Validate against role targets when HierarchicalRoles v4 is present
        $roleOk = false;
        if ($ownerRoleId > 0 && class_exists('\\Kanboard\\Plugin\\HierarchicalRoles\\Helper\\HierarchicalRoleHelper')) {
            try {
                $roleTargets = $this->helper->hierarchicalRoleHelper->getAssignableRoleTargets();
                foreach ($roleTargets as $t) {
                    if ((int)$t['role_id'] === $ownerRoleId) {
                        $roleOk = true;
                        // if user selected, must be in that role (or role vacant)
                        if ($toUserId > 0 && !empty($t['users']) && !isset($t['users'][$toUserId])) {
                            $roleOk = false;
                        }
                        break;
                    }
                }
            } catch (\Exception $e) {
                $roleOk = false;
            }
        }

        if (!$roleOk) {
            // fallback to classic user-target check
            $targets = $this->getForwardTargets((int) $task['project_id'], $userId);
            if ($toUserId > 0 && !isset($targets[$toUserId])) {
                $this->flash->failure(t('Selected user is not allowed by organizational structure.'));
                return $this->redirectToTask($task);
            }
            if ($toUserId <= 0) {
                $this->flash->failure(t('Please select a recipient.'));
                return $this->redirectToTask($task);
            }
        }

        $projectId = (int) $task['project_id'];
        $now = time();

        // 1) Chain record
        try { $this->transferLogModel->log('task', (int)$task['id'], 'forward', $userId, $toUserId, null, $ownerRoleId ?: null, $note); } catch (\Exception $e) {}
        $this->taskForwardChainModel->add($task['id'], $projectId, $userId, $toUserId, $note !== '' ? $note : null);

        // 2) Participants
        $this->taskParticipantModel->add($task['id'], $projectId, $userId, 'forwarder', $now);
        $this->taskParticipantModel->add($task['id'], $projectId, $toUserId, 'receiver', $now);
        if (!empty($task['creator_id'])) {
            $this->taskParticipantModel->add($task['id'], $projectId, (int) $task['creator_id'], 'creator', $now);
        }

        // 3) Change owner (user and/or role)
        $update = array(
            'id'       => (int) $task['id'],
            'owner_id' => $toUserId > 0 ? $toUserId : 0,
        );
        // owner_role_id column (added by HierarchicalRoles v4 migration)
        try {
            $update['owner_role_id'] = $ownerRoleId > 0 ? $ownerRoleId : null;
        } catch (\Exception $e) {
        }
        $this->taskModificationModel->update($update);

        // 4) Activity stream (native)
        $fromUser = $this->userModel->getById($userId);
        $toUser = $this->userModel->getById($toUserId);
        $fromName = $fromUser ? ($fromUser['name'] ?: $fromUser['username']) : ('#' . $userId);
        $toName = $toUser ? ($toUser['name'] ?: $toUser['username']) : ('#' . $toUserId);

        $this->projectActivityModel->createEvent(
            $projectId,
            (int) $task['id'],
            $userId,
            TaskModel::EVENT_UPDATE,
            array(
                'task' => $this->taskFinderModel->getById($task['id']),
                'changes' => array(
                    'forward' => sprintf('%s → %s', $fromName, $toName),
                    'note'    => $note,
                ),
            )
        );

        $this->flash->success(t('Task forwarded successfully.'));
        return $this->redirectToTask($task);
    }

    /**
     * JSON / HTML chain for sidebar
     */
    public function chain()
    {
        $task = $this->getTask();
        $chain = $this->taskForwardChainModel->getChainForTask($task['id']);
        $rows = array();

        foreach ($chain as $row) {
            $from = $this->userModel->getById($row['from_user_id']);
            $to = $this->userModel->getById($row['to_user_id']);
            $rows[] = array(
                'from' => $from ? ($from['name'] ?: $from['username']) : ('#' . $row['from_user_id']),
                'to'   => $to ? ($to['name'] ?: $to['username']) : ('#' . $row['to_user_id']),
                'at'   => (int) $row['forwarded_at'],
                'note' => $row['note'],
                'elapsed' => $this->formatElapsed(time() - (int) $row['forwarded_at']),
            );
        }

        if ($this->request->isAjax()) {
            $this->response->json(array('ok' => true, 'chain' => $rows));
            return;
        }

        $this->response->html($this->template->render('TaskForward:task/chain_list', array(
            'task'  => $task,
            'chain' => $rows,
            'title' => t('Forward history'),
        )));
    }

    /**
     * Can forward if:
     * - app admin, OR
     * - current owner (or creator if unassigned) AND role has can_forward=1 (or is_virtual=1)
     * Roles without can_forward never see/use the button (except admin).
     */
    /**
     * Who may use Forward on this task?
     * Only Action Permission "Task / Forward" (or Admin).
     * No holder/owner requirement — same as other task module actions.
     */
    protected function canForward(array $task, $userId)
    {
        if ($userId <= 0) {
            return false;
        }
        try {
            $helper = $this->helper->hierarchicalRoleHelper;
            if (method_exists($helper, 'canForwardTask') && $helper->canForwardTask((int) $task['project_id'])) {
                return true;
            }
        } catch (\Exception $e) {
            // fall through
        }
        // Fallback: instantiate helper directly
        try {
            $helper = new \Kanboard\Plugin\HierarchicalRoles\Helper\HierarchicalRoleHelper($this->container);
            if (method_exists($helper, 'canForwardTask') && $helper->canForwardTask((int) $task['project_id'])) {
                return true;
            }
        } catch (\Exception $e) {
        }
        if ($this->userSession->isAdmin()) {
            return true;
        }
        return false;
    }

    /**
     * List of users the current user may forward to.
     * Virtual role → all project assignable users.
     * Otherwise → descendants of current role only.
     */
    protected function getForwardTargets($projectId, $userId)
    {
        // Prefer HierarchicalRoles helper if available
        if (isset($this->helper) && method_exists($this->helper, 'hierarchicalRoleHelper')) {
            // registered as hierarchicalRoleHelper
        }

        try {
            $helper = new \Kanboard\Plugin\HierarchicalRoles\Helper\HierarchicalRoleHelper($this->container);
            if (method_exists($helper, 'isVirtualUser') && $helper->isVirtualUser($projectId, $userId)) {
                // unrestricted
                return $this->projectUserRoleModel->getAssignableUsers($projectId);
            }
            $filtered = $helper->getAssignableUsersForCurrentUser($projectId);
            if ($filtered === null) {
                return $this->projectUserRoleModel->getAssignableUsers($projectId);
            }
            return $filtered;
        } catch (\Exception $e) {
            return $this->projectUserRoleModel->getAssignableUsers($projectId);
        }
    }

    protected function formatElapsed($seconds)
    {
        if ($seconds < 60) {
            return $seconds . 's';
        }
        if ($seconds < 3600) {
            return (int) floor($seconds / 60) . 'm';
        }
        if ($seconds < 86400) {
            return (int) floor($seconds / 3600) . 'h';
        }
        return (int) floor($seconds / 86400) . 'd';
    }

    protected function redirectToTask(array $task)
    {
        $this->response->redirect($this->helper->url->to('TaskViewController', 'show', array(
            'task_id'    => $task['id'],
            'project_id' => $task['project_id'],
        )));
    }

    protected function assertCanForward($projectId)
    {
        try {
            if ($this->helper->hierarchicalRoleHelper->canForwardTask($projectId)) {
                return true;
            }
        } catch (Exception $e) {
            if ($this->userSession->isAdmin()) {
                return true;
            }
        }
        $this->flash->failure(t('You are not allowed to forward tasks.'));
        $this->response->redirect($this->helper->url->to('BoardViewController', 'show', array('project_id' => $projectId)));
        return false;
    }


    /**
     * Who may return the last hop:
     * - last sender (from_user_id of last active assign/forward)
     * - admin or hierarchical virtual role: any hop until creator holds
     */

    public function canReturnTransfer(array $task, $userId)
    {
        return $this->helper->transferHelper->canReturnTask($task, $userId);
    }

    
    public function returnTransfer()
    {
        $task = $this->getTask();
        $userId = (int) $this->userSession->getId();

        if (!$this->canReturnTransfer($task, $userId)) {
            $this->flash->failure(t('You cannot return this transfer.'));
            return $this->redirectToTask($task);
        }

        // GET → confirmation page (always asks)
        if (!$this->request->isPost()) {
            return $this->response->html($this->template->render('TaskForward:task/return_confirm', array(
                'task' => $task,
                'title' => t('Confirm return'),
            )));
        }

        $values = $this->request->getValues();
        $note = !empty($values['note']) ? trim($values['note']) : '';

        $hop = $this->helper->transferHelper->getLastActiveTaskHop((int) $task['id']);
        if (!$hop || empty($hop['from_user_id'])) {
            $this->flash->failure(t('Nothing to return.'));
            return $this->redirectToTask($task);
        }

        $prevUserId = (int) $hop['from_user_id'];
        $prevRoleId = !empty($hop['from_role_id']) ? (int) $hop['from_role_id'] : null;
        $toUserId = !empty($hop['to_user_id']) ? (int) $hop['to_user_id'] : 0;

        try {
            $log = $this->transferLogModel;
            if (!empty($hop['source']) && $hop['source'] === 'log' && !empty($hop['id'])) {
                $log->markUndone((int) $hop['id'], $userId);
            }
            $log->log('task', (int) $task['id'], 'return', $toUserId, $prevUserId, null, $prevRoleId, $note !== '' ? $note : 'Returned to previous holder');
        } catch (\Exception $e) {
        }

        $update = array(
            'id' => (int) $task['id'],
            'owner_id' => $prevUserId,
        );
        if ($prevRoleId) {
            $update['owner_role_id'] = $prevRoleId;
        }
        $this->taskModificationModel->update($update);

        // Timeline / activity stream
        $actor = $this->userModel->getById($userId);
        $fromU = $toUserId ? $this->userModel->getById($toUserId) : null;
        $toU = $this->userModel->getById($prevUserId);
        $actorName = $actor ? ($actor['name'] ?: $actor['username']) : ('#' . $userId);
        $fromName = $fromU ? ($fromU['name'] ?: $fromU['username']) : ($toUserId ? ('#' . $toUserId) : '—');
        $toName = $toU ? ($toU['name'] ?: $toU['username']) : ('#' . $prevUserId);

        try {
            $this->projectActivityModel->createEvent(
                (int) $task['project_id'],
                (int) $task['id'],
                $userId,
                \Kanboard\Model\TaskModel::EVENT_UPDATE,
                array(
                    'task' => $this->taskFinderModel->getById($task['id']),
                    'changes' => array(
                        'return' => sprintf('%s returned transfer: %s → %s', $actorName, $fromName, $toName),
                        'return_by' => $actorName,
                        'return_from' => $fromName,
                        'return_to' => $toName,
                        'note' => $note,
                    ),
                )
            );
        } catch (\Exception $e) {
        }

        $this->flash->success(t('Transfer returned. You can assign or forward again.'));
        return $this->redirectToTask($task);
    }



}
