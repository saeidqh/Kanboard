<?php

namespace Kanboard\Plugin\HierarchicalRoles;

use Kanboard\Core\Plugin\Base;
use Kanboard\Core\Translator;
use Kanboard\Model\TaskModel;
use Kanboard\Plugin\HierarchicalRoles\Helper\HierarchicalRoleHelper;

class Plugin extends Base
{
    public function initialize()
    {
        // Register helper
        $this->helper->register('hierarchicalRoleHelper', '\Kanboard\Plugin\HierarchicalRoles\Helper\HierarchicalRoleHelper');

        // Replace core Task helper so Assignee field = Role + Person (no duplicate core field)
        $this->helper->register('task', '\Kanboard\Plugin\HierarchicalRoles\Helper\HierarchicalTaskHelper');
        // Enforce creator-or-virtual edit rule on all task updates
        $this->helper->register('projectRole', '\Kanboard\Plugin\HierarchicalRoles\Helper\HierarchicalProjectRoleHelper');

        // Auto-fill tasks.department_id from assigned hierarchical role (owner_role_id)
        $fillDepartment = function (array &$values) {
            $roleId = 0;
            if (isset($_POST['owner_role_id']) && $_POST['owner_role_id'] !== '') {
                $roleId = (int) $_POST['owner_role_id'];
            } elseif (!empty($values['owner_role_id'])) {
                $roleId = (int) $values['owner_role_id'];
            }
            if ($roleId <= 0) {
                return;
            }
            try {
                $role = $this->db->table('plugin_hierarchical_roles')->eq('id', $roleId)->findOne();
                if ($role && !empty($role['department_id'])) {
                    $values['department_id'] = (int) $role['department_id'];
                }
            } catch (\Exception $e) {
            }
        };
        $this->hook->on('model:task:creation:prepare', $fillDepartment);
        $this->hook->on('model:task:modification:prepare', $fillDepartment);



        // Close task = same rule as edit (creator / admin / virtual only)
        $this->container['taskStatusModel'] = $this->container->factory(function ($c) {
            return new \Kanboard\Plugin\HierarchicalRoles\Model\RestrictedTaskStatusModel($c);
        });

        // Assets (both hook styles for compatibility)
        $this->hook->on('template:layout:css', array('template' => 'plugins/HierarchicalRoles/Asset/css/hr_context.css'));
        $this->hook->on('template:layout:css', array('template' => 'plugins/HierarchicalRoles/Asset/css/hr_restrict.css'));
        $this->hook->on('template:layout:js', array('template' => 'plugins/HierarchicalRoles/Asset/js/role_context.js'));
        $this->hook->on('template:layout:js', array('template' => 'plugins/HierarchicalRoles/Asset/js/hr_restrict.js'));
        if (isset($this->helper->asset)) {
            try {
                $this->helper->asset->css('plugins/HierarchicalRoles/Asset/css/hr_context.css');
                $this->helper->asset->css('plugins/HierarchicalRoles/Asset/css/hr_restrict.css');
                $this->helper->asset->js('plugins/HierarchicalRoles/Asset/js/role_context.js');
                $this->helper->asset->js('plugins/HierarchicalRoles/Asset/js/hr_restrict.js');
            } catch (Exception $e) {}
        }

        // Routes for context + AJAX users
        $this->route->addRoute('/hr/context', 'HierarchicalRoleController', 'setContext', 'HierarchicalRoles');
        $this->route->addRoute('/hr/users-in-role', 'HierarchicalRoleController', 'usersInRole', 'HierarchicalRoles');
        $this->route->addRoute('/hr/assignable-targets', 'HierarchicalRoleController', 'assignableTargets', 'HierarchicalRoles');

        // Role+Project header switcher DISABLED – restore core project selector
        // (only projects the user is a member of, like stock Kanboard)
        // $this->template->setTemplateOverride('header/board_selector', 'HierarchicalRoles:header/board_selector');
        // $this->template->hook->attach('template:layout:top', 'HierarchicalRoles:header/context_force');

        // Override core model: assignable users + project user lists (search filters)
        $this->container['projectUserRoleModel'] = $this->container->factory(function ($c) {
            return new \Kanboard\Plugin\HierarchicalRoles\Model\FilteredProjectUserRoleModel($c);
        });

        // Template overrides: module access
        $this->template->setTemplateOverride('project_header/dropdown', 'HierarchicalRoles:project_header/dropdown');
        $this->template->setTemplateOverride('analytic/layout', 'HierarchicalRoles:analytic/layout');

        // Scope core analytics
        $this->container['userDistributionAnalytic'] = $this->container->factory(function ($c) {
            return new \Kanboard\Plugin\HierarchicalRoles\Analytic\ScopedUserDistributionAnalytic($c);
        });
        $this->container['taskDistributionAnalytic'] = $this->container->factory(function ($c) {
            return new \Kanboard\Plugin\HierarchicalRoles\Analytic\ScopedTaskDistributionAnalytic($c);
        });

        // ---- Board / list / dashboard visibility ----
        // Official Kanboard reference hook: alters query before board is rendered
        $container = $this->container;
        $this->hook->on('formatter:board:query', function (\PicoDb\Table &$query) use ($container) {
            $helper = new HierarchicalRoleHelper($container);
            $ctx = $helper->getActiveContext();
            $projectId = 0;
            if (isset($container['request'])) {
                $projectId = (int) $container['request']->getIntegerParam('project_id', 0);
            }
            if (!empty($ctx['mode']) && $ctx['mode'] === 'role' && !empty($ctx['role_id'])) {
                // Specific Role + Project cartable
                $helper->applyBoardVisibilityRoleContext(
                    $query,
                    !empty($ctx['project_id']) ? (int) $ctx['project_id'] : $projectId,
                    (int) $ctx['role_id']
                );
            } else {
                // Default All: every role/project of the user
                $helper->applyBoardVisibilityAllContexts($query);
            }
        });

        $this->hook->on('pagination:dashboard:task:query', function (\PicoDb\Table &$query) use ($container) {
            $helper = new HierarchicalRoleHelper($container);
            $ctx = $helper->getActiveContext();
            if (!empty($ctx['mode']) && $ctx['mode'] === 'role' && !empty($ctx['role_id'])) {
                $helper->applyBoardVisibilityRoleContext(
                    $query,
                    !empty($ctx['project_id']) ? (int) $ctx['project_id'] : 0,
                    (int) $ctx['role_id']
                );
            } else {
                $helper->applyBoardVisibilityAllContexts($query);
            }
        });

        // Project menu entry
        $this->template->hook->attach('template:project:dropdown', 'HierarchicalRoles:project/dropdown');
        $this->template->hook->attach('template:project-header:view-switcher', 'HierarchicalRoles:project/header');
        $this->template->hook->attach('template:project:sidebar', 'HierarchicalRoles:project/sidebar');

        // Task create / edit: Role + Person assignee
        // Assignee is replaced via HierarchicalTaskHelper::renderAssigneeField (not a form hook)

        // Persist owner_role_id only – never write owner_role_key (not a DB column)
        $stripRoleKey = function (array &$values) {
            // Form-only fields — MUST NOT be written to tasks table
            unset(
                $values['owner_role_key'],
                $values['hr_role_key'],
                $values['hr_owner_role_key'],
                $values['hr_acting_as'],   // Create-as-role selector (not a DB column)
                $values['files'],
                $values['screenshot'],
                $values['another_task'],
                $values['duplicate_multiple_projects'],
                $values['csrf'],
                $values['csrf_token']
            );
            if (isset($_POST['owner_role_id']) && $_POST['owner_role_id'] !== '') {
                $values['owner_role_id'] = (int) $_POST['owner_role_id'];
            } elseif (!empty($_POST['owner_role_key']) && strpos($_POST['owner_role_key'], ':') !== false) {
                $parts = explode(':', $_POST['owner_role_key']);
                $values['owner_role_id'] = (int) $parts[1];
            }
            if (array_key_exists('owner_role_id', $values) && $values['owner_role_id'] === '') {
                $values['owner_role_id'] = null;
            }
        };
        $this->hook->on('model:task:creation:prepare', $stripRoleKey);
        $this->hook->on('model:task:modification:prepare', $stripRoleKey);

        // Task edit restriction: only creator or is_virtual=1 (documented in canEditTaskContent)
        $this->hook->on('model:task:modification:prepare', function (array &$values) {
            $taskId = 0;
            if (!empty($values['id'])) {
                $taskId = (int) $values['id'];
            } elseif (!empty($_POST['id'])) {
                $taskId = (int) $_POST['id'];
            } elseif (isset($this->request)) {
                $taskId = (int) $this->request->getIntegerParam('task_id', 0);
            }
            if ($taskId <= 0) {
                return;
            }
            $task = $this->taskFinderModel->getById($taskId);
            if (!$task) {
                return;
            }
            $helper = new \Kanboard\Plugin\HierarchicalRoles\Helper\HierarchicalRoleHelper($this->container);
            if (!$helper->canEditTaskContent($task)) {
                throw new \RuntimeException(t('Only the task creator or a Virtual role may edit this task'));
            }
        });

        // Hide Edit + Close when not allowed (UI). Server: canUpdateTask + RestrictedTaskStatusModel
        $this->template->hook->attach('template:task:sidebar:actions', 'HierarchicalRoles:task/restrict_edit');
        $this->template->hook->attach('template:task:details:first-column', 'HierarchicalRoles:task/restrict_edit');
        $this->template->hook->attach('template:task:show:before-description', 'HierarchicalRoles:task/restrict_edit');
        $this->template->hook->attach('template:task:details:bottom', 'HierarchicalRoles:task/restrict_edit');
        $this->template->hook->attach('template:layout:bottom', 'HierarchicalRoles:task/restrict_edit_global');



    }

