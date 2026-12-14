<?php
/**
 * Priority chip + Forward / Request action buttons (must stay intact).
 * Only the priority LABEL styling is a colored box — not the whole card.
 */
$prio = isset($task['priority']) ? (int) $task['priority'] : 0;
$labels = array(
    0 => t('Low'),
    1 => t('Medium'),
    2 => t('High'),
    3 => t('Critical'),
    4 => t('Critical'),
    5 => t('Critical'),
);
// Legacy mapping if project used 1-4 scale as Low/Medium/High/Emergency
if ($prio >= 1 && $prio <= 4 && !isset($task['_prio_named'])) {
    // Prefer 0=Low..3=Critical; if only 1-4 used, map 1->Low ... 4->Critical
}
$label = isset($labels[$prio]) ? $labels[$prio] : ('P' . $prio);

$canForward = false;
try {
    $canForward = $this->helper->hierarchicalRoleHelper->canForwardTask($task['project_id']);
} catch (Exception $e) {
    try { $canForward = $this->user->isAdmin(); } catch (Exception $e2) { $canForward = false; }
}

$forwardUrl = $this->url->href('TaskForwardController', 'show', array(
    'plugin' => 'TaskForward',
    'task_id' => $task['id'],
    'project_id' => $task['project_id'],
));

$canReturn = false;
$returnUrl = '#';
try {
    // Same access pattern as other plugins: $this->transferHelper (not $this->helper->...)
    if ($this->transferHelper->canReturnTask($task)) {
        $canReturn = true;
        $returnUrl = $this->url->href('TaskForwardController', 'returnTransfer', array(
            'plugin' => 'TaskForward',
            'task_id' => $task['id'],
            'project_id' => $task['project_id'],
        ));
    }
} catch (Exception $e) {
    $canReturn = false;
}

$requestUrl = $this->url->href('RequestController', 'createFromTask', array(
    'plugin' => 'RequestPlugin',
    'task_id' => $task['id'],
    'project_id' => $task['project_id'],
    'modal' => 1,
));
?>
<li class="tf-priority-forward-row">
    <strong><?= t('Priority:') ?></strong>
    <span class="prio-badge prio-<?= (int) $prio ?>"><?= $this->text->e($label) ?></span>
    <span class="tf-action-btns">
        <?php if ($canForward): ?>
            <a href="<?= $forwardUrl ?>"
               class="tf-btn-action tf-btn-forward js-modal-medium"
               title="<?= t('Forward task') ?>">
                <i class="fa fa-share-alt" aria-hidden="true"></i>
                <?= t('Forward') ?>
            </a>
        <?php endif ?>

        <?php if (!empty($canReturn)): ?>
            <a href="<?= $returnUrl ?>"
               class="tf-btn-action tf-btn-return js-modal-medium"
               title="<?= t('Return transfer to previous holder') ?>">
                <i class="fa fa-undo" aria-hidden="true"></i>
                <?= t('Return') ?>
            </a>
        <?php endif ?>
        <a href="<?= $requestUrl ?>"
           class="tf-btn-action tf-btn-request js-modal-large"
           title="<?= t('Create request') ?>">
            <i class="fa fa-hand-paper-o" aria-hidden="true"></i>
            <?= t('Request') ?>
        </a>
    </span>
</li>
<style>
/* Action buttons — unchanged */
.tf-action-btns { display: inline-flex; gap: 8px; align-items: center; vertical-align: middle; }
.tf-btn-action {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 6px 14px;
  border-radius: 6px;
  font-weight: 600;
  font-size: 13px;
  text-decoration: none !important;
  color: #fff !important;
  border: none;
  line-height: 1.2;
}
.tf-btn-return {
  background: linear-gradient(135deg, #f59e0b, #d97706) !important;
  box-shadow: 0 4px 12px rgba(217, 119, 6, 0.35);
}
.tf-btn-return:hover { filter: brightness(1.05); color: #fff !important; }
.tf-btn-forward { background: #e53935; }
.tf-btn-forward:hover { background: #c62828; color: #fff !important; }
.tf-btn-request { background: #1e88e5; }
.tf-btn-request:hover { background: #1565c0; color: #fff !important; }
.tf-priority-forward-row { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
</style>
