<?php
namespace Kanboard\Plugin\TaskHold;

use Kanboard\Core\Plugin\Base;
use Kanboard\Core\Security\Role;
use Kanboard\Core\Translator;
use Kanboard\Model\TaskModel;

class Plugin extends Base
{
    public function initialize()
    {
        $this->helper->register('holdDetails', '\\Kanboard\\Plugin\\TaskHold\\Helper\\HoldDetailsHelper');
        $this->container['taskHoldModel'] = $this->container->factory(function ($c) {
            return new Model\TaskHoldModel($c);
        });
        $this->container['taskPositionModel'] = $this->container->factory(function ($c) {
            return new Model\HoldPositionModel($c);
        });
        $this->applicationAccessMap->add('TaskHoldController', array('report', 'show'), Role::APP_USER);
        $this->projectAccessMap->add('TaskHoldController', array('report', 'show'), Role::PROJECT_MEMBER);
        $this->route->addRoute('/task-hold/show/:hold_id', 'TaskHoldController', 'show', 'TaskHold');
        $this->route->addRoute('/task-hold/report', 'TaskHoldController', 'report', 'TaskHold');
        $this->template->hook->attach('template:task:show:before-description', 'TaskHold:task/hold_links');
        $this->template->hook->attach('template:project-header:view-switcher', 'TaskHold:layout/project_link');
        $this->template->hook->attach('template:dashboard:sidebar', 'TaskHold:layout/dashboard_link');
        $this->template->hook->attach('template:board:column:header', 'TaskHold:board/column_marker');
        $this->hook->on('template:layout:css', array('template' => 'plugins/TaskHold/Asset/css/hold.css'));
        $this->hook->on('template:layout:js', array('template' => 'plugins/TaskHold/Asset/js/hold.js'));

        $this->hook->on('template:layout:js', array('template' => 'plugins/TaskHold/Asset/js/hold-duration.js'));

        // Native task closing ends a running hold, including closure in-place.
        $plugin = $this;
        $this->dispatcher->addListener(TaskModel::EVENT_CLOSE, function ($event) use ($plugin) {
            $id = (int) $event->getTaskId();
            if ($id > 0) {
                $plugin->taskHoldModel->releaseActiveByTask($id);
            }
        });
    }
    public function onStartup()
    {
        Translator::load($this->languageModel->getCurrentLanguage(), __DIR__.'/Locale');
    }
    public function getPluginName() { return 'Task Hold'; }
    public function getPluginDescription() { return 'Require reason before entering Hold; record each hold period and duration.'; }
    public function getPluginAuthor() { return 'Saeid'; }
    public function getPluginVersion() { return '2.1.1'; }
    public function getCompatibleVersion() { return '>=1.2.20'; }
}
