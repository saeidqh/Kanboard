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

        $h = new HierarchicalRoleHelper($this->container);
        $ctx = $h->getActiveContext();
        $actingKey = null;
        if (!empty($ctx['mode']) && $ctx['mode'] === 'role' && !empty($ctx['project_id']) && !empty($ctx['role_id'])) {
            $actingKey = (int) $ctx['project_id'] . ':' . (int) $ctx['role_id'];
        }

        $roleTargets = array();
        try {
            // All-context with multiple roles: targets stay empty until "Create as role" is chosen (AJAX)
            $actingOptions = $h->getActingRoleOptions($userId);
            if ($actingKey) {
                $roleTargets = $h->getAssignableRoleTargetsForContext($userId, $actingKey);
            } elseif (count($actingOptions) === 1) {
                $onlyKey = array_keys($actingOptions)[0];
                $actingKey = $onlyKey;
                $roleTargets = $h->getAssignableRoleTargetsForContext($userId, $onlyKey);
            } else {
                // multiple roles + All → empty list; JS fills after selection
                $roleTargets = array();
            }
        } catch (\Exception $e) {
            $roleTargets = array();
        }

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

        $html = '<div class="hr-task-role-assignee" id="hr-task-role-assignee-box">';
        $actingOptions = $h->getActingRoleOptions($userId);
        $activeCtx = $h->getActiveContext();
        $needActing = empty($activeCtx['mode']) || $activeCtx['mode'] !== 'role';
        $assignableUrl = $this->helper->url->href('HierarchicalRoleController', 'assignableTargets', array('plugin' => 'HierarchicalRoles'));

        $roleTargets = array();

        if ($needActing && count($actingOptions) === 1) {
            $onlyKey = (string) array_keys($actingOptions)[0];
            $html .= '<input type="hidden" name="hr_acting_as" id="hr-acting-as" value="'
                . htmlspecialchars($onlyKey, ENT_QUOTES, 'UTF-8')
                . '" data-assignable-url="' . htmlspecialchars($assignableUrl, ENT_QUOTES, 'UTF-8') . '">';
            // single role: server-side load once
            try {
                $roleTargets = $h->getAssignableRoleTargetsForContext($userId, $onlyKey);
            } catch (\Exception $e) {
                $roleTargets = array();
            }
        } elseif ($needActing && count($actingOptions) > 1) {
            $html .= '<div class="hr-acting-as-box">';
            $html .= '<label for="hr-acting-as">' . t('Create as role') . ' *</label>';
            $html .= '<select id="hr-acting-as" name="hr_acting_as" required class="hr-acting-as"';
            $html .= ' data-assignable-url="' . htmlspecialchars($assignableUrl, ENT_QUOTES, 'UTF-8') . '">';
            $html .= '<option value="">— ' . t('Select your role for this task') . ' —</option>';
            foreach ($actingOptions as $ak => $alabel) {
                $html .= '<option value="' . htmlspecialchars((string) $ak, ENT_QUOTES, 'UTF-8') . '">'
                    . htmlspecialchars($alabel, ENT_QUOTES, 'UTF-8') . '</option>';
            }
            $html .= '</select></div>';
            $roleTargets = array(); // CRITICAL: empty until AJAX for selected acting role
        } elseif ($actingKey) {
            try {
                $roleTargets = $h->getAssignableRoleTargetsForContext($userId, $actingKey);
            } catch (\Exception $e) {
                $roleTargets = array();
            }
        }

        $html .= '<div class="hr-role-user-row">';

        // Role + Project
        $html .= '<div class="form-group hr-field">';
        $html .= '<label for="hr-task-role-select">' . t('Role + Project') . '</label>';
        $html .= '<select id="hr-task-role-select" class="hr-role-select"';
        $html .= ' data-user-select="form-owner_id"';
        $html .= ' data-users-url="' . htmlspecialchars($usersUrl, ENT_QUOTES, 'UTF-8') . '">';
        $html .= '<option value="">— ' . t('Select role') . ' —</option>';

        if (!empty($roleTargets)) {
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
