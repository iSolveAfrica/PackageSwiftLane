<?php
/**
 * T-Attendance (attendance.php): today as one table with arrivals, clocks and set-up beside it; the day log, reports and punches as
 * tables; ?view=me is your own check-in. $d and the rules are the page's; check-in posts through dataJs/sl/attendance.js.
 */
require_once __DIR__ . '/_mg.php';
require_once CDP_ROOT . '/views/sl/phone/_charts.php';
array_push($slPhone['scripts'], 'dataJs/sl/attendance.js', 'dataJs/sl/phone/charts.js', 'dataJs/sl/tablet/manage.js');
$v = (string) ($d['view'] ?? 'me');
$tm = fn($x, string $no = 'None') => $x ? date('H:i', strtotime($x)) : $no;
$pill = function (?array $r): string { // the state in a word: late says how much
    if ((int) ($r['is_late'] ?? 0)) return '<span class="sl-pill pending">Late ' . h(att_fmtMin((int) $r['late_min'])) . '</span>';
    [$l, $c] = att_statusLabel((string) ($r['status'] ?? 'pending'));
    return '<span class="sl-pill ' . h($c) . '">' . h($l === 'Absent' ? 'Not in' : $l) . '</span>';
};
$who = fn(string $n, string $s = '') => '<div class="who"><span class="av" aria-hidden="true">' . h(sl_initials($n)) . '</span><span class="tx"><b>' . h($n) . '</b>' . ($s !== '' ? '<small>' . h($s) . '</small>' : '') . '</span></div>';
$page = fn(int $id) => sl_route('StaffProfile') . '?user=' . $id . '&tab=time';
$tabs = array_intersect_key(['today' => 'Today', 'daily' => 'Days', 'reports' => 'People', 'punches' => 'Punches', 'me' => 'Mine'], $d['sections']);
$seg = count($tabs) > 1 ? mg_seg(array_map(fn($k) => [$tabs[$k], 'attendance.php?view=' . $k, $k === $v], array_keys($tabs)), 'Attendance') : '';
$setup = array_intersect_key(['devices' => ['layers', 'Clocks'], 'mapping' => ['link', 'Who has which clock number'], 'shifts' => ['clock', 'Working hours and rules'], 'settings' => ['cog', 'Check-in settings']], $d['sections']);
$more = mg_more(array_merge(array_map(fn($k) => ['icon' => $setup[$k][0], 'label' => $setup[$k][1], 'href' => 'attendance.php?view=' . $k], array_keys($setup)), [['icon' => 'user', 'label' => 'My staff page', 'href' => sl_route('StaffProfile')], $d['canView'] ? ['icon' => 'users', 'label' => 'HR', 'href' => 'hrm.php?view=dashboard'] : null]));
echo mg_css() . sl_phoneChartCss();
if (empty($d['ready'])): echo sl_tabletTop('Attendance', '', $seg); ?><main class="tc"><?= mg_none('alert', 'Attendance is not ready', 'An administrator needs to run the database upgrade for it.') ?></main><?php return; endif;
$csv = cdp_canExportData() ? fn(string $u) => '<a class="tbtn" href="' . h($u) . '"><i class="ic i-download" aria-hidden="true"></i>Export</a>' : fn() => '';

