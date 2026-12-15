<?php

namespace Kanboard\Plugin\RequestPlugin\Controller;

use Kanboard\Controller\BaseController;
use Kanboard\Plugin\RequestPlugin\Model\RequestModel;

class RequestController extends BaseController
{
    public function index()
    {
        $this->response->redirect($this->helper->url->to('RequestController', 'inbox', array('plugin' => 'RequestPlugin')));
    }

    public function inbox()
    {
        $userId = $this->userSession->getId();
        $ctx = array('mode' => 'all');
        try {
            $ctx = $this->helper->hierarchicalRoleHelper->getActiveContext();
        } catch (\Exception $e) {
            $ctx = array('mode' => 'all');
        }
        $inbox = $this->requestModel->enrichList($this->requestModel->getInboxForContext($userId, $ctx));
        $sent = $this->requestModel->enrichList($this->requestModel->getSentForContext($userId, $ctx));

        $filtersInbox = array(
            'q' => $this->request->getStringParam('iq', ''),
            'type' => $this->request->getStringParam('itype', ''),
            'status' => $this->request->getStringParam('istatus', ''),
            'priority' => $this->request->getStringParam('ipriority', ''),
        );
        $filtersSent = array(
            'q' => $this->request->getStringParam('sq', ''),
            'type' => $this->request->getStringParam('stype', ''),
            'status' => $this->request->getStringParam('sstatus', ''),
            'priority' => $this->request->getStringParam('spriority', ''),
        );

        $inbox = $this->requestModel->filterRequests($inbox, $filtersInbox);
        $sent = $this->requestModel->filterRequests($sent, $filtersSent);

        // Mark which sent items were forwarded by me
        foreach ($sent as &$row) {
            $row['i_forwarded'] = $this->requestModel->userHasForwarded($row['id'], $userId);
            $row['i_created'] = ((int) $row['requester_id'] === (int) $userId);
        }
        unset($row);

        $types = array();
        try {
            $types = $this->requestTypeModel->getActiveTypes();
        } catch (\Exception $e) {
        }

        $this->response->html($this->helper->layout->app('RequestPlugin:request/list', array(
            'title' => t('Requests'),
            'tab' => 'inbox',
            'inbox' => $inbox,
            'sent' => $sent,
            'requests' => $inbox,
            'types' => $types,
            'statuses' => \Kanboard\Plugin\RequestPlugin\Model\RequestModel::getStatuses(),
            'priorities' => \Kanboard\Plugin\RequestPlugin\Model\RequestModel::getPriorities(),
            'filters_inbox' => $filtersInbox,
            'filters_sent' => $filtersSent,
        )));
    }

    public function sent()
    {
        // Same dual view as inbox (both panels always visible)
        return $this->inbox();
    }

    public function archive()
    {
        $userId = $this->userSession->getId();
        $ctx = array('mode' => 'all');
        try {
            $ctx = $this->helper->hierarchicalRoleHelper->getActiveContext();
        } catch (\Exception $e) {
            $ctx = array('mode' => 'all');
        }

        $archive = $this->requestModel->enrichList($this->requestModel->getArchiveForContext($userId, $ctx));
        $filtersArchive = array(
            'q' => $this->request->getStringParam('aq', ''),
            'type' => $this->request->getStringParam('atype', ''),
            'status' => $this->request->getStringParam('astatus', ''),
            'priority' => $this->request->getStringParam('apriority', ''),
        );
        $archive = $this->requestModel->filterRequests($archive, $filtersArchive);

        $types = array();
        try {
            $types = $this->requestTypeModel->getActiveTypes();
        } catch (\Exception $e) {
        }

        $this->response->html($this->helper->layout->app('RequestPlugin:request/archive', array(
            'title' => 'Archive',
            'tab' => 'archive',
            'archive' => $archive,
            'types' => $types,
            'statuses' => \Kanboard\Plugin\RequestPlugin\Model\RequestModel::getStatuses(),
            'priorities' => \Kanboard\Plugin\RequestPlugin\Model\RequestModel::getPriorities(),
            'filters_archive' => $filtersArchive,
        )));
    }

    public function all()
    {
        $userId = $this->userSession->getId();
        $requests = $this->requestModel->enrichList($this->requestModel->getAllForUser($userId));

        $this->response->html($this->helper->layout->app('RequestPlugin:request/list', array(
            'title' => t('Requests') . ' — ' . t('All'),
            'tab' => 'all',
            'requests' => $requests,
        )));
    }

    
    public function create()
    {
        $sourceTaskId = $this->request->getIntegerParam('task_id', 0);
        $projectId = $this->request->getIntegerParam('project_id', 0);
        $types = $this->requestTypeModel->getActiveTypes();

        $params = array(
            'title' => t('New Request'),
            'types' => $types,
            'source_task_id' => $sourceTaskId,
            'fixed_project_id' => $projectId,
        );

        if ($this->request->isAjax() || $this->request->getIntegerParam('modal', 0) === 1) {
            $this->response->html($this->template->render('RequestPlugin:request/create', $params));
        } else {
            $this->response->html($this->helper->layout->app('RequestPlugin:request/create_page', $params));
        }
    }

    public function createFromTask()
    {
        $task = $this->getTask();
        $types = $this->requestTypeModel->getActiveTypes();
        $params = array(
            'title' => t('New Request'),
            'types' => $types,
            'source_task_id' => (int) $task['id'],
            'fixed_project_id' => (int) $task['project_id'],
        );
        if ($this->request->isAjax() || $this->request->getIntegerParam('modal', 0) === 1) {
            return $this->response->html($this->template->render('RequestPlugin:request/create', $params));
        }
        return $this->response->html($this->helper->layout->app('RequestPlugin:request/create_page', $params));
    }

