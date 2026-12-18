<?php
if (empty($task) || !is_array($task)) {
    return;
}
try {
    $timeline = $this->taskWorkflowTimeline->getTimeline($task);
} catch (\Throwable $e) {
    return; // A display extension must never break the task detail page.
}
if ($timeline === null) {
    return;
}
$escape = function ($text) { return $this->text->e((string) $text); };
$userName = function ($id) use ($timeline) {
    $id = (int) $id;
    return $id > 0 ? (isset($timeline['names'][$id]) ? $timeline['names'][$id] : '#' . $id) : t('Unknown user');
};
$holder = function ($userId, $roleId) use ($timeline, $userName) {
    if ((int) $userId > 0) {
        return $userName($userId);
    }
    if ((int) $roleId > 0) {
        return (isset($timeline['roles'][(int) $roleId]) ? $timeline['roles'][(int) $roleId] : '#' . (int) $roleId)
            . ' (' . t('Vacant') . ')';
    }
    return t('Unassigned');
};
$time = function ($at) use ($escape) {
    if ((int) $at <= 0) {
        return '<small class="twt-time twt-unknown">' . $escape(t('Date not recorded')) . '</small>';
    }
    // Preserve the server's/user's configured timezone. JS only changes the
    // calendar representation, not the stored time. Gregorian fallback is
    // valid when Intl/Persian calendar is unavailable.
    $at = (int) $at;
    return '<time class="twt-time" datetime="' . $escape(date('c', $at)) . '" data-twt-when="' . $at
        . '" title="' . $escape(date('Y/m/d H:i:s T', $at)) . '">' . $escape(date('Y/m/d H:i', $at)) . '</time>';
};
$labels = array('create' => t('Created'), 'assign' => t('Assigned'), 'unassign' => t('Unassigned'),
    'forward' => t('Forward'), 'return' => t('Return'));
$icons = array('create' => 'fa-plus', 'assign' => 'fa-user-plus', 'unassign' => 'fa-user-times',
    'forward' => 'fa-share', 'return' => 'fa-reply');
$current = $timeline['current'];
$currentName = $holder($current['user'], $current['role']);
$currentLabel = $current['closed'] ? t('Last holder') : ($current['user'] > 0 ? t('Current holder') : t('Current assignment'));
?>
<section class="twt-panel" aria-label="<?= $escape(t('Task workflow')) ?>" data-twt-timezone="<?= $escape(date_default_timezone_get()) ?>">
    <div class="twt-header">
        <h3><i class="fa fa-random" aria-hidden="true"></i> <?= $escape(t('Task workflow')) ?></h3>
        <div class="twt-controls" hidden>
            <button type="button" class="twt-nav" data-twt-prev aria-label="<?= $escape(t('Previous events')) ?>" title="<?= $escape(t('Previous events')) ?>"><i class="fa fa-angle-left" aria-hidden="true"></i></button>
            <button type="button" class="twt-nav" data-twt-next aria-label="<?= $escape(t('Next events')) ?>" title="<?= $escape(t('Next events')) ?>"><i class="fa fa-angle-right" aria-hidden="true"></i></button>
        </div>
    </div>
    <div class="twt-body">
        <div class="twt-viewport" tabindex="0" role="region" aria-label="<?= $escape(t('Transfer history')) ?>">
            <ol class="twt-events">
                <?php foreach ($timeline['events'] as $event): ?>
                    <?php
                    $kind = $event['kind'];
                    $title = $kind === 'create' ? $userName($event['from']) : $holder($event['to'], $event['role']);
                    $label = $labels[$kind];
                    $support = '';
                    $extra = '';
                    if ($kind === 'return') {
                        $support = t('From:') . ' ' . $userName($event['from']);
                        $extra = $event['actor'] !== null && $event['actor'] > 0
                            ? t('By:') . ' ' . $userName($event['actor']) : t('Operator not recorded');
                    } elseif ($kind !== 'create') {
                        $support = t('By:') . ' ' . $userName($event['from']);
                    }
                    $tooltip = $label . ': ' . $title;
                    if ($support !== '') { $tooltip .= ' | ' . $support; }
                    if ($extra !== '') { $tooltip .= ' | ' . $extra; }
                    ?>
                    <li class="twt-node twt-<?= $escape($kind) ?><?= $event['undone'] ? ' twt-undone' : '' ?>" title="<?= $escape($tooltip) ?>">
                        <div class="twt-event-tag">
                            <i class="fa <?= $escape($icons[$kind]) ?>" aria-hidden="true"></i>
                            <strong><?= $escape($label) ?></strong>
                        </div>
                        <div class="twt-name" dir="auto" title="<?= $escape($title) ?>"><?= $escape($title) ?></div>
                        <?php if ($support !== ''): ?><div class="twt-subtitle" dir="auto" title="<?= $escape($support) ?>"><?= $escape($support) ?></div><?php endif ?>
                        <?php if ($extra !== ''): ?><div class="twt-subtitle twt-actor" dir="auto" title="<?= $escape($extra) ?>"><?= $escape($extra) ?></div><?php endif ?>
                        <?= $time($event['at']) ?>
                    </li>
                <?php endforeach ?>
            </ol>
        </div>
        <div class="twt-current<?= $current['user'] <= 0 || $current['closed'] ? ' twt-current-inactive' : '' ?>" title="<?= $escape($currentName) ?>">
            <div class="twt-event-tag"><i class="fa fa-user" aria-hidden="true"></i><strong><?= $escape($currentLabel) ?></strong></div>
            <div class="twt-name" dir="auto" title="<?= $escape($currentName) ?>"><?= $escape($currentName) ?></div>
            <div class="twt-subtitle"><?= $escape($current['closed'] ? t('Task closed') : ($current['user'] > 0 ? t('Now assigned') : t('No current person'))) ?></div>
            <?php if ($current['since'] > 0): ?>
                <?= $time($current['since']) ?>
            <?php else: ?>
                <small class="twt-time twt-unknown"><?= $escape(t('Start not recorded')) ?></small>
            <?php endif ?>
        </div>
    </div>
    <?php if (!$timeline['transfer_available'] || !$timeline['activity_available']): ?>
        <div class="twt-notice"><i class="fa fa-info-circle" aria-hidden="true"></i> <?= $escape(t('Some history is unavailable. Current holder is from the task record.')) ?></div>
    <?php elseif ($timeline['mismatch']): ?>
        <div class="twt-notice"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> <?= $escape(t('Current assignment differs from the recorded route.')) ?></div>
    <?php elseif (!$timeline['initial_known']): ?>
        <div class="twt-notice"><i class="fa fa-info-circle" aria-hidden="true"></i> <?= $escape(t('Creation-time assignment not recorded.')) ?></div>
    <?php endif ?>
</section>
