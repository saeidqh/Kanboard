<div class="page-header">
    <h2><?= t('Password modification') ?></h2>
</div>

<form method="post"
      action="<?= $this->url->href('UserCredentialController', 'savePassword', array('user_id' => $user['id'])) ?>"
      class="pff-password-form"
      autocomplete="off">
    <?= $this->form->hidden('id', $values) ?>
    <?= $this->form->csrf() ?>

    <div class="pff-card">
        <div class="pff-field">
            <label for="form-current_password">
                <?= t('Current password for the user "%s"', $this->text->e($this->user->getFullname($user))) ?>
            </label>
            <input type="password"
                   name="current_password"
                   id="form-current_password"
                   class="pff-input"
                   autofocus
                   autocomplete="current-password">
            <?php if (!empty($errors['current_password'])): ?>
                <div class="pff-error"><?= $this->text->e(implode(', ', (array) $errors['current_password'])) ?></div>
            <?php endif ?>
        </div>

        <div class="pff-field">
            <label for="form-password">
                <?= t('New password for the user "%s"', $this->text->e($this->user->getFullname($user))) ?>
            </label>
            <input type="password"
                   name="password"
                   id="form-password"
                   class="pff-input"
                   autocomplete="new-password">
            <?php if (!empty($errors['password'])): ?>
                <div class="pff-error"><?= $this->text->e(implode(', ', (array) $errors['password'])) ?></div>
            <?php endif ?>
        </div>

        <div class="pff-field">
            <label for="form-confirmation"><?= t('Confirmation') ?></label>
            <input type="password"
                   name="confirmation"
                   id="form-confirmation"
                   class="pff-input"
                   autocomplete="new-password">
            <?php if (!empty($errors['confirmation'])): ?>
                <div class="pff-error"><?= $this->text->e(implode(', ', (array) $errors['confirmation'])) ?></div>
            <?php endif ?>
        </div>

        <div class="pff-actions">
            <button type="submit" class="btn btn-blue pff-btn"><?= t('Save') ?></button>
        </div>
    </div>
</form>
