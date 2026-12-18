<?php $rq = $request; ?>
<div class="page-header"><h2><?= t('Delete request') ?></h2></div>
<div class="panel req-delete-confirm">
    <div class="req-delete-confirm-heading">
        <span class="req-delete-icon"><i class="fa fa-trash-o" aria-hidden="true"></i></span>
        <div>
            <strong><?= $this->text->e($rq['reference']) ?></strong>
            <h3><?= $this->text->e($rq['title']) ?></h3>
        </div>
    </div>
    <p><?= t('This request will be removed from normal lists and linked-request counts. Its history and attachments will be retained.') ?></p>
    <?php if (!empty($rq['linked_task_id'])): ?>
        <p class="alert"><?= t('The linked task will not be deleted.') ?> #<?= (int) $rq['linked_task_id'] ?></p>
    <?php endif ?>
    <form method="post" action="<?= $this->url->href('RequestController', 'delete', array('plugin' => 'RequestPlugin', 'request_id' => $rq['id'])) ?>">
        <?= $this->form->csrf() ?>
        <div class="req-delete-confirm-actions">
            <a class="btn" href="<?= $this->url->href('RequestController', 'show', array('plugin' => 'RequestPlugin', 'request_id' => $rq['id'])) ?>"><?= t('Cancel') ?></a>
            <button type="submit" class="btn btn-red"><i class="fa fa-trash-o" aria-hidden="true"></i> <?= t('Confirm deletion') ?></button>
        </div>
    </form>
</div>
