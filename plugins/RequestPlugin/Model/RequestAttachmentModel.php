<?php
namespace Kanboard\Plugin\RequestPlugin\Model;
use Kanboard\Core\Base;

class RequestAttachmentModel extends Base
{
    const TABLE = 'request_attachments';
    /** Default max upload size in bytes (10 MB) — change here or via config later */
    const MAX_SIZE = 10485760;

    public function getAll($requestId)
    {
        return $this->db->table(self::TABLE)->eq('request_id', (int)$requestId)->asc('id')->findAll();
    }

    public function create($requestId, $userId, $filename, $path, $mime, $size)
    {
        return $this->db->table(self::TABLE)->persist(array(
            'request_id' => (int)$requestId,
            'user_id' => (int)$userId,
            'filename' => $filename,
            'path' => $path,
            'mime_type' => $mime,
            'size' => (int)$size,
            'created_at' => date('Y-m-d H:i:s'),
        ));
    }

    public function getById($id)
    {
        return $this->db->table(self::TABLE)->eq('id', (int)$id)->findOne();
    }
}
