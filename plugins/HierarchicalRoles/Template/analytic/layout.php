<?php
// Access: core Project Manager OR hierarchical analytics module/permission (OR, not AND)
$canAnalytics = $this->hierarchicalRoleHelper->canViewAnalytics($project['id']);
if (!$canAnalytics):
?>
<div class="page-header">
    <h2><?= t('Access denied') ?></h2>
</div>
<p class="alert alert-error">
    <?= t('You do not have access to Analytics. You need either core Project Manager role, or the "Analytics / Charts" module (or an analytics action permission) granted to your hierarchical role.') ?>
</p>
<?php else: ?>

<?php if ($is_ajax): ?>
    <div class="page-header">
        <h2><?= $this->text->e($title) ?></h2>
    </div>
<?php else: ?>
    <?= $this->projectHeader->render($project, 'TaskListController', 'show') ?>
<?php endif ?>
<section class="sidebar-container">
    <?= $this->render($sidebar_template, array('project' => $project)) ?>

    <div class="sidebar-content">
        <?= $content_for_sublayout ?>
    </div>
</section>
<?php endif ?>
