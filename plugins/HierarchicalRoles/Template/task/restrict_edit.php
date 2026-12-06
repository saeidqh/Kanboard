<?php
/**
 * Marker only – actual hide is CSS/JS (CSP-safe external assets).
 * Server enforcement: canUpdateTask + RestrictedTaskStatusModel::close
 */
$can = true;
try {
    if (!empty($task) && is_array($task)) {
        $h = new \Kanboard\Plugin\HierarchicalRoles\Helper\HierarchicalRoleHelper($this->container);
        $can = $h->canEditTaskContent($task);
    }
} catch (Exception $e) {
    $can = empty($task) ? true : false;
}
if ($can) {
    return;
}
?>
<div id="hr-restrict-task" hidden data-hr-restrict="1" aria-hidden="true"></div>
