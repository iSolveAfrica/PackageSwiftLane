<?php
/** Attendance (attendance.php). Data from the controller; charts from helpers/accounting_charts.php (acc_kpi, acc_svgDonut). */
if (!isset($d)) { $d = []; }
require_once CDP_ROOT . '/helpers/accounting_charts.php';
$v = $d['view'];
$csrf = '<input type="hidden" name="_csrf_token" value="' . h(cdp_csrf_token()) . '">';
$icons = ['today' => 'grid', 'daily' => 'calendar', 'reports' => 'chart', 'punches' => 'clock', 'me' => 'pin', 'devices' => 'layers', 'mapping' => 'link', 'shifts' => 'clock', 'settings' => 'cog'];
$ledes = ['today' => 'Who is in, who is late and who is missing, live.', 'daily' => 'One line per person per day: first check-in, last check-out and the verdict.',
    'reports' => 'Attendance rate, lateness, early exits and hours over any period.', 'punches' => 'Every raw punch from devices, phones and corrections.',
    'me' => 'Check in and out with your phone when you are at the office.', 'devices' => 'ZKTeco devices in ADMS push mode, their status and commands.',
    'mapping' => 'Link each device user PIN to a staff profile.', 'shifts' => 'Working hours, grace periods and the half-day rule.', 'settings' => 'Phone check-in radius and accuracy.'];
$groups = ['Monitor' => ['today', 'daily', 'reports', 'punches'], 'Me' => ['me'], 'Set-up' => ['devices', 'mapping', 'shifts', 'settings']];
$pill = function (string $st) { [$l, $c] = att_statusLabel($st); return sl_pill($l, $c); };
$tm = fn($dt) => $dt ? date('H:i', strtotime($dt)) : '—';
$av = function ($name, $url, $size = 32) {
    $ini = sl_initials((string) $name ?: '?');
    return '<span class="att-av" style="width:' . $size . 'px;height:' . $size . 'px' . ($url ? ';background-image:url(\'' . h($url) . '\')' : '') . '">' . ($url ? '' : h($ini)) . '</span>';
};
$q = function (array $p) use ($d, $v) { return 'attendance.php?' . http_build_query(array_filter(['view' => $v, 'from' => $d['from'] ?? null, 'to' => $d['to'] ?? null, 'staff' => $d['staffFilter'] ?? null, 'status' => $d['statusFilter'] ?? null] + $p, fn($x) => $x !== null && $x !== '' && $x !== 0)); };
/** Columns (count values), shared tooltips. */
$bars = function (array $labels, array $series, string $title, int $h = 200) {
    $n = count($labels); $all = [];
    foreach ($series as $s) foreach ($s[1] as $x) $all[] = $x;
    if (!$n || !array_filter($all)) return acc_noData('Nothing recorded for this period yet.');
    $W = 640; $L = 34; $R = 8; $T = 10; $B = 26; $ih = $h - $T - $B; $iw = $W - $L - $R;
    $stack = [];
    for ($i = 0; $i < $n; $i++) { $t = 0; foreach ($series as $s) $t += (int) ($s[1][$i] ?? 0); $stack[] = $t; }
    $max = max(1, max($stack)); $max = $max <= 5 ? 5 : (int) ceil($max / 5) * 5;
    $o = '';
    for ($k = 0; $k <= 4; $k++) { $y = round($T + $ih - $ih * $k / 4, 1); $o .= '<line class="acx-grid" x1="' . $L . '" x2="' . ($W - $R) . '" y1="' . $y . '" y2="' . $y . '"/><text class="acx-ax" x="' . ($L - 6) . '" y="' . ($y + 4) . '" text-anchor="end">' . round($max * $k / 4) . '</text>'; }
    $step = $iw / $n; $bw = max(3, min(28, $step * .62)); $every = max(1, (int) ceil($n / 14));
    for ($i = 0; $i < $n; $i++) {
        $acc = 0; $cx = $L + $step * ($i + .5);
        foreach ($series as $j => $s) {
            $val = (int) ($s[1][$i] ?? 0); if (!$val) continue;
            $y0 = $T + $ih - $ih * ($acc + $val) / $max; $hh = $ih * $val / $max; $acc += $val;
            $o .= '<rect x="' . round($cx - $bw / 2, 1) . '" y="' . round($y0, 1) . '" width="' . round($bw, 1) . '" height="' . round($hh, 1) . '" rx="3" fill="' . $s[2] . '"/>';
        }
        if ($i % $every === 0 || $i === $n - 1) $o .= '<text class="acx-ax" x="' . round($cx, 1) . '" y="' . ($h - 8) . '" text-anchor="middle">' . h($labels[$i]) . '</text>';
    }
    $attrs = sl_chartAttrs(array_map(fn($s) => ['name' => $s[0], 'values' => array_map('intval', $s[1]), 'unit' => ''], $series), array_map('strval', $labels), $title, $L + $step / 2, $W - $R - $step / 2);
    return '<svg class="acx-svg" viewBox="0 0 ' . $W . ' ' . $h . '" role="img" aria-label="' . h($title) . '" ' . $attrs . '>' . $o . '</svg>' . acc_legend(array_map(fn($s) => [$s[0], $s[2], 'box'], $series));
};
?>
<div class="att-shell">
<aside class="att-side" aria-label="Attendance">
  <a class="att-brand" href="attendance.php"><span class="att-brand-ic"><i class="ic i-clock" aria-hidden="true"></i></span><span class="col"><b>Attendance</b><small>Devices · phone check-in · reports</small></span></a>
  <nav class="att-nav">
  <?php foreach ($groups as $g => $keys): $keys = array_values(array_filter($keys, fn($k) => isset($d['sections'][$k]))); if (!$keys) continue; ?>
    <div class="att-nav-g"><span><?= h($g) ?></span>
    <?php foreach ($keys as $k): ?><a href="attendance.php?view=<?= h($k) ?>" class="<?= $k === $v ? 'on' : '' ?>"<?= $k === $v ? ' aria-current="page"' : '' ?>><span class="att-si"><i class="ic ic-sm i-<?= h($icons[$k]) ?>" aria-hidden="true"></i></span><?= h($d['sections'][$k]) ?></a><?php endforeach; ?>
    </div>
  <?php endforeach; ?>
  </nav>
  <a class="att-back" href="hrm.php"><i class="ic ic-sm i-users" aria-hidden="true"></i>HR &amp; Payroll</a>
