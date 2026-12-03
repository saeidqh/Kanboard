<div class="req-modal">
    <div class="req-modal-header">
        <h2><?= t('New Request') ?></h2>
        <p class="req-modal-sub"><?= t('Send a request up the organizational hierarchy') ?></p>
    </div>

    <?php
    $roleTargets = isset($role_targets) ? $role_targets : array();
    $sourceTaskId = !empty($source_task_id) ? (int) $source_task_id : (!empty($values['source_task_id']) ? (int) $values['source_task_id'] : 0);
    $fixedProjectId = !empty($fixed_project_id) ? (int) $fixed_project_id : (!empty($values['project_id']) ? (int) $values['project_id'] : 0);
    $useRoleMode = true;
    ?>

    <form method="post" action="<?= $this->url->href('RequestController', 'save', array('plugin' => 'RequestPlugin')) ?>" class="modal-form" autocomplete="off">
        <?= $this->form->csrf() ?>

        <?php if ($sourceTaskId): ?>
            <input type="hidden" name="source_task_id" value="<?= $sourceTaskId ?>">
        <?php endif; ?>

        <div class="form-group">
            <label for="form-title"><?= t('Title') ?></label>
            <input type="text" name="title" id="form-title" value="<?= isset($values['title']) ? $this->text->e($values['title']) : '' ?>" required>
            <?php if (!empty($errors['title'])): ?><span class="form-error"><?= $this->text->e($errors['title'][0]) ?></span><?php endif; ?>
        </div>

        <div class="form-group">
            <label for="form-description"><?= t('Description') ?></label>
            <textarea name="description" id="form-description" rows="4"><?= isset($values['description']) ? $this->text->e($values['description']) : '' ?></textarea>
        </div>

        <?php if ($fixedProjectId): ?>
            <input type="hidden" name="project_id" value="<?= $fixedProjectId ?>">
        <?php else: ?>
            <div class="form-group">
                <label for="form-project_id"><?= t('Project') ?></label>
                <select name="project_id" id="form-project_id" required>
                    <option value="">— <?= t('Select project') ?> —</option>
                    <?php foreach ($projects as $pid => $pname): ?>
                        <option value="<?= (int) $pid ?>" <?= (!empty($values['project_id']) && (int)$values['project_id'] === (int)$pid) ? 'selected' : '' ?>>
                            <?= $this->text->e($pname) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>

        <div class="hr-role-user-row" style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:12px;">
            <div class="form-group" style="flex:1 1 200px;min-width:180px;">
                <label for="hr-role-select"><?= t('Role + Project') ?></label>
                <select id="hr-role-select" class="hr-role-select"
                        data-user-select="form-assignee_id"
                        data-users-url="<?= $this->url->href('HierarchicalRoleController', 'usersInRole', array('plugin' => 'HierarchicalRoles')) ?>">
                    <option value="">— <?= t('Select role') ?> —</option>
                    <?php foreach ($roleTargets as $key => $t): ?>
                        <option value="<?= $this->text->e($key) ?>"
                                data-role-id="<?= (int)$t['role_id'] ?>"
                                data-project-id="<?= (int)$t['project_id'] ?>"
                                data-vacant="<?= !empty($t['is_vacant']) ? '1' : '0' ?>">
                            <?= $this->text->e($t['label']) ?>
                        </option>
                    <?php endforeach; ?>
                    <?php if (empty($roleTargets)): ?>
                        <option value="" disabled><?= t('No requestable roles – check org structure') ?></option>
                    <?php endif; ?>
                </select>
                <input type="hidden" name="owner_role_id" id="hr-owner-role-id" value="">
            </div>
            <div class="form-group" style="flex:1 1 200px;min-width:180px;">
                <label for="form-assignee_id"><?= t('Recipient') ?></label>
                <select name="assignee_id" id="form-assignee_id" class="hr-user-select">
                    <option value="0">— <?= t('Select a role first') ?> —</option>
                </select>
                <p id="hr-vacant-hint" style="display:none;color:#e65100;font-size:12px;">
                    <?= t('This role is vacant – request will be addressed to the role') ?>
                </p>
                <?php if (!empty($errors['assignee_id'])): ?>
                    <span class="form-error"><?= $this->text->e($errors['assignee_id'][0]) ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label for="form-priority"><?= t('Priority') ?></label>
            <select name="priority" id="form-priority">
                <?php foreach ($priorities as $pk => $plabel): ?>
                    <option value="<?= (int)$pk ?>" <?= (isset($values['priority']) && (int)$values['priority']===(int)$pk) ? 'selected' : '' ?>>
                        <?= $this->text->e($plabel) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="form-category"><?= t('Category') ?></label>
            <select name="category" id="form-category">
                <?php foreach ($categories as $ck => $clabel): ?>
                    <option value="<?= $this->text->e($ck) ?>" <?= (!empty($values['category']) && $values['category']===$ck) ? 'selected' : '' ?>>
                        <?= $this->text->e($clabel) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-blue"><?= t('Send request') ?></button>
        </div>
    </form>
</div>
<script>
(function(){
  var roleSel = document.getElementById('hr-role-select');
  var roleIdInput = document.getElementById('hr-owner-role-id');
  var hint = document.getElementById('hr-vacant-hint');
  if (roleSel && roleIdInput) {
    roleSel.addEventListener('change', function(){
      var opt = roleSel.options[roleSel.selectedIndex];
      roleIdInput.value = opt && opt.getAttribute('data-role-id') ? opt.getAttribute('data-role-id') : '';
      if (hint) hint.style.display = (opt && opt.getAttribute('data-vacant')==='1') ? 'block' : 'none';
    });
  }
  if (window.HR && window.HR.initRoleUserCascade) {
    window.HR.initRoleUserCascade(document.querySelector('.req-modal'));
  }
})();
</script>
