<?php if ($this->hierarchicalRoleHelper->canManageOrgStructure($project['id'])): ?>
<li <?= $this->app->checkMenuSelection('HierarchicalRoleController') ?>>
    <?= $this->url->link(t('Org Structure'), 'HierarchicalRoleController', 'index', array('plugin' => 'HierarchicalRoles', 'project_id' => $project['id'])) ?>
</li>
    <li>
        <?= $this->url->link(t('Action Permissions'), 'HierarchicalRoleController', 'permissions', array('plugin' => 'HierarchicalRoles', 'project_id' => $project['id'])) ?>
    </li>
<?php endif ?>
