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

        // Assets (both hook styles for compatibility)
        $this->hook->on('template:layout:css', array('template' => 'plugins/HierarchicalRoles/Asset/css/hr_context.css'));
        $this->hook->on('template:layout:js', array('template' => 'plugins/HierarchicalRoles/Asset/js/role_context.js'));
        if (isset($this->helper->asset)) {
            try {
                $this->helper->asset->css('plugins/HierarchicalRoles/Asset/css/hr_context.css');
                $this->helper->asset->js('plugins/HierarchicalRoles/Asset/js/role_context.js');
            } catch (Exception $e) {}
        }

        // Routes for context + AJAX users
        $this->route->addRoute('/hr/context', 'HierarchicalRoleController', 'setContext', 'HierarchicalRoles');
        $this->route->addRoute('/hr/users-in-role', 'HierarchicalRoleController', 'usersInRole', 'HierarchicalRoles');

        // Context bar on board / dashboard
        $this->template->hook->attach('template:project-header:view-switcher-before', 'HierarchicalRoles:context/bar');
        $this->template->hook->attach('template:dashboard:show:before-sidebar', 'HierarchicalRoles:context/bar');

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
            if (!empty($ctx['mode']) && $ctx['mode'] === 'all') {
                // Default: show tasks across all roles of the user
                $helper->applyBoardVisibilityAllContexts($query);
            } else {
                $projectId = null;
                if (isset($container['request'])) {
                    $projectId = (int) $container['request']->getIntegerParam('project_id', 0) ?: null;
                }
                $helper->applyBoardVisibilityToQuery($query, $projectId);
            }
        });

        $this->hook->on('pagination:dashboard:task:query', function (\PicoDb\Table &$query) use ($container) {
            $helper = new HierarchicalRoleHelper($container);
            $helper->applyBoardVisibilityToQuery($query, null);
        });

        // Project menu entry
        $this->template->hook->attach('template:project:dropdown', 'HierarchicalRoles:project/dropdown');
        $this->template->hook->attach('template:project-header:view-switcher', 'HierarchicalRoles:project/header');
        $this->template->hook->attach('template:project:sidebar', 'HierarchicalRoles:project/sidebar');

        // Task create / edit: Role + Person assignee
        $this->template->hook->attach('template:task:form:first-column', 'HierarchicalRoles:task/form_role_assignee');

        // Persist owner_role_id from form (create + update)
        $this->hook->on('model:task:creation:prepare', function (array &$values) {
            if (isset($_POST['owner_role_id']) && $_POST['owner_role_id'] !== '') {
                $values['owner_role_id'] = (int) $_POST['owner_role_id'];
            } elseif (isset($_POST['owner_role_key']) && strpos($_POST['owner_role_key'], ':') !== false) {
                $parts = explode(':', $_POST['owner_role_key']);
                $values['owner_role_id'] = (int) $parts[1];
            }
            if (isset($_POST['owner_id'])) {
                $values['owner_id'] = (int) $_POST['owner_id'];
            }
        });
        $this->hook->on('model:task:modification:prepare', function (array &$values) {
            if (isset($_POST['owner_role_id']) && $_POST['owner_role_id'] !== '') {
                $values['owner_role_id'] = (int) $_POST['owner_role_id'];
            } elseif (isset($_POST['owner_role_key']) && strpos($_POST['owner_role_key'], ':') !== false) {
                $parts = explode(':', $_POST['owner_role_key']);
                $values['owner_role_id'] = (int) $parts[1];
            }
        });


    }

    public function onStartup()
    {
        Translator::load($this->languageModel->getCurrentLanguage(), __DIR__ . '/Locale');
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
        return '4.0.0';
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
