<span class="subtask-time-tracking">
    <?php if (! empty($subtask['time_spent'])): ?>
        <?= t('%sh spent', n($subtask['time_spent'])) ?>
    <?php endif ?>

    <?php if (! empty($subtask['time_spent']) && ! empty($subtask['time_estimated'])): ?>/<?php endif ?>

    <?php if (! empty($subtask['time_estimated'])): ?>
        <?= t('%sh estimated', n($subtask['time_estimated'])) ?>
    <?php endif ?>

    <?php
    // Show timer if current user is the assignee (relaxed condition)
    // Original core condition also required SubtaskController/edit permission
    $isAssignee = ((int)$subtask['user_id'] === (int)$this->user->getId());
    $hasEdit = $this->user->hasProjectAccess('SubtaskController', 'edit', $task['project_id']);
    ?>
    <?php if ($isAssignee || $hasEdit): ?>
        <?= $this->subtask->renderTimer($task, $subtask) ?>
    <?php endif ?>
</span>
