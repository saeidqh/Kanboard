<?php

namespace Kanboard\Plugin\HierarchicalRoles\Helper;

use Kanboard\Helper\ProjectRoleHelper;

/**
 * Extends core project role checks.
 * Task content edit: only creator OR is_virtual=1 (or admin).
 */
class HierarchicalProjectRoleHelper extends ProjectRoleHelper
{
    /**
     * @param array $task
     * @return bool
     */
    public function canUpdateTask(array $task)
    {
        if (! parent::canUpdateTask($task)) {
            return false;
        }

        try {
            $h = new HierarchicalRoleHelper($this->container);
            return $h->canEditTaskContent($task);
        } catch (\Exception $e) {
            return parent::canUpdateTask($task);
        }
    }
}
