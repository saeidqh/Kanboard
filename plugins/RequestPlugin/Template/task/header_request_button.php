<?php
/* Fallback Request button on details first column when ManualProgress chip is not updated */
if (!empty($GLOBALS['hr_request_btn_rendered'])) {
    return;
}
/* Only render minimal spacer button if priority_chip already has Request - skip duplicate via CSS class presence check in JS */
?>
