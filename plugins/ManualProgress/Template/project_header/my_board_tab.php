<?php
$url = $this->url->href('MyBoardController', 'show', array('plugin' => 'ManualProgress'));
?>
<li>
    <a href="<?= $url ?>" class="view-board mp-myboard-tab" title="<?= t('My Board — all projects') ?>">
        <i class="fa fa-th-large"></i> <?= t('My Board') ?>
    </a>
</li>
