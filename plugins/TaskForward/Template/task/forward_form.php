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
    $useRoleMode = $hrAvailable; // show role UI whenever HierarchicalRoles is installed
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
            <div class="hr-role-user-row" style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
                <div class="form-group" style="flex:1 1 220px;min-width:200px;">
                    <label for="hr-role-select"><strong><?= t('پست + پروژه') ?></strong></label>
                    <select name="owner_role_key"
                            id="hr-role-select"
                            class="hr-role-select tf-select"
                            data-user-select="tf-to-user"
                            data-users-url="<?= $this->url->href('HierarchicalRoleController', 'usersInRole', array('plugin' => 'HierarchicalRoles')) ?>"
                            style="width:100%;padding:7px 10px;">
                        <option value="">— <?= t('انتخاب پست') ?> —</option>
                        <?php if (!empty($roleTargets)): ?>
                            <?php foreach ($roleTargets as $key => $t): ?>
                                <option value="<?= $this->text->e($key) ?>"
                                        data-role-id="<?= (int) $t['role_id'] ?>"
                                        data-project-id="<?= (int) $t['project_id'] ?>"
                                        data-vacant="<?= !empty($t['is_vacant']) ? '1' : '0' ?>">
                                    <?= $this->text->e($t['label']) ?>
                                </option>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <option value="" disabled><?= t('هیچ پستی برای اساین یافت نشد – نقش‌های سازمانی را بررسی کنید') ?></option>
                        <?php endif; ?>
                    </select>
                    <input type="hidden" name="owner_role_id" id="hr-owner-role-id" value="">
                </div>
                <div class="form-group" style="flex:1 1 220px;min-width:200px;">
                    <label for="tf-to-user"><strong><?= t('فرد (Forward to)') ?></strong></label>
                    <select name="to_user_id" id="tf-to-user" class="hr-user-select tf-select" style="width:100%;padding:7px 10px;">
                        <option value="">— <?= t('ابتدا پست را انتخاب کنید') ?> —</option>
                    </select>
                    <p id="hr-vacant-hint" style="display:none;color:#e65100;font-size:12px;margin-top:4px;">
                        <?= t('این پست خالی است – تسک به خود پست اساین می‌شود') ?>
                    </p>
                </div>
            </div>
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
