<?php
/**
 * Role Context switcher – default = All
 * Auto-loads contexts from helper when variables are not injected.
 */
$helper = $this->helper->hierarchicalRoleHelper;
$contexts = isset($hr_contexts) ? $hr_contexts : $helper->getUserRoleContexts();
$active   = isset($hr_active_context) ? $hr_active_context : $helper->getActiveContext();
$activeVal = (!empty($active['mode']) && $active['mode'] === 'role' && !empty($active['project_id']) && !empty($active['role_id']))
    ? ($active['project_id'] . ':' . $active['role_id'])
    : 'all';
?>
<div class="hr-context-bar">
    <label for="hr-context-select"><?= t('نقش فعال') ?>:</label>
    <form id="hr-context-form" method="post" action="<?= $this->url->href('HierarchicalRoleController', 'setContext', array('plugin' => 'HierarchicalRoles')) ?>" style="display:inline;margin:0;">
        <?= $this->form->csrf() ?>
        <input type="hidden" name="redirect" value="<?= $this->text->e(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '') ?>">
        <input type="hidden" name="hr_context" id="hr-context-value" value="<?= $this->text->e($activeVal) ?>">
        <select id="hr-context-select" name="hr_context_display">
            <option value="all" <?= $activeVal === 'all' ? 'selected' : '' ?>><?= t('همه (All) – تمام نقش‌ها و پروژه‌ها') ?></option>
            <?php foreach ($contexts as $ctx): ?>
                <?php $val = $ctx['project_id'] . ':' . $ctx['role_id']; ?>
                <option value="<?= $this->text->e($val) ?>" <?= $activeVal === $val ? 'selected' : '' ?>>
                    <?= $this->text->e($ctx['label']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
    <?php if ($activeVal === 'all'): ?>
        <span class="hr-context-badge"><?= t('حالت پیش‌فرض') ?></span>
    <?php endif; ?>
</div>
