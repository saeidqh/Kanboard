<?php
if (empty($task['id'])) {
    return;
}
$history = $this->holdDetails->history($task);
if ($history === null) {
    return;
}
$holds = $history['rows'];
if (empty($holds)) {
    ?>
    <details class="accordion-section th3-hold-details" open>
        <summary class="accordion-title th3-summary-title">
            <span><i class="fa fa-pause-circle" aria-hidden="true"></i> <?= t('Hold reasons') ?></span>
        </summary>
        <div class="accordion-content th3-content">
            <p class="th3-note"><?= $history['unavailable'] ? t('Hold history unavailable. Check the application error log.') : t('No visible hold records.') ?></p>
        </div>
    </details>
    <?php
    return;
}
$now = time();
$rows = array();
$total = 0;
$current = 0;
$activeCount = 0;
$unknownCount = 0;
foreach ($holds as $h) {
    $start = (int) $h['created_at'];
    $end = (int) $h['released_at'];
    $active = !empty($h['is_active']) && $end <= 0;
    $valid = $start > 0 && $start <= $now && ($active || ($end >= $start && $end <= $now));
    $seconds = $valid ? max(0, ($active ? $now : $end) - $start) : null;
    if ($active) {
        $activeCount++;
    }
    if ($seconds === null) {
        $unknownCount++;
    } else {
        $total += $seconds;
        if ($active) $current += $seconds;
    }
    $h['_duration'] = $seconds;
    $h['_live'] = $active && $valid;
    $h['_active'] = $active;
    $rows[] = $h;
}
$liveCount = count(array_filter($rows, function ($h) { return $h['_live']; }));
$format = function ($seconds) {
    $seconds = max(0, (int) $seconds);
    $days = intdiv($seconds, 86400);
    $hours = intdiv($seconds % 86400, 3600);
    $mins = intdiv($seconds % 3600, 60);
    return ($days ? $days.'d ' : '').sprintf('%02dh %02dm %02ds', $hours, $mins, $seconds % 60);
};
?>
<details class="accordion-section th3-hold-details" open>
    <summary class="accordion-title th3-summary-title">
        <span><i class="fa fa-pause-circle" aria-hidden="true"></i> <?= t('Hold reasons') ?></span>
        <?php if ($activeCount): ?><span class="th-badge th-badge-active"><?= t('Active Hold') ?></span><?php endif ?>
    </summary>
    <div class="accordion-content th3-content">
        <div class="th3-metrics">
            <div class="th3-metric">
                <span><?= t('Total hold time') ?></span>
                <strong dir="ltr" data-th3-duration="<?= (int) $total ?>" data-th3-rate="<?= (int) $liveCount ?>"><?= $format($total) ?></strong>
            </div>
            <div class="th3-metric">
                <span><?= t('Current hold time') ?></span>
                <?php if ($activeCount && !$liveCount): ?>
                    <strong><?= t('Unknown') ?></strong>
                <?php elseif ($activeCount): ?>
                    <strong dir="ltr" data-th3-duration="<?= (int) $current ?>" data-th3-rate="<?= (int) $liveCount ?>"><?= $format($current) ?></strong>
                <?php else: ?>
                    <strong class="th3-subdued"><?= t('Not on hold') ?></strong>
                <?php endif ?>
            </div>
            <div class="th3-metric">
                <span><?= t('Hold periods') ?></span>
                <strong><?= count($rows) ?></strong>
            </div>
        </div>
        <?php if ($unknownCount): ?>
            <p class="th3-note"><?= t('Total includes only periods with known timestamps.') ?></p>
        <?php endif ?>
        <div class="th3-history">
            <?php foreach ($rows as $h): ?>
                <article class="th3-period <?= $h['_active'] ? 'th3-period-active' : '' ?>">
                    <div class="th3-period-header">
                        <a class="th3-id" href="<?= $this->url->href('TaskHoldController', 'show', array('plugin'=>'TaskHold', 'hold_id'=>$h['id'], 'project_id'=>$h['project_id'])) ?>">HOLD-<?= (int) $h['id'] ?></a>
                        <span class="th-badge <?= $h['_active'] ? 'th-badge-active' : 'th-badge-released' ?>"><?= $h['_active'] ? t('Active') : t('Released') ?></span>
                        <?php if ($h['_duration'] === null): ?>
                            <strong class="th3-period-duration"><?= t('Unknown') ?></strong>
                        <?php else: ?>
                            <strong class="th3-period-duration" dir="ltr" data-th3-duration="<?= (int) $h['_duration'] ?>" data-th3-rate="<?= $h['_live'] ? 1 : 0 ?>"><?= $format($h['_duration']) ?></strong>
                        <?php endif ?>
                    </div>
                    <div class="th3-period-meta">
                        <div><span><?= t('Created') ?>:</span> <bdi><?= (int)$h['created_at'] > 0 ? $this->dt->datetime($h['created_at']) : t('Unknown') ?></bdi></div>
                        <div><span><?= t('Released') ?>:</span> <bdi><?= (int)$h['released_at'] > 0 ? $this->dt->datetime($h['released_at']) : ($h['_active'] ? t('Ongoing') : t('Unknown')) ?></bdi></div>
                        <div><span><?= t('By') ?>:</span>
                            <bdi><?= $this->text->e($h['_actor_label']) ?></bdi>
                        </div>
                    </div>
                    <div class="th3-reason" dir="auto" data-bidi-content><?= $this->text->e(trim((string)$h['description']) !== '' ? $h['description'] : $h['title']) ?></div>
                </article>
            <?php endforeach ?>
        </div>
    </div>
</details>
