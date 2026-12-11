<div class="th-form-wrap">
    <div class="page-header">
        <h2><?= t('Hold reason') ?> — #<?= (int)$task['id'] ?> <?= $this->text->e($task['title']) ?></h2>
    </div>
    <p class="th-hint"><?= t('Please explain why this task is being put on Hold.') ?></p>

    <form method="post"
          action="<?= $this->url->href('TaskHoldController', 'save', array('plugin' => 'TaskHold', 'task_id' => $task['id'], 'project_id' => $task['project_id'])) ?>"
          class="th-hold-form"
          id="th-hold-form">
        <?= $this->form->csrf() ?>

        <div class="th-field">
            <label for="th-title"><?= t('Title') ?> *</label>
            <input type="text" name="title" id="th-title" class="th-input" required
                   value="<?= $this->text->e(isset($values['title']) ? $values['title'] : '') ?>"
                   placeholder="<?= t('Short reason') ?>" autofocus>
            <?php if (!empty($errors['title'])): ?>
                <div class="th-error"><?= $this->text->e(implode(', ', (array)$errors['title'])) ?></div>
            <?php endif ?>
        </div>

        <div class="th-field">
            <label for="th-description"><?= t('Description') ?></label>
            <textarea name="description" id="th-description" class="th-textarea" rows="5"
                      placeholder="<?= t('Details (optional)') ?>"><?= $this->text->e(isset($values['description']) ? $values['description'] : '') ?></textarea>
        </div>

        <div class="th-actions">
            <button type="submit" class="btn btn-blue"><?= t('Save hold reason') ?></button>
            <a class="btn th-btn-cancel"
               href="<?= $this->url->href('TaskHoldController', 'cancel', array('plugin' => 'TaskHold', 'task_id' => $task['id'], 'project_id' => $task['project_id'])) ?>">
                <?= t('Cancel (move back)') ?>
            </a>
        </div>
    </form>
</div>
