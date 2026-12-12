<?php if (! empty($task['category_id'])): ?>
<div class="task-board-category-container task-board-category-container-color">
    <span class="task-board-category category-<?= $this->text->e($task['category_name']) ?> <?= $task['category_color_id'] ? "color-{$task['category_color_id']}" : '' ?>">
        <?php if (! empty($not_editable)): ?>
            <?= $this->text->e($task['category_name']) ?>
        <?php else: ?>
            <?= $this->url->link(
                $this->text->e($task['category_name']),
                'TaskModificationController',
                'edit',
                array('task_id' => $task['id'], 'project_id' => $task['project_id']),
                false,
                'js-modal-medium'
            ) ?>
        <?php endif ?>
    </span>
</div>
<?php endif ?>

<?php
// ===== Progress: Accept first, else self-reported (ManualProgress metadata) =====
$rawAccept = $this->task->taskMetadataModel->get($task['id'], 'accept_progress', null);
$rawManual = $this->task->taskMetadataModel->get($task['id'], 'manual_progress', null);
$displayRaw = ($rawAccept !== null && $rawAccept !== '') ? $rawAccept : $rawManual;
$hasValue = ($displayRaw !== null && $displayRaw !== '');
$progress_percent = $hasValue ? max(0, min(100, (int) $displayRaw)) : 0;
$isAccept = ($rawAccept !== null && $rawAccept !== '');
$progress_label = $hasValue ? ($progress_percent . '%') : '';
$barColor = $isAccept ? '#2e7d32' : '#27ae60';
$trackColor = $isAccept ? '#e8f5e9' : '#e8f8ef';
$textColor = $isAccept ? '#1b5e20' : '#1e7e45';
?>

<?php if ($progress_label !== ''): ?>
<div class="mp-bar-wrap"
     data-task-id="<?= (int) $task['id'] ?>"
     data-project-id="<?= (int) $task['project_id'] ?>"
     data-progress="<?= (int) $progress_percent ?>"
     data-source="<?= $isAccept ? 'accept' : 'manual' ?>"
     title="<?= $isAccept ? t('Accept progress') : t('Self-reported progress') ?>: <?= (int) $progress_percent ?>%"
     style="margin-top: 6px; padding: 2px 0;">
    <div style="display: flex; justify-content: space-between; font-size: 11px; color: <?= $textColor ?>; margin-bottom: 3px; font-weight: bold; direction: ltr;">
        <span><?= $progress_label ?><?= $isAccept ? ' ✓' : '' ?></span>
    </div>
    <div style="background-color: <?= $trackColor ?>; border-radius: 4px; height: 7px; width: 100%; overflow: hidden;">
        <div style="background: <?= $isAccept
            ? 'linear-gradient(90deg, #66bb6a, #2e7d32)'
            : 'linear-gradient(90deg, #7dcea0, #27ae60)' ?>; height: 100%; width: <?= (int) $progress_percent ?>%; transition: width 0.3s ease;"></div>
    </div>
</div>
<?php endif ?>

<?php
// Priority badge on card — named labels + colored chips
$prio = isset($task['priority']) ? (int) $task['priority'] : 0;
// Map Kanboard numeric priority → display name (0..3 typical range)
$prioLabels = array(
    0 => t('Low'),
    1 => t('Normal'),
    2 => t('High'),
    3 => t('Critical'),
    4 => t('Critical'),
    5 => t('Critical'),
);
$prioText = isset($prioLabels[$prio]) ? $prioLabels[$prio] : ('P' . $prio);
// Always show a chip when priority is set (including 0 = Low)
if (array_key_exists('priority', $task) && $task['priority'] !== '' && $task['priority'] !== null):
?>
<span class="prio-badge prio-<?= (int) $prio ?>" title="<?= t('Priority') ?>: <?= $this->text->e($prioText) ?>"><?= $this->text->e($prioText) ?></span>
<?php endif ?>

<div class="task-board-icons">
    <div class="task-board-icons-row">
        <?php if (! empty($task['date_due'])): ?>
            <span class="task-date <?= time() > $task['date_due'] ? 'task-date-overdue' : (date('Y-m-d', $task['date_due']) === date('Y-m-d') ? 'task-date-today' : '') ?>">
                <i class="fa fa-calendar"></i>
                <?= $this->dt->datetime($task['date_due']) ?>
            </span>
        <?php endif ?>

        <?= $this->hook->render('template:board:task:icons', array('task' => $task)) ?>
    </div>
</div>

<?= $this->hook->render('template:board:task:footer', array('task' => $task)) ?>
