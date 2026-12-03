<li>
    <?= $this->modal->medium(
        'hand-paper-o',
        t('Request'),
        'RequestController',
        'createFromTask',
        array(
            'plugin' => 'RequestPlugin',
            'task_id' => $task['id'],
            'project_id' => $task['project_id'],
        )
    ) ?>
</li>
