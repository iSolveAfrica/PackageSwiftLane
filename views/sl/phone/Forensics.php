<?php
/**
 * M-Forensics: the integrity score, what to look at, when changes happen, and every tab of the web page: trace, checks,
 * days, people, customers, all events and a written question. $d: views/sl/data/forensics.php. Read only.
 */
require_once CDP_ROOT . '/views/sl/data/phone_admin.php';
require_once __DIR__ . '/_l.php';
$slPhone['nav'] = 'staff';
$slPhone['tab'] = 'Controls';
$slPhone['scripts'][] = 'dataJs/sl/phone/admin.js';
$tab = $d['tab'];
$span = ['from' => $d['from'], 'to' => $d['to']];
$fu = fn(array $p) => h('forensics.php?' . http_build_query(array_filter($p + $span, fn($v) => $v !== '' && $v !== null)));
$fur = fn(array $p) => 'forensics.php?' . http_build_query(array_filter($p + $span, fn($v) => $v !== '' && $v !== null));
$period = $d['from'] === $d['to'] ? sl_date($d['from'], 'D j M') : sl_date($d['from'], 'j M') . ' to ' . sl_date($d['to'], 'j M');
$sevPill = ['bad' => ['Serious', 'overdue'], 'warn' => ['Check', 'onway'], 'info' => ['Note', 'plain']];
$icons = ['ghost' => 'hash', 'refused' => 'x', 'hidden' => 'eye', 'dupes' => 'layers', 'deletes' => 'trash', 'orphanprint' => 'print', 'regress' => 'reply', 'skipcode' => 'key', 'unpaid' => 'receipt', 'afterhours' => 'clock', 'burst' => 'activity'];
$noun = ['overview' => 'Forensics', 'trace' => 'Trace a package', 'integrity' => 'Checks', 'days' => 'Days', 'staff' => 'People', 'customers' => 'Customers', 'explorer' => 'All events', 'ask' => 'Ask a question'];
$finMoney = cdp_financeEnabled();
$back = 'forensics.php';
$sub = $period;
if ($tab === 'overview') $back = pa_isManager() ? 'admin_controls.php' : sl_route('Main');
if ($tab === 'trace' && ($d['q'] !== '' || $d['rec'])) $back = 'forensics.php?tab=trace';
if ($tab === 'staff' && $d['uid']) { $back = $fur(['tab' => 'staff']); }
if ($tab === 'customers' && $d['c']) { $back = $fur(['tab' => 'customers', 'q' => $d['q']]); }
if ($tab === 'integrity' && isset($_GET['f'])) $back = $fur(['tab' => 'integrity']);
if ($tab === 'days' && isset($_GET['day'])) { $back = $fur(['tab' => 'days']); $sub = sl_date($d['day'], 'l j M Y'); }
if ($tab === 'trace') $sub = $d['rec']['trk'] ?? '';
$rows = [];
foreach (['integrity' => 'shield', 'days' => 'calendar', 'customers' => 'user', 'explorer' => 'filter', 'ask' => 'ai'] as $t => $ic) if ($t !== $tab) $rows[] = ['icon' => $ic, 'label' => $noun[$t], 'href' => $fur(['tab' => $t])];
if (in_array($tab, ['integrity', 'days', 'explorer'], true) && $d['canExport']) $rows[] = ['icon' => 'download', 'label' => 'Export this list', 'sub' => 'Spreadsheet', 'href' => $fur(['tab' => $tab, 'export' => 'csv'] + array_intersect_key($_GET, array_flip(['q', 'uid', 'tone', 'kind', 'src', 'day'])))];

