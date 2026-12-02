<?php
/**
 * Role + Person selector for Task Create / Edit
 * Replaces free-form assignee with hierarchical selection.
 */
$helper = $this->helper->hierarchicalRoleHelper;
$userId = $this->user->getId();
$projectId = isset($values['project_id']) ? (int) $values['project_id'] : (isset($project['id']) ? (int) $project['id'] : 0);

$roleTargets = array();
try {
    $roleTargets = $helper->getAssignableRoleTargets($userId, $projectId ?: null);
    if (empty($roleTargets) && $projectId) {
        $roleTargets = $helper->getAssignableRoleTargets($userId, null);
    }
} catch (Exception $e) {
    $roleTargets = array();
}

$selectedRoleKey = '';
$selectedUserId = isset($values['owner_id']) ? (int) $values['owner_id'] : 0;
if (!empty($values['owner_role_id'])) {
    $rid = (int) $values['owner_role_id'];
    foreach ($roleTargets as $k => $t) {
        if ((int) $t['role_id'] === $rid) {
            $selectedRoleKey = $k;
            break;
        }
    }
}
?>
<div class="hr-task-role-assignee" style="margin:12px 0;padding:12px;background:#f7f9fc;border:1px solid #e3e8ef;border-radius:8px;">
    <h4 style="margin:0 0 10px;font-size:14px;"><?= t('اساین بر اساس ساختار سازمانی') ?></h4>
    <div class="hr-role-user-row" style="display:flex;gap:12px;flex-wrap:wrap;">
        <div class="form-group" style="flex:1 1 220px;min-width:200px;">
            <label for="hr-task-role-select"><strong><?= t('پست + پروژه') ?></strong></label>
            <select name="owner_role_key"
                    id="hr-task-role-select"
                    class="hr-role-select"
                    data-user-select="hr-task-user-select"
                    data-users-url="<?= $this->url->href('HierarchicalRoleController', 'usersInRole', array('plugin' => 'HierarchicalRoles')) ?>"
                    style="width:100%;padding:7px 10px;">
                <option value="">— <?= t('انتخاب پست') ?> —</option>
                <?php foreach ($roleTargets as $key => $t): ?>
                    <option value="<?= $this->text->e($key) ?>"
                            data-role-id="<?= (int) $t['role_id'] ?>"
                            data-project-id="<?= (int) $t['project_id'] ?>"
                            data-vacant="<?= !empty($t['is_vacant']) ? '1' : '0' ?>"
                            <?= $selectedRoleKey === $key ? 'selected' : '' ?>>
                        <?= $this->text->e($t['label']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="hidden" name="owner_role_id" id="hr-owner-role-id" value="<?= !empty($values['owner_role_id']) ? (int)$values['owner_role_id'] : '' ?>">
        </div>
        <div class="form-group" style="flex:1 1 220px;min-width:200px;">
            <label for="hr-task-user-select"><strong><?= t('فرد (Assignee)') ?></strong></label>
            <select name="owner_id" id="hr-task-user-select" class="hr-user-select" style="width:100%;padding:7px 10px;">
                <option value=""><?= $selectedRoleKey ? '—' : t('ابتدا پست را انتخاب کنید') ?></option>
                <?php
                // Pre-fill users if role already selected (edit mode)
                if ($selectedRoleKey && !empty($roleTargets[$selectedRoleKey]['users'])) {
                    foreach ($roleTargets[$selectedRoleKey]['users'] as $uid => $uname) {
                        $sel = ((int)$uid === $selectedUserId) ? 'selected' : '';
                        echo '<option value="'.(int)$uid.'" '.$sel.'>'.$this->text->e($uname).'</option>';
                    }
                }
                ?>
            </select>
            <p id="hr-vacant-hint" style="display:none;color:#e65100;font-size:12px;margin-top:4px;">
                <?= t('این پست خالی است – تسک به خود پست اساین می‌شود') ?>
            </p>
        </div>
    </div>
</div>
