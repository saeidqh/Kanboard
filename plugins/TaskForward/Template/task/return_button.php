<?php if (!empty($task) && $this->transferHelper->canReturnTask($task)): ?>
<li>
    <?= $this->url->link(
        '<i class="fa fa-undo fa-fw"></i> '.t('Return transfer'),
        'TaskForwardController',
        'returnTransfer',
        array('plugin' => 'TaskForward', 'task_id' => $task['id'], 'project_id' => $task['project_id']),
        false,
        'js-modal-medium'
    ) ?>
</li>
<?php endif ?>
