<div class="page-header">
    <h2><?= t('Action Permissions') ?></h2>
    <ul>
        <li><?= $this->url->link(t('Back to Organizational Structure'), 'HierarchicalRoleController', 'index', array('plugin' => 'HierarchicalRoles', 'project_id' => $project['id'])) ?></li>
    </ul>
</div>

<div class="panel">
    <h3><?= t('Select organizational role') ?></h3>
    <form method="get" action="<?= $this->url->href('HierarchicalRoleController', 'permissions', array('plugin' => 'HierarchicalRoles', 'project_id' => $project['id'])) ?>">
        <input type="hidden" name="controller" value="HierarchicalRoleController">
        <input type="hidden" name="action" value="permissions">
        <input type="hidden" name="plugin" value="HierarchicalRoles">
        <input type="hidden" name="project_id" value="<?= (int) $project['id'] ?>">
        <select name="role_id" onchange="this.form.submit()" class="form-control">
            <option value=""><?= t('Choose a role') ?></option>
            <?php foreach ($roles as $role): ?>
                <option value="<?= (int) $role['id'] ?>" <?= $selected_role && (int) $selected_role['id'] === (int) $role['id'] ? 'selected' : '' ?>>
                    <?= $this->text->e(str_repeat('— ', max(0, (int) $role['level'] - 1)) . $role['title']) ?>
                </option>
            <?php endforeach ?>
        </select>
    </form>
</div>

<?php if (!$selected_role): ?>
    <p class="alert alert-info"><?= t('Select a role to manage its action permissions.') ?></p>
<?php else: ?>
    <div class="panel">
        <h3><?= t('Permissions for: %s', $this->text->e($selected_role['title'])) ?></h3>
        <p class="form-help"><?= t('Choose the exact actions granted to this role. Unchecked actions are not granted by this table.') ?></p>

        <form method="post" action="<?= $this->url->href('HierarchicalRoleController', 'savePermissions', array('plugin' => 'HierarchicalRoles', 'project_id' => $project['id'])) ?>">
            <?= $this->form->csrf() ?>
            <input type="hidden" name="role_id" value="<?= (int) $selected_role['id'] ?>">

            <div class="form-row" style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:12px;">
                <label style="min-width:180px;flex:1;">
                    <?= t('Module') ?>
                    <select id="hr-module-filter" class="form-control">
                        <option value=""><?= t('All modules') ?></option>
                        <?php foreach ($modules as $module): ?>
                            <option value="<?= (int) $module['id'] ?>"><?= $this->text->e($module['name']) ?></option>
                        <?php endforeach ?>
                    </select>
                </label>
                <label style="min-width:180px;flex:1;">
                    <?= t('Operation type') ?>
                    <select id="hr-operation-filter" class="form-control">
                        <option value=""><?= t('All operations') ?></option>
                        <?php foreach (array('create' => 'Create', 'edit' => 'Edit', 'delete' => 'Delete', 'view' => 'View', 'other' => 'Other') as $key => $label): ?>
                            <option value="<?= $this->text->e($key) ?>"><?= t($label) ?></option>
                        <?php endforeach ?>
                    </select>
                </label>
                <label style="min-width:180px;flex:1;">
                    <?= t('Search') ?>
                    <input type="search" id="hr-global-search" class="form-control" placeholder="<?= t('Search title, code, controller or action') ?>">
                </label>
            </div>

            <div style="margin:8px 0;">
                <button type="button" class="btn btn-small" id="hr-select-visible"><?= t('Select visible') ?></button>
                <button type="button" class="btn btn-small" id="hr-unselect-visible"><?= t('Unselect visible') ?></button>
                <span id="hr-visible-count" style="margin-left:8px;color:#777;"></span>
            </div>

            <div style="overflow:auto;max-height:65vh;">
                <table class="table-striped table-scrolling" id="hr-permissions-table">
                    <thead>
                        <tr>
                            <th><?= t('Grant') ?></th>
                            <th><?= t('ID') ?><br><input class="form-control hr-col-search" data-col="1" placeholder="<?= t('Search ID') ?>"></th>
                            <th><?= t('Title') ?><br><input class="form-control hr-col-search" data-col="2" placeholder="<?= t('Search title') ?>"></th>
                            <th><?= t('Module') ?><br><input class="form-control hr-col-search" data-col="3" placeholder="<?= t('Search module') ?>"></th>
                            <th><?= t('Type') ?><br><input class="form-control hr-col-search" data-col="4" placeholder="<?= t('Search type') ?>"></th>
                            <th><?= t('Controller') ?><br><input class="form-control hr-col-search" data-col="5" placeholder="<?= t('Search controller') ?>"></th>
                            <th><?= t('Action') ?><br><input class="form-control hr-col-search" data-col="6" placeholder="<?= t('Search action') ?>"></th>
                            <th><?= t('Scope') ?><br><input class="form-control hr-col-search" data-col="7" placeholder="<?= t('Search scope') ?>"></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($permissions as $permission):
                        $moduleName = '';
                        foreach ($modules as $module) {
                            if ((int) $module['id'] === (int) $permission['module_id']) { $moduleName = $module['name']; break; }
                        }
                        $checked = in_array((int) $permission['id'], $granted_ids, true);
                        $isProjectScope = $permission['access_scope'] === 'project';
                    ?>
                        <tr data-module="<?= (int) $permission['module_id'] ?>" data-operation="<?= $this->text->e($permission['operation_type']) ?>">
                            <td><input type="checkbox" class="hr-permission-check" name="permissions[]" value="<?= (int) $permission['id'] ?>" <?= $checked ? 'checked' : '' ?> <?= !$isProjectScope ? 'disabled title="Application-level action: not assignable to project roles"' : '' ?>></td>
                            <td><?= (int) $permission['id'] ?></td>
                            <td><?= $this->text->e($permission['title']) ?></td>
                            <td><?= $this->text->e($moduleName) ?></td>
                            <td><?= $this->text->e($permission['operation_type']) ?></td>
                            <td><?= $this->text->e($permission['controller']) ?></td>
                            <td><?= $this->text->e($permission['action']) ?></td>
                            <td><?= $this->text->e($permission['access_scope']) ?></td>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <div class="form-actions" style="margin-top:16px;">
                <button type="submit" class="btn btn-blue"><?= t('Save permissions') ?></button>
            </div>
        </form>
    </div>

