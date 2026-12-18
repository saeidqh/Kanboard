<?php
namespace Kanboard\Plugin\RequestPlugin\Model;

use Kanboard\Core\Base;

class RequestAttachmentModel extends Base
{
    const TABLE = 'request_attachments';
    const MAX_SIZE = 20971520;

    private $privileged = null;

    private function isPrivileged()
    {
        if ($this->privileged === null) {
            $this->privileged = false;
            if ((int) $this->userSession->getId() > 0) {
                try {
                    $this->privileged = $this->userSession->isAdmin()
                        || $this->helper->hierarchicalRoleHelper->userHasVirtualRole($this->userSession->getId());
                } catch (\Throwable $e) {
                    $this->privileged = $this->userSession->isAdmin();
                }
            }
        }
        return $this->privileged;
    }

    public function canRead(array $rq)
    {
        $uid = (int) $this->userSession->getId();
        if ($uid <= 0 || empty($rq['id']) || !empty($rq['is_deleted'])) {
            return false;
        }
        if ($this->isPrivileged() || in_array($uid, array((int) $rq['requester_id'], (int) $rq['current_holder_id'], (int) $rq['assignee_id']), true)) {
            return true;
        }
        $stmt = $this->db->execute(
            "SELECT id FROM request_history WHERE request_id = ? AND action IN ('created','forwarded','returned','return') AND (from_user_id = ? OR to_user_id = ? OR user_id = ?) LIMIT 1",
            array((int) $rq['id'], $uid, $uid, $uid)
        );
        return $stmt && (bool) $stmt->fetch(\PDO::FETCH_ASSOC);
    }

    public function canUpload(array $rq)
    {
        $uid = (int) $this->userSession->getId();
        return $uid > 0 && !empty($rq['id']) && empty($rq['is_deleted'])
            && !in_array($rq['status'], array('completed', 'cancelled', 'rejected'), true)
            && ($this->isPrivileged() || in_array($uid, array((int) $rq['requester_id'], (int) $rq['current_holder_id']), true));
    }

    public function canRemove(array $rq, array $att)
    {
        $uid = (int) $this->userSession->getId();
        return $uid > 0 && empty($rq['is_deleted']) && empty($att['is_deleted'])
            && (int) $att['request_id'] === (int) $rq['id']
            && ($this->isPrivileged() || (!in_array($rq['status'], array('completed', 'cancelled', 'rejected'), true)
                && (int) $att['user_id'] === $uid && $this->canRead($rq)));
    }

    public function getAll($requestId, $rq = null)
    {
        $rq = $rq ?: $this->requestModel->getById($requestId);
        if (!$rq || !$this->canRead($rq)) {
            return array();
        }
        $stmt = $this->db->execute(
            'SELECT a.*, u.name AS uploader_name, u.username AS uploader_username FROM request_attachments a LEFT JOIN users u ON u.id = a.user_id WHERE a.request_id = ? AND a.is_deleted = 0 ORDER BY a.id',
            array((int) $requestId)
        );
        $rows = $stmt ? $stmt->fetchAll(\PDO::FETCH_ASSOC) : array();
        foreach ($rows as &$row) {
            $row['uploader_name'] = $row['uploader_name'] ?: ($row['uploader_username'] ?: ('#' . $row['user_id']));
            $row['can_delete'] = $this->canRemove($rq, $row);
            $row['filename'] = $this->downloadFilename($row);
        }
        unset($row);
        return $rows;
    }

    public function getById($id)
    {
        return $this->db->table(self::TABLE)->eq('id', (int) $id)->eq('is_deleted', 0)->findOne();
    }

