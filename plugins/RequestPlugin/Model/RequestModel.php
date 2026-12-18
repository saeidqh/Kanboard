<?php

namespace Kanboard\Plugin\RequestPlugin\Model;

use Kanboard\Core\Base;

class RequestModel extends Base
{
    const TABLE = 'requests';

    const STATUS_DRAFT = 'draft';
    const STATUS_SUBMITTED = 'submitted';
    const STATUS_UNDER_REVIEW = 'under_review';
    const STATUS_ACCEPTED = 'accepted';
    const STATUS_REJECTED = 'rejected';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_FORWARDED = 'forwarded';

    public static function getStatuses()
    {
        return array(
            self::STATUS_DRAFT => t('Draft'),
            self::STATUS_SUBMITTED => t('Submitted'),
            self::STATUS_UNDER_REVIEW => t('Under Review'),
            self::STATUS_ACCEPTED => t('Accepted'),
            self::STATUS_REJECTED => t('Rejected'),
            self::STATUS_IN_PROGRESS => t('In Progress'),
            self::STATUS_COMPLETED => t('Completed'),
            self::STATUS_CANCELLED => t('Cancelled'),
            self::STATUS_FORWARDED => t('Forwarded'),
        );
    }

    public static function getPriorities()
    {
        return array(
            1 => t('Low'),
            2 => t('Normal'),
            3 => t('High'),
            4 => t('Critical'),
        );
    }

    public static function getCategories()
    {
        return array(
            'general' => t('General'),
            'approval' => t('Approval'),
            'resource' => t('Resource'),
            'information' => t('Information'),
            'change' => t('Change'),
            'support' => t('Support'),
        );
    }

    public function generateReference()
    {
        $year = date('Y');
        $last = $this->db->table(self::TABLE)
            ->like('reference', 'REQ-' . $year . '-%')
            ->desc('id')
            ->findOne();

        $seq = 1;
        if ($last && preg_match('/REQ-\d{4}-(\d+)/', $last['reference'], $m)) {
            $seq = ((int) $m[1]) + 1;
        }

        return sprintf('REQ-%s-%05d', $year, $seq);
    }

    public function create(array $values)
    {
        $now = date('Y-m-d H:i:s');
        $userId = $this->userSession->getId();

        $data = array(
            'reference' => $this->generateReference(),
            'title' => $values['title'],
            'description' => isset($values['description']) ? $values['description'] : '',
            'requester_id' => $userId,
            'assignee_id' => (int) $values['assignee_id'],
            'owner_role_id' => !empty($values['owner_role_id']) ? (int) $values['owner_role_id'] : null,
            'project_id' => (int) $values['project_id'],
            'category' => isset($values['category']) ? $values['category'] : 'general',
            'request_type' => !empty($values['request_type']) ? $values['request_type'] : 'other',
            'priority' => isset($values['priority']) ? (int) $values['priority'] : 2,
            'score_total' => isset($values['score_total']) ? $values['score_total'] : null,
            'external_reference' => !empty($values['external_reference']) ? $values['external_reference'] : null,
            'doc_subtype' => !empty($values['doc_subtype']) ? $values['doc_subtype'] : null,
            'document_type_id' => !empty($values['document_type_id']) ? (int)$values['document_type_id'] : null,
            'area_id' => !empty($values['area_id']) ? (int)$values['area_id'] : null,
            'discipline_id' => !empty($values['discipline_id']) ? (int)$values['discipline_id'] : null,
            'department_id' => !empty($values['department_id']) ? (int)$values['department_id'] : null,
            'man_hours' => (isset($values['man_hours']) && $values['man_hours'] !== '') ? $values['man_hours'] : null,
            'start_date' => !empty($values['start_date']) ? $values['start_date'] : null,

            'status' => self::STATUS_SUBMITTED,
            'due_date' => !empty($values['due_date']) ? $values['due_date'] : null,
            'needed_by' => !empty($values['needed_by']) ? $values['needed_by'] : null,
            'source_task_id' => !empty($values['source_task_id']) ? (int) $values['source_task_id'] : null,
            'current_holder_id' => (int) $values['assignee_id'],
            'created_at' => $now,
            'updated_at' => $now,
            'submitted_at' => $now,
        );

        $requestId = $this->db->table(self::TABLE)->persist($data);

        if ($requestId) {
            $this->requestHistoryModel->add($requestId, $userId, 'created', null, (int) $values['assignee_id'], ((int) $values['assignee_id'] === (int) $userId ? t('Request created and kept in own Inbox') : t('Request created and submitted')));
            if (!empty($values['impact_rows']) && is_array($values['impact_rows'])) {
                foreach ($values['impact_rows'] as $row) {
                    $this->db->table('request_impact_scores')->persist(array(
                        'request_id' => (int) $requestId,
                        'dimension_code' => $row['dimension_code'],
                        'level_code' => $row['level_code'],
                        'dimension_weight' => $row['dimension_weight'],
                        'level_coefficient' => $row['level_coefficient'],
                        'contribution' => $row['contribution'],
                    ));
                }
            }
        }

        return $requestId;
    }

