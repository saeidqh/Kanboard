<?php
namespace Kanboard\Plugin\TaskHold\Controller;

use Kanboard\Controller\BaseController;
use Kanboard\Core\Controller\AccessForbiddenException;

class TaskHoldController extends BaseController
{
    public function show()
    {
        $hold = $this->taskHoldModel->getById($this->request->getIntegerParam('hold_id'));
        if (!$hold) { $this->response->status(404); return; }
        $task = $this->taskFinderModel->getById($hold['task_id']);
        if (!$this->taskHoldModel->canReadHold($hold, $task)) throw new AccessForbiddenException();
        $user = $this->userModel->getById($hold['user_id']);
        $this->response->html($this->helper->layout->app('TaskHold:hold/show',array('title'=>t('Hold reason'),'hold'=>$hold,'task'=>$task,'user'=>$user)));
    }
    public function report()
    {
        if ($this->request->isPost()) $this->checkCSRFForm();
        $values = $this->request->getValues();
        $id = isset($values['project_id']) ? (int)$values['project_id'] : $this->request->getIntegerParam('project_id',0);
        $only = !empty($values['only_active']) || $this->request->getStringParam('only_active') === '1';
        $from = isset($values['from_date']) ? (string)$values['from_date'] : $this->request->getStringParam('from_date','');
        $to = isset($values['to_date']) ? (string)$values['to_date'] : $this->request->getStringParam('to_date','');
        $projects = array();
        foreach ($this->projectModel->getAll() as $p) {
            if ($this->helper->user->hasProjectAccess('TaskViewController','show',(int)$p['id'])) $projects[]=$p;
        }
        $ids = array_map(function($p){return (int)$p['id'];},$projects);
        if ($id && !in_array($id,$ids,true)) throw new AccessForbiddenException();
        $rows = $this->taskHoldModel->getReport($id,$only,$this->parseDate($from,false),$this->parseDate($to,true),$ids);
        $this->response->html($this->helper->layout->app('TaskHold:report/index',array(
            'title'=>t('Hold report'),'rows'=>$rows,'projects'=>$projects,
            'filters'=>array('project_id'=>$id,'only_active'=>$only?1:0,'from_date'=>$from,'to_date'=>$to)
        )));
    }
    private function parseDate($value,$end)
    {
        $value=trim(str_replace('.','/',$value));
        if (!preg_match('/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})$/',$value,$m) || !checkdate((int)$m[2],(int)$m[3],(int)$m[1])) return null;
        return mktime($end?23:0,$end?59:0,$end?59:0,(int)$m[2],(int)$m[3],(int)$m[1]);
    }
}