    public function create($requestId, $userId, $filename, $path, $mime, $size)
    {
        return $this->requestModel->withActiveRequest($requestId, function () use ($requestId, $userId, $filename, $path, $mime, $size) {
            $rq = $this->requestModel->getById($requestId);
            if (!$rq || (int) $userId !== (int) $this->userSession->getId() || !$this->canUpload($rq)) {
                return false;
            }
            if (!$this->db->table(self::TABLE)->persist(array(
                'request_id' => (int) $requestId, 'user_id' => (int) $userId,
                'filename' => $filename, 'path' => $path, 'mime_type' => $mime,
                'size' => (int) $size, 'created_at' => date('Y-m-d H:i:s'),
            ))) {
                return false;
            }
            return $this->requestHistoryModel->add($requestId, $userId, 'attachment_uploaded', null, null, $filename);
        });
    }

    public function softDelete($requestId, $attachmentId)
    {
        return $this->requestModel->withActiveRequest($requestId, function () use ($requestId, $attachmentId) {
            $rq = $this->requestModel->getById($requestId);
            $att = $this->getById($attachmentId);
            if (!$rq || !$att || !$this->canRemove($rq, $att)) {
                return false;
            }
            $uid = (int) $this->userSession->getId();
            $stmt = $this->db->execute(
                'UPDATE request_attachments SET is_deleted = 1, deleted_by = ?, deleted_at = ? WHERE id = ? AND request_id = ? AND is_deleted = 0',
                array($uid, date('Y-m-d H:i:s'), (int) $attachmentId, (int) $requestId)
            );
            return $stmt && $stmt->rowCount() === 1
                && $this->requestHistoryModel->add($requestId, $uid, 'attachment_deleted', null, null, $att['filename']);
        });
    }

    private function cleanFilename($name)
    {
        $name = basename(str_replace('\\', '/', (string) $name));
        return trim(preg_replace('/[\x00-\x1F\x7F]/', '_', $name));
    }

    private function requestDirectory($id, $create = false)
    {
        $base = rtrim(DATA_DIR, '/\\') . DIRECTORY_SEPARATOR . 'files' . DIRECTORY_SEPARATOR . 'requests';
        $dir = $base . DIRECTORY_SEPARATOR . (int) $id;
        if ($create && !is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
            return false;
        }
        $root = realpath(DATA_DIR);
        $real = realpath($dir);
        $expected = $root . DIRECTORY_SEPARATOR . 'files' . DIRECTORY_SEPARATOR . 'requests' . DIRECTORY_SEPARATOR . (int) $id;
        return $root && $real && is_dir($real) && $real === $expected ? $real : false;
    }

    public function resolvePath(array $att)
    {
        $dir = $this->requestDirectory($att['request_id']);
        // Legacy installations stored absolute Windows/Linux paths. Only use
        // the basename in this request's own directory, never the old absolute path.
        $name = basename(str_replace('\\', '/', $att['path']));
        if (!$dir || $name === '' || $name === '.' || $name === '..') {
            return false;
        }
        $real = realpath($dir . DIRECTORY_SEPARATOR . $name);
        return $real && dirname($real) === $dir && is_file($real) && is_readable($real) ? $real : false;
    }

    public function downloadFilename(array $att)
    {
        $name = $this->cleanFilename($att['filename'] ?? '');
        if ($name === '' || $name === '.' || $name === '..') {
            $name = 'attachment-' . (int) $att['id'];
        }
        if (pathinfo($name, PATHINFO_EXTENSION) === '') {
            $map = array(
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
                'application/vnd.ms-excel' => 'xls',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
                'application/msword' => 'doc', 'application/pdf' => 'pdf',
                'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
                'image/jpeg' => 'jpg', 'image/png' => 'png', 'text/csv' => 'csv',
            );
            $ext = $map[$att['mime_type'] ?? ''] ?? '';
            if ($ext === '') {
                $legacy = strtolower(pathinfo(str_replace('\\', '/', $att['path'] ?? ''), PATHINFO_EXTENSION));
                if (in_array($legacy, array_values($map), true)) {
                    $ext = $legacy;
                }
            }
            if ($ext !== '') {
                $name = rtrim($name, '.') . '.' . $ext;
            }
        }
        return $name;
    }

