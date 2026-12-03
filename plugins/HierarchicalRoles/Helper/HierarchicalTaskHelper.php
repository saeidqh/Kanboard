<?php

namespace Kanboard\Plugin\HierarchicalRoles\Helper;

use Kanboard\Helper\TaskHelper;

/**
 * Replaces core Assignee dropdown with Role + Project / Assignee cascade.
 * Core assignee field is never rendered.
 */
class HierarchicalTaskHelper extends TaskHelper
{
    /**
     * @param array $users      Core list – used only as fallback
     * @param array $values
     * @param array $errors
     * @param array $attributes
     * @return string
     */
    public function renderAssigneeField(array $users, array $values, array $errors = array(), array $attributes = array())
    {
        if (isset($values['project_id']) && ! $this->helper->projectRole->canChangeAssignee($values)) {
            return '';
        }

        $projectId = isset($values['project_id']) ? (int) $values['project_id'] : 0;
        $userId = (int) $this->userSession->getId();

        $roleTargets = array();
        try {
            // Do NOT use isset() on Kanboard magic helpers – it returns false even when registered
            $h = new HierarchicalRoleHelper($this->container);
            $roleTargets = $h->getAssignableRoleTargets($userId, $projectId ?: null);
            if (empty($roleTargets) && $projectId) {
                $roleTargets = $h->getAssignableRoleTargets($userId, null);
            }
        } catch (\Exception $e) {
            if (function_exists('error_log')) {
                error_log('HierarchicalTaskHelper: ' . $e->getMessage());
            }
            $roleTargets = array();
        }

        // True fallback only if we still have nothing AND user has no org role structure
        // Still show the role UI (empty option message) rather than core free-form assignee
        // unless helper completely failed and we prefer core for usability for admins without tree

        $selectedRoleKey = '';
        $selectedUserId = isset($values['owner_id']) ? (int) $values['owner_id'] : 0;
        if (!empty($values['owner_role_id'])) {
            $rid = (int) $values['owner_role_id'];
            foreach ($roleTargets as $k => $t) {
                if ((int) $t['role_id'] === $rid) {
                    $selectedRoleKey = $k;
                    break;
                }
            }
        }

        $usersUrl = $this->helper->url->href(
            'HierarchicalRoleController',
            'usersInRole',
            array('plugin' => 'HierarchicalRoles')
        );

        $html = '<div class="hr-task-role-assignee">';
        $html .= '<div class="hr-role-user-row">';

        // Role + Project
        $html .= '<div class="form-group hr-field">';
        $html .= '<label for="hr-task-role-select">' . t('Role + Project') . '</label>';
        $html .= '<select id="hr-task-role-select" class="hr-role-select"';
        $html .= ' data-user-select="form-owner_id"';
        $html .= ' data-users-url="' . htmlspecialchars($usersUrl, ENT_QUOTES, 'UTF-8') . '">';
        $html .= '<option value="">— ' . t('Select role') . ' —</option>';

        if (empty($roleTargets)) {
            $html .= '<option value="" disabled>' . t('No assignable roles – check org structure') . '</option>';
        } else {
            foreach ($roleTargets as $key => $t) {
                $sel = ($selectedRoleKey === $key) ? ' selected' : '';
                $vacant = !empty($t['is_vacant']) ? '1' : '0';
                $html .= '<option value="' . htmlspecialchars($key, ENT_QUOTES, 'UTF-8') . '"';
                $html .= ' data-role-id="' . (int) $t['role_id'] . '"';
                $html .= ' data-project-id="' . (int) $t['project_id'] . '"';
                $html .= ' data-vacant="' . $vacant . '"' . $sel . '>';
                $html .= htmlspecialchars($t['label'], ENT_QUOTES, 'UTF-8');
                $html .= '</option>';
            }
        }

        $html .= '</select>';
        $roleIdVal = !empty($values['owner_role_id']) ? (int) $values['owner_role_id'] : '';
        $html .= '<input type="hidden" name="owner_role_id" id="hr-owner-role-id" value="' . $roleIdVal . '">';
        $html .= '</div>';

        // Assignee
        $html .= '<div class="form-group hr-field">';
        $html .= '<label for="form-owner_id">' . t('Assignee') . '</label>';
        $html .= '<select name="owner_id" id="form-owner_id" class="hr-user-select">';
        $html .= '<option value="0">' . ($selectedRoleKey ? '—' : t('Select a role first')) . '</option>';

        if ($selectedRoleKey && !empty($roleTargets[$selectedRoleKey]['users'])) {
            foreach ($roleTargets[$selectedRoleKey]['users'] as $uid => $uname) {
                $sel = ((int) $uid === $selectedUserId) ? ' selected' : '';
                $html .= '<option value="' . (int) $uid . '"' . $sel . '>';
                $html .= htmlspecialchars($uname, ENT_QUOTES, 'UTF-8');
                $html .= '</option>';
            }
        }

        $html .= '</select>';
        $html .= '<p class="hr-vacant-hint" id="hr-vacant-hint" style="display:none;">';
        $html .= t('This role is vacant – task will be assigned to the role itself');
        $html .= '</p>';
        $html .= '</div>';

        $html .= '</div></div>';

        $html .= '<style>
.hr-task-role-assignee{margin:0 0 8px}
.hr-task-role-assignee .hr-role-user-row{display:flex;gap:12px;flex-wrap:wrap}
.hr-task-role-assignee .hr-field{flex:1 1 180px;min-width:160px;margin:0}
.hr-task-role-assignee label{display:block;font-weight:600;margin-bottom:4px;font-size:13px}
.hr-task-role-assignee select{width:100%;box-sizing:border-box;padding:7px 10px;border:1px solid #cfd8dc;border-radius:6px;font-size:13px}
.hr-vacant-hint{color:#e65100;font-size:12px;margin-top:4px}
</style>';

        return $html;
    }

    /**
     * Priority labels: Low / Medium / High / Emergency (instead of raw 0..n)
     */
    public function renderPriorityField(array $project, array $values)
    {
        $options = array(
            1 => t('Low'),
            2 => t('Medium'),
            3 => t('High'),
            4 => t('Emergency'),
        );
        if (!isset($values['priority'])) {
            $values['priority'] = isset($project['priority_default']) ? $project['priority_default'] : 2;
        }
        // clamp unknown values into list
        $p = (int) $values['priority'];
        if (!isset($options[$p])) {
            if ($p <= 0) {
                $values['priority'] = 1;
            } elseif ($p > 4) {
                $values['priority'] = 4;
            }
        }

        $html = $this->helper->form->label(t('Priority'), 'priority');
        $html .= $this->helper->form->select('priority', $options, $values, array(), array('tabindex="9"'));
        return $html;
    }

}
