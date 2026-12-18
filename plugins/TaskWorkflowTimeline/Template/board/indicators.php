<?php
if (empty($task) || !is_array($task)) {
    return;
}
try {
    $indicators = $this->taskWorkflowBoard->getIndicators($task);
} catch (\Throwable $e) {
    return;
}
if ($indicators === null || ($indicators['forward'] === null && $indicators['requests'] < 1)) {
    return;
}
$forward = $indicators['forward'];
$count = (int) $indicators['requests'];
$from = '';
$when = '';
$timestamp = 0;
if ($forward !== null) {
    $from = !empty($forward['from_name']) ? $forward['from_name']
        : (!empty($forward['from_username']) ? $forward['from_username']
        : (!empty($forward['from_user_id']) ? '#' . (int) $forward['from_user_id'] : ''));
    $timestamp = (int) $forward['created_at'];
    if ($timestamp > 0) {
        $when = $this->dt->datetime($timestamp);
    }
}
$forwardTitle = t('Active forward');
if ($from !== '') {
    $forwardTitle .= ' · ' . t('From') . ' ' . $from;
}
if ($when !== '') {
    $forwardTitle .= ' · ' . $when;
}
?>
<div class="twt-board-indicators">
    <div class="twt-board-badge-row">
        <?php if ($forward !== null): ?>
            <span class="twt-board-badge twt-board-forward" title="<?= $this->text->e($forwardTitle) ?>">
                <i class="fa fa-share-alt" aria-hidden="true"></i>
                <?= t('Forward') ?>
            </span>
        <?php endif ?>
        <?php if ($count > 0): ?>
            <span class="twt-board-badge twt-board-requests" title="<?= $this->text->e(t('Request links')) ?>">
                <i class="fa fa-link" aria-hidden="true"></i>
                <?= $this->text->e($count === 1 ? t('1 Request') : t('%d Requests', $count)) ?>
            </span>
        <?php endif ?>
    </div>
    <?php if ($when !== ''): ?>
        <div class="twt-board-transfer-time" title="<?= $this->text->e($forwardTitle) ?>">
            <i class="fa fa-clock-o" aria-hidden="true"></i>
            <time class="gDateTime" datetime="<?= $this->text->e(date('c', $timestamp)) ?>"><?= $this->text->e($when) ?></time>
        </div>
    <?php endif ?>
</div>
