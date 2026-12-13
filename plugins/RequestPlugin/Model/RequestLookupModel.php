<?php
namespace Kanboard\Plugin\RequestPlugin\Model;

use Kanboard\Core\Base;

class RequestLookupModel extends Base
{
    public function getDocumentTypes()
    {
        return $this->db->table('request_document_types')->eq('is_active', 1)->asc('sort_order')->asc('name')->findAll();
    }

    public function getAreas()
    {
        return $this->db->table('request_areas')->eq('is_active', 1)->asc('sort_order')->asc('name')->findAll();
    }

    public function getDisciplines()
    {
        return $this->db->table('request_disciplines')->eq('is_active', 1)->asc('sort_order')->asc('name')->findAll();
    }

    /**
     * Departments from plugin_departments (optional project filter).
     */
    public function getDepartments($projectId = 0)
    {
        try {
            $q = $this->db->table('plugin_departments')->eq('is_active', 1)->asc('position')->asc('name');
            if ((int) $projectId > 0) {
                $q->eq('project_id', (int) $projectId);
            }
            return $q->findAll();
        } catch (\Exception $e) {
            return array();
        }
    }
}
