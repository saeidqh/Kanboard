<div class="req-fullpage-wrap">
<?php
// Re-render same form fragment inside a centered shell (non-AJAX fallback)
echo $this->render('RequestPlugin:request/form', array(
    'type' => isset($type) ? $type : array(),
    'dimensions' => isset($dimensions) ? $dimensions : array(),
    'levels' => isset($levels) ? $levels : array(),
    'role_targets' => isset($role_targets) ? $role_targets : array(),
    'source_task_id' => isset($source_task_id) ? $source_task_id : 0,
    'fixed_project_id' => isset($fixed_project_id) ? $fixed_project_id : 0,
    'projects' => isset($projects) ? $projects : array(),
    'values' => isset($values) ? $values : array(),
    'errors' => isset($errors) ? $errors : array(),
    'document_types' => $document_types ?? array(),
    'areas' => $areas ?? array(),
    'disciplines' => $disciplines ?? array(),
    'departments' => $departments ?? array(),
));
?>
</div>
