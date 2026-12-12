<?php
namespace Kanboard\Plugin\ExecutiveReports;

use Kanboard\Core\Plugin\Base;
use Kanboard\Plugin\ExecutiveReports\Model\ReportModel;

class Plugin extends Base
{
    public function initialize()
    {
        // CRITICAL: register model in DIC (otherwise "Identifier reportModel is not defined")
        $this->container['reportModel'] = $this->container->factory(function ($c) {
            return new ReportModel($c);
        });

        $this->route->addRoute('/executive-reports', 'ReportController', 'index', 'ExecutiveReports');
        $this->route->addRoute('/executive-reports/lifecycle', 'ReportController', 'lifecycle', 'ExecutiveReports');
        $this->route->addRoute('/executive-reports/department', 'ReportController', 'department', 'ExecutiveReports');
        $this->route->addRoute('/executive-reports/smart-messages', 'ReportController', 'smartMessages', 'ExecutiveReports');
        $this->route->addRoute('/executive-reports/export/lifecycle', 'ReportController', 'exportLifecycle', 'ExecutiveReports');
        $this->route->addRoute('/executive-reports/export/department', 'ReportController', 'exportDepartment', 'ExecutiveReports');

        $this->template->hook->attach('template:dashboard:sidebar', 'ExecutiveReports:layout/menu');
        $this->template->hook->attach('template:project-list:menu:after', 'ExecutiveReports:layout/menu');
        $this->template->hook->attach('template:project:dropdown', 'ExecutiveReports:layout/project_dropdown');

        $this->hook->on('template:layout:css', array('template' => 'plugins/ExecutiveReports/Asset/css/reports.css'));
        $this->hook->on('template:layout:js', array('template' => 'plugins/ExecutiveReports/Asset/js/chain_modal.js'));
    }

    public function getPluginName() { return 'Executive Reports'; }
    public function getPluginDescription() { return 'Executive task lifecycle & department reports with org hierarchy scope, Jalali filters, Excel export'; }
    public function getPluginAuthor() { return 'Saeid'; }
    public function getPluginVersion() { return '1.2.3'; }
    public function getCompatibleVersion() { return '>=1.2.20'; }
}
