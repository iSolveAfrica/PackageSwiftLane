<?php
/** One person's own week for my_hr.php. $me is always the signed-in user. */
require_once CDP_ROOT . '/helpers/attendance.php';
require_once CDP_ROOT . '/helpers/finance_switch.php';

function sl_myHr(int $me): array
{
    $d = ['ready' => hr_ready(), 'emp' => null, 'shift' => null, 'week' => 0, 'target' => 0, 'missing' => [], 'annual' => null, 'types' => [], 'requests' => [], 'slips' => [], 'money' => cdp_financeEnabled(), 'manager' => '', 'days' => []];
    if (!$d['ready']) return $d;
    $emp = $d['emp'] = hr_employeeRow($me);
    $today = date('Y-m-d'); $now = time(); $mon = date('Y-m-d', strtotime('monday this week'));
    $days = [];
    try {
        att_db();
        $shifts = att_shifts();
        $shift = $shifts[(int) att_val('SELECT shift_id FROM cdb_att_shift_assign WHERE user_id=?', [$me])] ?? att_defaultShift($shifts);
        $len = (strtotime($shift['end_time']) - strtotime($shift['start_time'])) / 60;
        $d['target'] = (int) (count(array_filter(explode(',', (string) $shift['workdays']))) * (($len > 0 ? $len : $len + 1440) - (int) $shift['break_min']));
        foreach (att_rows('SELECT * FROM cdb_att_daily WHERE user_id=? AND work_date BETWEEN ? AND ?', [$me, date('Y-m-d', strtotime('-7 days')), $today]) as $r) {
            $days[$r['work_date']] = ['in' => $r['first_in'], 'out' => $r['last_out'], 'min' => (int) $r['worked_min'], 'state' => $r['status'], 'place' => '', 'by' => 'checkin'];
        }
        $d['place'] = (string) att_val('SELECT b.name FROM cdb_att_punches p JOIN cdb_staff_branches b ON b.id=p.branch_id WHERE p.user_id=? AND p.voided=0 AND DATE(p.punched_at)=? ORDER BY p.punched_at LIMIT 1', [$me, $today]);
    } catch (Throwable $e) {
        error_log('My HR attendance: ' . $e->getMessage());
    }
    /* office sign-ins fill the days that have no check-in */
    if (sl_tableExists('cdb_hr_attendance')) {
        foreach (sl_rows('SELECT a.work_date, a.sign_in_at, a.sign_out_at, a.minutes, b.name AS place FROM cdb_hr_attendance a LEFT JOIN cdb_staff_branches b ON b.id = a.branch_id WHERE a.user_id = :u AND a.work_date BETWEEN :f AND :t ORDER BY a.sign_in_at', [':u' => $me, ':f' => date('Y-m-d', strtotime('-7 days')), ':t' => $today]) as $r) {
            $k = (string) $r->work_date;
            if (!empty($days[$k]['in']) && $days[$k]['by'] === 'checkin') continue;
            $was = ($days[$k]['by'] ?? '') === 'signin' ? $days[$k]['min'] : 0;
            $days[$k] = ['in' => $was ? $days[$k]['in'] : $r->sign_in_at, 'out' => $r->sign_out_at, 'min' => $was + (int) $r->minutes, 'state' => $r->sign_out_at ? 'present' : ($k === $today ? 'working' : 'incomplete'), 'place' => (string) $r->place, 'by' => 'signin'];
        }
    }
    krsort($days);
    foreach ($days as $k => $r) {
        $open = $k === $today && $r['in'] && !$r['out'];
        if ($open) { $r['min'] = max($r['min'], intdiv($now - strtotime($r['in']), 60)); $d['shift'] = $r; if ($r['place'] === '') $d['shift']['place'] = $d['place'] ?? ''; }
        if ($k >= $mon) $d['week'] += $r['min'];
        if ($k < $today && $r['in'] && !$r['out']) $d['missing'][] = $k;
        $days[$k] = $r;
    }
    $d['days'] = array_filter($days, fn($r, $k) => $k >= $mon && $r['in'], ARRAY_FILTER_USE_BOTH);
    if ($emp) {
        foreach (hr_leaveBalances($me) as $l) {
            if (!$l['eligible']) continue;
            $d['types'][$l['type_id']] = $l['name'] . ($l['paid'] ? ' · ' . rtrim(rtrim(number_format(max(0, $l['balance']), 1), '0'), '.') . ' left' : '');
            if ($l['code'] === 'ANNUAL') $d['annual'] = $l;
        }
        $d['requests'] = array_slice(hr_leaveRequests(['user_id' => $me]), 0, 5);
        if (hr_setting('leave_workflow') !== 'hr' && $emp->line_manager_id) $d['manager'] = cdp_opsUserName((int) $emp->line_manager_id);
        if ($d['money']) $d['slips'] = sl_rows("SELECT s.id, r.period, r.locked_at, s.payment_status FROM cdb_hr_payslips s JOIN cdb_hr_payroll_runs r ON r.id = s.run_id WHERE s.user_id = :u AND r.status = 'locked' ORDER BY r.period DESC LIMIT 12", [':u' => $me]);
    }
    return $d;
}
