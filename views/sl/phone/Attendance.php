<?php
/**
 * Attendance on a phone (attendance.php). ?view=today (default for attendance_view) → M-Attendance "Attendance";
 * ?view=me → M-HrCheckin "My check-in" (also the view everyone else lands on). daily / reports / punches render as
 * lists under the same KPI header; devices / mapping / shifts / settings get a compact summary (set-up is done on a computer).
 * $d: views/sl/pages/Attendance.php's data from attendance.php (same keys). Check-in uses dataJs/sl/attendance.js
 * (data-att-checkin → ajax/sl/attendance_ajax.php, op=checkin), exactly as the web page.
 */
$v = (string) ($d['view'] ?? 'me');
$tm = fn($dt) => $dt ? date('H:i', strtotime($dt)) : '—';
$pill = function (string $st): string { [$l, $c] = att_statusLabel($st); return sl_pill($l, $c); };
$spark = function (array $vals, string $cls = ''): string {
    $vals = array_slice(array_pad(array_values($vals), -12, 0), -12);
    $max = max(1, ...array_merge([0], $vals));
    $h = '<div class="mx-sp" aria-hidden="true">';
    foreach ($vals as $x) $h .= '<i class="' . h($cls) . '" style="height:' . max(8, (int) round($x / $max * 100)) . '%"></i>';
    return $h . '</div>';
};
$kpi = fn(string $icon, string $label, string $value, string $note, string $tone = '', string $sp = '', string $href = '') =>
    '<' . ($href ? 'a' : 'div') . ' class="mx-kt"' . ($href ? ' href="' . h($href) . '"' : '') . '><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-' . h($icon) . '" aria-hidden="true"></i></span><small>' . h($label) . '</small></div><b>' . h($value) . '</b><em class="' . h($tone) . '">' . h($note) . '</em>' . $sp . '</' . ($href ? 'a' : 'div') . '>';
$seg = function (string $on) use ($d): string {
    $o = '<nav class="mx-seg" role="tablist" aria-label="Attendance views">';
    foreach (['today' => 'Today', 'daily' => 'Daily log', 'reports' => 'Reports', 'punches' => 'Punches', 'me' => 'My check-in'] as $k => $l) {
        if (!isset($d['sections'][$k])) continue;
        $o .= '<a class="' . ($k === $on ? 'on' : '') . '" href="attendance.php?view=' . $k . '"' . ($k === $on ? ' aria-current="page"' : '') . '>' . h($l) . '</a>';
    }
    return $o . '</nav>';
};
require_once __DIR__ . '/_g.php';
$moreRows = [
    ['icon' => 'user', 'label' => 'My profile', 'href' => sl_route('StaffProfile')],
    $d['canView'] ? ['icon' => 'users', 'label' => 'HR & Payroll', 'href' => 'hrm.php?view=dashboard'] : null,
    isset($d['sections']['reports']) ? ['icon' => 'chart', 'label' => 'Attendance reports', 'href' => 'attendance.php?view=reports'] : null,
    isset($d['sections']['settings']) ? ['icon' => 'cog', 'label' => 'Attendance settings', 'href' => 'attendance.php?view=settings'] : null,
];
$back = $v === 'me' && !$d['canView'] ? sl_route('Main') : 'hrm.php?view=dashboard';
$slPhone['scripts'][] = 'dataJs/sl/attendance.js';
$slPhone['scripts'][] = 'dataJs/sl/phone_hrm.js';
$offices = array_values(array_filter(array_map(fn($b) => (string) ($b['name'] ?? ''), function_exists('att_branches') && $d['canView'] ? att_branches() : [])));
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-hrm.css')) ?>">
<?php if (empty($d['ready'])): ?>
<?= sl_gTop('Attendance', '', $back, $moreRows) ?>
<main class="mx-body"><div class="mx-ban bad"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>The attendance tables could not be created. Run migrations/2026_12_03_attendance.sql (the database user needs the CREATE privilege).</span></div></main>
<?php return; endif; ?>
<?php if ($d['flash']): ?><div class="mx-ban ok" role="status" style="margin:8px 16px 0"><i class="ic ic-sm i-check" aria-hidden="true"></i><span><?= h($d['flash']) ?></span></div><?php endif; ?>
<?php /* ================================================================ M-HrCheckin */ if ($v === 'me'):
    $tday = null; foreach ($d['history'] as $hrow) if ($hrow['work_date'] === date('Y-m-d')) $tday = $hrow;
    $isIn = $tday && $tday['first_in'] && !$tday['last_out'];
    $enabled = att_setting('app_checkin', '1') === '1';
    $radius = (int) att_setting('radius_m', '20');
    $myOffices = (array) $d['myOffices'];
    $officeNames = implode(', ', array_column($myOffices, 'name'));
    $me = sl_phoneMe();
    $live = $isIn ? max(0, intdiv(time() - strtotime($tday['first_in']), 60)) : (int) ($tday['worked_min'] ?? 0);
    $lastPunch = $d['todayPunches'] ? end($d['todayPunches']) : null;
    $dist = $lastPunch && $lastPunch['distance_m'] !== null ? (int) $lastPunch['distance_m'] : null;
    $gx = 180; $gy = 115;
    if ($dist !== null && $radius > 0) { $gx = 180 + (int) round(min(1.4, $dist / $radius) * 60); $gy = 115 - (int) round(min(1.4, $dist / $radius) * 30); }
