<?php
namespace Kanboard\Plugin\SearchableDropdowns;

use Kanboard\Core\Plugin\Base;

class Plugin extends Base
{
    public function initialize()
    {
        $this->hook->on('template:layout:css', array('template' => 'plugins/SearchableDropdowns/Assets/css/searchable.css'));
        $this->hook->on('template:layout:js', array('template' => 'plugins/SearchableDropdowns/Assets/js/searchable.js'));
    }

    public function getPluginName() { return 'Searchable Dropdowns'; }
    public function getPluginDescription() { return 'Add type-to-search on select dropdowns across Kanboard (including modals).'; }
    public function getPluginAuthor() { return 'Custom'; }
    public function getPluginVersion() { return '1.4.0'; }
    public function getCompatibleVersion() { return '>=1.2.20'; }
}
