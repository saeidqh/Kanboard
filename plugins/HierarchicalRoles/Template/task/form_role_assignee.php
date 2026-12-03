<?php
/**
 * Role + Person selector for Task Create / Edit
 * Replaces the default Assignee dropdown (hidden via CSS/JS below).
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
<div class="hr-task-role-assignee">
    <div class="hr-role-user-row">
        <div class="form-group hr-field">
            <label for="hr-task-role-select"><?= t('Role + Project') ?></label>
            <select id="hr-task-role-select"
                    class="hr-role-select"
                    data-user-select="form-owner_id"
                    data-users-url="<?= $this->url->href('HierarchicalRoleController', 'usersInRole', array('plugin' => 'HierarchicalRoles')) ?>">
                <option value="">— <?= t('Select role') ?> —</option>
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
            <input type="hidden" name="owner_role_id" id="hr-owner-role-id" value="<?= !empty($values['owner_role_id']) ? (int) $values['owner_role_id'] : '' ?>">
        </div>
        <div class="form-group hr-field">
            <label for="form-owner_id"><?= t('Assignee') ?></label>
            <select name="owner_id" id="form-owner_id" class="hr-user-select">
                <option value="0"><?= $selectedRoleKey ? '—' : t('Select a role first') ?></option>
                <?php
                if ($selectedRoleKey && !empty($roleTargets[$selectedRoleKey]['users'])) {
                    foreach ($roleTargets[$selectedRoleKey]['users'] as $uid => $uname) {
                        $sel = ((int) $uid === $selectedUserId) ? ' selected' : '';
                        echo '<option value="' . (int) $uid . '"' . $sel . '>' . $this->text->e($uname) . '</option>';
                    }
                }
                ?>
            </select>
            <p class="hr-vacant-hint" id="hr-vacant-hint" style="display:none;">
                <?= t('This role is vacant – task will be assigned to the role itself') ?>
            </p>
        </div>
    </div>
</div>
<style>
/* Hide Kanboard default Assignee control when our block is present */
.hr-task-role-assignee ~ .form-group label[for="form-owner_id"],
label[for="form-owner_id"]:not(.hr-task-role-assignee label),
.form-columns select#form-owner_id:not(.hr-user-select) {
    /* fallbacks below via JS */
}
.hr-task-role-assignee {
    margin: 0 0 14px;
    padding: 12px 14px;
    background: #f7f9fc;
    border: 1px solid #e3e8ef;
    border-radius: 8px;
}
.hr-task-role-assignee .hr-role-user-row {
    display: flex;
    gap: 14px;
    flex-wrap: wrap;
}
.hr-task-role-assignee .hr-field {
    flex: 1 1 200px;
    min-width: 180px;
    margin: 0;
}
.hr-task-role-assignee label {
    display: block;
    font-weight: 600;
    margin-bottom: 4px;
    font-size: 13px;
}
.hr-task-role-assignee select {
    width: 100%;
    box-sizing: border-box;
    padding: 7px 10px;
    border: 1px solid #cfd8dc;
    border-radius: 6px;
    font-size: 13px;
}
.hr-vacant-hint {
    color: #e65100;
    font-size: 12px;
    margin-top: 4px;
}
.hr-hide-default-assignee {
    display: none !important;
}
</style>