    public function onStartup()
    {
        Translator::load($this->languageModel->getCurrentLanguage(), __DIR__ . '/Locale');
    }

    public function getApplicationAccess()
    {
        // Allow any logged-in user to switch Role+Project context and AJAX helpers
        return array(
            'HierarchicalRoleController' => 'app-user',
        );
    }


    /**
     * Register helpers via Loader (runs before initialize).
     * Prevents "Identifier hierarchicalRoleHelper is not defined".
     */
    public function getHelpers()
    {
        return array(
            'Plugin\HierarchicalRoles\Helper' => array(
                'HierarchicalRoleHelper',
                'HierarchicalTaskHelper',
                'HierarchicalProjectRoleHelper',
            )
        );
    }

    public function getPluginName()
    {
        return 'Hierarchical Roles';
    }

    public function getPluginDescription()
    {
        return 'Organizational hierarchy with multi-role, cross-project related roles, role context (All + specific), and action-permission catalog.';
    }

    public function getPluginAuthor()
    {
        return 'Ahvaz005 Team';
    }

    public function getPluginVersion()
    {
        return '2.1.7';
    }

    public function getPluginHomepage()
    {
        return 'https://github.com/saeidqh/Kanboard';
    }

    public function getCompatibleVersion()
    {
        return '>=1.2.20';
    }
}