    public function contentDisposition(array $att)
    {
        $name = $this->downloadFilename($att);
        $ascii = preg_replace('/[^a-zA-Z0-9._-]/', '_', $name);
        $stem = pathinfo($ascii, PATHINFO_FILENAME);
        if (trim($stem, '_.-') === '') {
            $ext = pathinfo($ascii, PATHINFO_EXTENSION);
            $ascii = 'attachment-' . (int) $att['id'] . ($ext !== '' ? '.' . $ext : '');
        }
        return 'attachment; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($name);
    }

    private function normalizeFiles(array $files)
    {
        $out = array();
        foreach (array('attachments', 'attachment') as $field) {
            if (!isset($files[$field]['name'])) {
                continue;
            }
            $group = $files[$field];
            $names = is_array($group['name']) ? $group['name'] : array($group['name']);
            foreach ($names as $i => $name) {
                $item = array();
                foreach (array('name', 'tmp_name', 'error') as $key) {
                    $item[$key] = is_array($group[$key] ?? null) ? ($group[$key][$i] ?? null) : ($group[$key] ?? null);
                }
                if (is_string($item['name']) && is_string($item['tmp_name']) && is_numeric($item['error'])
                    && (int) $item['error'] !== UPLOAD_ERR_NO_FILE) {
                    $out[] = $item;
                }
            }
        }
        return $out;
    }

    public function uploadBatch($requestId, array $files, $expected = 0)
    {
        $result = array('saved' => 0, 'errors' => array());
        $items = $this->normalizeFiles($files);
        if ((int) $expected > count($items)) {
            $result['errors'][] = t('Some files exceeded the server upload count limit. Upload them in smaller batches.');
        }
        foreach ($items as $file) {
            $name = $this->cleanFilename($file['name']);
            $error = (int) $file['error'];
            $tmp = $file['tmp_name'];
            if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) {
                $result['errors'][] = $name . ': ' . t('Upload failed (server error %d).', $error);
                continue;
            }
            $size = filesize($tmp);
            if ($size === false || $size > self::MAX_SIZE) {
                $result['errors'][] = $name . ': ' . t('Maximum file size is 20 MB.');
                continue;
            }
            if ($name === '' || $name === '.' || $name === '..' || !preg_match('//u', $name)
                || (function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name)) > 255) {
                $result['errors'][] = t('Invalid or too long attachment filename.');
                continue;
            }
            $dest = null;
            try {
                $dir = $this->requestDirectory($requestId, true);
                if (!$dir) {
                    throw new \RuntimeException('Attachment directory unavailable');
                }
                $diskName = bin2hex(random_bytes(20)) . '.bin';
                $candidate = $dir . DIRECTORY_SEPARATOR . $diskName;
                if (!move_uploaded_file($tmp, $candidate)) {
                    throw new \RuntimeException('Unable to move attachment');
                }
                $dest = $candidate;
                @chmod($dest, 0640);
                $mime = 'application/octet-stream';
                if (class_exists('finfo')) {
                    $detected = (new \finfo(FILEINFO_MIME_TYPE))->file($dest);
                    if (is_string($detected) && strlen($detected) <= 128) {
                        $mime = $detected;
                    }
                }
                if (!$this->create($requestId, $this->userSession->getId(), $name,
                    'files/requests/' . (int) $requestId . '/' . $diskName, $mime, $size)) {
                    throw new \RuntimeException('Attachment database write denied or failed');
                }
                $result['saved']++;
            } catch (\Throwable $e) {
                if ($dest !== null) {
                    @unlink($dest);
                }
                $this->logger->error('RequestPlugin: attachment upload failed for request #' . (int) $requestId);
                $result['errors'][] = $name . ': ' . t('Unable to save attachment.');
            }
        }
        return $result;
    }
}
