<?php

namespace Kanboard\Plugin\AhvazTaskFields;

use Kanboard\Core\Plugin\Base;
use Kanboard\Core\Translator;
use Kanboard\Core\Security\Role;
use Kanboard\Model\TaskModel;
use Kanboard\Plugin\AhvazTaskFields\Subscriber\TaskSubscriber;

class Plugin extends Base
{
    public function initialize()
    {
        // Same validation path as Title → form re-shown with errors
        $this->container['taskValidator'] = $this->container->factory(function ($c) {
            return new \Kanboard\Plugin\AhvazTaskFields\Validator\TaskValidator($c);
        });

        // IMPORTANT: AccessMap keeps ONE role per controller/method (last write wins).
        // Register the LOWEST role that should access. Higher roles (manager) are allowed via hierarchy.
        $this->applicationAccessMap->add('DepartmentController', '*', Role::APP_USER);
        $this->applicationAccessMap->add('FormFieldController', '*', Role::APP_USER);

        $this->projectAccessMap->add('DepartmentController', '*', Role::PROJECT_MEMBER);
        $this->projectAccessMap->add('FormFieldController', '*', Role::PROJECT_MEMBER);

        // Task form
        $this->template->hook->attach('template:layout:head', 'AhvazTaskFields:layout/head');
        $this->template->hook->attach('template:task:form:first-column', 'AhvazTaskFields:task/form_extra');

        // Assets
        $this->hook->on('template:layout:css', array('template' => 'plugins/AhvazTaskFields/Asset/task_form.css'));
        $this->hook->on('template:layout:js',  array('template' => 'plugins/AhvazTaskFields/Asset/task_form.js'));

        // Org Structure links
        $this->template->setTemplateOverride('HierarchicalRoles:project/roles', 'AhvazTaskFields:org/roles');

        // Routes
        $this->route->addRoute('/project/:project_id/departments',                      'DepartmentController', 'index',  'AhvazTaskFields');
        $this->route->addRoute('/project/:project_id/department/create',                'DepartmentController', 'create', 'AhvazTaskFields');
        $this->route->addRoute('/project/:project_id/department/edit/:department_id',   'DepartmentController', 'edit',   'AhvazTaskFields');
        $this->route->addRoute('/project/:project_id/department/remove/:department_id', 'DepartmentController', 'remove', 'AhvazTaskFields');
        $this->route->addRoute('/project/:project_id/departments/json',                 'DepartmentController', 'json',   'AhvazTaskFields');
        $this->route->addRoute('/project/:project_id/form-fields',                      'FormFieldController', 'index',          'AhvazTaskFields');
        $this->route->addRoute('/project/:project_id/form-fields/toggle',               'FormFieldController', 'toggle',         'AhvazTaskFields');
        $this->route->addRoute('/project/:project_id/form-fields/visibility.json',      'FormFieldController', 'visibilityJson', 'AhvazTaskFields');
        $this->route->addRoute('/ahvaz/project-form-meta', 'FormFieldController', 'projectFormMeta', 'AhvazTaskFields');
        $this->route->addRoute('/ahvaz/project-list', 'FormFieldController', 'projectList', 'AhvazTaskFields');

        $this->helper->register('taskFieldHelper', '\Kanboard\Plugin\AhvazTaskFields\Helper\TaskFieldHelper');

        $this->dispatcher->addSubscriber(new TaskSubscriber($this->container));

        // Default Start Date = today (actual value, not empty placeholder)
        // Kanboard Hook::merge() only passes $params to the listener, e.g.
        // array('default_values' => $values) — so the argument MUST be named $default_values
        // (PHP 8 named args). Return merged fields; Hook merges them into form values.
        $this->hook->on('controller:task-creation:form:default', function (array $default_values) {
            if (empty($default_values['date_started'])) {
                $default_values['date_started'] = time();
            }
            return $default_values;
        });

        // Accept project_id from form (do not force URL project only)
        $this->hook->on('model:task:creation:prepare', function (array &$values) {
            $posted = array();
            try {
                $posted = $this->request->getValues();
            } catch (\Exception $e) {
                $posted = array();
            }
            if (!empty($posted['project_id'])) {
                $pid = (int) $posted['project_id'];
                if ($pid > 0) {
                    $values['project_id'] = $pid;
                }
            }
            // Ensure column/swimlane belong to selected project
            $pid = isset($values['project_id']) ? (int) $values['project_id'] : 0;
            if ($pid > 0) {
                try {
                    $cols = $this->columnModel->getList($pid);
                    $colId = isset($values['column_id']) ? (int) $values['column_id'] : 0;
                    if ($colId <= 0 || !isset($cols[$colId])) {
                        foreach ($cols as $cid => $title) {
                            if ($cid !== '' && (int)$cid > 0) {
                                $values['column_id'] = (int) $cid;
                                break;
                            }
                        }
                    }
                    $sw = $this->swimlaneModel->getList($pid, false, true);
                    $swId = isset($values['swimlane_id']) ? (int) $values['swimlane_id'] : 0;
                    if ($swId <= 0 || !isset($sw[$swId])) {
                        foreach ($sw as $sid => $title) {
                            if ($sid !== '' && (int)$sid > 0) {
                                $values['swimlane_id'] = (int) $sid;
                                break;
                            }
                        }
                    }
                } catch (\Exception $e) {
                }
            }
        });

        // After create: push Definition of Done textarea into DefinitionOfDone plugin rows
        $this->hook->on('model:task:creation:aftersave', function ($taskId) {
            $taskId = (int) $taskId;
            if ($taskId <= 0) {
                return;
            }
            $posted = array();
            try {
                $posted = $this->request->getValues();
            } catch (\Exception $e) {
                return;
            }
            $text = isset($posted['definition_of_done']) ? trim((string) $posted['definition_of_done']) : '';
            if ($text === '') {
                return;
            }
            // 1) Column on tasks (legacy / Ahvaz)
            try {
                $this->db->table(\Kanboard\Model\TaskModel::TABLE)
                    ->eq('id', $taskId)
                    ->update(array('definition_of_done' => $text));
            } catch (\Exception $e) {
            }
            // 2) DefinitionOfDone plugin checklist table
            try {
                if (isset($this->definitionOfDoneModel) && is_object($this->definitionOfDoneModel)) {
                    $title = function_exists('mb_substr') ? mb_substr($text, 0, 120, 'UTF-8') : substr($text, 0, 120);
                    $this->definitionOfDoneModel->save(array(
                        'task_id'  => $taskId,
                        'title'    => $title !== '' ? $title : 'Definition of Done',
                        'text'     => $text,
                        'status'   => 0,
                        'position' => 1,
                    ), false);
                } else {
                    // Fallback direct insert if plugin model not wired into container
                    $this->db->table('definition_of_done')->insert(array(
                        'task_id'  => $taskId,
                        'title'    => (function_exists('mb_substr') ? mb_substr($text, 0, 120, 'UTF-8') : substr($text, 0, 120)),
                        'text'     => $text,
                        'status'   => 0,
                        'position' => 1,
                    ));
                }
            } catch (\Exception $e) {
            }
        });


    }

    public function onTaskSave($event)
    {
        $taskId = isset($event['task_id']) ? $event['task_id'] : (isset($event['task']['id']) ? $event['task']['id'] : null);
        if (!$taskId) {
            return;
        }
        $values = $this->request->getValues();
        if (array_key_exists('definition_of_done', $values)) {
            $this->db->table(TaskModel::TABLE)
                ->eq('id', $taskId)
                ->update(array('definition_of_done' => $values['definition_of_done']));
        }
    }

    
    public function onStartup()
    {
        Translator::load($this->languageModel->getCurrentLanguage(), __DIR__ . '/Locale');
    }

    public function getClasses()
    {
        return array(
            'Plugin\AhvazTaskFields\Model' => array(
                'DepartmentModel',
                'FormFieldModel',
            ),
            'Plugin\AhvazTaskFields\Helper' => array(
                'TaskFieldHelper',
            ),
        );
    }

    public function getPluginName() { return 'Ahvaz Task Fields'; }
    public function getPluginDescription() { return 'DoD + Reference + Departments + Form field visibility'; }
    public function getPluginAuthor() { return 'Ahvaz005 Team'; }
    public function getPluginVersion() { return '1.2.5'; }
    public function getCompatibleVersion() { return '>=1.2.20'; }
}
