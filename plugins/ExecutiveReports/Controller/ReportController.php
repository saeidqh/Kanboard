<?php
namespace Kanboard\Plugin\ExecutiveReports\Controller;

use Kanboard\Controller\BaseController;

class ReportController extends BaseController
{
    protected function readFilters()
    {
        $projectId = $this->request->getIntegerParam('project_id', 0);
        if ($projectId <= 0) {
            $projectId = (int) $this->request->getStringParam('project_id', 0);
        }
        $from = $this->request->getStringParam('from_date', '');
        $to = $this->request->getStringParam('to_date', '');
        // values may come from POST (filter form)
        $values = $this->request->getValues();
        if (!empty($values['project_id'])) {
            $projectId = (int) $values['project_id'];
        }
        if (isset($values['from_date'])) {
            $from = $values['from_date'];
        }
        if (isset($values['to_date'])) {
            $to = $values['to_date'];
        }

        $categoryId = (int) $this->request->getStringParam('category_id', 0);
        $ownerId = (int) $this->request->getStringParam('owner_id', 0);
        $departmentId = (int) $this->request->getStringParam('department_id', 0);
        if (isset($values['category_id'])) {
            $categoryId = (int) $values['category_id'];
        }
        if (isset($values['owner_id'])) {
            $ownerId = (int) $values['owner_id'];
        }
        if (isset($values['department_id'])) {
            $departmentId = (int) $values['department_id'];
        }

        $fromTs = $this->reportModel->parseDateParam($from, false);
        $toTs = $this->reportModel->parseDateParam($to, true);

        return array(
            'project_id' => $projectId,
            'from_date' => $from,
            'to_date' => $to,
            'from_ts' => $fromTs,
            'to_ts' => $toTs,
            'category_id' => $categoryId,
            'owner_id' => $ownerId,
            'department_id' => $departmentId,
        );
    }

    protected function projectsList()
    {
        return $this->reportModel->getProjectsForUser();
    }

    public function index()
    {
        $filters = $this->readFilters();
        $this->response->html($this->helper->layout->app('ExecutiveReports:report/index', array(
            'title' => t('Executive Reports'),
            'projects' => $this->projectsList(),
            'filters' => $filters,
        )));
    }

    public function lifecycle()
    {
        $filters = $this->readFilters();
        $rows = $this->reportModel->getLifecycleRows($filters['project_id'], $filters['from_ts'], $filters['to_ts'], $filters['category_id'], $filters['owner_id'], $filters['department_id']);
        $summary = $this->reportModel->summarizeLifecycle($rows);

        $this->response->html($this->helper->layout->app('ExecutiveReports:report/lifecycle', array(
            'title' => t('Task Lifecycle Report'),
            'projects' => $this->projectsList(),
            'categories' => $this->reportModel->getCategoryOptions($filters['project_id']),
            'departments' => $this->reportModel->getDepartmentOptions($filters['project_id']),
            'people' => $this->reportModel->getPersonOptions($filters['project_id']),
            'filters' => $filters,
            'rows' => $rows,
                        'summary' => $summary,
        )));
    }

    public function department()
    {
        $filters = $this->readFilters();
        $rows = $this->reportModel->getDepartmentRows($filters['project_id'], $filters['from_ts'], $filters['to_ts'], $filters['category_id'], $filters['owner_id'], $filters['department_id']);
        // summary boxes
        $summary = array('departments'=>0,'holders'=>0,'total'=>0,'open'=>0,'closed'=>0,'overdue'=>0);
        $depts = array();
        foreach ($rows as $r) {
            $depts[$r['department']] = true;
            $summary['holders']++;
            $summary['total'] += $r['total'];
            $summary['open'] += $r['open'];
            $summary['closed'] += $r['closed'];
            $summary['overdue'] += $r['overdue'];
        }
        $summary['departments'] = count($depts);

        $this->response->html($this->helper->layout->app('ExecutiveReports:report/department', array(
            'title' => t('Department Workload Report'),
            'projects' => $this->projectsList(),
            'categories' => $this->reportModel->getCategoryOptions($filters['project_id']),
            'departments' => $this->reportModel->getDepartmentOptions($filters['project_id']),
            'people' => $this->reportModel->getPersonOptions($filters['project_id']),
            'filters' => $filters,
            'rows' => $rows,
            'summary' => $summary,
        )));
    }


