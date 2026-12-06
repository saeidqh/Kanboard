<?php

namespace Kanboard\Plugin\HierarchicalRoles\Model;

use Kanboard\Model\TaskStatusModel;
use Kanboard\Plugin\HierarchicalRoles\Helper\HierarchicalRoleHelper;

/**
 * Close task only for: creator_id, app-admin, or is_virtual=1.
 * Action permissions do NOT grant close.
 */
class RestrictedTaskStatusModel extends TaskStatusModel
{
    protected function assertCanClose($task_id)
    {
        $task = $this->taskFinderModel->getById($task_id);
        if (!$task) {
            return false;
        }
        try {
            $helper = new HierarchicalRoleHelper($this->container);
            return $helper->canCloseTaskContent($task);
        } catch (\Throwable $e) {
            return $this->userSession->isAdmin();
        }
    }

    public function close($task_id)
    {
        if (!$this->assertCanClose($task_id)) {
            return false;
        }
        return parent::close($task_id);
    }

    public function closeAll($project_id, array $column_ids = array())
    {
        // bulk close also restricted item-by-item via close() if parent loops;
        // if parent does bulk SQL, block non-admin entirely
        if ($this->userSession->isAdmin()) {
            return parent::closeAll($project_id, $column_ids);
        }
        return false;
    }
}
