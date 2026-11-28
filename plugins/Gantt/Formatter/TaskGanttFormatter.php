<?php

namespace Kanboard\Plugin\Gantt\Formatter;

use Kanboard\Formatter\BaseFormatter;
use Kanboard\Core\Filter\FormatterInterface;

/**
 * Task Gantt Formatter
 *
 * Progress from task metadata "accept_progress".
 * Empty / missing → 0%. Bar color forced to green.
 */
class TaskGanttFormatter extends BaseFormatter implements FormatterInterface
{
    private $columns = array();
    private $acceptProgressMap = array();

    public function format()
    {
        $tasks = $this->query->findAll();
        $this->acceptProgressMap = $this->loadAcceptProgress(array_column($tasks, 'id'));

        $bars = array();
        foreach ($tasks as $task) {
            $bars[] = $this->formatTask($task);
        }
        return $bars;
    }

    private function loadAcceptProgress(array $taskIds)
    {
        $map = array();
        if (empty($taskIds)) {
            return $map;
        }

        $rows = $this->db->table('task_has_metadata')
            ->in('task_id', $taskIds)
            ->eq('name', 'accept_progress')
            ->findAll();

        foreach ($rows as $row) {
            $map[(int) $row['task_id']] = $row['value'];
        }
        return $map;
    }

    private function formatTask(array $task)
    {
        if (! isset($this->columns[$task['project_id']])) {
            $this->columns[$task['project_id']] = $this->columnModel->getList($task['project_id']);
        }

        $start = $task['date_started'] ?: time();
        $end = $task['date_due'] ?: $start;

        $raw = isset($this->acceptProgressMap[(int) $task['id']])
            ? $this->acceptProgressMap[(int) $task['id']]
            : null;

        if ($raw === null || $raw === '') {
            $progressValue = 0;
        } else {
            $progressValue = max(0, min(100, (int) $raw));
        }
        $progress = $progressValue . '%';

        $greenColor = array(
            'background' => '#c8e6c9',
            'border'     => '#2e7d32',
        );

        return array(
            'type' => 'task',
            'id' => $task['id'],
            'title' => $task['title'],
            'start' => array(
                (int) date('Y', $start),
                (int) date('n', $start),
                (int) date('j', $start),
            ),
            'end' => array(
                (int) date('Y', $end),
                (int) date('n', $end),
                (int) date('j', $end),
            ),
            'column_title' => $task['column_name'],
            'assignee' => $task['assignee_name'] ?: $task['assignee_username'],
            'progress' => $progress,
            'link' => $this->helper->url->href('TaskViewController', 'show', array(
                'project_id' => $task['project_id'],
                'task_id' => $task['id'],
            )),
            'color' => $greenColor,
            'not_defined' => empty($task['date_due']) || empty($task['date_started']),
            'date_started_not_defined' => empty($task['date_started']),
            'date_due_not_defined' => empty($task['date_due']),
        );
    }
}
