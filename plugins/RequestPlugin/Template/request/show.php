<?php
$rq = $request;
$statusLabel = isset($statuses[$rq['status']]) ? $statuses[$rq['status']] : $rq['status'];
$priorityLabel = isset($priorities[$rq['priority']]) ? $priorities[$rq['priority']] : $rq['priority'];
$categoryLabel = isset($categories[$rq['category']]) ? $categories[$rq['category']] : $rq['category'];
?>
<div class="page-header">
    <h2>
        <span class="req-ref"><?= $this->text->e($rq['reference']) ?></span>
        <?= $this->text->e($rq['title']) ?>
        <?php if (!empty($rq['linked_task_id'])): ?>
            <span class="req-badge req-badge-task"><?= t('Converted to Task') ?> #<?= (int) $rq['linked_task_id'] ?></span>
        <?php endif ?>
    </h2>
    <ul>
        <li><?= $this->url->link(t('Back to list'), 'RequestController', 'inbox', array('plugin' => 'RequestPlugin')) ?></li>
    </ul>
</div>

<div class="req-show-grid">
    <div class="req-show-main">
        <div class="panel">
            <div class="req-meta">
                <span class="req-status req-status-<?= $this->text->e($rq['status']) ?>"><?= $this->text->e($statusLabel) ?></span>
                <span class="req-meta-item"><strong><?= t('Priority') ?>:</strong> <?= $this->text->e($priorityLabel) ?></span>
                <span class="req-meta-item"><strong><?= t('Category') ?>:</strong> <?= $this->text->e($categoryLabel) ?></span>
                <?php if (!empty($rq['project'])): ?>
                    <span class="req-meta-item"><strong><?= t('Project') ?>:</strong> <?= $this->text->e($rq['project']['name']) ?></span>
                <?php endif ?>
            </div>

            <div class="req-people">
                <div><strong><?= t('Requester') ?>:</strong> <?= $this->text->e($rq['requester']['name'] ?: $rq['requester']['username']) ?></div>
                <div><strong><?= t('Assignee') ?>:</strong> <?= $this->text->e($rq['assignee']['name'] ?: $rq['assignee']['username']) ?></div>
                <div><strong><?= t('Current holder') ?>:</strong> <?= $this->text->e($rq['holder']['name'] ?: $rq['holder']['username']) ?></div>
            </div>

            <h3><?= t('Description') ?></h3>
            <div class="markdown">
                <?= $this->text->markdown($rq['description']) ?>
            </div>


            <?php if (!empty($attachments)): ?>
                <h3><?= t('Attachments') ?></h3>
                <ul class="req-attachments">
                    <?php foreach ($attachments as $att): ?>
                        <li class="req-attachment-item">
                            <a href="<?= $this->url->href('RequestController', 'downloadAttachment', array('plugin' => 'RequestPlugin', 'attachment_id' => $att['id'])) ?>"
                               class="req-attachment-link" title="<?= t('Download') ?>">
                                <i class="fa fa-paperclip"></i>
                                <?= $this->text->e($att['filename']) ?>
                            </a>
                            <span class="req-attachment-meta">
                                <?php if (!empty($att['size'])): ?>
                                    (<?= round($att['size'] / 1024, 1) ?> KB)
                                <?php endif ?>
                                <?php if (!empty($att['created_at'])): ?>
                                    — <?= $this->dt->datetime(strtotime($att['created_at'])) ?>
                                <?php endif ?>
                            </span>
                        </li>
                    <?php endforeach ?>
                </ul>
            <?php endif ?>

            <?php if (!empty($rq['acceptance_note'])): ?>
                <div class="alert alert-success">
                    <strong><?= t('Acceptance note') ?>:</strong>
                    <?= $this->text->e($rq['acceptance_note']) ?>
                </div>
            <?php endif ?>

            <?php if (!empty($rq['rejection_reason'])): ?>
                <div class="alert alert-error">
                    <strong><?= t('Rejection reason') ?>:</strong>
                    <?= $this->text->e($rq['rejection_reason']) ?>
                </div>
            <?php endif ?>

            <?php if (!empty($rq['linked_task_id']) && !empty($rq['task'])): ?>
                <div class="alert">
                    <strong><?= t('Linked task') ?>:</strong>
                    <?= $this->url->link(
                        '#' . $rq['linked_task_id'] . ' — ' . $rq['task']['title'],
                        'TaskViewController',
                        'show',
                        array('task_id' => $rq['linked_task_id'], 'project_id' => $rq['project_id'])
                    ) ?>
                    <?php if (!empty($rq['converter'])): ?>
                        <br><small><?= t('Converted by') ?> <?= $this->text->e($rq['converter']['name'] ?: $rq['converter']['username']) ?>
                        — <?= $this->dt->datetime(!empty($rq['converted_at']) ? strtotime($rq['converted_at']) : 0) ?></small>
                    <?php endif ?>
                </div>
            <?php endif ?>
        </div>

        <!-- Actions -->
        <?php if ($can_act || $can_convert || $can_forward || $is_requester || $is_holder): ?>
        <div class="panel req-actions">
            <h3><?= t('Actions') ?></h3>
            <?php if (!empty($can_edit)): ?>
                <div class="req-edit-link" style="margin-bottom:12px;">
                    <?= $this->url->link(
                        t('Edit request'),
                        'RequestController',
                        'edit',
                        array('plugin' => 'RequestPlugin', 'request_id' => $rq['id']),
                        false,
                        'btn btn-blue'
                    ) ?>
                </div>
            <?php endif ?>
            <div class="req-action-help">
                <p><strong><?= t('Accept') ?>:</strong> <?= t('You take ownership. Request stays in your Inbox until you Mark Complete (or someone forwards again).') ?></p>
                <p><strong><?= t('Reject') ?>:</strong> <?= t('You decline. Request leaves Inbox and is closed as Rejected for the sender.') ?></p>
                <p><strong><?= t('Forward') ?>:</strong> <?= t('Leaves your Inbox and appears in your Sent with a “You forwarded” badge.') ?></p>
                <p><strong><?= t('Mark Complete') ?>:</strong> <?= t('Work is finished. Closes the request for everyone.') ?></p>
            </div>
            <div class="req-action-buttons">
                <?php if ($can_act && in_array($rq['status'], array('submitted', 'forwarded', 'under_review'), true)): ?>
                    <form method="post" action="<?= $this->url->href('RequestController', 'accept', array('plugin' => 'RequestPlugin', 'request_id' => $rq['id'])) ?>" class="req-inline-form">
                        <?= $this->form->csrf() ?>
                        <input type="text" name="note" placeholder="<?= t('Optional acceptance note') ?>" class="form-input-small">
                        <button type="submit" class="btn btn-blue"><?= t('Accept') ?></button>
                    </form>
                    <form method="post" action="<?= $this->url->href('RequestController', 'reject', array('plugin' => 'RequestPlugin', 'request_id' => $rq['id'])) ?>" class="req-inline-form">
                        <?= $this->form->csrf() ?>
                        <input type="text" name="reason" placeholder="<?= t('Rejection reason') ?>" class="form-input-small" required>
                        <button type="submit" class="btn btn-red"><?= t('Reject') ?></button>
                    </form>
                <?php endif ?>

                <?php if ($can_forward): ?>
                    <?php
                        // REQUEST forward = BOTTOM-UP targets (parents / requestable), never task assignable list
                        $forwardTargets = isset($forward_targets) ? $forward_targets : array();
                        $fwdJson = array();
                        foreach ($forwardTargets as $key => $t) {
                            $users = array();
                            if (!empty($t['users']) && is_array($t['users'])) {
                                foreach ($t['users'] as $uid => $uname) {
                                    $users[] = array('id' => (int) $uid, 'name' => $uname);
                                }
                            }
                            $fwdJson[] = array(
                                'key' => (string) $key,
                                'label' => isset($t['label']) ? $t['label'] : '',
                                'role_id' => (int) $t['role_id'],
                                'project_id' => (int) $t['project_id'],
                                'is_vacant' => !empty($t['is_vacant']),
                                'users' => $users,
                            );
                        }
                        $fwdJsonStr = json_encode($fwdJson, JSON_UNESCAPED_UNICODE);
                    ?>
                    <form method="post" action="<?= $this->url->href('RequestController', 'forward', array('plugin' => 'RequestPlugin', 'request_id' => $rq['id'])) ?>" class="req-inline-form req-forward-form">
                        <?= $this->form->csrf() ?>
                        <div data-hr-person-first="request-forward"
                             data-hr-targets="<?= $this->text->e($fwdJsonStr) ?>"
                             style="display:flex;flex-wrap:wrap;gap:8px;align-items:flex-end;">
                            <select name="to_user_id" id="form-assignee_id-fwd"
                                    class="hr-person-select hr-user-select req-forward-user" required
                                    data-placeholder="<?= t('Select person') ?>"
                                    data-vacant-label="<?= t('Vacant roles (no person)') ?>">
                                <option value="">— <?= t('Select person') ?> —</option>
                            </select>
                            <select id="hr-role-select-fwd" class="hr-role-select req-forward-role" required
                                    data-placeholder="<?= t('Select role') ?>">
                                <option value="">— <?= t('Select person first') ?> —</option>
                            </select>
                            <input type="hidden" name="owner_role_id" id="hr-owner-role-id-fwd" class="hr-owner-role-id" value="">
                            <input type="text" name="note" placeholder="<?= t('Note (optional)') ?>" class="form-input-small">
                            <button type="submit" class="btn btn-blue"><?= t('Forward') ?></button>
                        </div>
                    </form>
                    <?php if (empty($forwardTargets)): ?>
                        <p class="alert alert-info" style="margin-top:8px;"><?= t('No upward role targets for request forward.') ?></p>
                    <?php endif; ?>
                <?php endif ?>

                <?php if ($can_convert): ?>
                    <div class="req-convert-wrap">
                        <?= $this->modal->large(
                            'tasks',
                            t('Convert to Task'),
                            'RequestController',
                            'convert',
                            array('plugin' => 'RequestPlugin', 'request_id' => $rq['id'])
                        ) ?>
                    </div>
                <?php endif ?>

                <?php if (($is_holder || $is_requester) && !in_array($rq['status'], array('completed', 'cancelled', 'rejected'), true)): ?>
                    <form method="post" action="<?= $this->url->href('RequestController', 'complete', array('plugin' => 'RequestPlugin', 'request_id' => $rq['id'])) ?>" class="req-inline-form">
                        <?= $this->form->csrf() ?>
                        <input type="text" name="note" placeholder="<?= t('Completion note') ?>" class="form-input-small">
                        <button type="submit" class="btn"><?= t('Mark Completed') ?></button>
                    </form>
                <?php endif ?>
            </div>
        </div>
        <?php endif ?>

        <!-- Comments -->
        <div class="panel">
            <h3><?= t('Discussion') ?></h3>
            <?php if (empty($comments)): ?>
                <p class="form-help"><?= t('No comments yet.') ?></p>
            <?php else: ?>
                <ul class="req-comments">
                    <?php foreach ($comments as $c): ?>
                        <li>
                            <div class="req-comment-head">
                                <strong><?= $this->text->e($c['user_name']) ?></strong>
                                <small><?= $this->dt->datetime(!empty($c['created_at']) ? strtotime($c['created_at']) : 0) ?></small>
                            </div>
                            <div class="req-comment-body"><?= nl2br($this->text->e($c['comment'])) ?></div>
                        </li>
                    <?php endforeach ?>
                </ul>
            <?php endif ?>

            <form method="post" action="<?= $this->url->href('RequestController', 'comment', array('plugin' => 'RequestPlugin', 'request_id' => $rq['id'])) ?>" class="req-comment-form">
                <?= $this->form->csrf() ?>
                <textarea name="comment" rows="3" required placeholder="<?= t('Write a reply…') ?>"></textarea>
                <div class="form-actions">
                    <button type="submit" class="btn btn-blue"><?= t('Add comment') ?></button>
                </div>
            </form>
        </div>
    </div>

    <div class="req-show-side">
        <div class="panel">
            <h3><?= t('Timeline') ?></h3>
            <?php if (empty($history)): ?>
                <p class="form-help"><?= t('No history yet.') ?></p>
            <?php else: ?>
                <ul class="req-timeline">
                    <?php foreach ($history as $h): ?>
                        <li class="req-timeline-item">
                            <div class="req-timeline-action">
                                <strong><?= $this->text->e(ucfirst(str_replace('_', ' ', $h['action']))) ?></strong>
                                <small><?= $this->dt->datetime(!empty($h['created_at']) ? strtotime($h['created_at']) : 0) ?></small>
                            </div>
                            <div class="req-timeline-who">
                                <?= $this->text->e($h['user_name']) ?>
                                <?php if (!empty($h['to_user_name'])): ?>
                                    → <?= $this->text->e($h['to_user_name']) ?>
                                <?php endif ?>
                            </div>
                            <?php if (!empty($h['note'])): ?>
                                <div class="req-timeline-note"><?= $this->text->e($h['note']) ?></div>
                            <?php endif ?>
                        </li>
                    <?php endforeach ?>
                </ul>
            <?php endif ?>
        </div>

        <div class="panel">
            <h3><?= t('Dates') ?></h3>
            <ul class="no-bullet">
                <li><strong><?= t('Created') ?>:</strong> <?= $this->dt->datetime(!empty($rq['created_at']) ? strtotime($rq['created_at']) : 0) ?></li>
                <li><strong><?= t('Updated') ?>:</strong> <?= $this->dt->datetime(!empty($rq['updated_at']) ? strtotime($rq['updated_at']) : 0) ?></li>
                <?php if (!empty($rq['due_date'])): ?>
                    <li><strong><?= t('Due date') ?>:</strong> <?= $this->dt->date(!empty($rq['due_date']) ? strtotime($rq['due_date']) : 0) ?></li>
                <?php endif ?>
                <?php if (!empty($rq['needed_by'])): ?>
                    <li><strong><?= t('Needed by') ?>:</strong> <?= $this->dt->date(!empty($rq['needed_by']) ? strtotime($rq['needed_by']) : 0) ?></li>
                <?php endif ?>
                <?php if (!empty($rq['closed_at'])): ?>
                    <li><strong><?= t('Closed') ?>:</strong> <?= $this->dt->datetime(!empty($rq['closed_at']) ? strtotime($rq['closed_at']) : 0) ?></li>
                <?php endif ?>
            </ul>
        </div>
    </div>
</div>
