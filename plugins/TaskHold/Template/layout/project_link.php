<li>
    <?= $this->url->link(
        t('Hold report'),
        'TaskHoldController',
        'report',
        array('plugin' => 'TaskHold', 'project_id' => $project['id'])
    ) ?>
</li>
