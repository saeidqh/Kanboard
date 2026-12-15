<?php

namespace Kanboard\Plugin\Gantt\Controller;

use Kanboard\Controller\BaseController;
use Kanboard\Filter\TaskProjectFilter;
use Kanboard\Model\TaskModel;

/**
 * Tasks Gantt Controller
 *
 * @package  Kanboard\Controller
 * @author   Frederic Guillot
 * @property \Kanboard\Plugin\Gantt\Formatter\TaskGanttFormatter $taskGanttFormatter
 */
class TaskGanttController extends BaseController
{
    /**
     * Show Gantt chart for one project
     */
    public function show()
    {
        $project = $this->getProject();
        $search = $this->helper->projectHeader->getSearchQuery($project);
        $sorting = $this->request->getStringParam('sorting', '');

        $filter = $this->taskLexer
            ->build($search)
            ->withFilter(new TaskProjectFilter($project['id']));

        $visibleUserIds = $this->getGanttVisibleUserIds($project['id']);

        if (is_array($visibleUserIds)) {
            // اگر کسی visible نبود، شرط غیرممکن بگذاریم تا همه تسک‌ها نمایش داده نشوند
            $ownerIds = ! empty($visibleUserIds) ? $visibleUserIds : array(-1);
            $filter->getQuery()->in(TaskModel::TABLE.'.owner_id', $ownerIds);
        }

        if ($sorting === '') {
            $sorting = $this->configModel->get('gantt_task_sort', 'board');
        }

        if ($sorting === 'date') {
            $filter->getQuery()
                ->asc(TaskModel::TABLE.'.date_started')
                ->asc(TaskModel::TABLE.'.date_creation');
        } else {
            $filter->getQuery()
                ->asc('column_position')
                ->asc(TaskModel::TABLE.'.position');
        }

        $this->response->html($this->helper->layout->app('Gantt:task_gantt/show', array(
            'project' => $project,
            'title' => $project['name'],
            'description' => $this->helper->projectHeader->getDescription($project),
            'sorting' => $sorting,
            'tasks' => $filter->format($this->taskGanttFormatter),
        )));
    }

    /**
     * Save new task start date and due date
     */
    public function save()
    {
        $project = $this->getProject();
        $changes = $this->request->getJson();

        $taskId = isset($changes['id']) ? (int) $changes['id'] : 0;
        $task = $taskId > 0 ? $this->taskFinderModel->getById($taskId) : null;

        if (! $task || (int) $task['project_id'] !== (int) $project['id']) {
            $this->response->json(array('message' => 'Task not found'), 404);
            return;
        }

        if (! $this->canAccessGanttTask($task)) {
            $this->response->json(array('message' => 'Forbidden'), 403);
            return;
        }

        $values = array();

        if (! empty($changes['start'])) {
            $values['date_started'] = strtotime($changes['start']);
        }

        if (! empty($changes['end'])) {
            $values['date_due'] = strtotime($changes['end']);
        }

        if (! empty($values)) {
            $values['id'] = $taskId;

            $result = $this->taskModificationModel->update($values);

            if (! $result) {
                $this->response->json(array('message' => 'Unable to save task'), 400);
            } else {
                $this->response->json(array('message' => 'OK'), 201);
            }
        } else {
            $this->response->json(array('message' => 'Ignored'), 200);
        }
    }

    /**
     * Return visible user IDs for Gantt.
     *
     * null = full access, usually admin or virtual role
     * array = self + users under descendant roles
     */
    private function getGanttVisibleUserIds($projectId)
    {
        try {
            $helper = $this->helper->hierarchicalRoleHelper;
            return $helper->getAnalyticsVisibleUserIds($projectId);
        } catch (\Throwable $e) {
            // Fail-closed:
            // اگر helper سلسله‌مراتب در دسترس نبود، فقط تسک‌های خود کاربر نمایش داده شود
            return array((int) $this->userSession->getId());
        }
    }

    /**
     * Check whether the current user may view or update this task in Gantt
     */
    private function canAccessGanttTask(array $task)
    {
        $visibleUserIds = $this->getGanttVisibleUserIds($task['project_id']);

        if ($visibleUserIds === null) {
            return true;
        }

        $visibleUserIds = array_map('intval', $visibleUserIds);
        $ownerId = isset($task['owner_id']) ? (int) $task['owner_id'] : 0;

        return in_array($ownerId, $visibleUserIds, true);
    }
}