    /**
     * Normal reads and writes must never include archived soft-deleted rows.
     * generateReference intentionally uses the entire table to avoid reusing references.
     */
    private function activeRequests()
    {
        return $this->db->table(self::TABLE)->eq('is_deleted', 0);
    }

    public function withActiveRequest($requestId, callable $callback)
    {
        $ownTransaction = !$this->db->getConnection()->inTransaction();
        try {
            if ($ownTransaction) {
                $this->db->startTransaction();
            }
            $sql = 'SELECT id FROM requests WHERE id = ? AND is_deleted = 0';
            if (DB_DRIVER !== 'sqlite') {
                $sql .= ' FOR UPDATE';
            }
            $statement = $this->db->execute($sql, array((int) $requestId));
            if (!$statement || !$statement->fetch(\PDO::FETCH_ASSOC)) {
                if ($ownTransaction) { $this->db->cancelTransaction(); }
                return false;
            }
            $result = $callback();
            if ($ownTransaction) {
                if (!$result) { $this->db->cancelTransaction(); }
                else { $this->db->closeTransaction(); }
            }
            return $result;
        } catch (\Throwable $e) {
            if ($ownTransaction) { $this->db->cancelTransaction(); }
            $this->logger->error('RequestPlugin: live request write failed for request #' . (int) $requestId);
            return false;
        }
    }

    private $deletePrivilegeCache = array();

    public function canDelete(array $rq)
    {
        $userId = (int) $this->userSession->getId();
        if ($userId <= 0 || empty($rq['id']) || !empty($rq['is_deleted'])) {
            return false;
        }
        if ($this->userSession->isAdmin() || (int) $rq['requester_id'] === $userId) {
            return true;
        }
        // Match the existing HierarchicalRoles global virtual-role policy.
        if (!array_key_exists($userId, $this->deletePrivilegeCache)) {
            try {
                $this->deletePrivilegeCache[$userId] = (bool) $this->helper->hierarchicalRoleHelper->userHasVirtualRole($userId);
            } catch (\Throwable $e) {
                $this->deletePrivilegeCache[$userId] = false;
            }
        }
        return $this->deletePrivilegeCache[$userId];
    }

    public function canEdit(array $rq, $userId)
    {
        return (int) $userId > 0 && empty($rq['is_deleted'])
            && (int) $rq['requester_id'] === (int) $userId
            && !in_array($rq['status'], array(self::STATUS_COMPLETED, self::STATUS_CANCELLED, self::STATUS_REJECTED), true);
    }

    /**
     * Single delete command for all request types. No physical DELETE or
     * cascading task/file removal. Conditional update avoids duplicate audit
     * events when two authorized users submit deletion at the same time.
     */
    public function softDelete($requestId)
    {
        $rq = $this->getById((int) $requestId);
        if (!$rq || !$this->canDelete($rq)) {
            return false;
        }
        $actorId = (int) $this->userSession->getId();
        $now = date('Y-m-d H:i:s');
        try {
            $this->db->startTransaction();
            $statement = $this->db->execute(
                'UPDATE requests SET is_deleted = 1, deleted_by = ?, deleted_at = ?, updated_at = ? WHERE id = ? AND is_deleted = 0',
                array($actorId, $now, $now, (int) $requestId)
            );
            if (!$statement || $statement->rowCount() !== 1) {
                $this->db->cancelTransaction();
                return false;
            }
            $historyId = $this->db->table('request_history')->persist(array(
                'request_id' => (int) $requestId,
                'user_id' => $actorId,
                'action' => 'deleted',
                'from_user_id' => null,
                'to_user_id' => null,
                'note' => 'Request soft-deleted',
                'created_at' => $now,
            ));
            if (!$historyId) {
                $this->db->cancelTransaction();
                return false;
            }
            $this->db->closeTransaction();
            return true;
        } catch (\Throwable $e) {
            $this->db->cancelTransaction();
            $this->logger->error('RequestPlugin: soft delete failed for request #' . (int) $requestId);
            return false;
        }
    }

