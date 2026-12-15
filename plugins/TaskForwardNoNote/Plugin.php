<?php

namespace Kanboard\Plugin\TaskForwardNoNote;

use Kanboard\Core\Plugin\Base;

/**
 * Hides the optional Note field on Task Forward form (modal).
 * Works immediately via CSS; also ship patched template for a clean HTML source.
 */
class Plugin extends Base
{
    public function initialize()
    {
        $this->hook->on('template:layout:css', array(
            'template' => 'plugins/TaskForwardNoNote/Assets/css/hide_note.css',
        ));
    }

    public function getPluginName()
    {
        return 'Task Forward No Note';
    }

    public function getPluginDescription()
    {
        return 'Remove/hide the Note field from the Task Forward modal.';
    }

    public function getPluginAuthor()
    {
        return 'SinaEP / Custom';
    }

    public function getPluginVersion()
    {
        return '1.0.0';
    }

    public function getCompatibleVersion()
    {
        return '>=1.2.0';
    }
}
