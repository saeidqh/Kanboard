<?php
$prio = isset($task['priority']) ? (int) $task['priority'] : 0;
if ($prio < 0) { $prio = 0; }
if ($prio > 4) { $prio = 4; }
$labels = array(
    0 => t('Neutral'),
    1 => t('Low'),
    2 => t('Medium'),
    3 => t('Medium-high'),
    4 => t('Critical'),
);
$label = isset($labels[$prio]) ? $labels[$prio] : (string) $prio;

// Only Action Permission "Task / Forward" (or Admin)
$canForward = false;
try {
    $canForward = $this->helper->hierarchicalRoleHelper->canForwardTask($task['project_id']);
} catch (Exception $e) {
    try {
        $canForward = $this->user->isAdmin();
    } catch (Exception $e2) {
        $canForward = false;
    }
}

$forwardUrl = $this->url->href('TaskForwardController', 'show', array(
    'plugin' => 'TaskForward',
    'task_id' => $task['id'],
    'project_id' => $task['project_id'],
));
?>
<li class="tf-priority-forward-row">
    <strong><?= t('Priority:') ?></strong>
    <span class="prio-detail-chip prio-<?= $prio ?>" title="P<?= $prio ?>">
        P<?= $prio ?> · <?= $this->text->e($label) ?>
    </span>
    <?php if ($canForward): ?>
        <a href="<?= $forwardUrl ?>"
           class="tf-btn-forward js-modal-medium"
           title="<?= t('Forward task') ?>">
            <i class="fa fa-share-alt" aria-hidden="true"></i>
            <?= t('Forward') ?>
        </a>
    <?php endif ?>
</li>
