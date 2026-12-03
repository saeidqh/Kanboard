<?php

namespace Kanboard\Plugin\HierarchicalRoles\Helper;

use Kanboard\Core\Base;
use Kanboard\Plugin\HierarchicalRoles\Model\AccessModuleModel;
use Kanboard\Plugin\HierarchicalRoles\Model\HierarchicalRoleModel;
use Kanboard\Plugin\HierarchicalRoles\Model\HierarchicalRoleUserModel;
use Kanboard\Plugin\HierarchicalRoles\Model\RoleAccessModel;

/**
 * UPDATED: is_virtual support + participant-aware visibility helpers.
 * Replace plugins/HierarchicalRoles/Helper/HierarchicalRoleHelper.php with this file.
 */
class HierarchicalRoleHelper extends Base
{
    public function canManageOrgStructure($projectId)
    {
        return $this->canAccessModule($projectId, AccessModuleModel::SLUG_ORG_STRUCTURE);
    }

    public function canAccessModule($projectId, $slug)
    {
        if ($this->userSession->isAdmin()) {
            return true;
        }

        $userId = (int) $this->userSession->getId();
        $projectId = (int) $projectId;

        if ($userId <= 0 || $projectId <= 0 || $slug === '') {
            return false;
        }

        $moduleModel = new AccessModuleModel($this->container);
        $module = $moduleModel->getBySlug($slug);

        if (!$module) {
            return false;
        }

        $roleUserModel = new HierarchicalRoleUserModel($this->container);
        $roleId = $roleUserModel->getRoleIdForUser($projectId, $userId);

        if (!$roleId) {
            return false;
        }

        $roleAccessModel = new RoleAccessModel($this->container);
        return $roleAccessModel->hasAccess($roleId, (int) $module['id'], $projectId);
    }

    public function seesFullProjectAnalytics($projectId)
    {
        return $this->userSession->isAdmin();
    }

    public function getAnalyticsVisibleUserIds($projectId)
    {
        if ($this->seesFullProjectAnalytics($projectId)) {
            return null;
        }
        $userId = (int) $this->userSession->getId();
        return $userId > 0 ? array($userId) : array();
    }

    public function filterTasksByAnalyticsScope($projectId, array $tasks)
    {
        $visibleIds = $this->getAnalyticsVisibleUserIds($projectId);

        if ($visibleIds === null) {
            return $tasks;
        }

        $set = array_flip($visibleIds);
        $out = array();

        foreach ($tasks as $task) {
            $ownerId = isset($task['owner_id']) ? (int) $task['owner_id'] : 0;
            if ($ownerId > 0 && isset($set[$ownerId])) {
                $out[] = $task;
            }
        }

        return $out;
    }

    public function getAnalyticsOwnerIdInClause($projectId)
    {
        return $this->getAnalyticsVisibleUserIds($projectId);
    }

    /**
     * Whether the given user (or current user) has a Virtual role in this project.
     * Virtual = unrestricted assign/forward + can see tasks they assigned.
     */
    public function isVirtualUser($projectId, $userId = null)
    {
        if ($userId === null) {
            $userId = (int) $this->userSession->getId();
        }
        $userId = (int) $userId;
        $projectId = (int) $projectId;
        if ($userId <= 0 || $projectId <= 0) {
            return false;
        }

        $roleUserModel = new HierarchicalRoleUserModel($this->container);
        $roleId = $roleUserModel->getRoleIdForUser($projectId, $userId);
        if (!$roleId) {
            return false;
        }

        $roleModel = new HierarchicalRoleModel($this->container);
        $role = $roleModel->getById($roleId);
        if (!$role) {
            return false;
        }

        return !empty($role['is_virtual']) && (int) $role['is_virtual'] === 1;
    }

