<?php
namespace Kanboard\Plugin\ExecutiveReports\Service;

use Kanboard\Core\Base;

/**
 * Modular smart alerts for executives.
 * Add a new rule: implement ruleXxx() and register it in getRules().
 * Each rule returns a list of alert arrays:
 *   level: danger|warning|info
 *   priority: int (lower = higher priority)
 *   code: unique rule code
 *   message: Persian text for managers
 *   task_id / owner_id / department optional
 */
class SmartAlertEngine extends Base
{
    /**
     * Rule registry — order does not matter; priority field sorts output.
     * To add a new warning type later, add one method + one line here.
     */
    protected function getRules()
    {
        return array(
            'overdue_task',           // تسک از موعد گذشته
            'at_risk_near_due',       // نزدیک موعد با پیشرفت کم
            'open_requests',          // ریکوئست باز / پذیرش‌نشده
            'progress_pending_accept',// پیشرفت زده شده ولی Accept نشده
            'holder_many_overdue',    // یک نفر چند تسک عقب‌افتاده دارد
            'holder_many_due_today',  // یک نفر چند تسک با موعد امروز/گذشته
        );
    }

    public function build($projectId, $fromTs = null, $toTs = null, $categoryId = 0, $ownerId = 0, $departmentId = 0)
    {
        $report = $this->reportModel;
        $rows = $report->getLifecycleRows($projectId, $fromTs, $toTs, $categoryId, $ownerId, $departmentId);

        $taskIds = array();
        foreach ($rows as $r) {
            $taskIds[] = (int) $r['id'];
        }
        $ctx = array(
            'rows' => $rows,
            'now' => time(),
            'open_requests' => $report->getOpenRequestsByTaskIdsPublic($taskIds),
        );

        $alerts = array();
        foreach ($this->getRules() as $code) {
            $method = 'rule_' . $code;
            if (method_exists($this, $method)) {
                $part = $this->$method($ctx);
                if (is_array($part) && !empty($part)) {
                    foreach ($part as $a) {
                        if (empty($a['code'])) {
                            $a['code'] = $code;
                        }
                        $alerts[] = $a;
                    }
                }
            }
        }

        usort($alerts, function ($a, $b) {
            $pa = isset($a['priority']) ? (int) $a['priority'] : 100;
            $pb = isset($b['priority']) ? (int) $b['priority'] : 100;
            if ($pa !== $pb) {
                return $pa - $pb;
            }
            $la = ($a['level'] === 'danger') ? 0 : (($a['level'] === 'warning') ? 1 : 2);
            $lb = ($b['level'] === 'danger') ? 0 : (($b['level'] === 'warning') ? 1 : 2);
            if ($la !== $lb) {
                return $la - $lb;
            }
            return strcmp($a['message'], $b['message']);
        });

        return $alerts;
    }

    protected function personDept($r)
    {
        $person = !empty($r['owner_name']) ? $r['owner_name'] : 'بدون مسئول';
        $dept = !empty($r['department']) ? $r['department'] : 'بدون دپارتمان';
        $title = !empty($r['title']) ? $r['title'] : ('#' . $r['id']);
        return array($person, $dept, $title);
    }

    protected function rule_overdue_task(array $ctx)
    {
        $out = array();
        $now = $ctx['now'];
        foreach ($ctx['rows'] as $r) {
            if (!empty($r['is_closed'])) {
                continue;
            }
            $due = isset($r['date_due']) ? (int) $r['date_due'] : 0;
            $remain = array_key_exists('remain_days', $r) ? $r['remain_days'] : null;
            $isOverdue = ($due > 0 && $due < $now) || (is_int($remain) && $remain < 0);
            if (!$isOverdue) {
                continue;
            }
            list($person, $dept, $title) = $this->personDept($r);
            $days = is_int($remain) ? abs($remain) : (int) floor(($now - $due) / 86400);
            $out[] = array(
                'level' => 'danger',
                'priority' => 10,
                'code' => 'overdue_task',
                'task_id' => (int) $r['id'],
                'owner_name' => $person,
                'department' => $dept,
                'title' => $title,
                'message' => 'تأخیر در تحویل: تسک «' . $title . '» مربوط به «' . $person . '» در دپارتمان «' . $dept . '» به مدت ' . $days . ' روز از موعد گذشته است.',
            );
        }
        return $out;
    }

