<?php

namespace Kanboard\Plugin\AccessGuard\Helper;

use Kanboard\Helper\SubtaskHelper;
use Kanboard\Model\SubtaskModel;

/**
 * Subtask title is content, not a permission-controlled action.
 * Preserve core fragment/CSRF behavior for permitted status controls.
 */
class GuardedSubtaskHelper extends SubtaskHelper
{
    public function renderToggleStatus(array $task, array $subtask, $fragment = '', $userId = 0)
    {
        $projectId = (int) $task['project_id'];
        $status = (int) $subtask['status'];
        $iconClass = $status === SubtaskModel::STATUS_TODO ? 'fa-square-o' :
            ($status === SubtaskModel::STATUS_INPROGRESS ? 'fa-gears' : 'fa-check-square-o');
        $tooltip = $this->getSubtaskTooltip($subtask);
        $icon = '<i class="fa '.$iconClass.' fa-fw" aria-hidden="true"></i>';
        $title = '<span class="accessguard-subtask-title-text">'.$this->helper->text->e($subtask['title']).'</span>';

        // Expert status editing was intentionally hidden in the old guard.
        // Keep it read-only, but render its status icon and title as normal text.
        $isExpert = ! $this->userSession->isAdmin()
            && strcasecmp((string) $this->helper->projectRole->getProjectUserRole($projectId), 'Expert') === 0;

        $restricted = $status === SubtaskModel::STATUS_TODO && $this->hasSubtaskInProgress();
        $controller = $restricted ? 'SubtaskRestrictionController' : 'SubtaskStatusController';
        $action = $restricted ? 'show' : 'change';

        if (! $isExpert
            && $this->helper->user->hasProjectAccess('SubtaskController', 'edit', $projectId)
            && $this->helper->user->hasProjectAccess($controller, $action, $projectId)
            && (! $restricted || $this->helper->user->hasProjectAccess('SubtaskRestrictionController', 'save', $projectId))) {
            $params = array(
                'project_id' => $projectId,
                'task_id' => $subtask['task_id'],
                'subtask_id' => $subtask['id'],
                'user_id' => $userId,
                'fragment' => $fragment,
                'csrf_token' => $this->token->getReusableCSRFToken(),
            );
            $icon = $this->helper->url->link($icon, $controller, $action, $params, false,
                $restricted ? 'js-modal-confirm' : 'js-subtask-toggle-status', $tooltip);
        } else {
            $icon = '<span title="'.$this->helper->text->e($tooltip).'">'.$icon.'</span>';
        }

        // The AJAX handler replaces the surrounding .subtask-title span.
        return '<span class="subtask-title">'.$icon.' '.$title.'</span>';
    }
}
