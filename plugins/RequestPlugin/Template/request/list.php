<?php
$tab = isset($tab) ? $tab : 'inbox';
$inbox = isset($inbox) ? $inbox : array();
$sent = isset($sent) ? $sent : array();
$types = isset($types) ? $types : array();
$statuses = isset($statuses) ? $statuses : array();
$priorities = isset($priorities) ? $priorities : array();
$fi = isset($filters_inbox) ? $filters_inbox : array('q'=>'','type'=>'','status'=>'','priority'=>'');
$fs = isset($filters_sent) ? $filters_sent : array('q'=>'','type'=>'','status'=>'','priority'=>'');
$isAll = ($tab === 'all');
$listBase = $this->url->href('RequestController', 'inbox', array('plugin' => 'RequestPlugin'));

function req_h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}
?>
<div class="page-header req-page-header">
    <h2><i class="fa fa-exchange"></i> <?= t('Requests') ?></h2>
    <ul class="req-header-actions">
        <li>
            <a class="req-btn req-btn-archive" href="<?= $this->url->href('RequestController', 'archive', array('plugin' => 'RequestPlugin')) ?>">
                <i class="fa fa-archive"></i> Archive
            </a>
        </li>
        <li>
            <?= $this->modal->large('plus', 'New Request', 'RequestController', 'create', array('plugin' => 'RequestPlugin')) ?>
        </li>
    </ul>
</div>

