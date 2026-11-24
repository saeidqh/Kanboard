<?php

namespace Kanboard\Plugin\HierarchicalRoles\Model;

use Kanboard\Core\Base;

class PermissionModel extends Base
{
    const TABLE = 'plugin_permissions';
    const ROLE_TABLE = 'plugin_role_permissions';
    const USER_TABLE = 'plugin_user_permissions';

    public function getAll(array $filters = array())
    {
        $rows = $this->db->table(self::TABLE)->eq('is_active', 1)->asc('module_id')->asc('operation_type')->asc('title')->findAll();
        $out = array();
        foreach ($rows as $row) {
            if (!empty($filters['module_id']) && (int) $row['module_id'] !== (int) $filters['module_id']) continue;
            if (!empty($filters['operation_type']) && $row['operation_type'] !== $filters['operation_type']) continue;
            if (!empty($filters['q'])) {
                $q = function_exists('mb_strtolower') ? mb_strtolower($filters['q'], 'UTF-8') : strtolower($filters['q']);
                $haystack = $row['title'].' '.$row['code'].' '.$row['controller'].' '.$row['action'];
                $haystack = function_exists('mb_strtolower') ? mb_strtolower($haystack, 'UTF-8') : strtolower($haystack);
                if (strpos($haystack, $q) === false) continue;
            }
            $out[] = $row;
        }
        return $out;
    }

    public function getGrantedIds($projectId, $roleId)
    {
        return array_map('intval', $this->db->table(self::ROLE_TABLE)
            ->eq('project_id', (int) $projectId)
            ->eq('role_id', (int) $roleId)
            ->findAllByColumn('permission_id'));
    }

    public function setRolePermissions($projectId, $roleId, array $permissionIds, $actorId = 0)
    {
        $projectId = (int) $projectId;
        $roleId = (int) $roleId;
        $permissionIds = array_values(array_unique(array_filter(array_map('intval', $permissionIds))));
        $oldIds = $this->getGrantedIds($projectId, $roleId);
        $validIds = array();
        foreach ($permissionIds as $permissionId) {
            if ($this->db->table(self::TABLE)->eq('id', $permissionId)->eq('is_active', 1)->eq('access_scope', 'project')->exists()) {
                $validIds[] = $permissionId;
            }
        }

        $this->db->table(self::ROLE_TABLE)->eq('project_id', $projectId)->eq('role_id', $roleId)->remove();
        foreach ($validIds as $permissionId) {
            $this->db->table(self::ROLE_TABLE)->persist(array(
                'project_id' => $projectId,
                'role_id' => $roleId,
                'permission_id' => $permissionId,
                'created_at' => time(),
                'created_by' => (int) $actorId,
            ));
        }

        // Audit only actual changes; the audit table is created by schema v3.
        $added = array_diff($validIds, $oldIds);
        $removed = array_diff($oldIds, $validIds);
        foreach ($added as $permissionId) {
            $this->db->table('plugin_permission_audit')->insert(array(
                'project_id' => $projectId, 'actor_id' => (int) $actorId,
                'subject_type' => 'role', 'subject_id' => $roleId,
                'permission_id' => (int) $permissionId, 'change_type' => 'grant',
                'old_effect' => null, 'new_effect' => 'allow', 'created_at' => time(),
            ));
        }
        foreach ($removed as $permissionId) {
            $this->db->table('plugin_permission_audit')->insert(array(
                'project_id' => $projectId, 'actor_id' => (int) $actorId,
                'subject_type' => 'role', 'subject_id' => $roleId,
                'permission_id' => (int) $permissionId, 'change_type' => 'revoke',
                'old_effect' => 'allow', 'new_effect' => null, 'created_at' => time(),
            ));
        }
        return true;
    }

    public function hasRolePermission($projectId, $roleId, $permissionId)
    {
        return $this->db->table(self::ROLE_TABLE)
            ->eq('project_id', (int) $projectId)
            ->eq('role_id', (int) $roleId)
            ->eq('permission_id', (int) $permissionId)
            ->exists();
    }

    public function getUserEffect($projectId, $userId, $permissionId)
    {
        $row = $this->db->table(self::USER_TABLE)
            ->eq('project_id', (int) $projectId)
            ->eq('user_id', (int) $userId)
            ->eq('permission_id', (int) $permissionId)
            ->findOne();
        return $row ? $row['effect'] : null;
    }

    public function getModules()
    {
        return $this->db->table('plugin_permission_modules')->asc('id')->findAll();
    }

    public function findByCode($code)
    {
        return $this->db->table(self::TABLE)->eq('code', $code)->eq('is_active', 1)->findOne();
    }
}
