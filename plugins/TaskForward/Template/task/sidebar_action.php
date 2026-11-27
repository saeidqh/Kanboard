<?php
$canForward = false;
try {
    $canForward = $this->helper->hierarchicalRoleHelper->canForwardTask($task['project_id']);
} catch (Exception $e) {
    try { $canForward = $this->user->isAdmin(); } catch (Exception $e2) {}
}
if (!$canForward) {
    return;
}
?>
<li>
    <?= $this->modal->medium(
        'share-alt',
        t('Forward task'),
        'TaskForwardController',
        'show',
        array('plugin' => 'TaskForward', 'task_id' => $task['id'], 'project_id' => $task['project_id'])
    ) ?>
</li>
