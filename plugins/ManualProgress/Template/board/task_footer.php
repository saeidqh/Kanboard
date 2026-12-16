<?php if (! empty($task['category_id'])): ?>
<div class="task-board-category-container task-board-category-container-color">
    <span class="task-board-category category-<?= $this->text->e($task['category_name']) ?> <?= $task['category_color_id'] ? "color-{$task['category_color_id']}" : '' ?>">
        <?php if (! empty($not_editable)): ?>
            <?= $this->text->e($task['category_name']) ?>
        <?php else: ?>
            <?= $this->url->link(
                $this->text->e($task['category_name']),
                'TaskModificationController',
                'edit',
                array('task_id' => $task['id'], 'project_id' => $task['project_id']),
                false,
                'js-modal-medium'
            ) ?>
        <?php endif ?>
    </span>
</div>
<?php endif ?>

<?php
// ===== Dual progress: Self (gray) + Accept (green) stacked =====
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

<?php if ($hasManual || $hasAccept): ?>
<div class="mp-bar-wrap mp-dual"
     data-task-id="<?= $taskId ?>"
     data-project-id="<?= (int) $task['project_id'] ?>"
     data-manual="<?= $hasManual ? (int) $manualPct : '' ?>"
     data-accept="<?= $hasAccept ? (int) $acceptPct : '' ?>"
     data-accepter="<?= $this->text->e($accepterName) ?>"
     title="<?= $hasManual ? (t('Self') . ': ' . (int) $manualPct . '%') : '' ?><?= ($hasManual && $hasAccept) ? ' | ' : '' ?><?= $hasAccept ? (t('Accept') . ': ' . (int) $acceptPct . '%' . ($accepterName !== '' ? ' — ' . $accepterName : '')) : '' ?>">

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
<?php endif ?>

<?php
// Priority badge on card — single source of truth
// 0=Low, 1=Medium, 2=High, 3+=Critical
$prio = array_key_exists('priority', $task) && $task['priority'] !== '' && $task['priority'] !== null
    ? (int) $task['priority']
    : null;
if ($prio !== null):
    $prioLabels = array(
        0 => 'Low',
        1 => 'Medium',
        2 => 'High',
        3 => 'Critical',
        4 => 'Critical',
        5 => 'Critical',
    );
    $prioText = isset($prioLabels[$prio]) ? $prioLabels[$prio] : ('P' . $prio);
?>
<span class="prio-badge prio-<?= (int) $prio ?>"
      data-priority="<?= (int) $prio ?>"
      title="<?= t('Priority') ?>: <?= $this->text->e($prioText) ?> (<?= (int) $prio ?>)"><?= $this->text->e($prioText) ?></span>
<?php endif ?>

<div class="task-board-icons">
    <div class="task-board-icons-row">
        <?php if (! empty($task['date_due'])): ?>
            <span class="task-date <?= time() > $task['date_due'] ? 'task-date-overdue' : (date('Y-m-d', $task['date_due']) === date('Y-m-d') ? 'task-date-today' : '') ?>">
                <i class="fa fa-calendar"></i>
                <?= $this->dt->datetime($task['date_due']) ?>
            </span>
        <?php endif ?>

        <?= $this->hook->render('template:board:task:icons', array('task' => $task)) ?>
    </div>
</div>

<?= $this->hook->render('template:board:task:footer', array('task' => $task)) ?>