?>
<?= sl_gTop('My check-in', trim($me['name'] . ($officeNames !== '' ? ' · ' . $officeNames : '')), $back, $moreRows) ?>
<main class="mx-body">
<section class="nc-geo ph-hr-geo">
<svg viewBox="0 0 360 230" preserveAspectRatio="xMidYMid slice" aria-label="Map: your office with its <?= $radius ?> metre check-in circle<?= $dist !== null ? '; your last check-in was ' . $dist . ' m from it' : '' ?>"><rect class="g-m0" width="360" height="230"/><rect x="16" y="14" width="86" height="58" rx="8" class="g-m1"/><rect x="262" y="160" width="80" height="54" rx="8" class="g-m1"/><g class="g-m2" stroke-width="12" stroke-linecap="round"><path d="M-10 115H370M180 -10V240"/></g><g class="g-m2" stroke-width="5"><path d="M-10 40H370M-10 190H370M60 -10V240M300 -10V240"/></g>
<circle cx="180" cy="115" r="78" class="g-m3" stroke-width="2" stroke-dasharray="6 5"/><g transform="translate(180 115)"><rect x="-15" y="-15" width="30" height="30" rx="9" class="g-m4"/><path d="M-7 5V-3L0-8 7-3V5Z" class="g-m5" stroke-width="2" stroke-linejoin="round"/></g>
<?php if ($dist !== null): ?><g class="nc-me"><circle cx="<?= $gx ?>" cy="<?= $gy ?>" r="16" class="g-m6" opacity=".2"/><circle cx="<?= $gx ?>" cy="<?= $gy ?>" r="8" class="g-m6 g-m7" stroke-width="3"/></g><line x1="180" y1="115" x2="<?= $gx ?>" y2="<?= $gy ?>" class="g-m8" stroke-width="1.5" stroke-dasharray="3 4"/><?php endif; ?></svg>
<?php if ($dist !== null): ?>
<span class="nc-gl<?= $dist <= $radius ? '' : ' off' ?>"><i></i><?= $dist <= $radius ? 'Inside' : 'Outside' ?> the <?= $radius ?> m circle</span>
<span class="nc-gd"><b><?= $dist ?> m</b><small>from <?= h($lastPunch['office'] ?: 'the office') ?><?= $lastPunch['accuracy_m'] ?? null ? ' · GPS ±' . (int) $lastPunch['accuracy_m'] . ' m' : '' ?></small></span>
<?php else: ?>
<span class="nc-gl off"><i></i>No phone check-in yet today</span>
<span class="nc-gd"><b><?= $radius ?> m</b><small>check-in radius</small></span>
<?php endif; ?>
</section>
<section class="mx-card nc-clk">
<b class="nc-time" data-att-clock data-hr-clock><?= date('H:i') ?></b>
<small><?= h(date('l, j F Y')) ?></small>
<span data-att-status><?= $tday ? $pill($tday['status']) : sl_pill('Not checked in', 'plain') ?></span>
<?php if (!$enabled): ?>
<p class="nc-geot">Phone check-in is switched off. Please use the office device.</p>
<?php elseif (!$myOffices): ?>
<div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>You are not assigned to an office with a map location yet, so phone check-in is not possible. Ask HR to set your office.</span></div>
<?php else: ?>
<div class="mx-two" data-att-checkin data-ep="ajax/sl/attendance_ajax.php" data-csrf="<?= h(cdp_csrf_token()) ?>">
<?php if ($isIn): ?><span class="mx-btn sec nc-done"><i class="ic ic-sm i-check" aria-hidden="true"></i>Checked in · <?= h($tm($tday['first_in'])) ?></span><?php endif; ?>
<button type="button" class="mx-btn<?= $isIn ? ' sec' : '' ?>" data-dir="in"<?= $isIn ? ' hidden' : '' ?>><i class="ic ic-sm i-pin" aria-hidden="true"></i>Check in</button>
<button type="button" class="mx-btn" data-dir="out"<?= $isIn ? '' : ' hidden' ?>><i class="ic ic-sm i-logout" aria-hidden="true"></i>Check out</button>
</div>
<p class="nc-geot" data-att-geo>Check-in works within <b><?= $radius ?> m</b> of <?= h($officeNames) ?>.</p>
<?php endif; ?>
<div class="nc-3"><span><small>First in</small><b data-att-in><?= h($tm($tday['first_in'] ?? null)) ?></b></span><span><small>Last out</small><b data-att-out><?= h($tm($tday['last_out'] ?? null)) ?></b></span><span><small><?= $isIn ? 'So far' : 'Worked' ?></small><b data-att-worked><?= h(att_fmtMin($live)) ?></b></span></div>
</section>
<?= sl_mxSec('Today’s punches') ?>
<?php if ($d['todayPunches']): ?>
<section class="mx-card mx-list">
<?php foreach ($d['todayPunches'] as $p): ?>
<?= sl_mxRow($p['source'] === 'device' ? 'layers' : ($p['source'] === 'app' ? 'pin' : 'edit'), ['device' => 'Device · ' . ($p['device'] ?: 'office device'), 'app' => 'Phone · ' . ($p['office'] ?: 'office'), 'manual' => 'Correction'][$p['source']] ?? ucfirst((string) $p['source']), $p['distance_m'] !== null ? (int) $p['distance_m'] . ' m from the office' . (isset($p['accuracy_m']) && $p['accuracy_m'] !== null ? ' · ±' . (int) $p['accuracy_m'] . ' m' : '') : (string) ($p['note'] ?? ''), '<small>' . h($tm($p['punched_at'])) . '</small>') ?>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('clock', 'No punches yet today', 'Your check-ins from this phone and the office device appear here.') ?>
<?php endif; ?>
<?= sl_mxSec('My last 14 days', $d['canView'] ? 'All' : '', $d['canView'] ? 'attendance.php?view=daily&staff=' . (int) $d['uid'] : '') ?>
<?php $past = array_values(array_filter($d['history'], fn($r) => $r['work_date'] !== date('Y-m-d'))); if ($past): ?>
<section class="mx-card mx-list">
<?php foreach ($past as $r):
    $sub = $r['first_in'] ? $tm($r['first_in']) . ' → ' . ($r['last_out'] ? $tm($r['last_out']) : 'no check-out') : 'no check-in';
    if ((int) $r['is_late']) $sub .= ' · late ' . (int) $r['late_min'] . ' min';
    elseif ($r['last_out'] && (int) $r['variance_min'] !== 0) $sub .= ' · ' . ((int) $r['variance_min'] > 0 ? '+' : '−') . abs((int) $r['variance_min']) . ' min';
    if ($r['status'] === 'half_day') $sub .= ' · half day'; ?>