/* ---- today ---- */
if ($v === 'today'):
    $isToday = $d['date'] === date('Y-m-d');
    $tags = function (array $s): array { $y = $s['day'] ?? ['status' => 'pending']; $t = [$y['status']]; if ((int) ($y['is_late'] ?? 0)) $t[] = 'late'; if (in_array($y['status'], ['present', 'working', 'out', 'half_day', 'incomplete', 'extra'], true)) $t[] = 'in'; return $t; };
    $n = ['all' => count($d['staff'])];
    foreach ($d['staff'] as $s) foreach ($tags($s) as $t) $n[$t] = ($n[$t] ?? 0) + 1;
    $show = (string) ($_GET['show'] ?? 'all');
    $chips = [];
    foreach (['all' => 'All', 'in' => 'In', 'late' => 'Late', 'absent' => 'Not in', 'leave' => 'Away', 'incomplete' => 'No check-out'] as $k => $l) if ($k === 'all' || $k === $show || !empty($n[$k])) $chips[] = [$l, sl_url(['show' => $k === 'all' ? null : $k]), $k === $show, $n[$k] ?? 0];
    $rows = array_values(array_filter($d['staff'], fn($s) => $show === 'all' || in_array($show, $tags($s), true)));
    $rank = fn($s) => (int) ($s['day']['is_late'] ?? 0) ? 1 : (['absent' => 0, 'incomplete' => 2, 'working' => 3, 'present' => 4, 'extra' => 4, 'half_day' => 4, 'out' => 5, 'leave' => 6, 'off' => 7][$s['day']['status'] ?? ''] ?? 8);
    usort($rows, fn($a, $b) => $rank($a) <=> $rank($b) ?: strcmp((string) $a['name'], (string) $b['name']));
    $first = array_filter(array_map(fn($s) => $s['day']['first_in'] ?? null, $d['staff']));
    $avg = $first ? date('H:i', (int) (array_sum(array_map(fn($t) => strtotime(date('Y-m-d') . ' ' . date('H:i:s', strtotime($t))), $first)) / count($first))) : '';
    $due = max(0, $n['all'] - ($n['off'] ?? 0) - ($n['leave'] ?? 0));
    $mine = null;
    foreach ($d['staff'] as $s) if ((int) $s['id'] === (int) $d['uid']) $mine = $s['day'];
    $hrs = array_map('intval', array_keys($d['hourly']));
    $hrs = $hrs ? range(max(0, min(6, min($hrs))), min(23, max(12, max($hrs)))) : [];
    $on = fn($x) => $x['last_seen'] && strtotime($x['last_seen']) > time() - 300;
    $new = $d['canManage'] ? att_rows('SELECT * FROM cdb_att_unknown_devices ORDER BY last_seen DESC LIMIT 3') : [];
    $clocks = implode('', array_map(fn($x) => mg_row('layers', (string) $x['name'], $x['last_seen'] ? ($on($x) ? 'Last punch ' : 'Last online ') . sl_ago($x['last_seen']) : 'Never connected', ['tone' => 'plain', 'href' => $d['canManage'] ? 'attendance.php?view=devices' : '', 'pill' => $on($x) ? ['Online', 'delivered'] : ['Offline', 'overdue']]), $d['devices']))
        . implode('', array_map(fn($x) => mg_row('plus', 'New clock ' . $x['serial'], 'Waiting to be registered', ['tone' => 'plain', 'href' => 'attendance.php?view=devices', 'pill' => ['New', 'pending']]), $new));
