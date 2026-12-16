<?php
namespace Kanboard\Plugin\ManualProgress\Helper;
use Kanboard\Core\Base;

class ProgressPermissionHelper extends Base
{
    public function privileged(array $task, $uid)
    {
        if ($uid <= 0) return false;
        if ($this->userSession->isAdmin()) return true;
        $roles = $this->db->table('plugin_hierarchical_role_users')->eq('project_id', (int)$task['project_id'])->eq('user_id', $uid)->findAll();
        foreach ($roles as $role) {
            if ($this->db->table('plugin_hierarchical_roles')->eq('id', (int)$role['role_id'])->eq('project_id', (int)$task['project_id'])->eq('is_virtual', 1)->findOne()) return true;
        }
        return false;
    }
    public function hop(array $task)
    {
        return $this->db->table('plugin_transfer_log')->eq('entity_type', 'task')->eq('entity_id', (int)$task['id'])->eq('is_undone', 0)->in('action', array('assign','forward'))->desc('id')->findOne();
    }
    public function canSelf(array $task, $uid)
    {
        return $uid > 0 && ((int)$task['owner_id'] === (int)$uid || $this->privileged($task, $uid));
    }
    public function canAccept(array $task, $uid)
    {
        if ($uid <= 0) return false;
        if ($this->privileged($task, $uid)) return true;
        if ((int)$task['owner_id'] <= 0) return false;
        $hop = $this->hop($task);
        if ($hop) return (int)$hop['to_user_id'] === (int)$task['owner_id'] && (int)$hop['from_user_id'] === (int)$uid;
        return (int)$task['creator_id'] === (int)$uid;
    }
}
