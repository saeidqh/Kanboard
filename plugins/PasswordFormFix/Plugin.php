<?php
namespace Kanboard\Plugin\PasswordFormFix;

use Kanboard\Core\Plugin\Base;

/**
 * Clean stacked layout for Change Password form (fixes theme horizontal mess).
 */
class Plugin extends Base
{
    public function initialize()
    {
        $this->template->setTemplateOverride('user_credential/password', 'PasswordFormFix:user_credential/password');
        $this->hook->on('template:layout:css', array(
            'template' => 'plugins/PasswordFormFix/Asset/css/password_form.css',
        ));
    }

    public function getPluginName() { return 'Password Form Fix'; }
    public function getPluginDescription() { return 'Clean vertical layout for password modification form'; }
    public function getPluginAuthor() { return 'Saeid'; }
    public function getPluginVersion() { return '1.0.0'; }
    public function getCompatibleVersion() { return '>=1.2.20'; }
}
