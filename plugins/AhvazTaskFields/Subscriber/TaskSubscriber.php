<?php

namespace Kanboard\Plugin\AhvazTaskFields\Subscriber;

use Kanboard\Event\GenericEvent;
use Kanboard\Model\TaskModel;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Kanboard\Core\Base;

class TaskSubscriber extends Base implements EventSubscriberInterface
{
    public static function getSubscribedEvents()
    {
        return array(
            TaskModel::EVENT_CREATE => 'afterCreate',
            TaskModel::EVENT_UPDATE => 'afterUpdate',
        );
    }

    public function afterCreate(GenericEvent $event)
    {
        $this->forceProjectId($event);
        $this->persistDoD($event);
        $this->enforceRequired($event, true);
    }

    public function afterUpdate(GenericEvent $event)
    {
        $this->forceProjectId($event);
        $this->persistDoD($event);
        $this->enforceRequired($event, false);
    }

    /**
     * Write Definition of Done into definition_of_done table + optional tasks column.
     * Does NOT call Plugin Loader APIs (getPlugin does not exist on Loader).
     */

    protected function forceProjectId(GenericEvent $event)
    {
        $taskId = isset($event['task_id']) ? (int) $event['task_id'] : 0;
        if ($taskId <= 0 && isset($event['task']['id'])) {
            $taskId = (int) $event['task']['id'];
        }
        if ($taskId <= 0) {
            return;
        }

        $formPid = 0;
        if (isset($_POST['project_id']) && $_POST['project_id'] !== '') {
            $formPid = (int) $_POST['project_id'];
        }
        if ($formPid <= 0) {
            try {
                $values = $this->request->getValues();
                if (!empty($values['project_id'])) {
                    $formPid = (int) $values['project_id'];
                }
            } catch (\Exception $e) {
            }
        }
        if ($formPid <= 0) {
            return;
        }

        try {
            $row = $this->db->table(TaskModel::TABLE)->eq('id', $taskId)->findOne();
            if (!$row || (int) $row['project_id'] === $formPid) {
                return;
            }
            $update = array('project_id' => $formPid);
            try {
                $cols = $this->columnModel->getList($formPid);
                $colId = isset($_POST['column_id']) ? (int) $_POST['column_id'] : (int) $row['column_id'];
                if ($colId <= 0 || !isset($cols[$colId])) {
                    foreach ($cols as $cid => $title) {
                        if ($cid !== '' && (int) $cid > 0) {
                            $colId = (int) $cid;
                            break;
                        }
                    }
                }
                if ($colId > 0) {
                    $update['column_id'] = $colId;
                }
                $sw = $this->swimlaneModel->getList($formPid, false, true);
                $swId = isset($_POST['swimlane_id']) ? (int) $_POST['swimlane_id'] : (int) $row['swimlane_id'];
                if ($swId <= 0 || !isset($sw[$swId])) {
                    foreach ($sw as $sid => $title) {
                        if ($sid !== '' && (int) $sid > 0) {
                            $swId = (int) $sid;
                            break;
                        }
                    }
                }
                if ($swId > 0) {
                    $update['swimlane_id'] = $swId;
                }
            } catch (\Exception $e) {
            }
            $this->db->table(TaskModel::TABLE)->eq('id', $taskId)->update($update);
        } catch (\Exception $e) {
        }
    }