    public function getById($requestId)
    {
        return $this->activeRequests()->eq('id', $requestId)->findOne();
    }

    public function getByIdWithUsers($requestId)
    {
        $rq = $this->getById($requestId);
        if (!$rq) {
            return null;
        }

        $rq['requester'] = $this->userModel->getById($rq['requester_id']);
        $rq['assignee'] = $this->userModel->getById($rq['assignee_id']);
        $rq['holder'] = $this->userModel->getById($rq['current_holder_id']);
        if (!empty($rq['converted_by'])) {
            $rq['converter'] = $this->userModel->getById($rq['converted_by']);
        }
        if (!empty($rq['project_id'])) {
            $rq['project'] = $this->projectModel->getById($rq['project_id']);
        }
        if (!empty($rq['linked_task_id'])) {
            $rq['task'] = $this->taskFinderModel->getById($rq['linked_task_id']);
        }

        return $rq;
    }


    public function getImpactEditContext(array $rq)
    {
        $result = array('impact_dimensions' => array(), 'impact_levels' => array(), 'impact_selected' => array());
        if (!in_array($rq['request_type'], array('risk', 'issue'), true)) {
            return $result;
        }
        $result['impact_dimensions'] = $this->requestTypeModel->getDimensions($rq['request_type']);
        $result['impact_levels'] = $this->requestTypeModel->getLevels();
        foreach ($this->db->table('request_impact_scores')->eq('request_id', (int) $rq['id'])->findAll() as $row) {
            $result['impact_selected'][$row['dimension_code']] = $row['level_code'];
        }
        return $result;
    }

    /**
     * Only recalculate scores when the user explicitly enables score editing.
     * Scores and coefficients are calculated on the server, not accepted from POST.
     */
    public function prepareImpactEdit(array $rq, array $values)
    {
        if (empty($values['update_impact']) || !in_array($rq['request_type'], array('risk', 'issue'), true)) {
            return null;
        }
        $context = $this->getImpactEditContext($rq);
        $dimensions = $context['impact_dimensions'];
        $levels = $context['impact_levels'];
        if (!$dimensions || !$levels || !isset($values['impact']) || !is_array($values['impact'])) {
            return false;
        }
        $allowedLevels = array_column($levels, 'code');
        $selected = array();
        foreach ($dimensions as $dim) {
            $code = $dim['code'];
            $level = $values['impact'][$code] ?? '';
            if (!is_string($level) || ($level !== '' && !in_array($level, $allowedLevels, true))
                || ($level === '' && $rq['request_type'] === 'risk')) {
                return false;
            }
            if ($level !== '') {
                $selected[$code] = $level;
            }
        }
        $old = $context['impact_selected'];
        ksort($old);
        ksort($selected);
        if ($old === $selected) {
            return null;
        }
        return $this->requestTypeModel->computeScore($dimensions, $levels, $selected);
    }

