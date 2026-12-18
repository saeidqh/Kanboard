<?php
namespace Kanboard\Plugin\TaskHold\Model;

use Kanboard\Core\Base;

class TaskHoldModel extends Base
{
    const TABLE = 'plugin_task_holds';
    public function getById($id)
    {
        return $this->db->table(self::TABLE)->eq('id',(int)$id)->findOne();
    }
    public function getByTask($taskId)
    {
        return $this->db->table(self::TABLE)->eq('task_id',(int)$taskId)->desc('created_at')->findAll();
    }
    public function releaseActiveByTask($taskId)
    {
        return $this->db->table(self::TABLE)->eq('task_id',(int)$taskId)->eq('is_active',1)
            ->update(array('is_active'=>0,'released_at'=>time()));
    }
    public function canReadHold($hold,$task)
    {
        if (!$this->userSession->isLogged() || !$task || !$hold) return false;
        $pid=(int)$hold['project_id'];
        if ((int)$task['project_id']!==$pid || !$this->helper->user->hasProjectAccess('TaskViewController','show',$pid)) return false;
        $uid=(int)$this->userSession->getId();
        if ($this->userSession->isAdmin() || (int)$task['owner_id']===$uid || (int)$task['creator_id']===$uid || (int)$hold['user_id']===$uid) return true;
        if (isset($this->container['helper']) && $this->helper->hierarchicalRoleHelper->isVirtualUser($pid,$uid)) return true;
        // Conservative: participant records follow the same project membership rules.
        try {
            return $this->db->table('plugin_task_participants')->eq('task_id',(int)$task['id'])->eq('user_id',$uid)->exists();
        } catch (\Throwable $e) { return false; }
    }
    public function getReport($projectId,$onlyActive,$fromTs,$toTs,array $allowed)
    {
        if (!$allowed) return array();
        $q=$this->db->table(self::TABLE)->in('project_id',$allowed)->desc('created_at');
        if ($projectId>0) $q->eq('project_id',(int)$projectId);
        if ($onlyActive) $q->eq('is_active',1);
        if ($fromTs) $q->gte('created_at',(int)$fromTs);
        if ($toTs) $q->lte('created_at',(int)$toTs);
        $rows=array();
        foreach ($q->findAll() as $r) {
            $task=$this->taskFinderModel->getById((int)$r['task_id']);
            if (!$this->canReadHold($r,$task)) continue;
            $user=$this->userModel->getById((int)$r['user_id']);
            $r['task_title']=$task['title']; $r['task_reference']=$task['reference'];
            $r['user_name']=$user ? $user['name'] : ''; $r['username']=$user ? $user['username'] : '#'.$r['user_id'];
            $r['duration_seconds']=max(0,((int)$r['released_at'] ?: time())-(int)$r['created_at']);
            $rows[]=$r;
        }
        return $rows;
    }
}
