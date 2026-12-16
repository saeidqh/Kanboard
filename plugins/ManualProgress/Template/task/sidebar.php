<?php
$taskId = (int) $task['id'];
$userId = (int) $this->user->getId();
$ownerId = isset($task['owner_id']) ? (int) $task['owner_id'] : 0;
$creatorId = isset($task['creator_id']) ? (int) $task['creator_id'] : 0;

$manual = \Kanboard\Plugin\ManualProgress\Plugin::readMetadata($this->task->taskMetadataModel, $taskId, 'manual_progress', '');
$accept = \Kanboard\Plugin\ManualProgress\Plugin::readMetadata($this->task->taskMetadataModel, $taskId, 'accept_progress', '');
$acceptBy = \Kanboard\Plugin\ManualProgress\Plugin::readMetadata($this->task->taskMetadataModel, $taskId, 'accept_by', '');
$manualVal = ($manual === null || $manual === '') ? '' : (int) $manual;
$acceptVal = ($accept === null || $accept === '') ? '' : (int) $accept;

$accepterName = '';
$acceptByName = \Kanboard\Plugin\ManualProgress\Plugin::readMetadata($this->task->taskMetadataModel, $taskId, 'accept_by_name', '');
if ($acceptByName !== null && $acceptByName !== '') {
    $accepterName = (string) $acceptByName;
} elseif (!empty($acceptBy) && (int) $acceptBy > 0) {
    try {
        $u = $this->app->db->table('users')->eq('id', (int) $acceptBy)->findOne();
        if ($u) {
            $accepterName = !empty($u['name']) ? $u['name'] : $u['username'];
        }
    } catch (Exception $e) {
        $accepterName = '';
    }
}

$canSelf = $this->progressPermission->canSelf($task, $userId);
$canAccept = $this->progressPermission->canAccept($task, $userId);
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
