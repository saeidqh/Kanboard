<?php
namespace Kanboard\Plugin\RequestPlugin\Model;

use Kanboard\Core\Base;

/**
 * Shared transfer history for tasks (and usable for requests).
 * Table: plugin_transfer_log
 */
class TransferLogModel extends Base
{
    const TABLE = 'plugin_transfer_log';

    public function log($entityType, $entityId, $action, $fromUserId, $toUserId, $fromRoleId = null, $toRoleId = null, $note = null)
    {
        return $this->db->table(self::TABLE)->persist(array(
            'entity_type'  => $entityType,
            'entity_id'    => (int) $entityId,
            'action'       => $action,
            'from_user_id' => $fromUserId ? (int) $fromUserId : null,
            'to_user_id'   => $toUserId ? (int) $toUserId : null,
            'from_role_id' => $fromRoleId ? (int) $fromRoleId : null,
            'to_role_id'   => $toRoleId ? (int) $toRoleId : null,
            'is_undone'    => 0,
            'undone_by'    => null,
            'undone_at'    => null,
            'note'         => $note,
            'created_at'   => time(),
        ));
    }

    /**
     * Last active (not undone) assign/forward hop for entity.
     */
    public function getLastActiveHop($entityType, $entityId)
    {
        return $this->db->table(self::TABLE)
            ->eq('entity_type', $entityType)
            ->eq('entity_id', (int) $entityId)
            ->eq('is_undone', 0)
            ->in('action', array('assign', 'forward'))
            ->desc('id')
            ->findOne();
    }

    public function markUndone($hopId, $byUserId)
    {
        return $this->db->table(self::TABLE)->eq('id', (int) $hopId)->update(array(
            'is_undone' => 1,
            'undone_by' => (int) $byUserId,
            'undone_at' => time(),
        ));
    }

    public function countActiveHops($entityType, $entityId)
    {
        return $this->db->table(self::TABLE)
            ->eq('entity_type', $entityType)
            ->eq('entity_id', (int) $entityId)
            ->eq('is_undone', 0)
            ->in('action', array('assign', 'forward'))
            ->count();
    }
}