    /**
     * Role flag can_forward=1 (or is_virtual) allows using the Forward button
     * when the user is the current task holder.
     */
    public function canForwardTasks($projectId, $userId = null)
    {
        if ($userId === null) {
            $userId = (int) $this->userSession->getId();
        }
        $userId = (int) $userId;
        $projectId = (int) $projectId;
        if ($userId <= 0 || $projectId <= 0) {
            return false;
        }
        if ($this->isVirtualUser($projectId, $userId)) {
            return true;
        }

        $roleUserModel = new HierarchicalRoleUserModel($this->container);
        $roleId = $roleUserModel->getRoleIdForUser($projectId, $userId);
        if (!$roleId) {
            return false;
        }
        $roleModel = new HierarchicalRoleModel($this->container);
        $role = $roleModel->getById($roleId);
        if (!$role) {
            return false;
        }
        return !empty($role['can_forward']) && (int) $role['can_forward'] === 1;
    }

    /**
     * Show/use Forward action — Action Permissions only.
     * Grant "Task / Forward" (code: tasks.taskforward.forward) to any org role.
     * Admin always true.
     */
    public function canForwardTask($projectId)
    {
        if ($this->userSession->isAdmin()) {
            return true;
        }
        if ($this->hasPermission((int) $projectId, 'tasks.taskforward.forward')) {
            return true;
        }
        if ($this->hasPermission((int) $projectId, 'tasks.taskforward.save')) {
            return true;
        }
        return false;
    }

    /**
     * Users that current user is allowed to assign / forward tasks to.
     * Returns null → no filtering (admin or virtual role).
     * Returns array → filtered list [userId => name]
     */
    public function getAssignableUsersForCurrentUser($projectId)
    {
        $userId = (int) $this->userSession->getId();

        if ($this->userSession->isAdmin()) {
            return null;
        }

        // Virtual role → unrestricted
        if ($this->isVirtualUser($projectId, $userId)) {
            return null;
        }

        $roleUserModel = new HierarchicalRoleUserModel($this->container);
        $roleModel = new HierarchicalRoleModel($this->container);

        $myRoleId = $roleUserModel->getRoleIdForUser($projectId, $userId);

        if (!$myRoleId) {
            $me = $this->userModel->getById($userId);
            return $me ? array($userId => ($me['name'] ?: $me['username'])) : array();
        }

        $myRole = $roleModel->getById($myRoleId);
        if (!$myRole) {
            return array();
        }

        if ((int) $myRole['level'] === 1) {
            $allRoleUsers = $roleUserModel->getAllByProject($projectId);
            $userIds = array($userId);
            foreach ($allRoleUsers as $ru) {
                $userIds[] = (int) $ru['user_id'];
            }
            $userIds = array_values(array_unique($userIds));
            return $this->formatUserList($userIds);
        }

        $descendantRoleIds = $roleModel->getDescendantIds($myRoleId);
        $allowedRoleIds = array_merge(array($myRoleId), $descendantRoleIds);

        $userIds = $roleUserModel->getUsersByRoleIds($allowedRoleIds);
        $userIds[] = $userId;
        $userIds = array_values(array_unique(array_map('intval', $userIds)));

        return $this->formatUserList($userIds);
    }

    private function formatUserList(array $userIds)
    {
        if (empty($userIds)) {
            return array();
        }

        $users = $this->db->table('users')
            ->in('id', $userIds)
            ->eq('is_active', 1)
            ->asc('name')
            ->asc('username')
            ->findAll();

        $list = array();
        foreach ($users as $user) {
            $list[(int) $user['id']] = $user['name'] ?: $user['username'];
        }

        return $list;
    }

    public function seesFullBoard($projectId)
    {
        return $this->seesFullProjectAnalytics($projectId);
    }