$periodSheet = '<div class="v2-shb"><section class="mx-card mx-list">';
$keep = array_intersect_key($_GET, array_flip(['q', 'uid', 'cid', 'f', 'tone', 'kind']));
foreach ($d['presets'] as $l => [$a, $b]) $periodSheet .= sl_lRow('calendar', $l, $a === $b ? sl_date($a, 'D j M') : sl_date($a, 'j M') . ' to ' . sl_date($b, 'j M'), 'forensics.php?' . http_build_query(['tab' => $tab, 'from' => $a, 'to' => $b] + $keep), $a === $d['from'] && $b === $d['to'] ? ['Chosen', 'delivered'] : null);
$periodSheet .= '</section><form action="forensics.php" method="get" class="lx-form"><input type="hidden" name="tab" value="' . h($tab) . '">';
foreach ($keep as $k => $v) if (is_scalar($v)) $periodSheet .= '<input type="hidden" name="' . h($k) . '" value="' . h($v) . '">';
$periodSheet .= '<div class="lx-2">' . sl_gIn('From', 'from', 'date', $d['from']) . sl_gIn('To', 'to', 'date', $d['to']) . '</div><div class="mx-btns"><button type="submit" class="mx-btn">Show this period</button></div></form></div>';
if ($tab !== 'trace' && $tab !== 'ask') sl_phoneSheet('fx-period', 'Period', $periodSheet);
$periodRow = '<section class="mx-card mx-list"><button type="button" class="mx-row" data-sheet="fx-period" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-calendar" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($period) . '</b><small>' . h(pa_n((int) $d['days'], 'day')) . ' · change the period</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></button></section>';

/** One row of a check: the first readable fields, with a link to the record when the check knows it. */
$findRow = function (array $f, array $r, string $ic) {
    $cols = array_keys($f['cols']);
    $v = fn($k) => is_scalar($r[$k] ?? '') ? trim((string) ($r[$k] ?? '')) : '';
    $head = '';
    foreach (['number', 'record', 'what', 'page', 'by'] as $k) if (isset($f['cols'][$k]) && $v($k) !== '') { $head = $k; break; }
    if ($head === '') $head = $cols[0];
    $s = [];
    foreach ($cols as $k) {
        if ($k === $head || $v($k) === '') continue;
        $t = in_array($k, ['at', 'start', 'last'], true) ? sl_date($v($k), 'D j M H:i') : $v($k);
        $s[] = in_array($k, ['at', 'start', 'by', 'to', 'customer', 'what', 'cause', 'why', 'reason', 'user'], true) ? $t : $f['cols'][$k] . ' ' . $t;
    }
    $href = '';
    if (!empty($f['link']) && !empty($r[$f['link'][2]])) $href = fx_traceHref((string) $r[$f['link'][1]], (int) $r[$f['link'][2]]);
    elseif ($v('number') !== '') $href = 'forensics.php?tab=trace&q=' . rawurlencode($v('number'));
    $t = sl_lText($v($head));
    return sl_lRow($ic, $t !== '' ? mb_strtoupper(mb_substr($t, 0, 1)) . mb_substr($t, 1) : 'Entry', mb_strimwidth(sl_lText(implode(' · ', $s)), 0, 220, '…'), $href, null, null, $head === 'number');
};
?>
<?= sl_lTop($tab === 'staff' && !empty($d['p']) ? $d['p']['name'] : ($tab === 'customers' && !empty($d['c']) ? $d['c']['name'] : $noun[$tab]), $sub, $back, $rows) ?>
<main class="mx-body">
<?php if ($tab === 'overview'): $serious = 0; foreach ($d['findings'] as $f) if ($f['sev'] === 'bad') $serious += (int) $f['n']; $look = $d['sev']['bad'] + $d['sev']['warn']; ?>
<section class="mx-k c2">
<?= sl_gKpi('shield', 'Integrity score', sl_num($d['health']), ['note' => 'of 100', 'tone' => $d['health'] >= 80 ? 'up' : ($d['health'] >= 50 ? 'warn' : 'down')]) ?>
<?= sl_gKpi('alert', 'To look at', sl_num($look), ['note' => $d['sev']['bad'] ? sl_num($d['sev']['bad']) . ' serious' : 'none serious', 'tone' => $look ? 'warn' : 'up', 'href' => $fur(['tab' => 'integrity'])]) ?>
</section>
<?php if ($d['findings']): ?>
<section class="mx-card mx-list">
<?php $sorted = $d['findings']; usort($sorted, fn($a, $b) => array_search($a['sev'], ['bad', 'warn', 'info']) <=> array_search($b['sev'], ['bad', 'warn', 'info'])); $sorted = array_values(array_filter($sorted, fn($f) => $f['n'] > 0)); foreach (array_slice($sorted, 0, 6) as $f) echo sl_lRow($icons[$f['key']] ?? 'alert', $f['title'], pa_n((int) $f['n'], 'case'), $fur(['tab' => 'integrity', 'f' => $f['key']]), $sevPill[$f['sev']] ?? $sevPill['info']); ?>
</section>
<?php if (count($sorted) > 6): ?><div class="mx-btns"><a class="mx-btn sec" href="<?= $fu(['tab' => 'integrity']) ?>">See all <?= count($sorted) ?> checks with cases</a></div><?php endif; ?>
<?php else: ?><section class="mx-card"><?= sl_mxEmpty('check', 'Nothing to look at', 'Every check came back clean for this period.') ?></section><?php endif; ?>
<?= sl_lAi('Mr. GEE’s summary', 'What happened in this period, and where to start.', ['scope' => 'period'] + $span) ?>
<?php
$hh = range(7, 18); $hmax = 1; $top = [];
for ($w = 1; $w <= 7; $w++) foreach ($hh as $x) $hmax = max($hmax, (int) ($d['heat'][$w][$x] ?? 0));
$heat = '';
foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $i => $l) {
    if ($i === 6 && !array_sum($d['heat'][7] ?? [])) continue;
    $heat .= '<span>' . $l . '</span>';
    foreach ($hh as $x) { $n = (int) ($d['heat'][$i + 1][$x] ?? 0); $heat .= '<i class="h' . ($n ? max(1, (int) ceil(sqrt($n / $hmax) * 3)) : 0) . '"></i>'; $top[$l . ' ' . $x . ':00'] = $n; }
}
arsort($top);
if (reset($top)): ?>
<?= sl_gSec('When changes happen', 'busiest ' . array_key_first($top)) ?>
<section class="mx-card v2-heat" role="img" aria-label="<?= h('Busiest: ' . implode(', ', array_keys(array_slice(array_filter($top), 0, 3)))) ?>"><?= $heat ?><span></span><?php foreach ($hh as $x) echo '<span>' . ($x % 2 ? $x : '') . '</span>'; ?></section>
<?php endif; ?>
<?= $periodRow ?>
<section class="mx-card mx-list">
<?= sl_lRow('track', 'Trace a package', 'Every scan, edit and message', pa_mayNumbers($GLOBALS['user']) ? 'package_forensics.php' : 'forensics.php?tab=trace') ?>
<?= sl_lRow('users', 'People', 'Who changed what', $fur(['tab' => 'staff'])) ?>
<?= sl_lRow('calendar', 'Days', 'One day, hour by hour', $fur(['tab' => 'days'])) ?>
<?= sl_lRow('filter', 'All events', sl_num($d['total']) . ' in this period', $fur(['tab' => 'explorer'])) ?>
</section>

