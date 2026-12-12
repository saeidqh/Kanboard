<?php $filter_action = 'department'; ?>
<div class="page-header er-page-header">
    <h2><i class="fa fa-building"></i> <?= t('Department Workload Report') ?></h2>
    <ul class="er-tabs">
        <li><?= $this->url->link(t('Lifecycle'), 'ReportController', 'lifecycle', array('plugin' => 'ExecutiveReports')) ?></li>
        <li><?= $this->url->link(t('Department'), 'ReportController', 'department', array('plugin' => 'ExecutiveReports')) ?></li>
        <li><?= $this->url->link('Smart Messages', 'ReportController', 'smartMessages', array('plugin' => 'ExecutiveReports')) ?></li>
    </ul>
    <ul>
        <li>
            <a class="btn btn-blue" href="<?= $this->url->href('ReportController', 'exportDepartment', array(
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
    'filter_action' => 'department',
)) ?>

<div class="er-summary">
    <div class="er-box er-box-total"><div class="er-box-val"><?= (int)$summary['departments'] ?></div><div class="er-box-lbl"><?= t('Departments') ?></div></div>
    <div class="er-box er-box-open"><div class="er-box-val"><?= (int)$summary['holders'] ?></div><div class="er-box-lbl"><?= t('Holders') ?></div></div>
    <div class="er-box er-box-prog"><div class="er-box-val"><?= (int)$summary['total'] ?></div><div class="er-box-lbl"><?= t('Tasks') ?></div></div>
    <div class="er-box er-box-closed"><div class="er-box-val"><?= (int)$summary['closed'] ?></div><div class="er-box-lbl"><?= t('Closed') ?></div></div>
    <div class="er-box er-box-overdue"><div class="er-box-val"><?= (int)$summary['overdue'] ?></div><div class="er-box-lbl"><?= t('Overdue') ?></div></div>
</div>

<div class="table-responsive er-table-wrap">
<table class="table-fixed table-small er-table">
    <thead>
        <tr>
            <th><?= t('Department') ?></th>
            <th><?= t('Holder') ?></th>
            <th><?= t('Project') ?></th>
            <th><?= t('Total') ?></th>
            <th><?= t('Open') ?></th>
            <th><?= t('Closed') ?></th>
            <th><?= t('Overdue') ?></th>
            <th><?= t('Avg Progress Self') ?></th>
            <th><?= t('Avg Progress Accept') ?></th>
            <th><?= t('Load') ?></th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($rows)): ?>
        <tr><td colspan="10" class="er-empty"><?= t('No data for this scope / filter.') ?></td></tr>
    <?php else: ?>
        <?php
        $max = 1;
        foreach ($rows as $r) { if ($r['total'] > $max) $max = $r['total']; }
        foreach ($rows as $r):
            $pct = round($r['total'] * 100 / $max);
        ?>
            <tr>
                <td><strong><?= $this->text->e($r['department']) ?></strong></td>
                <td><?= $this->text->e($r['owner_name']) ?></td>
                <td><?= $this->text->e($r['project_name']) ?></td>
                <td><?= (int)$r['total'] ?></td>
                <td><?= (int)$r['open'] ?></td>
                <td><?= (int)$r['closed'] ?></td>
                <td class="<?= $r['overdue'] > 0 ? 'er-neg' : '' ?>"><?= (int)$r['overdue'] ?></td>
                <td><?= $r['avg_manual'] !== null ? $r['avg_manual'].'%' : '—' ?></td>
                <td><?= $r['avg_accept'] !== null ? $r['avg_accept'].'%' : '—' ?></td>
                <td class="er-bar-cell">
                    <div class="er-bar"><span style="width:<?= $pct ?>%"></span></div>
                </td>
            </tr>
        <?php endforeach ?>
    <?php endif ?>
    </tbody>
</table>
</div>