    /**
     * Board/list visibility:
     * - Admin: unrestricted
     * - Virtual role: creator OR owner OR participant (via TaskForward table if exists)
     * - Normal: creator OR owner OR participant
     *
     * TaskForward plugin also hooks the same events and ORs participants.
     * This method keeps creator/owner and, when possible, participants.
     */
    public function applyBoardVisibilityToQuery($query, $projectId = null)
{
    if ($this->userSession->isAdmin()) {
        return;
    }

    $userId = (int) $this->userSession->getId();
    $table = \Kanboard\Model\TaskModel::TABLE;
    if ($userId <= 0) {
        $query->eq($table . '.id', -1);
        return;
    }

    // ★ Virtual → بدون محدودیت، مثل Admin همه تسک‌ها را ببیند
    if ($projectId && $this->isVirtualUser($projectId, $userId)) {
        return;
    }

    $participantIds = array();
    try {
        if ($this->db->getConnection()->query("SHOW TABLES LIKE 'plugin_task_participants'")->fetch()) {
            $participantIds = $this->db->table('plugin_task_participants')
                ->eq('user_id', $userId)
                ->findAllByColumn('task_id');
        }
    } catch (\Exception $e) {
        $participantIds = array();
    }

    $query->beginOr();
    $query->eq($table . '.creator_id', $userId);
    $query->eq($table . '.owner_id', $userId);
    if (!empty($participantIds)) {
        $query->in($table . '.id', $participantIds);
    }
    $query->closeOr();
}
    public function hasPermission($projectId, $code)
    {
        if ($this->userSession->isAdmin()) {
            return true;
        }

        $projectId = (int) $projectId;
        $userId = (int) $this->userSession->getId();
        if ($projectId <= 0 || $userId <= 0 || $code === '') {
            return false;
        }

        $permissionModel = new \Kanboard\Plugin\HierarchicalRoles\Model\PermissionModel($this->container);
        $permission = $permissionModel->findByCode($code);
        if (!$permission) {
            return false;
        }

        $effect = $permissionModel->getUserEffect($projectId, $userId, (int) $permission['id']);
        if ($effect === 'deny') {
            return false;
        }
        if ($effect === 'allow') {
            return true;
        }

        $roleUserModel = new HierarchicalRoleUserModel($this->container);
        $roleId = $roleUserModel->getRoleIdForUser($projectId, $userId);
        return $roleId ? $permissionModel->hasRolePermission($projectId, $roleId, (int) $permission['id']) : false;
    }

    public function getCurrentRoleId($projectId)
    {
        $roleUserModel = new HierarchicalRoleUserModel($this->container);
        return (int) $roleUserModel->getRoleIdForUser((int) $projectId, (int) $this->userSession->getId());
    }

    // =========================================================================
    // v4 – Multi-role / Cross-project / Vacant-role support
    // =========================================================================

    /**
     * All roles the current (or given) user holds across every project.
     * Returns list of:
     *   [ 'role_id'=>.., 'project_id'=>.., 'title'=>.., 'project_name'=>.., 'level'=>.., 'is_virtual'=>.. ]
     */
    public function getUserRoleContexts($userId = null)
    {
        if ($userId === null) {
            $userId = (int) $this->userSession->getId();
        }
        $userId = (int) $userId;
        if ($userId <= 0) {
            return array();
        }

        $roleUserModel = new HierarchicalRoleUserModel($this->container);
        $roleModel = new HierarchicalRoleModel($this->container);
        $assignments = $roleUserModel->getAllRolesForUser($userId);

        $result = array();
        foreach ($assignments as $a) {
            $role = $roleModel->getById((int) $a['role_id']);
            if (!$role) {
                continue;
            }
            $project = $this->projectModel->getById((int) $a['project_id']);
            $result[] = array(
                'role_id'      => (int) $a['role_id'],
                'project_id'   => (int) $a['project_id'],
                'title'        => $role['title'],
                'level'        => (int) $role['level'],
                'is_virtual'   => !empty($role['is_virtual']),
                'can_forward'  => !empty($role['can_forward']),
                'project_name' => $project ? $project['name'] : ('#' . $a['project_id']),
                'label'        => ($project ? $project['name'] : 'P' . $a['project_id']) . ' · ' . $role['title'],
            );
        }
        return $result;
    }

    /**
     * Subordinate roles that the user may assign / forward to.
     * Includes:
     *  - roles under any of the user's own roles (same project)
     *  - roles linked via related_role_id / plugin_role_mappings (cross-project)
     *  - vacant roles that still have descendants with people (so hierarchy stays usable)
     *
     * Return format (for dropdown):
     *   key = "projectId:roleId"
     *   value = array(
     *     'project_id', 'role_id', 'title', 'project_name', 'is_vacant',
     *     'users' => [userId => name, ...],   // empty if vacant
     *     'label' => "Project · Role (vacant)" or "Project · Role (Ali, Sara)"
     *   )
     */

