<?php $filter_action = 'lifecycle'; ?>
<div class="page-header er-page-header">
    <h2><i class="fa fa-sitemap"></i> <?= t('Task Lifecycle Report') ?></h2>
    <ul class="er-tabs">
        <li><?= $this->url->link(t('Lifecycle'), 'ReportController', 'lifecycle', array('plugin' => 'ExecutiveReports')) ?></li>
        <li><?= $this->url->link(t('Department'), 'ReportController', 'department', array('plugin' => 'ExecutiveReports')) ?></li>
        <li><?= $this->url->link('Smart Messages', 'ReportController', 'smartMessages', array('plugin' => 'ExecutiveReports')) ?></li>
    </ul>
    <ul>
        <li>
            <a class="btn btn-blue" href="<?= $this->url->href('ReportController', 'exportLifecycle', array(
                'plugin' => 'ExecutiveReports',
                'project_id' => $filters['project_id'],
                'from_date' => $filters['from_date'],
                'to_date' => $filters['to_date'],
            )) ?>"><i class="fa fa-file-excel-o"></i> <?= t('Export Excel (CSV)') ?></a>
        </li>
        <li>
            <a href="<?= $this->url->href('ReportController', 'index', array('plugin'=>'ExecutiveReports')) ?>"><?= t('Back') ?></a>
        </li>
    </ul>
</div>

<?= $this->render('ExecutiveReports:report/_filters', array(
    'filters' => $filters,
    'projects' => $projects,
    'categories' => isset($categories) ? $categories : array(),
    'departments' => isset($departments) ? $departments : array(),
    'people' => isset($people) ? $people : array(),
    'filter_action' => 'lifecycle',
)) ?>

<div class="er-summary">
    <div class="er-box er-box-total"><div class="er-box-val"><?= (int)$summary['total'] ?></div><div class="er-box-lbl"><?= t('Total tasks') ?></div></div>
    <div class="er-box er-box-open"><div class="er-box-val"><?= (int)$summary['open'] ?></div><div class="er-box-lbl"><?= t('Open') ?></div></div>
    <div class="er-box er-box-closed"><div class="er-box-val"><?= (int)$summary['closed'] ?></div><div class="er-box-lbl"><?= t('Closed') ?></div></div>
    <div class="er-box er-box-overdue"><div class="er-box-val"><?= (int)$summary['overdue'] ?></div><div class="er-box-lbl"><?= t('Overdue') ?></div></div>
    <div class="er-box er-box-prog"><div class="er-box-val"><?= $summary['avg_manual'] !== null ? $summary['avg_manual'].'%' : '—' ?></div><div class="er-box-lbl"><?= t('Avg Progress Self') ?></div></div>
    <div class="er-box er-box-acc"><div class="er-box-val"><?= $summary['avg_accept'] !== null ? $summary['avg_accept'].'%' : '—' ?></div><div class="er-box-lbl"><?= t('Avg Progress Accept') ?></div></div>
</div>

<div class="table-responsive er-table-wrap">
<table class="table-fixed table-small er-table">
    <thead>
        <tr>
            <th>#</th>
            <th><?= t('Title') ?></th>
            <th><?= t('Project') ?></th>
            <th><?= t('Department') ?></th>
            <th><?= t('Creator') ?></th>
            <th><?= t('Holder') ?></th>
            <th><?= t('Status') ?></th>
            <th><?= t('Elapsed') ?></th>
            <th><?= t('Remaining') ?></th>
            <th><?= t('Progress Self') ?></th>
            <th><?= t('Progress Accept') ?></th>
            <th><?= t('Forward chain') ?></th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($rows)): ?>
        <tr><td colspan="12" class="er-empty"><?= t('No data for this scope / filter.') ?></td></tr>
    <?php else: ?>
        <?php foreach ($rows as $r): ?>
            <tr class="<?= !empty($r['is_overdue']) ? 'er-row-overdue' : '' ?>">
                <td><?= $this->url->link('#'.$r['id'], 'TaskViewController', 'show', array('task_id' => $r['id'])) ?></td>
                <td><?= $this->text->e($r['title']) ?></td>
                <td><?= $this->text->e($r['project_name']) ?></td>
                <td><?= $this->text->e($r['department']) ?></td>
                <td><?= $this->text->e($r['creator_name']) ?></td>
                <td><?= $this->text->e($r['owner_name']) ?></td>
                <td>
                    <?php if (!empty($r['is_closed'])): ?>
                        <span class="er-badge er-badge-closed"><?= t('Closed') ?></span>
                    <?php else: ?>
                        <span class="er-badge er-badge-open"><?= t('Open') ?></span>
                    <?php endif ?>
                </td>
                <td><?= $r['elapsed_days'] !== null ? $r['elapsed_days'].'d' : '—' ?></td>
                <td class="<?= (isset($r['remain_days']) && $r['remain_days'] !== null && $r['remain_days'] < 0) ? 'er-neg' : '' ?>">
                    <?= $r['remain_days'] !== null ? $r['remain_days'].'d' : '—' ?>
                </td>
                <td><?= $r['manual_progress'] !== null && $r['manual_progress'] !== '' ? $r['manual_progress'].'%' : '—' ?></td>
                <td><?= $r['accept_progress'] !== null && $r['accept_progress'] !== '' ? $r['accept_progress'].'%' : '—' ?></td>
                <td class="er-chain">
                    <?php if (!empty($r['forward_chain_steps'])): ?>
                        <button type="button"
                            class="btn btn-blue er-chain-btn"
                            data-task-id="<?= (int)$r['id'] ?>"
                            data-task-title="<?= $this->text->e($r['title']) ?>"
                            data-chain="<?= $this->text->e(json_encode($r['forward_chain_steps'], JSON_UNESCAPED_UNICODE)) ?>">
                            <i class="fa fa-sitemap"></i>
                            <?= t('Details') ?> (<?= count($r['forward_chain_steps']) ?>)
                        </button>
                    <?php else: ?>
                        <span class="er-chain-empty">—</span>
                    <?php endif ?>
                </td>
            </tr>
        <?php endforeach ?>
    <?php endif ?>
    </tbody>
</table>
</div>


<div id="er-chain-modal" class="er-modal" hidden>
    <div class="er-modal-backdrop" data-er-close></div>
    <div class="er-modal-dialog" role="dialog" aria-modal="true" dir="rtl" lang="fa">
        <div class="er-modal-header">
            <h3 id="er-chain-modal-title">زنجیره ارجاع</h3>
            <button type="button" class="er-modal-close" data-er-close aria-label="Close">&times;</button>
        </div>
        <div class="er-modal-body" id="er-chain-modal-body"></div>
    </div>
</div>
<script src="<?= $this->url->dir() ?>plugins/ExecutiveReports/Asset/js/chain_modal.js"></script>