<?php elseif ($tab === 'trace'): ?>
<?= sl_lSearch('forensics.php', 'Tracking number, locker or name', $d['q'], ['tab' => 'trace']) ?>
<?php if ($d['rec']): ?><?= sl_lTrace($d, true) ?>
<?php elseif ($d['results']): ?><?= sl_gSec(pa_n(count($d['results']), 'record')) ?><?= sl_lFound($d['results'], fn($r) => fx_traceHref($r['t'], (int) $r['id']) . '&q=' . rawurlencode($d['q'])) ?>
<?php elseif ($d['q'] !== '' && $d['ghosts']): $g = $d['ghosts'][0]; ?><div class="mx-ban bad"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>This number was handed out on <?= h(sl_date($g['at'], 'D j M Y') . ' at ' . sl_date($g['at'], 'H:i')) ?>, but nothing was saved under it.</span></div>
<?php elseif ($d['q'] !== ''): ?><section class="mx-card"><?= sl_mxEmpty('search', 'Nothing found', 'No parcel, load or customer matches. Check it, or type only the digits.') ?></section>
<?php else: ?><section class="mx-card"><?= sl_mxEmpty('track', 'Which package?', 'Type a tracking number, a store tracking number, a locker number or a customer’s name.') ?></section><?php endif; ?>

