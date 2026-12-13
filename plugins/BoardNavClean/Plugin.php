<?php
namespace Kanboard\Plugin\BoardNavClean;

use Kanboard\Core\Plugin\Base;

class Plugin extends Base
{
    public function initialize()
    {
        $this->hook->on('template:layout:css', array('template' => 'plugins/BoardNavClean/Assets/css/board_nav.css'));
        $this->hook->on('template:layout:js', array('template' => 'plugins/BoardNavClean/Assets/js/board_nav.js'));
    }

    public function getPluginName() { return 'Board Nav Clean'; }
    public function getPluginDescription()
    {
        return 'Clean project board header: secondary views in a More menu, larger search box.';
    }
    public function getPluginAuthor() { return 'Custom'; }
    public function getPluginVersion() { return '1.1.0'; }
    public function getCompatibleVersion() { return '>=1.2.20'; }
}
