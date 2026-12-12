<div class="page-header er-page-header">
    <h2><i class="fa fa-bar-chart"></i> <?= t('Executive Reports') ?></h2>
    <ul class="er-tabs">
        <li><?= $this->url->link(t('Lifecycle'), 'ReportController', 'lifecycle', array('plugin' => 'ExecutiveReports')) ?></li>
        <li><?= $this->url->link(t('Department'), 'ReportController', 'department', array('plugin' => 'ExecutiveReports')) ?></li>
        <li><?= $this->url->link('Smart Messages', 'ReportController', 'smartMessages', array('plugin' => 'ExecutiveReports')) ?></li>
    </ul>

    <a class="er-card er-card-orange" href="<?= $this->url->href('ReportController', 'smartMessages', array('plugin'=>'ExecutiveReports', 'project_id'=>$filters['project_id'])) ?>">
        <div class="er-card-icon"><i class="fa fa-bell"></i></div>
        <h3>Smart Messages</h3>
        <p>هشدارهای هوشمند مدیریتی: تأخیر، ریکوئست باز، پیشرفت بدون Accept، فشار روی افراد.</p>
    </a>
</div>
<p class="er-intro"><?= t('Professional reports for management. Data is limited by organizational hierarchy: virtual roles see the whole project; others see themselves and all subordinates (deep tree).') ?></p>
<div class="er-cards">
    <a class="er-card er-card-blue" href="<?= $this->url->href('ReportController', 'lifecycle', array('plugin'=>'ExecutiveReports', 'project_id'=>$filters['project_id'])) ?>">
        <div class="er-card-icon"><i class="fa fa-sitemap"></i></div>
        <h3><?= t('Task Lifecycle') ?></h3>
        <p><?= t('Created by, assignees / forwards, elapsed & remaining time, current holder, progress.') ?></p>
    </a>
    <a class="er-card er-card-green" href="<?= $this->url->href('ReportController', 'department', array('plugin'=>'ExecutiveReports', 'project_id'=>$filters['project_id'])) ?>">
        <div class="er-card-icon"><i class="fa fa-building"></i></div>
        <h3><?= t('Department Workload') ?></h3>
        <p><?= t('Tasks per department & holder, open/closed, avg progress self & accept.') ?></p>
    </a>
    <a class="er-card er-card-orange" href="<?= $this->url->href('ReportController', 'smartMessages', array('plugin'=>'ExecutiveReports', 'project_id'=>$filters['project_id'])) ?>">
        <div class="er-card-icon"><i class="fa fa-bell"></i></div>
        <h3>Smart Messages</h3>
        <p>هشدارهای هوشمند مدیریتی: تأخیر، ریکوئست باز، پیشرفت بدون Accept، فشار روی افراد.</p>
    </a>

</div>
