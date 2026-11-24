<?php

namespace Kanboard\Plugin\HierarchicalRoles\Helper;

use Kanboard\Core\Base;
use Kanboard\Plugin\HierarchicalRoles\Model\AccessModuleModel;
use Kanboard\Plugin\HierarchicalRoles\Model\HierarchicalRoleModel;
use Kanboard\Plugin\HierarchicalRoles\Model\HierarchicalRoleUserModel;
use Kanboard\Plugin\HierarchicalRoles\Model\RoleAccessModel;

class HierarchicalRoleHelper extends Base
{
    /**
     * Check if current user can manage Organizational Structure module
     */
    public function canManageOrgStructure($projectId)
    {
        return $this->canAccessModule($projectId, AccessModuleModel::SLUG_ORG_STRUCTURE);
    }

    /**
     * Generic module access check by slug
     */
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
     * Only application administrators have full-project analytics visibility.
     * Other users are scoped to their own user ID.
     */
    public function seesFullProjectAnalytics($projectId)
    {
        return $this->userSession->isAdmin();
    }

    /**
     * User IDs visible to analytics: admin => null (unrestricted), others => [self].
     */
    public function getAnalyticsVisibleUserIds($projectId)
    {
        if ($this->seesFullProjectAnalytics($projectId)) return null;
        $userId = (int) $this->userSession->getId();
        return $userId > 0 ? array($userId) : array();
    }

    /**
     * Filter a list of task rows (must have owner_id) to analytics scope.
     *
     * @param int   $projectId
     * @param array $tasks
     * @return array
     */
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
            // Include unassigned only for full scope; for restricted scope skip unassigned
            if ($ownerId > 0 && isset($set[$ownerId])) {
                $out[] = $task;
            }
        }

        return $out;
    }

    /**
     * SQL-friendly: return null (no filter) or list of ints for WHERE owner_id IN (...)
     */
    public function getAnalyticsOwnerIdInClause($projectId)
    {
        return $this->getAnalyticsVisibleUserIds($projectId);
    }

    /**
     * Get list of users that current user is allowed to assign tasks to.
     * Returns null → no filtering (show all) — only for app admins.
     * Returns array → filtered list [userId => name]
     */
    public function getAssignableUsersForCurrentUser($projectId)
    {
        $userId = (int) $this->userSession->getId();

        if ($this->userSession->isAdmin()) {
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

    /**
     * Whether current user sees ALL tasks on the board (no row filter).
     * Application administrators only.
     */
    public function seesFullBoard($projectId)
    {
        return $this->seesFullProjectAnalytics($projectId);
    }

    /**
     * Board/list visibility: creator OR current assignee. No subordinate expansion.
     * Application administrators retain full visibility.
     */
    public function applyBoardVisibilityToQuery($query, $projectId = null)
    {
        if ($this->userSession->isAdmin()) return;

        $userId = (int) $this->userSession->getId();
        $table = \Kanboard\Model\TaskModel::TABLE;
        if ($userId <= 0) {
            $query->eq($table.'.id', -1);
            return;
        }

        $query->beginOr();
        $query->eq($table.'.creator_id', $userId);
        $query->eq($table.'.owner_id', $userId);
        $query->closeOr();
    }

    /**
     * Check one action permission. Application administrators have full access.
     * Explicit user deny takes precedence over role-level allow.
     */
    public function hasPermission($projectId, $code)
    {
        if ($this->userSession->isAdmin()) return true;

        $projectId = (int) $projectId;
        $userId = (int) $this->userSession->getId();
        if ($projectId <= 0 || $userId <= 0 || $code === '') return false;

        $permissionModel = new \Kanboard\Plugin\HierarchicalRoles\Model\PermissionModel($this->container);
        $permission = $permissionModel->findByCode($code);
        if (!$permission) return false;

        $effect = $permissionModel->getUserEffect($projectId, $userId, (int) $permission['id']);
        if ($effect === 'deny') return false;
        if ($effect === 'allow') return true;

        $roleUserModel = new HierarchicalRoleUserModel($this->container);
        $roleId = $roleUserModel->getRoleIdForUser($projectId, $userId);
        return $roleId ? $permissionModel->hasRolePermission($projectId, $roleId, (int) $permission['id']) : false;
    }

    public function getCurrentRoleId($projectId)
    {
        $roleUserModel = new HierarchicalRoleUserModel($this->container);
        return (int) $roleUserModel->getRoleIdForUser((int) $projectId, (int) $this->userSession->getId());
    }
}
