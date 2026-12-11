<?php

namespace Kanboard\Plugin\AhvazTaskFields\Controller;

use Kanboard\Controller\BaseController;
use Kanboard\Core\Controller\AccessForbiddenException;

class FormFieldController extends BaseController
{
    public function index()
    {
        $project = $this->getProject();
        $this->checkAccess($project['id']);

        $formKey = $this->request->getStringParam('form_key', 'task_create');
        $fields = $this->formFieldModel->getAllForForm($formKey, $project['id']);

        $this->response->html($this->helper->layout->project('AhvazTaskFields:form_field/index', array(
            'project'  => $project,
            'fields'   => $fields,
            'form_key' => $formKey,
            'title'    => t('Form Fields') . ' — ' . $project['name'],
        )));
    }

    public function toggle()
    {
        $project = $this->getProject();
        $this->checkAccess($project['id']);
        $this->checkCSRFParam();

        $formKey  = $this->request->getStringParam('form_key', 'task_create');
        $fieldKey = $this->request->getStringParam('field_key');
        $visible  = $this->request->getIntegerParam('visible', 1);

        if ($fieldKey !== '') {
            $this->formFieldModel->setVisibility($formKey, $fieldKey, $visible, $project['id']);
            $this->flash->success(t('Field visibility updated.'));
        }

        $this->response->redirect($this->helper->url->to('FormFieldController', 'index', array(
            'plugin'     => 'AhvazTaskFields',
            'project_id' => $project['id'],
            'form_key'   => $formKey,
        )));
    }

    public function visibilityJson()
    {
        $project = $this->getProject();
        $formKey = $this->request->getStringParam('form_key', 'task_create');
        $map = $this->formFieldModel->getVisibilityMap($formKey, $project['id']);
        $this->response->json(array('visibility' => $map));
    }


    /**
     * JSON: columns / categories / swimlanes for a project (task create form).
     * Accessible to any logged-in member of the project.
     */
    public function projectFormMeta()
    {
        $this->response->withHeader('Content-Type', 'application/json; charset=utf-8');
        if (!$this->userSession->isLogged()) {
            return $this->response->json(array('error' => 'auth'), 403);
        }

        $projectId = $this->request->getIntegerParam('project_id', 0);
        if ($projectId <= 0) {
            // also accept query from form
            $projectId = (int) $this->request->getStringParam('project_id', 0);
        }
        if ($projectId <= 0) {
            return $this->response->json(array('error' => 'project_id required', 'columns' => array(), 'categories' => array(), 'swimlanes' => array()));
        }

        $userId = (int) $this->userSession->getId();
        if (!$this->userSession->isAdmin()) {
            $role = $this->projectUserRoleModel->getUserRole($projectId, $userId);
            if ($role === null || $role === false || $role === '') {
                return $this->response->json(array('error' => 'forbidden', 'columns' => array(), 'categories' => array(), 'swimlanes' => array()), 403);
            }
        }

        $columns = array();
        foreach ($this->columnModel->getList($projectId) as $id => $title) {
            if ($id === '') {
                continue;
            }
            $columns[] = array('id' => (int) $id, 'title' => $title);
        }

        $categories = array();
        foreach ($this->categoryModel->getList($projectId) as $id => $title) {
            if ($id === '' || $id === 0 || $id === '0') {
                continue;
            }
            $categories[] = array('id' => (int) $id, 'title' => $title);
        }

        $swimlanes = array();
        foreach ($this->swimlaneModel->getList($projectId, false, true) as $id => $title) {
            if ($id === '') {
                continue;
            }
            $swimlanes[] = array('id' => (int) $id, 'title' => $title);
        }

        return $this->response->json(array(
            'project_id'  => $projectId,
            'columns'     => $columns,
            'categories'  => $categories,
            'swimlanes'   => $swimlanes,
        ));
    }


    /**
     * JSON list of active projects for the create-task dropdown.
     * No project membership gate – any logged-in user can see names/ids.
     */
    public function projectList()
    {
        $this->response->withHeader('Content-Type', 'application/json; charset=utf-8');
        if (!$this->userSession->isLogged()) {
            return $this->response->json(array('projects' => array()), 403);
        }

        $projects = array();
        try {
            $rows = $this->db->table('projects')
                ->eq('is_active', 1)
                ->asc('id')
                ->findAll();
            foreach ($rows as $p) {
                $projects[] = array(
                    'id'   => (int) $p['id'],
                    'name' => $p['name'],
                );
            }
        } catch (\Exception $e) {
            $projects = array();
        }

        return $this->response->json(array('projects' => $projects, 'count' => count($projects)));
    }

    protected function checkAccess($projectId)
    {
        if ($this->userSession->isAdmin()) {
            return;
        }
        try {
            if (isset($this->helper->hierarchicalRoleHelper) && is_object($this->helper->hierarchicalRoleHelper)
                && method_exists($this->helper->hierarchicalRoleHelper, 'canAccessModule')) {
                if ($this->helper->hierarchicalRoleHelper->canAccessModule($projectId, 'org_structure')
                    || $this->helper->hierarchicalRoleHelper->canAccessModule($projectId, 'departments')) {
                    return;
                }
            }
        } catch (\Exception $e) {
        }
        $role = $this->projectUserRoleModel->getUserRole($projectId, $this->userSession->getId());
        if ($role === 'project-manager') {
            return;
        }
        throw new AccessForbiddenException();
    }
}
