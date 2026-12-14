<?php

namespace Kanboard\Plugin\ManualProgress;

use Kanboard\Core\Plugin\Base;
use Kanboard\Core\Translator;

/**
 * Manual Progress 1.4.7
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
    const META_PROMPT   = 'needs_progress_prompt'; // kept for compat, always 0

    public function initialize()
    {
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
        $this->route->addRoute('/manual-progress/prompt/:task_id', 'ManualProgressController', 'prompt', 'ManualProgress');
        $this->route->addRoute('/manual-progress/check/:task_id', 'ManualProgressController', 'check', 'ManualProgress');

        // Listen only to persist form values on create/update — NO auto 100% on Done/Close
        $this->container['dispatcher']->addListener('task.create', function ($event) {
            $this->persistFromRequest($event);
        });
        $this->container['dispatcher']->addListener('task.update', function ($event) {
            $this->persistFromRequest($event);
        });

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
     * Persist progress fields if present in request (sidebar / AJAX already handled by controller).
     */
    protected function persistFromRequest($event)
    {
        $taskId = 0;
        if (method_exists($event, 'getTaskId')) {
            $taskId = (int) $event->getTaskId();
        } elseif (method_exists($event, 'getTask')) {
            $t = $event->getTask();
            $taskId = isset($t['id']) ? (int) $t['id'] : 0;
        }
        if ($taskId <= 0) {
            return;
        }

        $values = $this->request->getValues();
        if (isset($values['manual_progress']) && $values['manual_progress'] !== '' && $values['manual_progress'] !== null) {
            $pct = max(0, min(100, (int) $values['manual_progress']));
            $this->setProgress($taskId, $pct);
            $this->clearPrompt($taskId);
        }
        if (isset($values['accept_progress']) && $values['accept_progress'] !== '' && $values['accept_progress'] !== null) {
            $pct = max(0, min(100, (int) $values['accept_progress']));
            $this->setAccept($taskId, $pct);
            $uid = (int) $this->userSession->getId();
            if ($uid > 0) {
                $this->writeMeta($taskId, self::META_ACCEPT_BY, (string) $uid);
                $u = $this->userModel->getById($uid);
                if ($u) {
                    $name = !empty($u['name']) ? $u['name'] : $u['username'];
                    $this->writeMeta($taskId, self::META_ACCEPT_BY_NAME, (string) $name);
                }
            }
        }
    }

    protected function setProgress($taskId, $pct)
    {
        $this->writeMeta($taskId, self::META_PROGRESS, (string) max(0, min(100, (int) $pct)));
    }

    protected function setAccept($taskId, $pct)
    {
        $this->writeMeta($taskId, self::META_ACCEPT, (string) max(0, min(100, (int) $pct)));
    }

    protected function writeMeta($taskId, $name, $value)
    {
        try {
            $this->taskMetadataModel->save($taskId, array($name => $value));
        } catch (\Exception $e) {
        }

        $read = $this->taskMetadataModel->get($taskId, $name, null);
        if ((string) $read === (string) $value) {
            return;
        }

        try {
            $this->db->table('task_has_metadata')
                ->eq('task_id', $taskId)
                ->eq('name', $name)
                ->remove();
            $this->db->table('task_has_metadata')->insert(array(
                'task_id' => $taskId,
                'name'    => $name,
                'value'   => $value,
            ));
        } catch (\Exception $e) {
        }
    }

    protected function clearPrompt($taskId)
    {
        $this->writeMeta($taskId, self::META_PROMPT, '0');
    }

    /**
     * Display value for simple single-number contexts: prefer accept when set.
     */
    public static function displayProgress($taskMetadataModel, $taskId)
    {
        $accept = $taskMetadataModel->get($taskId, self::META_ACCEPT, null);
        if ($accept !== null && $accept !== '') {
            return (int) $accept;
        }
        $manual = $taskMetadataModel->get($taskId, self::META_PROGRESS, null);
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
        return '1.4.11';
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
