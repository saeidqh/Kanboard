<?php

namespace Kanboard\Plugin\ResourceLoading\Controller;

use Kanboard\Controller\BaseController;

class ResourceLoadingController extends BaseController
{
    public function show()
    {
        $user = $this->getUser();
        $projectIds = array_keys($this->projectUserRoleModel->getProjectsByUser($user['id']));

        $users = $this->userModel->getActiveUsersList(false);
        $projects = $this->projectModel->getAllByIds($projectIds);

        // Hierarchy scope: only subordinates (same rule as Assign/Forward)
        $visibleIds = $this->getHierarchyVisibleUserIds();
        if ($visibleIds !== null) {
            $users = array_intersect_key($users, array_flip($visibleIds));
        }

        // Groups (departments)
        $groups = array();
        try {
            $allGroups = $this->groupModel->getAll();
            foreach ($allGroups as $g) {
                $groups[$g['id']] = $g['name'];
            }
        } catch (\Exception $e) {
            $groups = array();
        }

        $this->response->html($this->helper->layout->app('ResourceLoading:resource_loading/show', array(
            'title' => t('Resource Loading'),
            'users' => $users,
            'projects' => $projects,
            'groups' => $groups,
            'default_capacity' => 8,
            'default_days' => 30,
            'hierarchy_scoped' => ($visibleIds !== null),
        )));
    }

    public function data()
    {
        try {
            $this->checkCSRFParam();
        } catch (\Exception $e) {
            if (!$this->userSession->isLogged()) {
                $this->response->json(array('error' => 'Unauthorized'), 403);
                return;
            }
        }

        $result = $this->computeWorkload();
        $this->response->json($result);
    }

    /**
     * CSV export (opens in Excel)
     */
    public function export()
    {
        try {
            $this->checkCSRFParam();
        } catch (\Exception $e) {
            if (!$this->userSession->isLogged()) {
                $this->response->status(403);
                return;
            }
        }

        $result = $this->computeWorkload();

        $filename = 'resource-loading-' . date('Y-m-d') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        // BOM for Excel UTF-8
        echo "\xEF\xBB\xBF";

        $out = fopen('php://output', 'w');

        // Summary section
        fputcsv($out, array('Summary'));
        fputcsv($out, array('User', 'Total hours', 'Overload days'));
        if (!empty($result['summary'])) {
            foreach ($result['summary'] as $row) {
                fputcsv($out, array($row['name'], $row['total_hours'], $row['overload_days']));
            }
        }

        fputcsv($out, array());
        fputcsv($out, array('Daily breakdown'));

        // Header: Date + each user
        $header = array('Date');
        if (!empty($result['datasets'])) {
            foreach ($result['datasets'] as $ds) {
                $header[] = $ds['label'];
            }
        }
        fputcsv($out, $header);

        if (!empty($result['labels'])) {
            foreach ($result['labels'] as $idx => $label) {
                $row = array($label);
                if (!empty($result['datasets'])) {
                    foreach ($result['datasets'] as $ds) {
                        $row[] = isset($ds['data'][$idx]) ? $ds['data'][$idx] : 0;
                    }
                }
                fputcsv($out, $row);
            }
        }

        // Capacity row
        if (!empty($result['labels'])) {
            $cap = array_merge(array('Capacity'), array_fill(0, count($result['labels']), $result['capacity']));
            fputcsv($out, $cap);
        }

        fclose($out);
        exit;
    }

    /**
     * Hierarchy-aware visible user IDs (same rule as Task Assign / Forward).
     *
     * Returns:
     *   null  → no restriction (admin, virtual role, or HierarchicalRoles not installed)
     *   int[] → only these user IDs may appear in the chart / filters
     *
     * Logic:
     *   - Uses getAssignableRoleTargets() → vacant-walk downward
     *   - Always includes the current user
     *   - Vacant posts open their subtree; occupied posts stop at that person
     */
    private function getHierarchyVisibleUserIds()
    {
        // IMPORTANT: do NOT use isset($this->helper->xxx) — Kanboard Helper uses
        // magic __get and isset() almost always returns false, which disabled the
        // whole hierarchy filter and let every user see everyone.
        if (!class_exists('\\Kanboard\\Plugin\\HierarchicalRoles\\Helper\\HierarchicalRoleHelper')) {
            return null;
        }

        try {
            $helper = $this->helper->hierarchicalRoleHelper;
        } catch (\Throwable $e) {
            return null;
        }

        if (!$helper || !is_object($helper)) {
            return null;
        }

        $currentUserId = (int) $this->userSession->getId();

        if ($this->userSession->isAdmin()) {
            return null;
        }

        // Virtual role → unrestricted (same as Assign/Forward)
        try {
            if (method_exists($helper, 'userHasVirtualRole') && $helper->userHasVirtualRole($currentUserId)) {
                return null;
            }
        } catch (\Throwable $e) {
            // continue with scoped mode
        }

        $targets = array();
        try {
            $targets = $helper->getAssignableRoleTargets(); // same source as Assign/Forward
        } catch (\Throwable $e) {
            $targets = array();
        }

        $userIds = array($currentUserId);

        if (is_array($targets)) {
            foreach ($targets as $target) {
                if (!empty($target['users']) && is_array($target['users'])) {
                    foreach (array_keys($target['users']) as $uid) {
                        $userIds[] = (int) $uid;
                    }
                }
            }
        }

        return array_values(array_unique(array_filter($userIds)));
    }

