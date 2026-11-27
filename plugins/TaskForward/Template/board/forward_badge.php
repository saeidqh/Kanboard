<?php
// Optional: silent if chain model missing. No visible junk on card.
try {
    if (!isset($this->app->taskForwardChainModel) && !isset($this->task->taskForwardChainModel)) {
        return;
    }
    $model = isset($this->app->taskForwardChainModel)
        ? $this->app->taskForwardChainModel
        : $this->task->taskForwardChainModel;
    $chain = $model->getChainForTask($task['id']);
    $count = is_array($chain) ? count($chain) : 0;
    if ($count > 0):
?>
<span class="tf-board-badge" title="<?= t('Forwarded %d time(s)', $count) ?>">↻<?= (int) $count ?></span>
<?php
    endif;
} catch (Exception $e) {
}
?>
