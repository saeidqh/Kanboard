<?php
/**
 * Permanent Request shortcut next to the project / board selector.
 * Renders only when the dedicated board-selector hook fires.
 */
?>
<a href="<?= $this->url->href('RequestController', 'inbox', array('plugin' => 'RequestPlugin')) ?>"
   class="ppn-top-request-btn"
   title="<?= t('My Requests') ?>">
    <i class="fa fa-inbox" aria-hidden="true"></i>
    <span><?= t('Requests') ?></span>
</a>