    /**
     * Only task CREATOR or user with is_virtual=1 in the task project may edit task content.
     * Project managers / other assignees cannot edit unless virtual.
     */
    public function canEditTaskContent(array $task, $userId = null)
    {
        if ($userId === null) {
            $userId = (int) $this->userSession->getId();
        }
        $userId = (int) $userId;
        if ($this->userSession->isAdmin()) {
            return true;
        }
        if (!empty($task['creator_id']) && (int) $task['creator_id'] === $userId) {
            return true;
        }
        // Virtual role in this project
        $projectId = isset($task['project_id']) ? (int) $task['project_id'] : 0;
        $contexts = $this->getUserRoleContexts($userId);
        foreach ($contexts as $ctx) {
            if ($projectId && (int) $ctx['project_id'] !== $projectId) {
                continue;
            }
            if (!empty($ctx['is_virtual'])) {
                return true;
            }
        }
        return false;
    }

    public function getAssignableRoleTargets($userId = null, $onlyFromProjectId = null)
    {
        if ($userId === null) {
            $userId = (int) $this->userSession->getId();
        }
        $userId = (int) $userId;

        if ($this->userSession->isAdmin()) {
            return $this->buildAllRoleTargets($onlyFromProjectId);
        }

        $roleUserModel = new HierarchicalRoleUserModel($this->container);
        $roleModel = new HierarchicalRoleModel($this->container);

        $myContexts = $this->getUserRoleContexts($userId);
        if (empty($myContexts)) {
            return array();
        }

        $allowedRoleIds = array();          // role_ids the user can reach
        $projectFilter  = array();

        foreach ($myContexts as $ctx) {
            if ($onlyFromProjectId && (int) $ctx['project_id'] !== (int) $onlyFromProjectId) {
                continue;
            }
            $myRoleId = (int) $ctx['role_id'];
            $projectId = (int) $ctx['project_id'];

            // 1) Virtual role → can assign to ANY role in the same project (no hierarchy limit)
            if (!empty($ctx['is_virtual'])) {
                $allInProject = $roleModel->getAllByProject($projectId);
                foreach ($allInProject as $r) {
                    $allowedRoleIds[] = (int) $r['id'];
                }
            } else {
                // Non-virtual rule:
                // - Always include DIRECT children
                // - If a child is VACANT, recurse into its children
                // - If a child HAS people, include it and STOP (do not go deeper)
                // Example: a->b(has), c(vacant)->f(has), g(vacant)->h,j(has)
                //   visible: b,c,d,f,g,h,j
                $allowedRoleIds = array_merge(
                    $allowedRoleIds,
                    $this->collectAssignableThroughVacant($myRoleId, $roleModel, $roleUserModel)
                );
            }

            // 2) CROSS-PROJECT: only when my role is marked is_canonical = 1 (Holding)
            $roleRow = $roleModel->getById($myRoleId);
            $isHoldingRole = $roleRow && !empty($roleRow['is_canonical']);

            if ($isHoldingRole) {
                $related = $this->db->table(HierarchicalRoleModel::TABLE)
                    ->eq('related_role_id', $myRoleId)
                    ->findAll();
                foreach ($related as $r) {
                    $rid = (int) $r['id'];
                    $allowedRoleIds[] = $rid;
                    // Same vacant-walk under the mirrored role
                    $allowedRoleIds = array_merge(
                        $allowedRoleIds,
                        $this->collectAssignableThroughVacant($rid, $roleModel, $roleUserModel)
                    );
                }

                try {
                    if ($this->db->getConnection()->query("SHOW TABLES LIKE 'plugin_role_mappings'")->fetch()) {
                        $maps = $this->db->table('plugin_role_mappings')
                            ->eq('holding_role_id', $myRoleId)
                            ->findAll();
                        foreach ($maps as $m) {
                            $rid = (int) $m['project_role_id'];
                            $allowedRoleIds[] = $rid;
                            $allowedRoleIds = array_merge(
                                $allowedRoleIds,
                                $this->collectAssignableThroughVacant($rid, $roleModel, $roleUserModel)
                            );
                        }
                    }
                } catch (\Exception $e) {
                }
            }
        }

        $allowedRoleIds = array_values(array_unique(array_map('intval', $allowedRoleIds)));

        // No fallback to "all roles in project" – empty means user has no subordinates

        if (empty($allowedRoleIds)) {
            return array();
        }

        return $this->formatRoleTargets($allowedRoleIds);
    }


