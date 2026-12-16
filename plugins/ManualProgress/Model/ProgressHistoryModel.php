<?php
namespace Kanboard\Plugin\ManualProgress\Model;

use Kanboard\Core\Base;
use Kanboard\Plugin\ManualProgress\Plugin;

class ProgressHistoryModel extends Base
{
    public function saveProgress(array $task, $type, $pct, $uid)
    {
        if (!in_array($type, array('self', 'accept'), true) || $pct < 0 || $pct > 100) {
            return false;
        }
        $taskId = (int) $task['id'];
        $connection = $this->db->getConnection();
        if ($connection->inTransaction()) {
            error_log('ManualProgress: unexpected active transaction');
            return false;
        }
        try {
            $this->db->startTransaction();
            $lock = $this->db->execute('SELECT id FROM tasks WHERE id = ? FOR UPDATE', array($taskId));
            if (!$lock || !$lock->fetchColumn()) {
                throw new \RuntimeException('Task not found');
            }
            $task = $this->taskFinderModel->getById($taskId);
            $policy = $this->helper->progressPermission;
            if (!$task || !($type === 'self' ? $policy->canSelf($task, $uid) : $policy->canAccept($task, $uid))) {
                throw new \RuntimeException('Not allowed');
            }
            $key = $type === 'self' ? Plugin::META_PROGRESS : Plugin::META_ACCEPT;
            $old = Plugin::readMetadata($this->taskMetadataModel, $taskId, $key);
            $hop = $policy->hop($task);
            $values = array($key => (string) $pct);
            if ($type === 'accept') {
                $u = $this->userModel->getById($uid);
                $values[Plugin::META_ACCEPT_BY] = (string) $uid;
                $values[Plugin::META_ACCEPT_BY_NAME] = $u ? (!empty($u['name']) ? $u['name'] : $u['username']) : '';
            }
            $timestamp = time();
            foreach ($values as $name => $value) {
                $statement = $this->db->execute(
                    'INSERT INTO task_has_metadata (task_id, name, value, changed_by, changed_on) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value), changed_by = VALUES(changed_by), changed_on = VALUES(changed_on)',
                    array($taskId, $name, $value, $uid, $timestamp)
                );
                if (!$statement) {
                    throw new \RuntimeException('Metadata write failed: '.$name);
                }
            }
            if (!$this->db->table('plugin_manual_progress_history')->insert(array(
                'task_id' => $taskId,
                'project_id' => (int) $task['project_id'],
                'user_id' => $uid,
                'progress_type' => $type,
                'old_value' => $old === null || $old === '' ? null : (int) $old,
                'new_value' => $pct,
                'transfer_id' => $hop ? (int) $hop['id'] : null,
            ))) {
                throw new \RuntimeException('History write failed');
            }
            if (!$connection->inTransaction()) {
                throw new \RuntimeException('Transaction unexpectedly closed');
            }
            $this->db->closeTransaction();
            return true;
        } catch (\Throwable $e) {
            $this->db->cancelTransaction();
            error_log('ManualProgress save failed (task '.$taskId.', type '.$type.'): '.$e->getMessage());
            return false;
        }
    }
}