    /**
     * Type-specific request form
     */
    public function form()
    {
        $typeCode = $this->request->getStringParam('type', 'other');
        $type = $this->requestTypeModel->getByCode($typeCode);
        if (!$type) {
            $type = array('code' => 'other', 'title' => t('Other Request'), 'form_schema' => 'generic');
        }

        $sourceTaskId = $this->request->getIntegerParam('task_id', 0);
        $urlProjectId = $this->request->getIntegerParam('project_id', 0);
        $projectId = $urlProjectId;
        $lockProject = ($urlProjectId > 0); // only lock dropdown if explicitly passed in URL
        if ($projectId <= 0) {
            try {
                $ctx = $this->helper->hierarchicalRoleHelper->getActiveContext();
                $isVirtual = false;
                try {
                    $h = $this->helper->hierarchicalRoleHelper;
                    if (method_exists($h, 'userHasVirtualRole')) {
                        $isVirtual = $h->userHasVirtualRole($this->userSession->getId());
                    }
                } catch (\Exception $e2) {}
                // Non-virtual + role context: preselect project but DO NOT hide dropdown for virtual
                if (!$isVirtual && !empty($ctx['mode']) && $ctx['mode'] === 'role' && !empty($ctx['project_id'])) {
                    $projectId = (int) $ctx['project_id'];
                    // keep dropdown visible unless you want strict lock:
                    // $lockProject = true;
                }
            } catch (\Exception $e) {}
        }
        $projects = $this->getProjectsForCurrentUser();
        // Virtual users always get full role list across projects
        $roleTargets = $this->loadRequestableRoles(null);
        $roleTargets = $this->appendDccTargetForDocument($roleTargets, (int) $this->userSession->getId(), $typeCode);

        $values = array();
        if ($sourceTaskId) {
            $values['source_task_id'] = $sourceTaskId;
            $task = $this->taskFinderModel->getById($sourceTaskId);
            if ($task) {
                $values['title'] = t('Request regarding task #%d', $task['id']) . ': ' . $task['title'];
            }
        }
        if ($projectId) {
            $values['project_id'] = $projectId;
        }

        $lookups = array(
            'document_types' => array(),
            'areas' => array(),
            'disciplines' => array(),
            'departments' => array(),
        );
        if ($typeCode === 'document') {
            try {
                $lm = new \Kanboard\Plugin\RequestPlugin\Model\RequestLookupModel($this->container);
                $lookups['document_types'] = $lm->getDocumentTypes();
                $lookups['areas'] = $lm->getAreas();
                $lookups['disciplines'] = $lm->getDisciplines();
                $lookups['departments'] = $lm->getDepartments($projectId ?: 0);
            } catch (\Exception $e) {
            }
        }

        $params = array(
            'title' => $type['title'],
            'type' => $type,
            'dimensions' => $this->requestTypeModel->getDimensions($typeCode),
            'levels' => $this->requestTypeModel->getLevels(),
            'projects' => $projects,
            'role_targets' => $roleTargets,
            'values' => $values,
            'errors' => array(),
            'source_task_id' => $sourceTaskId,
            'fixed_project_id' => $lockProject ? $projectId : 0,
            'document_types' => $lookups['document_types'],
            'areas' => $lookups['areas'],
            'disciplines' => $lookups['disciplines'],
            'departments' => $lookups['departments'],
        );

        // Always render fragment for modal (Kanboard AJAX or ?modal=1)
        if ($this->request->isAjax() || $this->request->getIntegerParam('modal', 0) === 1) {
            return $this->response->html($this->template->render('RequestPlugin:request/form', $params));
        }
        // Full page fallback still wraps form in a centered modal-like shell
        return $this->response->html($this->helper->layout->app('RequestPlugin:request/form_page', $params));
    }

public function save()
    {
        $values = $this->request->getValues();
        $userId = $this->userSession->getId();

        $errors = array();
        if (empty($values['title'])) {
            $errors['title'] = array(t('Title is required'));
        }
        if (empty($values['owner_role_id'])) {
            $errors['owner_role_id'] = array(t('Role is required'));
            $errors['assignee_id'] = array(t('Select a role (required)'));
        }
        $typeCode = !empty($values['request_type']) ? $values['request_type'] : 'other';
        // Impact assessment is OPTIONAL for Issue Register; still required for Risk
        if ($typeCode === 'risk') {
            $dims = $this->requestTypeModel->getDimensions($typeCode);
            $impact = isset($values['impact']) && is_array($values['impact']) ? $values['impact'] : array();
            foreach ($dims as $dim) {
                if (empty($impact[$dim['code']])) {
                    $errors['impact'] = array(t('All impact fields are required'));
                    break;
                }
            }
        }
        if (empty($values['project_id'])) {
            $errors['project_id'] = array(t('Project is required'));
        }
        // owner_role_id from hierarchical form
        if (!empty($values['owner_role_id'])) {
            $values['owner_role_id'] = (int) $values['owner_role_id'];
        }
        if (!empty($values['source_task_id'])) {
            $values['source_task_id'] = (int) $values['source_task_id'];
        }

        // Assignee required unless vacant role (assignee_id can be 0)
        $assigneeId = isset($values['assignee_id']) ? (int) $values['assignee_id'] : 0;
        $ownerRoleId = !empty($values['owner_role_id']) ? (int) $values['owner_role_id'] : 0;

        if ($assigneeId <= 0 && $ownerRoleId <= 0) {
            $errors['assignee_id'] = array(t('Select a role and recipient'));
        }

        // Org hierarchy validation (reverse of Forward)
        if (!empty($values['project_id']) && ($assigneeId > 0 || $ownerRoleId > 0)) {
            $projectId = (int) $values['project_id'];
            $ok = $this->assertRequestableTarget($userId, $projectId, $ownerRoleId, $assigneeId, $typeCode);
            if (!$ok) {
                $errors['assignee_id'] = array(t('Selected role/person is not allowed by organizational structure'));
            }
        }

        if (!empty($errors)) {
            $projects = $this->getProjectsForCurrentUser();
            $pid = !empty($values['project_id']) ? (int) $values['project_id'] : null;
            $params = array(
                'title' => t('New Request'),
                'projects' => $projects,
                'categories' => RequestModel::getCategories(),
                'priorities' => RequestModel::getPriorities(),
                'values' => $values,
                'errors' => $errors,
                'role_targets' => $this->appendDccTargetForDocument($this->loadRequestableRoles($pid), (int)$userId, $typeCode),
                'source_task_id' => !empty($values['source_task_id']) ? (int) $values['source_task_id'] : 0,
                'fixed_project_id' => $pid ?: 0,
            );
            if ($this->request->isAjax()) {
                return $this->response->html($this->template->render('RequestPlugin:request/create', $params));
            }
            return $this->response->html($this->helper->layout->app('RequestPlugin:request/create', $params));
        }


        // Impact scores
        $typeCode = !empty($values['request_type']) ? $values['request_type'] : 'other';
        $impactSelected = isset($values['impact']) && is_array($values['impact']) ? $values['impact'] : array();
        if (!empty($impactSelected)) {
            $dims = $this->requestTypeModel->getDimensions($typeCode);
            $levels = $this->requestTypeModel->getLevels();
            $computed = $this->requestTypeModel->computeScore($dims, $levels, $impactSelected);
            $values['score_total'] = $computed['total'];
            $values['impact_rows'] = $computed['rows'];
        }

        // Append extra fields into description for non-issue types
        $extraBits = array();
        foreach ($values as $k => $v) {
            if (strpos($k, 'extra_') === 0 && $v !== '' && $v !== null) {
                $extraBits[] = str_replace('_', ' ', substr($k, 6)) . ': ' . $v;
            }
        }
        if ($extraBits) {
            $values['description'] = (isset($values['description']) ? $values['description'] . "\n\n" : '') . implode("\n", $extraBits);
        }

        $id = $this->requestModel->create($values);
        if ($id) {
            // Initial comment
            if (!empty($values['initial_comment'])) {
                $this->requestCommentModel->create($id, $userId, $values['initial_comment']);
            }
            // Attachment (max 20MB)
            if (!empty($_FILES['attachment']) && is_uploaded_file($_FILES['attachment']['tmp_name'])) {
                $file = $_FILES['attachment'];
                $max = \Kanboard\Plugin\RequestPlugin\Model\RequestAttachmentModel::MAX_SIZE;
                if ($file['size'] <= $max && $file['error'] === UPLOAD_ERR_OK) {
                    $dir = DATA_DIR . DIRECTORY_SEPARATOR . 'files' . DIRECTORY_SEPARATOR . 'requests' . DIRECTORY_SEPARATOR . $id;
                    if (!is_dir($dir)) {
                        @mkdir($dir, 0755, true);
                    }
                    $safe = preg_replace('/[^a-zA-Z0-9._-]/', '_', $file['name']);
                    $dest = $dir . DIRECTORY_SEPARATOR . $safe;
                    if (@move_uploaded_file($file['tmp_name'], $dest)) {
                        $this->requestAttachmentModel->create($id, $userId, $file['name'], $dest, isset($file['type']) ? $file['type'] : null, (int)$file['size']);
                    }
                }
            }
            $this->flash->success(t('Request created successfully'));

            // Return path: from task → task details; from Requests module → request details
            $returnTo = isset($values['return_to']) ? $values['return_to'] : '';
            $sourceTaskId = !empty($values['source_task_id']) ? (int) $values['source_task_id'] : 0;
            if ($returnTo === 'task' && $sourceTaskId > 0) {
                $task = $this->taskFinderModel->getById($sourceTaskId);
                $projectId = $task ? (int) $task['project_id'] : (!empty($values['project_id']) ? (int) $values['project_id'] : 0);
                return $this->response->redirect($this->helper->url->to('TaskViewController', 'show', array(
                    'task_id' => $sourceTaskId,
                    'project_id' => $projectId,
                )));
            }

            return $this->response->redirect($this->helper->url->to('RequestController', 'show', array(
                'plugin' => 'RequestPlugin',
                'request_id' => $id,
            )));
        }

        $this->flash->failure(t('Unable to create request'));
        $failTask = !empty($values['source_task_id']) ? (int) $values['source_task_id'] : 0;
        if ($failTask > 0) {
            $task = $this->taskFinderModel->getById($failTask);
            return $this->response->redirect($this->helper->url->to('TaskViewController', 'show', array(
                'task_id' => $failTask,
                'project_id' => $task ? (int) $task['project_id'] : 0,
            )));
        }
        return $this->response->redirect($this->helper->url->to('RequestController', 'create', array('plugin' => 'RequestPlugin')));
    }

