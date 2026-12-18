<div class="page-header"><h2><?= t('Delete attachment') ?></h2></div>
<div class="panel req-delete-confirm">
    <p><strong><?= $this->text->e($attachment['filename']) ?></strong></p>
    <p><?= t('This attachment will no longer be visible or downloadable. Its record and stored file will be retained.') ?></p>
    <form method="post" action="<?= $this->url->href('RequestController', 'deleteAttachment', array('plugin' => 'RequestPlugin', 'attachment_id' => $attachment['id'])) ?>">
        <?= $this->form->csrf() ?>
        <a class="btn" href="<?= $this->url->href('RequestController', 'show', array('plugin' => 'RequestPlugin', 'request_id' => $request['id'])) ?>"><?= t('Cancel') ?></a>
        <button type="submit" class="btn btn-red"><?= t('Confirm deletion') ?></button>
    </form>
</div>
