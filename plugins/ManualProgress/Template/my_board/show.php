<div class="page-header mp-myboard-header">
    <h2>
        <i class="fa fa-th-large"></i>
        <?= t('My Board') ?>
        <small class="mp-myboard-sub"><?= t('Tasks I created, own, or appear in the forward chain') ?></small>
    </h2>
</div>

<div class="mp-myboard-filters">
    <span class="mp-myboard-chip mp-chip-all"><?= t('Total') ?>: <strong><?= (int) $stats['total'] ?></strong></span>
    <span class="mp-myboard-chip mp-chip-owner"><?= t('Assignee') ?>: <strong><?= (int) $stats['as_owner'] ?></strong></span>
    <span class="mp-myboard-chip mp-chip-creator"><?= t('Creator') ?>: <strong><?= (int) $stats['as_creator'] ?></strong></span>
    <span class="mp-myboard-chip mp-chip-forward"><?= t('Forward chain') ?>: <strong><?= (int) $stats['as_forward'] ?></strong></span>
    <span class="mp-myboard-chip mp-chip-open"><?= t('Open') ?>: <strong><?= (int) $stats['open'] ?></strong></span>
    <span class="mp-myboard-chip mp-chip-closed"><?= t('Closed') ?>: <strong><?= (int) $stats['closed'] ?></strong></span>
</div>

<?php if (empty($columns)): ?>
    <p class="alert"><?= t('No tasks found for your involvement.') ?></p>
<?php else: ?>
<div class="mp-myboard-board">
    <?php foreach ($columns as $colKey => $col): ?>
        <div class="mp-myboard-column">
            <div class="mp-myboard-column-header">
                <span class="mp-myboard-column-title"><?= $this->text->e($col['title']) ?></span>
                <span class="mp-myboard-column-count"><?= count($col['tasks']) ?></span>
            </div>
            <div class="mp-myboard-column-body">
                <?php if (empty($col['tasks'])): ?>
                    <div class="mp-myboard-empty"><?= t('Empty') ?></div>
                <?php else: ?>
                    <?php foreach ($col['tasks'] as $task): ?>
                        <?php
                        $prio = isset($task['priority']) ? (int) $task['priority'] : 0;
                        $prioNames = array(0 => 'Low', 1 => 'Medium', 2 => 'High', 3 => 'Critical', 4 => 'Critical', 5 => 'Critical');
                        $prioLabel = isset($prioNames[$prio]) ? $prioNames[$prio] : ('P' . $prio);
                        $roles = array();
                        if (!empty($task['_role_owner'])) $roles[] = t('Assignee');
                        if (!empty($task['_role_creator'])) $roles[] = t('Creator');
                        if (!empty($task['_role_forward'])) $roles[] = t('Forward');
                        $taskUrl = $this->url->href('TaskViewController', 'show', array(
                            'task_id' => $task['id'],
                            'project_id' => $task['project_id'],
                        ));
                        $boardUrl = $this->url->href('BoardViewController', 'show', array(
                            'project_id' => $task['project_id'],
                        ));
                        ?>
                        <a class="mp-myboard-card color-<?= $this->text->e($task['color_id']) ?>" href="<?= $taskUrl ?>">
                            <div class="mp-myboard-card-top">
                                <span class="mp-myboard-id">#<?= (int) $task['id'] ?></span>
                                <span class="prio-badge prio-<?= $prio ?>"><?= $this->text->e($prioLabel) ?></span>
                            </div>
                            <div class="mp-myboard-card-title"><?= $this->text->e($task['title']) ?></div>
                            <div class="mp-myboard-card-meta">
                                <span><i class="fa fa-folder-o"></i> <?= $this->text->e($task['project_name']) ?></span>
                                <?php if (!empty($task['column_name'])): ?>
                                    <span><i class="fa fa-columns"></i> <?= $this->text->e($task['column_name']) ?></span>
                                <?php endif ?>
                            </div>
                            <?php if (!empty($roles)): ?>
                                <div class="mp-myboard-card-roles">
                                    <?php foreach ($roles as $r): ?>
                                        <span class="mp-role-tag"><?= $this->text->e($r) ?></span>
                                    <?php endforeach ?>
                                </div>
                            <?php endif ?>
                            <div class="mp-myboard-card-links" onclick="event.stopPropagation();">
                                <a href="<?= $boardUrl ?>" class="mp-mini-board-link" title="<?= t('Open project board') ?>">
                                    <i class="fa fa-th"></i> <?= t('Board') ?>
                                </a>
                            </div>
                        </a>
                    <?php endforeach ?>
                <?php endif ?>
            </div>
        </div>
    <?php endforeach ?>
</div>
<?php endif ?>
