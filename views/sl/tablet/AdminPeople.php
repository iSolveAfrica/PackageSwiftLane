<?php
/**
 * T-People: who is at work today on the hours of the day, the chosen person, and what waits for a decision.
 * $d: views/sl/data/phone_admin.php pa_people(). The hours come from helpers/attendance.php and show only to people who may see attendance.
 */
require_once CDP_ROOT . '/views/sl/phone/_l.php';
require_once __DIR__ . '/_mg.php';
$slPhone['nav'] = 'admin';
$slPhone['tab'] = 'Manage';
$staff = [];
$clock = sl_moduleEnabled('hrm') && is_file(CDP_ROOT . '/helpers/attendance.php');
if ($clock) { require_once CDP_ROOT . '/helpers/attendance.php'; try { $clock = att_can($user); } catch (Throwable $e) { $clock = false; } }
if ($clock) {
    try {
        $shifts = att_shifts(); $def = att_defaultShift($shifts);
        $off = array_column(pa_rows('SELECT id, name_off, phone FROM cdb_users WHERE active = 1'), null, 'id');
        foreach (att_today() as $s) {
            $day = $s['day'] ?: []; $sh = $shifts[(int) $s['shift_id']] ?? $def; $u = $off[$s['id']] ?? null;
            $st = (string) ($day['status'] ?? 'pending'); $in = !empty($day['first_in']) ? strtotime($day['first_in']) : 0; $out = !empty($day['last_out']) && $st !== 'working' ? strtotime($day['last_out']) : 0;
            [$a, $b] = att_shiftBounds($sh, date('Y-m-d'));
            $late = !empty($day['is_late']);
            [$word, $tone, $g] = match (true) {
                $st === 'leave' => ['On leave', 'b', 'away'], $st === 'off' => ['Day off', 'x', 'away'],
                $in && !$out => ['In ' . date('H:i', $in) . ($late ? ', late' : ''), $late ? 'w' : 'g', 'in'],
                $in > 0 => [date('H:i', $in) . ' to ' . date('H:i', $out), $late ? 'w' : 'g', 'in'],
                $st === 'absent' || time() > $a + 60 * (int) ($sh['grace_late_min'] ?? 0) => ['Not in', 'r', 'out'], default => ['Starts ' . date('H:i', $a), 'x', 'out'],
            };
            $staff[] = ['id' => (int) $s['id'], 'name' => $s['name'], 'job' => ucfirst((string) $s['role']), 'branch' => (string) ($u->name_off ?? '') ?: 'No branch', 'phone' => (string) ($u->phone ?? ''), 'a' => $in ? min($a, $in) : $a, 'b' => $out ?: $b, 'sa' => $a, 'sb' => $b, 'in' => $in, 'word' => $word, 'tone' => $tone, 'g' => $g, 'min' => (int) ($day['worked_min'] ?? 0), 'late' => $late];
        }
    } catch (Throwable $e) { $staff = []; }
}
$cnt = fn(string $g) => count(array_filter($staff, fn($s) => $s['g'] === $g));
$branches = array_count_values(array_column($staff, 'branch')); arsort($branches);
$f = is_string($_GET['f'] ?? null) ? $_GET['f'] : 'all';
$q = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
$show = array_values(array_filter($staff, fn($s) => ($f === 'all' || $s['g'] === $f || $f === 'b:' . $s['branch']) && ($q === '' || stripos($s['name'] . ' ' . $s['job'], $q) !== false)));
$chips = [['All', sl_url(['f' => null, 'sel' => null]), $f === 'all', count($staff)]];
foreach (['in' => 'In', 'out' => 'Not in', 'away' => 'Away'] as $k => $l) if ($cnt($k) || $f === $k) $chips[] = [$l, sl_url(['f' => $k, 'sel' => null]), $f === $k, $cnt($k)];
if (count($branches) > 1) foreach (array_slice($branches, 0, 5, true) as $b => $n) $chips[] = [$b, sl_url(['f' => 'b:' . $b, 'sel' => null]), $f === 'b:' . $b, $n];
$sel = (int) ($_GET['sel'] ?? 0); $one = null;
foreach ($show as $s) if ($s['id'] === $sel) $one = $s;
$one = $one ?? ($show[0] ?? null);
$h0 = $staff ? max(0, min(6, (int) min(array_map(fn($s) => (int) date('G', $s['a']), $staff)))) : 6;
$h1 = $staff ? min(24, max(18, (int) max(array_map(fn($s) => (int) ceil(($s['b'] - strtotime('today')) / 3600), $staff)) + 1)) : 18;
$pos = fn(int $t) => round(max(0, min(100, (($t - strtotime('today')) / 3600 - $h0) / ($h1 - $h0) * 100)), 2);
$now = time() >= strtotime('today') + $h0 * 3600 && time() <= strtotime('today') + $h1 * 3600 ? $pos(time()) : null;
$by = [];
foreach ($show as $s) $by[$s['branch']][] = $s;
$wait = '';
foreach ($d['waiting'] as [$ic, $t, $s, $u]) $wait .= mg_row($ic, $t, $s, ['href' => $u, 'pill' => ['Decide', 'pending']]);
if ($d['money']) $wait .= mg_row('receipt', pa_n($d['money'], 'money request'), 'Payroll, refunds, payouts and expenses', ['href' => 'approvals.php?tab=money', 'pill' => ['Decide', 'pending']]);
$away = implode('', array_map(fn($a) => mg_row('', $a->name, $a->type . ' until ' . sl_date($a->end_date, 'D j M'), ['ini' => sl_initials($a->name)]), $d['awayList']));
$sub = $staff ? implode(' · ', array_filter([$cnt('in') . ' of ' . count($staff) . ' at work', $cnt('away') ? $cnt('away') . ' away' : '', $cnt('out') ? $cnt('out') . ' not in' : ''])) : pa_n($d['total'], 'person', 'people');
$rows = array_map(fn($t) => ['icon' => $t[1], 'label' => $t[2], 'href' => $t[0]], $d['tiles']);
$rows[] = ['icon' => 'check', 'label' => 'Approvals', 'href' => 'approvals.php'];
if (sl_deskPage('staffhub') !== '') $rows[] = ['icon' => 'warehouse', 'label' => 'Staff and branches', 'sub' => 'Shifts, tasks and transfers', 'href' => sl_deskPage('staffhub')];
$all = sl_deskPage('staff');
$mayPerson = $user->cdp_hasPermission(['view_user_list', 'view_role_assignment', 'edit_user', 'hr_view']);
?>
<?= mg_css() ?>
<?= sl_tabletTop($staff ? 'On duty' : 'People', $sub, mg_more($rows) . ($all !== '' ? '<a class="tbtn pri" href="' . h($all) . '"><i class="ic i-users" aria-hidden="true"></i>All staff</a>' : '')) ?>
<?php if ($staff): ?>
<main class="tc fit"><div class="mg-duty">
<section class="pn tl" aria-label="Today" data-tb-part="list"><div class="top mg-bar"><?= mg_chips($chips, 'Who to show') ?><?= mg_search('admin_people.php', 'Find a person', $q, ['f' => $f !== 'all' ? $f : '']) ?></div>
<div class="mg-hr"><span>Hours today</span><div aria-hidden="true"><?php for ($i = $h0 + ($h0 % 2); $i <= $h1; $i += 2): ?><span style="left:<?= round(($i - $h0) / ($h1 - $h0) * 100, 2) ?>%"><?= sprintf('%02d:00', $i % 24) ?></span><?php endfor; ?></div></div>
<div class="mg-day" data-tb-scroll="day" style="--h:<?= round(200 / ($h1 - $h0), 3) ?>%">
<?php foreach ($by as $b => $list): $in = count(array_filter($list, fn($s) => $s['g'] === 'in')); ?><div class="ph" style="padding:6px 20px 0"><h2 style="font-size:15px"><?= h($b) ?> <span style="color:var(--muted);font-weight:400"><?= $in ?> of <?= count($list) ?> in</span></h2></div>
<?php foreach ($list as $s): $on = $one && $s['id'] === $one['id']; $a = $pos($s['a']); ?><a class="mg-p lr0<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> data-tb-swap href="<?= h(sl_url(['sel' => $s['id']])) ?>"><span class="who"><span class="av" aria-hidden="true"><?= h(sl_initials($s['name'])) ?></span><span class="tx"><b><?= h($s['name']) ?></b><small><?= h($s['job']) ?></small></span></span><span class="lane"><span class="<?= $s['tone'] ?>" style="left:<?= $a ?>%;width:<?= max(12, $pos($s['b']) - $a) ?>%"><?= h($s['word']) ?></span><?php if ($now !== null): ?><i style="left:<?= $now ?>%"></i><?php endif; ?></span></a><?php endforeach; endforeach; ?>
<?php if (!$show): ?><?= mg_none('search', 'Nobody matches', '', '<a class="tbtn" href="admin_people.php">Show all</a>') ?><?php endif; ?>
</div></section>
<div class="mg-side" data-tb-part="side">
<?php if ($one): ?><section class="pn"><div class="mg-h"><span class="av lg" aria-hidden="true"><?= h(sl_initials($one['name'])) ?></span><div><h2><?= h($one['name']) ?></h2><small><?= h($one['job'] . ' · ' . $one['branch']) ?></small></div></div><div class="mg-in"><div class="rowx"><span class="sl-pill <?= ['g' => 'delivered', 'w' => 'pending', 'r' => 'overdue', 'b' => 'transit'][$one['tone']] ?? 'plain' ?>"><?= h($one['word']) ?></span></div>
<?= mg_kv([['Shift', date('H:i', $one['sa']) . ' to ' . date('H:i', $one['sb'])], ['So far', $one['min'] ? intdiv($one['min'], 60) . ' h ' . ($one['min'] % 60) : 'Nothing yet']]) ?>
<div class="rowx"><?php if ($one['phone'] !== ''): $p = preg_replace('/[^0-9+]/', '', $one['phone']); ?><?= sl_tabletIcon('phone', 'Call ' . $one['name'], 'tel:' . $p) . sl_tabletIcon('whatsapp', 'WhatsApp ' . $one['name'], 'https://wa.me/' . ltrim($p, '+'), 'target="_blank" rel="noopener"') ?><?php endif; ?><a class="tbtn wide" data-tb-pane href="<?= h($mayPerson ? sl_route('StaffProfile', ['user' => $one['id']]) : 'attendance.php?view=daily&staff=' . $one['id']) ?>"><?= $mayPerson ? 'Profile' : 'Attendance' ?></a></div></div></section><?php endif; ?>
<section class="pn mg-grow scr"><div class="ph in"><h2>Waiting for you</h2></div><div class="mg-rows"><?= $wait ?: mg_none('check', 'Nothing is waiting') ?></div><?php if ($away !== ''): ?><div class="ph in"><h2>Away today</h2><small style="color:var(--muted)"><?= h($d['awayNote']) ?></small></div><div class="mg-rows"><?= $away ?></div><?php endif; ?></section>
</div></div></main>
<?php else: ?>
<main class="tc"><section class="g">
<?= mg_card('Waiting for you', $wait ?: mg_none('check', 'Nothing is waiting'), 's5 p6') ?>
<?= mg_card('Branches', implode('', array_map(fn($b) => mg_row('warehouse', $b[0], $b[1] ? pa_n($b[1], 'person', 'people') : 'No staff linked yet', ['href' => $d['staffHub'], 'tone' => 'plain', 'right' => '<span class="rt"><b>' . sl_num($b[2] ?? $b[1]) . '</b></span>']), $d['branches'])) ?: mg_none('warehouse', 'No branches yet'), 's4 p6') ?>
<?= mg_card('Away today', $away ?: mg_none('calendar', 'Nobody on leave today'), 's3') ?>
</section></main>
<?php endif; ?>