    protected function persistDoD(GenericEvent $event)
    {
        $taskId = isset($event['task_id']) ? (int) $event['task_id'] : 0;
        if ($taskId <= 0 && isset($event['task']['id'])) {
            $taskId = (int) $event['task']['id'];
        }
        if ($taskId <= 0) {
            return;
        }

        $text = '';
        try {
            $values = $this->request->getValues();
            if (is_array($values) && array_key_exists('definition_of_done', $values)) {
                $text = trim((string) $values['definition_of_done']);
            }
        } catch (\Exception $e) {
        }

        if ($text === '') {
            try {
                if (!empty($this->container['ahvaz_pending_dod'])) {
                    $text = trim((string) $this->container['ahvaz_pending_dod']);
                }
            } catch (\Exception $e) {
            }
        }

        if ($text === '') {
            return;
        }

        $title = function_exists('mb_substr')
            ? mb_substr($text, 0, 120, 'UTF-8')
            : substr($text, 0, 120);
        if ($title === '') {
            $title = 'Definition of Done';
        }

        // 1) DefinitionOfDone plugin model (if registered in container)
        $saved = false;
        try {
            if (isset($this->definitionOfDoneModel) && is_object($this->definitionOfDoneModel)) {
                $existing = array();
                try {
                    $existing = $this->definitionOfDoneModel->getAll($taskId);
                } catch (\Exception $e) {
                    $existing = array();
                }
                $already = false;
                if (is_array($existing)) {
                    foreach ($existing as $row) {
                        if (isset($row['text']) && trim((string) $row['text']) === $text) {
                            $already = true;
                            break;
                        }
                    }
                }
                if (!$already) {
                    $position = is_array($existing) ? (count($existing) + 1) : 1;
                    $this->definitionOfDoneModel->save(array(
                        'task_id'  => $taskId,
                        'title'    => $title,
                        'text'     => $text,
                        'status'   => 0,
                        'position' => $position,
                    ), false);
                }
                $saved = true;
            }
        } catch (\Exception $e) {
            $saved = false;
        }

        // 2) Direct table insert (always safe fallback)
        if (!$saved) {
            try {
                $dup = $this->db->table('definition_of_done')
                    ->eq('task_id', $taskId)
                    ->eq('text', $text)
                    ->exists();
                if (!$dup) {
                    $count = 0;
                    try {
                        $count = (int) $this->db->table('definition_of_done')->eq('task_id', $taskId)->count();
                    } catch (\Exception $e) {
                        $count = 0;
                    }
                    $this->db->table('definition_of_done')->insert(array(
                        'task_id'  => $taskId,
                        'title'    => $title,
                        'text'     => $text,
                        'status'   => 0,
                        'position' => $count + 1,
                    ));
                }
                $saved = true;
            } catch (\Exception $e) {
                // table may not exist if DefinitionOfDone plugin not installed
            }
        }

        // 3) Optional column on tasks
        try {
            $this->db->table(TaskModel::TABLE)
                ->eq('id', $taskId)
                ->update(array('definition_of_done' => $text));
        } catch (\Exception $e) {
        }
    }

    /**
     * If required fields empty: remove newly created task (create) or flash error.
     */
    protected function enforceRequired(GenericEvent $event, $isCreate)
    {
        try {
            $values = $this->request->getValues();
        } catch (\Exception $e) {
            return;
        }
        if (empty($values) || !is_array($values)) {
            return;
        }

        $hasDoDKey = array_key_exists('definition_of_done', $values);
        $hasCatKey = array_key_exists('category_id', $values);
        $hasRefKey = array_key_exists('reference', $values);
        if (!$hasDoDKey && !$hasCatKey && !$hasRefKey) {
            return; // API / internal create — skip
        }

        $errors = array();
        $dod = isset($values['definition_of_done']) ? trim($values['definition_of_done']) : '';
        $cat = isset($values['category_id']) ? $values['category_id'] : '';
        $ref = isset($values['reference']) ? trim($values['reference']) : '';

        if ($dod === '') {
            $errors[] = t('Definition of Done is required.');
        }
        if ($cat === '' || $cat === '0' || $cat === 0 || $cat === null) {
            $errors[] = t('Category is required.');
        }
        if ($ref === '') {
            $errors[] = t('Reference is required.');
        }

        if (empty($errors)) {
            return;
        }

        $taskId = isset($event['task_id']) ? $event['task_id'] : (isset($event['task']['id']) ? $event['task']['id'] : null);

        if ($isCreate && $taskId) {
            $this->db->table(TaskModel::TABLE)->eq('id', $taskId)->remove();
        }

        $this->flash->failure(implode(' ', $errors));
    }
}
