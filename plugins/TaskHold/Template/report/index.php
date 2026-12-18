<div class="page-header">
    <h2><?= t('Hold report') ?></h2>
</div>

<form method="post" action="<?= $this->url->href('TaskHoldController', 'report', array('plugin' => 'TaskHold')) ?>" class="th-filters">
    <?= $this->form->csrf() ?>
    <div class="th-filters-row">
        <div class="th-field">
            <label><?= t('Project') ?></label>
            <select name="project_id">
                <option value="0"><?= t('All projects') ?></option>
                <?php foreach ($projects as $p): ?>
                    <option value="<?= (int)$p['id'] ?>" <?= ((int)$filters['project_id'] === (int)$p['id']) ? 'selected' : '' ?>>
                        <?= $this->text->e($p['name']) ?>
                    </option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="th-field">
            <label><?= t('From date') ?></label>
            <input type="text" name="from_date" class="form-date" value="<?= $this->text->e($filters['from_date']) ?>" placeholder="YYYY/MM/DD" autocomplete="off">
        </div>
        <div class="th-field">
            <label><?= t('To date') ?></label>
            <input type="text" name="to_date" class="form-date" value="<?= $this->text->e($filters['to_date']) ?>" placeholder="YYYY/MM/DD" autocomplete="off">
        </div>
        <div class="th-field" style="padding-top:22px">
            <label>
                <input type="checkbox" name="only_active" value="1" <?= !empty($filters['only_active']) ? 'checked' : '' ?>>
                <?= t('Only active holds') ?>
            </label>
        </div>
        <div class="th-field" style="padding-top:22px">
            <button type="submit" class="btn btn-blue"><?= t('Apply') ?></button>
        </div>
    </div>
</form>

<table class="table-fixed table-small">
    <thead>
        <tr>
            <th><?= t('Hold #') ?></th>
            <th><?= t('Task') ?></th>
            <th><?= t('Hold reason') ?></th>
            <th><?= t('By') ?></th>
            <th><?= t('Started') ?></th>
            <th><?= t('Released') ?></th>
            <th><?= t('Duration (hours)') ?></th>
            <th><?= t('Status') ?></th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($rows)): ?>
        <tr><td colspan="8"><?= t('No hold records.') ?></td></tr>
    <?php else: ?>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td>
                    <a href="<?= $this->url->href('TaskHoldController', 'show', array('plugin' => 'TaskHold', 'hold_id' => $r['id'], 'project_id' => $r['project_id'])) ?>">
                        HOLD-<?= (int)$r['id'] ?>
                    </a>
                </td>
                <td>
                    <a href="<?= $this->url->href('TaskViewController', 'show', array('task_id' => $r['task_id'], 'project_id' => $r['project_id'])) ?>">
                        #<?= (int)$r['task_id'] ?>
                        <?= $this->text->e(isset($r['task_title']) ? $r['task_title'] : '') ?>
                    </a>
                </td>
                <td><?= $this->text->e($r['description'] ?: $r['title']) ?></td>
                <td><?= $this->text->e(!empty($r['user_name']) ? $r['user_name'] : $r['username']) ?></td>
                <td><?= $this->dt->datetime($r['created_at']) ?></td>
                <td><?= !empty($r['released_at']) ? $this->dt->datetime($r['released_at']) : '—' ?></td>
                <td><?= number_format($r['duration_seconds']/3600,2) ?></td>
                <td>
                    <?php if (!empty($r['is_active'])): ?>
                        <span class="th-badge th-badge-active"><?= t('Active') ?></span>
                    <?php else: ?>
                        <span class="th-badge th-badge-released"><?= t('Released') ?></span>
                    <?php endif ?>
                </td>
            </tr>
        <?php endforeach ?>
    <?php endif ?>
    </tbody>
</table>
