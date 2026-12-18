<?php

namespace Kanboard\Plugin\SubtaskCompletion;

use Kanboard\Core\Plugin\Base;
use Kanboard\Core\Security\Role;
use Kanboard\Plugin\SubtaskCompletion\Model\CompletionModel;
use Kanboard\Plugin\SubtaskCompletion\Model\AssignedTimeTrackingModel;

class Plugin extends Base
{
    public function initialize()
    {
        $this->helper->register('subtaskCompletion', '\Kanboard\Plugin\SubtaskCompletion\Helper\CompletionHelper');

        $this->container['subtaskCompletionModel'] = $this->container->factory(function ($c) {
            return new CompletionModel($c);
        });

        // The core manual timer controller does not itself verify the assignee.
        $this->container['subtaskTimeTrackingModel'] = $this->container->factory(function ($c) {
            return new AssignedTimeTrackingModel($c);
        });

        $this->applicationAccessMap->add('SubtaskCompletionController', array('complete', 'reopen'), Role::APP_USER);
        $this->projectAccessMap->add('SubtaskCompletionController', array('complete', 'reopen'), Role::PROJECT_MEMBER);

        $this->template->setTemplateOverride('subtask/table', 'SubtaskCompletion:subtask/table');
        $this->template->setTemplateOverride('subtask/timer', 'SubtaskCompletion:subtask/timer');
        $this->hook->on('template:layout:css', array('template' => 'plugins/SubtaskCompletion/Assets/css/completion.css'));
    }

    public function getPluginName()
    {
        return 'SubtaskCompletion';
    }

    public function getPluginDescription()
    {
        return 'Independent Subtask Done / Reopen controls and assignee timer permissions for Kanboard.';
    }

    public function getPluginVersion()
    {
        return '1.1.0';
    }

    public function getPluginAuthor()
    {
        return 'IPC';
    }

    public function getCompatibleVersion()
    {
        return '>=1.2.20';
    }
}
