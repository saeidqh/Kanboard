<?php $filter_action = 'smartMessages'; ?>
<div class="page-header er-page-header">
    <h2><i class="fa fa-bell"></i> Smart Messages</h2>
    <ul class="er-tabs">
        <li><?= $this->url->link(t('Lifecycle'), 'ReportController', 'lifecycle', array('plugin' => 'ExecutiveReports')) ?></li>
        <li><?= $this->url->link(t('Department'), 'ReportController', 'department', array('plugin' => 'ExecutiveReports')) ?></li>
        <li><strong>Smart Messages</strong></li>
    </ul>
</div>

<?= $this->render('ExecutiveReports:report/_filters', array(
    'filters' => $filters,
    'projects' => $projects,
    'categories' => isset($categories) ? $categories : array(),
    'departments' => isset($departments) ? $departments : array(),
    'people' => isset($people) ? $people : array(),
    'filter_action' => 'smartMessages',
)) ?>

<div class="er-smart-ltr" dir="ltr" lang="en">
    <div class="er-summary er-smart-summary">
        <div class="er-box er-box-total">
            <div class="er-box-val"><?= (int)$summary['total'] ?></div>
            <div class="er-box-lbl">Total</div>
        </div>
        <div class="er-box er-box-overdue">
            <div class="er-box-val"><?= (int)$summary['danger'] ?></div>
            <div class="er-box-lbl">Critical</div>
        </div>
        <div class="er-box" style="background:linear-gradient(135deg,#f9a825,#f57f17);color:#212121;">
            <div class="er-box-val"><?= (int)$summary['warning'] ?></div>
            <div class="er-box-lbl">Warning</div>
        </div>
        <div class="er-box er-box-open">
            <div class="er-box-val"><?= (int)$summary['info'] ?></div>
            <div class="er-box-lbl">Info</div>
        </div>
    </div>

    <p class="er-smart-hint">
        Messages are sorted by priority. Managers should review <strong>Critical</strong> items first.
    </p>

    <?php if (empty($alerts)): ?>
        <div class="alert alert-success er-smart-empty">
            No smart messages for the current filters.
        </div>
    <?php else: ?>
        <div class="er-smart-messages">
            <?php foreach ($alerts as $a):
                $level = isset($a['level']) ? $a['level'] : 'info';
                $icon = $level === 'danger' ? '⚠' : ($level === 'warning' ? '⚡' : 'ℹ');
            ?>
                <div class="er-smart-item er-smart-<?= $this->text->e($level) ?>">
                    <div class="er-smart-icon"><?= $icon ?></div>
                    <div class="er-smart-body">
                        <div class="er-smart-text"><?= $this->text->e($a['message']) ?></div>
                        <div class="er-smart-meta">
                            <?php if (!empty($a['code'])): ?>
                                <span class="er-smart-code"><?= $this->text->e($a['code']) ?></span>
                            <?php endif ?>
                            <?php if (!empty($a['task_id'])): ?>
                                <span class="er-smart-task">
                                    <?= $this->url->link('#'.$a['task_id'], 'TaskViewController', 'show', array('task_id' => $a['task_id'])) ?>
                                </span>
                            <?php endif ?>
                        </div>
                    </div>
                </div>
            <?php endforeach ?>
        </div>
    <?php endif ?>
</div>
