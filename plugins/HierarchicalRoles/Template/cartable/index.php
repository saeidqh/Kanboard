<?php
/**
 * My Cartable – board view (columns + cards), all user-related tasks across projects.
 */
$priorityLabels = array(
    1 => array('Low', '#78909c'),
    2 => array('Medium', '#1e88e5'),
    3 => array('High', '#fb8c00'),
    4 => array('Emergency', '#e53935'),
);
$columns = isset($columns) ? $columns : array();
$tasks_by_column = isset($tasks_by_column) ? $tasks_by_column : array();
$total = isset($total) ? (int) $total : 0;
?>
<section id="hr-cartable-board" class="hr-cartable-board">
    <div class="project-header">
        <div class="project-header-title">
            <h1><?= t('My Cartable') ?></h1>
            <span class="hr-cartable-count"><?= $total ?> <?= t('tasks') ?></span>
        </div>
        <?php if (!empty($contexts)): ?>
            <div class="hr-cartable-roles">
                <?php foreach ($contexts as $c): ?>
                    <span class="hr-role-pill"><?= $this->text->e($c['label']) ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="board-container hr-board-container">
        <div class="board" id="hr-board">
            <?php foreach ($columns as $colName): ?>
                <?php $colTasks = isset($tasks_by_column[$colName]) ? $tasks_by_column[$colName] : array(); ?>
                <div class="board-column" data-column="<?= $this->text->e($colName) ?>">
                    <div class="board-column-header">
                        <span class="board-column-title"><?= $this->text->e($colName) ?></span>
                        <span class="board-column-count"><?= count($colTasks) ?></span>
                    </div>
                    <div class="board-task-list">
                        <?php if (empty($colTasks)): ?>
                            <div class="hr-column-empty"><?= t('No tasks') ?></div>
                        <?php endif; ?>
                        <?php foreach ($colTasks as $task): ?>
                            <?php
                            $prio = isset($task['priority']) ? (int) $task['priority'] : 2;
                            if (!isset($priorityLabels[$prio])) {
                                $prio = 2;
                            }
                            list($prioLabel, $prioColor) = $priorityLabels[$prio];
                            $due = !empty($task['date_due']) ? date('Y-m-d', (int) $task['date_due']) : '';
                            $taskUrl = $this->url->href('TaskViewController', 'show', array(
                                'task_id' => $task['id'],
                                'project_id' => $task['project_id'],
                            ));
                            $boardUrl = $this->url->href('BoardViewController', 'show', array(
                                'project_id' => $task['project_id'],
                            ));
                            ?>
                            <div class="task-board task-board-status-open hr-task-card"
                                 data-task-id="<?= (int) $task['id'] ?>">
                                <div class="task-board-header">
                                    <a href="<?= $taskUrl ?>" class="task-board-title">
                                        #<?= (int) $task['id'] ?> <?= $this->text->e($task['title']) ?>
                                    </a>
                                </div>
                                <div class="hr-task-meta">
                                    <a class="hr-proj-badge" href="<?= $boardUrl ?>"><?= $this->text->e($task['project_name']) ?></a>
                                    <?php if ($task['role_title'] !== ''): ?>
                                        <span class="hr-role-badge"><?= $this->text->e($task['role_title']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="hr-task-footer">
                                    <span class="hr-prio" style="color:<?= $prioColor ?>;border-color:<?= $prioColor ?>"><?= $this->text->e($prioLabel) ?></span>
                                    <?php if ($task['owner_name'] !== ''): ?>
                                        <span class="hr-assignee"><?= $this->text->e($task['owner_name']) ?></span>
                                    <?php endif; ?>
                                    <?php if ($due !== ''): ?>
                                        <span class="hr-due"><?= $this->text->e($due) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<style>
.hr-cartable-board{padding:12px 16px 32px}
.hr-cartable-board .project-header{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px}
.hr-cartable-board .project-header-title{display:flex;align-items:baseline;gap:12px}
.hr-cartable-board .project-header-title h1{margin:0;font-size:20px}
.hr-cartable-count{color:#78909c;font-size:13px}
.hr-cartable-roles{display:flex;flex-wrap:wrap;gap:6px}
.hr-role-pill{background:#e3f2fd;color:#0d47a1;padding:4px 10px;border-radius:12px;font-size:12px}
.hr-board-container{overflow-x:auto}
#hr-board.board{display:flex;gap:12px;align-items:flex-start;min-height:60vh}
.hr-cartable-board .board-column{
  flex:1 1 220px;min-width:220px;max-width:320px;
  background:#eceff1;border-radius:8px;padding:8px;display:flex;flex-direction:column;max-height:calc(100vh - 160px);
}
.hr-cartable-board .board-column-header{
  display:flex;justify-content:space-between;align-items:center;
  padding:6px 8px 10px;font-weight:700;font-size:13px;color:#37474f;
}
.hr-cartable-board .board-column-count{
  background:#cfd8dc;border-radius:10px;padding:1px 8px;font-size:12px;
}
.hr-cartable-board .board-task-list{overflow-y:auto;flex:1;padding:2px}
.hr-column-empty{color:#90a4ae;font-size:12px;text-align:center;padding:16px 8px}
.hr-task-card{
  background:#fff;border-radius:6px;padding:10px;margin:0 0 8px;
  box-shadow:0 1px 2px rgba(0,0,0,.08);border-left:3px solid #90caf9;
}
.hr-task-card .task-board-title{font-weight:600;color:#1565c0;text-decoration:none;font-size:13px;line-height:1.35}
.hr-task-card .task-board-title:hover{text-decoration:underline}
.hr-task-meta{margin-top:6px;display:flex;flex-wrap:wrap;gap:4px}
.hr-proj-badge{background:#e8f5e9;color:#2e7d32;padding:1px 6px;border-radius:4px;font-size:11px;text-decoration:none;font-weight:600}
.hr-role-badge{background:#fff3e0;color:#e65100;padding:1px 6px;border-radius:4px;font-size:11px}
.hr-task-footer{margin-top:8px;display:flex;flex-wrap:wrap;gap:6px;align-items:center;font-size:11px;color:#607d8b}
.hr-prio{display:inline-block;padding:1px 6px;border:1px solid;border-radius:8px;font-weight:700;font-size:10px}
.hr-assignee{font-weight:600}
.hr-due{margin-left:auto}
</style>
