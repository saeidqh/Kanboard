<?php
$groups = array();
foreach ($attachments as $att) {
    $groups[(int) $att['user_id']][] = $att;
}
?>
<div class="req-documents">
    <?php if (empty($hide_heading)): ?>
    <h3><i class="fa fa-paperclip" aria-hidden="true"></i> <?= t('Attachments') ?> <span class="req-doc-count"><?= count($attachments) ?></span></h3>
    <?php endif; ?>
    <?php if (!$groups): ?>
        <p class="form-help"><?= t('No attachments yet.') ?></p>
    <?php endif ?>
    <?php foreach ($groups as $uid => $docs): ?>
        <div class="req-doc-group">
            <div class="req-doc-owner"><i class="fa fa-user" aria-hidden="true"></i> <?= $this->text->e($docs[0]['uploader_name']) ?> <small>#<?= $uid ?></small></div>
            <ul class="req-doc-list">
                <?php foreach ($docs as $att): ?>
                    <li class="req-doc-row">
                        <div class="req-doc-info">
                            <a class="req-doc-download" href="<?= $this->url->href('RequestController', 'downloadAttachment', array('plugin' => 'RequestPlugin', 'attachment_id' => $att['id'])) ?>">
                                <i class="fa fa-download" aria-hidden="true"></i> <?= $this->text->e($att['filename']) ?>
                            </a>
                            <div class="req-doc-meta"><?= round($att['size'] / 1024, 1) ?> KB · <?= $this->dt->datetime(strtotime($att['created_at'])) ?></div>
                        </div>
                        <?php if (!empty($att['can_delete'])): ?>
                            <?= $this->render('RequestPlugin:request/quick_delete', array(
                                'id_field' => 'attachment_id', 'item_id' => $att['id'],
                                'confirm_action' => 'confirmAttachmentDelete', 'delete_action' => 'deleteAttachment',
                                'delete_label' => t('Delete attachment'),
                                'confirm_message' => t('Delete this attachment?') . ' ' . $att['filename'] . (!empty($edit_context) ? ' — ' . t('Unsaved edits will be discarded.') : ''),
                            )) ?>
                        <?php endif ?>
                    </li>
                <?php endforeach ?>
            </ul>
        </div>
    <?php endforeach ?>
    <?php if (!empty($can_upload)): ?>
        <form class="req-doc-upload" method="post" enctype="multipart/form-data" action="<?= $this->url->href('RequestController', 'uploadAttachments', array('plugin' => 'RequestPlugin', 'request_id' => $request_id)) ?>">
            <?= $this->form->csrf() ?>
            <?= $this->render('RequestPlugin:request/file_picker') ?>
            <button type="submit" class="btn btn-blue"><i class="fa fa-upload" aria-hidden="true"></i> <?= t('Upload attachments') ?></button>
        </form>
    <?php endif ?>
</div>
