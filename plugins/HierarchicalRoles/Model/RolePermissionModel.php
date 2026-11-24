namespace Kanboard\Plugin\HierarchicalRoles\Model;

use Kanboard\Core\Base;

class RolePermissionModel extends Base
{
    public function getPermissionsByRole(int $roleId, int $projectId): array
    {
        return $this->db->table('plugin_role_permissions')
            ->eq('role_id', $roleId)
            ->eq('project_id', $projectId)
            ->findAll();
    }

    public function hasPermission(int $roleId, int $projectId, string $actionKey): bool
    {
        $subQuery = $this->db->table('plugin_permissions')
            ->eq('action_key', $actionKey)
            ->columns('id');

        return $this->db->table('plugin_role_permissions')
            ->eq('role_id', $roleId)
            ->eq('project_id', $projectId)
            ->in('permission_id', $subQuery)
            ->exists();
    }

    public function setPermissionsForRole(int $roleId, int $projectId, array $permissionIds): void
    {
        $this->db->table('plugin_role_permissions')
            ->eq('role_id', $roleId)
            ->eq('project_id', $projectId)
            ->remove();

        foreach ($permissionIds as $permId) {
            $this->db->table('plugin_role_permissions')->insert([
                'role_id' => $roleId,
                'permission_id' => $int = (int)$permId,
                'project_id' => $projectId,
                'created_at' => time(),
            ]);
        }
    }
}
