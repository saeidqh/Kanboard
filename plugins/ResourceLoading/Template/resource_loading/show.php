<div class="page-header">
    <h2><?= t('Resource Loading Chart') ?></h2>
    <ul>
        <li><?= t('Shows workload (hours) of assignees across all projects you can access') ?></li>
        <?php if (!empty($hierarchy_scoped)): ?>
        <li style="color:#0d6efd"><?= t('Scoped by organizational hierarchy: you only see your subordinates (same rule as task assign/forward)') ?></li>
        <?php endif ?>
    </ul>
</div>

<link rel="stylesheet" href="<?= $this->url->dir() ?>plugins/ResourceLoading/Assets/css/resource_loading.css">

<div class="resource-loading-filters panel">
    <form id="resource-loading-form"
          class="form-inline"
          onsubmit="return false;"
          data-url="<?= $this->url->to('ResourceLoadingController', 'data', array('plugin' => 'ResourceLoading')) ?>"
          data-export-url="<?= $this->url->to('ResourceLoadingController', 'export', array('plugin' => 'ResourceLoading')) ?>"
          data-capacity-label="<?= t('Capacity') ?>"
          data-no-data-label="<?= t('No data for selected filters') ?>">

        <?= $this->form->csrf() ?>

        <div class="form-columns">
            <div class="form-column">
                <label for="start_date"><?= t('From') ?></label>
                <input type="text" name="start_date" id="start_date" value="<?= date('Y/m/d') ?>" class="form-input form-date" placeholder="YYYY/MM/DD" autocomplete="off">
                <div class="jalali-hint" id="start_jalali"></div>
            </div>
            <div class="form-column">
                <label for="end_date"><?= t('To') ?></label>
                <input type="text" name="end_date" id="end_date" value="<?= date('Y/m/d', strtotime('+' . (int)$default_days . ' days')) ?>" class="form-input form-date" placeholder="YYYY/MM/DD" autocomplete="off">
                <div class="jalali-hint" id="end_jalali"></div>
            </div>
            <div class="form-column">
                <label for="capacity"><?= t('Daily capacity (hours)') ?></label>
                <input type="number" name="capacity" id="capacity" value="<?= (int)$default_capacity ?>" min="1" max="24" step="0.5" class="form-input" style="width:80px">
            </div>
            <div class="form-column" style="padding-top:22px">
                <label class="checkbox-label">
                    <input type="checkbox" name="working_days_only" id="working_days_only" value="1" checked>
                    <?= t('Working days only (exclude Thu & Fri)') ?>
                </label>
            </div>
        </div>

        <div class="form-columns" style="margin-top:12px">
            <div class="form-column">
                <label><?= t('Users (leave empty = all)') ?></label>
                <select name="user_ids[]" id="user_ids" multiple size="6" class="form-input" style="min-width:200px">
                    <?php foreach ($users as $id => $name): ?>
                        <option value="<?= (int)$id ?>"><?= $this->text->e($name) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="form-column">
                <label><?= t('Groups / Departments (leave empty = all)') ?></label>
                <select name="group_ids[]" id="group_ids" multiple size="6" class="form-input" style="min-width:200px">
                    <?php foreach ($groups as $id => $name): ?>
                        <option value="<?= (int)$id ?>"><?= $this->text->e($name) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="form-column">
                <label><?= t('Projects / Disciplines (leave empty = all accessible)') ?></label>
                <select name="project_ids[]" id="project_ids" multiple size="6" class="form-input" style="min-width:220px">
                    <?php foreach ($projects as $project): ?>
                        <option value="<?= (int)$project['id'] ?>"><?= $this->text->e($project['name']) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
        </div>

        <div style="margin-top:14px">
            <button type="button" id="btn-update" class="btn btn-blue"><?= t('Update Chart') ?></button>
            <button type="button" id="btn-reset" class="btn"><?= t('Reset') ?></button>
            <button type="button" id="btn-export" class="btn"><?= t('Export Excel (CSV)') ?></button>
        </div>
    </form>
</div>

<div class="resource-loading-chart-wrapper panel">
    <div id="resource-loading-status" style="padding:8px;color:#666;font-size:0.9em">Initializing…</div>
    <canvas id="resourceLoadingChart" height="120"></canvas>
    <div id="resource-loading-legend" style="margin-top:10px;font-size:0.9em;color:#666"></div>
    <div class="overload-hint">میله قرمز = overload (بیش از ظرفیت روزانه)</div>
</div>

<div class="resource-loading-summary panel" id="resource-loading-summary" style="display:none">
    <h3><?= t('Summary') ?></h3>
    <table class="table-fixed table-small">
        <thead>
            <tr>
                <th><?= t('User') ?></th>
                <th><?= t('Total hours in range') ?></th>
                <th><?= t('Overload days') ?></th>
            </tr>
        </thead>
        <tbody id="summary-body"></tbody>
    </table>
</div>

<script src="<?= $this->url->dir() ?>plugins/ResourceLoading/Assets/js/chart.umd.min.js"></script>
<script src="<?= $this->url->dir() ?>plugins/ResourceLoading/Assets/js/resource_loading.js"></script>
