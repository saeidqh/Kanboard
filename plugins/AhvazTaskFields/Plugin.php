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
        // Also stash Definition of Done so aftersave can push it into DefinitionOfDone plugin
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

            // Stash DoD text (from values or raw POST) for aftersave
            $dod = '';
            if (isset($values['definition_of_done'])) {
                $dod = trim((string) $values['definition_of_done']);
            } elseif (isset($posted['definition_of_done'])) {
                $dod = trim((string) $posted['definition_of_done']);
            }
            $this->container['ahvaz_pending_dod'] = $dod;

            // Always remove from task insert payload — DoD is stored in definition_of_done
            // table (and optionally tasks.definition_of_done via aftersave update).
            // Leaving unknown/extra fields in persist can break task creation on strict MySQL.
            unset($values['definition_of_done']);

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

        // After create: push Definition of Done into DefinitionOfDone plugin table + optional tasks column
        $this->hook->on('model:task:creation:aftersave', function ($taskId) {
            $taskId = (int) $taskId;
            if ($taskId <= 0) {
                return;
            }

            $text = '';
            if (!empty($this->container['ahvaz_pending_dod'])) {
                $text = trim((string) $this->container['ahvaz_pending_dod']);
            }
            if ($text === '') {
                try {
                    $posted = $this->request->getValues();
                    $text = isset($posted['definition_of_done']) ? trim((string) $posted['definition_of_done']) : '';
                } catch (\Exception $e) {
                    $text = '';
                }
            }
            // Clear stash
            try { unset($this->container['ahvaz_pending_dod']); } catch (\Exception $e) {}

            if ($text === '') {
                return;
            }

            $this->persistDefinitionOfDone($taskId, $text);
        });
    }

    /**
     * Write Definition of Done into:
     *  1) definition_of_done table (DefinitionOfDone plugin checklist — shown on task detail)
     *  2) tasks.definition_of_done column if present (legacy / Ahvaz)
     */
    public function persistDefinitionOfDone($taskId, $text)
    {
        $taskId = (int) $taskId;
        $text = trim((string) $text);
        if ($taskId <= 0 || $text === '') {
            return false;
        }

        $title = function_exists('mb_substr') ? mb_substr($text, 0, 120, 'UTF-8') : substr($text, 0, 120);
        if ($title === '') {
            $title = 'Definition of Done';
        }

        $ok = false;

        // 1) Preferred: DefinitionOfDone plugin model
        try {
            if (isset($this->definitionOfDoneModel) && is_object($this->definitionOfDoneModel)) {
                // Avoid duplicate if already inserted for this task with same text
                $existing = array();
                try {
                    $existing = $this->definitionOfDoneModel->getAll($taskId);
                } catch (\Exception $e) {
                    $existing = array();
                }
                $already = false;
                if (is_array($existing)) {
                    foreach ($existing as $row) {
                        if (isset($row['text']) && trim((string) $row['text']) === $text) {
                            $already = true;
                            break;
                        }
                    }
                }
                if (!$already) {
                    $position = is_array($existing) ? (count($existing) + 1) : 1;
                    $this->definitionOfDoneModel->save(array(
                        'task_id'  => $taskId,
                        'title'    => $title,
                        'text'     => $text,
                        'status'   => 0,
                        'position' => $position,
                    ), false);
                }
                $ok = true;
            }
        } catch (\Exception $e) {
            $ok = false;
        }

        // 2) Direct insert into definition_of_done (works even if model not wired)
        if (!$ok) {
            try {
                $count = $this->db->table('definition_of_done')->eq('task_id', $taskId)->count();
                // Skip if identical text already present
                $dup = $this->db->table('definition_of_done')
                    ->eq('task_id', $taskId)
                    ->eq('text', $text)
                    ->exists();
                if (!$dup) {
                    $this->db->table('definition_of_done')->insert(array(
                        'task_id'  => $taskId,
                        'title'    => $title,
                        'text'     => $text,
                        'status'   => 0,
                        'position' => ((int) $count) + 1,
                    ));
                }
                $ok = true;
            } catch (\Exception $e) {
                $ok = false;
            }
        }

        // 3) Optional column on tasks
        try {
            $this->db->table(\Kanboard\Model\TaskModel::TABLE)
                ->eq('id', $taskId)
                ->update(array('definition_of_done' => $text));
        } catch (\Exception $e) {
        }

        return $ok;
    }

    public function onTaskSave($event)
    {
        $taskId = isset($event['task_id']) ? $event['task_id'] : (isset($event['task']['id']) ? $event['task']['id'] : null);
        if (!$taskId) {
            return;
        }
        $values = $this->request->getValues();
        if (array_key_exists('definition_of_done', $values)) {
            $this->persistDefinitionOfDone((int) $taskId, (string) $values['definition_of_done']);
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
    public function getPluginVersion() { return '1.2.8'; }
    public function getCompatibleVersion() { return '>=1.2.20'; }
}
