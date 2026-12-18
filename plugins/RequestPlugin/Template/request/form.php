<?php
$type = isset($type) ? $type : array('code'=>'other','title'=>'Other');
$dimensions = isset($dimensions) ? $dimensions : array();
$levels = isset($levels) ? $levels : array();
$roleTargets = isset($role_targets) ? $role_targets : array();
$sourceTaskId = !empty($source_task_id) ? (int)$source_task_id : 0;
$fixedProjectId = !empty($fixed_project_id) ? (int)$fixed_project_id : 0;
$code = $type['code'];
$errors = isset($errors) ? $errors : array();
$values = isset($values) ? $values : array();
$projects = isset($projects) ? $projects : array();
?>
<div class="req-modal req-form-modal">
    <div class="req-modal-header req-header-<?= $this->text->e($code) ?>">
        <div class="req-header-top">
            <span class="req-type-pill"><?= $this->text->e($type['title']) ?></span>
            <?php if ($sourceTaskId): ?>
                <span class="req-from-task">Task #<?= $sourceTaskId ?></span>
            <?php endif; ?>
        </div>
        <h2><?= t('Create request') ?></h2>
        <p class="req-modal-sub"><?= t('Fill in the sections below. Leave the recipient empty to keep the request in your Inbox.') ?></p>
    </div>

    <form method="post"
          action="<?= $this->url->href('RequestController', 'save', array('plugin'=>'RequestPlugin')) ?>"
          enctype="multipart/form-data"
          class="modal-form req-form"
          autocomplete="off"
          id="req-create-form">
        <?= $this->form->csrf() ?>
        <input type="hidden" name="request_type" value="<?= $this->text->e($code) ?>">
        <?php if ($sourceTaskId): ?>
            <input type="hidden" name="source_task_id" value="<?= $sourceTaskId ?>">
            <input type="hidden" name="return_to" value="task">
        <?php else: ?>
            <input type="hidden" name="return_to" value="request">
        <?php endif; ?>
        <?php if ($fixedProjectId): ?>
            <input type="hidden" name="project_id" value="<?= $fixedProjectId ?>">
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="req-create-errors" role="alert">
                <?php foreach ($errors as $messages): ?>
                    <?php foreach ((array) $messages as $message): ?>
                        <div><?= $this->text->e($message) ?></div>
                    <?php endforeach; ?>
                <?php endforeach; ?>
                <small><?= t('If you selected files, select them again before submitting.') ?></small>
            </div>
        <?php endif; ?>
        <!-- Section: Basics -->
        <section class="req-section">
            <div class="req-section-title"><i class="fa fa-file-text-o"></i> <?= t('Basics') ?></div>
            <div class="req-section-body">
                <div class="form-group">
                    <label for="req-title"><?= t('Title') ?> <span class="req-req">*</span></label>
                    <input type="text" name="title" id="req-title" required maxlength="255"
                           placeholder="<?= t('Short clear title') ?>"
                           value="<?= isset($values['title']) ? $this->text->e($values['title']) : '' ?>">
                    <?php if (!empty($errors['title'])): ?>
                        <span class="form-error"><?= $this->text->e($errors['title'][0]) ?></span>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="req-desc"><?= t('Description') ?></label>
                    <textarea name="description" id="req-desc" rows="3"
                              placeholder="<?= t('Describe the request…') ?>"><?= isset($values['description']) ? $this->text->e($values['description']) : '' ?></textarea>
                </div>
                <div class="req-row-2">
                    <div class="form-group">
                        <label for="req-ref"><?= t('Reference') ?></label>
                        <input type="text" name="external_reference" id="req-ref" maxlength="128"
                               placeholder="<?= t('Optional external reference') ?>"
                               value="<?= isset($values['external_reference']) ? $this->text->e($values['external_reference']) : '' ?>">
                    </div>
                    <?php if (!$fixedProjectId): ?>
                    <div class="form-group">
                        <label for="req-project"><?= t('Project') ?> <span class="req-req">*</span></label>
                        <select name="project_id" id="req-project" required>
                            <option value="">— <?= t('Select project') ?> —</option>
                            <?php foreach ($projects as $project): ?>
                                <?php
                                    if (is_array($project)) {
                                        $pid = (int) (isset($project['id']) ? $project['id'] : 0);
                                        $pname = isset($project['name']) ? $project['name'] : '';
                                    } else {
                                        $pid = 0;
                                        $pname = '';
                                    }
                                    if (is_array($pname)) { $pname = ''; }
                                ?>
                                <option value="<?= $pid ?>" <?= (!empty($values['project_id']) && (int)$values['project_id'] === $pid) ? 'selected' : '' ?>>
                                    <?= $this->text->e((string)$pname) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <?php if ($code === 'issue' || $code === 'risk'): ?>
        <!-- Section: Impact -->
        <section class="req-section req-section-impact">
            <div class="req-section-title">
                <i class="fa fa-sliders"></i> <?= t('Impact assessment') ?>
                <span class="req-score-live" id="req-score-badge">0</span>
            </div>
            <div class="req-section-body">
                <p class="req-hint"><?= t('Optional for Issue Register. Choose Low / Medium / High for each factor. Score updates instantly (max 100).') ?></p>
                <div class="req-impact-grid">
                    <?php foreach ($dimensions as $dim): ?>
                        <div class="req-impact-card">
                            <label class="req-impact-label"><?= $this->text->e($dim['label']) ?></label>
                            <select name="impact[<?= $this->text->e($dim['code']) ?>]"
                                    class="req-impact-select"
                                    data-weight="<?= $this->text->e($dim['weight']) ?>">
                                <option value="">—</option>
                                <?php foreach ($levels as $lv): ?>
                                    <option value="<?= $this->text->e($lv['code']) ?>"
                                            data-coeff="<?= $this->text->e($lv['coefficient']) ?>" <?= isset($values['impact']) && is_array($values['impact']) && ($values['impact'][$dim['code']] ?? '') === $lv['code'] ? 'selected' : '' ?>>
                                        <?= $this->text->e($lv['label']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="req-dim-score" data-dim="<?= $this->text->e($dim['code']) ?>">—</div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="req-score-bar-wrap">
                    <div class="req-score-bar"><div class="req-score-bar-fill" id="req-score-bar-fill"></div></div>
                    <div class="req-score-caption">
                        <?= t('Total score') ?>:
                        <strong id="req-score-total" class="req-score-green">0</strong>
                        <span class="req-score-max">/ 100</span>
                    </div>
                </div>
            </div>
        </section>
        <?php elseif ($code === 'project'): ?>
        <section class="req-section">
            <div class="req-section-title"><i class="fa fa-briefcase"></i> <?= t('Project details') ?></div>
            <div class="req-section-body">
                <div class="req-row-2">
                    <div class="form-group"><label><?= t('Proposed start date') ?></label><input type="date" name="extra_start" value="<?= $this->text->e($values['extra_start'] ?? '') ?>"></div>
                    <div class="form-group"><label><?= t('Proposed end date') ?></label><input type="date" name="extra_end" value="<?= $this->text->e($values['extra_end'] ?? '') ?>"></div>
                </div>
                <div class="form-group"><label><?= t('Budget estimate') ?></label><input type="text" name="extra_budget" value="<?= $this->text->e($values['extra_budget'] ?? '') ?>" placeholder="e.g. 50,000 USD"></div>
                <div class="form-group"><label><?= t('Business justification') ?></label><textarea name="extra_justification" rows="3"><?= $this->text->e($values['extra_justification'] ?? '') ?></textarea></div>
            </div>
        </section>
        <?php elseif ($code === 'document'):
            $docTypes = isset($document_types) ? $document_types : array();
            $areas = isset($areas) ? $areas : array();
            $disciplines = isset($disciplines) ? $disciplines : array();
            $departments = isset($departments) ? $departments : array();
            $docSubtype = isset($values['doc_subtype']) ? $values['doc_subtype'] : 'document';
        ?>
        <section class="req-section req-doc-branch">
            <div class="req-section-title"><i class="fa fa-random"></i> Request branch</div>
            <div class="req-section-body">
                <div class="req-mode-switch">
                    <label class="req-mode-opt">
                        <input type="radio" name="doc_subtype" value="document" <?= $docSubtype !== 'non_document' ? 'checked' : '' ?> class="req-doc-subtype">
                        <span>Document request</span>
                    </label>
                    <label class="req-mode-opt">
                        <input type="radio" name="doc_subtype" value="non_document" <?= $docSubtype === 'non_document' ? 'checked' : '' ?> class="req-doc-subtype">
                        <span>Non-document</span>
                    </label>
                </div>
            </div>
        </section>

        <section class="req-section req-doc-only">
            <div class="req-section-title"><i class="fa fa-book"></i> Document / Activity details</div>
            <div class="req-section-body req-row-2">
                <div class="form-group">
                    <label>Document type</label>
                    <select name="document_type_id">
                        <option value="">— Select —</option>
                        <?php foreach ($docTypes as $row): ?>
                            <option value="<?= (int)$row['id'] ?>" <?= (!empty($values['document_type_id']) && (int)$values['document_type_id'] === (int)$row['id']) ? 'selected' : '' ?>><?= $this->text->e($row['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Area</label>
                    <select name="area_id">
                        <option value="">— Select —</option>
                        <?php foreach ($areas as $row): ?>
                            <option value="<?= (int)$row['id'] ?>" <?= (!empty($values['area_id']) && (int)$values['area_id'] === (int)$row['id']) ? 'selected' : '' ?>><?= $this->text->e($row['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Discipline</label>
                    <select name="discipline_id">
                        <option value="">— Select —</option>
                        <?php foreach ($disciplines as $row): ?>
                            <option value="<?= (int)$row['id'] ?>" <?= (!empty($values['discipline_id']) && (int)$values['discipline_id'] === (int)$row['id']) ? 'selected' : '' ?>><?= $this->text->e($row['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Man-hours</label>
                    <input type="number" name="man_hours" min="0" step="0.5" placeholder="e.g. 8"
                           value="<?= isset($values['man_hours']) ? $this->text->e($values['man_hours']) : '' ?>">
                </div>
            </div>
        </section>

        <section class="req-section req-doc-common">
            <div class="req-section-title"><i class="fa fa-sitemap"></i> Organization & schedule</div>
            <div class="req-section-body req-row-2">
                <div class="form-group">
                    <label>Department</label>
                    <select name="department_id">
                        <option value="">— Select —</option>
                        <?php foreach ($departments as $row): ?>
                            <option value="<?= (int)$row['id'] ?>" data-project="<?= (int)$row['project_id'] ?>" <?= (!empty($values['department_id']) && (int)$values['department_id'] === (int)$row['id']) ? 'selected' : '' ?>><?= $this->text->e($row['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Start date (Jalali)</label>
                    <input type="text" name="start_date" class="form-date" placeholder="Select date"
                           value="<?= isset($values['start_date']) ? $this->text->e($values['start_date']) : '' ?>">
                </div>
                <div class="form-group">
                    <label>Due date (Jalali)</label>
                    <input type="text" name="due_date" class="form-date" placeholder="Select date"
                           value="<?= isset($values['due_date']) ? $this->text->e($values['due_date']) : '' ?>">
                </div>
            </div>
        </section>

        <?php elseif ($code === 'technical'): ?>
        <section class="req-section">
            <div class="req-section-title"><i class="fa fa-cogs"></i> <?= t('Technical details') ?></div>
            <div class="req-section-body">
                <div class="form-group"><label><?= t('System / Area') ?></label><input type="text" name="extra_system" value="<?= $this->text->e($values['extra_system'] ?? '') ?>"></div>
                <div class="form-group"><label><?= t('Urgency') ?></label>
                    <select name="extra_urgency"><option value="low" <?= ($values['extra_urgency'] ?? 'low') === 'low' ? 'selected' : '' ?>>Low</option><option value="medium" <?= ($values['extra_urgency'] ?? '') === 'medium' ? 'selected' : '' ?>>Medium</option><option value="high" <?= ($values['extra_urgency'] ?? '') === 'high' ? 'selected' : '' ?>>High</option></select>
                </div>
                <div class="form-group"><label><?= t('Suggested solution') ?></label><textarea name="extra_solution" rows="3"><?= $this->text->e($values['extra_solution'] ?? '') ?></textarea></div>
            </div>
        </section>
        <?php else: ?>
        <section class="req-section">
            <div class="req-section-title"><i class="fa fa-info-circle"></i> <?= t('Additional details') ?></div>
            <div class="req-section-body">
                <div class="form-group"><textarea name="extra_details" rows="3" placeholder="<?= t('Any extra information…') ?>"><?= $this->text->e($values['extra_details'] ?? '') ?></textarea></div>
            </div>
        </section>
        <?php endif; ?>

        <!-- Section: Recipient (Person → Role) -->
        <section class="req-section">
            <div class="req-section-title"><i class="fa fa-users"></i> <?= t('Send to') ?></div>
            <?php
            $targetsJson = array();
            $selectedRoleKey = '';
            foreach ($roleTargets as $key => $t) {
                if (!empty($values['owner_role_id']) && (int) $values['owner_role_id'] === (int) $t['role_id']) { $selectedRoleKey = (string) $key; }
                $users = array();
                if (!empty($t['users']) && is_array($t['users'])) {
                    foreach ($t['users'] as $uid => $uname) {
                        $users[] = array('id' => (int) $uid, 'name' => $uname);
                    }
                }
                $targetsJson[] = array(
                    'key' => (string) $key,
                    'label' => isset($t['label']) ? $t['label'] : '',
                    'role_id' => (int) $t['role_id'],
                    'project_id' => (int) $t['project_id'],
                    'is_vacant' => !empty($t['is_vacant']),
                    'users' => $users,
                );
            }
            $targetsJsonStr = json_encode($targetsJson, JSON_UNESCAPED_UNICODE);
            ?>
            <div class="req-section-body"><p class="req-recipient-help"><?= t('Optional: leave both fields empty to keep the request in your own Inbox.') ?></p></div>
            <div class="req-section-body req-row-2"
                 data-hr-person-first="request"
                 data-hr-targets="<?= $this->text->e($targetsJsonStr) ?>">
                <div class="form-group">
                    <label for="form-assignee_id"><?= t('Recipient') ?></label>
                    <select name="assignee_id" id="form-assignee_id"
                            class="hr-person-select hr-user-select"
                            data-placeholder="<?= t('Keep in my Inbox') ?>"
                            data-selected="<?= $this->text->e($values['assignee_id'] ?? '') ?>"
                            data-vacant-label="<?= t('Vacant roles (no person)') ?>">
                        <option value="">— <?= t('Keep in my Inbox') ?> —</option>
                    </select>
                    <?php if (!empty($errors['assignee_id'])): ?>
                        <span class="form-error"><?= $this->text->e($errors['assignee_id'][0]) ?></span>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="hr-role-select"><?= t('Role + Project') ?> <span class="req-req req-recipient-required" hidden>*</span></label>
                    <select id="hr-role-select" class="hr-role-select"
                            data-selected="<?= $this->text->e($selectedRoleKey) ?>"
                            data-placeholder="<?= t('Select role') ?>">
                        <option value="">— <?= t('Select person first') ?> —</option>
                    </select>
                    <input type="hidden" name="owner_role_id" id="hr-owner-role-id" class="hr-owner-role-id" value="<?= $this->text->e($values['owner_role_id'] ?? '') ?>">
                    <p id="hr-vacant-hint" class="hr-vacant-hint req-hint-warn" style="display:none;">
                        <?= t('This role is vacant – request will be addressed to the role') ?>
                    </p>
                </div>
            </div>
        </section>

        <!-- Section: Files & note -->
        <section class="req-section">
            <div class="req-section-title"><i class="fa fa-paperclip"></i> <?= t('Attachment & comment') ?></div>
            <div class="req-section-body">
                <div class="form-group">
                    <?= $this->render('RequestPlugin:request/file_picker') ?>
                </div>
                <div class="form-group">
                    <label><?= t('Comment') ?></label>
                    <textarea name="initial_comment" rows="2" placeholder="<?= t('Optional note for the recipient') ?>"><?= $this->text->e($values['initial_comment'] ?? '') ?></textarea>
                </div>
            </div>
        </section>

        <div class="req-form-actions">
            <button type="submit" class="btn req-btn-send">
                <i class="fa fa-paper-plane"></i> <span data-req-send-label="<?= $this->text->e(t('Send request')) ?>" data-req-keep-label="<?= $this->text->e(t('Create request')) ?>"><?= t('Create request') ?></span>
            </button>
        </div>
    </form>
</div>
