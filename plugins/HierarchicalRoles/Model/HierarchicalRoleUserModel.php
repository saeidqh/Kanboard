<?php

namespace Kanboard\Plugin\HierarchicalRoles\Model;

use Kanboard\Core\Base;

/**
 * v4 – supports multiple roles per user per project.
 */
class HierarchicalRoleUserModel extends Base
{
    const TABLE = 'plugin_hierarchical_role_users';

    public function getAllByProjectAndUser($projectId, $userId)
    {
        return $this->db->table(self::TABLE)
            ->eq('project_id', (int) $projectId)
            ->eq('user_id', (int) $userId)
            ->findAll();
    }

    public function getByProjectAndUser($projectId, $userId)
    {
        return $this->db->table(self::TABLE)
            ->eq('project_id', (int) $projectId)
            ->eq('user_id', (int) $userId)
            ->findOne();
    }

    public function getRoleIdForUser($projectId, $userId)
    {
        $row = $this->getByProjectAndUser($projectId, $userId);
        return $row ? (int) $row['role_id'] : null;
    }

    public function getRoleIdsForUser($projectId, $userId)
    {
        return array_map('intval', $this->db->table(self::TABLE)
            ->eq('project_id', (int) $projectId)
            ->eq('user_id', (int) $userId)
            ->findAllByColumn('role_id'));
    }

    public function getAllRolesForUser($userId)
    {
        return $this->db->table(self::TABLE)
            ->eq('user_id', (int) $userId)
            ->findAll();
    }

    public function getUsersByRole($roleId)
    {
        return $this->db->table(self::TABLE)
            ->eq('role_id', (int) $roleId)
            ->findAllByColumn('user_id');
    }

    public function getUsersByRoleIds(array $roleIds)
    {
        if (empty($roleIds)) {
            return array();
        }
        return $this->db->table(self::TABLE)
            ->in('role_id', array_map('intval', $roleIds))
            ->findAllByColumn('user_id');
    }

    public function getUserRolePairsByRoleIds(array $roleIds)
    {
        if (empty($roleIds)) {
            return array();
        }
        return $this->db->table(self::TABLE)
            ->in('role_id', array_map('intval', $roleIds))
            ->findAll();
    }

    public function getAllByProject($projectId)
    {
        return $this->db->table(self::TABLE)
            ->eq('project_id', (int) $projectId)
            ->findAll();
    }

    public function assign($projectId, $userId, $roleId)
    {
        if (empty($roleId)) {
            return true;
        }
        $exists = $this->db->table(self::TABLE)
            ->eq('project_id', (int) $projectId)
            ->eq('user_id', (int) $userId)
            ->eq('role_id', (int) $roleId)
            ->exists();
        if ($exists) {
            return true;
        }
        return $this->db->table(self::TABLE)->persist(array(
            'project_id' => (int) $projectId,
            'user_id'    => (int) $userId,
            'role_id'    => (int) $roleId,
            'created_at' => time(),
        ));
    }

    public function unassign($projectId, $userId, $roleId)
    {
        return $this->db->table(self::TABLE)
            ->eq('project_id', (int) $projectId)
            ->eq('user_id', (int) $userId)
            ->eq('role_id', (int) $roleId)
            ->remove();
    }

    public function replaceUserRoles($projectId, $userId, array $roleIds)
    {
        $this->db->table(self::TABLE)
            ->eq('project_id', (int) $projectId)
            ->eq('user_id', (int) $userId)
            ->remove();
        foreach ($roleIds as $roleId) {
            if ($roleId) {
                $this->assign($projectId, $userId, $roleId);
            }
        }
        return true;
    }

    public function removeByRole($roleId)
    {
        return $this->db->table(self::TABLE)->eq('role_id', (int) $roleId)->remove();
    }

    public function isRoleVacant($roleId)
    {
        return $this->db->table(self::TABLE)->eq('role_id', (int) $roleId)->count() === 0;
    }
}