?>
<?= mg_top('Attendance', implode(' · ', array_filter([sl_num($n['in'] ?? 0) . ' of ' . sl_num($due) . ' checked in', $avg !== '' ? 'usual arrival ' . $avg : '', $isToday ? '' : sl_date($d['date'], 'l j F')])), $seg . $more . $csv('attendance.php?view=daily&from=' . $d['date'] . '&to=' . $d['date'] . '&export=csv')) ?>
<main class="tc fit"><div class="mg-main">
<section class="pn clip mg-sp" aria-label="Staff today" data-tb-part="list"><div class="mg-top"><?= mg_chips($chips, 'State') ?><form method="get" action="attendance.php" data-tb-swap><input type="hidden" name="view" value="today"><input type="date" name="date" value="<?= h($d['date']) ?>" max="<?= date('Y-m-d') ?>" aria-label="Day" class="mg-date"></form></div>
<div class="mg-body mg-tb" data-tb-scroll="rows"><?php if ($rows): ?><table class="tbl"><thead><tr><th>Person</th><th class="n">In</th><th class="n">Out</th><th class="n">Worked</th><th>State</th></tr></thead><tbody>
<?php foreach ($rows as $s): $y = $s['day'] ?? []; $still = $isToday && ($y['status'] ?? '') === 'working' && !empty($y['first_in']); $mins = $still ? max(0, intdiv(time() - strtotime($y['first_in']), 60)) : (int) ($y['worked_min'] ?? 0); ?>
<tr data-href="<?= h($page((int) $s['id'])) ?>"><td><a href="<?= h($page((int) $s['id'])) ?>"><?= $who((string) $s['name'], (string) ($s['role'] ?: 'Staff')) ?></a></td><td class="n"><?= $tm($y['first_in'] ?? null) ?></td><td class="n"><?= $still ? '<span class="mut">Still in</span>' : $tm($y['last_out'] ?? null) ?></td><td class="n"><?= empty($y['first_in']) ? 'None' : h(att_fmtMin($mins)) ?></td><td><?= $pill($s['day'] ?? null) ?></td></tr>
<?php endforeach; ?></tbody></table><?php else: echo mg_none('users', 'Nobody in this group', '', '<a class="tbtn" href="attendance.php?view=today">Show all</a>'); endif; ?></div></section>
<div class="mg-col">
<section class="pn pad"><div class="ph"><h2>My check-in</h2><?= $mine ? $pill($mine) : '' ?></div><?= mg_kv([['In', $tm($mine['first_in'] ?? null)], ['Out', $tm($mine['last_out'] ?? null, !empty($mine['first_in']) ? 'Still in' : 'None')]]) ?><a class="tbtn pri wide" href="attendance.php?view=me"><i class="ic i-clock" aria-hidden="true"></i><?= empty($mine['first_in']) ? 'Check in' : (empty($mine['last_out']) ? 'Check out' : 'See my days') ?></a></section>
<?php if ($hrs): ?><section class="pn pad"><div class="ph"><h2>Arrivals by hour</h2></div><?= sl_phoneSquareRow('Arrivals', array_map(fn($x) => (int) ($d['hourly'][$x] ?? 0), $hrs), array_map(fn($x) => sprintf('%02d', $x), $hrs), ['xl' => array_map(fn($x) => sprintf('%02d:00', $x), $hrs), 'last' => false, 'note' => 'Today', 'c' => 1]) ?></section><?php endif; ?>
<?php if ($d['canManage'] || $d['devices']): ?><?= mg_card('Clocks', $clocks ?: mg_none('layers', 'No clock yet', 'Staff check in with their phone.')) ?><?php endif; ?>
<?php if ($setup): ?><?= mg_card('Set-up', implode('', array_map(fn($k) => mg_row($setup[$k][0], $setup[$k][1], '', ['tone' => 'plain', 'href' => 'attendance.php?view=' . $k]), array_diff(array_keys($setup), ['devices'])))) ?><?php endif; ?>
</div></div></main>
<?php
/* ---- your own check-in ---- */
elseif ($v === 'me'):
    $t = null;
    foreach ($d['history'] as $r) if ($r['work_date'] === date('Y-m-d')) $t = $r;
    $isIn = $t && $t['first_in'] && !$t['last_out'];
    $radius = (int) att_setting('radius_m', '20');
    $names = implode(', ', array_column((array) $d['myOffices'], 'name'));
    $mins = $isIn ? max(0, intdiv(time() - strtotime($t['first_in']), 60)) : (int) ($t['worked_min'] ?? 0);
    $lp = $d['todayPunches'] ? end($d['todayPunches']) : null;
    $dist = $lp && $lp['distance_m'] !== null ? (int) $lp['distance_m'] : null;
    $past = array_values(array_filter($d['history'], fn($r) => $r['work_date'] !== date('Y-m-d')));