    /**
     * Core calculation shared by data() and export()
     */
    private function computeWorkload()
    {
        $user = $this->getUser();
        $accessibleProjectIds = array_keys($this->projectUserRoleModel->getProjectsByUser($user['id']));

        $startDate = $this->request->getStringParam('start_date', date('Y-m-d'));
        $endDate = $this->request->getStringParam('end_date', date('Y-m-d', strtotime('+30 days')));
        $capacity = (float) $this->request->getStringParam('capacity', 8);
        $workingDaysOnly = $this->request->getStringParam('working_days_only', '1') === '1'
            || $this->request->getStringParam('working_days_only', '1') === 'true';

        $values = $this->request->getValues();
        $selectedUserIds = isset($values['user_ids']) ? (array) $values['user_ids'] : array();
        $selectedProjectIds = isset($values['project_ids']) ? (array) $values['project_ids'] : array();
        $selectedGroupIds = isset($values['group_ids']) ? (array) $values['group_ids'] : array();

        if (empty($selectedUserIds) && isset($_POST['user_ids'])) {
            $selectedUserIds = (array) $_POST['user_ids'];
        }
        if (empty($selectedProjectIds) && isset($_POST['project_ids'])) {
            $selectedProjectIds = (array) $_POST['project_ids'];
        }
        if (empty($selectedGroupIds) && isset($_POST['group_ids'])) {
            $selectedGroupIds = (array) $_POST['group_ids'];
        }

        // ---- Hierarchy scope (hard filter, cannot be bypassed by POST) ----
        $hierarchyVisible = $this->getHierarchyVisibleUserIds();
        if ($hierarchyVisible !== null) {
            if (!empty($selectedUserIds)) {
                $selectedUserIds = array_values(array_intersect(
                    array_map('intval', $selectedUserIds),
                    $hierarchyVisible
                ));
                if (empty($selectedUserIds)) {
                    return $this->emptyResult($capacity);
                }
            } else {
                // No user filter chosen → force only hierarchy-visible users
                $selectedUserIds = $hierarchyVisible;
            }
        }

        // Expand groups → user ids
        if (!empty($selectedGroupIds)) {
            $groupUserIds = array();
            foreach ($selectedGroupIds as $gid) {
                try {
                    $members = $this->groupMemberModel->getMembers((int) $gid);
                    foreach ($members as $m) {
                        $groupUserIds[] = (int) $m['id'];
                    }
                } catch (\Exception $e) {
                    // ignore
                }
            }
            $groupUserIds = array_unique($groupUserIds);
            if (!empty($selectedUserIds)) {
                $selectedUserIds = array_intersect(array_map('intval', $selectedUserIds), $groupUserIds);
            } else {
                $selectedUserIds = $groupUserIds;
            }
            // If group selected but no members, force empty result
            if (empty($selectedUserIds)) {
                return $this->emptyResult($capacity);
            }
        }

        $startTs = strtotime($startDate);
        $endTs = strtotime($endDate);
        if (!$startTs || !$endTs || $endTs < $startTs) {
            return array('error' => 'Invalid date range', 'labels' => array(), 'datasets' => array(), 'capacity' => $capacity);
        }

        if (empty($selectedProjectIds)) {
            $projectIds = $accessibleProjectIds;
        } else {
            $projectIds = array_intersect(array_map('intval', $selectedProjectIds), $accessibleProjectIds);
        }

        if (empty($projectIds)) {
            return $this->emptyResult($capacity);
        }

        $tasks = $this->db->table('tasks')
            ->columns(
                'tasks.id',
                'tasks.title',
                'tasks.owner_id',
                'tasks.project_id',
                'tasks.time_estimated',
                'tasks.date_started',
                'tasks.date_due',
                'tasks.is_active',
                'users.username',
                'users.name'
            )
            ->join('users', 'id', 'owner_id')
            ->in('tasks.project_id', $projectIds)
            ->eq('tasks.is_active', 1)
            ->gt('tasks.owner_id', 0)
            ->gt('tasks.time_estimated', 0)
            ->findAll();

        if (!empty($selectedUserIds)) {
            $selectedUserIds = array_map('intval', $selectedUserIds);
            $tasks = array_filter($tasks, function ($t) use ($selectedUserIds) {
                return in_array((int) $t['owner_id'], $selectedUserIds, true);
            });
        }

        $load = array();
        $userNames = array();

        foreach ($tasks as $task) {
            $uid = (int) $task['owner_id'];
            $estimated = (float) $task['time_estimated'];
            if ($estimated <= 0) {
                continue;
            }

            $userNames[$uid] = $task['name'] ?: $task['username'];

            $taskStart = !empty($task['date_started']) ? (int) $task['date_started'] : 0;
            $taskDue = !empty($task['date_due']) ? (int) $task['date_due'] : 0;

            if ($taskStart <= 0 && $taskDue <= 0) {
                continue;
            }
            if ($taskStart <= 0) {
                $taskStart = $taskDue;
            }
            if ($taskDue <= 0) {
                $taskDue = $taskStart;
            }

            $taskStartDay = strtotime(date('Y-m-d', $taskStart));
            $taskDueDay = strtotime(date('Y-m-d', $taskDue));
            if ($taskDueDay < $taskStartDay) {
                $tmp = $taskStartDay;
                $taskStartDay = $taskDueDay;
                $taskDueDay = $tmp;
            }

            // Count working days in task range for uniform distribution
            $workDaysInTask = $this->countWorkingDays($taskStartDay, $taskDueDay, $workingDaysOnly);
            if ($workDaysInTask < 1) {
                $workDaysInTask = 1;
            }
            $hoursPerDay = $estimated / $workDaysInTask;

            $current = max($taskStartDay, $startTs);
            $last = min($taskDueDay, $endTs);

            while ($current <= $last) {
                if (!$workingDaysOnly || $this->isWorkingDay($current)) {
                    $dayKey = date('Y-m-d', $current);
                    if (!isset($load[$uid])) {
                        $load[$uid] = array();
                    }
                    if (!isset($load[$uid][$dayKey])) {
                        $load[$uid][$dayKey] = 0;
                    }
                    $load[$uid][$dayKey] += $hoursPerDay;
                }
                $current += 86400;
            }
        }

        // Labels: only working days if requested
        $labels = array();
        $cursor = $startTs;
        while ($cursor <= $endTs) {
            if (!$workingDaysOnly || $this->isWorkingDay($cursor)) {
                $labels[] = date('Y-m-d', $cursor);
            }
            $cursor += 86400;
        }

        $colors = array(
            '#3b82f6', '#ef4444', '#10b981', '#f59e0b', '#8b5cf6',
            '#ec4899', '#06b6d4', '#84cc16', '#f97316', '#6366f1',
            '#14b8a6', '#e11d48', '#a855f7', '#0ea5e9', '#22c55e'
        );

        $datasets = array();
        $i = 0;
        foreach ($load as $uid => $days) {
            $data = array();
            $bgColors = array();
            $baseColor = $colors[$i % count($colors)];
            foreach ($labels as $label) {
                $h = isset($days[$label]) ? round($days[$label], 2) : 0;
                $data[] = $h;
                // Overload: red-ish for that day
                if ($h > $capacity) {
                    $bgColors[] = 'rgba(220, 38, 38, 0.85)';
                } else {
                    $bgColors[] = $this->hexToRgba($baseColor, 0.75);
                }
            }
            $datasets[] = array(
                'label' => $userNames[$uid] ?? ('User #' . $uid),
                'data' => $data,
                'backgroundColor' => $bgColors,
                'borderColor' => $baseColor,
                'borderWidth' => 1,
                'user_id' => $uid,
            );
            $i++;
        }

        $summary = array();
        foreach ($load as $uid => $days) {
            $total = 0;
            $overloadDays = 0;
            foreach ($labels as $label) {
                $h = isset($days[$label]) ? $days[$label] : 0;
                $total += $h;
                if ($h > $capacity) {
                    $overloadDays++;
                }
            }
            $summary[] = array(
                'user_id' => $uid,
                'name' => $userNames[$uid] ?? ('User #' . $uid),
                'total_hours' => round($total, 1),
                'overload_days' => $overloadDays,
            );
        }

        // Sort summary by overload then total
        usort($summary, function ($a, $b) {
            if ($a['overload_days'] !== $b['overload_days']) {
                return $b['overload_days'] - $a['overload_days'];
            }
            return $b['total_hours'] <=> $a['total_hours'];
        });

        return array(
            'labels' => $labels,
            'datasets' => $datasets,
            'capacity' => $capacity,
            'summary' => $summary,
            'task_count' => count($tasks),
            'working_days_only' => $workingDaysOnly,
            'hierarchy_scoped' => ($hierarchyVisible !== null),
        );
    }

    private function emptyResult($capacity)
    {
        return array(
            'labels' => array(),
            'datasets' => array(),
            'capacity' => $capacity,
            'summary' => array(),
            'task_count' => 0,
        );
    }

    /**
     * Iran weekend: Friday (5) and Saturday (6)
     * PHP date('w'): 0=Sun ... 5=Fri, 6=Sat
     */
    private function isWorkingDay($timestamp)
    {
        $w = (int) date('w', $timestamp);
        return $w !== 5 && $w !== 6;
    }

    private function countWorkingDays($startTs, $endTs, $workingDaysOnly)
    {
        if (!$workingDaysOnly) {
            return max(1, (int) (($endTs - $startTs) / 86400) + 1);
        }
        $count = 0;
        $c = $startTs;
        while ($c <= $endTs) {
            if ($this->isWorkingDay($c)) {
                $count++;
            }
            $c += 86400;
        }
        return max(1, $count);
    }

    private function hexToRgba($hex, $alpha)
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        return "rgba($r,$g,$b,$alpha)";
    }
}
