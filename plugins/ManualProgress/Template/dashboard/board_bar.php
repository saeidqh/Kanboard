<?php
/**
 * Top quick-access Board buttons on dashboard overview.
 * Hook: template:dashboard:show:after-filter-box
 *
 * Shows one colored Board button per accessible project (from paginator if present).
 */
$projects = array();
if (isset($project_paginator) && is_object($project_paginator) && method_exists($project_paginator, 'getCollection')) {
    $projects = $project_paginator->getCollection();
} elseif (isset($projects_list) && is_array($projects_list)) {
    $projects = $projects_list;
}

// Fallback: load active projects the current user can see
if (empty($projects)) {
    try {
        $uid = (int) $this->user->getId();
        if ($this->user->isAdmin()) {
            $projects = $this->projectModel->getAllByStatus(\Kanboard\Model\ProjectModel::ACTIVE);
        } else {
            $projects = $this->projectModel->getQueryColumnStats($this->projectPermissionModel->getActiveProjectIds($uid))->findAll();
        }
    } catch (Exception $e) {
        $projects = array();
    }
}

if (empty($projects)) {
    return;
}
?>
<div class="mp-board-bar" role="navigation" aria-label="<?= t('Open boards') ?>">
    <span class="mp-board-bar-label">
        <i class="fa fa-th-large" aria-hidden="true"></i>
        <?= t('Boards') ?>
    </span>
    <div class="mp-board-bar-btns">
        <?php foreach ($projects as $p): ?>
            <?php
            if (empty($p['id']) || (isset($p['is_active']) && (int) $p['is_active'] === 0)) {
                continue;
            }
            $url = $this->url->href('BoardViewController', 'show', array('project_id' => $p['id']));
            ?>
            <a class="mp-board-btn mp-board-btn-lg"
               href="<?= $url ?>"
               title="<?= t('Open board') ?>: <?= $this->text->e($p['name']) ?>">
                <i class="fa fa-columns" aria-hidden="true"></i>
                <span><?= $this->text->e($p['name']) ?></span>
            </a>
        <?php endforeach ?>
    </div>
</div>
