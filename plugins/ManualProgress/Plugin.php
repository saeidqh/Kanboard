<?php

namespace Kanboard\Plugin\ManualProgress;

use Kanboard\Core\Plugin\Base;
use Kanboard\Core\Translator;

/**
 * Manual Progress 1.4.13
 *
 * - manual_progress  = self-reported (کارشناس / owner فعلی)
 * - accept_progress  = accepted by direct manager
 * - accept_by        = user_id of who set accept_progress
 *
 * Board bar: gray self layer + green accept layer (stacked), both % shown.
 * Done / Close / Leave-Done do NOT force 100% and do NOT change task color.
 */
class Plugin extends Base
{
    const META_PROGRESS = 'manual_progress';
    const META_ACCEPT   = 'accept_progress';
    const META_ACCEPT_BY = 'accept_by';
    const META_ACCEPT_BY_NAME = 'accept_by_name';

    public function initialize()
    {
        $this->helper->register('progressPermission', '\Kanboard\Plugin\ManualProgress\Helper\ProgressPermissionHelper');
        // Priority labels (0=Low..3=Critical). TaskHelper EXTENDS HierarchicalTaskHelper
        // so Assignee person + Role/سمت fields from HierarchicalRoles stay intact.
        $this->helper->register('task', '\Kanboard\Plugin\ManualProgress\Helper\TaskHelper');

        // Override core board footer so dual bar is rendered once (no double bar)
        $this->template->setTemplateOverride('board/task_footer', 'ManualProgress:board/task_footer');
        $this->template->setTemplateOverride('task/details', 'ManualProgress:task/details');

        // Start Date above Due Date on create/edit task forms
        $this->template->setTemplateOverride('task_creation/show', 'ManualProgress:task_creation/show');
        $this->template->setTemplateOverride('task_modification/show', 'ManualProgress:task_modification/show');

        $this->template->hook->attach('template:task:sidebar:information', 'ManualProgress:task/sidebar');
        $this->template->hook->attach('template:task:details:first-column', 'ManualProgress:task/details_bar');
        $this->template->hook->attach('template:task:details:first-column', 'ManualProgress:task/priority_chip');

        $this->hook->on('template:layout:css', array('template' => 'plugins/ManualProgress/Assets/css/progress.css'));
        $this->hook->on('template:layout:css', array('template' => 'plugins/ManualProgress/Assets/css/priority_spectrum.css'));
        $this->hook->on('template:layout:js', array('template' => 'plugins/ManualProgress/Assets/js/progress.js'));

        $this->route->addRoute('/manual-progress/save/:task_id', 'ManualProgressController', 'save', 'ManualProgress');
        $this->route->addRoute('/manual-progress/accept/:task_id', 'ManualProgressController', 'saveAccept', 'ManualProgress');
        $this->route->addRoute('/manual-progress/check/:task_id', 'ManualProgressController', 'check', 'ManualProgress');

        // Strip progress fields from main task form (column does not exist on tasks table)
        $strip = function (array &$values, array &$errors = array()) {
            unset($values['manual_progress'], $values['accept_progress'], $values['accept_by'], $values['accept_by_name']);
        };
        $this->hook->on('controller:task-modification:form:after-validation', $strip);
        $this->hook->on('controller:task-creation:form:after-validation', $strip);
        $this->hook->on('controller:task:form:after-validation', $strip);
        $this->hook->on('model:task:modification:form:after-validation', $strip);
        $this->hook->on('model:task:creation:form:after-validation', $strip);
    }

    /**
     * Display value for simple single-number contexts: prefer accept when set.
     */
    public static function readMetadata($model, $taskId, $name, $default = null)
    {
        $values = $model->getAll($taskId);
        return array_key_exists($name, $values) ? $values[$name] : $default;
    }

    public static function displayProgress($taskMetadataModel, $taskId)
    {
        $accept = self::readMetadata($taskMetadataModel, $taskId, self::META_ACCEPT);
        if ($accept !== null && $accept !== '') {
            return (int) $accept;
        }
        $manual = self::readMetadata($taskMetadataModel, $taskId, self::META_PROGRESS);
        if ($manual !== null && $manual !== '') {
            return (int) $manual;
        }
        return null;
    }

    public function onStartup()
    {
        Translator::load($this->languageModel->getCurrentLanguage(), __DIR__ . '/Locale');
    }

    public function getApplicationAccess()
    {
        return array(
            'ManualProgressController' => 'app-user',
        );
    }

    public function getPluginName()
    {
        return 'Manual Progress';
    }

    public function getPluginDescription()
    {
        return 'Dual progress bar (Self gray + Accept green). No auto-100 on Done/Close. Shows accepter name.';
    }

    public function getPluginAuthor()
    {
        return 'Custom';
    }

    public function getPluginVersion()
    {
        return '1.4.13';
    }

    public function getPluginHomepage()
    {
        return '';
    }

    public function getCompatibleVersion()
    {
        return '>=1.2.0';
    }
}
