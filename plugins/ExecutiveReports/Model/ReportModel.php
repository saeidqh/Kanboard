<?php
namespace Kanboard\Plugin\ExecutiveReports\Model;

use Kanboard\Core\Base;

class ReportModel extends Base
{
    /**
     * Visible user IDs for reports (null = all). Uses HierarchicalRoles when available.
     */
    public function getVisibleUserIds($projectId)
    {
        try {
            if (class_exists('\\Kanboard\\Plugin\\HierarchicalRoles\\Helper\\HierarchicalRoleHelper')) {
                $h = new \Kanboard\Plugin\HierarchicalRoles\Helper\HierarchicalRoleHelper($this->container);
                return $h->getAnalyticsVisibleUserIds($projectId);
            }
        } catch (\Exception $e) {
        }
        if ($this->userSession->isAdmin()) {
            return null;
        }
        return array((int) $this->userSession->getId());
    }

    public function parseDateParam($value, $endOfDay = false)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        // Accept Y/m/d or Y-m-d (PersianBoard alt field is usually Gregorian Y/m/d)
        $value = str_replace('.', '/', $value);
        if (preg_match('/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})/', $value, $m)) {
            $ts = mktime($endOfDay ? 23 : 0, $endOfDay ? 59 : 0, $endOfDay ? 59 : 0, (int)$m[2], (int)$m[3], (int)$m[1]);
            return $ts ?: null;
        }
        $ts = strtotime($value);
        return $ts ?: null;
    }

    public function getProjectsForUser()
    {
        $userId = (int) $this->userSession->getId();

        // Admin: all projects
        if ($this->userSession->isAdmin()) {
            try {
                return $this->projectModel->getAllByStatus(\Kanboard\Model\ProjectModel::ACTIVE);
            } catch (\Exception $e) {
                return $this->projectModel->getAll();
            }
        }

        // Standard Kanboard API (exists in 1.2.x)
        if (method_exists($this->projectModel, 'getAllByUser')) {
            $list = $this->projectModel->getAllByUser($userId);
            if (is_array($list) && !empty($list)) {
                return $list;
            }
        }

        // Fallback: project_has_users + group membership (no non-existent methods)
        $ids = $this->db->table('project_has_users')
            ->eq('user_id', $userId)
            ->findAllByColumn('project_id');
        $ids = is_array($ids) ? $ids : array();

        try {
            $sql = 'SELECT DISTINCT phg.project_id
                    FROM project_has_groups phg
                    INNER JOIN group_has_users ghu ON ghu.group_id = phg.group_id
                    WHERE ghu.user_id = ?';
            $stmt = $this->db->execute($sql, array($userId));
            $gids = $stmt ? $stmt->fetchAll(\PDO::FETCH_COLUMN, 0) : array();
            if (is_array($gids)) {
                $ids = array_merge($ids, $gids);
            }
        } catch (\Exception $e) {
        }

        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (empty($ids)) {
            return array();
        }

        return $this->db->table('projects')
            ->in('id', $ids)
            ->eq('is_active', 1)
            ->asc('name')
            ->findAll();
    }

    protected function baseTaskQuery($projectId)
    {
        // PicoDb join signature: join($table, $foreign_column, $local_column, $local_table = '', $alias = '')
        // PicoDb left signature: left($table1, $alias1, $column1, $table2, $column2)
        $q = $this->db->table('tasks')
            ->columns(
                'tasks.id',
                'tasks.title',
                'tasks.reference',
                'tasks.project_id',
                'tasks.creator_id',
                'tasks.owner_id',
                'tasks.column_id',
                'tasks.category_id',
                'tasks.department_id',
                'tasks.owner_role_id',
                'tasks.is_active',
                'tasks.date_creation',
                'tasks.date_started',
                'tasks.date_due',
                'tasks.date_completed',
                'tasks.date_modification',
                'tasks.time_estimated',
                'tasks.time_spent',
                'tasks.priority',
                'columns.title AS column_title',
                'projects.name AS project_name'
            )
            ->join('columns', 'id', 'column_id', 'tasks')
            ->join('projects', 'id', 'project_id', 'tasks');

        if ($projectId > 0) {
            $q->eq('tasks.project_id', $projectId);
        }
        return $q;
    }

    protected function applyScope($q, $projectId)
    {
        $scope = $this->getVisibleUserIds($projectId);
        if ($scope === null) {
            return $q;
        }
        if (empty($scope)) {
            $q->eq('tasks.id', -1);
            return $q;
        }
        $q->beginOr();
        $q->in('tasks.owner_id', $scope);
        $q->in('tasks.creator_id', $scope);
        $q->closeOr();
        return $q;
    }

    protected function applyDateFilters($q, $fromTs, $toTs)
    {
        if ($fromTs) {
            $q->gte('tasks.date_creation', $fromTs);
        }
        if ($toTs) {
            $q->lte('tasks.date_creation', $toTs);
        }
        return $q;
    }

    public function getMetadataMap(array $taskIds)
    {
        $map = array();
        if (empty($taskIds)) {
            return $map;
        }
        $rows = $this->db->table('task_has_metadata')
            ->in('task_id', $taskIds)
            ->in('name', array('manual_progress', 'accept_progress'))
            ->findAll();
        foreach ($rows as $r) {
            $tid = (int) $r['task_id'];
            if (!isset($map[$tid])) {
                $map[$tid] = array('manual_progress' => null, 'accept_progress' => null);
            }
            $map[$tid][$r['name']] = $r['value'];
        }
        return $map;
    }

    public function getUserMap(array $ids)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        $map = array();
        if (empty($ids)) {
            return $map;
        }
        $rows = $this->db->table('users')->in('id', $ids)->findAll();
        foreach ($rows as $u) {
            $map[(int)$u['id']] = !empty($u['name']) ? $u['name'] : $u['username'];
        }
        return $map;
    }


    /**
     * Map user_id => department name via hierarchical role assignment.
     * Prefer role in given project; fallback any active role department.
     */
    public function getUserDepartmentMap(array $userIds, $projectId = 0)
    {
        $map = array();
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if (empty($userIds)) {
            return $map;
        }

        $run = function ($ids, $onlyProject) use (&$map) {
            if (empty($ids)) {
                return;
            }
            try {
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $params = $ids;
                $sql = "SELECT hru.user_id, d.name AS department_name, hr.department_id
                        FROM plugin_hierarchical_role_users hru
                        INNER JOIN plugin_hierarchical_roles hr ON hr.id = hru.role_id
                        LEFT JOIN plugin_departments d ON d.id = hr.department_id
                        WHERE hru.user_id IN ($placeholders)";
                if ((int) $onlyProject > 0) {
                    $sql .= " AND hru.project_id = ?";
                    $params[] = (int) $onlyProject;
                }
                $sql .= " ORDER BY hru.id DESC";
                $stmt = $this->db->execute($sql, $params);
                $rows = $stmt ? $stmt->fetchAll(\PDO::FETCH_ASSOC) : array();
                foreach ($rows as $row) {
                    $uid = (int) $row['user_id'];
                    if (!empty($map[$uid])) {
                        continue;
                    }
                    $name = !empty($row['department_name']) ? $row['department_name'] : '';
                    if ($name !== '') {
                        $map[$uid] = $name;
                    }
                }
            } catch (\Exception $e) {
            }
        };

        // 1) roles in this project
        $run($userIds, $projectId);
        // 2) any project role for missing users
        $missing = array_values(array_diff($userIds, array_keys($map)));
        if (!empty($missing)) {
            $run($missing, 0);
        }

        return $map;
    }

    /**
     * Gregorian timestamp → Jalali date+time string (Y/m/d H:i)
     */
    public function formatJalaliDateTime($timestamp)
    {
        $timestamp = (int) $timestamp;
        if ($timestamp <= 0) {
            return '—';
        }
        $g_y = (int) date('Y', $timestamp);
        $g_m = (int) date('n', $timestamp);
        $g_d = (int) date('j', $timestamp);
        $time = date('H:i', $timestamp);

        list($jy, $jm, $jd) = $this->gregorianToJalali($g_y, $g_m, $g_d);
        return sprintf('%04d/%02d/%02d %s', $jy, $jm, $jd, $time);
    }

    /**
     * Standard Gregorian → Jalali conversion
     */
    public function gregorianToJalali($gy, $gm, $gd)
    {
        $g_d_m = array(0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334);
        $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
        $days = 355666 + (365 * $gy) + (int)(($gy2 + 3) / 4) - (int)(($gy2 + 99) / 100)
            + (int)(($gy2 + 399) / 400) + $gd + $g_d_m[$gm - 1];
        $jy = -1595 + (33 * (int)($days / 12053));
        $days %= 12053;
        $jy += 4 * (int)($days / 1461);
        $days %= 1461;
        if ($days > 365) {
            $jy += (int)(($days - 1) / 365);
            $days = ($days - 1) % 365;
        }
        if ($days < 186) {
            $jm = 1 + (int)($days / 31);
            $jd = 1 + ($days % 31);
        } else {
            $jm = 7 + (int)(($days - 186) / 30);
            $jd = 1 + (($days - 186) % 30);
        }
        return array((int) $jy, (int) $jm, (int) $jd);
    }

    public function getForwardHistory(array $taskIds)
    {
        $out = array();
        if (empty($taskIds)) {
            return $out;
        }
        // TaskForward table if exists
        try {
            $exists = $this->db->execute("SHOW TABLES LIKE 'plugin_task_forward_chain'")->fetch();
            if ($exists) {
                $rows = $this->db->table('plugin_task_forward_chain')
                    ->in('task_id', $taskIds)
                    ->asc('forwarded_at')
                    ->findAll();
                foreach ($rows as $r) {
                    $out[(int)$r['task_id']][] = $r;
                }
                return $out;
            }
        } catch (\Exception $e) {
        }
        try {
            $exists = $this->db->execute("SHOW TABLES LIKE 'task_has_links'")->fetch();
        } catch (\Exception $e) {
        }
        return $out;
    }

    public function getDepartmentNameFromId($departmentId, $projectId = 0)
    {
        static $cache = array();
        $departmentId = (int) $departmentId;
        if ($departmentId <= 0) {
            return t('Uncategorized');
        }
        if (isset($cache[$departmentId])) {
            return $cache[$departmentId];
        }
        try {
            $d = $this->db->table('plugin_departments')->eq('id', $departmentId)->findOne();
            if ($d && !empty($d['name'])) {
                $cache[$departmentId] = $d['name'];
                return $d['name'];
            }
        } catch (\Exception $e) {
        }
        $cache[$departmentId] = t('Uncategorized');
        return $cache[$departmentId];
    }

    /**
     * @deprecated kept for compatibility — department is no longer derived from category
     */
    public function getDepartmentName($categoryId, $projectId)
    {
        // Legacy path: category was wrongly used as department
        return t('Uncategorized');
    }

    
    public function getLifecycleRows($projectId, $fromTs = null, $toTs = null, $categoryId = 0, $ownerId = 0, $departmentId = 0)
    {
        $now = time();
        $q = $this->baseTaskQuery($projectId);
        $this->applyScope($q, $projectId);
        $this->applyDateFilters($q, $fromTs, $toTs);
        $categoryId = (int) $categoryId;
        $ownerId = (int) $ownerId;
        if ($categoryId > 0) {
            $q->eq('tasks.category_id', $categoryId);
        } elseif ($categoryId === -1) {
            // Uncategorized
            $q->eq('tasks.category_id', 0);
        }
        $departmentId = (int) $departmentId;
        if ($departmentId > 0) {
            $q->eq('tasks.department_id', $departmentId);
        } elseif ($departmentId === -1) {
            // No department set
            $q->beginOr();
            $q->eq('tasks.department_id', 0);
            $q->isNull('tasks.department_id');
            $q->closeOr();
        }
        if ($ownerId > 0) {
            $q->eq('tasks.owner_id', $ownerId);
        }
        $rows = $q->desc('tasks.date_creation')->findAll();

        $taskIds = array_map(function ($r) { return (int)$r['id']; }, $rows);
        $meta = $this->getMetadataMap($taskIds);
        $userIds = array();
        foreach ($rows as $r) {
            $userIds[] = $r['creator_id'];
            $userIds[] = $r['owner_id'];
        }
        $forwards = $this->getForwardHistory($taskIds);
        foreach ($forwards as $list) {
            foreach ($list as $f) {
                if (!empty($f['from_user_id'])) $userIds[] = $f['from_user_id'];
                if (!empty($f['to_user_id'])) $userIds[] = $f['to_user_id'];
            }
        }
        $users = $this->getUserMap($userIds);
        $deptCache = array();

        $out = array();
        foreach ($rows as $r) {
            $id = (int) $r['id'];
            $created = (int) $r['date_creation'];
            $due = (int) $r['date_due'];
            $started = (int) $r['date_started'];
            $completed = (int) $r['date_completed'];
            $isClosed = ((int)$r['is_active'] === 0) || $completed > 0;

            $elapsedDays = $created > 0 ? max(0, (int) floor((($isClosed && $completed > 0 ? $completed : $now) - $created) / 86400)) : null;
            $remainDays = null;
            if ($due > 0 && !$isClosed) {
                $remainDays = (int) floor(($due - $now) / 86400);
            }

            $taskProjectId = (int) $r['project_id'];
            if (!isset($deptCache[$taskProjectId])) {
                $deptCache[$taskProjectId] = $this->getUserDepartmentMap($userIds, $taskProjectId);
            }
            $userDepts = $deptCache[$taskProjectId];
            // Fallback: task's own department for people still without a role department
            $taskDeptName = $this->getDepartmentNameFromId(isset($r['department_id']) ? (int) $r['department_id'] : 0, $taskProjectId);
            if ($taskDeptName === t('Uncategorized')) {
                $taskDeptName = '';
            }

            $chainParts = array();
            $chainSteps = array();
            if (!empty($forwards[$id])) {
                $stepNo = 0;
                foreach ($forwards[$id] as $f) {
                    $stepNo++;
                    $fromId = (int) $f['from_user_id'];
                    $toId = (int) $f['to_user_id'];
                    $from = isset($users[$fromId]) ? $users[$fromId] : ('#' . $fromId);
                    $to = isset($users[$toId]) ? $users[$toId] : ('#' . $toId);
                    $fromDept = isset($userDepts[$fromId]) ? $userDepts[$fromId] : '';
                    $toDept = isset($userDepts[$toId]) ? $userDepts[$toId] : '';
                    if ($fromDept === '' && $taskDeptName !== '') {
                        $fromDept = $taskDeptName;
                    }
                    if ($toDept === '' && $taskDeptName !== '') {
                        $toDept = $taskDeptName;
                    }
                    if ($fromDept === '') {
                        $fromDept = 'بدون دپارتمان';
                    }
                    if ($toDept === '') {
                        $toDept = 'بدون دپارتمان';
                    }
                    $at = !empty($f['forwarded_at']) ? (int) $f['forwarded_at'] : 0;
                    $dateLabel = $at > 0 ? $this->formatJalaliDateTime($at) : '—';

                    $fromLabel = $from . ($fromDept !== '' ? ' [' . $fromDept . ']' : '');
                    $toLabel = $to . ($toDept !== '' ? ' [' . $toDept . ']' : '');
                    $chainParts[] = $fromLabel . ' → ' . $toLabel . ' @ ' . $dateLabel;

                    $chainSteps[] = array(
                        'n' => $stepNo,
                        'from' => $from,
                        'from_dept' => $fromDept,
                        'to' => $to,
                        'to_dept' => $toDept,
                        'date' => $dateLabel,
                        'ts' => $at,
                    );
                }
            }

            $mp = isset($meta[$id]['manual_progress']) ? $meta[$id]['manual_progress'] : null;
            $ap = isset($meta[$id]['accept_progress']) ? $meta[$id]['accept_progress'] : null;

            $out[] = array(
                'id' => $id,
                'title' => $r['title'],
                'reference' => $r['reference'],
                'project_id' => (int)$r['project_id'],
                'project_name' => $r['project_name'],
                'column_title' => $r['column_title'],
                'department' => $this->getDepartmentNameFromId(isset($r['department_id']) ? (int)$r['department_id'] : 0, (int)$r['project_id']),
                'department_id' => isset($r['department_id']) ? (int)$r['department_id'] : 0,
                'creator_id' => (int)$r['creator_id'],
                'creator_name' => isset($users[(int)$r['creator_id']]) ? $users[(int)$r['creator_id']] : '—',
                'owner_id' => (int)$r['owner_id'],
                'owner_name' => isset($users[(int)$r['owner_id']]) ? $users[(int)$r['owner_id']] : '—',
                'date_creation' => $created,
                'date_started' => $started,
                'date_due' => $due,
                'date_completed' => $completed,
                'is_closed' => $isClosed,
                'status_label' => $isClosed ? t('Closed') : t('Open'),
                'elapsed_days' => $elapsedDays,
                'remain_days' => $remainDays,
                'time_estimated' => $r['time_estimated'],
                'time_spent' => $r['time_spent'],
                'manual_progress' => $mp,
                'accept_progress' => $ap,
                'forward_chain' => !empty($chainParts) ? implode('  |  ', $chainParts) : '',
                'forward_chain_steps' => $chainSteps,
                'priority' => $r['priority'],
            );
        }
        return $out;
    }

    /**
     * Department aggregation
     */
    public function getDepartmentRows($projectId, $fromTs = null, $toTs = null, $categoryId = 0, $ownerId = 0, $departmentId = 0)
    {
        $tasks = $this->getLifecycleRows($projectId, $fromTs, $toTs, $categoryId, $ownerId, $departmentId);
        $groups = array();

        foreach ($tasks as $t) {
            $dept = $t['department'] ?: t('Uncategorized');
            $owner = $t['owner_name'] ?: '—';
            $key = $dept . '||' . $owner;
            if (!isset($groups[$key])) {
                $groups[$key] = array(
                    'department' => $dept,
                    'owner_name' => $owner,
                    'owner_id' => $t['owner_id'],
                    'project_name' => $t['project_name'],
                    'total' => 0,
                    'open' => 0,
                    'closed' => 0,
                    'sum_manual' => 0,
                    'sum_accept' => 0,
                    'cnt_manual' => 0,
                    'cnt_accept' => 0,
                    'overdue' => 0,
                );
            }
            // No reference (&) — avoids PHP foreach reference corruption
            $groups[$key]['total']++;
            if ($t['is_closed']) {
                $groups[$key]['closed']++;
            } else {
                $groups[$key]['open']++;
                if ($t['remain_days'] !== null && $t['remain_days'] < 0) {
                    $groups[$key]['overdue']++;
                }
            }
            if ($t['manual_progress'] !== null && $t['manual_progress'] !== '') {
                $groups[$key]['sum_manual'] += (float) $t['manual_progress'];
                $groups[$key]['cnt_manual']++;
            }
            if ($t['accept_progress'] !== null && $t['accept_progress'] !== '') {
                $groups[$key]['sum_accept'] += (float) $t['accept_progress'];
                $groups[$key]['cnt_accept']++;
            }
        }

        $out = array();
        foreach ($groups as $g) {
            $cm = isset($g['cnt_manual']) ? (int) $g['cnt_manual'] : 0;
            $ca = isset($g['cnt_accept']) ? (int) $g['cnt_accept'] : 0;
            $g['avg_manual'] = $cm > 0 ? round($g['sum_manual'] / $cm, 1) : null;
            $g['avg_accept'] = $ca > 0 ? round($g['sum_accept'] / $ca, 1) : null;
            unset($g['sum_manual'], $g['sum_accept'], $g['cnt_manual'], $g['cnt_accept']);
            $out[] = $g;
        }

        usort($out, function ($a, $b) {
            $c = strcmp($a['department'], $b['department']);
            return $c !== 0 ? $c : strcmp($a['owner_name'], $b['owner_name']);
        });
        return $out;
    }

    /**
     * Categories (used as department filter options) for one or all projects.
     */


    /**
     * Smart alerts: overdue open tasks with person + department names.
     */
    public function getSmartAlerts($projectId, $fromTs = null, $toTs = null, $categoryId = 0, $ownerId = 0, $departmentId = 0)
    {
        $engine = new \Kanboard\Plugin\ExecutiveReports\Service\SmartAlertEngine($this->container);
        return $engine->build($projectId, $fromTs, $toTs, $categoryId, $ownerId, $departmentId);
    }


    public function getOpenRequestsByTaskIdsPublic(array $taskIds)
    {
        return $this->getOpenRequestsByTaskIds($taskIds);
    }

    protected function getOpenRequestsByTaskIds(array $taskIds)
    {
        $out = array();
        $taskIds = array_values(array_filter(array_map('intval', $taskIds)));
        if (empty($taskIds)) {
            return $out;
        }

        $closed = array('accepted', 'completed', 'rejected', 'cancelled');
        try {
            $exists = $this->db->execute("SHOW TABLES LIKE 'requests'")->fetch();
            if (!$exists) {
                return $out;
            }
        } catch (\Exception $e) {
            return $out;
        }

        try {
            // Prefer source_task_id; also linked_task_id
            $rows = $this->db->table('requests')->eq('is_deleted', 0)
                ->beginOr()
                ->in('source_task_id', $taskIds)
                ->in('linked_task_id', $taskIds)
                ->closeOr()
                ->findAll();
        } catch (\Exception $e) {
            try {
                $rows = $this->db->table('requests')->eq('is_deleted', 0)
                    ->in('source_task_id', $taskIds)
                    ->findAll();
            } catch (\Exception $e2) {
                return $out;
            }
        }

        foreach ($rows as $req) {
            $st = isset($req['status']) ? strtolower((string) $req['status']) : '';
            if (in_array($st, $closed, true)) {
                continue;
            }
            $tid = 0;
            if (!empty($req['source_task_id'])) {
                $tid = (int) $req['source_task_id'];
            } elseif (!empty($req['linked_task_id'])) {
                $tid = (int) $req['linked_task_id'];
            }
            if ($tid <= 0 || !in_array($tid, $taskIds, true)) {
                continue;
            }
            if (!isset($out[$tid])) {
                $out[$tid] = array('count' => 0, 'statuses' => array());
            }
            $out[$tid]['count']++;
            if ($st !== '' && !in_array($st, $out[$tid]['statuses'], true)) {
                $out[$tid]['statuses'][] = $st;
            }
        }

        return $out;
    }


    public function getDepartmentOptions($projectId = 0)
    {
        $projectId = (int) $projectId;
        $q = $this->db->table('plugin_departments')->eq('is_active', 1)->asc('position')->asc('name');
        if ($projectId > 0) {
            $q->eq('project_id', $projectId);
        }
        try {
            $rows = $q->findAll();
        } catch (\Exception $e) {
            return array();
        }
        $out = array();
        if (is_array($rows)) {
            foreach ($rows as $d) {
                $out[] = array('id' => (int)$d['id'], 'name' => $d['name'], 'project_id' => (int)$d['project_id']);
            }
        }
        return $out;
    }

    public function getCategoryOptions($projectId = 0)
    {
        $projectId = (int) $projectId;
        $q = $this->db->table('project_has_categories')
            ->columns('project_has_categories.id', 'project_has_categories.name', 'project_has_categories.project_id')
            ->asc('project_has_categories.name');
        if ($projectId > 0) {
            $q->eq('project_has_categories.project_id', $projectId);
        } else {
            $projects = $this->getProjectsForUser();
            $ids = array();
            foreach ($projects as $p) {
                $ids[] = (int) $p['id'];
            }
            if (empty($ids)) {
                return array();
            }
            $q->in('project_has_categories.project_id', $ids);
        }
        $rows = $q->findAll();
        return is_array($rows) ? $rows : array();
    }

    /**
     * People (assignees) visible in scope for filter dropdown.
     */
    public function getPersonOptions($projectId = 0)
    {
        $projectId = (int) $projectId;
        $userIds = array();

        if ($projectId > 0) {
            $scope = $this->getVisibleUserIds($projectId);
            if ($scope === null) {
                // all members of project
                try {
                    $userIds = $this->projectUserRoleModel->getAssignableUsersList($projectId);
                    if (is_array($userIds) && !empty($userIds) && !isset($userIds[0])) {
                        // map id=>name
                        $out = array();
                        foreach ($userIds as $uid => $name) {
                            if ((int)$uid > 0) {
                                $out[] = array('id' => (int)$uid, 'name' => $name);
                            }
                        }
                        usort($out, function ($a, $b) { return strcmp($a['name'], $b['name']); });
                        return $out;
                    }
                } catch (\Exception $e) {
                }
                try {
                    $ids = $this->db->table('project_has_users')->eq('project_id', $projectId)->findAllByColumn('user_id');
                    $userIds = is_array($ids) ? array_map('intval', $ids) : array();
                } catch (\Exception $e) {
                    $userIds = array();
                }
            } else {
                $userIds = array_map('intval', $scope);
            }
        } else {
            foreach ($this->getProjectsForUser() as $p) {
                $scope = $this->getVisibleUserIds((int)$p['id']);
                if ($scope === null) {
                    try {
                        $ids = $this->db->table('project_has_users')->eq('project_id', (int)$p['id'])->findAllByColumn('user_id');
                        if (is_array($ids)) {
                            $userIds = array_merge($userIds, array_map('intval', $ids));
                        }
                    } catch (\Exception $e) {
                    }
                } else {
                    $userIds = array_merge($userIds, array_map('intval', $scope));
                }
            }
        }

        $userIds = array_values(array_unique(array_filter($userIds)));
        if (empty($userIds)) {
            return array();
        }
        $map = $this->getUserMap($userIds);
        $out = array();
        foreach ($map as $uid => $name) {
            $out[] = array('id' => (int)$uid, 'name' => $name);
        }
        usort($out, function ($a, $b) { return strcmp($a['name'], $b['name']); });
        return $out;
    }

    public function summarizeLifecycle(array $rows)
    {
        $s = array('total'=>0,'open'=>0,'closed'=>0,'overdue'=>0,'avg_manual'=>null,'avg_accept'=>null);
        $sm = 0; $cm = 0; $sa = 0; $ca = 0;
        foreach ($rows as $r) {
            $s['total']++;
            if ($r['is_closed']) $s['closed']++; else {
                $s['open']++;
                if ($r['remain_days'] !== null && $r['remain_days'] < 0) $s['overdue']++;
            }
            if ($r['manual_progress'] !== null && $r['manual_progress'] !== '') { $sm += (float)$r['manual_progress']; $cm++; }
            if ($r['accept_progress'] !== null && $r['accept_progress'] !== '') { $sa += (float)$r['accept_progress']; $ca++; }
        }
        $s['avg_manual'] = $cm ? round($sm/$cm,1) : null;
        $s['avg_accept'] = $ca ? round($sa/$ca,1) : null;
        return $s;
    }
}
