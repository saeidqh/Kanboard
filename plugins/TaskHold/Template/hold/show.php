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
    <p><strong><?= t('Title') ?>:</strong> <?= $this->text->e($hold['title']) ?></p>
    <p><strong><?= t('Description') ?>:</strong></p>
    <div class="th-desc"><?= nl2br($this->text->e($hold['description'] ?: '—')) ?></div>
    <p>
        <strong><?= t('By') ?>:</strong>
        <?= $this->text->e(!empty($user['name']) ? $user['name'] : (!empty($user['username']) ? $user['username'] : '#'.$hold['user_id'])) ?>
    </p>
    <p><strong><?= t('Created') ?>:</strong> <?= $this->dt->datetime($hold['created_at']) ?></p>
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
