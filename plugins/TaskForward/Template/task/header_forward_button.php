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
$url = $this->url->href('TaskForwardController', 'show', array(
    'plugin' => 'TaskForward',
    'task_id' => $task['id'],
    'project_id' => $task['project_id'],
));
?>
<li class="tf-forward-inline-li">
    <a href="<?= $url ?>" class="tf-btn-forward js-modal-medium" title="<?= t('Forward task') ?>">
        <i class="fa fa-share-alt" aria-hidden="true"></i>
        <?= t('Forward') ?>
    </a>
</li>