<?php if (!$isAll): ?>
<div class="req-dashboard req-dashboard-dual">

    <div class="req-dash-col req-dash-inbox">
        <div class="req-dash-head req-dash-head-inbox">
            <h3><i class="fa fa-inbox"></i> <?= t('Inbox') ?></h3>
            <span class="req-dash-count"><?= count($inbox) ?></span>
        </div>
        <div class="req-search-wrap req-search-wrap-inbox">
            <form method="get" action="?" class="req-search-form">
                <input type="hidden" name="controller" value="RequestController">
                <input type="hidden" name="action" value="inbox">
                <input type="hidden" name="plugin" value="RequestPlugin">
                <div class="req-search-row">
                    <input type="search" name="iq" class="req-search-input" value="<?= req_h($fi['q'] ?? '') ?>" placeholder="<?= t('Search inbox…') ?>">
                    <select name="itype" class="req-search-select">
                        <option value=""><?= t('Type') ?></option>
                        <?php foreach ($types as $t): ?>
                            <option value="<?= req_h($t['code']) ?>" <?= (!empty($fi['type']) && $fi['type'] === $t['code']) ? 'selected' : '' ?>><?= req_h($t['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="istatus" class="req-search-select">
                        <option value=""><?= t('Status') ?></option>
                        <?php foreach ($statuses as $code => $label): ?>
                            <option value="<?= req_h($code) ?>" <?= (!empty($fi['status']) && $fi['status'] === $code) ? 'selected' : '' ?>><?= req_h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="ipriority" class="req-search-select">
                        <option value=""><?= t('Priority') ?></option>
                        <?php foreach ($priorities as $code => $label): ?>
                            <option value="<?= req_h($code) ?>" <?= (isset($fi['priority']) && (string)$fi['priority'] === (string)$code && $fi['priority'] !== '') ? 'selected' : '' ?>><?= req_h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="hidden" name="sq" value="<?= req_h($fs['q'] ?? '') ?>">
                    <input type="hidden" name="stype" value="<?= req_h($fs['type'] ?? '') ?>">
                    <input type="hidden" name="sstatus" value="<?= req_h($fs['status'] ?? '') ?>">
                    <input type="hidden" name="spriority" value="<?= req_h($fs['priority'] ?? '') ?>">
                    <button type="submit" class="btn btn-blue btn-sm"><?= t('Search') ?></button>
                </div>
            </form>
        </div>
        <div class="req-dash-body">
            <?php if (empty($inbox)): ?>
                <div class="req-empty"><?= t('No incoming requests.') ?></div>
            <?php else: ?>
                <?php foreach ($inbox as $r):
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
                <div class="req-card-shell <?= !empty($r['can_delete']) ? 'req-card-has-delete' : '' ?>">
                <a class="req-card <?= $scoreClass ?>" href="<?= $this->url->href('RequestController','show',array('plugin'=>'RequestPlugin','request_id'=>$r['id'])) ?>">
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
                    </div>
                </a>
                <?php if (!empty($r['can_delete'])): ?>
                    <?= $this->render('RequestPlugin:request/quick_delete', array(
                        'id_field' => 'request_id', 'item_id' => $r['id'],
                        'confirm_action' => 'confirmDelete', 'delete_action' => 'delete',
                        'delete_label' => t('Delete request'),
                        'confirm_message' => t('Delete this request?') . ' ' . $r['reference'],
                    )) ?>
                <?php endif ?>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="req-dash-col req-dash-sent">
        <div class="req-dash-head req-dash-head-sent">
            <h3><i class="fa fa-paper-plane"></i> <?= t('Sent') ?></h3>
            <span class="req-dash-count"><?= count($sent) ?></span>
        </div>
        <div class="req-search-wrap req-search-wrap-sent">
            <form method="get" action="?" class="req-search-form">
                <input type="hidden" name="controller" value="RequestController">
                <input type="hidden" name="action" value="inbox">
                <input type="hidden" name="plugin" value="RequestPlugin">
                <div class="req-search-row">
                    <input type="search" name="sq" class="req-search-input" value="<?= req_h($fs['q'] ?? '') ?>" placeholder="<?= t('Search sent…') ?>">
                    <select name="stype" class="req-search-select">
                        <option value=""><?= t('Type') ?></option>
                        <?php foreach ($types as $t): ?>
                            <option value="<?= req_h($t['code']) ?>" <?= (!empty($fs['type']) && $fs['type'] === $t['code']) ? 'selected' : '' ?>><?= req_h($t['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="sstatus" class="req-search-select">
                        <option value=""><?= t('Status') ?></option>
                        <?php foreach ($statuses as $code => $label): ?>
                            <option value="<?= req_h($code) ?>" <?= (!empty($fs['status']) && $fs['status'] === $code) ? 'selected' : '' ?>><?= req_h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="spriority" class="req-search-select">
                        <option value=""><?= t('Priority') ?></option>
                        <?php foreach ($priorities as $code => $label): ?>
                            <option value="<?= req_h($code) ?>" <?= (isset($fs['priority']) && (string)$fs['priority'] === (string)$code && $fs['priority'] !== '') ? 'selected' : '' ?>><?= req_h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="hidden" name="iq" value="<?= req_h($fi['q'] ?? '') ?>">
                    <input type="hidden" name="itype" value="<?= req_h($fi['type'] ?? '') ?>">
                    <input type="hidden" name="istatus" value="<?= req_h($fi['status'] ?? '') ?>">
                    <input type="hidden" name="ipriority" value="<?= req_h($fi['priority'] ?? '') ?>">
                    <button type="submit" class="btn btn-blue btn-sm"><?= t('Search') ?></button>
                </div>
            </form>
        </div>
        <div class="req-dash-body">
            <?php if (empty($sent)): ?>
                <div class="req-empty"><?= t('No sent or forwarded requests.') ?></div>
            <?php else: ?>
                <?php foreach ($sent as $r):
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
                <div class="req-card-shell <?= !empty($r['can_delete']) ? 'req-card-has-delete' : '' ?>">
                <a class="req-card <?= $scoreClass ?>" href="<?= $this->url->href('RequestController','show',array('plugin'=>'RequestPlugin','request_id'=>$r['id'])) ?>">
                    <div class="req-card-top">
                        <span class="req-card-ref"><?= $this->text->e($r['reference']) ?></span>
                        <span class="req-card-badges">
                            <?php if ($typeLabel): ?><span class="req-badge req-badge-type"><?= $this->text->e($typeLabel) ?></span><?php endif; ?>
                            <span class="req-badge req-badge-status status-<?= $this->text->e($status) ?>"><?= $this->text->e(isset($r['status_label']) ? $r['status_label'] : $status) ?></span>
                            <?php if (!empty($r['i_forwarded'])): ?>
                                <span class="req-badge req-badge-fwd"><i class="fa fa-share"></i> <?= t('You forwarded') ?></span>
                            <?php endif; ?>
                            <?php if ($score !== null): ?><span class="req-card-score"><?= $this->text->e($score) ?></span><?php endif; ?>
                        </span>
                    </div>
                    <div class="req-card-title"><?= $this->text->e($r['title']) ?></div>
                    <div class="req-card-meta">
                        <span><i class="fa fa-user"></i> <?= $this->text->e(isset($r['requester_name']) ? $r['requester_name'] : '') ?></span>
                        <span><i class="fa fa-hand-paper-o"></i> <?= $this->text->e(isset($r['holder_name']) ? $r['holder_name'] : '') ?></span>
                        <span><i class="fa fa-folder-o"></i> <?= $this->text->e(isset($r['project_name']) ? $r['project_name'] : '') ?></span>
                    </div>
                </a>
                <?php if (!empty($r['can_delete'])): ?>
                    <?= $this->render('RequestPlugin:request/quick_delete', array(
                        'id_field' => 'request_id', 'item_id' => $r['id'],
                        'confirm_action' => 'confirmDelete', 'delete_action' => 'delete',
                        'delete_label' => t('Delete request'),
                        'confirm_message' => t('Delete this request?') . ' ' . $r['reference'],
                    )) ?>
                <?php endif ?>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php else: ?>
<div class="req-dashboard">
    <div class="req-dash-col">
        <div class="req-dash-head"><h3><?= t('All') ?></h3></div>
        <div class="req-dash-body">
            <?php if (empty($requests)): ?>
                <div class="req-empty"><?= t('No requests.') ?></div>
            <?php else: ?>
                <?php foreach ($requests as $r): ?>
                    <div class="req-card-shell <?= !empty($r['can_delete']) ? 'req-card-has-delete' : '' ?>">
                <a class="req-card" href="<?= $this->url->href('RequestController','show',array('plugin'=>'RequestPlugin','request_id'=>$r['id'])) ?>">
                        <div class="req-card-title"><?= $this->text->e($r['title']) ?></div>
                    </a>
                <?php if (!empty($r['can_delete'])): ?>
                    <?= $this->render('RequestPlugin:request/quick_delete', array(
                        'id_field' => 'request_id', 'item_id' => $r['id'],
                        'confirm_action' => 'confirmDelete', 'delete_action' => 'delete',
                        'delete_label' => t('Delete request'),
                        'confirm_message' => t('Delete this request?') . ' ' . $r['reference'],
                    )) ?>
                <?php endif ?>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>
