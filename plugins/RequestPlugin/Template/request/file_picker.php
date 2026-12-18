<div class="req-file-picker" data-remove-label="<?= $this->text->e(t('Remove selected file')) ?>">
    <label class="req-file-label"><i class="fa fa-paperclip" aria-hidden="true"></i> <?= t('Choose attachments') ?>
        <input type="file" name="attachments[]" multiple>
    </label>
    <input type="hidden" name="attachment_count" value="">
    <p class="form-help"><?= t('Select multiple files at once or add more. Maximum 20 MB per file.') ?></p>
    <ul class="req-selected-files" aria-live="polite"></ul>
</div>
