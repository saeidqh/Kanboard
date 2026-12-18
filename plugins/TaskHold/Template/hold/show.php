<div class="page-header">
    <h2><?= t('Hold reason') ?> #<?= (int)$hold['id'] ?></h2>
</div>

<div class="th-show-card">
    <p>
        <strong><?= t('Task') ?>:</strong>
        <?php if (!empty($task)): ?>
            <?= $this->url->link(
                '#'.$task['id'].' '.$this->text->e($task['title']),
                'TaskViewController', 'show',
                array('task_id' => $task['id'], 'project_id' => $task['project_id'])
            ) ?>
        <?php else: ?>
            #<?= (int)$hold['task_id'] ?>
        <?php endif ?>
    </p>
    <p><strong><?= t('Hold reason') ?>:</strong></p>
    <div class="th-desc"><?= nl2br($this->text->e($hold['description'] ?: $hold['title'])) ?></div>
    <p>
        <strong><?= t('By') ?>:</strong>
        <?= $this->text->e(!empty($user['name']) ? $user['name'] : (!empty($user['username']) ? $user['username'] : '#'.$hold['user_id'])) ?>
    </p>
    <p><strong><?= t('Started') ?>:</strong> <?= $this->dt->datetime($hold['created_at']) ?></p>
    <p><strong><?= t('Duration (hours)') ?>:</strong> <?= number_format(max(0, ((int)$hold['released_at'] ?: time()) - (int)$hold['created_at']) / 3600, 2) ?></p>
    <p>
        <strong><?= t('Status') ?>:</strong>
        <?php if (!empty($hold['is_active'])): ?>
            <span class="th-badge th-badge-active"><?= t('Active Hold') ?></span>
        <?php else: ?>
            <span class="th-badge th-badge-released"><?= t('Released') ?></span>
            <?php if (!empty($hold['released_at'])): ?>
                — <?= $this->dt->datetime($hold['released_at']) ?>
            <?php endif ?>
        <?php endif ?>
    </p>
</div>
