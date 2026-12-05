<?php
/**
 * Fallback markup if core board_selector is empty. Moved into header by role_context.js (no inline JS – CSP safe).
 */
$helper = $this->helper->hierarchicalRoleHelper;
$contexts = $helper->getUserRoleContexts();
$active = $helper->getActiveContext();
$activeVal = (!empty($active['mode']) && $active['mode'] === 'role' && !empty($active['project_id']) && !empty($active['role_id']))
    ? ((int)$active['project_id'] . ':' . (int)$active['role_id'])
    : 'all';
$action = $this->url->href('HierarchicalRoleController', 'setContext', array('plugin' => 'HierarchicalRoles'));
$redirect = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
?>
<div id="hr-context-force-src" style="display:none" aria-hidden="true">
    <div class="hr-header-context" id="hr-header-context-force">
        <form id="hr-context-form-force" method="post" action="<?= $action ?>" style="margin:0;display:flex;align-items:center;gap:8px;">
            <?= $this->form->csrf() ?>
            <input type="hidden" name="redirect" value="<?= $this->text->e($redirect) ?>">
            <label class="hr-header-label"><?= t('Role + Project') ?></label>
            <select id="hr-context-select-force" name="hr_context" class="hr-header-select">
                <option value="all" <?= $activeVal === 'all' ? 'selected' : '' ?>><?= t('All – all my roles') ?></option>
                <?php foreach ($contexts as $ctx): ?>
                    <?php $val = (int)$ctx['project_id'] . ':' . (int)$ctx['role_id']; ?>
                    <option value="<?= $this->text->e($val) ?>" <?= $activeVal === $val ? 'selected' : '' ?>>
                        <?= $this->text->e($ctx['label']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
</div>
