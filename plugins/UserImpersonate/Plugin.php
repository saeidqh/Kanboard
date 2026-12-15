<?php
namespace Kanboard\Plugin\UserImpersonate;
use Kanboard\Core\Plugin\Base;
class Plugin extends Base
{
    public function initialize()
    {
        $this->template->hook->attach('template:user:sidebar:actions', 'UserImpersonate:user_action');
        $this->template->hook->attach('template:user:dropdown', 'UserImpersonate:user_action');
        $this->template->hook->attach('template:layout:top', 'UserImpersonate:top_banner');
    }
    public function onStartup()
    {
    }
    public function getPluginName() { return 'UserImpersonate'; }
    public function getPluginDescription() { return t('Allow administrators to impersonate (login as) another user temporarily.'); }
    public function getPluginAuthor() { return 'Kanboard Community'; }
    public function getPluginVersion() { return '1.0.0'; }
    public function getPluginHomepage() { return 'https://kanboard.org/plugins/'; }
    public function getCompatibleVersion() { return '>=1.2.0'; }
}
