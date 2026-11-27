<?php
$taskId = (int) $task['id'];
$rawAccept = $this->task->taskMetadataModel->get($taskId, 'accept_progress', null);
$rawManual = $this->task->taskMetadataModel->get($taskId, 'manual_progress', null);
$displayRaw = ($rawAccept !== null && $rawAccept !== '') ? $rawAccept : $rawManual;
$hasValue = ($displayRaw !== null && $displayRaw !== '');
$pct = $hasValue ? max(0, min(100, (float) $displayRaw)) : 0;
$source = ($rawAccept !== null && $rawAccept !== '') ? 'accept' : 'manual';
?>
<li>
    <strong><?= t('Progress') ?></strong>
    <span class="mp-detail-pct">
        <?= $hasValue ? ((int) $pct) . '%' : '—' ?>
        <?php if ($hasValue): ?>
            <small>(<?= $source === 'accept' ? t('Accepted') : t('Self') ?>)</small>
        <?php endif ?>
    </span>
    <?php if ($rawManual !== null && $rawManual !== ''): ?>
        <div class="mp-detail-sub"><?= t('Self-reported') ?>: <?= (int) $rawManual ?>%</div>
    <?php endif ?>
    <?php if ($rawAccept !== null && $rawAccept !== ''): ?>
        <div class="mp-detail-sub"><?= t('Accept progress') ?>: <?= (int) $rawAccept ?>%</div>
    <?php endif ?>
</li>
