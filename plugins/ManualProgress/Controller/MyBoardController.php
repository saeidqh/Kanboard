<?php

namespace Kanboard\Plugin\ManualProgress\Controller;

use Kanboard\Controller\BaseController;
use Kanboard\Model\TaskModel;

/**
 * My Board — same Kanboard board UI, tasks across all projects
 * the current user is involved in (owner / creator / forward chain).
 */
class MyBoardController extends BaseController
{
    public function show()
    {
        $userId = (int) $this->userSession->getId();
        if ($userId <= 0) {
            return $this->response->redirect($this->helper->url->to('AuthController', 'login'));
        }

        $taskIds = $this->collectInvolvedTaskIds($userId);
        $tasks = array();

        if (!empty($taskIds)) {
            try {
                $q = $this->taskFinderModel->getExtendedQuery()
                    ->in(TaskModel::TABLE.'.id', $taskIds)
                    ->eq(TaskModel::TABLE.'.is_active', TaskModel::STATUS_OPEN)
                    ->asc(TaskModel::TABLE.'.position');

                if (!$this->userSession->isAdmin()) {
                    $projectIds = $this->projectPermissionModel->getActiveProjectIds($userId);
                    if (!empty($projectIds)) {
                        $q->in(TaskModel::TABLE.'.project_id', $projectIds);
                    } else {
                        $q = null;
                    }
                }

                if ($q) {
                    $tasks = $q->findAll();
                }
            } catch (\Exception $e) {
                $tasks = array();
            }
        }

        // Attach tags like core board does
        $tags = array();
        if (!empty($tasks)) {
            try {
                $tags = $this->taskTagModel->getTagsByTaskIds(array_column($tasks, 'id'));
            } catch (\Exception $e) {
                $tags = array();
            }
        }

        foreach ($tasks as &$task) {
            $tid = (int) $task['id'];
            $task['tags'] = isset($tags[$tid]) ? $tags[$tid] : array();
            $task['is_draggable'] = false;
            // Show project name in title area via category-like hint
            if (!empty($task['project_name'])) {
                $task['project_name'] = $task['project_name'];
            }
        }
        unset($task);

        $swimlanes = $this->buildSwimlanesLikeCore($tasks);

        // Synthetic project so core board templates can render
        $project = array(
            'id' => 0,
            'name' => t('My Board'),
            'description' => t('All tasks you are involved in across projects'),
            'is_active' => 1,
            'is_public' => 0,
            'is_private' => 0,
            'per_swimlane_task_limits' => 0,
            'task_limit' => 0,
            'default_swimlane' => t('Default swimlane'),
            'show_default_swimlane' => 1,
        );

        $this->response->html($this->helper->layout->app('ManualProgress:my_board/board', array(
            'title' => t('My Board'),
            'project' => $project,
            'swimlanes' => $swimlanes,
            'board_private_refresh_interval' => 0,
            'board_highlight_period' => (int) $this->configModel->get('board_highlight_period', 0),
            'not_editable' => true,
        )));
    }