    /**
     * Update request fields (only by creator, and only while still open).
     */
    public function update($requestId, array $values, $userId)
    {
        $rq = $this->getById($requestId);
        if (!$rq) {
            return false;
        }
        if (!$this->canEdit($rq, $userId)) {
            return false;
        }

        $allowed = array(
            'title', 'description', 'category', 'priority',
            'due_date', 'needed_by', 'external_reference',
        );
        if ($rq['request_type'] === 'document') {
            $allowed = array_merge($allowed, array(
                'doc_subtype', 'document_type_id', 'area_id', 'discipline_id',
                'department_id', 'man_hours', 'start_date',
            ));
        }
        $data = array('updated_at' => date('Y-m-d H:i:s'));
        foreach ($allowed as $key) {
            if (array_key_exists($key, $values)) {
                $val = $values[$key];
                if ($val === '') {
                    $val = null;
                }
                $data[$key] = $val;
            }
        }
        if (isset($data['priority'])) {
            $data['priority'] = (int) $data['priority'];
        }
        foreach (array('document_type_id', 'area_id', 'discipline_id', 'department_id') as $ik) {
            if (isset($data[$ik]) && $data[$ik] !== null) {
                $data[$ik] = (int) $data[$ik];
            }
        }

        // Serialize edit with deletion and status changes. The audit and
        // modified impact scores commit in the same transaction as the request.
        try {
            $this->db->startTransaction();
            $sql = 'SELECT * FROM requests WHERE id = ? AND is_deleted = 0';
            if (DB_DRIVER !== 'sqlite') {
                $sql .= ' FOR UPDATE';
            }
            $statement = $this->db->execute($sql, array((int) $requestId));
            $locked = $statement ? $statement->fetch(\PDO::FETCH_ASSOC) : false;
            if (!$locked || !$this->canEdit($locked, $userId)) {
                $this->db->cancelTransaction();
                return false;
            }
            $impact = $this->prepareImpactEdit($locked, $values);
            if ($impact === false) {
                $this->db->cancelTransaction();
                return false;
            }
            if ($impact !== null) {
                $data['score_total'] = empty($impact['rows']) ? null : $impact['total'];
            }
            if (!$this->activeRequests()->eq('id', (int) $requestId)->update($data)) {
                $this->db->cancelTransaction();
                return false;
            }
            $note = t('Request details updated by creator');
            if ($impact !== null) {
                if ($this->db->execute('DELETE FROM request_impact_scores WHERE request_id = ?', array((int) $requestId)) === false) {
                    $this->db->cancelTransaction();
                    return false;
                }
                foreach ($impact['rows'] as $row) {
                    $row['request_id'] = (int) $requestId;
                    if (!$this->db->table('request_impact_scores')->persist($row)) {
                        $this->db->cancelTransaction();
                        return false;
                    }
                }
                $note .= ' | ' . t('Impact score') . ': ' . ($locked['score_total'] ?? '—') . ' → ' . ($data['score_total'] ?? '—');
            }
            if (!$this->requestHistoryModel->add((int) $requestId, (int) $userId, 'updated', null, null, $note)) {
                $this->db->cancelTransaction();
                return false;
            }
            $this->db->closeTransaction();
            return true;
        } catch (\Throwable $e) {
            $this->db->cancelTransaction();
            $this->logger->error('RequestPlugin: edit failed for request #' . (int) $requestId);
            return false;
        }
    }


    public function getInboxForContext($userId, array $ctx = null)
    {
        $q = $this->activeRequests()
            ->eq('current_holder_id', (int)$userId)
            ->neq('status', self::STATUS_COMPLETED)
            ->neq('status', self::STATUS_CANCELLED)
            ->neq('status', self::STATUS_REJECTED);
        if ($ctx && !empty($ctx['mode']) && $ctx['mode'] === 'role' && !empty($ctx['role_id'])) {
            $q->beginOr()->eq('owner_role_id', (int)$ctx['role_id'])->isNull('owner_role_id')->closeOr();
            if (!empty($ctx['project_id'])) {
                $q->eq('project_id', (int)$ctx['project_id']);
            }
        }
        return $q->desc('score_total')->desc('updated_at')->findAll();
    }

    /**
     * Sent box = requests I created OR requests I forwarded away.
     * After forward, item leaves Inbox (holder changed) and appears here with status Forwarded.
     */
    public function getSentForContext($userId, array $ctx = null)
    {
        $userId = (int) $userId;
        $forwardedIds = $this->getRequestIdsForwardedBy($userId);

        $q = $this->activeRequests()->beginOr()
            ->eq('requester_id', $userId);
        if (!empty($forwardedIds)) {
            $q->in('id', $forwardedIds);
        }
        $q->closeOr();

        if ($ctx && !empty($ctx['mode']) && $ctx['mode'] === 'role' && !empty($ctx['project_id'])) {
            $q->eq('project_id', (int) $ctx['project_id']);
        }
        // Active outbound only — finished items live in Archive
        $q->neq('status', self::STATUS_COMPLETED)
            ->neq('status', self::STATUS_CANCELLED)
            ->neq('status', self::STATUS_REJECTED);
        return $q->desc('updated_at')->findAll();
    }