<?= sl_mxRow('calendar', sl_date($r['work_date'], 'D j M'), $sub, (int) $r['is_late'] ? sl_pill('Late', 'pending') : $pill($r['status'])) ?>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('calendar', 'No attendance days yet', 'Your days appear here once you check in.') ?>
<?php endif; ?>
<p class="mx-note">When office sign-in is on, the app asks you to sign in for work before it opens. A double tap is not a check-out.</p>
</main>
<?php /* ================================================================ M-Attendance */ elseif ($v === 'today'):
    $st = array_count_values(array_map(fn($s) => $s['day']['status'] ?? 'pending', $d['staff']));
    $late = count(array_filter($d['staff'], fn($s) => (int) ($s['day']['is_late'] ?? 0)));
    $in = ($st['present'] ?? 0) + ($st['working'] ?? 0) + ($st['out'] ?? 0) + ($st['half_day'] ?? 0) + ($st['incomplete'] ?? 0) + ($st['extra'] ?? 0);
    $total = count($d['staff']); $due = max(0, $total - ($st['off'] ?? 0) - ($st['leave'] ?? 0));
    $firsts = array_filter(array_map(fn($s) => $s['day']['first_in'] ?? null, $d['staff']));
    $avgIn = $firsts ? date('H:i', (int) (array_sum(array_map(fn($t) => strtotime(date('Y-m-d') . ' ' . date('H:i:s', strtotime($t))), $firsts)) / count($firsts))) : '—';
    $grace = $d['shifts'] ? (int) ($d['shifts'][0]['grace_late_min'] ?? 10) : 10;
    $startAt = $d['shifts'] ? substr((string) ($d['shifts'][0]['start_time'] ?? '08:00'), 0, 5) : '08:00';
    $hrs = range(5, 20); $hourly = array_map(fn($x) => (int) ($d['hourly'][$x] ?? 0), $hrs); $hmax = max(1, ...array_merge([0], $hourly));
    $filter = (string) ($_GET['show'] ?? 'all');
    $tagsOf = function (array $s): array { $dy = $s['day'] ?? ['status' => 'pending']; $t = [$dy['status']]; if ((int) ($dy['is_late'] ?? 0)) $t[] = 'late'; if (in_array($dy['status'], ['present', 'working', 'out', 'half_day', 'incomplete', 'extra'], true)) $t[] = 'in'; return $t; };
    $counts = ['in' => $in, 'late' => $late, 'absent' => (int) ($st['absent'] ?? 0), 'leave' => (int) ($st['leave'] ?? 0), 'incomplete' => (int) ($st['incomplete'] ?? 0)];
    $isToday = $d['date'] === date('Y-m-d');