    /**
     * Roles a user may send a REQUEST to (reverse hierarchy of Forward).
     *
     * Non-virtual:
     *   - walk UP the parent chain from each of the user's roles
     *   - always include the parent role
     *   - if parent is vacant, continue to grandparent, etc.
     *   - if parent has people, stop after including it
     *
     * Virtual (is_virtual=1): any role in the same project (unrestricted)
     *
     * @return array same shape as getAssignableRoleTargets
     */
    public function getRequestableRoleTargets($userId = null, $onlyFromProjectId = null)
    {
        if ($userId === null) {
            $userId = (int) $this->userSession->getId();
        }
        $userId = (int) $userId;

        if ($this->userSession->isAdmin()) {
            return $this->buildAllRoleTargets($onlyFromProjectId);
        }

        $roleUserModel = new HierarchicalRoleUserModel($this->container);
        $roleModel = new HierarchicalRoleModel($this->container);
        $myContexts = $this->getUserRoleContexts($userId);
        if (empty($myContexts)) {
            return array();
        }

        $allowedRoleIds = array();

        foreach ($myContexts as $ctx) {
            if ($onlyFromProjectId && (int) $ctx['project_id'] !== (int) $onlyFromProjectId) {
                continue;
            }
            $myRoleId = (int) $ctx['role_id'];
            $projectId = (int) $ctx['project_id'];

            if (!empty($ctx['is_virtual'])) {
                $allInProject = $roleModel->getAllByProject($projectId);
                foreach ($allInProject as $r) {
                    $allowedRoleIds[] = (int) $r['id'];
                }
                continue;
            }

            // Walk UP parent chain
            $role = $roleModel->getById($myRoleId);
            $parentId = $role && !empty($role['parent_id']) ? (int) $role['parent_id'] : 0;
            $guard = 0;
            while ($parentId > 0 && $guard < 50) {
                $guard++;
                $allowedRoleIds[] = $parentId;
                $users = $roleUserModel->getUsersByRole($parentId);
                if (!empty($users)) {
                    break; // has people – stop climbing
                }
                $parent = $roleModel->getById($parentId);
                $parentId = $parent && !empty($parent['parent_id']) ? (int) $parent['parent_id'] : 0;
            }
        }

        $allowedRoleIds = array_values(array_unique(array_map('intval', $allowedRoleIds)));
        if (empty($allowedRoleIds)) {
            return array();
        }
        return $this->formatRoleTargets($allowedRoleIds);
    }

    /**
     * Build the final list used by Create / Edit / Forward forms.
     */

    /**
     * Walk org tree from $rootRoleId:
     * - include every direct child
     * - if child is vacant, recurse into that child
     * - if child has people, stop (do not include deeper roles under it)
     *
     * @return int[] role ids
     */
    protected function collectAssignableThroughVacant($rootRoleId, HierarchicalRoleModel $roleModel, HierarchicalRoleUserModel $roleUserModel)
    {
        $result = array();
        $childIds = $this->db->table(HierarchicalRoleModel::TABLE)
            ->eq('parent_id', (int) $rootRoleId)
            ->findAllByColumn('id');

        foreach ($childIds as $childId) {
            $childId = (int) $childId;
            $result[] = $childId;

            $users = $roleUserModel->getUsersByRole($childId);
            if (empty($users)) {
                // Vacant: keep walking down
                $result = array_merge(
                    $result,
                    $this->collectAssignableThroughVacant($childId, $roleModel, $roleUserModel)
                );
            }
            // Has people: stop – do not open deeper levels under this role
        }

        return $result;
    }

