<?php
$types = isset($types) ? $types : array();
$sourceTaskId = !empty($source_task_id) ? (int)$source_task_id : 0;
$fixedProjectId = !empty($fixed_project_id) ? (int)$fixed_project_id : 0;
?>
<div class="req-modal req-type-picker">
    <div class="req-modal-header req-header-picker">
        <h2><?= t('New Request') ?></h2>
        <p class="req-modal-sub"><?= t('Choose a request type to open the form') ?></p>
    </div>
    <div class="req-type-grid">
        <?php foreach ($types as $type): ?>
            <?php
            $url = $this->url->href('RequestController', 'form', array(
                'plugin' => 'RequestPlugin',
                'type' => $type['code'],
                'task_id' => $sourceTaskId,
                'project_id' => $fixedProjectId,
                'modal' => 1,
            ));
            $color = array(
                'project' => 'blue', 'document' => 'teal', 'technical' => 'purple',
                'risk' => 'orange', 'issue' => 'red', 'other' => 'gray',
            );
            $c = isset($color[$type['code']]) ? $color[$type['code']] : 'gray';
            ?>
            <a href="<?= $url ?>" class="req-type-card req-type-<?= $this->text->e($c) ?> js-modal-large"
               data-replace-modal="1">
                <span class="req-type-title"><?= $this->text->e($type['title']) ?></span>
                <span class="req-type-desc"><?= $this->text->e($type['description']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</div>
