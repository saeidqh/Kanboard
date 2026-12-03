<li>
    <?= $this->modal->large(
        'hand-paper-o',
        t('Request'),
        'RequestController',
        'createFromTask',
        array(
            'plugin' => 'RequestPlugin',
            'task_id' => $task['id'],
            'project_id' => $task['project_id'],
            'modal' => 1,
        )
    ) ?>
</li>
