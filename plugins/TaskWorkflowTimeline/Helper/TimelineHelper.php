<?php

namespace Kanboard\Plugin\TaskWorkflowTimeline\Helper;

use Kanboard\Core\Base;
use Kanboard\Plugin\TaskWorkflowTimeline\Model\TimelineBuilder;

class TimelineHelper extends Base
{
    public function getTimeline(array $task)
    {
        // Reuse the already-authorized task detail. Never show the internal
        // transfer history to visitors of the public token-based task page.
        if (empty($task['id']) || !$this->userSession->isLogged()
            || strtolower($this->router->getAction()) === 'readonly') {
            return null;
        }

        $taskId = (int) $task['id'];
        $transfers = array();
        $creation = null;
        $earlyActivities = array();
        $transferAvailable = true;
        $activityAvailable = true;

        try {
            $transfers = $this->db->table('plugin_transfer_log')
                ->eq('entity_type', 'task')->eq('entity_id', $taskId)
                ->in('action', array('assign', 'forward', 'return'))
                ->asc('id')->findAll();
        } catch (\Throwable $e) {
            $transferAvailable = false;
            $this->logger->error('TaskWorkflowTimeline: transfer history unavailable for task #' . $taskId);
        }

        try {
            $creation = $this->db->table('project_activities')->eq('task_id', $taskId)
                ->eq('event_name', 'task.create')->asc('id')->findOne();

            // Only assignment-related activity BEFORE the first transfer is
            // considered, so the native owner update from Forward/Return is
            // not counted twice. Task creation is queried separately.
            if ($transferAvailable) {
                $query = $this->db->table('project_activities')->columns('id', 'date_creation', 'event_name', 'creator_id', 'data')->eq('task_id', $taskId)
                    ->in('event_name', array('task.assignee_change', 'task.update'));
                if (!empty($transfers)) {
                    $query->lt('date_creation', (int) $transfers[0]['created_at']);
                }
                $earlyActivities = $query->asc('date_creation')->asc('id')->findAll();
            }
        } catch (\Throwable $e) {
            $activityAvailable = false;
            $this->logger->error('TaskWorkflowTimeline: creation/assignment activity unavailable for task #' . $taskId);
        }

        $timeline = TimelineBuilder::build($task, $creation, $earlyActivities, $transfers, $transferAvailable, $activityAvailable);
        $ids = array((int) $task['creator_id'], (int) $task['owner_id']);
        $roleIds = array();
        if ($timeline['current']['user'] === 0 && $timeline['current']['role'] > 0) {
            $roleIds[] = $timeline['current']['role'];
        }
        foreach ($timeline['events'] as $event) {
            $ids[] = $event['from'];
            $ids[] = $event['to'];
            $ids[] = $event['actor'];
            $ids[] = $event['undone_by'];
            if ($event['to'] === 0 && $event['role'] > 0) {
                $roleIds[] = $event['role'];
            }
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        $roleIds = array_values(array_unique(array_filter($roleIds)));
        $names = array();
        $roles = array();
        try {
            if (!empty($ids)) {
                foreach ($this->db->table('users')->columns('id', 'name', 'username')->in('id', $ids)->findAll() as $user) {
                    $names[(int) $user['id']] = !empty($user['name']) ? $user['name'] : $user['username'];
                }
            }
            if (!empty($roleIds)) {
                foreach ($this->db->table('plugin_hierarchical_roles')->columns('id', 'title')->in('id', $roleIds)->findAll() as $role) {
                    $roles[(int) $role['id']] = $role['title'];
                }
            }
        } catch (\Throwable $e) {
            // Deleted/missing names remain explicit #ID labels, not guesses.
            $this->logger->error('TaskWorkflowTimeline: some display names unavailable for task #' . $taskId);
        }

        // The authorized task detail already contains these two names.
        if (!empty($task['creator_id']) && !isset($names[(int) $task['creator_id']])) {
            $names[(int) $task['creator_id']] = !empty($task['creator_name']) ? $task['creator_name']
                : (!empty($task['creator_username']) ? $task['creator_username'] : '#' . (int) $task['creator_id']);
        }
        if (!empty($task['owner_id']) && !isset($names[(int) $task['owner_id']])) {
            $names[(int) $task['owner_id']] = !empty($task['assignee_name']) ? $task['assignee_name']
                : (!empty($task['assignee_username']) ? $task['assignee_username'] : '#' . (int) $task['owner_id']);
        }
        $timeline['names'] = $names;
        $timeline['roles'] = $roles;
        return $timeline;
    }
}