    /**
     * Archive = completed / rejected / cancelled related to me
     * (requester, assignee, current holder, or I forwarded it).
     */
    public function getArchiveForContext($userId, array $ctx = null)
    {
        $userId = (int) $userId;
        if ($userId <= 0) {
            return array();
        }

        $relatedIds = array();
        try {
            $hist = $this->db->table('request_history')
                ->eq('user_id', $userId)
                ->findAllByColumn('request_id');
            if (is_array($hist)) {
                $relatedIds = array_merge($relatedIds, array_map('intval', $hist));
            }
        } catch (\Exception $e) {
        }
        $relatedIds = array_merge($relatedIds, $this->getRequestIdsForwardedBy($userId));
        $relatedIds = array_values(array_unique(array_filter($relatedIds)));

        try {
            $rows = $this->activeRequests()
                ->in('status', array(
                    self::STATUS_COMPLETED,
                    self::STATUS_CANCELLED,
                    self::STATUS_REJECTED,
                ))
                ->desc('updated_at')
                ->findAll();
        } catch (\Exception $e) {
            return array();
        }

        $out = array();
        foreach ($rows as $r) {
            $rid = (int) $r['id'];
            $mine = ((int) $r['requester_id'] === $userId)
                || ((int) $r['assignee_id'] === $userId)
                || ((int) $r['current_holder_id'] === $userId)
                || in_array($rid, $relatedIds, true);
            if (!$mine) {
                continue;
            }
            if ($ctx && !empty($ctx['mode']) && $ctx['mode'] === 'role' && !empty($ctx['project_id'])) {
                if ((int) $r['project_id'] !== (int) $ctx['project_id']) {
                    continue;
                }
            }
            $out[] = $r;
        }
        return $out;
    }

    /**
     * Request IDs that this user has forwarded at least once.
     */
    public function getRequestIdsForwardedBy($userId)
    {
        $userId = (int) $userId;
        if ($userId <= 0) {
            return array();
        }
        try {
            $rows = $this->db->table('request_history')
                ->eq('user_id', $userId)
                ->eq('action', 'forwarded')
                ->findAllByColumn('request_id');
            return array_values(array_unique(array_map('intval', $rows ?: array())));
        } catch (\Exception $e) {
            return array();
        }
    }

    /**
     * Filter a list of request rows by search criteria (title, type, status, ref, people, priority).
     */
    public function filterRequests(array $rows, array $filters)
    {
        $q = isset($filters['q']) ? mb_strtolower(trim($filters['q']), 'UTF-8') : '';
        $type = isset($filters['type']) ? trim($filters['type']) : '';
        $status = isset($filters['status']) ? trim($filters['status']) : '';
        $priority = isset($filters['priority']) ? trim((string) $filters['priority']) : '';

        $out = array();
        foreach ($rows as $r) {
            if ($type !== '' && (string) ($r['request_type'] ?? '') !== $type) {
                continue;
            }
            if ($status !== '' && (string) ($r['status'] ?? '') !== $status) {
                continue;
            }
            if ($priority !== '' && (string) ($r['priority'] ?? '') !== $priority) {
                continue;
            }
            if ($q !== '') {
                $hay = mb_strtolower(implode(' ', array(
                    $r['title'] ?? '',
                    $r['reference'] ?? '',
                    $r['external_reference'] ?? '',
                    $r['description'] ?? '',
                    $r['requester_name'] ?? '',
                    $r['assignee_name'] ?? '',
                    $r['holder_name'] ?? '',
                    $r['project_name'] ?? '',
                    $r['request_type'] ?? '',
                    $r['status_label'] ?? '',
                    $r['status'] ?? '',
                )), 'UTF-8');
                if (mb_strpos($hay, $q, 0, 'UTF-8') === false) {
                    continue;
                }
            }
            $out[] = $r;
        }
        return $out;
    }

    public function getSent($userId)
    {
        return $this->getSentForContext($userId, null);
    }

    /**
     * Pending inbox count for badge:
     * only requests the user must still act on (not accepted / rejected / closed).
     * Statuses counted: submitted, forwarded, under_review
     */
    public function countInbox($userId)
    {
        return (int) $this->activeRequests()
            ->eq('current_holder_id', (int) $userId)
            ->in('status', array(
                self::STATUS_SUBMITTED,
                self::STATUS_FORWARDED,
                self::STATUS_UNDER_REVIEW,
            ))
            ->count();
    }

