<?php
$archive = isset($archive) ? $archive : array();
$types = isset($types) ? $types : array();
$statuses = isset($statuses) ? $statuses : array();
$priorities = isset($priorities) ? $priorities : array();
$fa = isset($filters_archive) ? $filters_archive : array('q'=>'','type'=>'','status'=>'','priority'=>'');

function req_arch_h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}
?>
<div class="page-header req-page-header">
    <h2><i class="fa fa-archive"></i> Archive</h2>
    <ul class="req-header-actions">
        <li>
            <a class="req-btn req-btn-back" href="<?= $this->url->href('RequestController', 'inbox', array('plugin' => 'RequestPlugin')) ?>">
                <i class="fa fa-arrow-left"></i> Back to Requests
            </a>
        </li>
        <li>
            <?= $this->modal->large('plus', 'New Request', 'RequestController', 'create', array('plugin' => 'RequestPlugin')) ?>
        </li>
    </ul>
</div>

<div class="req-archive-page">
    <div class="req-archive-panel">
        <div class="req-dash-head req-dash-head-archive">
            <h3><i class="fa fa-archive"></i> Completed &amp; closed</h3>
            <span class="req-dash-count"><?= count($archive) ?></span>
        </div>

        <div class="req-search-wrap req-search-wrap-archive">
            <form method="get" action="?" class="req-search-form">
                <input type="hidden" name="controller" value="RequestController">
                <input type="hidden" name="action" value="archive">
                <input type="hidden" name="plugin" value="RequestPlugin">
                <div class="req-search-row">
                    <input type="search" name="aq" class="req-search-input" value="<?= req_arch_h($fa['q'] ?? '') ?>" placeholder="Search archive…">
                    <select name="atype" class="req-search-select">
                        <option value="">Type</option>
                        <?php foreach ($types as $t): ?>
                            <option value="<?= req_arch_h($t['code']) ?>" <?= (!empty($fa['type']) && $fa['type'] === $t['code']) ? 'selected' : '' ?>><?= req_arch_h($t['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="astatus" class="req-search-select">
                        <option value="">Status</option>
                        <?php foreach ($statuses as $code => $label): ?>
                            <?php if (!in_array($code, array('completed','rejected','cancelled'), true)) continue; ?>
                            <option value="<?= req_arch_h($code) ?>" <?= (!empty($fa['status']) && $fa['status'] === $code) ? 'selected' : '' ?>><?= req_arch_h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="apriority" class="req-search-select">
                        <option value="">Priority</option>
                        <?php foreach ($priorities as $code => $label): ?>
                            <option value="<?= req_arch_h($code) ?>" <?= (isset($fa['priority']) && (string)$fa['priority'] === (string)$code && $fa['priority'] !== '') ? 'selected' : '' ?>><?= req_arch_h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-blue btn-sm">Search</button>
                </div>
            </form>
        </div>

        <div class="req-dash-body req-archive-body">
            <?php if (empty($archive)): ?>
                <div class="req-empty">No archived requests.</div>
            <?php else: ?>
                <div class="req-archive-grid">
                <?php foreach ($archive as $r):
                    $score = isset($r['score_total']) && $r['score_total'] !== null ? (float)$r['score_total'] : null;
                    $scoreClass = 'score-none';
                    if ($score !== null) {
                        if ($score >= 70) $scoreClass = 'score-high';
                        elseif ($score >= 40) $scoreClass = 'score-mid';
                        else $scoreClass = 'score-low';
                    }
                    $status = isset($r['status']) ? $r['status'] : '';
                    $typeLabel = isset($r['type_label']) ? $r['type_label'] : '';
                ?>
                <a class="req-card req-archive-card <?= $scoreClass ?>" href="<?= $this->url->href('RequestController','show',array('plugin'=>'RequestPlugin','request_id'=>$r['id'])) ?>">
                    <div class="req-card-top">
                        <span class="req-card-ref"><?= $this->text->e($r['reference']) ?></span>
                        <span class="req-card-badges">
                            <?php if ($typeLabel): ?><span class="req-badge req-badge-type"><?= $this->text->e($typeLabel) ?></span><?php endif; ?>
                            <span class="req-badge req-badge-status status-<?= $this->text->e($status) ?>"><?= $this->text->e(isset($r['status_label']) ? $r['status_label'] : $status) ?></span>
                            <?php if ($score !== null): ?><span class="req-card-score"><?= $this->text->e($score) ?></span><?php endif; ?>
                        </span>
                    </div>
                    <div class="req-card-title"><?= $this->text->e($r['title']) ?></div>
                    <div class="req-card-meta">
                        <span><i class="fa fa-user"></i> <?= $this->text->e(isset($r['requester_name']) ? $r['requester_name'] : '') ?></span>
                        <span><i class="fa fa-hand-paper-o"></i> <?= $this->text->e(isset($r['holder_name']) ? $r['holder_name'] : '') ?></span>
                        <span><i class="fa fa-folder-o"></i> <?= $this->text->e(isset($r['project_name']) ? $r['project_name'] : '') ?></span>
                        <?php if (!empty($r['linked_task_id'])): ?>
                            <span><i class="fa fa-tasks"></i> #<?= (int)$r['linked_task_id'] ?></span>
                        <?php endif; ?>
                    </div>
                </a>
                <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
