<?php
$chain = array();
try {
    if (isset($this->app->taskForwardChainModel)) {
        $chain = $this->app->taskForwardChainModel->getChainForTask($task['id']);
    } elseif (isset($this->task->taskForwardChainModel)) {
        $chain = $this->task->taskForwardChainModel->getChainForTask($task['id']);
    }
} catch (Exception $e) {
    $chain = array();
}
if (empty($chain)) {
    return;
}
$last = end($chain);
$elapsed = time() - (int) $last['forwarded_at'];
$elapsedLabel = $elapsed < 3600
    ? ((int) floor($elapsed / 60) . 'm')
    : ($elapsed < 86400 ? ((int) floor($elapsed / 3600) . 'h') : ((int) floor($elapsed / 86400) . 'd'));
?>
<li>
    <strong><?= t('Forward chain') ?></strong>
    <span class="tf-chain-count"><?= count($chain) ?> <?= t('hop(s)') ?></span>
    <div class="tf-chain-last">
        <?= t('Last forward') ?>:
        <?= $this->dt->datetime($last['forwarded_at']) ?>
        (<?= $this->text->e($elapsedLabel) ?> <?= t('ago') ?>)
    </div>
</li>
