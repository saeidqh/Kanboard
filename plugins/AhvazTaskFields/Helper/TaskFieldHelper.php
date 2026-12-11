<?php

namespace Kanboard\Plugin\AhvazTaskFields\Helper;

use Kanboard\Core\Base;

class TaskFieldHelper extends Base
{
    /**
     * All active projects for the task-create Project dropdown.
     * Returns [id => name]
     */
    public function getActiveProjectsList()
    {
        $list = array();
        try {
            $rows = $this->db->table('projects')
                ->eq('is_active', 1)
                ->asc('id')
                ->findAll();
            foreach ($rows as $p) {
                $id = (int) $p['id'];
                if ($id > 0) {
                    $list[$id] = $p['name'];
                }
            }
        } catch (\Exception $e) {
            $list = array();
        }

        if (empty($list)) {
            try {
                $rows = $this->projectModel->getAllByStatus(1);
                foreach ($rows as $p) {
                    if (!is_array($p) || empty($p['id'])) {
                        continue;
                    }
                    $list[(int) $p['id']] = $p['name'];
                }
            } catch (\Exception $e) {
            }
        }

        // Last resort: all projects (including inactive)
        if (empty($list)) {
            try {
                $rows = $this->db->table('projects')->asc('id')->findAll();
                foreach ($rows as $p) {
                    $id = (int) $p['id'];
                    if ($id > 0) {
                        $list[$id] = $p['name'];
                    }
                }
            } catch (\Exception $e) {
            }
        }

        ksort($list, SORT_NUMERIC);
        return $list;
    }

    public function validateTaskValues(array &$values, array &$errors)
    {
        if (empty(trim($values['definition_of_done'] ?? ''))) {
            $errors['definition_of_done'][] = t('Definition of Done is required');
        }

        $categoryId = (int) ($values['category_id'] ?? 0);

        if ($categoryId >= 1 && $categoryId <= 5) {
            if (empty(trim($values['reference'] ?? ''))) {
                $label = $this->getReferenceLabel($categoryId);
                $errors['reference'][] = t('%s is required', $label);
            }
        }

        return empty($errors);
    }

    public function getReferenceLabel($categoryId)
    {
        $map = array(
            1 => 'Document number',
            2 => 'Reference',
            3 => 'Letter number',
            4 => 'MOM number',
            5 => 'Department',
        );

        return isset($map[(int) $categoryId]) ? $map[(int) $categoryId] : 'Reference';
    }
}
