<?php

namespace Kanboard\Plugin\SubtaskCompletion\Model;

use Kanboard\Core\Base;
use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Model\SubtaskModel;
use Kanboard\Model\TaskModel;

class CompletionModel extends Base
{
    /**
     * Done and Reopen both use the native status, without changing the parent.
     * Reopen returns the completed subtask to Todo, preserving spent time and
     * leaving the timer stopped until explicitly started again.
     * MySQL/MariaDB: hold a row lock while checking and writing the live record.
     * Send the standard subtask activity event only after a successful commit.
     */
    public function complete(array $task, $subtaskId)
    {
        return $this->changeStatus($task, $subtaskId, false);
    }

    public function reopen(array $task, $subtaskId)
    {
        return $this->changeStatus($task, $subtaskId, true);
    }

    private function changeStatus(array $task, $subtaskId, $reopening)
    {
        $subtaskId = (int) $subtaskId;
        $uid = (int) $this->userSession->getId();
        $pdo = $this->db->getConnection();
        $ownsTransaction = false;
        $changed = false;
        $values = array(
            'id' => $subtaskId,
            'task_id' => (int) $task['id'],
            'status' => $reopening ? SubtaskModel::STATUS_TODO : SubtaskModel::STATUS_DONE,
        );

        try {
            if ($pdo->inTransaction()) {
                throw new \RuntimeException('Unexpected pre-existing transaction.');
            }
            if (! $pdo->beginTransaction()) {
                throw new \RuntimeException('Unable to begin transaction.');
            }
            $ownsTransaction = true;

            $driver = $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);
            $lock = in_array($driver, array('mysql', 'pgsql'), true) ? ' FOR UPDATE' : '';

            // Lock and verify the live parent project/status, then the selected subtask.
            $stmt = $pdo->prepare('SELECT id, project_id, is_active FROM tasks WHERE id = ?'.$lock);
            if (! $stmt || ! $stmt->execute(array((int) $task['id']))) {
                throw new \RuntimeException('Task lookup failed.');
            }
            $liveTask = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (! $liveTask || (int) $liveTask['project_id'] !== (int) $task['project_id']
                || (int) $liveTask['is_active'] !== TaskModel::STATUS_OPEN) {
                throw new AccessForbiddenException();
            }

            $stmt = $pdo->prepare('SELECT id, task_id, user_id, status FROM subtasks WHERE id = ? AND task_id = ?'.$lock);
            if (! $stmt || ! $stmt->execute(array($subtaskId, (int) $task['id']))) {
                throw new \RuntimeException('Subtask lookup failed.');
            }
            $live = $stmt->fetch(\PDO::FETCH_ASSOC);
            $allowed = $live && ($reopening
                ? $this->helper->subtaskCompletion->canReopen($liveTask, $live)
                : $this->helper->subtaskCompletion->canComplete($liveTask, $live));
            if (! $allowed) {
                throw new AccessForbiddenException();
            }

            // Both operations are idempotent. Reopen never resets an already
            // active subtask. A stale running timer, if present on transition,
            // is closed for this assignee without discarding any spent time.
            $wasDone = (int) $live['status'] === SubtaskModel::STATUS_DONE;
            if ($reopening ? $wasDone : ! $wasDone) {
                if ($this->subtaskTimeTrackingModel->hasTimer($subtaskId, $uid)
                    && ! $this->subtaskTimeTrackingModel->logEndTime($subtaskId, $uid)) {
                    throw new \RuntimeException('Failed to stop the active timer.');
                }
                // Use the native update method and leave event dispatch until after commit.
                if (! $this->subtaskModel->update($values, false)) {
                    throw new \RuntimeException('Subtask status update failed.');
                }
                $changed = true;
            }

            if (! $pdo->inTransaction() || ! $pdo->commit()) {
                throw new \RuntimeException('Could not commit subtask completion.');
            }
            $ownsTransaction = false;
        } catch (AccessForbiddenException $e) {
            if ($ownsTransaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        } catch (\Throwable $e) {
            if ($ownsTransaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $this->logger->error('SubtaskCompletion: '.$e->getMessage());
            return false;
        }

        if ($changed) {
            try {
                $this->queueManager->push($this->subtaskEventJob->withParams(
                    $subtaskId,
                    array(SubtaskModel::EVENT_CREATE_UPDATE, SubtaskModel::EVENT_UPDATE),
                    $values
                ));
            } catch (\Throwable $e) {
                // The database is already committed: report a notification error in logs.
                $this->logger->error('SubtaskCompletion event: '.$e->getMessage());
            }
        }

        return true;
    }
}
