<li <?= $this->app->checkMenuSelection('TaskHoldController') ?>>
    <a href="<?= $this->url->href('TaskHoldController', 'report', array('plugin' => 'TaskHold')) ?>">
        <i class="fa fa-pause-circle fa-fw"></i> <?= t('Hold report') ?>
    </a>
</li>
