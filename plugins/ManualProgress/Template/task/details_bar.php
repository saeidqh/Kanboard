<?php
$taskId = (int) $task['id'];
$rawAccept = \Kanboard\Plugin\ManualProgress\Plugin::readMetadata($this->task->taskMetadataModel, $taskId, 'accept_progress', null);
$rawManual = \Kanboard\Plugin\ManualProgress\Plugin::readMetadata($this->task->taskMetadataModel, $taskId, 'manual_progress', null);
$rawAcceptBy = \Kanboard\Plugin\ManualProgress\Plugin::readMetadata($this->task->taskMetadataModel, $taskId, 'accept_by', null);

$hasManual = ($rawManual !== null && $rawManual !== '');
$hasAccept = ($rawAccept !== null && $rawAccept !== '');
$manualPct = $hasManual ? max(0, min(100, (int) $rawManual)) : 0;
$acceptPct = $hasAccept ? max(0, min(100, (int) $rawAccept)) : 0;

$accepterName = '';
$rawAcceptByName = \Kanboard\Plugin\ManualProgress\Plugin::readMetadata($this->task->taskMetadataModel, $taskId, 'accept_by_name', null);
if ($rawAcceptByName !== null && $rawAcceptByName !== '') {
    $accepterName = (string) $rawAcceptByName;
} elseif (!empty($rawAcceptBy) && (int) $rawAcceptBy > 0) {
    try {
        $u = $this->app->db->table('users')->eq('id', (int) $rawAcceptBy)->findOne();
        if ($u) {
            $accepterName = !empty($u['name']) ? $u['name'] : $u['username'];
        }
    } catch (Exception $e) {
        $accepterName = '';
    }
}
?>
<li class="mp-details-bar-item">
    <strong><?= t('Progress') ?></strong>

    <?php if ($hasManual || $hasAccept): ?>
        <div class="mp-bar-wrap mp-dual mp-detail-dual"
             data-task-id="<?= $taskId ?>"
             data-manual="<?= $hasManual ? (int) $manualPct : '' ?>"
             data-accept="<?= $hasAccept ? (int) $acceptPct : '' ?>">
            <?php /* IMPORTANT: no colon (:) inside <span> here.
                     PersianBoard does $("#task-summary span:contains(:)").addClass("gDateTime")
                     and then converts the text to a Jalali date — that produced the weird
                     -622/10/09 style numbers. */ ?>
            <div class="mp-bar-labels" dir="ltr">
                <?php if ($hasAccept): ?>
                    <span class="mp-label-accept" dir="ltr"><bdi>Accept <?= (int) $acceptPct ?>&#37;</bdi></span>
                <?php else: ?>
                    <span class="mp-label-accept mp-label-empty">Accept —</span>
                <?php endif ?>
                <?php if ($hasManual): ?>
                    <span class="mp-label-self" dir="ltr"><bdi>Self <?= (int) $manualPct ?>&#37;</bdi></span>
                <?php else: ?>
                    <span class="mp-label-self mp-label-empty">Self —</span>
                <?php endif ?>
            </div>
            <div class="mp-bar-track mp-bar-track-dual">
                <?php if ($hasManual): ?>
                    <div class="mp-bar-fill mp-bar-self" style="width: <?= (int) $manualPct ?>%;"></div>
                <?php endif ?>
                <?php if ($hasAccept): ?>
                    <div class="mp-bar-fill mp-bar-accept" style="width: <?= (int) $acceptPct ?>%;"></div>
                <?php endif ?>
            </div>

            <?php if ($hasAccept): ?>
                <div class="mp-accepter-name" dir="ltr">
                    <i class="fa fa-check-circle"></i>
                    Accept <?= (int) $acceptPct ?>&#37;<?php if ($accepterName !== ''): ?> by <?= $this->text->e($accepterName) ?><?php endif ?>
                </div>
            <?php endif ?>
            
        </div>
    <?php else: ?>
        <span class="mp-detail-pct">—</span>
    <?php endif ?>
</li>