    public function getInbox($userId)
    {
        // Higher impact score first (urgent), then newest
        return $this->activeRequests()
            ->eq('current_holder_id', $userId)
            ->neq('status', self::STATUS_COMPLETED)
            ->neq('status', self::STATUS_CANCELLED)
            ->neq('status', self::STATUS_REJECTED)
            ->desc('score_total')
            ->desc('updated_at')
            ->findAll();
    }


    public function getAllForUser($userId)
    {
        return $this->activeRequests()
            ->beginOr()
            ->eq('requester_id', $userId)
            ->eq('assignee_id', $userId)
            ->eq('current_holder_id', $userId)
            ->closeOr()
            ->desc('updated_at')
            ->findAll();
    }

    public function updateStatus($requestId, $status, array $extra = array())
    {
        $data = array_merge(array(
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ), $extra);

        if (in_array($status, array(self::STATUS_COMPLETED, self::STATUS_REJECTED, self::STATUS_CANCELLED), true)) {
            $data['closed_at'] = date('Y-m-d H:i:s');
        }

        return $this->activeRequests()->eq('id', $requestId)->update($data);
    }

    public function accept($requestId, $userId, $note = '')
    {
        $rq = $this->getById($requestId);
        if (!$rq || (int) $rq['current_holder_id'] !== (int) $userId) {
            return false;
        }

        $ok = $this->updateStatus($requestId, self::STATUS_ACCEPTED, array(
            'acceptance_note' => $note,
        ));

        if ($ok) {
            $this->requestHistoryModel->add($requestId, $userId, 'accepted', null, null, $note);
        }

        return $ok;
    }

    public function reject($requestId, $userId, $reason = '')
    {
        $rq = $this->getById($requestId);
        if (!$rq || (int) $rq['current_holder_id'] !== (int) $userId) {
            return false;
        }

        $ok = $this->updateStatus($requestId, self::STATUS_REJECTED, array(
            'rejection_reason' => $reason,
        ));

        if ($ok) {
            $this->requestHistoryModel->add($requestId, $userId, 'rejected', null, null, $reason);
        }

        return $ok;
    }

