<?php $filter_action = 'lifecycle'; ?>
<div class="page-header er-page-header">
    <h2><i class="fa fa-sitemap"></i> <?= t('Task Lifecycle Report') ?></h2>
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

<?= $this->render('ExecutiveReports:report/_filters', array('filters'=>$filters,'projects'=>$projects,'filter_action'=>'lifecycle')) ?>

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
        <tr><td colspan="12" class="er-empty"><?= t('No tasks for this scope / filter.') ?></td></tr>
    <?php else: ?>
        <?php foreach ($rows as $r): ?>
            <tr class="<?= $r['is_closed'] ? 'er-row-closed' : (($r['remain_days'] !== null && $r['remain_days'] < 0) ? 'er-row-overdue' : '') ?>">
                <td>
                    <a href="<?= $this->url->href('TaskViewController','show',array('task_id'=>$r['id'],'project_id'=>$r['project_id'])) ?>">#<?= (int)$r['id'] ?></a>
                </td>
                <td class="er-title"><?= $this->text->e($r['title']) ?></td>
                <td><?= $this->text->e($r['project_name']) ?></td>
                <td><?= $this->text->e($r['department']) ?></td>
                <td><?= $this->text->e($r['creator_name']) ?></td>
                <td><strong><?= $this->text->e($r['owner_name']) ?></strong></td>
                <td><span class="er-pill <?= $r['is_closed'] ? 'er-pill-closed' : 'er-pill-open' ?>"><?= $this->text->e($r['status_label']) ?></span></td>
                <td><?= $r['elapsed_days'] !== null ? (int)$r['elapsed_days'].'d' : '—' ?></td>
                <td class="<?= ($r['remain_days'] !== null && $r['remain_days'] < 0) ? 'er-neg' : '' ?>">
                    <?= $r['remain_days'] !== null ? (int)$r['remain_days'].'d' : '—' ?>
                </td>
                <td><?= $r['manual_progress'] !== null && $r['manual_progress'] !== '' ? $this->text->e($r['manual_progress']).'%' : '—' ?></td>
                <td><?= $r['accept_progress'] !== null && $r['accept_progress'] !== '' ? $this->text->e($r['accept_progress']).'%' : '—' ?></td>
                <td class="er-chain"><?= $this->text->e($r['forward_chain'] ?: '—') ?></td>
            </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>
</div>