    public function show()
    {
        $requestId = $this->request->getIntegerParam('request_id');
        $rq = $this->requestModel->getByIdWithUsers($requestId);

        if (!$rq) {
            return $this->messageModel->error(t('Request not found'));
        }

        $userId = $this->userSession->getId();
        $comments = $this->requestCommentModel->getAll($requestId);
        $history = $this->requestHistoryModel->getAll($requestId);
        $attachments = $this->requestAttachmentModel->getAll($requestId);

        $isHolder = ((int) $rq['current_holder_id'] === (int) $userId);
        $isRequester = ((int) $rq['requester_id'] === (int) $userId);
        $canAct = $isHolder && !in_array($rq['status'], array('completed', 'cancelled', 'rejected'), true);
        $canConvert = ($isHolder || $isRequester) && empty($rq['linked_task_id']) && !in_array($rq['status'], array('rejected', 'cancelled'), true);
        $canForward = $isHolder && empty($rq['linked_task_id']) && !in_array($rq['status'], array('completed', 'cancelled', 'rejected'), true);
        $canEdit = $isRequester && !in_array($rq['status'], array('completed', 'cancelled', 'rejected'), true);

        $projectMembers = array();
        try {
            if (method_exists($this->projectUserRoleModel, 'getQueryableActiveMembersList')) {
                $projectMembers = $this->projectUserRoleModel->getQueryableActiveMembersList((int) $rq['project_id']);
            } elseif (method_exists($this->projectUserRoleModel, 'getMembers')) {
                $raw = $this->projectUserRoleModel->getMembers((int) $rq['project_id']);
                foreach ($raw as $m) {
                    $id = isset($m['id']) ? $m['id'] : (isset($m['user_id']) ? $m['user_id'] : 0);
                    $name = !empty($m['name']) ? $m['name'] : (!empty($m['username']) ? $m['username'] : '#' . $id);
                    if ($id) {
                        $projectMembers[$id] = $name;
                    }
                }
            }
        } catch (Exception $e) {
            $projectMembers = array();
        }

        // REQUEST forward = BOTTOM-UP (getRequestableRoleTargets) — NOT task assignable (top-down)
        $forwardTargets = array();
        try {
            $forwardTargets = $this->loadRequestableRoles(null);
            if (empty($forwardTargets) && !empty($rq['project_id'])) {
                $forwardTargets = $this->loadRequestableRoles((int) $rq['project_id']);
            }
            $rtype = !empty($rq['request_type']) ? $rq['request_type'] : 'other';
            $forwardTargets = $this->appendDccTargetForDocument($forwardTargets, (int) $userId, $rtype);
        } catch (\Exception $e) {
            $forwardTargets = array();
        }

        $this->response->html($this->helper->layout->app('RequestPlugin:request/show', array(
            'title' => $rq['reference'] . ' — ' . $rq['title'],
            'request' => $rq,
            'comments' => $comments,
            'history' => $history,
            'attachments' => $attachments,
            'is_holder' => $isHolder,
            'is_requester' => $isRequester,
            'can_act' => $canAct,
            'can_convert' => $canConvert,
            'can_forward' => $canForward,
            'can_edit' => $canEdit,
            'project_members' => $projectMembers,
            'forward_targets' => $forwardTargets,
            'statuses' => RequestModel::getStatuses(),
            'priorities' => RequestModel::getPriorities(),
            'categories' => RequestModel::getCategories(),
        )));
    }