    protected function rule_at_risk_near_due(array $ctx)
    {
        $out = array();
        $now = $ctx['now'];
        foreach ($ctx['rows'] as $r) {
            if (!empty($r['is_closed'])) {
                continue;
            }
            $due = isset($r['date_due']) ? (int) $r['date_due'] : 0;
            if ($due <= 0) {
                continue;
            }
            $remain = array_key_exists('remain_days', $r) ? $r['remain_days'] : (int) floor(($due - $now) / 86400);
            if ($remain < 0 || $remain > 3) {
                continue;
            }
            $accept = isset($r['accept_progress']) && $r['accept_progress'] !== '' && $r['accept_progress'] !== null
                ? (int) $r['accept_progress'] : null;
            $manual = isset($r['manual_progress']) && $r['manual_progress'] !== '' && $r['manual_progress'] !== null
                ? (int) $r['manual_progress'] : null;
            $prog = $accept !== null ? $accept : ($manual !== null ? $manual : 0);
            if ($prog >= 30) {
                continue;
            }
            list($person, $dept, $title) = $this->personDept($r);
            $out[] = array(
                'level' => 'warning',
                'priority' => 20,
                'code' => 'at_risk_near_due',
                'task_id' => (int) $r['id'],
                'owner_name' => $person,
                'department' => $dept,
                'title' => $title,
                'message' => 'در معرض خطر: تسک «' . $title . '» نزد «' . $person . '» («' . $dept . '») تا ' . (int) $remain . ' روز دیگر موعد دارد ولی پیشرفت فقط ' . $prog . '٪ است.',
            );
        }
        return $out;
    }

    protected function rule_open_requests(array $ctx)
    {
        $out = array();
        $map = $ctx['open_requests'];
        foreach ($ctx['rows'] as $r) {
            if (!empty($r['is_closed'])) {
                continue;
            }
            $tid = (int) $r['id'];
            if (empty($map[$tid]) || $map[$tid]['count'] <= 0) {
                continue;
            }
            list($person, $dept, $title) = $this->personDept($r);
            $n = (int) $map[$tid]['count'];
            $statuses = !empty($map[$tid]['statuses']) ? implode('، ', $map[$tid]['statuses']) : 'نامشخص';
            $out[] = array(
                'level' => $n >= 2 ? 'danger' : 'warning',
                'priority' => $n >= 2 ? 12 : 25,
                'code' => 'open_requests',
                'task_id' => $tid,
                'owner_name' => $person,
                'department' => $dept,
                'title' => $title,
                'message' => 'ریکوئست باز: روی تسک «' . $title . '» («' . $person . '» / «' . $dept . '») هنوز ' . $n . ' ریکوئست به نتیجه نرسیده است (وضعیت: ' . $statuses . ').',
            );
        }
        return $out;
    }

    protected function rule_progress_pending_accept(array $ctx)
    {
        $out = array();
        foreach ($ctx['rows'] as $r) {
            if (!empty($r['is_closed'])) {
                continue;
            }
            $manual = isset($r['manual_progress']) && $r['manual_progress'] !== '' && $r['manual_progress'] !== null
                ? (int) $r['manual_progress'] : null;
            $accept = isset($r['accept_progress']) && $r['accept_progress'] !== '' && $r['accept_progress'] !== null
                ? (int) $r['accept_progress'] : null;
            if ($manual === null || $manual <= 0) {
                continue;
            }
            if ($accept !== null && $accept >= $manual) {
                continue;
            }
            list($person, $dept, $title) = $this->personDept($r);
            $accLabel = $accept === null ? 'ثبت‌نشده' : ($accept . '٪');
            $out[] = array(
                'level' => 'warning',
                'priority' => 30,
                'code' => 'progress_pending_accept',
                'task_id' => (int) $r['id'],
                'owner_name' => $person,
                'department' => $dept,
                'title' => $title,
                'message' => 'در انتظار تأیید پیشرفت: تسک «' . $title . '» — «' . $person . '» («' . $dept . '») پیشرفت خوداظهاری ' . $manual . '٪ زده ولی Accept هنوز ' . $accLabel . ' است.',
            );
        }
        return $out;
    }

