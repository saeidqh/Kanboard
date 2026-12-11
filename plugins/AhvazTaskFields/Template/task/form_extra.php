<?php
/**
 * Extra fields on task create form: Project (required dropdown) + Definition of Done.
 * Projects list is loaded without isset() on magic container properties (isset breaks __get).
 */
$projectId  = isset($project['id']) ? (int) $project['id'] : (isset($values['project_id']) ? (int) $values['project_id'] : 0);
$reference  = isset($values['reference']) ? $values['reference'] : '';
$categoryId = isset($values['category_id']) ? (int) $values['category_id'] : 0;

$projectOptions = array();

// 1) Helper (registered in Plugin)
try {
    $list = $this->helper->taskFieldHelper->getActiveProjectsList();
    if (is_array($list) && !empty($list)) {
        $projectOptions = $list;
    }
} catch (Exception $e) {
}

// 2) ProjectModel via template container magic (__get) — do NOT use isset()
if (empty($projectOptions)) {
    try {
        $rows = $this->projectModel->getAllByStatus(1);
        if (is_array($rows)) {
            foreach ($rows as $p) {
                if (!empty($p['id'])) {
                    $projectOptions[(int) $p['id']] = isset($p['name']) ? $p['name'] : ('#' . $p['id']);
                }
            }
        }
    } catch (Exception $e) {
    }
}

// 3) Raw DB
if (empty($projectOptions)) {
    try {
        $rows = $this->db->table('projects')->eq('is_active', 1)->asc('name')->findAll();
        if (is_array($rows)) {
            foreach ($rows as $p) {
                if (!empty($p['id'])) {
                    $projectOptions[(int) $p['id']] = isset($p['name']) ? $p['name'] : ('#' . $p['id']);
                }
            }
        }
    } catch (Exception $e) {
    }
}

if (!is_array($projectOptions)) {
    $projectOptions = array();
}
ksort($projectOptions, SORT_NUMERIC);

$selectedProject = isset($values['project_id']) ? (int) $values['project_id'] : $projectId;
if ($selectedProject <= 0 && $projectId > 0) {
    $selectedProject = $projectId;
}

$listUrl = $this->url->href('FormFieldController', 'projectList', array('plugin' => 'AhvazTaskFields'));
$metaUrl = $this->url->href('FormFieldController', 'projectFormMeta', array('plugin' => 'AhvazTaskFields'));

// JSON for JS (no second round-trip required)
$projectsJson = array();
foreach ($projectOptions as $pid => $pname) {
    $projectsJson[] = array('id' => (int) $pid, 'name' => $pname);
}
?>
<div class="form-column" data-ahvaz-field="project_id">
    <label for="form-project_id">
        <?= t('Project') ?> <span style="color:#c00;">*</span>
    </label>
    <select name="project_id" id="form-project_id" required
            data-ahvaz-project-select="1"
            data-list-url="<?= $this->text->e($listUrl) ?>"
            data-meta-url="<?= $this->text->e($metaUrl) ?>"
            data-selected="<?= (int) $selectedProject ?>">
        <option value="">— <?= t('Select project') ?> —</option>
        <?php foreach ($projectOptions as $pid => $pname): ?>
            <option value="<?= (int) $pid ?>" <?= ((int) $selectedProject === (int) $pid) ? 'selected' : '' ?>>
                <?= $this->text->e($pname) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <script type="application/json" id="ahvaz-projects-json"><?= json_encode($projectsJson, JSON_UNESCAPED_UNICODE) ?></script>
    <p class="form-help"><?= t('Required. The task will be created in this project.') ?></p>
</div>

<div class="form-column" data-ahvaz-field="definition_of_done">
    <label for="form-definition_of_done">
        <?= t('Definition of Done') ?> <span style="color:#c00;">*</span>
    </label>
    <?= $this->form->textarea(
        'definition_of_done',
        $values,
        $errors,
        array(
            'rows'        => 3,
            'required'    => 'required',
            'placeholder' => t('What must be true for this task to be considered done?'),
            'id'          => 'form-definition_of_done',
        )
    ) ?>
    <p class="form-help"><?= t('This field is mandatory. It is also saved into Definition of Done checklist for the task.') ?></p>
</div>
<input type="hidden" id="ahvaz-project-id" value="<?= (int)$selectedProject ?>">
<input type="hidden" id="ahvaz-current-category" value="<?= $categoryId ?>">
<input type="hidden" id="ahvaz-current-reference" value="<?= $this->text->e($reference) ?>">
<input type="hidden" id="ahvaz-form-key" value="task_create">