?>
<?= sl_gTop('Attendance', sl_date($d['date'], 'D j M') . ($offices ? ' · ' . implode(', ', array_slice($offices, 0, 3)) : ''), $back, $moreRows) ?>
<main class="mx-body">
<section class="mx-k c2">
<?= $kpi('users', 'Checked in', $in . ' / ' . $due, $due ? round(100 * $in / $due) . '% of staff due today' : 'no one due today', '', $spark($hourly)) ?>
<?= $kpi('clock', 'At work now', (string) ($st['working'] ?? 0), 'not yet out', ($st['working'] ?? 0) ? 'up' : '') ?>
<?= $kpi('alert', 'Late', (string) $late, 'after ' . date('H:i', strtotime($startAt) + $grace * 60), $late ? 'warn' : '', '', 'attendance.php?view=daily&status=late&from=' . $d['date'] . '&to=' . $d['date']) ?>
<?= $kpi('x', 'Absent', (string) ($st['absent'] ?? 0), 'no check-in', ($st['absent'] ?? 0) ? 'down' : '') ?>
<?= $kpi('calendar', 'On leave', (string) ($st['leave'] ?? 0), 'approved') ?>
<?= $kpi('activity', 'Avg arrival', $avgIn, count($firsts) . ' check-in' . (count($firsts) === 1 ? '' : 's')) ?>
</section>
<?= $seg('today') ?>
<section class="mx-card mx-bars"><div class="mx-bh"><b>Arrivals by hour</b><small>First check-in of each person</small></div>
<div class="mx-bc"><?php foreach ($hrs as $i => $hh): if ($hh < 6 || $hh > 19 || ($i % 2 && count($hrs) > 10 && !$hourly[$i])) continue; ?><span class="<?= $hourly[$i] === $hmax && $hmax > 0 ? 'on' : '' ?>"><i style="height:<?= max(4, (int) round($hourly[$i] / $hmax * 100)) ?>%"></i><small><?= sprintf('%02d', $hh) ?></small></span><?php endforeach; ?></div></section>
<?= sl_gSec('Workforce', $due . ' due today') ?>
<div class="mx-chips nc-chips">
<?php foreach (['all' => 'All', 'in' => 'In', 'late' => 'Late', 'absent' => 'Absent', 'leave' => 'Leave', 'incomplete' => 'No check-out'] as $k => $l): ?>
<a class="<?= $k === $filter ? 'on' : '' ?>" href="<?= h(sl_url(['show' => $k === 'all' ? null : $k])) ?>"><?= h($l) ?><?= $k !== 'all' && $counts[$k] ? ' ' . $counts[$k] : '' ?></a>
<?php endforeach; ?>
</div>
<?php $shown = array_values(array_filter($d['staff'], fn($s) => $filter === 'all' || in_array($filter, $tagsOf($s), true))); if ($shown): ?>
<div class="nc-ppl">
<?php foreach ($shown as $si => $s): if ($si === 20 && count($shown) > 24): ?></div><details class="g-more"><summary>Show <?= count($shown) - 20 ?> more</summary><div class="nc-ppl"><?php endif; $dy = $s['day'] ?? ['status' => 'pending']; $live = $dy['status'] === 'working' && !empty($dy['first_in']) && $isToday; ?>
<a class="nc-pp" href="<?= h(sl_route('StaffProfile')) ?>?user=<?= (int) $s['id'] ?>">
<div class="nc-pph"><span class="mx-ava"><?= h(sl_initials((string) $s['name'])) ?></span><span class="mx-rm"><b><?= h($s['name']) ?></b><small><?= h($s['role'] ?: 'Staff') ?></small></span></div>
<div class="nc-ppp"><?= (int) ($dy['is_late'] ?? 0) && $dy['status'] === 'working' ? sl_pill('At work', 'pending') : $pill($dy['status']) ?><?php if ((int) ($dy['is_late'] ?? 0)): ?><span class="nc-tag">Late <?= (int) $dy['late_min'] ?>m</span><?php endif; ?><?php if ((int) ($dy['is_early'] ?? 0)): ?><span class="nc-tag">Left <?= (int) $dy['early_min'] ?>m early</span><?php endif; ?></div>
<div class="nc-3 sm"><span><small>In</small><b><?= h($tm($dy['first_in'] ?? null)) ?></b></span><span><small>Out</small><b><?= h($tm($dy['last_out'] ?? null)) ?></b></span><span><small><?= $live ? 'So far' : 'Worked' ?></small><b><?= ($dy['first_in'] ?? null) ? h(att_fmtMin($live ? max(0, intdiv(time() - strtotime($dy['first_in']), 60)) : (int) ($dy['worked_min'] ?? 0))) : '—' ?></b></span></div>
</a>
<?php endforeach; ?>
</div><?= count($shown) > 24 ? '</details>' : '' ?>
<?php else: ?>
<?= sl_mxEmpty('users', $d['staff'] ? 'No one in this group' : 'No active staff', $d['staff'] ? '' : 'Staff accounts appear here once they exist.') ?>
<?php endif; ?>
<?php if ($d['canManage'] || $d['devices']): ?>
<?= sl_mxSec('Devices · ADMS push mode') ?>
<section class="mx-card mx-list">
<?php foreach ($d['devices'] as $dv): $on = $dv['last_seen'] && strtotime($dv['last_seen']) > time() - 300; ?>
<?= sl_mxRow('layers', (string) $dv['name'], 'ZKTeco · ' . $dv['serial'] . ' · ' . ($dv['last_seen'] ? ($on ? 'last punch ' . sl_ago($dv['last_seen']) : 'last online ' . sl_ago($dv['last_seen'])) : 'never connected'), sl_pill($on ? 'Online' : 'Offline', $on ? 'delivered' : 'overdue'), $d['canManage'] ? 'attendance.php?view=devices' : '') ?>
<?php endforeach; ?>
<?php $unknown = $d['canManage'] ? att_rows('SELECT * FROM cdb_att_unknown_devices ORDER BY last_seen DESC LIMIT 3') : []; foreach ($unknown as $u): ?>
<?= sl_mxRow('plus', 'Unknown device ' . $u['serial'], 'Waiting to be registered', sl_pill('New', 'pending'), 'attendance.php?view=devices') ?>
<?php endforeach; ?>
<?php if (!$d['devices'] && !$unknown): ?><?= sl_mxEmpty('layers', 'No device registered', 'Staff can still check in by phone.') ?><?php endif; ?>
</section>
<?php endif; ?>
<?php if ($d['canManage']):
    $mapped = (int) att_val('SELECT COUNT(*) FROM cdb_att_staff_map');
    $unlinked = (int) att_val('SELECT COUNT(*) FROM cdb_att_device_users x WHERE NOT EXISTS (SELECT 1 FROM cdb_att_staff_map m WHERE m.pin = x.pin)');
    $sh = $d['shifts'][0] ?? null; ?>
