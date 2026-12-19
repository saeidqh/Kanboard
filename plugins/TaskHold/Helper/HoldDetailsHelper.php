<?php
namespace Kanboard\Plugin\TaskHold\Helper;

use Kanboard\Core\Base;

/**
 * Template-facing helper: Kanboard Template exposes registered helpers,
 * NOT arbitrary services in the DI container.
 */
class HoldDetailsHelper extends Base
{
    public function history(array $task)
    {
        if (empty($task['id']) || empty($task['project_id'])
            || !$this->userSession->isLogged()
            || strtolower($this->router->getAction()) === 'readonly') {
            return null;
        }
        try {
            if (!$this->helper->user->hasProjectAccess('TaskViewController', 'show', (int)$task['project_id'])) {
                return null;
            }
            $rows = array();
            foreach ($this->taskHoldModel->getByTask((int)$task['id']) as $hold) {
                if (!$this->taskHoldModel->canReadHold($hold, $task)) {
                    continue;
                }
                $person = null;
                try {
                    $person = $this->userModel->getById((int)$hold['user_id']);
                } catch (\Throwable $e) {
                    error_log('TaskHold: cannot load actor for hold #'.(int)$hold['id']);
                }
                $hold['_actor_label'] = !empty($person)
                    ? (!empty($person['name']) ? $person['name'] : $person['username'])
                    : '#'.(int)$hold['user_id'];
                $rows[] = $hold;
            }
            return array('rows' => $rows, 'unavailable' => false);
        } catch (\Throwable $e) {
            error_log('TaskHold: history unavailable for task #'.(int)$task['id'].': '.$e->getMessage());
            return array('rows' => array(), 'unavailable' => true);
        }
    }
}
