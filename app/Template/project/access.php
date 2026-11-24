<div class="page-header">
    <h2><?= t('Granular Module & Action Access Control') ?></h2>
    <ul>
        <li><?= $this->url->link(t('Back to Roles'), 'HierarchicalRoleController', 'index', array('plugin' => 'HierarchicalRoles', 'project_id' => $project['id'])) ?></li>
    </ul>
</div>

<p class="alert alert-info">
    <?= t('Filter permissions by Module or Action Type (Create, Edit, Delete, View) and assign them to organizational roles.') ?>
</p>

<!-- فیلترهای دراپ‌دان و سرچ سریع -->
<div class="filter-box" style="margin-bottom: 15px; display: flex; gap: 15px;">
    <div>
        <label><?= t('Filter Module:') ?></label>
        <select id="filter-module" class="input-select">
            <option value=""><?= t('All Modules') ?></option>
            <?php foreach ($modules as $module): ?>
                <option value="<?= $module['slug'] ?>"><?= $this->text->e($module['name']) ?></option>
            <?php endforeach ?>
        </select>
    </div>
    <div>
        <label><?= t('Filter Action Type:') ?></label>
        <select id="filter-type" class="input-select">
            <option value=""><?= t('All Types') ?></option>
            <option value="create">Create</option>
            <option value="edit">Edit</option>
            <option value="delete">Delete</option>
            <option value="view">View</option>
            <option value="manage">Manage</option>
        </select>
    </div>
</div>

<form method="post" action="<?= $this->url->href('HierarchicalRoleController', 'saveGranularAccess', array('plugin' => 'HierarchicalRoles', 'project_id' => $project['id'])) ?>">
    <?= $this->form->csrf() ?>

    <div class="table-list" style="overflow-x:auto;">
    <table class="table-striped table-scrolling" id="permissions-table">
        <thead>
            <tr>
                <th><?= t('Role') ?> / <?= t('Level') ?></th>
                <?php foreach ($all_permissions as $perm): ?>
                    <th class="perm-col" data-module="<?= $perm['module_slug'] ?>" data-type="<?= $perm['action_type'] ?>" style="text-align:center; min-width:120px;" title="<?= $this->text->e($perm['description']) ?>">
                        <strong><?= $this->text->e($perm['title']) ?></strong><br>
                        <small style="color:#666;"><?= $perm['module_slug'] ?> | <em><?= $perm['action_type'] ?></em></small>
                    </th>
                <?php endforeach ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($roles as $role): ?>
            <tr>
                <td><strong><?= $this->text->e($role['title']) ?></strong> (L<?= $role['level'] ?>)</td>
                <?php foreach ($all_permissions as $perm):
                    $isChecked = isset($role_permissions[$role['id']]) && in_array($perm['id'], $role_permissions[$role['id']]);
                ?>
                <td class="perm-col" data-module="<?= $perm['module_slug'] ?>" data-type="<?= $perm['action_type'] ?>" style="text-align:center;">
                    <input type="checkbox"
                           name="permissions[<?= $role['id'] ?>][]"
                           value="<?= $perm['id'] ?>"
                           <?= $isChecked ? 'checked' : '' ?>>
                </td>
                <?php endforeach ?>
            </tr>
            <?php endforeach ?>
        </tbody>
    </table>
    </div>

    <div class="form-actions" style="margin-top: 20px;">
        <button type="submit" class="btn btn-blue"><?= t('Save Granular Access') ?></button>
    </div>
</form>

<script>
// اسکریپت ساده برای فیلتر آنی ستون‌ها بر اساس دراپ‌دان ماژول و نوع عملیات
document.getElementById('filter-module').addEventListener('change', filterTable);
document.getElementById('filter-type').addEventListener('change', filterTable);

function filterTable() {
    let mod = document.getElementById('filter-module').value;
    let type = document.getElementById('filter-type').value;
    let headers = document.querySelectorAll('#permissions-table th.perm-col');
    
    headers.forEach(function(th, index) {
        let mMatch = !mod || th.getAttribute('data-module') === mod;
        let tMatch = !type || th.getAttribute('data-type') === type;
        let show = mMatch && tMatch;
        
        th.style.display = show ? '' : 'none';
        
        // مخفی کردن ستون‌های مربوطه در ردیف‌های جدول
        let colIndex = th.cellIndex;
        document.querySelectorAll('#permissions-table tr').forEach(function(tr) {
            if (tr.cells[colIndex]) {
                tr.cells[colIndex].style.display = show ? '' : 'none';
            }
        });
    });
}
</script>