?>
<?= sl_tabletTop('My check-in', $names, $seg . $more) ?>
<main class="tc"><?php if ($d['flash']): ?><div class="note ok" role="status"><i class="ic i-check" aria-hidden="true"></i><span><?= h($d['flash']) ?></span></div><?php endif; ?><div class="g">
<section class="hero s6 mg-clock"><div class="mg-now"><b data-att-clock><?= date('H:i') ?></b><small><?= h(sl_date(date('Y-m-d'), 'l j F')) ?></small></div><p data-att-status><?= $t ? h(str_replace('Absent', 'Not in', att_statusLabel((string) $t['status'])[0])) : 'Not checked in' ?></p>
<?php if (att_setting('app_checkin', '1') !== '1'): ?><p>Use the clock at the office. Check-in with a phone or tablet is switched off.</p>
<?php elseif (!$d['myOffices']): ?><p>You have no office with a place on the map yet. Ask HR to set it.</p>
<?php else: ?><div data-att-checkin data-ep="ajax/sl/attendance_ajax.php" data-csrf="<?= h(cdp_csrf_token()) ?>"><button type="button" class="tbtn gold wide" data-dir="in"<?= $isIn ? ' hidden' : '' ?>><i class="ic i-pin" aria-hidden="true"></i>Check in</button><button type="button" class="tbtn gold wide" data-dir="out"<?= $isIn ? '' : ' hidden' ?>><i class="ic i-logout" aria-hidden="true"></i>Check out</button></div>
<small data-att-geo>Within <?= $radius ?> m of <?= h($names) ?></small><?php endif; ?>
<div class="mg-3"><div><small>First in</small><b data-att-in><?= $tm($t['first_in'] ?? null) ?></b></div><div><small>Last out</small><b data-att-out><?= $tm($t['last_out'] ?? null) ?></b></div><div><small><?= $isIn ? 'So far' : 'Worked' ?></small><b data-att-worked><?= h(att_fmtMin($mins)) ?></b></div></div></section>
<?php $pr = implode('', array_map(fn($p) => mg_row(['device' => 'layers', 'app' => 'pin'][$p['source']] ?? 'edit', ['device' => $p['device'] ?: 'Office clock', 'app' => $p['office'] ?: 'Office', 'manual' => 'Correction'][$p['source']] ?? ucfirst((string) $p['source']), $p['distance_m'] !== null ? (int) $p['distance_m'] . ' m from the office' : (string) ($p['note'] ?? ''), ['tone' => 'plain', 'right' => '<span class="rt"><b>' . $tm($p['punched_at']) . '</b></span>']), $d['todayPunches']));
echo mg_card('Today', $pr ?: mg_none('clock', 'No punches yet today'), 's6', [], $dist !== null ? '<span class="sl-pill ' . ($dist <= $radius ? 'delivered">Inside the ' : 'overdue">Outside the ') . $radius . ' m circle</span>' : '') ?>
<section class="pn clip s12"><div class="ph in"><h2>My last 14 days</h2><?= $d['canView'] ? '<a class="lk" href="attendance.php?view=daily&staff=' . (int) $d['uid'] . '">All</a>' : '' ?></div>
<?php if ($past): ?><table class="tbl"><thead><tr><th>Day</th><th class="n">In</th><th class="n">Out</th><th class="n">Worked</th><th>State</th></tr></thead><tbody><?php foreach ($past as $r): ?><tr><td><?= h(sl_date($r['work_date'], 'l j M')) ?></td><td class="n"><?= $tm($r['first_in']) ?></td><td class="n"><?= $tm($r['last_out']) ?></td><td class="n"><?= $r['first_in'] ? h(att_fmtMin((int) $r['worked_min'])) : 'None' ?></td><td><?= $pill($r) ?></td></tr><?php endforeach; ?></tbody></table>
<?php else: echo mg_none('calendar', 'No days yet'); endif; ?></section></div></main>
<?php
/* ---- days, people, punches ---- */
elseif (in_array($v, ['daily', 'reports', 'punches'], true)):
    $sum = $v === 'reports' ? att_summarise($d['rows']) : [];
    $cnt = $v === 'reports' ? count($sum) : count($d['rows']);
    $sel = fn(string $name, string $label, array $o, string $now) => '<select name="' . $name . '" aria-label="' . h($label) . '">' . implode('', array_map(fn($k) => '<option value="' . h((string) $k) . '"' . ((string) $k === $now ? ' selected' : '') . '>' . h($o[$k]) . '</option>', array_keys($o))) . '</select>';
    $people = ['' => 'Everyone'];
    foreach ($d['staffList'] as $s) $people[(int) $s['id']] = $s['name'];
