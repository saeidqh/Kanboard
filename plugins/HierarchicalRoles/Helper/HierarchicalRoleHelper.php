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

        // Virtual users still use participant+creator+owner filter (they see what they touch),
        // NOT the entire project board — that remains admin-only.
        // They CAN assign/forward to anyone; visibility is still scoped to involvement.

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
}
