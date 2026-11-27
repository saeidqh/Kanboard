<div class="tf-chain-list">
    <div class="page-header">
        <h2><?= $this->text->e($title) ?></h2>
        <p>#<?= (int) $task['id'] ?> — <?= $this->text->e($task['title']) ?></p>
    </div>

    <?php if (empty($chain)): ?>
        <p class="alert"><?= t('No forward history yet.') ?></p>
    <?php else: ?>
        <table class="table-small table-striped">
            <thead>
                <tr>
                    <th><?= t('From') ?></th>
                    <th><?= t('To') ?></th>
                    <th><?= t('When') ?></th>
                    <th><?= t('Elapsed') ?></th>
                    <th><?= t('Note') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($chain as $row): ?>
                    <tr>
                        <td><?= $this->text->e($row['from']) ?></td>
                        <td><?= $this->text->e($row['to']) ?></td>
                        <td><?= $this->dt->datetime($row['at']) ?></td>
                        <td><?= $this->text->e($row['elapsed']) ?></td>
                        <td><?= $this->text->e($row['note'] ?: '—') ?></td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    <?php endif ?>
</div>
