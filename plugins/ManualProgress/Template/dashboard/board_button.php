<?php
/**
 * Board shortcut on each dashboard project row.
 * Hook: template:dashboard:project:after-title
 */
if (empty($project['id'])) {
    return;
}
$boardUrl = $this->url->href('BoardViewController', 'show', array('project_id' => $project['id']));
?>
<a class="mp-board-btn"
   href="<?= $boardUrl ?>"
   title="<?= t('Open board') ?>: <?= $this->text->e($project['name']) ?>">
    <i class="fa fa-columns" aria-hidden="true"></i>
    <span><?= t('Board') ?></span>
</a>