?>
<?= mg_top('Attendance', sl_date($d['from'], 'j M') . ' to ' . sl_date($d['to'], 'j M Y'), $seg . $more . ($v !== 'punches' ? $csv(sl_url(['export' => 'csv'])) : '')) ?>
<main class="tc fit"><section class="pn clip mg-sp" style="flex:1" aria-label="<?= h($tabs[$v]) ?>">
<form method="get" action="attendance.php" class="mg-filt fld" data-tb-swap><input type="hidden" name="view" value="<?= h($v) ?>"><input type="date" name="from" aria-label="From" value="<?= h($d['from']) ?>"><input type="date" name="to" aria-label="To" value="<?= h($d['to']) ?>"><?= $sel('staff', 'Person', $people, (string) ($d['staffFilter'] ?: '')) ?>
<?= $v === 'punches' ? $sel('source', 'Made with', ['' => 'All punches', 'device' => 'Office clock', 'app' => 'Phone', 'manual' => 'Correction'], (string) ($d['source'] ?? '')) : $sel('status', 'State', ['' => 'All states', 'present' => 'Present', 'late' => 'Late', 'early' => 'Left early', 'half_day' => 'Half day', 'absent' => 'Not in', 'incomplete' => 'No check-out', 'leave' => 'On leave', 'off' => 'Day off', 'extra' => 'Worked on a day off'], $d['statusFilter']) ?></form>
<div class="mg-body mg-tb" data-tb-part="rows"><?php if ($v === 'punches' && !empty($d['unmapped'])): ?><div class="note"><i class="ic i-help" aria-hidden="true"></i><span><?= count($d['unmapped']) ?> clock number<?= count($d['unmapped']) === 1 ? ' belongs' : 's belong' ?> to nobody yet: <?= h(implode(', ', array_slice(array_column($d['unmapped'], 'pin'), 0, 8))) ?></span><?php if ($d['canManage']): ?><a class="tbtn" href="attendance.php?view=mapping">Look</a><?php endif; ?></div><?php endif; ?>
<?php if (!$cnt): echo mg_none('calendar', 'Nothing in these days');
elseif ($v === 'reports'): ?><table class="tbl"><thead><tr><th>Person</th><th class="n">Present</th><th class="n">Late</th><th class="n">Not in</th><th class="n">Away</th><th class="n">Hours</th><th>Attendance</th></tr></thead><tbody><?php foreach ($sum as $r): $u = 'attendance.php?' . http_build_query(['view' => 'daily', 'staff' => $r['user_id'], 'from' => $d['from'], 'to' => $d['to']]); ?><tr data-href="<?= h($u) ?>"><td><a href="<?= h($u) ?>"><?= $who((string) $r['name']) ?></a></td><td class="n"><?= (int) $r['present'] ?></td><td class="n"><?= (int) $r['late'] ?></td><td class="n"><?= (int) $r['absent'] ?></td><td class="n"><?= (int) $r['leave'] ?></td><td class="n"><?= h((string) round($r['worked'] / 60, 1)) ?></td><td><b class="mg-pc"><?= h((string) $r['rate']) ?>%</b></td></tr><?php endforeach; ?></tbody></table>
<?php elseif ($v === 'daily'): ?><table class="tbl"><thead><tr><th>Person</th><th>Day</th><th class="n">In</th><th class="n">Out</th><th class="n">Worked</th><th>State</th></tr></thead><tbody><?php foreach (array_slice($d['rows'], 0, 150) as $r): ?><tr data-href="<?= h($page((int) $r['user_id'])) ?>"><td><a href="<?= h($page((int) $r['user_id'])) ?>"><?= $who((string) $r['name']) ?></a></td><td><?= h(sl_date($r['work_date'], 'D j M')) ?></td><td class="n"><?= $tm($r['first_in']) ?></td><td class="n"><?= $tm($r['last_out']) ?></td><td class="n"><?= $r['first_in'] ? h(att_fmtMin((int) $r['worked_min'])) : 'None' ?></td><td><?= $pill($r) ?></td></tr><?php endforeach; ?></tbody></table>
<?php else: ?><table class="tbl"><thead><tr><th>Person</th><th>Day</th><th class="n">Time</th><th>Made with</th></tr></thead><tbody><?php foreach (array_slice($d['rows'], 0, 150) as $p): ?><tr><td><?= $who((string) (trim((string) $p['name']) ?: 'Clock number ' . $p['pin'])) ?></td><td><?= h(sl_date($p['punched_at'], 'D j M')) ?></td><td class="n"><?= $tm($p['punched_at']) ?></td><td><?= h($p['source'] === 'device' ? ($p['device'] ?: 'Office clock') : ($p['source'] === 'app' ? 'Phone' . ($p['office'] ? ', ' . $p['office'] : '') . ($p['distance_m'] !== null ? ', ' . (int) $p['distance_m'] . ' m away' : '') : 'Correction')) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>
<?php if ($v !== 'reports' && $cnt > 150): ?><p class="mg-end">The newest 150 of <?= sl_num($cnt) ?>. Choose fewer days to see the rest.</p><?php endif; ?></div></section></main>
<?php
/* ---- set-up, to look at; it is changed on a computer, as on the phone ---- */
else:
    $body = '';
    if ($v === 'devices') { foreach ($d['devices'] as $x) { $ok = $x['last_seen'] && strtotime($x['last_seen']) > time() - 300; $body .= mg_row('layers', (string) $x['name'], $x['serial'] . ' · ' . ($x['branch'] ?: 'no branch') . ' · ' . sl_num($x['punches']) . ' punches · ' . sl_num($x['users']) . ' people', ['tone' => 'plain', 'pill' => $ok ? ['Online', 'delivered'] : ((int) $x['active'] ? ['Offline', 'overdue'] : ['Switched off', 'plain'])]); }
        foreach ($d['unknown'] as $x) $body .= mg_row('plus', 'New clock ' . $x['serial'], 'Seen ' . sl_ago($x['last_seen']) . ', waiting to be registered', ['tone' => 'plain', 'pill' => ['New', 'pending']]);
        $body = $body ?: mg_none('layers', 'No clock yet', 'Staff check in with their phone.'); }
    elseif ($v === 'mapping') foreach ($d['staffList'] as $s) $body .= mg_row('', (string) $s['name'], $s['pin'] ? 'Clock number ' . $s['pin'] . (isset($d['lastPunch'][$s['id']]) ? ' · used ' . sl_ago($d['lastPunch'][$s['id']]) : '') : 'No clock number', ['ini' => sl_initials((string) $s['name']), 'pill' => $s['pin'] ? ['Linked', 'delivered'] : ['Not linked', 'plain']]);
    elseif ($v === 'shifts') { foreach ($d['shifts'] as $x) $body .= mg_row('clock', (string) $x['name'], substr((string) $x['start_time'], 0, 5) . ' to ' . substr((string) $x['end_time'], 0, 5) . ' · late after ' . (int) ($x['grace_late_min'] ?? 0) . ' minutes', ['tone' => 'plain', 'pill' => (int) ($x['is_default'] ?? 0) ? ['Used for everybody', 'plain'] : null]); $body = $body ?: mg_none('clock', 'No working hours yet'); }
    else { $body = '<div class="mg-in">' . mg_kv([['Check in with a phone', att_setting('app_checkin', '1') === '1' ? 'On' : 'Off'], ['How close to the office', (int) att_setting('radius_m', '20') . ' m'], ['Location must be right within', (int) att_setting('max_accuracy_m', '50') . ' m'], ['Days are added up', 'Every night']]) . '</div>';
        foreach (array_slice((array) ($d['audit'] ?? []), 0, 12) as $a) $body .= mg_row('activity', ucfirst(str_replace('_', ' ', (string) $a['action'])), $a['who'] ?: 'System', ['tone' => 'plain', 'right' => '<span class="rt">' . h(sl_ago($a['created_at'])) . '</span>']); }
?>
<?= sl_tabletTop($setup[$v][1] ?? 'Attendance', 'Changed on a computer', $more, 'attendance.php') ?>
<main class="tc"><article class="pn clip"><div class="mg-rows<?= $v === 'mapping' ? ' mg-two' : '' ?>" style="padding-top:8px"><?= $body ?></div></article></main>
<?php endif; ?>
