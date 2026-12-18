<?php
use Kanboard\Model\SubtaskModel;
use Kanboard\Model\TaskModel;

$running = ! empty($subtask['is_timer_started']);
$done = (int) $subtask['status'] === SubtaskModel::STATUS_DONE;
$taskOpen = isset($task['is_active']) && (int) $task['is_active'] === TaskModel::STATUS_OPEN;
$mine = $this->subtaskCompletion->isAssignee($task, $subtask);
$canViewTask = $this->subtaskCompletion->canViewTask($task);
$canTrack = $this->subtaskCompletion->canTrack($task, $subtask);
$canStart = ! $done && $taskOpen;
?>
<span class="subtask-time-tracking sc-timer">
    <?php if (! empty($subtask['time_spent'])): ?>
        <?= t('%sh spent', n($subtask['time_spent'])) ?>
    <?php endif ?>
    <?php if (! empty($subtask['time_spent']) && ! empty($subtask['time_estimated'])): ?> / <?php endif ?>
    <?php if (! empty($subtask['time_estimated'])): ?>
        <?= t('%sh estimated', n($subtask['time_estimated'])) ?>
    <?php endif ?>

    <?php if ($canTrack && ($canStart || $running)): ?>
        <?php
        $params = array(
            'project_id' => (int) $task['project_id'],
            'task_id' => (int) $subtask['task_id'],
            'subtask_id' => (int) $subtask['id'],
            'timer' => $running ? 'stop' : 'start',
            'csrf_token' => $this->app->getToken()->getReusableCSRFToken(),
        );
        ?>
        <span class="subtask-timer-toggle sc-timer-toggle">
            <?= $this->url->icon(
                $running ? 'pause' : 'play-circle-o',
                $running ? t('Stop timer') : t('Start timer'),
                'SubtaskStatusController', 'timer', $params, false,
                'js-subtask-toggle-timer sc-timer-button'.($running ? ' sc-timer-running' : ''),
                $running ? t('Stop timer') : t('Start timer')
            ) ?>
            <?php if ($running && ! empty($subtask['timer_start_date'])): ?>
                <small class="sc-timer-age"><?= $this->dt->age($subtask['timer_start_date']) ?></small>
            <?php endif ?>
        </span>
    <?php elseif ($canViewTask): ?>
        <?php if (! $mine): ?>
            <small class="sc-timer-note"><?= t('Assignee only') ?></small>
        <?php elseif (! $canTrack): ?>
            <small class="sc-permission" title="<?= $this->text->e(t('Subtask / Timer permission is required.')) ?>">
                <?= t('Timer permission required') ?> (10193)
            </small>
        <?php elseif (! $taskOpen): ?>
            <small class="sc-timer-note"><?= t('Task is closed') ?></small>
        <?php elseif ($done): ?>
            <small class="sc-timer-note"><?= t('Reopen to start timer') ?></small>
        <?php endif ?>
    <?php endif ?>
</span>
