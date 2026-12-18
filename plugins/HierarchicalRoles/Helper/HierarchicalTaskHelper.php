<?php

namespace Kanboard\Plugin\HierarchicalRoles\Helper;

use Kanboard\Helper\TaskHelper;

/**
 * Replaces core Assignee dropdown with Person → Role cascade.
 * Core assignee field is never rendered.
 */
class HierarchicalTaskHelper extends TaskHelper
{
    public function renderAssigneeField(array $users, array $values, array $errors = array(), array $attributes = array())
    {
        // Read the saved pair only in the single-task Edit form.
        $currentAssignment = $this->getEditAssignment($values);
        if (isset($values['project_id']) && ! $this->helper->projectRole->canChangeAssignee($values)) {
            if ($currentAssignment === null) {
                return '';
            }
            // An editor without reassignment permission can see the current
            // owner; the fields are disabled and never submitted.
            return '<label for="form-owner_id">' . t('Assignee') . '</label>'
                . '<select id="form-owner_id" disabled><option selected>'
                . htmlspecialchars($currentAssignment['person_label'], ENT_QUOTES, 'UTF-8')
                . '</option></select>'
                . '<label for="hr-task-role-select">' . t('Role + Project') . '</label>'
                . '<select id="hr-task-role-select" disabled><option selected>'
                . htmlspecialchars($currentAssignment['target']['label'], ENT_QUOTES, 'UTF-8')
                . '</option></select>';
        }

        $userId = (int) $this->userSession->getId();
        $h = new HierarchicalRoleHelper($this->container);
        $ctx = $h->getActiveContext();
        $actingKey = null;
        if (!empty($ctx['mode']) && $ctx['mode'] === 'role' && !empty($ctx['project_id']) && !empty($ctx['role_id'])) {
            $actingKey = (int) $ctx['project_id'] . ':' . (int) $ctx['role_id'];
        }

        $roleTargets = array();
        try {
            $actingOptions = $h->getActingRoleOptions($userId);
            if ($actingKey) {
                $roleTargets = $h->getAssignableRoleTargetsForContext($userId, $actingKey);
            } elseif (count($actingOptions) === 1) {
                $onlyKey = array_keys($actingOptions)[0];
                $actingKey = $onlyKey;
                $roleTargets = $h->getAssignableRoleTargetsForContext($userId, $onlyKey);
            } else {
                $roleTargets = array();
            }
        } catch (\Exception $e) {
            $roleTargets = array();
        }

        // The saved assignment is not necessarily in the user's assignable
        // subtree (for example, after a forward or an organizational change).
        // Only the single-task Edit form receives this display-only fallback.
        $selectedUserId = isset($values['owner_id']) ? (int) $values['owner_id'] : 0;
        $selectedPersonValue = (string) $selectedUserId;
        $selectedRoleKey = '';
        if (!empty($values['owner_role_id'])) {
            $rid = (int) $values['owner_role_id'];
            foreach ($roleTargets as $k => $t) {
                if ((int) $t['role_id'] === $rid) {
                    $selectedRoleKey = $k;
                    break;
                }
            }
        }

        if ($currentAssignment !== null) {
            $selectedPersonValue = $currentAssignment['person_value'];
            $selectedRoleKey = $currentAssignment['target']['key'];
        }

        $assignableUrl = $this->helper->url->href('HierarchicalRoleController', 'assignableTargets', array('plugin' => 'HierarchicalRoles'));
        $actingOptions = $h->getActingRoleOptions($userId);
        $needActing = true;

        $html = '<div class="hr-task-role-assignee">';

        // Create-as-role when multiple posts
        if ($needActing && count($actingOptions) === 1) {
            $onlyKey = (string) array_keys($actingOptions)[0];
            $html .= '<input type="hidden" name="hr_acting_as" id="hr-acting-as" value="'
                . htmlspecialchars($onlyKey, ENT_QUOTES, 'UTF-8')
                . '" data-assignable-url="' . htmlspecialchars($assignableUrl, ENT_QUOTES, 'UTF-8') . '">';
        } elseif ($needActing && count($actingOptions) > 1) {
            $html .= '<div class="hr-acting-as-box">';
            $html .= '<label for="hr-acting-as">' . t('Create as role') . ($currentAssignment === null ? ' *' : '') . '</label>';
            $html .= '<select id="hr-acting-as" name="hr_acting_as"' . ($currentAssignment === null ? ' required' : '') . ' class="hr-acting-as"';
            $html .= ' data-assignable-url="' . htmlspecialchars($assignableUrl, ENT_QUOTES, 'UTF-8') . '">';
            $html .= '<option value="">— ' . t('Select your role') . ' —</option>';
            foreach ($actingOptions as $ak => $alabel) {
                $sel = ($actingKey && (string) $ak === (string) $actingKey) ? ' selected' : '';
                $html .= '<option value="' . htmlspecialchars((string) $ak, ENT_QUOTES, 'UTF-8') . '"' . $sel . '>';
                $html .= htmlspecialchars($alabel, ENT_QUOTES, 'UTF-8');
                $html .= '</option>';
            }
            $html .= '</select></div>';
            // On Edit an already selected acting context may still offer its
            // normal targets; it is not required to keep the saved assignment.
            if ($currentAssignment === null || !$actingKey) {
                $roleTargets = array();
            }
        }

        $targetsJson = $this->targetsToJson($roleTargets);

        $html .= '<div class="hr-role-user-row" data-hr-person-first="task" data-hr-targets="'
            . htmlspecialchars($targetsJson, ENT_QUOTES, 'UTF-8') . '"';
        if ($currentAssignment !== null) {
            $html .= ' data-hr-current-assignment="' . htmlspecialchars(json_encode($currentAssignment, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') . '"';
        }
        $html .= '>';

        // 1) Person first
        $html .= '<div class="hr-field">';
        $html .= '<label for="form-owner_id">' . t('Assignee') . '</label>';
        $html .= '<select name="owner_id" id="form-owner_id" class="hr-person-select hr-user-select"';
        $html .= ' data-selected="' . htmlspecialchars($selectedPersonValue, ENT_QUOTES, 'UTF-8') . '"';
        $html .= ' data-placeholder="' . htmlspecialchars(t('Select person'), ENT_QUOTES, 'UTF-8') . '"';
        $html .= ' data-vacant-label="' . htmlspecialchars(t('Vacant roles (no person)'), ENT_QUOTES, 'UTF-8') . '">';
        $html .= '<option value="">— ' . t('Select person') . ' —</option>';
        if ($currentAssignment !== null) {
            $html .= '<option value="' . htmlspecialchars($selectedPersonValue, ENT_QUOTES, 'UTF-8') . '" selected>'
                . htmlspecialchars($currentAssignment['person_label'], ENT_QUOTES, 'UTF-8') . '</option>';
        }
        $html .= '</select>';
        $html .= '</div>';

        // 2) Role second
        $html .= '<div class="hr-field">';
        $html .= '<label for="hr-task-role-select">' . t('Role + Project') . '</label>';
        $html .= '<select id="hr-task-role-select" class="hr-role-select hr-task-role-select"';
        $html .= ' data-selected="' . htmlspecialchars($selectedRoleKey, ENT_QUOTES, 'UTF-8') . '"';
        $html .= ' data-placeholder="' . htmlspecialchars(t('Select role'), ENT_QUOTES, 'UTF-8') . '">';
        $html .= '<option value="">— ' . t('Select person first') . ' —</option>';
        if ($currentAssignment !== null) {
            $target = $currentAssignment['target'];
            $html .= '<option value="' . htmlspecialchars($target['key'], ENT_QUOTES, 'UTF-8') . '" data-role-id="' . ($target['role_id'] ?: '') . '" data-project-id="' . (int) $target['project_id'] . '" data-vacant="' . ($target['is_vacant'] ? '1' : '0') . '" selected>'
                . htmlspecialchars($target['label'], ENT_QUOTES, 'UTF-8') . '</option>';
        }
        $html .= '</select>';
        $roleIdVal = $currentAssignment !== null
            ? ($currentAssignment['target']['role_id'] ?: '')
            : (!empty($values['owner_role_id']) ? (int) $values['owner_role_id'] : '');
        $html .= '<input type="hidden" name="owner_role_id" id="hr-owner-role-id" class="hr-owner-role-id" value="' . $roleIdVal . '">';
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
.hr-acting-as-box{margin-bottom:10px}
</style>';

        return $html;
    }

    /**
     * Read the persisted person/role pair independently of assignable targets.
     * Never add this fallback to the server-side permission/target catalogue.
     */
    protected function getEditAssignment(array $values)
    {
        if (strcasecmp($this->router->getController(), 'TaskModificationController') !== 0
            || !in_array(strtolower($this->router->getAction()), array('edit', 'update'), true)
            || empty($values['id'])) {
            return null;
        }

        $task = $this->taskFinderModel->getDetails((int) $values['id']);
        if (empty($task)) {
            return null;
        }

        $uid = (int) $task['owner_id'];
        $rid = !empty($task['owner_role_id']) ? (int) $task['owner_role_id'] : 0;
        $role = $rid > 0 ? $this->db->table('plugin_hierarchical_roles')->eq('id', $rid)->findOne() : null;
        $projectId = $role ? (int) $role['project_id'] : (int) $task['project_id'];
        $vacant = $uid === 0 && $rid > 0;
        $name = $uid > 0
            ? (!empty($task['assignee_name']) ? $task['assignee_name'] : (!empty($task['assignee_username']) ? $task['assignee_username'] : '#' . $uid))
            : ($vacant ? t('Vacant roles (no person)') : t('Unassigned'));
        $roleLabel = $rid > 0 ? ($role ? $role['title'] : '#' . $rid) : t('No role');

        return array(
            'person_value' => $vacant ? '__vacant__' : (string) $uid,
            'person_label' => $name,
            'target' => array(
                'key' => $rid > 0 ? $projectId . ':' . $rid : '__current_no_role__',
                'label' => $roleLabel,
                'role_id' => $rid,
                'project_id' => $projectId,
                'is_vacant' => $vacant,
                'users' => $vacant ? array() : array(array('id' => $uid, 'name' => $name)),
            ),
        );
    }

    /**
     * Encode role targets for data-hr-targets (person-first JS).
     */
    protected function targetsToJson(array $roleTargets)
    {
        $out = array();
        foreach ($roleTargets as $key => $t) {
            $users = array();
            if (!empty($t['users']) && is_array($t['users'])) {
                foreach ($t['users'] as $uid => $uname) {
                    $users[] = array('id' => (int) $uid, 'name' => $uname);
                }
            }
            $out[] = array(
                'key' => (string) $key,
                'label' => isset($t['label']) ? $t['label'] : '',
                'role_id' => (int) $t['role_id'],
                'project_id' => (int) $t['project_id'],
                'is_vacant' => !empty($t['is_vacant']),
                'users' => $users,
            );
        }
        return json_encode($out, JSON_UNESCAPED_UNICODE);
    }

    public function renderPriorityField(array $project, array $values)
    {
        $options = array(
            1 => t('Low'),
            2 => t('Medium'),
            3 => t('High'),
            4 => t('Critical'),
        );
        if (!isset($values['priority'])) {
            $values['priority'] = isset($project['priority_default']) ? $project['priority_default'] : 2;
        }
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
