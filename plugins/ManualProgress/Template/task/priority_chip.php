<?php
$prio = isset($task['priority']) ? (int) $task['priority'] : 2;
if ($prio < 1) { $prio = 1; }
if ($prio > 4) { $prio = 4; }
$labels = array(
    1 => t('Low'),
    2 => t('Medium'),
    3 => t('High'),
    4 => t('Emergency'),
);
$label = isset($labels[$prio]) ? $labels[$prio] : (string) $prio;
$colorClass = array(
    1 => 'prio-text-low',
    2 => 'prio-text-medium',
    3 => 'prio-text-high',
    4 => 'prio-text-emergency',
);
$cls = isset($colorClass[$prio]) ? $colorClass[$prio] : 'prio-text-medium';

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
$requestUrl = $this->url->href('RequestController', 'createFromTask', array(
    'plugin' => 'RequestPlugin',
    'task_id' => $task['id'],
    'project_id' => $task['project_id'],
    'modal' => 1,
));
?>
<li class="tf-priority-forward-row">
    <strong><?= t('Priority:') ?></strong>
    <span class="prio-text <?= $cls ?>"><?= $this->text->e($label) ?></span>
    <span class="tf-action-btns">
        <?php if ($canForward): ?>
            <a href="<?= $forwardUrl ?>"
               class="tf-btn-action tf-btn-forward js-modal-medium"
               title="<?= t('Forward task') ?>">
                <i class="fa fa-share-alt" aria-hidden="true"></i>
                <?= t('Forward') ?>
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
.prio-text { font-weight: 700; font-size: 14px; margin-right: 12px; }
.prio-text-low { color: #2e7d32; }
.prio-text-medium { color: #f9a825; }
.prio-text-high { color: #ef6c00; }
.prio-text-emergency { color: #c62828; }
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
.tf-btn-forward { background: #e53935; }
.tf-btn-forward:hover { background: #c62828; color: #fff !important; }
.tf-btn-request { background: #1e88e5; }
.tf-btn-request:hover { background: #1565c0; color: #fff !important; }
.tf-priority-forward-row { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
</style>
