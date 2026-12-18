<?php
namespace Kanboard\Plugin\TaskHold\Model;

use Kanboard\Model\TaskModel;
use Kanboard\Model\TaskPositionModel;

/**
 * Delegate ordinary moves. Hold boundary moves use one MariaDB transaction:
 * normalize native board positions, write native timestamps, and persist the
 * hold interval before commit. Dispatch the normal events only after commit.
 */
class HoldPositionModel extends TaskPositionModel
{
    private function isHold($column)
    {
        return is_array($column) && isset($column['title']) && strcasecmp(trim($column['title']), 'Hold') === 0;
    }

    private function isBoardSave()
    {
        return $this->userSession->isLogged() && $this->request->isPost() && $this->request->isAjax()
            && strcasecmp((string) $this->router->getController(), 'BoardAjaxController') === 0
            && strcasecmp((string) $this->router->getAction(), 'save') === 0
            && (string) $this->router->getPlugin() === '';
    }

    public function movePosition($project_id, $task_id, $column_id, $position, $swimlane_id = 0, $fire_events = true, $onlyOpen = true)
    {
        $project_id = (int) $project_id; $task_id = (int) $task_id;
        $column_id = (int) $column_id; $position = (int) $position; $swimlane_id = (int) $swimlane_id;
        if ($position < 1) return false;
        $task = $this->taskFinderModel->getById($task_id);
        $dst = $this->columnModel->getById($column_id);
        if (!$task || !$dst || (int) $task['project_id'] !== $project_id || (int) $dst['project_id'] !== $project_id) return false;
        $src = $this->columnModel->getById((int) $task['column_id']);
        $fromHold = $this->isHold($src); $toHold = $this->isHold($dst);
        if ($fromHold === $toHold) {
            return parent::movePosition($project_id, $task_id, $column_id, $position, $swimlane_id, $fire_events, $onlyOpen);
        }
        if ((int) $task['is_active'] !== TaskModel::STATUS_OPEN) return false;
        // Incoming Hold requires the real authenticated board request and its validated reason.
        $board = $this->isBoardSave();
        $body = $board ? $this->request->getJson() : array();
        $uid = (int) $this->userSession->getId();
        $reason = $toHold && isset($body['hold_reason']) && is_string($body['hold_reason']) ? (string) preg_replace('/^\s+|\s+$/u', '', trim($body['hold_reason'])) : '';
        if ($toHold && (!$board || !$uid || $reason === '' || mb_strlen($reason, 'UTF-8') > 2000)) return false;
        if ($board && (
            (int) ($body['task_id'] ?? 0) !== $task_id
            || (int) ($body['src_column_id'] ?? 0) !== (int) $task['column_id']
            || (int) ($body['dst_column_id'] ?? 0) !== $column_id
            || !$this->helper->user->hasProjectAccess('BoardAjaxController', 'save', $project_id)
            || !$this->helper->user->hasProjectAccess('TaskViewController', 'show', $project_id)
            || !$this->helper->projectRole->canMoveTask($project_id, (int) $task['column_id'], $column_id)
        )) return false;

        $pdo = $this->db->getConnection();
        $owns = false;
        try {
            if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME) !== 'mysql' || $pdo->inTransaction()) return false;
            if (!$pdo->beginTransaction()) return false;
            $owns = true;
            // Serialize Hold boundary changes in the same project; lock live task rows.
            $this->query($pdo, 'SELECT id FROM projects WHERE id=? FOR UPDATE', array($project_id))->fetch();
            $live = $this->query($pdo, 'SELECT * FROM tasks WHERE id=? AND project_id=? FOR UPDATE', array($task_id, $project_id))->fetch(\PDO::FETCH_ASSOC);
            if (!$live || (int) $live['is_active'] !== TaskModel::STATUS_OPEN || (int) $live['column_id'] !== (int) $task['column_id']) {
                throw new \RuntimeException('Task changed; reload.');
            }
            $oldCol = (int) $live['column_id']; $oldLane = (int) $live['swimlane_id'];
            $newLane = $swimlane_id ?: $oldLane;
            $liveCols = $this->query($pdo, 'SELECT id,title FROM columns WHERE project_id=? AND id IN (?,?) FOR UPDATE', array($project_id,$oldCol,$column_id))->fetchAll(\PDO::FETCH_ASSOC);
            $map = array(); foreach ($liveCols as $c) $map[(int)$c['id']] = $c;
            if (!isset($map[$oldCol],$map[$column_id]) || $this->isHold($map[$oldCol]) !== $fromHold || $this->isHold($map[$column_id]) !== $toHold)
                throw new \RuntimeException('Column changed; reload.');
            if (!$this->query($pdo,'SELECT id FROM swimlanes WHERE id=? AND project_id=?',array($newLane,$project_id))->fetch())
                throw new \RuntimeException('Invalid swimlane.');
            $now = time();
            $srcIds = $this->groupIds($pdo,$project_id,$oldCol,$oldLane,$task_id);
            $dstIds = $this->groupIds($pdo,$project_id,$column_id,$newLane,$task_id);
            $offset = min($position-1,count($dstIds));
            array_splice($dstIds,$offset,0,array($task_id));
            $this->writePositions($pdo,$srcIds,$oldCol,$oldLane,$project_id);
            $this->writePositions($pdo,$dstIds,$column_id,$newLane,$project_id);
            $this->query($pdo,'UPDATE tasks SET date_moved=?,date_modification=? WHERE id=? AND project_id=?',array($now,$now,$task_id,$project_id));
            // Release any stale active interval; then create exactly one new interval on entry.
            $this->query($pdo,'UPDATE plugin_task_holds SET released_at=?,is_active=0 WHERE task_id=? AND is_active=1',array($now,$task_id));
            if ($toHold) {
                $this->query($pdo,'INSERT INTO plugin_task_holds (task_id,project_id,column_id,user_id,title,description,created_at,released_at,is_active) VALUES (?,?,?,?,?,?,?,NULL,1)',array($task_id,$project_id,$column_id,$uid,mb_substr($reason,0,255,'UTF-8'),$reason,$now));
            }
            if (!$pdo->commit()) throw new \RuntimeException('Commit failed.');
            $owns = false;
        } catch (\Throwable $e) {
            if ($owns && $pdo->inTransaction()) $pdo->rollBack();
            $this->logger->error('TaskHold move: '.$e->getMessage());
            return false;
        }
        if ($fire_events) {
            // Same event names and payload shape as native TaskPositionModel.
            $changes = array('project_id'=>$project_id,'position'=>$offset+1,'column_id'=>$column_id,'swimlane_id'=>$newLane,
                'src_column_id'=>$oldCol,'dst_column_id'=>$column_id,'date_moved'=>$live['date_moved'],
                'recurrence_status'=>$live['recurrence_status'],'recurrence_trigger'=>$live['recurrence_trigger']);
            try {
                if ($oldLane !== $newLane) $this->taskEventJob->execute($task_id,array(TaskModel::EVENT_MOVE_SWIMLANE),$changes,$changes);
                $this->taskEventJob->execute($task_id,array(TaskModel::EVENT_MOVE_COLUMN),$changes,$changes);
            } catch (\Throwable $e) {
                $this->logger->error('TaskHold event after commit: '.$e->getMessage());
            }
        }
        return true;
    }

    public function moveBottom($project_id, $task_id, $swimlane_id, $column_id)
    {
        $task = $this->taskFinderModel->getById((int)$task_id);
        $dst = $this->columnModel->getById((int)$column_id);
        if (!$task || !$dst) return false;
        $src = $this->columnModel->getById((int)$task['column_id']);
        if ($this->isHold($src) !== $this->isHold($dst)) {
            return $this->movePosition($project_id,$task_id,$column_id,PHP_INT_MAX,$swimlane_id);
        }
        return parent::moveBottom($project_id,$task_id,$swimlane_id,$column_id);
    }

    private function query($pdo,$sql,$params)
    {
        $stmt = $pdo->prepare($sql);
        if (!$stmt || !$stmt->execute($params)) throw new \RuntimeException('Database operation failed.');
        return $stmt;
    }
    private function groupIds($pdo,$project,$column,$lane,$exclude)
    {
        return $this->query($pdo,'SELECT id FROM tasks WHERE project_id=? AND column_id=? AND swimlane_id=? AND is_active=1 AND id<>? ORDER BY position,id FOR UPDATE',array($project,$column,$lane,$exclude))->fetchAll(\PDO::FETCH_COLUMN);
    }
    private function writePositions($pdo,$ids,$column,$lane,$project)
    {
        foreach ($ids as $i=>$id) {
            $this->query($pdo,'UPDATE tasks SET position=?,column_id=?,swimlane_id=? WHERE id=? AND project_id=?',array($i+1,$column,$lane,$id,$project));
        }
    }
}