    public function accept()
    {
        $requestId = $this->request->getIntegerParam('request_id');
        $values = $this->request->getValues();
        $note = isset($values['note']) ? $values['note'] : '';

        if ($this->requestModel->accept($requestId, $this->userSession->getId(), $note)) {
            $this->flash->success(t('Request accepted'));
        } else {
            $this->flash->failure(t('Unable to accept request'));
        }

        return $this->response->redirect($this->helper->url->to('RequestController', 'show', array('plugin' => 'RequestPlugin', 'request_id' => $requestId)));
    }

    public function reject()
    {
        $requestId = $this->request->getIntegerParam('request_id');
        $values = $this->request->getValues();
        $reason = isset($values['reason']) ? $values['reason'] : '';

        if ($this->requestModel->reject($requestId, $this->userSession->getId(), $reason)) {
            $this->flash->success(t('Request rejected'));
        } else {
            $this->flash->failure(t('Unable to reject request'));
        }

        return $this->response->redirect($this->helper->url->to('RequestController', 'show', array('plugin' => 'RequestPlugin', 'request_id' => $requestId)));
    }

    public function forward()
    {
        $requestId = $this->request->getIntegerParam('request_id');
        $values = $this->request->getValues();
        $toUserId = isset($values['to_user_id']) ? (int) $values['to_user_id'] : 0;
        $ownerRoleId = isset($values['owner_role_id']) ? (int) $values['owner_role_id'] : 0;
        $note = isset($values['note']) ? $values['note'] : '';
        $fromUserId = (int) $this->userSession->getId();

        // Vacant role: pick first person in role if any
        if ($toUserId <= 0 && $ownerRoleId > 0) {
            try {
                $h = new \Kanboard\Plugin\HierarchicalRoles\Helper\HierarchicalRoleHelper($this->container);
                $users = $h->getUsersInRole($ownerRoleId);
                if (!empty($users)) {
                    $toUserId = (int) array_keys($users)[0];
                }
            } catch (\Exception $e) {
            }
        }

        if ($toUserId > 0 && $this->requestModel->forward($requestId, $fromUserId, $toUserId, $note)) {
            try {
                if ($ownerRoleId > 0) {
                    $this->db->table('plugin_requests')->eq('id', $requestId)->update(array('owner_role_id' => $ownerRoleId));
                }
            } catch (\Exception $e) {
            }
            $this->flash->success(t('Request forwarded'));
        } else {
            $this->flash->failure(t('Unable to forward request. Select a role and a person.'));
        }

        return $this->response->redirect($this->helper->url->to('RequestController', 'show', array('plugin' => 'RequestPlugin', 'request_id' => $requestId)));
    }

    public function comment()
    {
        $requestId = $this->request->getIntegerParam('request_id');
        $values = $this->request->getValues();
        $comment = isset($values['comment']) ? trim($values['comment']) : '';

        if ($comment !== '') {
            $this->requestCommentModel->create($requestId, $this->userSession->getId(), $comment);
            $this->flash->success(t('Comment added'));
        }

        return $this->response->redirect($this->helper->url->to('RequestController', 'show', array('plugin' => 'RequestPlugin', 'request_id' => $requestId)));
    }