<script>
(function () {
    var table = document.getElementById('hr-permissions-table');
    if (!table) return;
    var rows = Array.prototype.slice.call(table.querySelectorAll('tbody tr'));
    var moduleFilter = document.getElementById('hr-module-filter');
    var operationFilter = document.getElementById('hr-operation-filter');
    var globalSearch = document.getElementById('hr-global-search');
    var columnInputs = Array.prototype.slice.call(document.querySelectorAll('.hr-col-search'));
    var count = document.getElementById('hr-visible-count');

    function applyFilters() {
        var shown = 0;
        rows.forEach(function (row) {
            var ok = !moduleFilter.value || row.getAttribute('data-module') === moduleFilter.value;
            ok = ok && (!operationFilter.value || row.getAttribute('data-operation') === operationFilter.value);
            var allText = row.textContent.toLowerCase();
            ok = ok && (!globalSearch.value || allText.indexOf(globalSearch.value.toLowerCase()) !== -1);
            columnInputs.forEach(function (input) {
                var cell = row.cells[parseInt(input.getAttribute('data-col'), 10)];
                if (input.value && cell && cell.textContent.toLowerCase().indexOf(input.value.toLowerCase()) === -1) ok = false;
            });
            row.style.display = ok ? '' : 'none';
            if (ok) shown++;
        });
        count.textContent = shown + ' / ' + rows.length;
    }
    [moduleFilter, operationFilter, globalSearch].forEach(function (el) {
        el.addEventListener('input', applyFilters);
        el.addEventListener('change', applyFilters);
    });
    columnInputs.forEach(function (el) { el.addEventListener('input', applyFilters); });
    document.getElementById('hr-select-visible').addEventListener('click', function () {
        rows.forEach(function (row) {
            if (row.style.display !== 'none') row.querySelector('.hr-permission-check').checked = true;
        });
    });
    document.getElementById('hr-unselect-visible').addEventListener('click', function () {
        rows.forEach(function (row) {
            if (row.style.display !== 'none') row.querySelector('.hr-permission-check').checked = false;
        });
    });
    applyFilters();
}());
</script>
<?php endif ?>