<?php elseif ($tab === 'integrity'): $key = (string) ($_GET['f'] ?? ''); if (isset($d['find'][$key])): $f = $d['find'][$key]; ?>
<?php [$w, $cl] = $sevPill[$f['sev']] ?? $sevPill['info']; ?>
<section class="mx-card mx-list"><?= sl_lRow($icons[$key] ?? 'alert', $f['title'], $f['why'], '', [$f['rows'] ? $w : 'Clean', $f['rows'] ? $cl : 'delivered']) ?></section>
<?php if ($f['rows']): ?>
<?= sl_gSec(pa_n(count($f['rows']), 'case'), count($f['rows']) > 60 ? 'first 60' : '') ?>
<section class="mx-card mx-list"><?php foreach (array_slice($f['rows'], 0, 60) as $r) echo $findRow($f, $r, $icons[$key] ?? 'alert'); ?></section>
<?= sl_lAi('Mr. GEE’s summary', 'What these cases have in common, and who to ask.', ['scope' => 'finding', 'key' => $key] + $span) ?>
<?php else: ?><section class="mx-card"><?= sl_mxEmpty('check', 'Clean', 'No case in this period.') ?></section><?php endif; ?>
<?php else: ?>
<section class="mx-k c2"><?= sl_gKpi('shield', 'Integrity score', sl_num($d['score']['health']), ['note' => 'of 100', 'tone' => $d['score']['health'] >= 80 ? 'up' : 'warn']) ?><?= sl_gKpi('alert', 'Serious', sl_num($d['score']['counts']['bad'] ?? 0), ['note' => sl_num($d['score']['counts']['warn'] ?? 0) . ' to check']) ?></section>
<?= $periodRow ?>
<section class="mx-card mx-list"><?php foreach ($d['find'] as $k => $f) { $n = count($f['rows']); echo sl_lRow($icons[$k] ?? 'shield', $f['title'], $n ? pa_n($n, 'case') : 'No case', $fur(['tab' => 'integrity', 'f' => $k]), $n ? ($sevPill[$f['sev']] ?? $sevPill['info']) : ['Clean', 'delivered']); } ?></section>
<?php endif; ?>

<?php elseif ($tab === 'days'): ?>
<?php if (!isset($_GET['day'])): ?>
<?= $periodRow ?>
<section class="mx-card mx-list"><?php foreach (array_slice(array_reverse($d['cal']), 0, 62) as $c) echo sl_lRow('calendar', sl_date($c['d'], 'l j M'), $c['n'] ? pa_n((int) $c['n'], 'event') . ' · ' . pa_n((int) $c['rec'], 'new parcel') : 'Quiet', $c['n'] ? $fur(['tab' => 'days', 'day' => $c['d']]) : '', $c['bad'] ? [sl_num($c['bad']) . ' to check', 'onway'] : null); ?></section>
<?php else: $dh = array_filter($d['dayHours']); $peak = $dh ? array_search(max($dh), $d['dayHours']) : null; $cases = array_sum(array_map(fn($f) => count($f['rows']), $d['dayFind'])); ?>
<section class="mx-k c2">
<?= sl_gKpi('activity', sl_date($d['day'], 'D j M'), sl_num(count($d['dayEvents'])), ['note' => $peak !== null ? 'events, most at ' . $peak . ':00' : 'events', 'spark' => $d['dayHours']]) ?>
<?= sl_gKpi('alert', 'Cases', sl_num($cases), ['note' => $cases ? 'found by the checks' : 'all clean', 'tone' => $cases ? 'warn' : 'up']) ?>
</section>
<?php foreach ($d['dayFind'] as $k => $f) if ($f['rows']) $df[] = sl_lRow($icons[$k] ?? 'alert', $f['title'], pa_n(count($f['rows']), 'case'), 'forensics.php?tab=integrity&f=' . $k . '&from=' . $d['day'] . '&to=' . $d['day'], $sevPill[$f['sev']] ?? $sevPill['info']); if (!empty($df)): ?><section class="mx-card mx-list"><?= implode('', $df) ?></section><?php endif; ?>
<?= sl_lAi('Mr. GEE’s summary', 'What happened on this day.', ['scope' => 'day', 'day' => $d['day']]) ?>
<?php if ($d['dayStaff']): $sm = max(1, max(array_column($d['dayStaff'], 'n'))); ?><?= sl_gSec('Who worked', 'events') ?><?= sl_lMeters(array_map(fn($x) => [$x['name'], $x['n'] / $sm * 100, sl_num($x['n'])], array_slice(array_values($d['dayStaff']), 0, 8))) ?><?php endif; ?>
<?= sl_gSec('Events') ?><?= sl_lEvents($d['dayEvents'], 60, true) ?>
<?php endif; ?>