    public function smartMessages()
    {
        $filters = $this->readFilters();
        $alerts = $this->reportModel->getSmartAlerts(
            $filters['project_id'],
            $filters['from_ts'],
            $filters['to_ts'],
            $filters['category_id'],
            $filters['owner_id'],
            $filters['department_id']
        );

        $summary = array(
            'total' => count($alerts),
            'danger' => 0,
            'warning' => 0,
            'info' => 0,
        );
        foreach ($alerts as $a) {
            if ($a['level'] === 'danger') {
                $summary['danger']++;
            } elseif ($a['level'] === 'warning') {
                $summary['warning']++;
            } else {
                $summary['info']++;
            }
        }

        $this->response->html($this->helper->layout->app('ExecutiveReports:report/smart_messages', array(
            'title' => 'Smart Messages',
            'projects' => $this->projectsList(),
            'categories' => $this->reportModel->getCategoryOptions($filters['project_id']),
            'departments' => $this->reportModel->getDepartmentOptions($filters['project_id']),
            'people' => $this->reportModel->getPersonOptions($filters['project_id']),
            'filters' => $filters,
            'alerts' => $alerts,
            'summary' => $summary,
        )));
    }

    public function exportLifecycle()
    {
        $filters = $this->readFilters();
        $rows = $this->reportModel->getLifecycleRows($filters['project_id'], $filters['from_ts'], $filters['to_ts'], $filters['category_id'], $filters['owner_id'], $filters['department_id']);
        $headers = array(
            'ID', 'Reference', 'Title', 'Project', 'Department', 'Column',
            'Creator', 'Current Holder', 'Status',
            'Created (ts)', 'Started (ts)', 'Due (ts)', 'Completed (ts)',
            'Elapsed Days', 'Remaining Days',
            'Progress Self', 'Progress Accept',
            'Time Estimated', 'Time Spent', 'Forward Chain', 'Priority',
        );
        $data = array();
        foreach ($rows as $r) {
            $data[] = array(
                $r['id'], $r['reference'], $r['title'], $r['project_name'], $r['department'], $r['column_title'],
                $r['creator_name'], $r['owner_name'], $r['status_label'],
                $r['date_creation'] ? date('Y-m-d H:i', $r['date_creation']) : '',
                $r['date_started'] ? date('Y-m-d H:i', $r['date_started']) : '',
                $r['date_due'] ? date('Y-m-d H:i', $r['date_due']) : '',
                $r['date_completed'] ? date('Y-m-d H:i', $r['date_completed']) : '',
                $r['elapsed_days'], $r['remain_days'],
                $r['manual_progress'], $r['accept_progress'],
                $r['time_estimated'], $r['time_spent'], $r['forward_chain'], $r['priority'],
            );
        }
        $this->sendCsv('task_lifecycle_report.csv', $headers, $data);
    }

    public function exportDepartment()
    {
        $filters = $this->readFilters();
        $rows = $this->reportModel->getDepartmentRows($filters['project_id'], $filters['from_ts'], $filters['to_ts'], $filters['category_id'], $filters['owner_id'], $filters['department_id']);
        $headers = array(
            'Department', 'Holder', 'Project', 'Total Tasks', 'Open', 'Closed', 'Overdue',
            'Avg Progress Self', 'Avg Progress Accept',
        );
        $data = array();
        foreach ($rows as $r) {
            $data[] = array(
                $r['department'], $r['owner_name'], $r['project_name'],
                $r['total'], $r['open'], $r['closed'], $r['overdue'],
                $r['avg_manual'], $r['avg_accept'],
            );
        }
        $this->sendCsv('department_workload_report.csv', $headers, $data);
    }

    protected function sendCsv($filename, array $headers, array $rows)
    {
        $this->response->withFileDownload($filename);
        header('Content-Type: text/csv; charset=UTF-8');
        $out = fopen('php://output', 'w');
        // UTF-8 BOM for Excel
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $headers);
        foreach ($rows as $row) {
            fputcsv($out, $row);
        }
        fclose($out);
        exit;
    }
}
