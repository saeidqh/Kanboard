<?php
$targets = isset($hr_role_targets) ? $hr_role_targets : array();
$selectedRole = isset($selected_role_key) ? $selected_role_key : '';
$selectedUser = isset($selected_user_id) ? (int)$selected_user_id : 0;
$prefix = isset($field_prefix) ? $field_prefix : '';
$roleName = $prefix ? $prefix . '[owner_role_key]' : 'owner_role_key';
$userName = $prefix ? $prefix . '[owner_id]' : 'owner_id';
$roleIdName = $prefix ? $prefix . '[owner_role_id]' : 'owner_role_id';
$userSelectId = 'hr-user-select-' . substr(md5($roleName), 0, 8);
?>
<div class="hr-role-user-row">
    <div class="form-group">
        <label for="hr-role-select"><?= t('Role + Project') ?></label>
        <select name="<?= $this->text->e($roleName) ?>"
                id="hr-role-select"
                class="hr-role-select"
                data-user-select="<?= $userSelectId ?>"
                data-users-url="<?= $this->url->href('HierarchicalRoleController', 'usersInRole', array('plugin' => 'HierarchicalRoles')) ?>">
            <option value="">— <?= t('Select role') ?> —</option>
            <?php foreach ($targets as $key => $t): ?>
                <option value="<?= $this->text->e($key) ?>"
                        data-role-id="<?= (int)$t['role_id'] ?>"
                        data-project-id="<?= (int)$t['project_id'] ?>"
                        data-vacant="<?= !empty($t['is_vacant']) ? '1' : '0' ?>"
                        <?= $selectedRole === $key ? 'selected' : '' ?>>
                    <?= $this->text->e($t['label']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <input type="hidden" name="<?= $this->text->e($roleIdName) ?>" id="hr-owner-role-id" value="">
    </div>
    <div class="form-group">
        <label for="<?= $userSelectId ?>"><?= t('Assignee') ?></label>
        <select name="<?= $this->text->e($userName) ?>" id="<?= $userSelectId ?>" class="hr-user-select" <?= $selectedRole ? '' : 'disabled' ?>>
            <option value="">—</option>
        </select>
        <div class="hr-vacant-hint" style="display:none;"><?= t('This role is vacant – task will be assigned to the role itself') ?></div>
    </div>
</div>
