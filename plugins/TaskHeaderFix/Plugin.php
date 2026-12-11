<?php
namespace Kanboard\Plugin\TaskHeaderFix;

use Kanboard\Core\Plugin\Base;

/**
 * Keep Board/List bar on top of task pages without breaking sidebar layout.
 */
class Plugin extends Base
{
    public function initialize()
    {
        $this->hook->on('template:layout:css', array(
            'template' => 'plugins/TaskHeaderFix/Asset/css/task_header.css',
        ));
    }

    public function getPluginName() { return 'Task Header Fix'; }
    public function getPluginDescription() { return 'Keep Board/List bar on top of task detail without breaking layout'; }
    public function getPluginAuthor() { return 'Saeid'; }
    public function getPluginVersion() { return '1.0.1'; }
    public function getCompatibleVersion() { return '>=1.2.20'; }
}
