<?php
/**
 * Compact Timeline (Request-style) for native project_activities of this task.
 */
$events = array();
$taskId = (int) $task['id'];

try {
    $events = $this->task->db->table('project_activities')
        ->eq('task_id', $taskId)
        ->desc('date_creation')
        ->limit(80)
        ->findAll();
} catch (Exception $e) {
    $events = array();
}

if (!is_array($events)) {
    $events = array();
}

/**
 * Human label for event_name
 */
$labelFor = function ($name) {
    $name = (string) $name;
    $map = array(
        'task.create' => t('Created'),
        'task.update' => t('Updated'),
        'task.close' => t('Closed'),
        'task.open' => t('Opened'),
        'task.move.column' => t('Moved column'),
        'task.move.position' => t('Moved position'),
        'task.move.swimlane' => t('Moved swimlane'),
        'task.assignee_change' => t('Assignee changed'),
        'task.file.create' => t('File added'),
        'task.file.destroy' => t('File removed'),
        'comment.create' => t('Commented'),
        'comment.update' => t('Comment updated'),
        'comment.delete' => t('Comment deleted'),
        'subtask.create' => t('Subtask created'),
        'subtask.update' => t('Subtask updated'),
        'subtask.delete' => t('Subtask deleted'),
        'task_internal_link.create_update' => t('Link updated'),
        'task_internal_link.delete' => t('Link removed'),
    );
    if (isset($map[$name])) {
        return $map[$name];
    }
    // fallback: last segment, words
    $parts = explode('.', $name);
    $last = str_replace('_', ' ', end($parts));
    return ucfirst($last);
};

$authorOf = function ($event) {
    if (!empty($event['author_name'])) {
        return $event['author_name'];
    }
    if (!empty($event['author_username'])) {
        return $event['author_username'];
    }
    if (!empty($event['username'])) {
        return $event['username'];
    }
    if (!empty($event['creator_id'])) {
        return '#' . (int) $event['creator_id'];
    }
    return '';
};

$noteOf = function ($event) {
    // event_data is often JSON with changes
    if (empty($event['data']) && empty($event['event_data'])) {
        return '';
    }
    $raw = !empty($event['data']) ? $event['data'] : $event['event_data'];
    if (is_array($raw)) {
        $data = $raw;
    } else {
        $data = json_decode($raw, true);
    }
    if (!is_array($data)) {
        return '';
    }
    $bits = array();
    if (!empty($data['changes']) && is_array($data['changes'])) {
        foreach ($data['changes'] as $k => $v) {
            if (is_array($v)) {
                $v = json_encode($v, JSON_UNESCAPED_UNICODE);
            }
            $bits[] = $k . ': ' . $v;
        }
    }
    if (!empty($data['comment']['comment'])) {
        $bits[] = $data['comment']['comment'];
    }
    if (!empty($data['forward'])) {
        $bits[] = $data['forward'];
    }
    if (!empty($data['note'])) {
        $bits[] = $data['note'];
    }
    return implode(' · ', $bits);
};
?>
<aside class="tas-side" id="tas-side">
    <div class="panel tas-panel">
        <h3><?= t('Timeline') ?></h3>

        <?php if (empty($events)): ?>
            <p class="form-help"><?= t('No history yet.') ?></p>
        <?php else: ?>
            <ul class="tas-timeline">
                <?php foreach ($events as $event):
                    $ts = 0;
                    if (!empty($event['date_creation']) && is_numeric($event['date_creation'])) {
                        $ts = (int) $event['date_creation'];
                    }
                    $title = $labelFor(isset($event['event_name']) ? $event['event_name'] : '');
                    $who = $authorOf($event);
                    $note = $noteOf($event);
                ?>
                    <li class="tas-timeline-item">
                        <div class="tas-timeline-action">
                            <strong><?= $this->text->e($title) ?></strong>
                            <small><?= $ts > 0 ? $this->dt->datetime($ts) : '' ?></small>
                        </div>
                        <?php if ($who !== ''): ?>
                            <div class="tas-timeline-who"><?= $this->text->e($who) ?></div>
                        <?php endif ?>
                        <?php if ($note !== ''): ?>
                            <div class="tas-timeline-note"><?= $this->text->e(mb_strimwidth($note, 0, 180, '…', 'UTF-8')) ?></div>
                        <?php endif ?>
                    </li>
                <?php endforeach ?>
            </ul>
        <?php endif ?>

        <div class="tas-footer-link">
            <a href="<?= $this->url->href('ActivityController', 'task', array('task_id' => $task['id'], 'project_id' => $task['project_id'])) ?>">
                <?= t('Full stream') ?> →
            </a>
        </div>
    </div>
</aside>