    protected function formatRoleTargets(array $roleIds)
    {
        $roleModel = new HierarchicalRoleModel($this->container);
        $roleUserModel = new HierarchicalRoleUserModel($this->container);
        $targets = array();

        foreach ($roleIds as $roleId) {
            $role = $roleModel->getById($roleId);
            if (!$role) {
                continue;
            }
            $projectId = (int) $role['project_id'];
            $project = $this->projectModel->getById($projectId);
            $projectName = $project ? $project['name'] : ('#' . $projectId);

            $userIds = $roleUserModel->getUsersByRole($roleId);
            $users = $this->formatUserList(array_map('intval', $userIds));
            $isVacant = empty($users);

            // Label = Project · Role only (NO person names here)
            // Person names appear only in the Assignee dropdown after role selection
            $key = $projectId . ':' . $roleId;
            $label = $projectName . ' · ' . $role['title'];
            if ($isVacant) {
                $label .= ' ' . t('(vacant)');
            }

            $targets[$key] = array(
                'project_id'   => $projectId,
                'role_id'      => $roleId,
                'title'        => $role['title'],
                'project_name' => $projectName,
                'is_vacant'    => $isVacant,
                'users'        => $users,   // full list for JS / validation
                'user_count'   => count($users),
                'label'        => $label,
            );
        }

        // Sort by project name then role title
        uasort($targets, function ($a, $b) {
            $c = strcmp($a['project_name'], $b['project_name']);
            return $c !== 0 ? $c : strcmp($a['title'], $b['title']);
        });

        return $targets;
    }

    /**
     * Admin / unrestricted: every role in the system (or one project)
     */
    protected function buildAllRoleTargets($onlyFromProjectId = null)
    {
        $q = $this->db->table(HierarchicalRoleModel::TABLE);
        if ($onlyFromProjectId) {
            $q->eq('project_id', (int) $onlyFromProjectId);
        }
        $roles = $q->asc('project_id')->asc('level')->asc('title')->findAll();
        $ids = array_map(function ($r) { return (int) $r['id']; }, $roles);
        return $this->formatRoleTargets($ids);
    }

    /**
     * People that sit in a given role (for the assignee dropdown after role selection)
     * Returns [userId => name]
     */
    public function getUsersInRole($roleId)
    {
        $roleUserModel = new HierarchicalRoleUserModel($this->container);
        $userIds = $roleUserModel->getUsersByRole((int) $roleId);
        return $this->formatUserList(array_map('intval', $userIds));
    }

    /**
     * Active context of the current user (or null = "All")
     * Stored in session for now; can later move to plugin_user_role_context table.
     */
    public function getActiveContext()
    {
        $ctx = $this->userSession->getAll();
        if (!empty($ctx['hr_active_context'])) {
            return $ctx['hr_active_context']; // ['mode'=>'all'|'role', 'project_id'=>, 'role_id'=>]
        }
        return array('mode' => 'all');
    }

    public function setActiveContext(array $context)
    {
        // Kanboard UserSession does not expose a generic set; we use a private key via session service if available
        if (isset($this->container['sessionStorage'])) {
            $this->container['sessionStorage']->hr_active_context = $context;
        }
    }

    /**
     * Board visibility when context = All:
     * show tasks where user is owner OR participant OR owner_role is one of his roles
     */
    public function applyBoardVisibilityAllContexts($query)
    {
        if ($this->userSession->isAdmin()) {
            return;
        }
        $userId = (int) $this->userSession->getId();
        if ($userId <= 0) {
            $query->eq(\Kanboard\Model\TaskModel::TABLE . '.id', -1);
            return;
        }

        $contexts = $this->getUserRoleContexts($userId);
        $myRoleIds = array_map(function ($c) { return (int) $c['role_id']; }, $contexts);

        $participantIds = array();
        try {
            if ($this->db->getConnection()->query("SHOW TABLES LIKE 'plugin_task_participants'")->fetch()) {
                $participantIds = $this->db->table('plugin_task_participants')
                    ->eq('user_id', $userId)
                    ->findAllByColumn('task_id');
            }
        } catch (\Exception $e) {
        }

        $table = \Kanboard\Model\TaskModel::TABLE;
        $query->beginOr();
        $query->eq($table . '.creator_id', $userId);
        $query->eq($table . '.owner_id', $userId);
        if (!empty($participantIds)) {
            $query->in($table . '.id', $participantIds);
        }
        // tasks assigned to any of my roles
        if (!empty($myRoleIds)) {
            try {
                $query->in($table . '.owner_role_id', $myRoleIds);
            } catch (\Exception $e) {
                // column may not exist yet
            }
        }
        $query->closeOr();
    }
}