</aside>
<div class="att-main">
  <header class="att-hero">
    <span class="att-hero-ic"><i class="ic i-<?= h($icons[$v]) ?>" aria-hidden="true"></i></span>
    <div class="grow" style="min-width:0"><nav class="att-crumbs"><a href="hrm.php">HR &amp; Payroll</a> › <a href="attendance.php">Attendance</a> › <span><?= h($d['sections'][$v]) ?></span></nav><h1><?= h($d['sections'][$v]) ?></h1><p><?= h($ledes[$v]) ?></p></div>
    <?php if ($v === 'today'): ?><form method="get" class="att-inline"><input type="hidden" name="view" value="today"><input class="sl-in" type="date" name="date" value="<?= h($d['date']) ?>" max="<?= date('Y-m-d') ?>" onchange="this.form.submit()" aria-label="Date"><span class="att-live" data-att-live><i></i>Live</span></form><?php endif; ?>
  </header>
  <?php if ($d['flash']): ?><div class="acx-alert ok" role="status"><i class="ic i-check" aria-hidden="true"></i><span><?= h($d['flash']) ?></span></div><?php endif; ?>
  <?php if ($d['error']): ?><div class="acx-alert bad" role="alert"><i class="ic i-alert" aria-hidden="true"></i><span><?= h($d['error']) ?></span></div><?php endif; ?>
  <?php if (!$d['ready']): ?><div class="acx-alert bad"><i class="ic i-alert" aria-hidden="true"></i><span>The attendance tables could not be created. Run migrations/2026_12_03_attendance.sql (the database user needs the CREATE privilege).</span></div><?php else: ?>

  <?php if (in_array($v, ['daily', 'reports', 'punches'], true)): ?>
  <form method="get" class="att-filters">
    <input type="hidden" name="view" value="<?= h($v) ?>">
    <label><span>From</span><input class="sl-in" type="date" name="from" value="<?= h($d['from']) ?>"></label>
    <label><span>To</span><input class="sl-in" type="date" name="to" value="<?= h($d['to']) ?>"></label>
    <label><span>Staff</span><select class="sl-in" name="staff"><option value="">Everyone</option><?php foreach ($d['staffList'] as $s): ?><option value="<?= (int) $s['id'] ?>"<?= (int) $s['id'] === $d['staffFilter'] ? ' selected' : '' ?>><?= h($s['name']) ?></option><?php endforeach; ?></select></label>
    <?php if ($v === 'punches'): ?>
    <label><span>Source</span><select class="sl-in" name="source"><option value="">All sources</option><?php foreach (['device' => 'Device', 'app' => 'Phone', 'manual' => 'Correction'] as $k => $l): ?><option value="<?= $k ?>"<?= $d['source'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label>
    <?php else: ?>
    <label><span>Status</span><select class="sl-in" name="status"><option value="">All</option><?php foreach (['present' => 'Present', 'late' => 'Late', 'early' => 'Early exit', 'half_day' => 'Half day', 'absent' => 'Absent', 'incomplete' => 'No check-out', 'leave' => 'On leave', 'off' => 'Day off', 'extra' => 'Worked day off'] as $k => $l): ?><option value="<?= $k ?>"<?= $d['statusFilter'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label>
    <?php endif; ?>
    <button class="sl-btn ghost" type="submit"><i class="ic ic-sm i-filter" aria-hidden="true"></i>Apply</button>
    <?php if ($v !== 'punches'): ?><a class="sl-btn ghost" href="<?= h($q(['export' => 'csv'])) ?>"><i class="ic ic-sm i-download" aria-hidden="true"></i>Export CSV</a><?php endif; ?>
  </form>
  <?php endif; ?>

<?php /* =========================================================== TODAY */ if ($v === 'today'):
    $st = array_count_values(array_map(fn($s) => $s['day']['status'] ?? 'pending', $d['staff']));
    $late = count(array_filter($d['staff'], fn($s) => (int) ($s['day']['is_late'] ?? 0)));
    $in = ($st['present'] ?? 0) + ($st['working'] ?? 0) + ($st['out'] ?? 0) + ($st['half_day'] ?? 0) + ($st['incomplete'] ?? 0) + ($st['extra'] ?? 0);
    $total = count($d['staff']); $due = $total - ($st['off'] ?? 0) - ($st['leave'] ?? 0);
    $unmapped = count(array_filter($d['staff'], fn($s) => !$s['pin']));
    $firsts = array_filter(array_map(fn($s) => $s['day']['first_in'] ?? null, $d['staff']));
    $avgIn = $firsts ? date('H:i', (int) (array_sum(array_map(fn($t) => strtotime(date('Y-m-d') . ' ' . date('H:i:s', strtotime($t))), $firsts)) / count($firsts))) : '—';
?>
  <div class="acx-kpis" style="--n:6">
    <?= acc_kpi('users', 'blue', 'Checked in', $in . ' / ' . $due, $due ? round(100 * $in / $due) . '% of staff due today' : 'no one due today') ?>
    <?= acc_kpi('clock', 'green', 'At work now', (string) ($st['working'] ?? 0), 'checked in, not yet out') ?>
    <?= acc_kpi('alert', $late ? 'orange' : 'green', 'Late', (string) $late, 'after the grace period', null, true, [], 'attendance.php?view=daily&status=late&from=' . $d['date'] . '&to=' . $d['date']) ?>
    <?= acc_kpi('x', ($st['absent'] ?? 0) ? 'pink' : 'green', 'Absent', (string) ($st['absent'] ?? 0), 'no check-in on a workday') ?>
    <?= acc_kpi('calendar', 'violet', 'On leave', (string) ($st['leave'] ?? 0), 'approved leave') ?>
    <?= acc_kpi('activity', 'amber', 'Average arrival', $avgIn, count($firsts) . ' check-ins') ?>
  </div>
  <div class="acx-charts">
    <section class="acx-card"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-activity" aria-hidden="true"></i></span><div><h2>Today at a glance</h2><p><?= h(sl_date($d['date'], 'l j M Y')) ?></p></div></header>
      <?= acc_svgDonut([['Present', (int) ($st['present'] ?? 0) + (int) ($st['extra'] ?? 0), 'var(--ch-1)'], ['At work', (int) ($st['working'] ?? 0), 'var(--ch-2)'], ['Checked out', (int) ($st['out'] ?? 0), 'var(--ch-4)'], ['Half day', (int) ($st['half_day'] ?? 0), 'var(--ch-3)'], ['No check-out', (int) ($st['incomplete'] ?? 0), 'var(--ch-5)'], ['Absent', (int) ($st['absent'] ?? 0), 'var(--ch-6)'], ['On leave', (int) ($st['leave'] ?? 0), 'var(--ch-4)'], ['Not started', (int) ($st['pending'] ?? 0), 'var(--muted)']], 'staff', 'Today', true) ?>
    </section>
    <section class="acx-card wide"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-chart" aria-hidden="true"></i></span><div><h2>Arrivals by hour</h2><p>First check-in of each person</p></div></header>
      <?php $hrs = range(5, 20); echo $bars(array_map(fn($x) => sprintf('%02d:00', $x), $hrs), [['Arrivals', array_map(fn($x) => (int) ($d['hourly'][$x] ?? 0), $hrs), 'var(--ch-2)']], 'Arrivals by hour', 190); ?>
    </section>
  </div>
  <section class="acx-card full">
    <header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-users" aria-hidden="true"></i></span><div><h2>Workforce</h2><p><?= $total ?> active staff<?= $unmapped ? ' · ' . $unmapped . ' without a device PIN' : '' ?></p></div>
      <div class="sl-seg boxed att-chips" role="group" aria-label="Show"><?php foreach (['all' => 'All', 'in' => 'In', 'late' => 'Late', 'absent' => 'Absent', 'leave' => 'Leave', 'incomplete' => 'No check-out'] as $k => $l): ?><button type="button" class="<?= $k === 'all' ? 'on' : '' ?>" data-att-chip="<?= $k ?>"><?= $l ?></button><?php endforeach; ?></div></header>
    <div class="att-board">
    <?php foreach ($d['staff'] as $s): $dy = $s['day'] ?? ['status' => 'pending']; $tags = [$dy['status']]; if ((int) ($dy['is_late'] ?? 0)) $tags[] = 'late'; if (in_array($dy['status'], ['present', 'working', 'out', 'half_day', 'incomplete', 'extra'], true)) $tags[] = 'in'; $live = $dy['status'] === 'working' && !empty($dy['first_in']) && $d['date'] === date('Y-m-d'); ?>
      <div class="att-person st-<?= h($dy['status']) ?>" data-att-tags="<?= h(implode(' ', $tags)) ?>">
        <div class="att-person-h"><?= $av($s['name'], $s['avatar'], 38) ?><div class="col grow" style="min-width:0"><b><?= h($s['name']) ?></b><small><?= h($s['role'] ?: 'Staff') ?></small></div><?= $pill($dy['status']) ?></div>
        <div class="att-person-t"><span><small>In</small><b><?= h($tm($dy['first_in'] ?? null)) ?></b></span><span><small>Out</small><b><?= h($tm($dy['last_out'] ?? null)) ?></b></span><span><small><?= $live ? 'So far' : 'Worked' ?></small><b><?= h(att_fmtMin($live ? max(0, intdiv(time() - strtotime($dy['first_in']), 60)) : (int) ($dy['worked_min'] ?? 0))) ?></b></span></div>
        <?php if ((int) ($dy['is_late'] ?? 0) || (int) ($dy['is_early'] ?? 0) || !$s['pin']): ?><div class="att-tags"><?php if ((int) ($dy['is_late'] ?? 0)): ?><span class="att-tag warn">Late <?= h(att_fmtMin((int) $dy['late_min'])) ?></span><?php endif; ?><?php if ((int) ($dy['is_early'] ?? 0)): ?><span class="att-tag warn">Left <?= h(att_fmtMin((int) $dy['early_min'])) ?> early</span><?php endif; ?><?php if (!$s['pin']): ?><span class="att-tag">No device PIN</span><?php endif; ?></div><?php endif; ?>
      </div>
    <?php endforeach; ?>
    </div>
    <p class="mut sm" data-att-empty hidden>No one in this group.</p>
  </section>
  <div class="acx-charts">
    <section class="acx-card wide"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-clock" aria-hidden="true"></i></span><div><h2>Latest punches</h2><p>Devices, phones and corrections</p></div><a class="acx-more" href="attendance.php?view=punches">All punches <i class="ic ic-sm i-right" aria-hidden="true"></i></a></header>
      <div class="att-feed"><?php foreach ($d['recent'] as $p): ?><div><?= $av($p['name'] ?: 'PIN ' . $p['pin'], function_exists('ic_avatar') ? ic_avatar($p['avatar'] ?? '') : '', 30) ?><span class="grow"><b><?= h($p['name'] ?: 'Unmapped PIN ' . $p['pin']) ?></b><small><?= h($p['source'] === 'device' ? ($p['device'] ?: 'Device') : ($p['source'] === 'app' ? 'Phone check-in' . ($p['distance_m'] !== null ? ' · ' . $p['distance_m'] . ' m' : '') : 'Correction')) ?></small></span><span class="att-src s-<?= h($p['source']) ?>"><i class="ic ic-sm i-<?= $p['source'] === 'device' ? 'layers' : ($p['source'] === 'app' ? 'pin' : 'edit') ?>" aria-hidden="true"></i></span><b class="mono"><?= h($tm($p['punched_at'])) ?></b></div><?php endforeach; ?>
      <?php if (!$d['recent']): ?><?= acc_noData('No punches yet today.') ?><?php endif; ?></div>
    </section>
    <section class="acx-card"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-layers" aria-hidden="true"></i></span><div><h2>Devices</h2><p>Online if heard from in the last 5 minutes</p></div></header>
      <div class="att-feed"><?php foreach ($d['devices'] as $dv): $on = $dv['last_seen'] && strtotime($dv['last_seen']) > time() - 300; ?><div><span class="att-dot <?= $on ? 'on' : '' ?>"></span><span class="grow"><b><?= h($dv['name']) ?></b><small><?= h($dv['last_seen'] ? 'Seen ' . sl_ago($dv['last_seen']) : 'Never connected') ?></small></span><?= sl_pill($on ? 'Online' : 'Offline', $on ? 'delivered' : 'overdue') ?></div><?php endforeach; ?>
      <?php if (!$d['devices']): ?><?= acc_noData('No device registered. Staff can still check in by phone.') ?><?php endif; ?></div>
    </section>
  </div>

<?php /* =========================================================== DAILY */ elseif ($v === 'daily'): ?>
  <section class="acx-card full"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-calendar" aria-hidden="true"></i></span><div><h2>Daily attendance</h2><p><?= count($d['rows']) ?> records · <?= h(sl_date($d['from'], 'j M') . ' – ' . sl_date($d['to'], 'j M Y')) ?></p></div></header>
  <?php if (!$d['rows']): ?><?= acc_noData('No attendance records for this selection.') ?><?php else: ?>
  <div class="sl-tw"><table class="sl-table att-table"><thead><tr><th>Date</th><th>Staff</th><th>Shift</th><th>First in</th><th>Last out</th><th class="num">Worked</th><th class="num">Variance</th><th>Status</th><th>Source</th></tr></thead><tbody>
  <?php foreach ($d['rows'] as $r): ?><tr>
    <td class="nw"><?= h(sl_date($r['work_date'], 'D j M')) ?></td>
    <td><span class="att-who"><?= $av($r['name'], function_exists('ic_avatar') ? ic_avatar($r['avatar'] ?? '') : '', 28) ?><?= h($r['name']) ?></span></td>
    <td class="mut"><?= h($r['shift'] ?? '') ?></td>
    <td class="mono"><?= h($tm($r['first_in'])) ?><?php if ((int) $r['is_late']): ?> <span class="att-tag warn">+<?= (int) $r['late_min'] ?>m</span><?php endif; ?></td>
    <td class="mono"><?= h($tm($r['last_out'])) ?><?php if ((int) $r['is_early']): ?> <span class="att-tag warn">−<?= (int) $r['early_min'] ?>m</span><?php endif; ?></td>
    <td class="num mono"><?= h(att_fmtMin((int) $r['worked_min'])) ?></td>
    <td class="num mono <?= (int) $r['variance_min'] < 0 ? 'neg' : ((int) $r['variance_min'] > 0 ? 'pos' : '') ?>"><?= (int) $r['variance_min'] > 0 ? '+' : '' ?><?= h(att_fmtMin((int) $r['variance_min'])) ?></td>
    <td><?= $pill($r['status']) ?></td>
    <td class="mut sm"><?= h(str_replace(['device', 'app', 'manual'], ['Device', 'Phone', 'Correction'], $r['sources'] ?: '—')) ?></td>
  </tr><?php endforeach; ?></tbody></table></div>
  <?php endif; ?></section>

<?php /* ========================================================= REPORTS */ elseif ($v === 'reports'):
    $sum = att_summarise($d['rows']);
    $tot = ['present' => 0, 'late' => 0, 'early' => 0, 'half_day' => 0, 'absent' => 0, 'leave' => 0, 'incomplete' => 0, 'worked' => 0, 'expected' => 0, 'variance' => 0];
    foreach ($sum as $r) foreach ($tot as $k => $_) $tot[$k] += $r[$k];
    $due = $tot['present'] + $tot['half_day'] + $tot['absent'] + $tot['incomplete'];
    $rate = $due ? round(100 * ($tot['present'] + 0.5 * ($tot['half_day'] + $tot['incomplete'])) / $due, 1) : null;
    $byDay = [];
    foreach ($d['rows'] as $r) { $k = $r['work_date']; $byDay[$k] = $byDay[$k] ?? ['present' => 0, 'late' => 0, 'absent' => 0, 'half' => 0]; if (in_array($r['status'], ['present', 'working', 'extra'], true)) $byDay[$k][(int) $r['is_late'] ? 'late' : 'present']++; elseif ($r['status'] === 'absent') $byDay[$k]['absent']++; elseif (in_array($r['status'], ['half_day', 'incomplete'], true)) $byDay[$k]['half']++; }
    ksort($byDay);
?>
  <div class="acx-kpis" style="--n:6">
    <?= acc_kpi('check', 'green', 'Attendance rate', $rate === null ? '—' : $rate . '%', $due . ' workdays due') ?>
    <?= acc_kpi('alert', 'orange', 'Late arrivals', (string) $tot['late'], 'after the grace period') ?>
    <?= acc_kpi('logout', 'amber', 'Early exits', (string) $tot['early'], 'before the shift ends') ?>
    <?= acc_kpi('clock', 'violet', 'Half days', (string) $tot['half_day'], 'under the half-day rule') ?>
    <?= acc_kpi('x', 'pink', 'Absences', (string) $tot['absent'], 'workdays with no check-in') ?>
    <?= acc_kpi('activity', $tot['variance'] < 0 ? 'pink' : 'blue', 'Hours variance', ($tot['variance'] > 0 ? '+' : '') . att_fmtMin($tot['variance']), att_fmtMin($tot['worked']) . ' worked of ' . att_fmtMin($tot['expected'])) ?>
  </div>
  <div class="acx-charts">
    <section class="acx-card wide"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-chart" aria-hidden="true"></i></span><div><h2>Day by day</h2><p>On time, late, part day and absent</p></div></header>
      <?= $bars(array_map(fn($k) => date('j M', strtotime($k)), array_keys($byDay)), [['On time', array_column($byDay, 'present'), 'var(--ch-1)'], ['Late', array_column($byDay, 'late'), 'var(--ch-3)'], ['Half day / no check-out', array_column($byDay, 'half'), 'var(--ch-5)'], ['Absent', array_column($byDay, 'absent'), 'var(--ch-6)']], 'Attendance by day', 230) ?>
    </section>
    <section class="acx-card"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-alert" aria-hidden="true"></i></span><div><h2>Most late</h2><p>Late arrivals in the period</p></div></header>
      <?php $lt = $sum; usort($lt, fn($a, $b) => $b['late'] <=> $a['late']); $lt = array_slice(array_filter($lt, fn($r) => $r['late'] > 0), 0, 8); $mx = $lt ? max(array_column($lt, 'late')) : 1; ?>
      <?php if (!$lt): ?><?= acc_noData('No late arrivals. 🎉') ?><?php else: ?><div class="acx-hbars"><?php foreach ($lt as $r): ?><a class="acx-hb" href="<?= h($q(['view' => 'daily', 'staff' => $r['user_id'], 'status' => 'late'])) ?>"><span class="acx-hb-l"><?= h($r['name']) ?></span><span class="acx-hb-t"><i style="width:<?= round(100 * $r['late'] / $mx) ?>%;background:var(--ch-3)"></i></span><b><?= (int) $r['late'] ?>×</b></a><?php endforeach; ?></div><?php endif; ?>
    </section>
  </div>
  <section class="acx-card full"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-users" aria-hidden="true"></i></span><div><h2>By staff member</h2><p>Totals equal the <?= count($d['rows']) ?> daily records in this selection</p></div></header>
  <?php if (!$sum): ?><?= acc_noData('No attendance records for this selection.') ?><?php else: ?>
  <div class="sl-tw"><table class="sl-table att-table"><thead><tr><th>Staff</th><th class="num">Days</th><th class="num">Present</th><th class="num">Late</th><th class="num">Early exits</th><th class="num">Half days</th><th class="num">Absent</th><th class="num">Leave</th><th class="num">Worked</th><th class="num">Variance</th><th>Attendance</th></tr></thead><tbody>
  <?php foreach ($sum as $r): ?><tr><td><a class="att-who" href="<?= h($q(['view' => 'daily', 'staff' => $r['user_id']])) ?>"><?= $av($r['name'], function_exists('ic_avatar') ? ic_avatar($r['avatar'] ?? '') : '', 28) ?><?= h($r['name']) ?></a></td><td class="num"><?= $r['days'] ?></td><td class="num"><?= $r['present'] ?></td><td class="num"><?= $r['late'] ?></td><td class="num"><?= $r['early'] ?></td><td class="num"><?= $r['half_day'] ?></td><td class="num"><?= $r['absent'] ?></td><td class="num"><?= $r['leave'] ?></td><td class="num mono"><?= h(att_fmtMin($r['worked'])) ?></td><td class="num mono <?= $r['variance'] < 0 ? 'neg' : 'pos' ?>"><?= $r['variance'] > 0 ? '+' : '' ?><?= h(att_fmtMin($r['variance'])) ?></td><td><?php if ($r['rate'] !== null): ?><span class="att-rate"><i style="width:<?= min(100, $r['rate']) ?>%" class="<?= $r['rate'] >= 90 ? 'ok' : ($r['rate'] >= 75 ? 'mid' : 'low') ?>"></i></span> <?= $r['rate'] ?>%<?php else: ?>—<?php endif; ?></td></tr><?php endforeach; ?>
  <tr class="att-total"><td>Total</td><td class="num"><?= count($d['rows']) ?></td><td class="num"><?= $tot['present'] ?></td><td class="num"><?= $tot['late'] ?></td><td class="num"><?= $tot['early'] ?></td><td class="num"><?= $tot['half_day'] ?></td><td class="num"><?= $tot['absent'] ?></td><td class="num"><?= $tot['leave'] ?></td><td class="num mono"><?= h(att_fmtMin($tot['worked'])) ?></td><td class="num mono"><?= h(att_fmtMin($tot['variance'])) ?></td><td><?= $rate === null ? '—' : $rate . '%' ?></td></tr>
  </tbody></table></div><?php endif; ?></section>

<?php /* ========================================================= PUNCHES */ elseif ($v === 'punches'): ?>
  <?php if ($d['unmapped']): ?><div class="acx-alert info"><i class="ic i-link" aria-hidden="true"></i><span><b><?= count($d['unmapped']) ?> device PIN(s)</b> are not linked to a staff member yet (<?= h(implode(', ', array_slice(array_column($d['unmapped'], 'pin'), 0, 8))) ?>). Their punches are kept and count as soon as you map them.</span><?php if ($d['canManage']): ?><a class="sl-btn ghost sm" href="attendance.php?view=mapping">Map staff</a><?php endif; ?></div><?php endif; ?>
  <section class="acx-card full"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-clock" aria-hidden="true"></i></span><div><h2>Punches</h2><p><?= count($d['rows']) ?> shown (latest 1,000)</p></div></header>
  <?php if (!$d['rows']): ?><?= acc_noData('No punches for this selection.') ?><?php else: ?>
  <div class="sl-tw"><table class="sl-table att-table"><thead><tr><th>Time</th><th>Staff</th><th>Source</th><th>Where</th><th>Note</th><?php if ($d['canManage']): ?><th></th><?php endif; ?></tr></thead><tbody>
  <?php foreach ($d['rows'] as $p): ?><tr class="<?= (int) $p['voided'] ? 'att-void' : '' ?>">
    <td class="mono nw"><?= h(date('D j M, H:i', strtotime($p['punched_at']))) ?></td>
    <td><span class="att-who"><?= $av($p['name'] ?: 'PIN', function_exists('ic_avatar') ? ic_avatar($p['avatar'] ?? '') : '', 26) ?><?= h($p['name'] ?: 'Unmapped PIN ' . $p['pin']) ?></span></td>
    <td><span class="att-src-l s-<?= h($p['source']) ?>"><i class="ic ic-sm i-<?= $p['source'] === 'device' ? 'layers' : ($p['source'] === 'app' ? 'pin' : 'edit') ?>" aria-hidden="true"></i><?= h(['device' => 'Device', 'app' => 'Phone', 'manual' => 'Correction'][$p['source']] ?? $p['source']) ?></span></td>
    <td class="sm"><?= h($p['source'] === 'device' ? ($p['device'] ?: '') . ($p['pin'] ? ' · PIN ' . $p['pin'] : '') : ($p['source'] === 'app' ? ($p['office'] ?: 'Office') . ' · ' . (int) $p['distance_m'] . ' m · ±' . (int) $p['accuracy_m'] . ' m' : '')) ?></td>
    <td class="sm mut"><?= h($p['note'] ?? '') ?><?= (int) $p['voided'] ? ' (voided)' : '' ?></td>
    <?php if ($d['canManage']): ?><td><?php if (!(int) $p['voided']): ?><form method="post" class="att-inline" onsubmit="var r=prompt('Why void this punch?');if(!r)return false;this.reason.value=r;"><?= $csrf ?><input type="hidden" name="op" value="punch_void"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><input type="hidden" name="reason"><button class="sl-btn ghost sm" type="submit">Void</button></form><?php endif; ?></td><?php endif; ?>
  </tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
  <?php if ($d['canManage']): ?>
  <details class="att-panel"><summary><i class="ic ic-sm i-plus" aria-hidden="true"></i>Add a correction punch</summary>
    <form method="post" class="att-form"><?= $csrf ?><input type="hidden" name="op" value="punch_add">
      <label><span>Staff</span><select class="sl-in" name="user_id" required><?php foreach ($d['staffList'] as $s): ?><option value="<?= (int) $s['id'] ?>"><?= h($s['name']) ?></option><?php endforeach; ?></select></label>
      <label><span>Date and time</span><input class="sl-in" type="datetime-local" name="time" required max="<?= date('Y-m-d\TH:i') ?>"></label>
      <label class="wide"><span>Reason (kept on record)</span><input class="sl-in" name="note" required maxlength="255" placeholder="e.g. Device was offline; confirmed by supervisor"></label>
      <div class="att-actions"><button class="sl-btn" type="submit">Add punch</button></div></form>
  </details>
  <?php endif; ?>

<?php /* ========================================================= DEVICES */ elseif ($v === 'devices'): $scheme = $d['https'] ? 'https' : 'http'; ?>
  <div class="att-guide">
    <div class="att-guide-t"><span class="acx-card-ic"><i class="ic ic-sm i-cog" aria-hidden="true"></i></span><div><h2>Connect a ZKTeco device (ADMS push mode)</h2><p>Tested pattern for ZKTeco models with “Cloud Server Settings” (e.g. K40 Pro, K90, SpeedFace). The device sends attendance as it happens; no software or port forwarding needed.</p></div></div>
    <ol class="att-steps">
      <li><b>Register the device</b> below with its serial number (Menu › System Info › Device Info).</li>
      <li><b>On the device:</b> Menu › Communication › Cloud Server Settings.</li>
      <li><dl class="att-kv"><dt>Server mode</dt><dd>ADMS</dd><dt>Enable domain name</dt><dd>ON</dd><dt>Server address</dt><dd class="mono"><?= h($d['host']) ?></dd><dt>Server port</dt><dd class="mono"><?= $d['https'] ? '443' : '80' ?></dd><dt>HTTPS</dt><dd><?= $d['https'] ? 'ON' : 'OFF' ?></dd><dt>Proxy</dt><dd>OFF</dd></dl></li>
      <li><b>Punch once</b> on the device: it appears online here within a minute and its users show up under Staff mapping.</li>
    </ol>
    <p class="mut sm">The device calls <span class="mono"><?= h($scheme . '://' . $d['host'] . '/iclock/cdata') ?></span>. Unknown serial numbers are listed below and refused until registered, so no log is lost: the device re-sends them.</p>
  </div>
  <section class="acx-card full"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-layers" aria-hidden="true"></i></span><div><h2>Devices</h2><p>Online if heard from in the last 5 minutes</p></div></header>
  <?php if (!$d['devices']): ?><?= acc_noData('No device yet. Add one below.') ?><?php else: ?>
  <div class="sl-tw"><table class="sl-table att-table"><thead><tr><th>Device</th><th>Serial number</th><th>Office</th><th>IP</th><th>Last online</th><th class="num">Users</th><th class="num">Punches</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($d['devices'] as $dv): $on = $dv['last_seen'] && strtotime($dv['last_seen']) > time() - 300; ?><tr>
    <td><b><?= h($dv['name']) ?></b><?php if ($dv['firmware']): ?><small class="mut" style="display:block"><?= h($dv['firmware']) ?></small><?php endif; ?></td>
    <td class="mono"><?= h($dv['serial']) ?></td><td><?= h($dv['branch'] ?? '—') ?></td><td class="mono"><?= h($dv['ip'] ?: '—') ?>
      <?php if (!empty($dv['refused_at']) && strtotime($dv['refused_at']) > time() - 86400): ?><small style="display:block"><?= sl_pill('Refused from ' . $dv['refused_ip'], 'overdue') ?></small><?php endif; ?>
      <?php if (!empty($dv['ip_changed_at']) && strtotime($dv['ip_changed_at']) > time() - 7 * 86400): ?><small style="display:block"><?= sl_pill('Changed ' . sl_ago($dv['ip_changed_at']) . ', was ' . $dv['ip_before'], 'pending') ?></small><?php endif; ?>
      <?php if (array_key_exists('allowed_ips', $dv)): ?><details><summary class="mut sm"><?= $dv['allowed_ips'] ? 'Only ' . h($dv['allowed_ips']) : 'Any address' ?></summary>
        <form method="post" class="att-inline"><?= $csrf ?><input type="hidden" name="op" value="device_ip"><input type="hidden" name="id" value="<?= (int) $dv['id'] ?>"><input class="sl-in mono" name="allowed_ips" maxlength="255" value="<?= h($dv['allowed_ips'] ?? '') ?>" placeholder="<?= h($dv['ip'] ?: '41.66.10.5') ?>" aria-label="Addresses this device may connect from"><button class="sl-btn ghost sm" type="submit">Save</button></form>
        <small class="mut">Leave empty to accept any address. Use this only where the office internet address does not change.</small></details><?php endif; ?></td>
    <td><?= $dv['last_seen'] ? h(sl_ago($dv['last_seen'])) . '<small class="mut" style="display:block">' . h(date('j M Y H:i', strtotime($dv['last_seen']))) . '</small>' : '<span class="mut">Never</span>' ?></td>
    <td class="num"><?= (int) $dv['users'] ?></td><td class="num"><?= (int) $dv['punches'] ?></td>
    <td><?= !(int) $dv['active'] ? sl_pill('Switched off', 'plain') : sl_pill($on ? 'Online' : 'Offline', $on ? 'delivered' : 'overdue') ?></td>
    <td class="nw"><form method="post" class="att-inline" data-sl-confirm="Delete this device? Devices with punches are switched off instead."><?= $csrf ?><input type="hidden" name="op" value="device_delete"><input type="hidden" name="id" value="<?= (int) $dv['id'] ?>"><button class="sl-btn ghost sm" type="submit">Delete</button></form></td>
  </tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
  <?php if ($d['unknown']): ?><h3 class="att-sub">Waiting to be registered</h3><div class="att-feed"><?php foreach ($d['unknown'] as $u): ?><div><span class="att-dot warn"></span><span class="grow"><b class="mono"><?= h($u['serial']) ?></b><small><?= h(($u['ip'] ?: '') . ' · last tried ' . sl_ago($u['last_seen']) . ' · ' . (int) $u['hits'] . ' attempts') ?></small></span><form method="post" class="att-inline"><?= $csrf ?><input type="hidden" name="op" value="device_save"><input type="hidden" name="serial" value="<?= h($u['serial']) ?>"><input class="sl-in" name="name" placeholder="Name, e.g. Head office K40" required><button class="sl-btn sm" type="submit">Register</button></form></div><?php endforeach; ?></div><?php endif; ?>
  </section>
  <div class="att-two">
  <details class="att-panel" open><summary><i class="ic ic-sm i-plus" aria-hidden="true"></i>Add a device</summary>
    <form method="post" class="att-form"><?= $csrf ?><input type="hidden" name="op" value="device_save">
      <label><span>Device name</span><input class="sl-in" name="name" required maxlength="120" placeholder="e.g. ZKTeco K40 — Head office"></label>
      <label><span>Serial number</span><input class="sl-in mono" name="serial" required maxlength="64" placeholder="e.g. GED7241800000" pattern="[A-Za-z0-9_-]{4,64}"></label>
      <label><span>Office</span><select class="sl-in" name="branch_id"><option value="">—</option><?php foreach ($d['branches'] as $b): ?><option value="<?= (int) $b['id'] ?>"><?= h($b['name']) ?></option><?php endforeach; ?></select></label>
      <input type="hidden" name="active" value="1">
      <div class="att-actions"><button class="sl-btn" type="submit"><i class="ic ic-sm i-check" aria-hidden="true"></i>Save device</button></div></form>
  </details>
  <details class="att-panel"><summary><i class="ic ic-sm i-send" aria-hidden="true"></i>Push staff to devices</summary>
    <form method="post" class="att-form" data-att-checks><?= $csrf ?><input type="hidden" name="op" value="push_users">
      <div class="acx-alert info wide"><i class="ic i-alert" aria-hidden="true"></i><span>If a PIN already exists on the device it is overwritten with this name. Only mapped staff can be sent.</span></div>
      <label class="wide"><span>Device</span><select class="sl-in" name="device_id"><option value="0">All active devices</option><?php foreach ($d['devices'] as $dv): if ((int) $dv['active']): ?><option value="<?= (int) $dv['id'] ?>"><?= h($dv['name']) ?></option><?php endif; endforeach; ?></select></label>
      <div class="att-checklist wide"><label class="att-check head"><input type="checkbox" data-att-all> Select all mapped staff</label>
      <?php foreach ($d['staffList'] as $s): ?><label class="att-check<?= $s['pin'] ? '' : ' off' ?>"><input type="checkbox" name="users[]" value="<?= (int) $s['id'] ?>"<?= $s['pin'] ? '' : ' disabled' ?>><?= $av($s['name'], $s['avatar'], 26) ?><span class="grow"><?= h($s['name']) ?></span><span class="mono sm"><?= $s['pin'] ? 'PIN ' . h($s['pin']) : 'not mapped' ?></span></label><?php endforeach; ?></div>
      <div class="att-actions"><button class="sl-btn" type="submit"><i class="ic ic-sm i-send" aria-hidden="true"></i>Queue for devices</button></div></form>
  </details>
  </div>
  <section class="acx-card full"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-send" aria-hidden="true"></i></span><div><h2>Commands</h2><p>Sent to devices when they next check in</p></div></header>
    <div class="att-defs"><div><?= sl_pill('Pending', 'onway') ?><span>Waiting for the device to collect it</span></div><div><?= sl_pill('Sent', 'transit') ?><span>Collected by the device, not yet confirmed</span></div><div><?= sl_pill('Executed', 'delivered') ?><span>The device confirmed it worked</span></div><div><?= sl_pill('Failed', 'overdue') ?><span>The device reported an error</span></div></div>
    <?php if (!$d['commands']): ?><?= acc_noData('No commands yet.') ?><?php else: ?>
    <div class="sl-tw"><table class="sl-table att-table"><thead><tr><th>#</th><th>Staff</th><th>Device</th><th>Command</th><th>Status</th><th>Created</th><th>Sent</th><th>Executed / failed</th></tr></thead><tbody>
    <?php foreach ($d['commands'] as $c): ?><tr><td class="mono"><?= (int) $c['id'] ?></td><td><span class="att-who"><?= $av($c['name'] ?: '?', function_exists('ic_avatar') ? ic_avatar($c['avatar'] ?? '') : '', 26) ?><?= h($c['name'] ?: '—') ?></span></td><td><?= h($c['device']) ?><small class="mut mono" style="display:block"><?= h($c['serial']) ?></small></td><td><span class="att-tag"><?= h($c['kind']) ?></span></td><td><?= sl_pill(ucfirst($c['status']), ['pending' => 'onway', 'sent' => 'transit', 'executed' => 'delivered', 'failed' => 'overdue'][$c['status']] ?? 'plain') ?></td><td class="sm"><?= h(date('j M H:i', strtotime($c['created_at']))) ?></td><td class="sm"><?= $c['sent_at'] ? h(date('j M H:i', strtotime($c['sent_at']))) : '—' ?></td><td class="sm"><?= $c['executed_at'] ? h(date('j M H:i', strtotime($c['executed_at']))) : ($c['failed_at'] ? h(date('j M H:i', strtotime($c['failed_at']))) . ' (code ' . h($c['return_code']) . ')' : '—') ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
  </section>

<?php /* ========================================================= MAPPING */ elseif ($v === 'mapping'):
    $byPin = []; foreach ($d['deviceUsers'] as $u) $byPin[$u['pin']] = $u;
    $mappedPins = array_filter(array_column($d['staffList'], 'pin'));
    $loose = array_filter($d['deviceUsers'], fn($u) => !in_array($u['pin'], $mappedPins, true));
?>
  <div class="att-guide">
    <div class="att-guide-t"><span class="acx-card-ic"><i class="ic ic-sm i-link" aria-hidden="true"></i></span><div><h2>How mapping works</h2><p>Each staff member needs a unique device PIN (the user ID on the ZKTeco device).</p></div></div>
    <div class="att-cards3"><div><i class="ic i-users" aria-hidden="true"></i><b>Staff profile</b><span>The person in Swift Lane, on the left.</span></div><div><i class="ic i-layers" aria-hidden="true"></i><b>Device PIN</b><span>The user ID they punch with on the device. Users the device reported are suggested.</span></div><div><i class="ic i-check" aria-hidden="true"></i><b>After saving</b><span>Their device punches count straight away, including earlier punches with that PIN.</span></div></div>
  </div>
  <section class="acx-card full"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-users" aria-hidden="true"></i></span><div><h2>Staff and device PINs</h2><p><?= count($mappedPins) ?> of <?= count($d['staffList']) ?> mapped</p></div><label class="hrm-find att-find"><i class="ic ic-sm i-search" aria-hidden="true"></i><input type="search" placeholder="Search staff" data-att-search></label></header>
  <datalist id="att-pins"><?php foreach ($d['deviceUsers'] as $u): ?><option value="<?= h($u['pin']) ?>"><?= h(($u['name'] ?: 'No name') . ' · ' . $u['device']) ?></option><?php endforeach; ?></datalist>
  <div class="sl-tw"><table class="sl-table att-table"><thead><tr><th>Staff</th><th>Device PIN</th><th>On the device as</th><th>Last device punch</th><th>Status</th></tr></thead><tbody>
  <?php foreach ($d['staffList'] as $s): ?><tr data-att-row="<?= h(strtolower($s['name'] . ' ' . $s['pin'])) ?>">
    <td><span class="att-who"><?= $av($s['name'], $s['avatar'], 32) ?><span class="col"><b><?= h($s['name']) ?></b><small class="mut"><?= h($s['role'] ?: 'Staff') ?></small></span></span></td>
    <td><form method="post" class="att-inline"><?= $csrf ?><input type="hidden" name="op" value="map_save"><input type="hidden" name="user_id" value="<?= (int) $s['id'] ?>"><input class="sl-in mono att-pin" name="pin" value="<?= h($s['pin'] ?? '') ?>" list="att-pins" maxlength="32" placeholder="e.g. 101" aria-label="Device PIN for <?= h($s['name']) ?>"><button class="sl-btn ghost sm" type="submit">Save</button></form></td>
    <td class="sm"><?= $s['pin'] && isset($byPin[$s['pin']]) ? h(($byPin[$s['pin']]['name'] ?: 'No name') . ' · ' . $byPin[$s['pin']]['device']) : '<span class="mut">—</span>' ?></td>
    <td class="sm"><?= isset($d['lastPunch'][$s['id']]) ? h(sl_ago($d['lastPunch'][$s['id']])) : '<span class="mut">—</span>' ?></td>
    <td><?= $s['pin'] ? '<span class="att-ok"><i class="ic ic-sm i-check" aria-hidden="true"></i>Configured</span>' : '<span class="mut">Not mapped</span>' ?></td>
  </tr><?php endforeach; ?></tbody></table></div>
  <?php if ($loose): ?><h3 class="att-sub">Device users not linked yet</h3><div class="att-loose"><?php foreach ($loose as $u): ?><span><b class="mono"><?= h($u['pin']) ?></b> <?= h($u['name'] ?: 'No name') ?> <small class="mut">· <?= h($u['device']) ?></small></span><?php endforeach; ?></div><?php endif; ?>
  </section>

<?php /* ========================================================== SHIFTS */ elseif ($v === 'shifts'): $dn = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun']; $count = array_count_values(array_map(fn($s) => (int) ($s['shift_id'] ?: 0), $d['staffList'])); ?>
  <div class="att-shifts">
  <?php foreach ($d['shifts'] as $s): $days = array_map('intval', explode(',', $s['workdays'])); ?>
    <section class="att-shift<?= (int) $s['is_default'] ? ' def' : '' ?>">
      <header><b><?= h($s['name']) ?></b><?= (int) $s['is_default'] ? sl_pill('Default', 'onway') : '' ?></header>
      <div class="att-shift-time"><span class="mono"><?= h(substr($s['start_time'], 0, 5)) ?></span><i></i><span class="mono"><?= h(substr($s['end_time'], 0, 5)) ?></span></div>
      <div class="att-days"><?php foreach ($dn as $k => $l): ?><span class="<?= in_array($k, $days, true) ? 'on' : '' ?>"><?= $l ?></span><?php endforeach; ?></div>
      <dl class="att-kv sm"><dt>Break</dt><dd><?= (int) $s['break_min'] ?> min</dd><dt>Late after</dt><dd><?= (int) $s['grace_late_min'] ?> min grace</dd><dt>Early exit before</dt><dd><?= (int) $s['grace_early_min'] ?> min grace</dd><dt>Half day below</dt><dd><?= (int) $s['half_day_pct'] ?>% of hours</dd><dt>Staff</dt><dd><?= (int) ($count[(int) $s['id']] ?? 0) + ((int) $s['is_default'] ? (int) ($count[0] ?? 0) : 0) ?></dd></dl>
      <details><summary>Edit</summary><?php $sh = $s; include __DIR__ . '/partials/attendance_shift_form.php'; ?>
        <?php if (!(int) $s['is_default']): ?><form method="post" data-sl-confirm="Delete this shift? Its staff move to the default shift."><?= $csrf ?><input type="hidden" name="op" value="shift_delete"><input type="hidden" name="id" value="<?= (int) $s['id'] ?>"><button class="sl-btn ghost sm" type="submit">Delete shift</button></form><?php endif; ?></details>
    </section>
  <?php endforeach; ?>
  </div>
  <div class="att-two">
  <details class="att-panel"><summary><i class="ic ic-sm i-plus" aria-hidden="true"></i>New shift</summary><?php $sh = null; include __DIR__ . '/partials/attendance_shift_form.php'; ?></details>
  <details class="att-panel" open><summary><i class="ic ic-sm i-users" aria-hidden="true"></i>Assign staff to a shift</summary>
    <form method="post" class="att-form" data-att-checks><?= $csrf ?><input type="hidden" name="op" value="shift_assign">
      <label class="wide"><span>Shift</span><select class="sl-in" name="shift_id"><?php foreach ($d['shifts'] as $s): ?><option value="<?= (int) $s['id'] ?>"><?= h($s['name']) ?></option><?php endforeach; ?></select></label>
      <div class="att-checklist wide"><label class="att-check head"><input type="checkbox" data-att-all> Select everyone</label>
      <?php foreach ($d['staffList'] as $s): ?><label class="att-check"><input type="checkbox" name="users[]" value="<?= (int) $s['id'] ?>"><?= $av($s['name'], $s['avatar'], 26) ?><span class="grow"><?= h($s['name']) ?></span><span class="sm mut"><?= h($d['shifts'][(int) $s['shift_id']]['name'] ?? 'Default') ?></span></label><?php endforeach; ?></div>
      <div class="att-actions"><button class="sl-btn" type="submit">Assign</button></div></form>
  </details>
  </div>
  <details class="att-panel"><summary><i class="ic ic-sm i-refresh" aria-hidden="true"></i>Recalculate past days with the current rules</summary>
    <form method="post" class="att-form"><?= $csrf ?><input type="hidden" name="op" value="recompute"><label><span>From</span><input class="sl-in" type="date" name="from" value="<?= date('Y-m-01') ?>"></label><label><span>To</span><input class="sl-in" type="date" name="to" value="<?= date('Y-m-d') ?>"></label><div class="att-actions"><button class="sl-btn" type="submit">Recalculate</button></div></form>
  </details>

<?php /* ======================================================== SETTINGS */ elseif ($v === 'settings'): $located = array_filter($d['offices'], fn($o) => $o['lat'] !== null); ?>
  <div class="att-two">
  <section class="acx-card"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-pin" aria-hidden="true"></i></span><div><h2>Phone check-in</h2><p>Staff check in on their phone when they are close to their office</p></div></header>
    <form method="post" class="att-form"><?= $csrf ?><input type="hidden" name="op" value="settings_save">
      <label class="att-switch wide"><input type="checkbox" name="app_checkin" value="1"<?= att_setting('app_checkin', '1') === '1' ? ' checked' : '' ?>><span>Allow check-in from the phone app and browser</span></label>
      <label><span>Check-in radius (metres)</span><input class="sl-in" type="number" name="radius_m" min="5" max="1000" value="<?= h(att_setting('radius_m', '20')) ?>"><small class="mut">How close to the office someone must be. Default 20 m.</small></label>
      <label><span>Required GPS accuracy (metres)</span><input class="sl-in" type="number" name="max_accuracy_m" min="5" max="500" value="<?= h(att_setting('max_accuracy_m', '50')) ?>"><small class="mut">Readings less precise than this are refused.</small></label>
      <label><span>Ignore repeat punches within (minutes)</span><input class="sl-in" type="number" name="min_gap_min" min="0" max="120" value="<?= h(att_setting('min_gap_min', '2')) ?>"><small class="mut">A double tap is not a check-out.</small></label>
      <label class="att-switch wide"><input type="checkbox" name="allow_unassigned_office" value="1"<?= att_setting('allow_unassigned_office', '0') === '1' ? ' checked' : '' ?>><span>Staff with no assigned office may check in at any office</span></label>
      <div class="att-actions"><button class="sl-btn" type="submit">Save settings</button></div></form>
  </section>
  <section class="acx-card"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-layers" aria-hidden="true"></i></span><div><h2>Offices on the map</h2><p><?= count($located) ?> of <?= count($d['offices']) ?> have a location</p></div><a class="acx-more" href="hrm.php?view=settings">HR settings <i class="ic ic-sm i-right" aria-hidden="true"></i></a></header>
    <div class="att-feed"><?php foreach ($d['offices'] as $o): ?><div><span class="att-dot <?= $o['lat'] !== null ? 'on' : 'warn' ?>"></span><span class="grow"><b><?= h($o['name']) ?></b><small class="mono"><?= $o['lat'] !== null ? h(number_format((float) $o['lat'], 5) . ', ' . number_format((float) $o['lng'], 5)) : 'No location: set it in HR settings' ?></small></span><?php if ($o['lat'] !== null): ?><a class="sl-btn ghost sm" target="_blank" rel="noopener" href="https://www.google.com/maps?q=<?= h($o['lat'] . ',' . $o['lng']) ?>">Map</a><?php endif; ?></div><?php endforeach; ?>
    <?php if (!$d['offices']): ?><?= acc_noData('No offices yet. Add them in Staff & Branches and set their location in HR settings.') ?><?php endif; ?></div>
  </section>
  </div>
  <section class="acx-card full"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-file" aria-hidden="true"></i></span><div><h2>Change history</h2><p>Who changed what, and when</p></div></header>
    <div class="sl-tw"><table class="sl-table att-table"><thead><tr><th>When</th><th>Who</th><th>Action</th><th>Item</th><th>Detail</th></tr></thead><tbody><?php foreach ($d['audit'] as $a): ?><tr><td class="sm nw"><?= h(date('j M Y H:i', strtotime($a['created_at']))) ?></td><td><?= h($a['who'] ?: '—') ?></td><td><?= h(str_replace('_', ' ', $a['action'])) ?></td><td class="sm"><?= h($a['entity'] . ' ' . $a['entity_id']) ?></td><td class="sm mut"><?= h(mb_strimwidth((string) $a['detail'], 0, 120, '…')) ?></td></tr><?php endforeach; ?></tbody></table></div>
  </section>

<?php /* ============================================================== ME */ elseif ($v === 'me'):
    $tday = null; foreach ($d['history'] as $hrow) if ($hrow['work_date'] === date('Y-m-d')) $tday = $hrow;
    $isIn = $tday && $tday['first_in'] && !$tday['last_out'];
    $enabled = att_setting('app_checkin', '1') === '1';
?>
  <div class="att-me">
    <section class="att-clock">
      <div class="att-clock-time" data-att-clock><?= date('H:i') ?></div>
      <div class="att-clock-date"><?= h(date('l, j F Y')) ?></div>
      <div class="att-clock-st" data-att-status><?= $tday ? $pill($tday['status']) : sl_pill('Not checked in', 'plain') ?></div>
      <?php if (!$enabled): ?><p class="mut">Phone check-in is switched off. Please use the office device.</p>
      <?php elseif (!$d['myOffices']): ?><p class="att-warn">You are not assigned to an office with a map location yet, so phone check-in is not possible. Ask HR to set your office.</p>
      <?php else: ?>
      <div class="att-btns" data-att-checkin data-ep="ajax/sl/attendance_ajax.php" data-csrf="<?= h(cdp_csrf_token()) ?>">
        <button type="button" class="att-big in" data-dir="in"<?= $isIn ? ' hidden' : '' ?>><i class="ic i-pin" aria-hidden="true"></i>Check in</button>
        <button type="button" class="att-big out" data-dir="out"<?= $isIn ? '' : ' hidden' ?>><i class="ic i-logout" aria-hidden="true"></i>Check out</button>
      </div>
      <p class="att-geo" data-att-geo>Check-in works within <b><?= (int) att_setting('radius_m', '20') ?> m</b> of <?= h(implode(', ', array_column($d['myOffices'], 'name'))) ?>.</p>
      <?php endif; ?>
      <div class="att-today"><span><small>First in</small><b data-att-in><?= h($tm($tday['first_in'] ?? null)) ?></b></span><span><small>Last out</small><b data-att-out><?= h($tm($tday['last_out'] ?? null)) ?></b></span><span><small>Worked</small><b data-att-worked><?= h(att_fmtMin((int) ($tday['worked_min'] ?? 0))) ?></b></span></div>
    </section>
    <section class="acx-card"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-clock" aria-hidden="true"></i></span><div><h2>Today's punches</h2><p>Device and phone</p></div></header>
      <div class="att-feed"><?php foreach ($d['todayPunches'] as $p): ?><div><span class="att-src s-<?= h($p['source']) ?>"><i class="ic ic-sm i-<?= $p['source'] === 'device' ? 'layers' : ($p['source'] === 'app' ? 'pin' : 'edit') ?>" aria-hidden="true"></i></span><span class="grow"><b><?= h(['device' => $p['device'] ?: 'Device', 'app' => 'Phone · ' . ($p['office'] ?: 'office'), 'manual' => 'Correction'][$p['source']] ?? '') ?></b><small><?= $p['distance_m'] !== null ? (int) $p['distance_m'] . ' m from the office' : h($p['note'] ?? '') ?></small></span><b class="mono"><?= h($tm($p['punched_at'])) ?></b></div><?php endforeach; ?>
      <?php if (!$d['todayPunches']): ?><?= acc_noData('No punches yet today.') ?><?php endif; ?></div>
    </section>
  </div>
  <section class="acx-card full"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-calendar" aria-hidden="true"></i></span><div><h2>My last 14 days</h2><p>Your attendance as HR sees it</p></div></header>
    <div class="sl-tw"><table class="sl-table att-table"><thead><tr><th>Date</th><th>In</th><th>Out</th><th class="num">Worked</th><th class="num">Variance</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($d['history'] as $r): ?><tr><td class="nw"><?= h(sl_date($r['work_date'], 'D j M')) ?></td><td class="mono"><?= h($tm($r['first_in'])) ?><?php if ((int) $r['is_late']): ?> <span class="att-tag warn">+<?= (int) $r['late_min'] ?>m</span><?php endif; ?></td><td class="mono"><?= h($tm($r['last_out'])) ?><?php if ((int) $r['is_early']): ?> <span class="att-tag warn">−<?= (int) $r['early_min'] ?>m</span><?php endif; ?></td><td class="num mono"><?= h(att_fmtMin((int) $r['worked_min'])) ?></td><td class="num mono <?= (int) $r['variance_min'] < 0 ? 'neg' : 'pos' ?>"><?= (int) $r['variance_min'] > 0 ? '+' : '' ?><?= h(att_fmtMin((int) $r['variance_min'])) ?></td><td><?= $pill($r['status']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
  </section>
<?php endif; ?>
<?php endif; ?>
</div>
</div>
