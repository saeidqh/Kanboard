<?php
$taskId = isset($task['id']) ? (int) $task['id'] : 0;
if ($taskId <= 0) {
    return;
}
if (!empty($GLOBALS['hr_request_links_done'])) {
    return;
}
$GLOBALS['hr_request_links_done'] = true;

$requests = array();
try {
    $requests = $this->helper->requestHelper->getRequestsForTask($taskId);
} catch (Exception $e) {
    $requests = array();
}
?>
<details class="accordion-section" open>
    <summary class="accordion-title">
        <h3><i class="fa fa-hand-paper-o"></i> <?= t('Request links') ?></h3>
    </summary>
    <div class="accordion-content">
        <?php if (empty($requests)): ?>
            <p class="alert alert-info" style="margin:0;"><?= t('No requests linked to this task yet.') ?></p>
        <?php else: ?>
            <ul class="task-request-link-list" style="list-style:none;padding:0;margin:0;">
                <?php foreach ($requests as $rq): ?>
                    <li class="task-request-link-item">
                        <a href="<?= $this->url->href('RequestController', 'show', array('plugin' => 'RequestPlugin', 'request_id' => $rq['id'])) ?>">
                            <strong><?= $this->text->e($rq['reference']) ?></strong>
                            — <?= $this->text->e($rq['title']) ?>
                        </a>
                        <span class="task-request-meta">
                            <?= $this->text->e(isset($rq['request_type']) ? $rq['request_type'] : '') ?>
                            · <?= $this->text->e($rq['status']) ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</details>
