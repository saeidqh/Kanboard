<?php
$rq = $request;
$values = $values ?? array();
$errors = $errors ?? array();
$code = $rq['request_type'];
$dateInput = function ($field) use ($values) {
    return (string) ($values[$field] ?? '');
};
$holder = $rq['holder'] ?? array();
$holderLabel = !empty($holder['name']) ? $holder['name'] : ($holder['username'] ?? ('#' . $rq['current_holder_id']));
$projectLabel = $rq['project']['name'] ?? ('#' . $rq['project_id']);
$categoryOptions = $categories;
if (!empty($values['category']) && !isset($categoryOptions[$values['category']])) {
    $categoryOptions[$values['category']] = $values['category'];
}
?>
<div class="req-modal req-form-modal req-edit-modal">
    <div class="req-modal-header req-header-<?= $this->text->e($code) ?>">
        <div class="req-header-top">
            <span class="req-type-pill"><?= $this->text->e($type_label) ?></span>
            <span class="req-from-task"><?= $this->text->e($rq['reference']) ?></span>
        </div>
        <h2><?= t('Edit request') ?></h2>
        <p class="req-modal-sub"><?= t('Update the request details without changing its workflow.') ?></p>
    </div>

    <form method="post" id="req-edit-form"
          action="<?= $this->url->href('RequestController', 'update', array('plugin' => 'RequestPlugin', 'request_id' => $rq['id'])) ?>"
          enctype="multipart/form-data" class="modal-form req-form req-edit-form"
          autocomplete="off" data-save-error="<?= $this->text->e(t('Unable to save changes. Check the connection and try again.')) ?>"
          data-saving="<?= $this->text->e(t('Saving…')) ?>">
        <?= $this->form->csrf() ?>
        <div class="req-edit-errors" role="alert" tabindex="-1" <?= empty($errors) ? 'hidden' : '' ?>>
            <?php foreach ($errors as $messages): ?>
                <?php foreach ((array) $messages as $message): ?>
                    <div><?= $this->text->e($message) ?></div>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>

        <section class="req-section">
            <div class="req-section-title"><i class="fa fa-file-text-o"></i> <?= t('Basics') ?></div>
            <div class="req-section-body">
                <div class="form-group">
                    <label for="req-edit-title"><?= t('Title') ?> <span class="req-req">*</span></label>
                    <input type="text" name="title" id="req-edit-title" required maxlength="255"
                           value="<?= $this->text->e($values['title'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="req-edit-description"><?= t('Description') ?></label>
                    <textarea id="req-edit-description" name="description" rows="6"><?= $this->text->e($values['description'] ?? '') ?></textarea>
                    <?php if (in_array($code, array('project', 'technical', 'other'), true)): ?>
                        <p class="req-hint"><?= t('Additional information from the original form is stored in this description.') ?></p>
                    <?php endif; ?>
                </div>
                <div class="req-row-2">
                    <div class="form-group">
                        <label for="req-edit-ref"><?= t('Reference') ?></label>
                        <input type="text" id="req-edit-ref" name="external_reference" maxlength="128" value="<?= $this->text->e($values['external_reference'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label><?= t('Project') ?></label>
                        <div class="req-readonly-field"><?= $this->text->e($projectLabel) ?></div>
                    </div>
                    <div class="form-group">
                        <label for="req-edit-category"><?= t('Category') ?></label>
                        <select id="req-edit-category" name="category">
                            <?php foreach ($categoryOptions as $key => $label): ?>
                                <option value="<?= $this->text->e($key) ?>" <?= (string) ($values['category'] ?? '') === (string) $key ? 'selected' : '' ?>><?= $this->text->e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="req-edit-priority"><?= t('Priority') ?></label>
                        <select id="req-edit-priority" name="priority">
                            <?php foreach ($priorities as $key => $label): ?>
                                <option value="<?= (int) $key ?>" <?= (string) ($values['priority'] ?? '') === (string) $key ? 'selected' : '' ?>><?= $this->text->e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
        </section>

        <?php if ($code === 'document'): ?>
            <section class="req-section req-doc-branch">
                <div class="req-section-title"><i class="fa fa-random"></i> <?= t('Request branch') ?></div>
                <div class="req-section-body">
                    <div class="req-mode-switch">
                        <label class="req-mode-opt">
                            <input type="radio" name="doc_subtype" value="document" class="req-doc-subtype" <?= ($values['doc_subtype'] ?? '') !== 'non_document' ? 'checked' : '' ?>>
                            <span><?= t('Document request') ?></span>
                        </label>
                        <label class="req-mode-opt">
                            <input type="radio" name="doc_subtype" value="non_document" class="req-doc-subtype" <?= ($values['doc_subtype'] ?? '') === 'non_document' ? 'checked' : '' ?>>
                            <span><?= t('Non-document') ?></span>
                        </label>
                    </div>
                </div>
            </section>
            <section class="req-section req-doc-only">
                <div class="req-section-title"><i class="fa fa-book"></i> <?= t('Document / Activity details') ?></div>
                <div class="req-section-body req-row-2">
                    <?php foreach (array('document_type_id' => t('Document type'), 'area_id' => t('Area'), 'discipline_id' => t('Discipline')) as $field => $label): ?>
                        <div class="form-group">
                            <label for="req-edit-<?= $field ?>"><?= $this->text->e($label) ?></label>
                            <select name="<?= $field ?>" id="req-edit-<?= $field ?>">
                                <?php foreach ($document_options[$field] as $key => $name): ?>
                                    <option value="<?= $this->text->e($key) ?>" <?= (string) ($values[$field] ?? '') === (string) $key ? 'selected' : '' ?>><?= $this->text->e($name) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endforeach; ?>
                    <div class="form-group">
                        <label for="req-edit-hours"><?= t('Man-hours') ?></label>
                        <input type="number" id="req-edit-hours" name="man_hours" min="0" max="99999999.99" step="0.01" value="<?= $this->text->e($values['man_hours'] ?? '') ?>">
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <section class="req-section">
            <div class="req-section-title"><i class="fa fa-calendar"></i> <?= $code === 'document' ? t('Organization & schedule') : t('Schedule') ?></div>
            <div class="req-section-body req-row-2">
                <?php if ($code === 'document'): ?>
                    <div class="form-group">
                        <label for="req-edit-department"><?= t('Department') ?></label>
                        <select name="department_id" id="req-edit-department">
                            <?php foreach ($document_options['department_id'] as $key => $label): ?>
                                <option value="<?= $this->text->e($key) ?>" <?= (string) ($values['department_id'] ?? '') === (string) $key ? 'selected' : '' ?>><?= $this->text->e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="req-edit-start-date"><?= t('Start date') ?></label>
                        <input type="text" name="start_date" id="req-edit-start-date" class="form-date" value="<?= $this->text->e($dateInput('start_date')) ?>">
                    </div>
                <?php endif; ?>
                <div class="form-group">
                    <label for="req-edit-due-date"><?= t('Due date') ?></label>
                    <input type="text" name="due_date" id="req-edit-due-date" class="form-date" value="<?= $this->text->e($dateInput('due_date')) ?>">
                </div>
                <div class="form-group">
                    <label for="req-edit-needed-by"><?= t('Needed by') ?></label>
                    <input type="text" name="needed_by" id="req-edit-needed-by" class="form-date" value="<?= $this->text->e($dateInput('needed_by')) ?>">
                </div>
            </div>
        </section>

        <?php if (!empty($impact_dimensions) && !empty($impact_levels)): ?>
        <section class="req-section req-section-impact">
            <div class="req-section-title">
                <i class="fa fa-sliders"></i> <?= t('Impact assessment') ?>
                <span class="req-score-live" id="req-score-badge"><?= $this->text->e($rq['score_total'] ?? '0') ?></span>
            </div>
            <div class="req-section-body">
                <label class="req-impact-toggle">
                    <input type="checkbox" name="update_impact" value="1" <?= !empty($values['update_impact']) ? 'checked' : '' ?>>
                    <?= t('Update impact assessment') ?>
                </label>
                <p class="req-hint"><?= t('Leave unchecked to preserve the original impact assessment.') ?></p>
                <div class="req-impact-grid">
                    <?php foreach ($impact_dimensions as $dim): ?>
                        <?php $dimCode = $dim['code'];
                        $selected = isset($values['impact']) && is_array($values['impact']) ? ($values['impact'][$dimCode] ?? '') : ($impact_selected[$dimCode] ?? '');
                        if (!is_string($selected)) { $selected = ''; } ?>
                        <div class="req-impact-card">
                            <label class="req-impact-label"><?= $this->text->e($dim['label']) ?></label>
                            <select name="impact[<?= $this->text->e($dimCode) ?>]" class="req-impact-select"
                                    data-weight="<?= $this->text->e($dim['weight']) ?>" <?= empty($values['update_impact']) ? 'disabled' : '' ?>>
                                <option value="">—</option>
                                <?php foreach ($impact_levels as $level): ?>
                                    <option value="<?= $this->text->e($level['code']) ?>" data-coeff="<?= $this->text->e($level['coefficient']) ?>" <?= $selected === $level['code'] ? 'selected' : '' ?>><?= $this->text->e($level['label']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="req-dim-score">—</div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="req-score-bar-wrap">
                    <div class="req-score-bar"><div class="req-score-bar-fill" id="req-score-bar-fill"></div></div>
                    <div class="req-score-caption"><?= t('Total score') ?>: <strong id="req-score-total" class="req-score-green"><?= $this->text->e($rq['score_total'] ?? '0') ?></strong> / 100</div>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <section class="req-section">
            <div class="req-section-title"><i class="fa fa-users"></i> <?= t('Current assignment') ?></div>
            <div class="req-section-body">
                <div class="req-readonly-field"><i class="fa fa-user" aria-hidden="true"></i> <?= $this->text->e($holderLabel) ?></div>
                <p class="req-hint"><?= t('Editing details does not change the current holder. Use Forward to send the request to someone else.') ?></p>
            </div>
        </section>

        <section class="req-section">
            <div class="req-section-title"><i class="fa fa-paperclip"></i> <?= t('Add attachments') ?></div>
            <div class="req-section-body">
                <?= $this->render('RequestPlugin:request/file_picker') ?>
            </div>
        </section>
        <div class="req-form-actions">
            <a class="btn req-edit-cancel" href="<?= $this->url->href('RequestController', 'show', array('plugin' => 'RequestPlugin', 'request_id' => $rq['id'])) ?>"><?= t('Cancel') ?></a>
            <button type="submit" class="btn req-btn-send"><i class="fa fa-check" aria-hidden="true"></i> <span><?= t('Save changes') ?></span></button>
        </div>
    </form>

    <!-- Keep document delete POST forms outside the edit form. -->
    <section class="req-section req-edit-existing">
        <div class="req-section-title"><i class="fa fa-folder-open"></i> <?= t('Existing attachments') ?></div>
        <div class="req-section-body">
            <?= $this->render('RequestPlugin:request/attachments', array(
                'attachments' => $attachments, 'request_id' => $rq['id'], 'can_upload' => false, 'hide_heading' => true, 'edit_context' => true,
            )) ?>
        </div>
    </section>
</div>
