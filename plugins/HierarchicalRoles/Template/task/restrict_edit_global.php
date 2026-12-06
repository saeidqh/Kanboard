<?php
if (empty($task) || !is_array($task)) {
    return;
}
try {
    $h = new \Kanboard\Plugin\HierarchicalRoles\Helper\HierarchicalRoleHelper($this->container);
    if ($h->canEditTaskContent($task)) {
        return;
    }
} catch (Exception $e) {
    return;
}
if (empty($GLOBALS['hr_restrict_marker_done'])) {
    $GLOBALS['hr_restrict_marker_done'] = true;
    echo '<div id="hr-restrict-task" hidden data-hr-restrict="1" aria-hidden="true"></div>';
}
