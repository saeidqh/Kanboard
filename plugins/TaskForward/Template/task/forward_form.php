<div class="tf-forward-form">
    <div class="page-header">
        <h2><?= $this->text->e($title) ?></h2>
        <p class="tf-subtitle">
            #<?= (int) $task['id'] ?> — <?= $this->text->e($task['title']) ?>
        </p>
    </div>

    <?php
    $roleTargets = isset($role_targets) ? $role_targets : array();
    $hrAvailable = !empty($hr_available)
        || class_exists('\Kanboard\Plugin\HierarchicalRoles\Helper\HierarchicalRoleHelper');
    $useRoleMode = $hrAvailable;

    $targetsJson = array();
    foreach ($roleTargets as $key => $t) {
        $users = array();
        if (!empty($t['users']) && is_array($t['users'])) {
            foreach ($t['users'] as $uid => $uname) {
                $users[] = array('id' => (int) $uid, 'name' => $uname);
            }
        }
        $targetsJson[] = array(
            'key' => (string) $key,
            'label' => isset($t['label']) ? $t['label'] : '',
            'role_id' => (int) $t['role_id'],
            'project_id' => (int) $t['project_id'],
            'is_vacant' => !empty($t['is_vacant']),
            'users' => $users,
        );
    }
    $targetsJsonStr = json_encode($targetsJson, JSON_UNESCAPED_UNICODE);
    ?>

    <form method="post"
          action="<?= $this->url->href('TaskForwardController', 'save', array(
              'plugin' => 'TaskForward',
              'task_id' => $task['id'],
              'project_id' => $task['project_id'],
          )) ?>"
          class="modal-form"
          id="tf-forward-form">
        <?= $this->form->csrf() ?>

        <?php if ($useRoleMode): ?>
            <div class="hr-role-user-row"
                 data-hr-person-first="task-forward"
                 data-hr-targets="<?= $this->text->e($targetsJsonStr) ?>"
                 style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
                <div class="form-group" style="flex:1 1 220px;min-width:200px;">
                    <label for="tf-to-user"><strong><?= t('Assignee (Forward to)') ?></strong></label>
                    <select name="to_user_id"
                            id="tf-to-user"
                            class="hr-person-select hr-user-select tf-select"
                            data-placeholder="<?= t('Select person') ?>"
                            data-vacant-label="<?= t('Vacant roles (no person)') ?>"
                            style="width:100%;padding:7px 10px;">
                        <option value="">— <?= t('Select person') ?> —</option>
                    </select>
                </div>
                <div class="form-group" style="flex:1 1 220px;min-width:200px;">
                    <label for="hr-role-select"><strong><?= t('Role + Project') ?></strong></label>
                    <select name="owner_role_key"
                            id="hr-role-select"
                            class="hr-role-select tf-select"
                            data-placeholder="<?= t('Select role') ?>"
                            style="width:100%;padding:7px 10px;">
                        <option value="">— <?= t('Select person first') ?> —</option>
                    </select>
                    <input type="hidden" name="owner_role_id" id="hr-owner-role-id" class="hr-owner-role-id" value="">
                    <p id="hr-vacant-hint" class="hr-vacant-hint" style="display:none;color:#e65100;font-size:12px;margin-top:4px;">
                        <?= t('This role is vacant – task will be assigned to the role itself') ?>
                    </p>
                </div>
            </div>
            <?php if (empty($roleTargets)): ?>
                <p class="alert alert-info"><?= t('No assignable roles found – check org structure') ?></p>
            <?php endif; ?>
        <?php else: ?>
            <?php if (empty($targets)): ?>
                <p class="alert alert-info">
                    <?= t('No eligible recipients under your organizational role.') ?>
                </p>
            <?php else: ?>
                <label for="to_user_id"><strong><?= t('Forward to') ?></strong></label>
                <select name="to_user_id" id="to_user_id" required class="tf-select">
                    <option value=""><?= t('— Select user —') ?></option>
                    <?php foreach ($targets as $uid => $name): ?>
                        <option value="<?= (int) $uid ?>"><?= $this->text->e($name) ?></option>
                    <?php endforeach ?>
                </select>
            <?php endif; ?>
        <?php endif; ?>

        <label for="note"><strong><?= t('Note (optional)') ?></strong></label>
        <textarea name="note" id="note" rows="3" class="tf-textarea" placeholder="<?= t('Reason or instructions…') ?>"></textarea>

        <div class="form-actions" style="margin-top:16px">
            <button type="submit" class="btn btn-blue"><?= t('Forward') ?></button>
            <?= t('or') ?>
            <?= $this->url->link(t('cancel'), 'TaskViewController', 'show', array(
                'task_id' => $task['id'],
                'project_id' => $task['project_id'],
            ), false, 'js-modal-close') ?>
        </div>
    </form>
</div>
