<?php
use Kanboard\Model\SubtaskModel;
use Kanboard\Model\TaskModel;

if (! empty($subtasks)):
    // The native AJAX renderTable() passes editable=true; re-check permissions here.
    $canViewTask = $this->subtaskCompletion->canViewTask($task);
    $projectId = (int) $task['project_id'];
    $taskOpen = isset($task['is_active']) && (int) $task['is_active'] === TaskModel::STATUS_OPEN;
    $canEdit = ! empty($editable) && $canViewTask
        && $this->user->hasProjectAccess('SubtaskController', 'edit', $projectId);
    $canMove = $canEdit && $taskOpen && $this->user->hasProjectAccess('SubtaskController', 'movePosition', $projectId);
?>
<table id="subtasks" class="subtasks-table table-striped table-scrolling sc-subtasks"
    <?php if ($canMove): ?>
    data-save-position-url="<?= $this->url->href('SubtaskController', 'movePosition', array('task_id' => $task['id'])) ?>"
    <?php endif ?>
>
    <thead>
        <tr>
            <th><?= t('Title') ?></th>
            <th class="column-10"><?= t('Assignee') ?></th>
            <?= $this->hook->render('template:subtask:table:header:before-timetracking') ?>
            <th class="column-30"><?= t('Time tracking') ?></th>
            <th class="sc-done-col"><?= t('Done') ?></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($subtasks as $subtask):
            $status = (int) $subtask['status'];
            $done = $status === SubtaskModel::STATUS_DONE;
            $mine = $this->subtaskCompletion->isAssignee($task, $subtask);
            $canComplete = $this->subtaskCompletion->canComplete($task, $subtask);
            $canReopen = $done && $this->subtaskCompletion->canReopen($task, $subtask);
            $statusLabel = $done ? t('Done') : ($status === SubtaskModel::STATUS_INPROGRESS ? t('In progress') : t('Todo'));
            $nativeStart = $canEdit && $mine && $canComplete && $status === SubtaskModel::STATUS_TODO;
            // Only open the native one-in-progress modal if its two permissions are granted.
            if ($nativeStart && $this->subtask->hasSubtaskInProgress()) {
                $nativeStart = $this->user->hasProjectAccess('SubtaskRestrictionController', 'show', $projectId)
                    && $this->user->hasProjectAccess('SubtaskRestrictionController', 'save', $projectId);
            }
        ?>
        <tr data-subtask-id="<?= (int) $subtask['id'] ?>">
            <td>
                <div class="subtask-table-td sc-title">
                    <?php if ($canMove): ?>
                        <i class="fa fa-arrows-alt draggable-row-handle" title="<?= t('Change subtask position') ?>" role="button" aria-label="<?= t('Change subtask position') ?>"></i>&nbsp;
                    <?php endif ?>
                    <?php if ($canEdit): ?>
                        <?= $this->render('subtask/menu', array('task' => $task, 'subtask' => $subtask)) ?>
                    <?php endif ?>
                    <span class="sc-title-text"><?= $this->text->e($subtask['title']) ?></span>
                    <span class="sc-status sc-status-<?= $status ?>"><?= $this->text->e($statusLabel) ?></span>
                    <?php if ($nativeStart): ?>
                        <?php
                        $restricted = $this->subtask->hasSubtaskInProgress();
                        $params = array(
                            'project_id' => $projectId,
                            'task_id' => (int) $task['id'],
                            'subtask_id' => (int) $subtask['id'],
                            'fragment' => 'table',
                            'csrf_token' => $this->app->getToken()->getReusableCSRFToken(),
                        );
                        ?>
                        <?= $this->url->link(t('Start work'),
                            $restricted ? 'SubtaskRestrictionController' : 'SubtaskStatusController',
                            $restricted ? 'show' : 'change', $params, false,
                            $restricted ? 'js-modal-confirm sc-start' : 'js-subtask-toggle-status sc-start') ?>
                    <?php endif ?>
                </div>
            </td>
            <td>
                <?php if (! empty($subtask['username'])): ?>
                    <?= $this->text->e($subtask['name'] ?: $subtask['username']) ?>
                <?php endif ?>
            </td>
            <?= $this->hook->render('template:subtask:table:rows', array('subtask' => $subtask)) ?>
            <td>
                <?= $this->render('subtask/timer', array('task' => $task, 'subtask' => $subtask)) ?>
            </td>
            <td class="sc-done-cell">
                <div class="sc-done-controls">
                    <input class="sc-checkbox" type="checkbox" disabled <?= $done ? 'checked' : '' ?>
                        aria-label="<?= $this->text->e($done ? t('Completed') : t('Not completed')) ?>">
                    <?php if ($done): ?>
                        <?php if ($canReopen): ?>
                            <form method="post" class="sc-done-form"
                                action="<?= $this->url->href('SubtaskCompletionController', 'reopen', array(
                                    'plugin' => 'SubtaskCompletion',
                                    'project_id' => $projectId,
                                    'task_id' => (int) $task['id'],
                                    'subtask_id' => (int) $subtask['id'],
                                )) ?>">
                                <?= $this->form->csrf() ?>
                                <button type="submit" class="sc-reopen-button" title="<?= $this->text->e(t('Reopen this subtask')) ?>">
                                    <i class="fa fa-undo" aria-hidden="true"></i> <?= t('Reopen') ?>
                                </button>
                            </form>
                        <?php else: ?>
                            <span class="sc-complete-label"><i class="fa fa-check" aria-hidden="true"></i> <?= t('Done') ?></span>
                        <?php endif ?>
                    <?php elseif ($canComplete): ?>
                        <form method="post" class="sc-done-form"
                            action="<?= $this->url->href('SubtaskCompletionController', 'complete', array(
                                'plugin' => 'SubtaskCompletion',
                                'project_id' => $projectId,
                                'task_id' => (int) $task['id'],
                                'subtask_id' => (int) $subtask['id'],
                            )) ?>">
                            <?= $this->form->csrf() ?>
                            <button type="submit" class="sc-done-button">
                                <i class="fa fa-check" aria-hidden="true"></i> <?= t('Done') ?>
                            </button>
                        </form>
                    <?php elseif ($mine && $taskOpen && $canViewTask): ?>
                        <small class="sc-permission" title="<?= $this->text->e(t('Subtask / Change permission is required.')) ?>">
                            <?= t('Permission required') ?>
                        </small>
                    <?php endif ?>
                </div>
            </td>
        </tr>
        <?php endforeach ?>
    </tbody>
</table>
<?php endif ?>
