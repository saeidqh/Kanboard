<li <?= $this->app->checkMenuSelection('ReportController', null, 'ExecutiveReports') ?>>
    <?= $this->url->link('<i class="fa fa-bar-chart fa-fw"></i> '.t('Executive Reports'), 'ReportController', 'index', array('plugin' => 'ExecutiveReports')) ?>
</li>