    public function forward($requestId, $fromUserId, $toUserId, $note = '', $ownerRoleId = null)
    {
        $rq = $this->getById($requestId);
        if (!$rq || (int) $rq['current_holder_id'] !== (int) $fromUserId
            || in_array($rq['status'], array(self::STATUS_COMPLETED, self::STATUS_CANCELLED, self::STATUS_REJECTED), true)) {
            return false;
        }

        if (!empty($rq['linked_task_id'])) {
            return false;
        }

        $data = array(
            'assignee_id' => (int) $toUserId,
            'current_holder_id' => (int) $toUserId,
            'status' => self::STATUS_FORWARDED,
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if ($ownerRoleId !== null) {
            $data['owner_role_id'] = (int) $ownerRoleId;
        }
        $ok = $this->activeRequests()->eq('id', $requestId)->eq('current_holder_id', (int) $fromUserId)->update($data);

        if ($ok) {
            $this->requestHistoryModel->add($requestId, $fromUserId, 'forwarded', $fromUserId, $toUserId, $note);
        }

        return $ok;
    }

    public function complete($requestId, $userId, $note = '')
    {
        $rq = $this->getById($requestId);
        if (!$rq) {
            return false;
        }

        // Holder or requester can mark complete after accept
        $allowed = in_array((int) $userId, array((int) $rq['current_holder_id'], (int) $rq['requester_id']), true);
        if (!$allowed) {
            return false;
        }

        $ok = $this->updateStatus($requestId, self::STATUS_COMPLETED);
        if ($ok) {
            $this->requestHistoryModel->add($requestId, $userId, 'completed', null, null, $note);
        }

        return $ok;
    }

    public function convertToTask($requestId, $userId, $columnId = null)
    {
        $rq = $this->getById($requestId);
        if (!$rq) {
            return false;
        }

        // Already converted?
        if (!empty($rq['linked_task_id'])) {
            return false;
        }

        // Only requester or current holder
        $allowed = in_array((int) $userId, array((int) $rq['requester_id'], (int) $rq['current_holder_id']), true);
        if (!$allowed) {
            return false;
        }

        // Prefer accepted or in_progress, but allow convert after accept path
        $projectId = (int) $rq['project_id'];
        if (!$columnId) {
            $column = $this->db->table('columns')->eq('project_id', $projectId)->asc('position')->findOne();
            $columnId = $column ? (int) $column['id'] : 0;
        }

        if (!$columnId) {
            return false;
        }

        $taskId = $this->taskCreationModel->create(array(
            'title' => $rq['title'],
            'description' => $rq['description'] . "\n\n---\n" . t('Converted from request') . ' ' . $rq['reference'],
            'project_id' => $projectId,
            'column_id' => $columnId,
            'owner_id' => (int) $rq['current_holder_id'],
            'creator_id' => $userId,
            'date_due' => $rq['due_date'],
            'priority' => max(0, min(3, ((int) $rq['priority']) - 1)),
        ));

        if (!$taskId) {
            return false;
        }

        $ok = $this->activeRequests()->eq('id', $requestId)->update(array(
            'linked_task_id' => $taskId,
            'converted_by' => $userId,
            'converted_at' => date('Y-m-d H:i:s'),
            'status' => self::STATUS_IN_PROGRESS,
            'updated_at' => date('Y-m-d H:i:s'),
        ));

        if ($ok) {
            $this->requestHistoryModel->add($requestId, $userId, 'converted', null, null, t('Converted to task #%d', $taskId));
        }

        return $taskId;
    }

    public function enrichList(array $rows)
    {
        if (empty($rows)) {
            return array();
        }

        $userIds = array();
        $projectIds = array();
        foreach ($rows as $r) {
            $userIds[] = $r['requester_id'];
            $userIds[] = $r['assignee_id'];
            $userIds[] = $r['current_holder_id'];
            $projectIds[] = $r['project_id'];
        }
        $userIds = array_unique($userIds);
        $projectIds = array_unique($projectIds);

        $users = array();
        foreach ($userIds as $uid) {
            $u = $this->userModel->getById($uid);
            if ($u) {
                $users[$uid] = $u;
            }
        }

        $projects = array();
        foreach ($projectIds as $pid) {
            $p = $this->projectModel->getById($pid);
            if ($p) {
                $projects[$pid] = $p;
            }
        }

        foreach ($rows as &$r) {
            $r['requester_name'] = isset($users[$r['requester_id']]) ? $users[$r['requester_id']]['name'] ?: $users[$r['requester_id']]['username'] : '?';
            $r['assignee_name'] = isset($users[$r['assignee_id']]) ? $users[$r['assignee_id']]['name'] ?: $users[$r['assignee_id']]['username'] : '?';
            $r['holder_name'] = isset($users[$r['current_holder_id']]) ? $users[$r['current_holder_id']]['name'] ?: $users[$r['current_holder_id']]['username'] : '?';
            $r['project_name'] = isset($projects[$r['project_id']]) ? $projects[$r['project_id']]['name'] : '?';
            $r['status_label'] = self::getStatuses()[$r['status']] ?? $r['status'];
            $r['priority_label'] = self::getPriorities()[$r['priority']] ?? $r['priority'];
            $r['is_converted'] = !empty($r['linked_task_id']);
            $r['can_delete'] = $this->canDelete($r);
            $r['type_label'] = $this->typeLabel($r['request_type'] ?? 'other');
        }

        return $rows;
    }

    public function typeLabel($code)
    {
        static $map = null;
        if ($map === null) {
            $map = array();
            try {
                foreach ($this->requestTypeModel->getActiveTypes() as $t) {
                    $map[$t['code']] = $t['title'];
                }
            } catch (\Exception $e) {
            }
            // Professional display names
            $map['issue'] = t('Issue Register');
            if (!isset($map['document'])) {
                $map['document'] = t('Document Request');
            }
        }
        $code = (string) $code;
        return isset($map[$code]) ? $map[$code] : $code;
    }

    /**
     * Did this user forward this request?
     */
    public function userHasForwarded($requestId, $userId)
    {
        try {
            return $this->db->table('request_history')
                ->eq('request_id', (int) $requestId)
                ->eq('user_id', (int) $userId)
                ->eq('action', 'forwarded')
                ->exists();
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * All requests created from a given task
     */
    public function getBySourceTask($taskId)
    {
        return $this->activeRequests()
            ->eq('source_task_id', (int) $taskId)
            ->desc('created_at')
            ->findAll();
    }

}
