<?php
use Kanboard\Model\SubtaskModel;

$currentUserId = (int) $this->user->getId();
$isAssignee = $currentUserId > 0 && $currentUserId === (int) $subtask['user_id'];
$isRunning = ! empty($subtask['is_timer_started']);
$isDone = (int) $subtask['status'] === SubtaskModel::STATUS_DONE;
$canUseTimer = $isAssignee
    && $this->user->hasProjectAccess('SubtaskStatusController', 'timer', (int) $task['project_id']);
?>
<span class="subtask-time-tracking">
    <?php if (! empty($subtask['time_spent'])): ?>
        <?= t('%sh spent', n($subtask['time_spent'])) ?>
    <?php endif ?>

    <?php if (! empty($subtask['time_spent']) && ! empty($subtask['time_estimated'])): ?>/<?php endif ?>

    <?php if (! empty($subtask['time_estimated'])): ?>
        <?= t('%sh estimated', n($subtask['time_estimated'])) ?>
    <?php endif ?>

    <?php if ($canUseTimer && (! $isDone || $isRunning)): ?>
        <?= $this->subtask->renderTimer($task, $subtask) ?>
    <?php endif ?>
</span>
