<?php
$pending = array();
try {
    $ids = $this->taskHoldModel->getPendingTaskIdsForUser($this->userSession->getId());
    foreach ($ids as $tid) {
        $t = $this->taskFinderModel->getById($tid);
        if ($t) {
            $pending[] = array(
                'id' => (int) $t['id'],
                'project_id' => (int) $t['project_id'],
                'title' => $t['title'],
                'form_url' => $this->url->href('TaskHoldController', 'form', array(
                    'plugin' => 'TaskHold',
                    'task_id' => $t['id'],
                    'project_id' => $t['project_id'],
                )),
                'cancel_url' => $this->url->href('TaskHoldController', 'cancel', array(
                    'plugin' => 'TaskHold',
                    'task_id' => $t['id'],
                    'project_id' => $t['project_id'],
                )),
            );
        }
    }
} catch (Exception $e) {
    $pending = array();
}
$pendingEndpoint = $this->url->href('TaskHoldController', 'pending', array('plugin' => 'TaskHold'));
?>
<span id="th-pending-endpoint" data-url="<?= $this->text->e($pendingEndpoint) ?>" style="display:none"></span>
<script>
window.TaskHoldPending = <?= json_encode($pending, JSON_UNESCAPED_UNICODE) ?>;
</script>
