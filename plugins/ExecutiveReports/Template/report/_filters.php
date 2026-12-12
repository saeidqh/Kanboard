<?php
$filters = isset($filters) ? $filters : array(
    'project_id' => 0,
    'from_date' => '',
    'to_date' => '',
    'category_id' => 0,
    'owner_id' => 0,
    'department_id' => 0,
);
$projects = isset($projects) ? $projects : array();
$categories = isset($categories) ? $categories : array();
$departments = isset($departments) ? $departments : array();
$people = isset($people) ? $people : array();
$action = isset($filter_action) ? $filter_action : 'lifecycle';
?>
<form method="post" action="<?= $this->url->href('ReportController', $action, array('plugin' => 'ExecutiveReports')) ?>" class="er-filters">
    <?= $this->form->csrf() ?>
    <div class="er-filters-row">
        <div class="er-field">
            <label><?= t('Project') ?></label>
            <select name="project_id">
                <option value="0"><?= t('All accessible projects') ?></option>
                <?php foreach ($projects as $p): ?>
                    <option value="<?= (int)$p['id'] ?>" <?= ((int)$filters['project_id'] === (int)$p['id']) ? 'selected' : '' ?>>
                        <?= $this->text->e($p['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="er-field">
            <label><?= t('Department') ?></label>
            <select name="department_id">
                <option value="0"><?= t('All departments') ?></option>
                <option value="-1" <?= (isset($filters['department_id']) && (int)$filters['department_id'] === -1) ? 'selected' : '' ?>><?= t('No department') ?></option>
                <?php foreach ($departments as $d): ?>
                    <option value="<?= (int)$d['id'] ?>" <?= (isset($filters['department_id']) && (int)$filters['department_id'] === (int)$d['id']) ? 'selected' : '' ?>>
                        <?= $this->text->e($d['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="er-field">
            <label><?= t('Category') ?></label>
            <select name="category_id">
                <option value="0"><?= t('All categories') ?></option>
                <option value="-1" <?= ((int)$filters['category_id'] === -1) ? 'selected' : '' ?>><?= t('Uncategorized') ?></option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= ((int)$filters['category_id'] === (int)$c['id']) ? 'selected' : '' ?>>
                        <?= $this->text->e($c['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="er-field">
            <label><?= t('Person') ?> (<?= t('Assignee') ?>)</label>
            <select name="owner_id">
                <option value="0"><?= t('All people') ?></option>
                <?php foreach ($people as $u): ?>
                    <option value="<?= (int)$u['id'] ?>" <?= ((int)$filters['owner_id'] === (int)$u['id']) ? 'selected' : '' ?>>
                        <?= $this->text->e($u['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="er-field">
            <label><?= t('From date') ?></label>
            <input type="text" name="from_date" class="form-date" value="<?= $this->text->e($filters['from_date']) ?>" placeholder="YYYY/MM/DD" autocomplete="off">
        </div>
        <div class="er-field">
            <label><?= t('To date') ?></label>
            <input type="text" name="to_date" class="form-date" value="<?= $this->text->e($filters['to_date']) ?>" placeholder="YYYY/MM/DD" autocomplete="off">
        </div>
        <div class="er-field er-field-actions">
            <label>&nbsp;</label>
            <button type="submit" class="btn btn-blue"><?= t('Apply filters') ?></button>
        </div>
    </div>
</form>
