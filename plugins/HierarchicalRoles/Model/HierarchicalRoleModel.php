<?php

namespace Kanboard\Plugin\HierarchicalRoles\Model;

use Kanboard\Core\Base;

/**
 * UPDATED: supports is_virtual column.
 * Replace plugins/HierarchicalRoles/Model/HierarchicalRoleModel.php with this file.
 */
class HierarchicalRoleModel extends Base
{
    const TABLE = 'plugin_hierarchical_roles';

    public function getById($id)
    {
        return $this->db->table(self::TABLE)->eq('id', $id)->findOne();
    }

    public function getAllByProject($projectId)
    {
        return $this->db->table(self::TABLE)
            ->eq('project_id', $projectId)
            ->asc('level')
            ->asc('position')
            ->asc('title')
            ->findAll();
    }

    public function getTree($projectId)
    {
        $roles = $this->getAllByProject($projectId);
        return $this->buildTree($roles);
    }

    private function buildTree(array $roles, $parentId = null)
    {
        $branch = array();

        foreach ($roles as $role) {
            $roleParent = $role['parent_id'] === null || $role['parent_id'] === '' ? null : (int) $role['parent_id'];
            $compareParent = $parentId === null ? null : (int) $parentId;

            if ($roleParent === $compareParent) {
                $children = $this->buildTree($roles, $role['id']);
                $role['children'] = $children;
                $branch[] = $role;
            }
        }

        return $branch;
    }

    public function create(array $values)
    {
        $now = time();
        $parentId = !empty($values['parent_id']) ? (int) $values['parent_id'] : null;
        $level = 1;

        if ($parentId) {
            $parent = $this->getById($parentId);
            if ($parent) {
                $level = (int) $parent['level'] + 1;
            }
        }

        $isVirtual = !empty($values['is_virtual']) ? 1 : 0;
        $canForward = !empty($values['can_forward']) ? 1 : 0;
        $isCanonical = !empty($values['is_canonical']) ? 1 : 0;
        $relatedRoleId = !empty($values['related_role_id']) ? (int) $values['related_role_id'] : null;
        $isCanonical = !empty($values['is_canonical']) ? 1 : 0;
        $relatedRoleId = !empty($values['related_role_id']) ? (int) $values['related_role_id'] : null;

        $departmentId = !empty($values['department_id']) ? (int) $values['department_id'] : null;

        return $this->db->table(self::TABLE)->persist(array(
            'project_id'      => (int) $values['project_id'],
            'department_id'   => $departmentId,
            'title'           => trim($values['title']),
            'parent_id'       => $parentId,
            'level'           => $level,
            'description'     => isset($values['description']) ? $values['description'] : null,
            'position'        => isset($values['position']) ? (int) $values['position'] : 0,
            'is_virtual'      => $isVirtual,
            'can_forward'     => $canForward,
            'is_canonical'    => $isCanonical,
            'related_role_id' => $relatedRoleId,
            'created_at'      => $now,
            'updated_at'      => $now,
        ));
    }

    public function update(array $values)
    {
        $id = (int) $values['id'];
        $parentId = !empty($values['parent_id']) ? (int) $values['parent_id'] : null;

        if ($parentId && $this->isDescendant($id, $parentId)) {
            return false;
        }

        $level = 1;
        if ($parentId) {
            $parent = $this->getById($parentId);
            if ($parent) {
                $level = (int) $parent['level'] + 1;
            }
        }

        $isVirtual = !empty($values['is_virtual']) ? 1 : 0;
        $canForward = !empty($values['can_forward']) ? 1 : 0;
        $isCanonical = !empty($values['is_canonical']) ? 1 : 0;
        $relatedRoleId = !empty($values['related_role_id']) ? (int) $values['related_role_id'] : null;

        $departmentId = !empty($values['department_id']) ? (int) $values['department_id'] : null;

        $result = $this->db->table(self::TABLE)->eq('id', $id)->update(array(
            'title'       => trim($values['title']),
            'parent_id'   => $parentId,
            'level'       => $level,
            'description' => isset($values['description']) ? $values['description'] : null,
            'position'    => isset($values['position']) ? (int) $values['position'] : 0,
            'is_virtual'      => $isVirtual,
            'can_forward'     => $canForward,
            'is_canonical'    => $isCanonical,
            'related_role_id' => $relatedRoleId,
            'department_id'   => $departmentId,
            'updated_at'  => time(),
        ));

        $this->recalculateLevels($id, $level);

        return $result;
    }

    private function recalculateLevels($parentId, $parentLevel)
    {
        $children = $this->db->table(self::TABLE)->eq('parent_id', $parentId)->findAll();
        foreach ($children as $child) {
            $newLevel = $parentLevel + 1;
            $this->db->table(self::TABLE)->eq('id', $child['id'])->update(array(
                'level' => $newLevel,
                'updated_at' => time(),
            ));
            $this->recalculateLevels($child['id'], $newLevel);
        }
    }

    public function remove($id)
    {
        $role = $this->getById($id);
        if (!$role) {
            return false;
        }

        $this->db->table(self::TABLE)
            ->eq('parent_id', $id)
            ->update(array('parent_id' => $role['parent_id']));

        $this->db->table('plugin_hierarchical_role_users')->eq('role_id', $id)->remove();
        $this->db->table('plugin_role_access')->eq('role_id', $id)->remove();

        return $this->db->table(self::TABLE)->eq('id', $id)->remove();
    }

    public function getDescendantIds($roleId)
    {
        $ids = array();
        $this->collectDescendants($roleId, $ids);
        return $ids;
    }

    private function collectDescendants($roleId, array &$ids)
    {
        $children = $this->db->table(self::TABLE)->eq('parent_id', $roleId)->findAllByColumn('id');
        foreach ($children as $childId) {
            $ids[] = (int) $childId;
            $this->collectDescendants($childId, $ids);
        }
    }

    public function isDescendant($roleId, $possibleDescendant)
    {
        $descendants = $this->getDescendantIds($roleId);
        return in_array((int) $possibleDescendant, $descendants, true);
    }

    public function getListForDropdown($projectId, $excludeId = null)
    {
        $roles = $this->getAllByProject($projectId);
        $list = array('' => t('No parent (Level 1)'));

        foreach ($roles as $role) {
            if ($excludeId && (int) $role['id'] === (int) $excludeId) {
                continue;
            }
            $prefix = str_repeat('— ', max(0, (int) $role['level'] - 1));
            $virtual = !empty($role['is_virtual']) ? ' [V]' : '';
            $list[$role['id']] = $prefix . $role['title'] . ' (L' . $role['level'] . ')' . $virtual;
        }

        return $list;
    }
}