    protected function rule_holder_many_overdue(array $ctx)
    {
        $now = $ctx['now'];
        $byHolder = array();
        foreach ($ctx['rows'] as $r) {
            if (!empty($r['is_closed'])) {
                continue;
            }
            $due = isset($r['date_due']) ? (int) $r['date_due'] : 0;
            $remain = array_key_exists('remain_days', $r) ? $r['remain_days'] : null;
            $isOverdue = ($due > 0 && $due < $now) || (is_int($remain) && $remain < 0);
            if (!$isOverdue) {
                continue;
            }
            $person = !empty($r['owner_name']) ? $r['owner_name'] : 'بدون مسئول';
            $dept = !empty($r['department']) ? $r['department'] : 'بدون دپارتمان';
            $key = $person . '||' . $dept;
            if (!isset($byHolder[$key])) {
                $byHolder[$key] = array('person' => $person, 'dept' => $dept, 'count' => 0, 'ids' => array());
            }
            $byHolder[$key]['count']++;
            $byHolder[$key]['ids'][] = (int) $r['id'];
        }
        $out = array();
        foreach ($byHolder as $h) {
            if ($h['count'] < 2) {
                continue;
            }
            $out[] = array(
                'level' => $h['count'] >= 4 ? 'danger' : 'warning',
                'priority' => $h['count'] >= 4 ? 5 : 15,
                'code' => 'holder_many_overdue',
                'task_id' => !empty($h['ids'][0]) ? $h['ids'][0] : 0,
                'owner_name' => $h['person'],
                'department' => $h['dept'],
                'title' => '',
                'message' => 'تجمیع تأخیر: «' . $h['person'] . '» در دپارتمان «' . $h['dept'] . '» هم‌اکنون ' . $h['count'] . ' تسک عقب‌افتاده دارد. نیاز به پیگیری فوری مدیر است.',
            );
        }
        return $out;
    }

    protected function rule_holder_many_due_today(array $ctx)
    {
        $now = $ctx['now'];
        $byHolder = array();
        foreach ($ctx['rows'] as $r) {
            if (!empty($r['is_closed'])) {
                continue;
            }
            $due = isset($r['date_due']) ? (int) $r['date_due'] : 0;
            if ($due <= 0) {
                continue;
            }
            // due within end of today or already past (still open)
            $endToday = mktime(23, 59, 59, (int) date('n', $now), (int) date('j', $now), (int) date('Y', $now));
            if ($due > $endToday) {
                continue;
            }
            $person = !empty($r['owner_name']) ? $r['owner_name'] : 'بدون مسئول';
            $dept = !empty($r['department']) ? $r['department'] : 'بدون دپارتمان';
            $key = $person . '||' . $dept;
            if (!isset($byHolder[$key])) {
                $byHolder[$key] = array('person' => $person, 'dept' => $dept, 'count' => 0);
            }
            $byHolder[$key]['count']++;
        }
        $out = array();
        foreach ($byHolder as $h) {
            if ($h['count'] < 3) {
                continue;
            }
            $out[] = array(
                'level' => 'warning',
                'priority' => 18,
                'code' => 'holder_many_due_today',
                'task_id' => 0,
                'owner_name' => $h['person'],
                'department' => $h['dept'],
                'title' => '',
                'message' => 'فشار موعد: «' . $h['person'] . '» («' . $h['dept'] . '») حداقل ' . $h['count'] . ' تسک با موعد امروز یا گذشتهٔ باز دارد.',
            );
        }
        return $out;
    }
}
