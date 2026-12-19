<?php
namespace Kanboard\Plugin\ContextualBidi;

use Kanboard\Core\Plugin\Base;

class Plugin extends Base
{
    public function initialize()
    {
        $this->hook->on('template:layout:css', array('template' => 'plugins/ContextualBidi/Assets/css/content-bidi.css'));
        $this->hook->on('template:layout:js', array('template' => 'plugins/ContextualBidi/Assets/js/content-bidi.js'));
    }
    public function getPluginName() { return 'ContextualBidi'; }
    public function getPluginDescription() { return 'Context-aware Persian/English direction for user content, editors and AJAX-rendered views.'; }
    public function getPluginVersion() { return '1.0.0'; }
    public function getPluginAuthor() { return 'IPC'; }
    public function getCompatibleVersion() { return '>=1.2.20'; }
}
