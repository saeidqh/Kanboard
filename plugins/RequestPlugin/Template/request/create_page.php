<div class="req-fullpage-wrap">
<?php
echo $this->render('RequestPlugin:request/create', array(
    'types' => isset($types) ? $types : array(),
    'source_task_id' => isset($source_task_id) ? $source_task_id : 0,
    'fixed_project_id' => isset($fixed_project_id) ? $fixed_project_id : 0,
));
?>
</div>