    public function convert()
    {
        $requestId = $this->request->getIntegerParam('request_id');
        $rq = $this->requestModel->getById($requestId);

        if (!$rq) {
            return $this->response->html('<p class="alert alert-error">'.t('Request not found').'</p>');
        }

        if (!empty($rq['linked_task_id'])) {
            // Already converted — show link inside modal
            $url = $this->helper->url->to('TaskViewController', 'show', array(
                'task_id' => $rq['linked_task_id'],
                'project_id' => $rq['project_id'],
            ));
            return $this->response->html(
                '<p class="alert">'.t('Already converted to task').
                ' <a href="'.$url.'" class="btn btn-blue">#'.(int)$rq['linked_task_id'].'</a></p>'
            );
        }

        $projectId = (int) $rq['project_id'];
        $project = $this->projectModel->getById($projectId);
        if (empty($project)) {
            return $this->response->html('<p class="alert alert-error">'.t('Project not found').'</p>');
        }

        $swimlanesList = $this->swimlaneModel->getList($projectId, false, true);
        $columnsList = $this->columnModel->getList($projectId);
        $firstColumnId = $this->columnModel->getFirstColumnId($projectId);
        $firstSwimlaneId = !empty($swimlanesList) ? (int) key($swimlanesList) : 0;

        $values = array(
            'title' => $rq['title'],
            'description' => !empty($rq['description']) ? $rq['description'] : '',
            'project_id' => $projectId,
            'owner_id' => !empty($rq['assignee_id']) ? (int) $rq['assignee_id'] : 0,
            'owner_role_id' => !empty($rq['owner_role_id']) ? (int) $rq['owner_role_id'] : null,
            'reference' => !empty($rq['reference']) ? $rq['reference'] : '',
            'color_id' => $this->colorModel->getDefaultColor(),
            'column_id' => $firstColumnId,
            'swimlane_id' => $firstSwimlaneId,
            'priority' => isset($project['priority_default']) ? (int) $project['priority_default'] : 2,
            'category_id' => 0,
        );

        $_SESSION['request_convert_id'] = (int) $requestId;

        $values = $this->hook->merge('controller:task:form:default', $values, array('default_values' => $values));
        $values = $this->hook->merge('controller:task-creation:form:default', $values, array('default_values' => $values));

        // IMPORTANT: same as TaskCreationController::show — fragment only for modal (no full layout)
        return $this->response->html($this->template->render('task_creation/show', array(
            'project' => $project,
            'errors' => array(),
            'values' => $values + array('project_id' => $projectId),
            'columns_list' => $columnsList,
            'users_list' => $this->projectUserRoleModel->getAssignableUsersList(
                $projectId,
                true,
                false,
                !empty($project['is_private']) && (int) $project['is_private'] === 1
            ),
            'categories_list' => $this->categoryModel->getList($projectId),
            'swimlanes_list' => $swimlanesList,
            'screenshot' => '',
            'files' => array(),
        )));
    }


    /**
     * Edit form — only the original creator, and only while request is still open.
     */
    public function edit()
    {
        $requestId = $this->request->getIntegerParam('request_id');
        $rq = $this->requestModel->getByIdWithUsers($requestId);
        if (!$rq) {
            return $this->messageModel->error(t('Request not found'));
        }
        $userId = $this->userSession->getId();
        if ((int) $rq['requester_id'] !== (int) $userId) {
            return $this->messageModel->error(t('Only the request creator can edit this request'));
        }
        if (in_array($rq['status'], array('completed', 'cancelled', 'rejected'), true)) {
            return $this->messageModel->error(t('Closed requests cannot be edited'));
        }

        $values = array(
            'title' => $rq['title'],
            'description' => $rq['description'],
            'category' => $rq['category'],
            'priority' => $rq['priority'],
            'due_date' => $rq['due_date'],
            'needed_by' => $rq['needed_by'],
            'external_reference' => isset($rq['external_reference']) ? $rq['external_reference'] : '',
        );

        $params = array(
            'title' => t('Edit Request') . ' — ' . $rq['reference'],
            'request' => $rq,
            'values' => $values,
            'errors' => array(),
            'categories' => RequestModel::getCategories(),
            'priorities' => RequestModel::getPriorities(),
            'attachments' => $this->requestAttachmentModel->getAll($requestId),
        );

        return $this->response->html($this->helper->layout->app('RequestPlugin:request/edit', $params));
    }

    /**
     * Save edits from the creator.
     */
    public function update()
    {
        $requestId = $this->request->getIntegerParam('request_id');
        $rq = $this->requestModel->getById($requestId);
        if (!$rq) {
            return $this->messageModel->error(t('Request not found'));
        }
        $userId = $this->userSession->getId();
        $values = $this->request->getValues();

        $errors = array();
        if (empty($values['title'])) {
            $errors['title'] = array(t('Title is required'));
        }

        if (!empty($errors)) {
            $params = array(
                'title' => t('Edit Request') . ' — ' . $rq['reference'],
                'request' => $this->requestModel->getByIdWithUsers($requestId),
                'values' => $values,
                'errors' => $errors,
                'categories' => RequestModel::getCategories(),
                'priorities' => RequestModel::getPriorities(),
                'attachments' => $this->requestAttachmentModel->getAll($requestId),
            );
            return $this->response->html($this->helper->layout->app('RequestPlugin:request/edit', $params));
        }

        if ($this->requestModel->update($requestId, $values, $userId)) {
            // Optional new attachment on edit
            if (!empty($_FILES['attachment']) && is_uploaded_file($_FILES['attachment']['tmp_name'])) {
                $file = $_FILES['attachment'];
                $max = \Kanboard\Plugin\RequestPlugin\Model\RequestAttachmentModel::MAX_SIZE;
                if ($file['size'] <= $max && $file['error'] === UPLOAD_ERR_OK) {
                    $dir = DATA_DIR . DIRECTORY_SEPARATOR . 'files' . DIRECTORY_SEPARATOR . 'requests' . DIRECTORY_SEPARATOR . $requestId;
                    if (!is_dir($dir)) {
                        @mkdir($dir, 0755, true);
                    }
                    $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($file['name']));
                    $dest = $dir . DIRECTORY_SEPARATOR . time() . '_' . $safeName;
                    if (@move_uploaded_file($file['tmp_name'], $dest)) {
                        $this->requestAttachmentModel->create(
                            $requestId,
                            $userId,
                            $file['name'],
                            $dest,
                            !empty($file['type']) ? $file['type'] : 'application/octet-stream',
                            (int) $file['size']
                        );
                    }
                }
            }
            $this->flash->success(t('Request updated successfully'));
        } else {
            $this->flash->failure(t('Unable to update request'));
        }

