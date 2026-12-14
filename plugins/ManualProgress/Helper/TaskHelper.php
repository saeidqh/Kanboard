<?php

namespace Kanboard\Plugin\ManualProgress\Helper;

/**
 * Extends HierarchicalRoles TaskHelper when available so Role/سمت + Assignee stay intact.
 * Only overrides priority form + display labels:
 *   0 = Low, 1 = Medium, 2 = High, 3+ = Critical
 */

if (class_exists('Kanboard\\Plugin\\HierarchicalRoles\\Helper\\HierarchicalTaskHelper')) {
    class TaskHelperBase extends \Kanboard\Plugin\HierarchicalRoles\Helper\HierarchicalTaskHelper
    {
    }
} else {
    class TaskHelperBase extends \Kanboard\Helper\TaskHelper
    {
    }
}

class TaskHelper extends TaskHelperBase
{
    /**
     * @return array<int,string>
     */
    public static function priorityNames()
    {
        return array(
            0 => 'Low',
            1 => 'Medium',
            2 => 'High',
            3 => 'Critical',
            4 => 'Critical',
            5 => 'Critical',
        );
    }

    /**
     * @param int|string|null $priority
     * @return string
     */
    public static function priorityLabel($priority)
    {
        if ($priority === null || $priority === '') {
            return '';
        }
        $p = (int) $priority;
        $names = self::priorityNames();
        return isset($names[$p]) ? $names[$p] : ('P' . $p);
    }

    /**
     * Form select: numeric values, named labels (server-side).
     */
    public function renderPriorityField(array $project, array $values)
    {
        $start = isset($project['priority_start']) ? (int) $project['priority_start'] : 0;
        $end   = isset($project['priority_end'])   ? (int) $project['priority_end']   : 3;
        $names = self::priorityNames();

        $options = array();
        foreach (range($start, $end) as $i) {
            $options[$i] = isset($names[$i]) ? $names[$i] : ('P' . $i);
        }

        if (!array_key_exists('priority', $values) || $values['priority'] === '' || $values['priority'] === null) {
            $values['priority'] = isset($project['priority_default']) ? (int) $project['priority_default'] : 0;
        }

        $html  = $this->helper->form->label(t('Priority'), 'priority');
        $html .= $this->helper->form->select(
            'priority',
            $options,
            $values,
            array(),
            array('tabindex="9"', 'id="form-priority"')
        );

        return $html;
    }

    /**
     * List / table priority chip (replaces raw "P2").
     */
    public function renderPriority($priority)
    {
        $p = (int) $priority;
        $label = self::priorityLabel($p);
        $html  = '<span class="task-priority prio-badge prio-' . $p . '"';
        $html .= ' data-priority="' . $p . '"';
        $html .= ' title="' . t('Task priority') . ': ' . $this->helper->text->e($label) . ' (' . $p . ')">';
        $html .= '<span class="ui-helper-hidden-accessible">' . t('Task priority') . ' </span>';
        $html .= $this->helper->text->e($label);
        $html .= '</span>';

        return $html;
    }
}
