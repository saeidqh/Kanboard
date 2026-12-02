<?php
/**
 * Cascading Role+Project → User fields
 * Expected: $hr_role_targets (from getAssignableRoleTargets)
 * Optional: $selected_role_key, $selected_user_id, $field_prefix
 */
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
        <label for="hr-role-select"><?= t('پست + پروژه') ?></label>
        <select name="<?= $this->text->e($roleName) ?>"
                id="hr-role-select"
                class="hr-role-select"
                data-user-select="<?= $userSelectId ?>"
                data-users-url="<?= $this->url->href('HierarchicalRoleController', 'usersInRole', array('plugin' => 'HierarchicalRoles')) ?>">
            <option value="">— <?= t('انتخاب پست') ?> —</option>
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
        <label for="<?= $userSelectId ?>"><?= t('فرد (Assignee)') ?></label>
        <select name="<?= $this->text->e($userName) ?>" id="<?= $userSelectId ?>" class="hr-user-select" <?= $selectedRole ? '' : 'disabled' ?>>
            <option value="">—</option>
        </select>
        <div class="hr-vacant-hint" style="display:none;"><?= t('این پست خالی است – تسک به خود پست اساین می‌شود') ?></div>
    </div>
</div>
<script>
(function(){
  var roleSel = document.getElementById('hr-role-select');
  var roleIdInput = document.getElementById('hr-owner-role-id');
  if (roleSel && roleIdInput) {
    function syncRoleId() {
      var opt = roleSel.options[roleSel.selectedIndex];
      roleIdInput.value = opt && opt.dataset.roleId ? opt.dataset.roleId : '';
      var vacant = opt && opt.dataset.vacant === '1';
      var hint = roleSel.closest('.hr-role-user-row').querySelector('.hr-vacant-hint');
      if (hint) hint.style.display = vacant ? 'block' : 'none';
    }
    roleSel.addEventListener('change', syncRoleId);
    syncRoleId();
  }
})();
</script>
