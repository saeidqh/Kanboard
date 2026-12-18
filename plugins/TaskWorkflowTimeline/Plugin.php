<?php

namespace Kanboard\Plugin\TaskWorkflowTimeline;

use Kanboard\Core\Plugin\Base;

class Plugin extends Base
{
    public function initialize()
    {
        $this->helper->register('taskWorkflowTimeline', '\\Kanboard\\Plugin\\TaskWorkflowTimeline\\Helper\\TimelineHelper');
        $this->helper->register('taskWorkflowBoard', '\\Kanboard\\Plugin\\TaskWorkflowTimeline\\Helper\\BoardIndicatorsHelper');
        // Display-only hooks. The old chain-count badge is replaced, not the card or footer.
        $this->template->hook->attach('template:board:private:task:before-title', 'TaskWorkflowTimeline:board/indicators');
        $this->template->setTemplateOverride('TaskForward:board/forward_badge', 'TaskWorkflowTimeline:board/legacy_badge');
        $this->hook->on('template:layout:css', array('template' => 'plugins/TaskWorkflowTimeline/Assets/css/board-indicators.css'));
        $this->template->hook->attach('template:task:details:bottom', 'TaskWorkflowTimeline:task/timeline');
        $this->hook->on('template:layout:css', array('template' => 'plugins/TaskWorkflowTimeline/Assets/css/timeline.css'));
        $this->hook->on('template:layout:js', array('template' => 'plugins/TaskWorkflowTimeline/Assets/js/timeline.js'));
    }

    public function getPluginName() { return 'Task Workflow Timeline'; }
    public function getPluginDescription() { return 'Read-only task workflow timeline and private board indicators for active forwards and linked requests.'; }
    public function getPluginAuthor() { return 'Custom'; }
    public function getPluginVersion() { return '1.1.2'; }
    public function getCompatibleVersion() { return '>=1.2.20'; }
}
