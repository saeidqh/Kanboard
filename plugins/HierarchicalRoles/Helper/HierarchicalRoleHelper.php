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

    /**
     * Can open Analytics / Sunburst charts for a project?
     *
     * TRUE when ANY of these hold (OR logic — not AND):
     *  1) System admin
     *  2) Core Kanboard project access to AnalyticController (usually project-manager)
     *  3) Hierarchical role has module "analytics" in plugin_role_access
     *  4) Hierarchical role has an analytics.* action permission granted
     */
    /**
     * Sunburst / Analytics access is OPEN for any active project member (or admin).
     * Data scope is still limited by getAnalyticsVisibleUserIds() (org depth / virtual).
     * Never throws — task/board pages must not break if a permission API is missing.
     */
    public function canViewAnalytics($projectId)
    {
        try {
            if ($this->userSession->isAdmin()) {
                return true;
            }

            $projectId = (int) $projectId;
            $userId = (int) $this->userSession->getId();
            if ($projectId <= 0 || $userId <= 0) {
                return false;
            }

            // Any project membership (compatible with multiple Kanboard versions)
            try {
                $ppm = $this->projectPermissionModel;
                if (method_exists($ppm, 'isUserAllowed') && $ppm->isUserAllowed($projectId, $userId)) {
                    return true;
                }
                if (method_exists($ppm, 'isMember') && $ppm->isMember($projectId, $userId)) {
                    return true;
                }
                if (method_exists($ppm, 'isAssignable') && $ppm->isAssignable($projectId, $userId)) {
                    return true;
                }
            } catch (\Throwable $e) {
            }

            // Fallback: hierarchical role assignment in this project
            try {
                $roleUserModel = new HierarchicalRoleUserModel($this->container);
                if ((int) $roleUserModel->getRoleIdForUser($projectId, $userId) > 0) {
                    return true;
                }
            } catch (\Throwable $e) {
            }

            // Legacy module grant
            try {
                if ($this->canAccessModule($projectId, AccessModuleModel::SLUG_ANALYTICS)) {
                    return true;
                }
            } catch (\Throwable $e) {
            }

            return false;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Full project analytics/report data when:
     * - system admin
     * - OR hierarchical role with is_virtual = 1
     */
    public function seesFullProjectAnalytics($projectId)
    {
        if ($this->userSession->isAdmin()) {
            return true;
        }
        $projectId = (int) $projectId;
        $userId = (int) $this->userSession->getId();
        if ($userId <= 0) {
            return false;
        }
        return $this->isVirtualUser($projectId, $userId);
    }

    /**
     * User IDs visible in analytics / executive reports for current session.
     * null = unrestricted (whole project)
     * array = self + all users under descendant roles (deep org tree)
     */
    public function getAnalyticsVisibleUserIds($projectId)
    {
        if ($this->seesFullProjectAnalytics($projectId)) {
            return null; // full project
        }

        $userId = (int) $this->userSession->getId();
        $projectId = (int) $projectId;
        if ($userId <= 0) {
            return array();
        }

        try {
            $roleUserModel = new HierarchicalRoleUserModel($this->container);
            $roleModel = new HierarchicalRoleModel($this->container);

            $myRoleId = (int) $roleUserModel->getRoleIdForUser($projectId, $userId);
            if ($myRoleId <= 0) {
                // No hierarchical role in this project → only self
                return array($userId);
            }

            $descendantRoleIds = $roleModel->getDescendantIds($myRoleId);
            $allowedRoleIds = array_merge(array($myRoleId), $descendantRoleIds);
            $userIds = $roleUserModel->getUsersByRoleIds($allowedRoleIds);
            $userIds[] = $userId;
            $userIds = array_values(array_unique(array_map('intval', $userIds)));
            return $userIds;
        } catch (\Exception $e) {
            return array($userId);
        }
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
    /**
     * True if the user holds ANY role with is_virtual=1 (any project).
     */
    public function userHasVirtualRole($userId = null)
    {
        if ($userId === null) {
            $userId = (int) $this->userSession->getId();
        }
        $userId = (int) $userId;
        if ($userId <= 0) {
            return false;
        }
        foreach ($this->getUserRoleContexts($userId) as $ctx) {
            if (!empty($ctx['is_virtual'])) {
                return true;
            }
        }
        return false;
    }

    /**
     * Virtual in this project OR holds any virtual role globally.
     * Global virtual users are unrestricted for assign / forward / request everywhere.
     */
    public function isVirtualUser($projectId, $userId = null)
    {
        if ($userId === null) {
            $userId = (int) $this->userSession->getId();
        }
        $userId = (int) $userId;
        if ($userId <= 0) {
            return false;
        }

        // Global: any virtual assignment unlocks full power
        if ($this->userHasVirtualRole($userId)) {
            return true;
        }

        $projectId = (int) $projectId;
        if ($projectId <= 0) {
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
        if ($this->userHasVirtualRole()) {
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
            // Canonical project is the ROLE definition project_id (assignment may be stale/wrong)
            $projectId = !empty($role['project_id']) ? (int) $role['project_id'] : (int) $a['project_id'];
            $project = $this->projectModel->getById($projectId);
            $result[] = array(
                'role_id'      => (int) $a['role_id'],
                'project_id'   => $projectId,
                'title'        => $role['title'],
                'level'        => (int) $role['level'],
                'is_virtual'   => !empty($role['is_virtual']),
                'can_forward'  => !empty($role['can_forward']),
                'project_name' => $project ? $project['name'] : ('#' . $projectId),
                'label'        => ($project ? $project['name'] : 'P' . $projectId) . ' · ' . $role['title'],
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
        // Any virtual role anywhere → unrestricted for edit/close
        if ($this->userHasVirtualRole($userId)) {
            return true;
        }
        if (!empty($task['creator_id']) && (int) $task['creator_id'] === $userId) {
            return true;
        }
        return false;
    }

    /**
     * Same rule as edit: only creator, admin, or is_virtual=1 may close a task.
     * Permission grants do NOT override this.
     */
    public function canCloseTaskContent(array $task, $userId = null)
    {
        return $this->canEditTaskContent($task, $userId);
    }

    /**
     * DIRECTION: TOP-DOWN (subordinates via vacant-walk / virtual all).
     * Used by: Task assign, Task forward (TaskForward plugin).
     * Do NOT use for Request create/forward.
     */
    public function getAssignableRoleTargets($userId = null, $onlyFromProjectId = null)
    {
        if ($userId === null) {
            $userId = (int) $this->userSession->getId();
        }
        $userId = (int) $userId;

        if ($this->userSession->isAdmin() || $this->userHasVirtualRole($userId)) {
            // Admin or virtual: all roles (optionally limited to one project)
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
            // Same rules as Create-as-role / Forward / Request: vacant-walk + canonical related
            $allowedRoleIds = array_merge($allowedRoleIds, $this->collectTargetsForActingRole($myRoleId));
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
     * Virtual (is_virtual=1): ALL roles in ALL projects (unrestricted).
     *
     * DIRECTION: BOTTOM-UP only (for Request create + Request forward).
     * Do NOT use this for Task assign / Task forward (those use getAssignableRoleTargets).
     *
     * @return array same shape as getAssignableRoleTargets
     */
    public function getRequestableRoleTargets($userId = null, $onlyFromProjectId = null)
    {
        if ($userId === null) {
            $userId = (int) $this->userSession->getId();
        }
        $userId = (int) $userId;

        if ($this->userSession->isAdmin() || $this->userHasVirtualRole($userId)) {
            // Admin or virtual: every role in every project (or one project if filtered)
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

            // Walk UP parent chain (unchanged BOTTOM-UP vacant climb)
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

            // Level 1 and Level 2 managers: also include same-level peer roles
            // (same project; for level>1 same parent). Exclude self.
            if ($role) {
                $myLevel = (int) $role['level'];
                if ($myLevel === 1 || $myLevel === 2) {
                    $q = $this->db->table(HierarchicalRoleModel::TABLE)
                        ->eq('project_id', $projectId)
                        ->eq('level', $myLevel)
                        ->neq('id', $myRoleId);
                    if ($myLevel > 1 && !empty($role['parent_id'])) {
                        $q->eq('parent_id', (int) $role['parent_id']);
                    }
                    foreach ($q->findAllByColumn('id') as $peerId) {
                        $allowedRoleIds[] = (int) $peerId;
                    }
                }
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
     * Full-depth downward walk from $rootRoleId for Task Assign / Task Forward:
     * - include EVERY descendant role at every level (direct + indirect)
     * - whether the intermediate role is vacant or has people does NOT matter
     * - example: A→B,C ; B→D,E ; E→R,T  ⇒ A sees B,C,D,E,R,T
     *
     * @return int[] role ids
     */

    /**
     * Core org-structure visibility for ONE acting role (Task Assign + Task Forward):
     *  1) is_virtual=1 → ALL roles in ALL projects (unrestricted)
     *  2) else → FULL subtree downward from this role (all levels, all descendants)
     *  3) if is_canonical=1 → also include roles with related_role_id = this role
     *     (+ full subtree under each related), and plugin_role_mappings
     *
     * Request create/forward still uses getRequestableRoleTargets (BOTTOM-UP) – unchanged.
     * Never merges other posts the user holds – only THIS roleId.
     * Admin / Virtual still see everyone via callers.
     *
     * @return int[] role ids
     */
    public function collectTargetsForActingRole($roleId)
    {
        $roleId = (int) $roleId;
        if ($roleId <= 0) {
            return array();
        }

        $roleModel = new HierarchicalRoleModel($this->container);
        $roleUserModel = new HierarchicalRoleUserModel($this->container);
        $roleRow = $roleModel->getById($roleId);
        if (!$roleRow) {
            return array();
        }

        $allowed = array();

        // 1) Virtual: unrestricted – ALL roles in ALL projects
        if (!empty($roleRow['is_virtual'])) {
            $allRoles = $this->db->table(HierarchicalRoleModel::TABLE)
                ->asc('project_id')->asc('level')->asc('position')->findAll();
            foreach ($allRoles as $r) {
                $rid = (int) $r['id'];
                if ($rid !== $roleId) {
                    $allowed[] = $rid;
                }
            }
            return array_values(array_unique($allowed));
        }

        // 2) Full-depth subtree under this role (all descendants, every level)
        $allowed = array_merge(
            $allowed,
            $this->collectAllDescendants($roleId, $roleModel)
        );

        // 3) Canonical / Holding → related roles in other projects + their full subtrees
        if (!empty($roleRow['is_canonical'])) {
            $related = $this->db->table(HierarchicalRoleModel::TABLE)
                ->eq('related_role_id', $roleId)
                ->findAll();
            foreach ($related as $r) {
                $rid = (int) $r['id'];
                $allowed[] = $rid;
                $allowed = array_merge(
                    $allowed,
                    $this->collectAllDescendants($rid, $roleModel)
                );
            }

            try {
                if ($this->db->getConnection()->query("SHOW TABLES LIKE 'plugin_role_mappings'")->fetch()) {
                    $maps = $this->db->table('plugin_role_mappings')
                        ->eq('holding_role_id', $roleId)
                        ->findAll();
                    foreach ($maps as $m) {
                        $rid = (int) $m['project_role_id'];
                        if ($rid <= 0) {
                            continue;
                        }
                        $allowed[] = $rid;
                        $allowed = array_merge(
                            $allowed,
                            $this->collectAllDescendants($rid, $roleModel)
                        );
                    }
                }
            } catch (\Exception $e) {
            }
        }

        $allowed = array_values(array_unique(array_map('intval', $allowed)));
        // never include self
        $allowed = array_values(array_filter($allowed, function ($id) use ($roleId) {
            return (int) $id !== (int) $roleId;
        }));

        return $allowed;
    }

    /**
     * All descendant role ids under $rootRoleId at every depth (full tree).
     * Used by Task Assign and Task Forward only.
     */
    protected function collectAllDescendants($rootRoleId, HierarchicalRoleModel $roleModel)
    {
        return array_map('intval', $roleModel->getDescendantIds((int) $rootRoleId));
    }

    /**
     * @deprecated Kept for compatibility. Now delegates to full-depth collectAllDescendants.
     * Previous behavior stopped at the first occupied child (vacant-walk only).
     */
    protected function collectAssignableThroughVacant($rootRoleId, HierarchicalRoleModel $roleModel, HierarchicalRoleUserModel $roleUserModel)
    {
        return $this->collectAllDescendants($rootRoleId, $roleModel);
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

            // Label = Role title only (no project name) — person names stay in Assignee dropdown
            $key = $projectId . ':' . $roleId;
            $label = $role['title'];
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

    /**
     * Roles the user can "act as" (for create task/request when context is All)
     */
    public function getActingRoleOptions($userId = null)
    {
        $contexts = $this->getUserRoleContexts($userId);
        $out = array();
        foreach ($contexts as $ctx) {
            $key = (int)$ctx['project_id'] . ':' . (int)$ctx['role_id'];
            // Task form "Create as role": show ROLE TITLE only (no project name prefix)
            $out[$key] = $ctx['title'];
        }
        return $out;
    }

    /**
     * Assignable role targets limited by active context (or explicit acting role key "project:role")
     */
    public function getAssignableRoleTargetsForContext($userId = null, $actingKey = null)
    {
        $userId = $userId === null ? (int) $this->userSession->getId() : (int) $userId;
        $rootRoleId = null;

        if ($actingKey && $actingKey !== 'all' && strpos($actingKey, ':') !== false) {
            $parts = explode(':', $actingKey, 2);
            $rootRoleId = (int) $parts[1];
        } else {
            $ctx = $this->getActiveContext();
            if (!empty($ctx['mode']) && $ctx['mode'] === 'role' && !empty($ctx['role_id'])) {
                $rootRoleId = (int) $ctx['role_id'];
            }
        }

        // Must know which post we act as – never merge all user posts here
        if (!$rootRoleId) {
            return array();
        }

        // Security: acting role must belong to this user (unless admin)
        if (!$this->userSession->isAdmin()) {
            $ok = false;
            foreach ($this->getUserRoleContexts($userId) as $c) {
                if ((int) $c['role_id'] === $rootRoleId) {
                    $ok = true;
                    break;
                }
            }
            if (!$ok) {
                return array();
            }
        }

        // If user is virtual globally, show every role (acting role still validated above)
        if ($this->userHasVirtualRole($userId)) {
            return $this->buildAllRoleTargets(null);
        }

        $ids = $this->collectTargetsForActingRole($rootRoleId);
        return $this->formatRoleTargets($ids);
    }

    public function getActiveContext()
    {
        // Default = All (every role/project of the user)
        if (empty($_SESSION['hr_active_context']) || !is_array($_SESSION['hr_active_context'])) {
            return array('mode' => 'all');
        }
        $ctx = $_SESSION['hr_active_context'];
        if (empty($ctx['mode'])) {
            $ctx['mode'] = 'all';
        }
        return $ctx;
    }

    public function setActiveContext(array $context)
    {
        if (empty($context['mode'])) {
            $context['mode'] = 'all';
        }
        $_SESSION['hr_active_context'] = $context;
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

    /**
     * Board filter when a specific Role+Project context is selected.
     * Show tasks for that role (owner_role_id) or assigned directly to the user.
     */
    public function applyBoardVisibilityRoleContext($query, $projectId, $roleId)
    {
        if ($this->userSession->isAdmin()) {
            return;
        }
        $userId = (int) $this->userSession->getId();
        $table = \Kanboard\Model\TaskModel::TABLE;
        $roleId = (int) $roleId;
        $projectId = (int) $projectId;

        if ($userId <= 0 || $roleId <= 0) {
            $query->eq($table . '.id', -1);
            return;
        }

        // Virtual role in this project → no restriction
        if ($projectId && $this->isVirtualUser($projectId, $userId)) {
            return;
        }

        $query->beginOr();
        try {
            $query->eq($table . '.owner_role_id', $roleId);
        } catch (\Exception $e) {
        }
        $query->eq($table . '.owner_id', $userId);
        $query->eq($table . '.creator_id', $userId);
        $query->closeOr();
    }



    /**
     * Merge all level=2 roles (department managers) into assignable targets.
     * Used when Category = MOM on task create form.
     *
     * @param array $raw existing role targets keyed by "projectId:roleId"
     * @param int|null $userId
     * @return array
     */
    public function mergeLevel2RoleTargets(array $raw, $userId = null)
    {
        $userId = $userId === null ? (int) $this->userSession->getId() : (int) $userId;
        try {
            $rows = $this->db->table(HierarchicalRoleModel::TABLE)
                ->eq('level', 2)
                ->asc('project_id')
                ->asc('position')
                ->asc('title')
                ->findAll();
        } catch (\Exception $e) {
            return $raw;
        }
        if (empty($rows)) {
            return $raw;
        }
        $ids = array();
        foreach ($rows as $r) {
            $ids[] = (int) $r['id'];
        }
        $extra = $this->formatRoleTargets($ids);
        foreach ($extra as $k => $t) {
            if (!isset($raw[$k])) {
                // Tag label so user can distinguish
                if (isset($t['label']) && strpos($t['label'], 'MOM') === false) {
                    $t['label'] = $t['label'] . ' · L2';
                }
                $raw[$k] = $t;
            }
        }
        return $raw;
    }

}
