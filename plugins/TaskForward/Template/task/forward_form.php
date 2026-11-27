<div class="tf-forward-form">
    <div class="page-header">
        <h2><?= $this->text->e($title) ?></h2>
        <p class="tf-subtitle">
            #<?= (int) $task['id'] ?> — <?= $this->text->e($task['title']) ?>
        </p>
    </div>

    <?php if (empty($targets)): ?>
        <p class="alert alert-info">
            <?= t('No eligible recipients under your organizational role. (Virtual roles can forward to anyone in the project.)') ?>
        </p>
    <?php else: ?>
        <form method="post"
              action="<?= $this->url->href('TaskForwardController', 'save', array(
                  'plugin' => 'TaskForward',
                  'task_id' => $task['id'],
                  'project_id' => $task['project_id'],
              )) ?>"
              class="modal-form">
            <?= $this->form->csrf() ?>

            <label for="to_user_id"><strong><?= t('Forward to') ?></strong></label>
            <select name="to_user_id" id="to_user_id" required class="tf-select">
                <option value=""><?= t('— Select user —') ?></option>
                <?php foreach ($targets as $uid => $name): ?>
                    <option value="<?= (int) $uid ?>"><?= $this->text->e($name) ?></option>
                <?php endforeach ?>
            </select>
            <p class="form-help"><?= t('Only users under your role in the org structure are listed (unless your role is Virtual).') ?></p>

            <label for="note"><strong><?= t('Note (optional)') ?></strong></label>
            <textarea name="note" id="note" rows="3" class="tf-textarea" placeholder="<?= t('Reason or instructions…') ?>"></textarea>

            <div class="form-actions" style="margin-top:16px">
                <button type="submit" class="btn btn-blue"><?= t('Forward') ?></button>
                <?= t('or') ?>
                <?= $this->url->link(t('cancel'), 'TaskViewController', 'show', array(
                    'task_id' => $task['id'],
                    'project_id' => $task['project_id'],
                ), false, 'js-modal-close') ?>
            </div>
        </form>
    <?php endif ?>
</div>
