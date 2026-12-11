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

    public function getDepartmentName($categoryId, $projectId)
    {
        static $cache = array();
        $key = $projectId . ':' . $categoryId;
        if (isset($cache[$key])) {
            return $cache[$key];
        }
        if ($categoryId > 0) {
            $c = $this->categoryModel->getById($categoryId);
            if ($c) {
                return $cache[$key] = $c['name'];
            }
        }
        // fallback departments plugin
        try {
            $d = $this->db->table('plugin_departments')->eq('project_id', $projectId)->eq('id', $categoryId)->findOne();
            if ($d) {
                return $cache[$key] = $d['name'];
            }
        } catch (\Exception $e) {
        }
        return $cache[$key] = t('Uncategorized');
    }

    /**
     * Lifecycle rows for executive view
     */
    public function getLifecycleRows($projectId, $fromTs = null, $toTs = null, $categoryId = 0, $ownerId = 0)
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

            $chain = array();
            if (!empty($forwards[$id])) {
                foreach ($forwards[$id] as $f) {
                    $from = isset($users[(int)$f['from_user_id']]) ? $users[(int)$f['from_user_id']] : '#'.$f['from_user_id'];
                    $to = isset($users[(int)$f['to_user_id']]) ? $users[(int)$f['to_user_id']] : '#'.$f['to_user_id'];
                    $chain[] = $from . ' → ' . $to;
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
                'department' => $this->getDepartmentName((int)$r['category_id'], (int)$r['project_id']),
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
                'forward_chain' => implode(' | ', $chain),
                'priority' => $r['priority'],
            );
        }
        return $out;
    }

    /**
     * Department aggregation
     */
    public function getDepartmentRows($projectId, $fromTs = null, $toTs = null, $categoryId = 0, $ownerId = 0)
    {
        $tasks = $this->getLifecycleRows($projectId, $fromTs, $toTs, $categoryId, $ownerId);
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