<?php elseif ($tab === 'staff'): if ($d['uid'] && !empty($d['p'])): $p = $d['p']; $me = $p['me']; ?>
<section class="mx-k c2">
<?= sl_gKpi('activity', 'Actions', sl_num(count($p['events'])), ['note' => $period, 'spark' => array_column($d['bars'], 'n')]) ?>
<?= sl_gKpi('clock', 'Out of hours', sl_num($me['late']), ['note' => '22:00 to 06:00', 'tone' => $me['late'] ? 'warn' : 'up']) ?>
</section>
<section class="mx-card mx-kv"><?= sl_gKv('shield', 'Role', h($p['role'])) . sl_gKv('user', 'Account', h($p['active'] ? 'Active' : 'Switched off')) . sl_gKv('box', 'Parcels entered', sl_num($p['created'])) . sl_gKv('edit', 'Edits', sl_num($me['update'])) . sl_gKv('route', 'Status changes', sl_num($me['status'])) . sl_gKv('key', 'Hand-outs', sl_num($me['handover'])) . sl_gKv('trash', 'Deletions', sl_num($me['delete'])) . sl_gKv('monitor', 'Internet addresses', h($p['ips'] ? implode(', ', array_slice(array_column($p['ips'], 'ip'), 0, 3)) . (count($p['ips']) > 3 ? ' and ' . (count($p['ips']) - 3) . ' more' : '') : 'None recorded')) ?></section>
<?= sl_lAi('Mr. GEE’s summary', 'What this person did in the period.', ['scope' => 'staff', 'uid' => (int) $p['uid']] + $span) ?>
<?= sl_gSec('Events') ?><?= sl_lEvents($p['events'], 60, true) ?>
<?php else: ?>
<?= $periodRow ?>
<div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" aria-label="Find a person" placeholder="Find a person" autocomplete="off" data-v2-filter="#fx-people" data-v2-none="#fx-none"></label></div>
<section class="mx-card mx-list" id="fx-people">
<?php $seen = []; foreach ($d['board'] as $x) { $seen[(int) $x['uid']] = 1; $nm = sl_lText($x['name']); echo sl_lRow('user', $nm, pa_n((int) $x['n'], 'action') . ($x['delete'] ? ' · ' . pa_n((int) $x['delete'], 'deletion') : '') . ' · last ' . sl_date($x['last'], 'D H:i'), $fur(['tab' => 'staff', 'uid' => (int) $x['uid']]), $x['late'] ? [sl_num($x['late']) . ' late', 'onway'] : null, $nm); }
foreach ($d['idle'] as $x) echo sl_lRow('user', $x['name'], $x['role'] . ' · nothing recorded', $fur(['tab' => 'staff', 'uid' => (int) $x['id']]), null, $x['name']); ?>
</section>
<section class="mx-card" id="fx-none" hidden><?= sl_mxEmpty('search', 'Nobody with that name', 'Try another part of the name.') ?></section>
<?php endif; ?>

<?php elseif ($tab === 'customers'): if ($d['c']): $c = $d['c']; ?>
<section class="mx-k c2"><?= sl_gKpi('box', 'Records', sl_num(count($c['records'])), ['note' => 'all time']) ?><?php if ($finMoney): ?><?= sl_gKpi('receipt', 'Billed', sl_money($c['billed']), ['note' => 'paid ' . sl_money($c['paid'])]) ?><?php else: ?><?= sl_gKpi('activity', 'Events', sl_num(count($c['events'])), ['note' => $period]) ?><?php endif; ?></section>
<section class="mx-card mx-kv"><?= sl_gKv('hash', 'Locker', h($c['locker'] ?: 'None')) . sl_gKv('phone', 'Phone', h($c['phone'] ?: 'None')) . sl_gKv('mail', 'Email', h($c['email'] ?: 'None')) ?></section>
<?= sl_lAi('Mr. GEE’s summary', 'What happened with this customer.', ['scope' => 'customer', 'cid' => (int) $c['id']] + $span) ?>
<?php if ($c['records']): ?><?= sl_gSec('Parcels', count($c['records']) > 20 ? 'newest 20' : '') ?><section class="mx-card mx-list"><?php foreach (array_slice($c['records'], 0, 20) as $r) echo sl_lRow(['sea' => 'ship', 'pickup' => 'scooter'][$r['t']] ?? 'plane', $r['trk'], $r['status'] . ' · ' . sl_date($r['at'], 'j M Y'), fx_traceHref($r['t'], (int) $r['id']), null, null, true); ?></section><?php endif; ?>
<?= sl_gSec('Events') ?><?= sl_lEvents($c['events'], 40, true) ?>
<?php else: ?>
<?= sl_lSearch('forensics.php', 'Name, locker, phone or email', $d['q'], ['tab' => 'customers'] + $span) ?>
<?php if ($d['list']): ?><section class="mx-card mx-list"><?php foreach ($d['list'] as $x) echo sl_lRow('user', $x['name'], implode(' · ', array_filter([$x['locker'], $x['phone'], $x['email']])), $fur(['tab' => 'customers', 'cid' => (int) $x['id'], 'q' => $d['q']])); ?></section>
<?php else: ?><section class="mx-card"><?= sl_mxEmpty('user', $d['q'] !== '' ? 'Nobody found' : 'Which customer?', $d['q'] !== '' ? 'Try another part of the name or number.' : 'Search to see every parcel, change and message of one customer.') ?></section><?php endif; ?>
<?php endif; ?>

