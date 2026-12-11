<?php
namespace Kanboard\Plugin\TaskHold;

use Kanboard\Core\Plugin\Base;
use Kanboard\Core\Translator;

class Plugin extends Base
{
    public function initialize()
    {
        $this->container['taskHoldModel'] = $this->container->factory(function ($c) {
            return new Model\TaskHoldModel($c);
        });

        $this->route->addRoute('/task-hold/save', 'TaskHoldController', 'save', 'TaskHold');
        $this->route->addRoute('/task-hold/form/:task_id', 'TaskHoldController', 'form', 'TaskHold');
        $this->route->addRoute('/task-hold/show/:hold_id', 'TaskHoldController', 'show', 'TaskHold');
        $this->route->addRoute('/task-hold/report', 'TaskHoldController', 'report', 'TaskHold');
        $this->route->addRoute('/task-hold/cancel/:task_id', 'TaskHoldController', 'cancel', 'TaskHold');
        $this->route->addRoute('/task-hold/pending', 'TaskHoldController', 'pending', 'TaskHold');

        $this->template->hook->attach('template:task:show:before-description', 'TaskHold:task/hold_links');
        $this->template->hook->attach('template:project-header:view-switcher', 'TaskHold:layout/project_link');
        $this->template->hook->attach('template:dashboard:sidebar', 'TaskHold:layout/dashboard_link');
        $this->template->hook->attach('template:layout:bottom', 'TaskHold:layout/pending_modal');
        $this->template->hook->attach('template:board:column:top', 'TaskHold:board/column_marker');

        $this->hook->on('template:layout:css', array('template' => 'plugins/TaskHold/Asset/css/hold.css'));
        $this->hook->on('template:layout:js', array('template' => 'plugins/TaskHold/Asset/js/hold.js'));

        $plugin = $this;
        $this->container['dispatcher']->addListener('task.move.column', function ($event) use ($plugin) {
            $plugin->onTaskMovedColumn($event);
        });
    }

    /**
     * Match Hold column by title (flexible).
     */
    public function isHoldColumnTitle($title)
    {
        $title = trim(mb_strtolower((string) $title));
        if ($title === '') {
            return false;
        }
        // exact or contains
        $keys = array('hold', 'هولد', 'نگهداری', 'on hold', 'on-hold');
        foreach ($keys as $k) {
            if ($title === $k || mb_strpos($title, $k) !== false) {
                return true;
            }
        }
        return false;
    }

    public function isHoldColumn(array $column)
    {
        return !empty($column['title']) && $this->isHoldColumnTitle($column['title']);
    }

    public function onTaskMovedColumn($event)
    {
        $task = array();
        if (is_object($event) && method_exists($event, 'getTask')) {
            $task = $event->getTask();
        } elseif (is_array($event) && isset($event['task_id'])) {
            $task = $this->taskFinderModel->getById((int) $event['task_id']);
        }
        if (empty($task['id'])) {
            return;
        }

        $taskId = (int) $task['id'];
        $changes = array();
        if (is_object($event) && method_exists($event, 'getChanges')) {
            $changes = $event->getChanges();
        }

        $dstColumnId = 0;
        $srcColumnId = 0;
        if (!empty($changes['dst_column_id'])) {
            $dstColumnId = (int) $changes['dst_column_id'];
        } elseif (!empty($task['column_id'])) {
            $dstColumnId = (int) $task['column_id'];
        }
        if (!empty($changes['src_column_id'])) {
            $srcColumnId = (int) $changes['src_column_id'];
        }

        $dstColumn = $dstColumnId ? $this->columnModel->getById($dstColumnId) : null;
        $srcColumn = $srcColumnId ? $this->columnModel->getById($srcColumnId) : null;

        $movedToHold = $dstColumn && $this->isHoldColumn($dstColumn);
        $leftHold = $srcColumn && $this->isHoldColumn($srcColumn) && !$movedToHold;

        if ($leftHold) {
            $this->taskHoldModel->releaseActiveByTask($taskId);
            $this->taskMetadataModel->remove($taskId, 'hold_pending');
            $this->taskMetadataModel->remove($taskId, 'hold_pending_from_column');
            return;
        }

        if ($movedToHold) {
            $this->taskMetadataModel->save($taskId, array(
                'hold_pending' => '1',
                'hold_pending_from_column' => (string) $srcColumnId,
            ));
        }
    }

    public function onStartup()
    {
        Translator::load($this->languageModel->getCurrentLanguage(), __DIR__ . '/Locale');
    }

    public function getPluginName() { return 'Task Hold'; }
    public function getPluginDescription() { return 'Require reason when moving tasks to Hold column; history, task links, report'; }
    public function getPluginAuthor() { return 'Saeid'; }
    public function getPluginVersion() { return '1.1.0'; }
    public function getCompatibleVersion() { return '>=1.2.20'; }
}
