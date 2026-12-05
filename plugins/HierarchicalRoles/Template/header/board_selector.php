<?php
/**
 * Replaces core "Display another project" with Role + Project cartable switcher.
 * NO inline onchange – CSP blocks it; submit is bound in role_context.js
 */
$helper = $this->helper->hierarchicalRoleHelper;
$contexts = $helper->getUserRoleContexts();
$active = $helper->getActiveContext();
$activeVal = (!empty($active['mode']) && $active['mode'] === 'role' && !empty($active['project_id']) && !empty($active['role_id']))
    ? ((int)$active['project_id'] . ':' . (int)$active['role_id'])
    : 'all';

$redirect = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : $this->url->href('DashboardController', 'show');
?>
<div class="hr-header-context" id="hr-header-context">
    <form id="hr-context-form" method="post"
          action="<?= $this->url->href('HierarchicalRoleController', 'setContext', array('plugin' => 'HierarchicalRoles')) ?>"
          style="margin:0;display:flex;align-items:center;gap:8px;">
        <?= $this->form->csrf() ?>
        <input type="hidden" name="redirect" value="<?= $this->text->e($redirect) ?>">
        <label for="hr-context-select" class="hr-header-label"><?= t('Role + Project') ?></label>
        <select id="hr-context-select" name="hr_context" class="hr-header-select">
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
