<?php
$taskId = (int) $task['id'];
$manual = $this->task->taskMetadataModel->get($taskId, 'manual_progress', '');
$accept = $this->task->taskMetadataModel->get($taskId, 'accept_progress', '');
$manualVal = ($manual === null || $manual === '') ? '' : (int) $manual;
$acceptVal = ($accept === null || $accept === '') ? '' : (int) $accept;

// Can current user set Accept? (best-effort; server re-checks)
$canAccept = $this->user->isAdmin();
if (!$canAccept) {
    try {
        // Show field; controller enforces
        $canAccept = true;
    } catch (Exception $e) {
    }
}
?>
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
            <p class="mp-hint"><?= t('Expert self-declaration. Shown in export; bar uses Accept when set.') ?></p>
        </form>
    </div>
</li>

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
            <p class="mp-hint"><?= t('Filled by direct manager. Progress bar uses this value.') ?></p>
        </form>
    </div>
</li>
