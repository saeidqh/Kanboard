<?php

namespace Kanboard\Plugin\BoardTaskSort\Formatter;

use Kanboard\Formatter\BoardFormatter;
use Kanboard\Model\SwimlaneModel;
use Kanboard\Model\TaskModel;

/**
 * Board cards ordered by:
 *   1) date_creation DESC (newest tasks first)
 *   2) priority DESC      (Critical → High → Medium → Low)
 *
 * Within the same creation second + priority, original position is kept as tie-breaker.
 */
class SortedBoardFormatter extends BoardFormatter
{
    public function format()
    {
        $project = $this->projectModel->getById($this->projectId);
        $swimlanes = $this->swimlaneModel->getAllByStatus($this->projectId, SwimlaneModel::ACTIVE);
        $columns = $this->columnModel->getAllWithOpenedTaskCount($this->projectId);
        $task_count_by_swimlanes_and_columns = array();

        if (!empty($project['per_swimlane_task_limits'])) {
            foreach ($this->taskModel->getOpenTaskCountBySwimlaneAndColumn($this->projectId) as $task_count) {
                $task_count_by_swimlanes_and_columns[$task_count['swimlane_id']][$task_count['column_id']] = $task_count['nb_open_tasks'];
            }
        }

        if (empty($swimlanes) || empty($columns)) {
            return array();
        }

        $this->hook->reference('formatter:board:query', $this->query);

        // Fetch without relying solely on position
        $tasks = $this->query
            ->eq(TaskModel::TABLE . '.project_id', $this->projectId)
            ->findAll();

        $tasks = $this->sortTasks($tasks);

        $task_ids = array_column($tasks, 'id');
        $tags = $this->taskTagModel->getTagsByTaskIds($task_ids);

        return $this->boardSwimlaneFormatter
            ->withSwimlanes($swimlanes)
            ->withColumns($columns)
            ->withTasks($tasks)
            ->withTags($tags)
            ->withTaskCountBySwimlaneAndColumn($task_count_by_swimlanes_and_columns)
            ->format();
    }

    /**
     * @param array $tasks
     * @return array
     */
    protected function sortTasks(array $tasks)
    {
        usort($tasks, function ($a, $b) {
            $da = isset($a['date_creation']) ? (int) $a['date_creation'] : 0;
            $db = isset($b['date_creation']) ? (int) $b['date_creation'] : 0;
            if ($da !== $db) {
                return $db - $da; // newest first
            }

            $pa = isset($a['priority']) ? (int) $a['priority'] : 0;
            $pb = isset($b['priority']) ? (int) $b['priority'] : 0;
            if ($pa !== $pb) {
                return $pb - $pa; // higher priority first (4 Critical … 1 Low)
            }

            $posa = isset($a['position']) ? (int) $a['position'] : 0;
            $posb = isset($b['position']) ? (int) $b['position'] : 0;
            if ($posa !== $posb) {
                return $posa - $posb;
            }

            return ((int) $a['id']) - ((int) $b['id']);
        });

        return $tasks;
    }
}
