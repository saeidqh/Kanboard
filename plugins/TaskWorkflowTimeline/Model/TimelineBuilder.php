<?php

namespace Kanboard\Plugin\TaskWorkflowTimeline\Model;

/**
 * Project the existing records into a presentation-only history.
 * Does not infer a missing handoff or modify any source record.
 */
class TimelineBuilder
{
    private static function event($kind, $at, $from, $to, $role = 0, $actor = null, $undone = false, $undoneBy = 0, $undoneAt = 0)
    {
        return array(
            'kind' => $kind, 'at' => (int) $at,
            'from' => (int) $from, 'to' => (int) $to,
            'role' => (int) $role, 'actor' => $actor === null ? null : (int) $actor,
            'undone' => (bool) $undone, 'undone_by' => (int) $undoneBy,
            'undone_at' => (int) $undoneAt,
        );
    }

    private static function data(array $row)
    {
        $data = json_decode(isset($row['data']) ? $row['data'] : '', true);
        return is_array($data) ? $data : array();
    }

    private static function sameAssignment(array $event, array $hop)
    {
        return $hop['action'] === 'assign'
            && (int) $hop['from_user_id'] === $event['from']
            && (int) $hop['to_user_id'] === $event['to']
            && ((int) $hop['to_role_id'] === $event['role']
                || ($event['to'] > 0 && (empty($hop['to_role_id']) || $event['role'] === 0)))
            && abs((int) $hop['created_at'] - $event['at']) <= 10;
    }

    /**
     * Native activities supplement only the period before the first logged
     * transfer. Later Forward/Return are taken from transfer_log alone.
     */
    public static function build(array $task, $creation, array $earlyActivities, array $transfers, $transferAvailable = true, $activityAvailable = true)
    {
        // The database id is the authoritative sequence of transfer rows.
        usort($transfers, function ($a, $b) { return (int) $a['id'] <=> (int) $b['id']; });
        $creator = (int) $task['creator_id'];
        $owner = (int) $task['owner_id'];
        $ownerRole = !empty($task['owner_role_id']) ? (int) $task['owner_role_id'] : 0;
        $events = array(self::event('create', $task['date_creation'], $creator, 0, 0, $creator));
        $knownOwner = null;
        $knownRole = 0;
        $since = 0;
        $initialKnown = false;

        if (is_array($creation) && !empty($creation)
            && (empty($transfers) || (int) $creation['date_creation'] <= (int) $transfers[0]['created_at'])) {
            $data = self::data($creation);
            if (isset($data['task']) && is_array($data['task']) && array_key_exists('owner_id', $data['task'])) {
                $snapshot = $data['task'];
                $initialKnown = true;
                $knownOwner = (int) $snapshot['owner_id'];
                $knownRole = !empty($snapshot['owner_role_id']) ? (int) $snapshot['owner_role_id'] : 0;
                $since = (int) $task['date_creation'] ?: (int) $creation['date_creation'];
                if ($knownOwner > 0 || $knownRole > 0) {
                    $actor = !empty($creation['creator_id']) ? (int) $creation['creator_id'] : $creator;
                    $initial = self::event('assign', $since, $actor, $knownOwner, $knownRole, $actor);
                    if (empty($transfers) || !self::sameAssignment($initial, $transfers[0])) {
                        $events[] = $initial;
                    }
                }
            }
        }

        foreach ($earlyActivities as $activity) {
            // Never consider native snapshots after the first transfer.
            if (!empty($transfers) && (int) $activity['date_creation'] >= (int) $transfers[0]['created_at']) {
                continue;
            }
            $data = self::data($activity);
            $changes = isset($data['changes']) && is_array($data['changes']) ? $data['changes'] : array();
            $snapshot = isset($data['task']) && is_array($data['task']) ? $data['task'] : array();
            if (array_key_exists('owner_id', $changes)) {
                $to = (int) $changes['owner_id'];
            } elseif ($activity['event_name'] === 'task.assignee_change' && array_key_exists('owner_id', $snapshot)) {
                $to = (int) $snapshot['owner_id'];
            } elseif (array_key_exists('owner_role_id', $changes) && isset($snapshot['owner_id']) && (int) $snapshot['owner_id'] === 0) {
                $to = 0;
            } else {
                continue;
            }
            $role = array_key_exists('owner_role_id', $changes) ? (int) $changes['owner_role_id']
                : (!empty($snapshot['owner_role_id']) ? (int) $snapshot['owner_role_id'] : 0);
            if ($knownOwner !== null && $knownOwner === $to && ($to > 0 || $knownRole === $role)) {
                continue; // unrelated edits or duplicate assignee events
            }
            $actor = (int) $activity['creator_id'];
            $kind = ($to > 0 || $role > 0) ? 'assign' : 'unassign';
            $event = self::event($kind, $activity['date_creation'], $actor, $to, $role, $actor);
            $knownOwner = $to;
            $knownRole = $role;
            $since = $event['at'];
            if (empty($transfers) || !self::sameAssignment($event, $transfers[0])) {
                $events[] = $event;
            }
        }

        // Preserve undone forwards in history. Match the return's actual
        // operator using undone_by only when the reversed pair/time agree.
        $reversed = array();
        foreach ($transfers as $hop) {
            $kind = $hop['action'];
            if (!in_array($kind, array('assign', 'forward', 'return'), true)) {
                continue;
            }
            $at = (int) $hop['created_at'];
            $from = (int) $hop['from_user_id'];
            $to = (int) $hop['to_user_id'];
            $role = (int) $hop['to_role_id'];
            $undone = $kind !== 'return' && !empty($hop['is_undone']);
            $actor = $kind === 'return' ? null : $from;
            if ($undone) {
                $key = $to . ':' . $from;
                $reversed[$key][] = $hop;
            } elseif ($kind === 'return') {
                $key = $from . ':' . $to;
                if (!empty($reversed[$key])) {
                    for ($i = count($reversed[$key]) - 1; $i >= 0; --$i) {
                        $previous = $reversed[$key][$i];
                        if (!empty($previous['undone_at']) && abs((int) $previous['undone_at'] - $at) <= 10) {
                            $actor = !empty($previous['undone_by']) ? (int) $previous['undone_by'] : null;
                            array_splice($reversed[$key], $i, 1);
                            break;
                        }
                    }
                }
            }
            $events[] = self::event($kind, $at, $from, $to, $role, $actor, $undone,
                !empty($hop['undone_by']) ? $hop['undone_by'] : 0,
                !empty($hop['undone_at']) ? $hop['undone_at'] : 0);
            if (!$undone) {
                $knownOwner = $to;
                $knownRole = $role;
                $since = $at;
            }
        }

        // The current owner always comes from tasks, never the last card.
        // A discrepancy is visible but is not "fixed" or fabricated here.
        $mismatch = $transferAvailable && $knownOwner !== null
            && ($knownOwner !== $owner || ($owner === 0 && $knownRole > 0 && $knownRole !== $ownerRole));
        $currentSince = $transferAvailable && !$mismatch && $knownOwner !== null && $knownOwner === $owner ? $since : 0;

        return array(
            'events' => $events,
            'current' => array('user' => $owner, 'role' => $ownerRole, 'since' => $currentSince,
                'closed' => array_key_exists('is_active', $task) && (int) $task['is_active'] === 0),
            'initial_known' => $initialKnown,
            'mismatch' => $mismatch,
            'transfer_available' => $transferAvailable,
            'activity_available' => $activityAvailable,
        );
    }
}
