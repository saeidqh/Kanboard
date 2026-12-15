<?php
$rq = $request;
$values = isset($values) ? $values : array();
$errors = isset($errors) ? $errors : array();
?>
<div class="page-header">
    <h2><?= t('Edit Request') ?> — <span class="req-ref"><?= $this->text->e($rq['reference']) ?></span></h2>
    <ul>
        <li>
            <?= $this->url->link(
                t('Back to request'),
                'RequestController',
                'show',
                array('plugin' => 'RequestPlugin', 'request_id' => $rq['id'])
            ) ?>
        </li>
    </ul>
</div>

<form method="post"
      action="<?= $this->url->href('RequestController', 'update', array('plugin' => 'RequestPlugin', 'request_id' => $rq['id'])) ?>"
      enctype="multipart/form-data"
      class="req-edit-form">
    <?= $this->form->csrf() ?>

    <div class="panel">
        <div class="form-columns">
            <div class="form-column">
                <?= $this->form->label(t('Title'), 'title') ?>
                <?= $this->form->text('title', $values, $errors, array('required', 'autofocus', 'maxlength="255"')) ?>

                <?= $this->form->label(t('Description'), 'description') ?>
                <?= $this->form->textarea('description', $values, $errors, array('rows' => 8)) ?>

                <?= $this->form->label(t('Category'), 'category') ?>
                <?= $this->form->select('category', $categories, $values, $errors) ?>

                <?= $this->form->label(t('Priority'), 'priority') ?>
                <?= $this->form->select('priority', $priorities, $values, $errors) ?>
            </div>

            <div class="form-column">
                <?= $this->form->label(t('Due date'), 'due_date') ?>
                <?= $this->form->text('due_date', $values, $errors, array('placeholder' => 'YYYY-MM-DD', 'class' => 'form-date')) ?>

                <?= $this->form->label(t('Needed by'), 'needed_by') ?>
                <?= $this->form->text('needed_by', $values, $errors, array('placeholder' => 'YYYY-MM-DD', 'class' => 'form-date')) ?>

                <?= $this->form->label(t('External reference'), 'external_reference') ?>
                <?= $this->form->text('external_reference', $values, $errors, array('maxlength' => '128')) ?>

                <?= $this->form->label(t('Add another attachment'), 'attachment') ?>
                <input type="file" name="attachment" accept="*/*">
                <p class="form-help"><?= t('Max 20 MB. Existing files are kept.') ?></p>

                <?php if (!empty($attachments)): ?>
                    <h4><?= t('Current attachments') ?></h4>
                    <ul class="req-attachments">
                        <?php foreach ($attachments as $att): ?>
                            <li>
                                <a href="<?= $this->url->href('RequestController', 'downloadAttachment', array('plugin' => 'RequestPlugin', 'attachment_id' => $att['id'])) ?>">
                                    <i class="fa fa-paperclip"></i>
                                    <?= $this->text->e($att['filename']) ?>
                                </a>
                                <?php if (!empty($att['size'])): ?>
                                    <small>(<?= round($att['size'] / 1024, 1) ?> KB)</small>
                                <?php endif ?>
                            </li>
                        <?php endforeach ?>
                    </ul>
                <?php endif ?>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-blue"><?= t('Save changes') ?></button>
            <?= $this->url->link(
                t('Cancel'),
                'RequestController',
                'show',
                array('plugin' => 'RequestPlugin', 'request_id' => $rq['id']),
                false,
                'btn'
            ) ?>
        </div>
    </div>
</form>