        return $this->response->redirect($this->helper->url->to(
            'RequestController', 'show',
            array('plugin' => 'RequestPlugin', 'request_id' => $requestId)
        ));
    }


    /**
     * JSON: pending inbox count for current user (badge).
     */
    public function inboxCount()
    {
        $userId = $this->userSession->getId();
        $count = $this->requestModel->countInbox($userId);
        return $this->response->json(array('count' => (int) $count));
    }

    public function downloadAttachment()
    {
        $id = $this->request->getIntegerParam('attachment_id');
        $row = $this->requestAttachmentModel->getById($id);

        if (!$row) {
            return $this->messageModel->error(t('File not found'));
        }

        $path = $row['path'];
        // Absolute path as stored; also try relative under DATA_DIR
        if (!is_file($path)) {
            $alt = DATA_DIR . DIRECTORY_SEPARATOR . ltrim(str_replace(array('\\', '/'), DIRECTORY_SEPARATOR, $path), DIRECTORY_SEPARATOR);
            if (is_file($alt)) {
                $path = $alt;
            }
        }
        if (!is_file($path)) {
            return $this->messageModel->error(t('File not found'));
        }

        $filename = !empty($row['filename']) ? $row['filename'] : basename($path);
        // Sanitize filename for Content-Disposition (ASCII-safe fallback)
        $safeName = preg_replace('/[\r\n"\\]/', '_', $filename);

        $this->response->withFileDownload($safeName);
        $this->response->send();

        // Stream file (same pattern as FileViewerController::download)
        if (ob_get_level()) {
            @ob_end_clean();
        }
        $fp = fopen($path, 'rb');
        if ($fp) {
            fpassthru($fp);
            fclose($fp);
        } else {
            readfile($path);
        }
        exit;
    }

    public function complete()
    {
        $requestId = $this->request->getIntegerParam('request_id');
        $values = $this->request->getValues();
        $note = isset($values['note']) ? $values['note'] : '';

        if ($this->requestModel->complete($requestId, $this->userSession->getId(), $note)) {
            $this->flash->success(t('Request marked as completed'));
        } else {
            $this->flash->failure(t('Unable to complete request'));
        }

        return $this->response->redirect($this->helper->url->to('RequestController', 'show', array('plugin' => 'RequestPlugin', 'request_id' => $requestId)));
    }

    /**
     * AJAX: list active members of a project (for searchable dropdown)
     */
    public function users()
    {
        $projectId = $this->request->getIntegerParam('project_id');
        $list = array();

        if ($projectId > 0) {
            try {
                // Direct project members
                $rows = $this->db->table('project_has_users')
                    ->columns('users.id', 'users.username', 'users.name')
                    ->join('users', 'id', 'user_id')
                    ->eq('project_has_users.project_id', $projectId)
                    ->eq('users.is_active', 1)
                    ->asc('users.name')
                    ->asc('users.username')
                    ->findAll();

                $seen = array();
                foreach ($rows as $u) {
                    $id = (int) $u['id'];
                    if (isset($seen[$id])) {
                        continue;
                    }
                    $seen[$id] = true;
                    $label = !empty($u['name']) ? $u['name'] : $u['username'];
                    $list[] = array('id' => $id, 'text' => $label);
                }

                // Group members (raw SQL — correct joins)
                try {
                    $sql = 'SELECT DISTINCT u.id, u.username, u.name
                            FROM project_has_groups phg
                            INNER JOIN group_has_users ghu ON ghu.group_id = phg.group_id
                            INNER JOIN users u ON u.id = ghu.user_id
                            WHERE phg.project_id = ? AND u.is_active = 1
                            ORDER BY u.name, u.username';
                    $stmt = $this->db->execute($sql, array($projectId));
                    $groupRows = $stmt ? $stmt->fetchAll(\PDO::FETCH_ASSOC) : array();
                    foreach ($groupRows as $u) {
                        $id = (int) $u['id'];
                        if (isset($seen[$id])) {
                            continue;
                        }
                        $seen[$id] = true;
                        $label = !empty($u['name']) ? $u['name'] : $u['username'];
                        $list[] = array('id' => $id, 'text' => $label);
                    }
                } catch (Exception $e2) {
                    // optional
                }
            } catch (Exception $e) {
                try {
                    $users = $this->userModel->getAll();
                    foreach ($users as $u) {
                        if (!empty($u['is_active'])) {
                            $list[] = array(
                                'id' => (int) $u['id'],
                                'text' => !empty($u['name']) ? $u['name'] : $u['username'],
                            );
                        }
                    }
                } catch (Exception $e3) {
                    $list = array();
                }
            }
        }

        $this->response->json(array('results' => $list));
    }

    /**
     * Projects accessible by current user (list of [id, name]).
     */
    protected function getProjectsForCurrentUser()
    {
        $userId = (int) $this->userSession->getId();
        $projects = array();
        $seen = array();

        $add = function ($id, $name) use (&$projects, &$seen) {
            $id = (int) $id;
            if ($id <= 0 || isset($seen[$id])) {
                return;
            }
            $seen[$id] = true;
            if (is_array($name)) {
                $name = (string) reset($name);
            }
            $projects[] = array('id' => $id, 'name' => (string) $name);
        };

        // Admin or virtual role → every project
        $isUnrestricted = false;
        try {
            if ($this->userSession->isAdmin()) {
                $isUnrestricted = true;
            } else {
                $h = new \Kanboard\Plugin\HierarchicalRoles\Helper\HierarchicalRoleHelper($this->container);
                if (method_exists($h, 'userHasVirtualRole') && $h->userHasVirtualRole($userId)) {
                    $isUnrestricted = true;
                } elseif (method_exists($h, 'isVirtualUser')) {
                    // fallback older helper
                    foreach ($this->projectModel->getAll() as $p) {
                        if ($h->isVirtualUser((int) $p['id'], $userId)) {
                            $isUnrestricted = true;
                            break;
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            $isUnrestricted = $this->userSession->isAdmin();
        }

        if ($isUnrestricted) {
            foreach ($this->projectModel->getAll() as $p) {
                $add($p['id'], $p['name']);
            }
            return $projects;
        }

        try {
            if (method_exists($this->projectUserRoleModel, 'getActiveProjectsByUser')) {
                $map = $this->projectUserRoleModel->getActiveProjectsByUser($userId);
                foreach ($map as $id => $name) {
                    $add($id, $name);
                }
            } elseif (method_exists($this->projectUserRoleModel, 'getProjectsByUser')) {
                $map = $this->projectUserRoleModel->getProjectsByUser($userId);
                foreach ($map as $id => $name) {
                    $add($id, $name);
                }
            }
        } catch (\Exception $e) {
        }

        // Also include projects from hierarchical role assignments
        try {
            $h = new \Kanboard\Plugin\HierarchicalRoles\Helper\HierarchicalRoleHelper($this->container);
            if (method_exists($h, 'getUserRoleContexts')) {
                foreach ($h->getUserRoleContexts($userId) as $ctx) {
                    $pid = isset($ctx['project_id']) ? (int) $ctx['project_id'] : 0;
                    if ($pid > 0 && !isset($seen[$pid])) {
                        $p = $this->projectModel->getById($pid);
                        if ($p) {
                            $add($pid, $p['name']);
                        }
                    }
                }
            }
        } catch (\Exception $e) {
        }

        if (empty($projects)) {
            foreach ($this->projectModel->getAll() as $p) {
                $add($p['id'], $p['name']);
            }
        }

        return $projects;
    }

    protected function loadRequestableRoles($projectId = null)
    {
        $userId = (int) $this->userSession->getId();
        try {
            $h = new \Kanboard\Plugin\HierarchicalRoles\Helper\HierarchicalRoleHelper($this->container);
            // Virtual users: always all roles in all projects (ignore project filter)
            if (method_exists($h, 'userHasVirtualRole') && $h->userHasVirtualRole($userId)) {
                return $h->getRequestableRoleTargets($userId, null);
            }
            $targets = $h->getRequestableRoleTargets($userId, $projectId ? (int) $projectId : null);
            if (empty($targets) && $projectId) {
                $targets = $h->getRequestableRoleTargets($userId, null);
            }
            // Request-only: L3/L4 same-department peers
            $targets = $this->appendSameDepartmentLevelPeers($targets, $userId, $projectId ? (int) $projectId : null);
            return $targets;
        } catch (\Exception $e) {
            return array();
        }
    }

    /**
     * True if owner_role_id / assignee is allowed for this requester under reverse org rules
     */
    protected function assertRequestableTarget($userId, $projectId, $ownerRoleId, $assigneeId, $requestType = null)
    {
        try {
            $h = new \Kanboard\Plugin\HierarchicalRoles\Helper\HierarchicalRoleHelper($this->container);
            $targets = $h->getRequestableRoleTargets((int) $userId, (int) $projectId);
            if (empty($targets)) {
                $targets = $h->getRequestableRoleTargets((int) $userId, null);
            }
            $targets = $this->appendSameDepartmentLevelPeers($targets, (int) $userId, (int) $projectId);
            if ($requestType) {
                $targets = $this->appendDccTargetForDocument($targets, (int) $userId, $requestType);
            }
            if ($ownerRoleId > 0) {
                foreach ($targets as $t) {
                    if ((int) $t['role_id'] === (int) $ownerRoleId) {
                        if ($assigneeId <= 0) {
                            return !empty($t['is_vacant']);
                        }
                        return empty($t['users']) || isset($t['users'][$assigneeId]);
                    }
                }
                return false;
            }
            foreach ($targets as $t) {
                if (!empty($t['users']) && isset($t['users'][$assigneeId])) {
                    return true;
                }
            }
            return false;
        } catch (\Exception $e) {
            return true;
        }
    }

    /**
     * Organizational level of the user (hierarchical role level). 0 if unknown.
     */
    protected function getUserOrgLevel($userId, $projectId = null)
    {
        $userId = (int) $userId;
        try {
            $roleUserModel = new \Kanboard\Plugin\HierarchicalRoles\Model\HierarchicalRoleUserModel($this->container);
            $roleModel = new \Kanboard\Plugin\HierarchicalRoles\Model\HierarchicalRoleModel($this->container);
            $roleId = 0;
            if ($projectId) {
                $roleId = (int) $roleUserModel->getRoleIdForUser((int) $projectId, $userId);
            }
            if ($roleId <= 0) {
                // any project assignment
                $all = method_exists($roleUserModel, 'getAllRolesForUser')
                    ? $roleUserModel->getAllRolesForUser($userId)
                    : array();
                if (!empty($all)) {
                    $roleId = (int) $all[0]['role_id'];
                }
            }
            if ($roleId <= 0) {
                return 0;
            }
            $role = $roleModel->getById($roleId);
            return $role ? (int) $role['level'] : 0;
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Document + Other Request rule:
     * If sender/forwarder has org level 1, 2, 3 or 4, also allow target role DCC (role_id = 164)
     * in addition to normal upward hierarchy targets.
     */

    /**
     * Request-only rule (NOT used by Task Forward/Assign):
     * If the actor has a role at level 3 or 4 with department_id set,
     * also allow OTHER roles at the same level + same department_id
     * (same project when filtered). Light query per actor role context.
     */
    protected function appendSameDepartmentLevelPeers(array $targets, $userId, $onlyFromProjectId = null)
    {
        $userId = (int) $userId;
        if ($userId <= 0) {
            return $targets;
        }

        try {
            // All role assignments for this user
            $assignments = $this->db->table('plugin_hierarchical_role_users')
                ->eq('user_id', $userId)
                ->findAll();
            if (empty($assignments)) {
                return $targets;
            }

            $existingRoleIds = array();
            foreach ($targets as $t) {
                if (!empty($t['role_id'])) {
                    $existingRoleIds[(int) $t['role_id']] = true;
                }
            }

            $roleModel = new \Kanboard\Plugin\HierarchicalRoles\Model\HierarchicalRoleModel($this->container);
            $roleUserModel = new \Kanboard\Plugin\HierarchicalRoles\Model\HierarchicalRoleUserModel($this->container);

            foreach ($assignments as $asg) {
                $myRoleId = (int) $asg['role_id'];
                $projectId = (int) $asg['project_id'];
                if ($onlyFromProjectId && $projectId !== (int) $onlyFromProjectId) {
                    continue;
                }
                $role = $roleModel->getById($myRoleId);
                if (!$role) {
                    continue;
                }
                $level = isset($role['level']) ? (int) $role['level'] : 0;
                if ($level !== 3 && $level !== 4) {
                    continue;
                }
                $deptId = !empty($role['department_id']) ? (int) $role['department_id'] : 0;
                if ($deptId <= 0) {
                    continue;
                }

                // One indexed query: same project + level + department, exclude self
                $peers = $this->db->table('plugin_hierarchical_roles')
                    ->eq('project_id', $projectId)
                    ->eq('level', $level)
                    ->eq('department_id', $deptId)
                    ->neq('id', $myRoleId)
                    ->findAll();

                foreach ($peers as $peer) {
                    $rid = (int) $peer['id'];
                    if (isset($existingRoleIds[$rid])) {
                        continue;
                    }
                    $existingRoleIds[$rid] = true;

                    $userIds = array();
                    try {
                        $userIds = $roleUserModel->getUsersByRole($rid);
                    } catch (\Exception $e) {
                        $userIds = array();
                    }
                    $users = array();
                    foreach ($userIds as $uid) {
                        $uid = (int) $uid;
                        $u = $this->userModel->getById($uid);
                        if ($u && !empty($u['is_active'])) {
                            $users[$uid] = !empty($u['name']) ? $u['name'] : $u['username'];
                        }
                    }

                    $projectName = '';
                    if ($projectId > 0) {
                        $pr = $this->projectModel->getById($projectId);
                        $projectName = $pr ? $pr['name'] : ('#' . $projectId);
                    }

                    $key = $projectId . ':' . $rid;
                    $targets[$key] = array(
                        'role_id' => $rid,
                        'project_id' => $projectId,
                        'title' => $peer['title'],
                        'label' => $peer['title'],
                        'is_vacant' => empty($users),
                        'users' => $users,
                        'level' => $level,
                        'department_id' => $deptId,
                    );
                }
            }
        } catch (\Exception $e) {
            // keep base targets
        }

        return $targets;
    }

    const DCC_ROLE_ID = 164;

    /**
     * Document Request + Other Request rule:
     * Managers / roles at organizational levels 1, 2, 3, 4 must be able
     * to see and request DCC (role_id = 164).
     */
    protected function appendDccTargetForDocument(array $targets, $userId, $typeCode)
    {
        $typeCode = (string) $typeCode;
        // Apply for Document Request and Other Request
        if ($typeCode !== 'document' && $typeCode !== 'other') {
            return $targets;
        }

        $level = $this->getUserOrgLevel($userId);
        // Levels 1, 2, 3, 4 may target DCC
        if (!in_array($level, array(1, 2, 3, 4), true)) {
            return $targets;
        }

        // Already present?
        foreach ($targets as $t) {
            if ((int) ($t['role_id'] ?? 0) === self::DCC_ROLE_ID) {
                return $targets;
            }
        }

        try {
            $roleModel = new \Kanboard\Plugin\HierarchicalRoles\Model\HierarchicalRoleModel($this->container);
            $roleUserModel = new \Kanboard\Plugin\HierarchicalRoles\Model\HierarchicalRoleUserModel($this->container);
            $role = $roleModel->getById(self::DCC_ROLE_ID);
            if (!$role) {
                return $targets;
            }
            $projectId = (int) ($role['project_id'] ?? 0);
            $users = array();
            if (method_exists($roleUserModel, 'getUsersByRoleIds')) {
                $userIds = $roleUserModel->getUsersByRoleIds(array(self::DCC_ROLE_ID));
                foreach ($userIds as $uid) {
                    $u = $this->userModel->getById((int) $uid);
                    if ($u && !empty($u['is_active'])) {
                        $users[(int) $u['id']] = !empty($u['name']) ? $u['name'] : $u['username'];
                    }
                }
            } else {
                // fallback: assignments table
                $rows = $this->db->table('plugin_hierarchical_role_users')
                    ->eq('role_id', self::DCC_ROLE_ID)
                    ->findAll();
                foreach ($rows as $row) {
                    $u = $this->userModel->getById((int) $row['user_id']);
                    if ($u && !empty($u['is_active'])) {
                        $users[(int) $u['id']] = !empty($u['name']) ? $u['name'] : $u['username'];
                    }
                }
            }

            $projectName = '';
            if ($projectId > 0) {
                $pr = $this->projectModel->getById($projectId);
                $projectName = $pr ? $pr['name'] : ('#' . $projectId);
            }

            $key = 'dcc-' . self::DCC_ROLE_ID;
            $targets[$key] = array(
                'role_id' => self::DCC_ROLE_ID,
                'project_id' => $projectId,
                'title' => $role['title'],
                'label' => ($projectName ? $projectName . ' · ' : '') . $role['title'] . ' (DCC)',
                'is_vacant' => empty($users),
                'users' => $users,
                'level' => isset($role['level']) ? (int) $role['level'] : 0,
            );
        } catch (\Exception $e) {
        }

        return $targets;
    }

}
