<?php
$taskId = isset($task['id']) ? (int) $task['id'] : 0;
if ($taskId <= 0) {
    return;
}
$requests = array();
try {
    $requests = $this->helper->requestHelper->getRequestsForTask($taskId);
} catch (Exception $e) {
    $requests = array();
}
if (empty($requests)) {
    return;
}
?>
<section class="accordion-section" id="task-request-links">
    <div class="accordion-title">
        <h3><i class="fa fa-hand-paper-o"></i> <?= t('Request links') ?></h3>
    </div>
    <div class="accordion-content">
        <ul class="task-request-link-list" style="list-style:none;padding:0;margin:0;">
            <?php foreach ($requests as $rq): ?>
                <li style="margin:6px 0;padding:8px 10px;background:#f5f7fa;border-radius:6px;">
                    <a href="<?= $this->url->href('RequestController', 'show', array('plugin' => 'RequestPlugin', 'request_id' => $rq['id'])) ?>">
                        <strong><?= $this->text->e($rq['reference']) ?></strong>
                        — <?= $this->text->e($rq['title']) ?>
                    </a>
                    <span class="task-request-status" style="margin-left:8px;color:#78909c;font-size:12px;">
                        <?= $this->text->e($rq['status']) ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
