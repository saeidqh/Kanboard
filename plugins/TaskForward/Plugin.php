<?php

namespace Kanboard\Plugin\TaskForward;

use Kanboard\Core\Plugin\Base;
use Kanboard\Core\Translator;
use Kanboard\Plugin\TaskForward\Model\TaskParticipantModel;
use Kanboard\Plugin\TaskForward\Model\TaskForwardChainModel;

/**
 * Task Forward – hierarchical forward, participants, timeline hooks.
 * Visibility (creator|owner|participants) is in HierarchicalRoleHelper (patched).
 * Works with HierarchicalRoles (is_virtual) and ManualProgress (accept_progress).
 */
class Plugin extends Base
{
    public function initialize()
    {
        $this->helper->register('transferHelper', '\Kanboard\Plugin\TaskForward\Helper\TransferHelper');
        $this->container['taskParticipantModel'] = $this->container->factory(function ($c) {
            return new TaskParticipantModel($c);
        });
        $this->container['transferLogModel'] = $this->container->factory(function ($c) {
            return new \Kanboard\Plugin\TaskForward\Model\TransferLogModel($c);
        });
        $this->container['taskForwardChainModel'] = $this->container->factory(function ($c) {
            return new TaskForwardChainModel($c);
        });

        $this->route->addRoute('/task-forward/show/:task_id', 'TaskForwardController', 'show', 'TaskForward');
        $this->route->addRoute('/task-forward/save/:task_id', 'TaskForwardController', 'save', 'TaskForward');
        $this->route->addRoute('/task-forward/chain/:task_id', 'TaskForwardController', 'chain', 'TaskForward');
        $this->route->addRoute('/task-forward/return/:task_id', 'TaskForwardController', 'returnTransfer', 'TaskForward');

        $this->template->hook->attach('template:task:sidebar:actions', 'TaskForward:task/sidebar_action');
        $this->template->hook->attach('template:task:sidebar:actions', 'TaskForward:task/return_button');
        // Red Forward button on blue task summary header
        // Forward button is rendered next to Priority in ManualProgress:task/priority_chip (same <li>).
        // Keep sidebar action for convenience:
        // (header_forward_button hook disabled to avoid a second button)
        $this->template->hook->attach('template:task:details:second-column', 'TaskForward:task/chain_summary');
        $this->template->hook->attach('template:board:task:footer', 'TaskForward:board/forward_badge');

        $this->hook->on('template:layout:css', array('template' => 'plugins/TaskForward/Assets/css/forward.css'));

        $this->container['dispatcher']->addListener('task.create', function ($event) {
            $this->onTaskCreateOrAssign($event, 'create');
        });
        $this->container['dispatcher']->addListener('task.update', function ($event) {
            $this->onTaskCreateOrAssign($event, 'update');
        });
        $this->container['dispatcher']->addListener('task.assignee_change', function ($event) {
            $this->onTaskCreateOrAssign($event, 'assignee_change');
        });
    }

    protected function onTaskCreateOrAssign($event, $source)
    {
        $taskId = 0;
        $task = null;

        if (method_exists($event, 'getTaskId')) {
            $taskId = (int) $event->getTaskId();
        }
        if (method_exists($event, 'getTask')) {
            $task = $event->getTask();
            if (!$taskId && is_array($task) && isset($task['id'])) {
                $taskId = (int) $task['id'];
            }
        }
        if ($taskId <= 0) {
            return;
        }

        if (!$task || !is_array($task)) {
            $task = $this->taskFinderModel->getById($taskId);
        }
        if (empty($task)) {
            return;
        }

        $projectId = (int) $task['project_id'];
        $now = time();
        $pm = $this->taskParticipantModel;

        if (!empty($task['creator_id'])) {
            $pm->add((int) $task['id'], $projectId, (int) $task['creator_id'], 'creator', $now);
        }
        if (!empty($task['owner_id'])) {
            $pm->add((int) $task['id'], $projectId, (int) $task['owner_id'], 'assignee', $now);
        }

        $currentUser = (int) $this->userSession->getId();
        if ($currentUser > 0) {
            $pm->add((int) $task['id'], $projectId, $currentUser, 'forwarder', $now);
        }
    }

    public function onStartup()
    {
        Translator::load($this->languageModel->getCurrentLanguage(), __DIR__ . '/Locale');
    }

    public function getClasses()
    {
        return array(
            'Plugin\TaskForward\Model' => array(
                'TaskParticipantModel',
                'TaskForwardChainModel',
            ),
        );
    }

    public function getPluginName()
    {
        return 'Task Forward';
    }

    public function getPluginDescription()
    {
        return 'Hierarchical task forward by org structure, participant board visibility, and forward timeline.';
    }

    public function getPluginAuthor()
    {
        return 'Ahvaz005 Team';
    }

    public function getPluginVersion()
    {
        return '1.1.0';
    }

    public function getPluginHomepage()
    {
        return 'https://github.com/saeidqh/Kanboard';
    }

    public function getCompatibleVersion()
    {
        return '>=1.2.20';
    }

    public function getApplicationAccess()
    {
        return array(
            'TaskForwardController' => 'app-user',
        );
    }
}
