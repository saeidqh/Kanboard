<?php
$taskId = (int) $task['id'];
$userId = (int) $this->user->getId();
$ownerId = isset($task['owner_id']) ? (int) $task['owner_id'] : 0;
$creatorId = isset($task['creator_id']) ? (int) $task['creator_id'] : 0;

$manual = $this->task->taskMetadataModel->get($taskId, 'manual_progress', '');
$accept = $this->task->taskMetadataModel->get($taskId, 'accept_progress', '');
$acceptBy = $this->task->taskMetadataModel->get($taskId, 'accept_by', '');
$manualVal = ($manual === null || $manual === '') ? '' : (int) $manual;
$acceptVal = ($accept === null || $accept === '') ? '' : (int) $accept;

$accepterName = '';
$acceptByName = $this->task->taskMetadataModel->get($taskId, 'accept_by_name', '');
if ($acceptByName !== null && $acceptByName !== '') {
    $accepterName = (string) $acceptByName;
} elseif (!empty($acceptBy) && (int) $acceptBy > 0) {
    try {
        $u = $this->app->db->table('users')->eq('id', (int) $acceptBy)->findOne();
        if ($u) {
            $accepterName = !empty($u['name']) ? $u['name'] : $u['username'];
            try {
                $this->task->taskMetadataModel->save($taskId, array('accept_by_name' => $accepterName));
            } catch (Exception $e2) {
            }
        }
    } catch (Exception $e) {
        $accepterName = '';
    }
}

$isAdmin = $this->user->isAdmin();

// Self-reported: current assignee/owner of the task (or admin)
$canSelf = $isAdmin || ($ownerId > 0 && $ownerId === $userId);

// Accept: last person who forwarded TO current owner, else creator if never forwarded, else admin / parent role
$canAccept = $isAdmin;
$hasForward = false;
if (!$canAccept && $userId > 0) {
    try {
        $row = null;
        try {
            $row = $this->taskForwardChainModel->getDirectForwarderTo($taskId, $ownerId);
        } catch (Exception $e1) {
            try {
                $row = $this->db->table('plugin_task_forward_chain')
                    ->eq('task_id', $taskId)
                    ->eq('to_user_id', $ownerId)
                    ->desc('forwarded_at')
                    ->desc('id')
                    ->findOne();
            } catch (Exception $e2) {
                $row = null;
            }
        }
        if ($row) {
            $hasForward = true;
            if ((int) $row['from_user_id'] === $userId) {
                $canAccept = true;
            }
        }
    } catch (Exception $e) {
    }
    if (!$canAccept && !$hasForward && $creatorId === $userId && $ownerId !== $userId) {
        $canAccept = true;
    }
    // Hierarchical parent role
    if (!$canAccept) {
        try {
            $helper = new \Kanboard\Plugin\HierarchicalRoles\Helper\HierarchicalRoleHelper($this->container);
            $roleUserModel = new \Kanboard\Plugin\HierarchicalRoles\Model\HierarchicalRoleUserModel($this->container);
            $roleModel = new \Kanboard\Plugin\HierarchicalRoles\Model\HierarchicalRoleModel($this->container);
            $ownerRoleId = $roleUserModel->getRoleIdForUser($task['project_id'], $ownerId);
            $myRoleId = $roleUserModel->getRoleIdForUser($task['project_id'], $userId);
            if ($ownerRoleId && $myRoleId) {
                $walk = $roleModel->getById($ownerRoleId);
                while ($walk && !empty($walk['parent_id'])) {
                    if ((int) $walk['parent_id'] === (int) $myRoleId) {
                        $canAccept = true;
                        break;
                    }
                    $walk = $roleModel->getById($walk['parent_id']);
                }
            }
        } catch (Exception $e) {
        }
    }
}
?>
<?php if ($canSelf): ?>
<li class="mp-sidebar-item">
    <strong><?= t('Self-reported progress') ?></strong>
    <div class="mp-sidebar-form-wrap">
        <form method="post"
              action="<?= $this->url->href('ManualProgressController', 'save', array(
                  'plugin' => 'ManualProgress',
                  'task_id' => $task['id'],
                  'project_id' => $task['project_id'],
              )) ?>"
              class="mp-sidebar-form">
            <?= $this->form->csrf() ?>
            <div class="mp-input-row">
                <input type="number"
                       name="manual_progress"
                       min="0"
                       max="100"
                       step="1"
                       value="<?= $manualVal !== '' ? $manualVal : '' ?>"
                       placeholder="0-100"
                       class="mp-input"
                       required>
                <span class="mp-suffix">%</span>
                <button type="submit" class="btn btn-blue btn-sm"><?= t('Save') ?></button>
            </div>
            <p class="mp-hint"><?= t('Expert self-declaration (gray bar on board).') ?></p>
        </form>
    </div>
</li>
<?php else: ?>
<li class="mp-sidebar-item">
    <strong><?= t('Self-reported progress') ?></strong>
    <div class="mp-sidebar-form-wrap">
        <p class="mp-hint">
            <?= $manualVal !== '' ? ((int)$manualVal) . '%' : t('Not set') ?>
            — <?= t('Only the current assignee can edit.') ?>
        </p>
    </div>
</li>
<?php endif; ?>

<?php if ($canAccept): ?>
<li class="mp-sidebar-item">
    <strong><?= t('Accept progress') ?></strong>
    <div class="mp-sidebar-form-wrap">
        <form method="post"
              action="<?= $this->url->href('ManualProgressController', 'saveAccept', array(
                  'plugin' => 'ManualProgress',
                  'task_id' => $task['id'],
                  'project_id' => $task['project_id'],
              )) ?>"
              class="mp-sidebar-form">
            <?= $this->form->csrf() ?>
            <div class="mp-input-row">
                <input type="number"
                       name="accept_progress"
                       min="0"
                       max="100"
                       step="1"
                       value="<?= $acceptVal !== '' ? $acceptVal : '' ?>"
                       placeholder="0-100"
                       class="mp-input">
                <span class="mp-suffix">%</span>
                <button type="submit" class="btn btn-blue btn-sm"><?= t('Accept') ?></button>
            </div>
            <p class="mp-hint">
                <?= t('Filled by the last person who forwarded this task (direct manager). Green bar on board.') ?>
                <?php if ($accepterName !== ''): ?>
                    <br><?= t('Last accepted by') ?>: <strong><?= $this->text->e($accepterName) ?></strong>
                <?php endif ?>
            </p>
        </form>
    </div>
</li>
<?php else: ?>
<li class="mp-sidebar-item">
    <strong><?= t('Accept progress') ?></strong>
    <div class="mp-sidebar-form-wrap">
        <p class="mp-hint">
            <?= $acceptVal !== '' ? ((int)$acceptVal) . '%' : t('Not set') ?>
            <?php if ($accepterName !== ''): ?>
                (<?= $this->text->e($accepterName) ?>)
            <?php endif ?>
            — <?= t('Only the last forwarder (manager) can accept.') ?>
        </p>
    </div>
</li>
<?php endif; ?>
