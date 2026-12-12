<?php

namespace Kanboard\Plugin\ManualProgress;

use Kanboard\Core\Plugin\Base;
use Kanboard\Core\Translator;

/**
 * UPDATED Manual Progress:
 * - manual_progress  = self-reported (کارشناس)
 * - accept_progress  = accepted by direct manager (مدیر مستقیم)
 * - Progress BAR shows accept_progress if set, else manual_progress
 * - Leaving Done NO LONGER clears progress / opens popup
 * Replace entire plugins/ManualProgress/Plugin.php
 */
class Plugin extends Base
{
    const META_PROGRESS = 'manual_progress';
    const META_ACCEPT   = 'accept_progress';
    const META_PROMPT   = 'needs_progress_prompt'; // kept for compat, never set to 1 anymore
    const META_COLOR_BEFORE = 'color_before_done';

    public function initialize()
    {
        // Board progress is rendered once in app/Template/board/task_footer.php (accept+manual). Hook disabled to avoid double bar.
        $this->template->hook->attach('template:task:sidebar:information', 'ManualProgress:task/sidebar');
        $this->template->hook->attach('template:task:details:first-column', 'ManualProgress:task/details_bar');
        $this->template->hook->attach('template:task:details:first-column', 'ManualProgress:task/priority_chip');

        $this->hook->on('template:layout:css', array('template' => 'plugins/ManualProgress/Assets/css/progress.css'));
        // Priority spectrum (board cards + detail chip)
        $this->hook->on('template:layout:css', array('template' => 'plugins/ManualProgress/Assets/css/priority_spectrum.css'));
        // Do NOT override board/task_footer (breaks other plugins' hooks). Badge labels via CSS/JS only.
        $this->hook->on('template:layout:js', array('template' => 'plugins/ManualProgress/Assets/js/progress.js'));

        $this->route->addRoute('/manual-progress/save/:task_id', 'ManualProgressController', 'save', 'ManualProgress');
        $this->route->addRoute('/manual-progress/accept/:task_id', 'ManualProgressController', 'saveAccept', 'ManualProgress');
        $this->route->addRoute('/manual-progress/prompt/:task_id', 'ManualProgressController', 'prompt', 'ManualProgress');
        $this->route->addRoute('/manual-progress/check/:task_id', 'ManualProgressController', 'check', 'ManualProgress');

        $events = array('task.move.column', 'task.close', 'task.open');
        foreach ($events as $eventName) {
            $this->container['dispatcher']->addListener($eventName, function ($event) use ($eventName) {
                $this->onTaskEvent($event, $eventName);
            });
        }

        $this->container['dispatcher']->addListener('task.create', function ($event) {
            $this->persistFromRequest($event);
        });
        $this->container['dispatcher']->addListener('task.update', function ($event) {
            $this->persistFromRequest($event);
        });

        $strip = function (array &$values, array &$errors = array()) {
            unset($values['manual_progress'], $values['accept_progress']);
        };
        $this->hook->on('controller:task-modification:form:after-validation', $strip);
        $this->hook->on('controller:task-creation:form:after-validation', $strip);
        $this->hook->on('controller:task:form:after-validation', $strip);
        $this->hook->on('model:task:modification:form:after-validation', $strip);
        $this->hook->on('model:task:creation:form:after-validation', $strip);
    }

    protected function onTaskEvent($event, $eventName)
    {
        $taskId = 0;
        if (method_exists($event, 'getTaskId')) {
            $taskId = (int) $event->getTaskId();
        } elseif (method_exists($event, 'getTask')) {
            $task = $event->getTask();
            $taskId = isset($task['id']) ? (int) $task['id'] : 0;
        }
        if ($taskId <= 0) {
            return;
        }

        $task = $this->taskFinderModel->getById($taskId);
        if (empty($task)) {
            return;
        }

        if ($eventName === 'task.close') {
            $this->rememberColorBeforeDone($task);
            $this->setProgress($taskId, 100);
            $this->setAccept($taskId, 100);
            $this->clearPrompt($taskId);
            return;
        }

        if ($eventName === 'task.open') {
            // NO prompt, NO clear progress — only restore color
            $this->restoreColorAfterLeaveDone($taskId);
            return;
        }

        if ($eventName === 'task.move.column') {
            $column = $this->columnModel->getById($task['column_id']);
            $srcColumnId = 0;
            $values = array();
            if (method_exists($event, 'getValues')) {
                $values = (array) $event->getValues();
                if (!empty($values['src_column_id'])) {
                    $srcColumnId = (int) $values['src_column_id'];
                }
            }
            $srcCol = $srcColumnId ? $this->columnModel->getById($srcColumnId) : null;

            if ($this->isDoneColumn($column, $task)) {
                if (!empty($values['color_id'])) {
                    $this->writeMeta($taskId, self::META_COLOR_BEFORE, (string) $values['color_id']);
                } else {
                    $this->rememberColorBeforeDone($task);
                }
                $this->setProgress($taskId, 100);
                $this->setAccept($taskId, 100);
                $this->clearPrompt($taskId);
                return;
            }

            // Leaving Done → restore color ONLY (no prompt, keep progress values)
            if ($this->isDoneColumn($srcCol, null)) {
                $this->restoreColorAfterLeaveDone($taskId);
                // intentionally NOT calling requestProgressPrompt
            }
        }
    }

    protected function rememberColorBeforeDone(array $task)
    {
        $taskId = (int) $task['id'];
        $color = isset($task['color_id']) ? (string) $task['color_id'] : '';
        if ($color === '' || $color === 'green') {
            $existing = $this->taskMetadataModel->get($taskId, self::META_COLOR_BEFORE, null);
            if ($existing !== null && $existing !== '' && $existing !== 'green') {
                return;
            }
            if ($color === 'green') {
                return;
            }
        }
        $this->writeMeta($taskId, self::META_COLOR_BEFORE, $color);
    }

    protected function restoreColorAfterLeaveDone($taskId)
    {
        $taskId = (int) $taskId;
        $prev = $this->taskMetadataModel->get($taskId, self::META_COLOR_BEFORE, null);
        if ($prev === null || $prev === '' || $prev === 'green') {
            $prev = 'yellow';
        }
        try {
            $this->taskModificationModel->update(array(
                'id' => $taskId,
                'color_id' => $prev,
            ));
        } catch (\Exception $e) {
            try {
                $this->db->table('tasks')->eq('id', $taskId)->update(array('color_id' => $prev));
            } catch (\Exception $e2) {
            }
        }
    }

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
        }
    }

    protected function isDoneColumn($column, $task)
    {
        if (!empty($task) && isset($task['is_active']) && (int) $task['is_active'] === 0) {
            return true;
        }
        if (empty($column) || empty($column['title'])) {
            return false;
        }
        $title = mb_strtolower(trim($column['title']), 'UTF-8');
        $doneNames = array('done', 'closed', 'complete', 'completed', 'تمام', 'انجام شد', 'انجام‌شده', 'تکمیل', 'بسته', 'پایان');
        foreach ($doneNames as $name) {
            if ($title === $name || mb_strpos($title, $name, 0, 'UTF-8') !== false) {
                return true;
            }
        }
        return false;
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
     * Display value for progress bar: prefer accept_progress.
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
        return 'Self-reported + Accept progress. Bar uses Accept when set. No prompt on leaving Done.';
    }

    public function getPluginAuthor()
    {
        return 'Custom';
    }

    public function getPluginVersion()
    {
        return '1.3.4';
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
