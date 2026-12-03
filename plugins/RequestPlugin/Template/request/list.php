<?php
$tab = isset($tab) ? $tab : 'inbox';
$inbox = isset($inbox) ? $inbox : (isset($requests) && $tab === 'inbox' ? $requests : array());
$sent = isset($sent) ? $sent : (isset($requests) && $tab === 'sent' ? $requests : array());
if ($tab === 'all' && empty($inbox) && empty($sent) && !empty($requests)) {
    // single list mode for All
}
$isAll = ($tab === 'all');
?>
<div class="page-header req-page-header">
    <h2><?= t('Requests') ?></h2>
    <ul>
        <li>
            <?= $this->modal->large('plus', t('New Request'), 'RequestController', 'create', array('plugin' => 'RequestPlugin')) ?>
        </li>
    </ul>
</div>

<?php if (!$isAll): ?>
<div class="req-dashboard">
    <div class="req-dash-col req-dash-inbox">
        <div class="req-dash-head req-dash-head-inbox">
            <h3><i class="fa fa-inbox"></i> <?= t('Inbox') ?></h3>
            <span class="req-dash-count"><?= count($inbox) ?></span>
        </div>
        <div class="req-dash-body">
            <?php if (empty($inbox)): ?>
                <div class="req-empty"><?= t('No incoming requests.') ?></div>
            <?php else: ?>
                <?php foreach ($inbox as $r): ?>
                    <?php
                    $score = isset($r['score_total']) && $r['score_total'] !== null ? (float)$r['score_total'] : null;
                    $scoreClass = 'score-none';
                    if ($score !== null) {
                        if ($score >= 70) $scoreClass = 'score-high';
                        elseif ($score >= 40) $scoreClass = 'score-mid';
                        else $scoreClass = 'score-low';
                    }
                    ?>
                    <a class="req-card <?= $scoreClass ?>"
                       href="<?= $this->url->href('RequestController','show',array('plugin'=>'RequestPlugin','request_id'=>$r['id'])) ?>">
                        <div class="req-card-top">
                            <span class="req-card-ref"><?= $this->text->e($r['reference']) ?></span>
                            <?php if ($score !== null): ?>
                                <span class="req-card-score"><?= $this->text->e($score) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="req-card-title"><?= $this->text->e($r['title']) ?></div>
                        <div class="req-card-meta">
                            <span><?= $this->text->e(isset($r['requester_name']) ? $r['requester_name'] : '') ?></span>
                            <span class="req-status req-status-<?= $this->text->e($r['status']) ?>"><?= $this->text->e(isset($r['status_label']) ? $r['status_label'] : $r['status']) ?></span>
                        </div>
                        <?php if (!empty($r['request_type'])): ?>
                            <span class="req-card-type"><?= $this->text->e($r['request_type']) ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="req-dash-col req-dash-sent">
        <div class="req-dash-head req-dash-head-sent">
            <h3><i class="fa fa-paper-plane"></i> <?= t('Sent') ?></h3>
            <span class="req-dash-count"><?= count($sent) ?></span>
        </div>
        <div class="req-dash-body">
            <?php if (empty($sent)): ?>
                <div class="req-empty"><?= t('No sent requests.') ?></div>
            <?php else: ?>
                <?php foreach ($sent as $r): ?>
                    <?php
                    $score = isset($r['score_total']) && $r['score_total'] !== null ? (float)$r['score_total'] : null;
                    $scoreClass = 'score-none';
                    if ($score !== null) {
                        if ($score >= 70) $scoreClass = 'score-high';
                        elseif ($score >= 40) $scoreClass = 'score-mid';
                        else $scoreClass = 'score-low';
                    }
                    ?>
                    <a class="req-card <?= $scoreClass ?>"
                       href="<?= $this->url->href('RequestController','show',array('plugin'=>'RequestPlugin','request_id'=>$r['id'])) ?>">
                        <div class="req-card-top">
                            <span class="req-card-ref"><?= $this->text->e($r['reference']) ?></span>
                            <?php if ($score !== null): ?>
                                <span class="req-card-score"><?= $this->text->e($score) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="req-card-title"><?= $this->text->e($r['title']) ?></div>
                        <div class="req-card-meta">
                            <span><?= $this->text->e(isset($r['holder_name']) ? $r['holder_name'] : '') ?></span>
                            <span class="req-status req-status-<?= $this->text->e($r['status']) ?>"><?= $this->text->e(isset($r['status_label']) ? $r['status_label'] : $r['status']) ?></span>
                        </div>
                        <?php if (!empty($r['request_type'])): ?>
                            <span class="req-card-type"><?= $this->text->e($r['request_type']) ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php else: ?>
    <!-- All tab: table view -->
    <div class="table-list">
        <?php if (empty($requests)): ?>
            <p class="alert"><?= t('No requests found.') ?></p>
        <?php else: ?>
            <table class="table-fixed table-small">
                <thead>
                <tr>
                    <th><?= t('Reference') ?></th>
                    <th><?= t('Title') ?></th>
                    <th><?= t('Score') ?></th>
                    <th><?= t('Status') ?></th>
                    <th><?= t('Updated') ?></th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($requests as $r): ?>
                    <tr>
                        <td><strong><?= $this->text->e($r['reference']) ?></strong></td>
                        <td><?= $this->url->link($this->text->e($r['title']), 'RequestController', 'show', array('plugin'=>'RequestPlugin','request_id'=>$r['id'])) ?></td>
                        <td><?= isset($r['score_total']) ? $this->text->e($r['score_total']) : '—' ?></td>
                        <td><span class="req-status req-status-<?= $this->text->e($r['status']) ?>"><?= $this->text->e(isset($r['status_label'])?$r['status_label']:$r['status']) ?></span></td>
                        <td><?= $this->dt->datetime(!empty($r['updated_at']) ? strtotime($r['updated_at']) : 0) ?></td>
                        <td><?= $this->url->link(t('Open'), 'RequestController', 'show', array('plugin'=>'RequestPlugin','request_id'=>$r['id']), false, 'btn btn-blue btn-sm') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
<?php endif; ?>