<?php elseif ($tab === 'explorer'): $f = $d['f']; $pages = max(1, (int) ceil($d['count'] / $d['per'])); $pq = ['tab' => 'explorer', 'q' => $f['q'], 'uid' => $f['uid'] ?: '', 'tone' => $f['tone'], 'kind' => $f['kind'], 'src' => $f['src']]; $nf = (int) ($f['uid'] > 0) + (int) ($f['tone'] !== '') + count($f['src']); ?>
<?= sl_lSearch('forensics.php', 'Search the events', $f['q'], array_filter(['tab' => 'explorer', 'uid' => $f['uid'] ?: '', 'tone' => $f['tone']] + $span)) ?>
<?= $periodRow ?>
<details class="mx-card lx-ftr"<?= $nf ? ' open' : '' ?>><summary>Filter<?= $nf ? ' · ' . $nf . ' on' : '' ?><i class="ic ic-sm i-down" aria-hidden="true"></i></summary>
<form action="forensics.php" method="get" class="lx-in" novalidate><input type="hidden" name="tab" value="explorer"><input type="hidden" name="q" value="<?= h($f['q']) ?>"><input type="hidden" name="from" value="<?= h($d['from']) ?>"><input type="hidden" name="to" value="<?= h($d['to']) ?>">
<?php $so = []; foreach ($d['sources'] as $k => $s) if ($s['ready'] && ($finMoney || $k !== 'payment')) $so[$k] = $s['label']; $po = []; foreach ($d['people'] as $x) $po[(int) $x['id']] = $x['name']; ?>
<?= sl_gSel('Kind of record', 'src[]', $so, $f['src'][0] ?? '', 'Everything') ?>
<?= sl_gSel('Person', 'uid', $po, $f['uid'] ?: '', 'Everyone') ?>
<?= sl_gSel('How serious', 'tone', ['bad' => 'Serious', 'warn' => 'To check', 'ok' => 'Done well', 'info' => 'Information'], $f['tone'], 'All') ?>
<div class="mx-btns"><button type="submit" class="mx-btn">Show these</button><?php if ($nf): ?><a class="mx-btn sec" href="<?= $fu(['tab' => 'explorer']) ?>">Clear the filter</a><?php endif; ?></div></form></details>
<?= sl_gSec(pa_n((int) $d['count'], 'event'), $pages > 1 ? 'page ' . $d['page'] . ' of ' . $pages : '') ?>
<?= sl_lEvents($d['rows'], (int) $d['per'], true) ?>
<?php if ($pages > 1): ?><div class="lx-2"><?php if ($d['page'] > 1): ?><a class="mx-btn sec" href="<?= $fu($pq + ['page' => $d['page'] - 1]) ?>">Newer</a><?php else: ?><span></span><?php endif; ?><?php if ($d['page'] < $pages): ?><a class="mx-btn sec" href="<?= $fu($pq + ['page' => $d['page'] + 1]) ?>">Older</a><?php endif; ?></div><?php endif; ?>

<?php else: ?>
<?php if (!$d['aiReady']): ?><div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span>No AI model is connected, so the answer is counted from the records.</span></div><?php endif; ?>
<form class="mx-card lx-in" data-lx-ask="<?= h(json_encode(['scope' => 'period'] + $span)) ?>">
<?= sl_gIn('Your question about ' . $period, 'q', 'area', '', 'rows="3" maxlength="600" placeholder="Who changed prices after hours?"') ?>
<button type="submit" class="mx-btn">Ask</button></form>
<section class="mx-card lx-in lx-ans" id="lx-ai" aria-live="polite" hidden></section>
<?php endif; ?>
<p class="mx-note">Read only. Nothing here can change a record.</p>
</main>