    /**
     * Build the same structure BoardSwimlaneFormatter produces, grouping by column title.
     */
    protected function buildSwimlanesLikeCore(array $tasks)
    {
        // Preferred column order (case-insensitive match on column title)
        $order = array('BACKLOG', 'READY', 'WORKINGLIST', 'WORKING', 'HOLD', 'DONE', 'COMPLETED', 'تمام');
        $buckets = array();

        foreach ($tasks as $task) {
            $title = isset($task['column_name']) ? trim($task['column_name']) : '';
            if ($title === '' && isset($task['column_title'])) {
                $title = trim($task['column_title']);
            }
            if ($title === '') {
                $title = 'Other';
            }
            $key = mb_strtoupper($title, 'UTF-8');
            // normalize workinglist variants
            if (strpos($key, 'WORKING') !== false) {
                $key = 'WORKINGLIST';
                $title = 'WORKINGLIST';
            }
            if (!isset($buckets[$key])) {
                $buckets[$key] = array(
                    'title' => $title,
                    'tasks' => array(),
                );
            }
            $buckets[$key]['tasks'][] = $task;
        }

        // Sort keys by preferred order then alpha
        uksort($buckets, function ($a, $b) use ($order) {
            $ia = array_search($a, $order, true);
            $ib = array_search($b, $order, true);
            if ($ia === false) {
                $ia = 1000;
            }
            if ($ib === false) {
                $ib = 1000;
            }
            if ($ia === $ib) {
                return strcmp($a, $b);
            }
            return $ia - $ib;
        });

        $columns = array();
        $colId = 1;
        $totalTasks = 0;
        $tasks_stats_by_column_across_swimlanes = array();

        foreach ($buckets as $key => $bucket) {
            $nb = count($bucket['tasks']);
            $totalTasks += $nb;
            $columns[] = array(
                'id' => $colId,
                'title' => $bucket['title'],
                'position' => $colId,
                'task_limit' => 0,
                'description' => '',
                'hide_in_dashboard' => 0,
                'tasks' => $bucket['tasks'],
                'nb_tasks' => $nb,
                'score' => 0,
                'nb_score' => 0,
                'column_nb_open_tasks' => $nb,
                'column_nb_tasks' => $nb,
                'nb_unfiltered_tasks' => $nb,
                'nb_visible_tasks_across_swimlane' => $nb,
                'nb_unfiltered_tasks_across_swimlane' => $nb,
                'cumulative_score_across_swimlane' => 0,
            );
            $tasks_stats_by_column_across_swimlanes[$colId] = array(
                'nb_visible_tasks_across_swimlane' => $nb,
                'nb_unfiltered_tasks_across_swimlane' => $nb,
                'cumulative_score_across_swimlane' => 0,
            );
            $colId++;
        }

        // Always show standard empty columns if no tasks, so board shape remains familiar
        if (empty($columns)) {
            foreach (array('BACKLOG', 'READY', 'WORKINGLIST', 'HOLD', 'DONE') as $i => $title) {
                $columns[] = array(
                    'id' => $i + 1,
                    'title' => $title,
                    'position' => $i + 1,
                    'task_limit' => 0,
                    'description' => '',
                    'hide_in_dashboard' => 0,
                    'tasks' => array(),
                    'nb_tasks' => 0,
                    'score' => 0,
                    'nb_score' => 0,
                    'column_nb_open_tasks' => 0,
                    'column_nb_tasks' => 0,
                    'nb_unfiltered_tasks' => 0,
                    'nb_visible_tasks_across_swimlane' => 0,
                    'nb_unfiltered_tasks_across_swimlane' => 0,
                    'cumulative_score_across_swimlane' => 0,
                );
            }
        }

        $nb_columns = count($columns);
        $swimlane = array(
            'id' => 1,
            'name' => t('All projects'),
            'position' => 1,
            'is_active' => 1,
            'nb_swimlanes' => 1,
            'nb_columns' => $nb_columns,
            'nb_tasks' => $totalTasks,
            'columns' => $columns,
        );

        return array($swimlane);
    }

    protected function collectInvolvedTaskIds($userId)
    {
        $userId = (int) $userId;
        $ids = array();

        try {
            $rows = $this->db->table(TaskModel::TABLE)
                ->columns('id')
                ->beginOr()
                ->eq('owner_id', $userId)
                ->eq('creator_id', $userId)
                ->closeOr()
                ->findAll();
            foreach ($rows as $r) {
                $ids[(int) $r['id']] = true;
            }
        } catch (\Exception $e) {
        }

        try {
            $rows = $this->db->table('plugin_task_forward_chain')
                ->columns('task_id')
                ->beginOr()
                ->eq('from_user_id', $userId)
                ->eq('to_user_id', $userId)
                ->closeOr()
                ->findAll();
            foreach ($rows as $r) {
                $ids[(int) $r['task_id']] = true;
            }
        } catch (\Exception $e) {
        }

        try {
            $rows = $this->db->table('plugin_task_participants')
                ->columns('task_id')
                ->eq('user_id', $userId)
                ->findAll();
            foreach ($rows as $r) {
                $ids[(int) $r['task_id']] = true;
            }
        } catch (\Exception $e) {
        }

        return array_keys($ids);
    }
}