<?= sl_mxSec('Set-up') ?>
<section class="mx-card mx-list">
<?= sl_mxRow('link', 'Staff mapping', $mapped . ' staff linked to device PINs' . ($unlinked ? ' · ' . $unlinked . ' device user' . ($unlinked === 1 ? '' : 's') . ' not linked yet' : ''), $unlinked ? sl_pill((string) $unlinked, 'pending') : '', 'attendance.php?view=mapping') ?>
<?= sl_mxRow('clock', 'Shifts & rules', $sh ? $sh['name'] . ' ' . substr((string) $sh['start_time'], 0, 5) . '–' . substr((string) $sh['end_time'], 0, 5) . ' · late after ' . (int) ($sh['grace_late_min'] ?? 0) . ' min grace' : 'No shift defined yet', '', 'attendance.php?view=shifts') ?>
<?= sl_mxRow('refresh', 'Daily consolidation', 'First in, last out, late, early exit per person per day', '<small>nightly</small>', 'attendance.php?view=settings') ?>
<?= sl_mxRow('refresh', 'Recalculate past days', 'Apply the current rules to up to 93 days', '', 'attendance.php?view=settings') ?>
<?= sl_mxRow('pin', 'Phone check-in', att_setting('app_checkin', '1') === '1' ? 'Within ' . (int) att_setting('radius_m', '20') . ' m of the office · GPS accuracy ' . (int) att_setting('max_accuracy_m', '50') . ' m' : 'Switched off', '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', 'attendance.php?view=settings') ?>
<?= sl_mxRow('chart', 'Reports', 'Present, late, early exits, absent, attendance %', '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', 'attendance.php?view=reports') ?>
</section>
<?php endif; ?>
<div class="mx-btns">
<?php if (cdp_canExportData()): ?><a class="mx-btn" href="attendance.php?view=daily&from=<?= h($d['date']) ?>&to=<?= h($d['date']) ?>&export=csv"><i class="ic ic-sm i-download" aria-hidden="true"></i>Export today as CSV</a><?php endif; ?>
<a class="mx-btn sec" href="attendance.php?view=me">My check-in</a>
</div>
</main>
<?php /* ================================================================ daily / reports / punches: lists */ elseif (in_array($v, ['daily', 'reports', 'punches'], true)): ?>
<?= sl_gTop($d['sections'][$v], sl_date($d['from'], 'j M') . ' – ' . sl_date($d['to'], 'j M Y'), $back, $moreRows) ?>
<main class="mx-body">
<?= $seg($v) ?>
<form class="mx-card mx-form" method="get" action="attendance.php"><input type="hidden" name="view" value="<?= h($v) ?>">
<div class="mx-two"><label class="mx-f"><small>From</small><span class="mx-in"><input type="date" name="from" value="<?= h($d['from']) ?>"></span></label><label class="mx-f"><small>To</small><span class="mx-in"><input type="date" name="to" value="<?= h($d['to']) ?>"></span></label></div>
<label class="mx-f"><small>Staff</small><span class="mx-in sel"><select name="staff"><option value="">Everyone</option><?php foreach ($d['staffList'] as $s): ?><option value="<?= (int) $s['id'] ?>"<?= (int) $s['id'] === (int) $d['staffFilter'] ? ' selected' : '' ?>><?= h($s['name']) ?></option><?php endforeach; ?></select><i class="ic ic-sm i-down" aria-hidden="true"></i></span></label>
<?php if ($v === 'punches'): ?><label class="mx-f"><small>Source</small><span class="mx-in sel"><select name="source"><option value="">All sources</option><?php foreach (['device' => 'Device', 'app' => 'Phone', 'manual' => 'Correction'] as $k => $l): ?><option value="<?= $k ?>"<?= ($d['source'] ?? '') === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select><i class="ic ic-sm i-down" aria-hidden="true"></i></span></label>
<?php else: ?><label class="mx-f"><small>Status</small><span class="mx-in sel"><select name="status"><option value="">All</option><?php foreach (['present' => 'Present', 'late' => 'Late', 'early' => 'Early exit', 'half_day' => 'Half day', 'absent' => 'Absent', 'incomplete' => 'No check-out', 'leave' => 'On leave', 'off' => 'Day off', 'extra' => 'Worked day off'] as $k => $l): ?><option value="<?= $k ?>"<?= $d['statusFilter'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select><i class="ic ic-sm i-down" aria-hidden="true"></i></span></label><?php endif; ?>
<button class="mx-btn sec" type="submit"><i class="ic ic-sm i-filter" aria-hidden="true"></i>Apply</button>
</form>
<?php if ($v === 'reports'): $sum = att_summarise($d['rows']); ?>
<?= sl_gSec('Per person', count($sum) . ' staff') ?>
<?php if ($sum): ?><section class="mx-card mx-list">
<?php foreach ($sum as $r): ?>
<?= sl_mxRow(sl_initials((string) $r['name']), (string) $r['name'], $r['present'] . ' present · ' . $r['late'] . ' late · ' . $r['absent'] . ' absent · ' . $r['leave'] . ' leave · ' . round($r['worked'] / 60, 1) . ' h', '<b>' . h((string) $r['rate']) . '%</b><small>attendance</small>', 'attendance.php?view=daily&staff=' . (int) $r['user_id'] . '&from=' . h($d['from']) . '&to=' . h($d['to']), true) ?>
<?php endforeach; ?>
</section><?php else: ?><?= sl_mxEmpty('chart', 'No attendance records for this selection') ?><?php endif; ?>
<?php elseif ($v === 'daily'): ?>
<?= sl_gSec('Daily attendance', count($d['rows']) . ' records') ?>
<?php if ($d['rows']): ?><section class="mx-card mx-list">
<?php foreach (array_slice($d['rows'], 0, 150) as $r): ?>
<?= sl_mxRow(sl_initials((string) $r['name']), (string) $r['name'], sl_date($r['work_date'], 'D j M') . ' · ' . $tm($r['first_in']) . ' → ' . $tm($r['last_out']) . ' · ' . att_fmtMin((int) $r['worked_min']) . ((int) $r['is_late'] ? ' · late ' . (int) $r['late_min'] . 'm' : ''), $pill((string) $r['status']), sl_route('StaffProfile') . '?user=' . (int) $r['user_id'], true) ?>
<?php endforeach; ?>
</section><?php else: ?><?= sl_mxEmpty('calendar', 'No attendance records for this selection') ?><?php endif; ?>
<?php else: ?>
<?php if (!empty($d['unmapped'])): ?>
<?= sl_gSec('Unmapped PINs', count($d['unmapped']) . ' PINs') ?>
<section class="mx-card mx-list">
<?php foreach (array_slice($d['unmapped'], 0, 10) as $u): ?>
<?= sl_mxRow('help', 'PIN ' . $u['pin'], ($u['device'] ?: 'Device') . ' · ' . (int) $u['n'] . ' punches · last ' . sl_ago($u['last']), $d['canManage'] ? '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>' : '', $d['canManage'] ? 'attendance.php?view=mapping' : '') ?>
<?php endforeach; ?>
</section>
<?php endif; ?>
<?= sl_gSec('Punches', count($d['rows']) . ' punches') ?>
<?php if ($d['rows']): ?><section class="mx-card mx-list">
<?php foreach (array_slice($d['rows'], 0, 150) as $p): ?>
<?= sl_mxRow($p['source'] === 'device' ? 'layers' : ($p['source'] === 'app' ? 'pin' : 'edit'), (string) ($p['name'] ?: 'Unmapped PIN ' . $p['pin']), sl_date($p['punched_at'], 'D j M') . ' · ' . ($p['source'] === 'device' ? ($p['device'] ?: 'Device') : ($p['source'] === 'app' ? 'Phone' . ($p['office'] ? ' · ' . $p['office'] : '') . ($p['distance_m'] !== null ? ' · ' . (int) $p['distance_m'] . ' m' : '') : 'Correction')), '<small>' . h($tm($p['punched_at'])) . '</small>') ?>
<?php endforeach; ?>
</section><?php else: ?><?= sl_mxEmpty('clock', 'No punches for this selection') ?><?php endif; ?>
<?php endif; ?>
<?php if ($v !== 'punches'): ?><div class="mx-btns"><?php if (cdp_canExportData()): ?><a class="mx-btn sec" href="<?= h(sl_url(['export' => 'csv'])) ?>"><i class="ic ic-sm i-download" aria-hidden="true"></i>Export CSV</a><?php endif; ?></div><?php endif; ?>
</main>
<?php /* ================================================================ set-up views: summary */ else: ?>
<?= sl_gTop($d['sections'][$v] ?? 'Attendance', 'Set-up is done on a computer', $back, $moreRows) ?>
<main class="mx-body">
<?= $seg('today') ?>
<div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span><?= h(['devices' => 'Devices are registered and commanded from the web page; this is what the system knows about them.', 'mapping' => 'Device PINs are linked to staff on the web page.', 'shifts' => 'Shifts and rules are edited on the web page.', 'settings' => 'Attendance settings are changed on the web page.'][$v] ?? 'This section is edited on a computer.') ?></span></div>
<?php if ($v === 'devices'): ?>
<section class="mx-card mx-list">
<?php foreach ($d['devices'] as $dv): $on = $dv['last_seen'] && strtotime($dv['last_seen']) > time() - 300; ?>
<?= sl_mxRow('layers', (string) $dv['name'], $dv['serial'] . ' · ' . ($dv['branch'] ?: 'no branch') . ' · ' . (int) $dv['punches'] . ' punches · ' . (int) $dv['users'] . ' users', sl_pill($on ? 'Online' : ((int) $dv['active'] ? 'Offline' : 'Inactive'), $on ? 'delivered' : 'overdue')) ?>
<?php endforeach; ?>
<?php foreach ($d['unknown'] as $u): ?><?= sl_mxRow('plus', 'Unknown device ' . $u['serial'], 'Last seen ' . sl_ago($u['last_seen']) . ' · waiting to be registered', sl_pill('New', 'pending')) ?><?php endforeach; ?>
<?php if (!$d['devices'] && !$d['unknown']): ?><?= sl_mxEmpty('layers', 'No device yet', 'Point a ZKTeco device in ADMS mode to this server.') ?><?php endif; ?>
</section>
<?php elseif ($v === 'mapping'): ?>
<section class="mx-card mx-list">
<?php foreach ($d['staffList'] as $s): ?><?= sl_mxRow(sl_initials((string) $s['name']), (string) $s['name'], $s['pin'] ? 'PIN ' . $s['pin'] . (isset($d['lastPunch'][$s['id']]) ? ' · last device punch ' . sl_ago($d['lastPunch'][$s['id']]) : '') : 'No device PIN', $s['pin'] ? '' : sl_pill('Unlinked', 'pending'), '', true) ?><?php endforeach; ?>
</section>
<?php elseif ($v === 'shifts'): ?>
<section class="mx-card mx-list">
<?php foreach ($d['shifts'] as $sh): ?><?= sl_mxRow('clock', (string) $sh['name'], substr((string) $sh['start_time'], 0, 5) . '–' . substr((string) $sh['end_time'], 0, 5) . ' · grace ' . (int) ($sh['grace_late_min'] ?? 0) . ' min') ?><?php endforeach; ?>
<?php if (!$d['shifts']): ?><?= sl_mxEmpty('clock', 'No shift defined yet') ?><?php endif; ?>
</section>
<?php else: ?>
<section class="mx-card mx-kv">
<div><span><i class="ic ic-sm i-pin" aria-hidden="true"></i>Phone check-in</span><b><?= att_setting('app_checkin', '1') === '1' ? 'On' : 'Off' ?></b></div>
<div><span><i class="ic ic-sm i-expand" aria-hidden="true"></i>Check-in radius</span><b><?= (int) att_setting('radius_m', '20') ?> m</b></div>
<div><span><i class="ic ic-sm i-activity" aria-hidden="true"></i>GPS accuracy needed</span><b><?= (int) att_setting('max_accuracy_m', '50') ?> m</b></div>
<div><span><i class="ic ic-sm i-refresh" aria-hidden="true"></i>Daily consolidation</span><b>nightly</b></div>
</section>
<?php if (!empty($d['audit'])): ?><?= sl_mxSec('Recent changes') ?><section class="mx-card mx-list"><?php foreach (array_slice($d['audit'], 0, 10) as $a): ?><?= sl_mxRow('activity', str_replace('_', ' ', ucfirst((string) $a['action'])), ($a['who'] ?: 'System') . ' · ' . sl_ago($a['created_at'])) ?><?php endforeach; ?></section><?php endif; ?>
<?php endif; ?>
</main>
<?php endif; ?>
