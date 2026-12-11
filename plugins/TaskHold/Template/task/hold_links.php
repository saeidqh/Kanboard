<?php
if (empty($task['id'])) {
    return;
}
$holds = array();
try {
    $holds = $this->taskHoldModel->getByTask((int) $task['id']);
} catch (Exception $e) {
    $holds = array();
}
if (empty($holds)) {
    return;
}
?>
<section class="th-task-block accordion-section">
    <div class="accordion-title">
        <h3><i class="fa fa-pause-circle"></i> <?= t('Hold reasons') ?></h3>
    </div>
    <div class="th-hold-list">
        <?php foreach ($holds as $h): ?>
            <div class="th-hold-item <?= !empty($h['is_active']) ? 'th-active' : 'th-released' ?>">
                <a href="<?= $this->url->href('TaskHoldController', 'show', array('plugin' => 'TaskHold', 'hold_id' => $h['id'])) ?>">
                    <strong>HOLD-<?= (int)$h['id'] ?></strong>
                    — <?= $this->text->e($h['title']) ?>
                </a>
                <span class="th-meta">
                    <?= $this->dt->datetime($h['created_at']) ?>
                    <?php if (!empty($h['is_active'])): ?>
                        <span class="th-badge th-badge-active"><?= t('Active') ?></span>
                    <?php else: ?>
                        <span class="th-badge th-badge-released"><?= t('Released') ?></span>
                    <?php endif ?>
                </span>
            </div>
        <?php endforeach ?>
    </div>
</section>
