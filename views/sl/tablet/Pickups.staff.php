<?php
/**
 * T-HomePickups: the riders' day by the hour, what has no rider yet, and one pickup beside it. $d = sl_pickupsData()
 * (views/sl/data/pickups.php); the day grid reads the same table with the same branch rule, because $d pages by 25.
 * Any of the page's own filters (?filter=, ?q=, ?driver=, ?view=list) shows the list in place of the grid.
 * Actions: ajax/sl/pickup_ajax.php (driver, collected, received, refuse, cancel) and pickup_accept.php.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/views/sl/phone/_e.php';
require_once CDP_ROOT . '/views/sl/data/pickup_view.php';
require_once CDP_ROOT . '/views/sl/data/wh_phone.php';
$slPhone['nav'] = 'staff';
$slPhone['scripts'][] = 'dataJs/sl/tablet/ops.js';
$can = $d['can'];
$today = date('Y-m-d');
$day = is_string($_GET['day'] ?? null) && preg_match('/^\d{4}-\d\d-\d\d$/', $_GET['day']) && strtotime($_GET['day']) ? $_GET['day'] : ($d['when'] === 'tomorrow' ? date('Y-m-d', strtotime('+1 day')) : $today);
$asList = ($_GET['view'] ?? '') === 'list' || $d['q'] !== '' || isset($_GET['filter']) || isset($_GET['driver']) || isset($_GET['page']);
$load = function (string $where, array $b = [], int $max = 200) {
    $rs = sl_rows("SELECT a.order_id, a.order_prefix, a.order_no, a.order_datetime, a.sender_id, a.driver_id, a.status_courier, a.notes, s.sender_address, s.sender_city FROM cdb_add_order a LEFT JOIN cdb_address_shipments s ON s.order_track = CONCAT(a.order_prefix, a.order_no) WHERE a.is_pickup = 1 AND a.is_deleted = 0" . sl_opsScope('a') . " AND $where ORDER BY a.order_datetime, a.order_id LIMIT $max", $b);
    $us = sl_usersById(array_map(fn($r) => (int) $r->sender_id, $rs));
    return array_map(function ($r) use ($us) {
        $t = strtotime((string) $r->order_datetime); $stage = sl_pkStageOf((int) $r->status_courier); $open = in_array($stage, ['requested', 'scheduled'], true);
        $win = preg_match('/Window (\d\d):\d\d.(\d\d)/u', (string) $r->notes, $m) ? [(int) $m[1], max(1, (int) $m[2] - (int) $m[1])] : [(int) date('G', $t), 2];
        return ['id' => (int) $r->order_id, 'name' => sl_userName($us[(int) $r->sender_id] ?? null), 'area' => (string) ($r->sender_city ?: $r->sender_address), 'drv' => (int) $r->driver_id, 'h' => $win[0], 'len' => $win[1], 't' => $t, 'stage' => $stage, 'open' => $open, 'late' => $open && $t < time() - $win[1] * 3600];
    }, $rs);
};
$cal = $load('DATE(a.order_datetime) = :d', [':d' => $day]);
$none = array_values(array_filter($load('a.status_courier IN (1,14) AND COALESCE(a.driver_id, 0) = 0', [], 60), fn($r) => true));
$names = []; foreach ($d['driverList'] as $r) $names[(int) $r->id] = trim($r->fname . ' ' . $r->lname);
$rows = [];
foreach ($cal as $r) if ($r['drv'] > 0) $rows[$r['drv']][] = $r;
uasort($rows, fn($a, $b) => count($b) <=> count($a));
$busy = count($rows);
foreach ($names as $k => $x) $rows += [$k => []];
$miss = array_diff(array_keys($rows), array_keys($names));
foreach (sl_usersById($miss) as $k => $u) $names[(int) $k] = sl_userName($u);
$h0 = min(8, ...array_column($cal, 'h') ?: [8]); $h1 = max(18, ...array_map(fn($r) => min(24, $r['h'] + $r['len']), $cal) ?: [18]);
$next = null; foreach ($cal as $r) if ($r['open'] && !$r['late']) { $next = $r['id']; break; }
$tone = fn($r) => !$r['open'] ? ($r['stage'] === 'issues' ? 'r' : 'g') : ($r['late'] ? 'r' : ($r['id'] === $next ? 'n' : 'u'));
$sel = (int) ($_GET['id'] ?? 0) ?: ($asList ? ($d['rows'][0]['id'] ?? 0) : ($next ?? $cal[0]['id'] ?? $none[0]['id'] ?? 0));
$p = $sel ? sl_pickupViewData($user, new Core(), $sel) : ['missing' => true];
$done = count(array_filter($cal, fn($r) => !$r['open'] && $r['stage'] !== 'issues')); $left = count(array_filter($cal, fn($r) => $r['open']));
$first = fn($n) => explode(' ', (string) $n)[0];
$digits = fn($x) => preg_replace('/\D/', '', (string) $x);
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$dayUrl = fn($x) => sl_url(['day' => $x === $today ? null : $x, 'id' => null, 'view' => null, 'filter' => null, 'when' => null, 'q' => null, 'driver' => null, 'page' => null]);
$seg = '<nav class="op-seg" aria-label="Show">';
foreach ([[$dayUrl($today), 'Today', !$asList && $day === $today], [$dayUrl($tomorrow), 'Tomorrow', !$asList && $day === $tomorrow], [sl_url(['view' => 'list', 'day' => null, 'id' => null, 'when' => null]), 'List', $asList]] as [$u, $l, $on]) $seg .= '<a href="' . h($u) . '"' . ($on ? ' class="on" aria-current="true"' : '') . '>' . $l . '</a>';
$lists = [['In progress', ['filter' => 'active', 'when' => null, 'driver' => null]], ['No rider', ['filter' => 'active', 'when' => null, 'driver' => 'none']], ['Requested', ['filter' => 'requested', 'when' => null, 'driver' => null]], ['Not collected', ['filter' => 'issues', 'when' => null, 'driver' => null]], ['All', ['filter' => 'all', 'when' => null, 'driver' => null]]];
$noDrv = ($_GET['driver'] ?? '') === 'none';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/tablet/ops.css')) ?>">
<?= sl_tabletTop('Home pickups', $cal ? sl_num(count($cal)) . ($day === $today ? ' today' : ' on ' . date('j M', strtotime($day))) . ' · ' . sl_num($done) . ' collected, ' . sl_num($left) . ' to go' : 'None ' . ($day === $today ? 'today' : ($day === $tomorrow ? 'tomorrow' : 'on ' . date('j M', strtotime($day)))) . ' · ' . sl_num(count($none)) . ' without a rider', $seg . '</nav>' . ($d['canAdd'] ? '<a class="tbtn pri" href="' . h(sl_route('SchedulePickup')) . '"><i class="ic i-plus" aria-hidden="true"></i>Book pickup</a>' : '')) ?>
<main class="tc fit"><div class="op-home<?= $asList ? ' list' : '' ?>">
<?php if ($asList): ?>
<section class="pn tl op-hl" aria-label="Pickups" data-tb-part="list"><div class="top"><form method="get" action="<?= h(sl_route('Pickups')) ?>" role="search" data-tb-swap><input type="hidden" name="view" value="list"><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" aria-label="Find a pickup" placeholder="Name, number or address" autocomplete="off" enterkeyhint="search"></label></form>
<nav class="chips" aria-label="Show"><?php foreach ($lists as [$l, $x]): $on = $d['filter'] === $x['filter'] && $noDrv === ($x['driver'] === 'none') && $d['driver'] === 0; ?><a<?= $on ? ' class="on" aria-current="true"' : '' ?> href="<?= h(sl_url($x + ['page' => null, 'id' => null, 'view' => 'list'])) ?>" data-tb-swap><?= $l ?><?= $on ? '<em>' . sl_num($d['count']) . '</em>' : '' ?></a><?php endforeach; ?></nav></div>
<div class="rows" data-tb-scroll="rows"><?php foreach ($d['rows'] as $r): $on = $r['id'] === $sel; ?><a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['id' => $r['id'], 'view' => 'list'])) ?>" data-tb-swap><span class="av" aria-hidden="true"><?= h($r['ini']) ?></span><span class="tx"><b><?= h($r['name']) ?></b><small><?= h(implode(' · ', array_filter([$r['drv'] !== '' ? $r['drv'] : ($r['open'] ? 'No rider yet' : ''), $r['area']]))) ?></small></span><span class="rt"><span class="sl-pill <?= $r['late'] ? 'overdue' : h($r['cls']) ?>"><?= $r['late'] ? 'Late' : h($r['st']) ?></span><?= h($r['day'] . ' ' . $r['win']) ?></span></a><?php endforeach; ?>
<?php if (!$d['rows']): ?><div class="none"><i class="ic i-truck" aria-hidden="true"></i><b>No pickups here</b></div><?php endif; ?></div><?= sl_tabletPager((int) $d['count'], (int) $d['per'], (int) $d['page']) ?></section>
<?php else: ?>
<section class="pn clip op-hg" aria-label="Riders by the hour" data-tb-part="grid"><div class="ph in"><a class="mx-ib" href="<?= h($dayUrl(date('Y-m-d', strtotime($day . ' -1 day')))) ?>" aria-label="Day before"><i class="ic i-left" aria-hidden="true"></i></a><h2 style="flex:0 1 auto"><?= date('D j F', strtotime($day)) ?></h2><a class="mx-ib" href="<?= h($dayUrl(date('Y-m-d', strtotime($day . ' +1 day')))) ?>" aria-label="Day after"><i class="ic i-right" aria-hidden="true"></i></a><div class="op-key" style="margin-left:auto"><span><i class="g"></i>Collected</span><span><i class="a"></i>Next</span><span><i class="u"></i>Planned</span><span><i class="r"></i>Late</span></div></div>
<div class="op-grow" data-tb-scroll="grid"><div class="op-day" style="--n:<?= $h1 - $h0 ?>">
<div class="op-hr"><span></span><div><?php for ($h = $h0; $h < $h1; $h++): ?><small><?= str_pad((string) $h, 2, '0', STR_PAD_LEFT) ?></small><?php endfor; ?></div></div>
<?php foreach ($rows as $k => $js): ?><div class="op-hr<?= array_filter($js, fn($r) => $r['id'] === $sel) ? ' on' : '' ?>"><a class="op-who" href="<?= h(sl_route('Pickups', ['driver' => $k, 'filter' => 'all', 'view' => 'list'])) ?>"><span class="av" aria-hidden="true"><?= h(sl_initials($names[$k] ?? '')) ?></span><b><?= h($names[$k] ?? 'Rider') ?></b></a><div><?php foreach ($js as $r): ?><a class="op-job <?= $tone($r) ?><?= $r['id'] === $sel ? ' on' : '' ?>" style="grid-column:<?= $r['h'] - $h0 + 1 ?>/span <?= min($r['len'], $h1 - $r['h']) ?>" href="<?= h(sl_url(['id' => $r['id']])) ?>" data-tb-swap><b><?= h($first($r['name'])) ?></b><span><?= h($r['area'] ?: date('H:i', $r['t'])) ?></span></a><?php endforeach; ?></div></div><?php endforeach; ?>
<?php if ($day === $today && ($m = (date('G') * 60 + (int) date('i') - $h0 * 60) / (($h1 - $h0) * 60)) >= 0 && $m <= 1): ?><i class="op-line" style="--at:<?= round($m, 4) ?>" aria-hidden="true"></i><?php endif; ?></div>
<?php if (!$rows): ?><?= sl_tabNone('wheel', 'No riders yet', sl_phoneMayOpen(sl_route('InviteStaff')) ? 'Add rider' : '', sl_route('InviteStaff')) ?><?php endif; ?></div></section>
<section class="pn clip op-hn" aria-label="No rider yet" data-tb-part="none"><div class="ph in"><h2>No rider yet</h2><span style="color:var(--muted);font-size:14px"><?= sl_num(count($none)) ?> without a rider</span></div><div class="op-strip"><?php foreach ($none as $r): ?><a class="op-dash<?= $r['id'] === $sel ? ' on' : '' ?>" href="<?= h(sl_url(['id' => $r['id']])) ?>" data-tb-swap><span class="op-ti a"><i class="ic i-home" aria-hidden="true"></i></span><span class="tx"><b><?= h($r['name']) ?></b><small class="<?= $r['late'] ? 'dn' : '' ?>"><?= h(implode(' · ', array_filter([$r['area'], date('Y-m-d', $r['t']) === $today ? date('H:i', $r['t']) : date('j M H:i', $r['t'])]))) ?></small></span></a><?php endforeach; ?>
<?php if (!$none): ?><p style="color:var(--muted);font-size:15px;padding:6px 4px 10px">Every pickup has a rider</p><?php endif; ?></div></section>
<?php endif; ?>
<section class="pn op-hd op-prt" aria-label="Pickup" data-tb-part="detail">
<?php if (!empty($p['missing'])): ?><div class="none" style="flex:1"><i class="ic i-truck" aria-hidden="true"></i><b>No pickup chosen</b></div>
<?php else: $canCol = $can['collect'] && in_array($p['stage'], ['requested', 'scheduled'], true); $canRec = $can['receive'] && $p['stage'] === 'collected'; $acc = $p['stage'] === 'requested' && $can['accept']; $open = in_array($p['stage'], ['requested', 'scheduled'], true); $to = $p['addr'] !== '—' ? $p['addr'] : ''; ?>
<div class="op-grow"><div class="op-in"><div class="rowx"><button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the list"><i class="ic i-left" aria-hidden="true"></i></button><span class="tx"><b style="font-size:20px"><?= h($p['contact']) ?></b><small><span class="mono"><?= h($p['trk']) ?></span><?= $p['phone'] !== '' ? ' · ' . h($p['phone']) : '' ?></small></span><span class="sl-pill <?= h($p['cls']) ?>"><?= h($p['st']) ?></span></div>
<div class="kv"><div><small>Day</small><b><?= h($p['day'] ?: $p['date']) ?></b></div><div><small>Time</small><b><?= h($p['win']) ?></b></div><div><small>Items</small><b><?= $p['nItems'] ? sl_num($p['nItems']) : 'Not listed' ?></b></div><div><small>Weight</small><b><?= h($p['kg'] ?: 'Not weighed') ?></b></div></div>
<?php if ($to !== ''): ?><a class="note" href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= h(rawurlencode($to)) ?>" data-maps-dest="<?= h($to) ?>" target="_blank" rel="noopener"><i class="ic i-pin" aria-hidden="true"></i><span style="flex:1"><b><?= h($to) ?></b><?= $p['notes'] !== '' ? '<br>' . h($p['notes']) : '' ?></span></a><?php elseif ($p['notes'] !== ''): ?><div class="note"><i class="ic i-note" aria-hidden="true"></i><span><?= h($p['notes']) ?></span></div><?php endif; ?>
<div class="rowx"><span class="av" style="width:44px;height:44px" aria-hidden="true"><?= $p['driver'] ? h($p['driver']['ini']) : '<i class="ic i-wheel"></i>' ?></span><span class="tx"><b><?= h($p['driver']['name'] ?? 'No rider yet') ?></b><small><?= h($p['driver'] ? ($p['driver']['veh'] ?: $p['driver']['phone']) : '') ?></small></span><?php if ($open && $can['driver'] && $d['driverList']): ?><button type="button" class="tbtn" data-sheet="assign" aria-haspopup="dialog"><?= $p['driver'] ? 'Change rider' : 'Assign rider' ?></button><?php endif; ?></div>
<?php if ($p['cancelled']): ?><div class="note bad"><i class="ic i-alert" aria-hidden="true"></i><span><?= h($p['cancelNote'] !== '' ? $p['cancelNote'] : 'Not collected') ?></span></div><?php else: ?>
<div class="stp"><?php foreach ($p['steps'] as $s): ?><div class="<?= ['done' => 'ok', 'cur' => 'now'][$s['cls']] ?? '' ?>"><i><i class="ic ic-sm i-<?= $s['cls'] === 'done' ? 'check' : (['Requested' => 'inbox', 'Scheduled' => 'calendar', 'Collected' => 'truck', 'Received' => 'warehouse'][$s['label']] ?? 'clock') ?>" aria-hidden="true"></i></i><span><b><?= h($s['label'] === 'Received' ? 'At the warehouse' : $s['label']) ?></b></span><span><?= h($s['when']) ?></span></div><?php endforeach; ?></div><?php endif; ?>
<?php if ($p['items']): ?><div><?php foreach ($p['items'] as $it): ?><div class="lr" style="padding-left:0;padding-right:0"><span class="tx"><b><?= h($it['desc'] ?: 'Parcel') ?></b></span><span class="rt"><?= h(($it['kg'] !== '' ? $it['kg'] : '') . ((int) $it['qty'] > 1 ? ($it['kg'] !== '' ? ' · ' : '') . (int) $it['qty'] . ' pieces' : '')) ?></span></div><?php endforeach; ?></div><?php endif; ?></div></div>
<div class="foot"><?php if ($p['phone'] !== ''): ?><a class="mx-ib" href="tel:<?= h($digits($p['phone'])) ?>" aria-label="Call <?= h($p['contact']) ?>"><i class="ic i-phone" aria-hidden="true"></i></a><a class="mx-ib" href="https://wa.me/<?= h($digits($p['phone'])) ?>" target="_blank" rel="noopener" aria-label="WhatsApp <?= h($p['contact']) ?>"><i class="ic i-whatsapp" aria-hidden="true"></i></a><?php endif; ?><button type="button" class="mx-ib" data-sheet="more" aria-haspopup="dialog" aria-label="More actions"><i class="ic i-more" aria-hidden="true"></i></button>
<?php if ($acc): ?><a class="tbtn pri" style="flex:1" href="pickup_accept.php?id=<?= $sel ?>">Accept</a><?php elseif ($canCol): ?><button type="button" class="tbtn pri" style="flex:1" data-sheet="dlg-col" aria-haspopup="dialog">Mark collected</button><?php elseif ($canRec): ?><button type="button" class="tbtn pri" style="flex:1" data-sheet="dlg-rec" aria-haspopup="dialog">Receive at warehouse</button><?php else: ?><a class="tbtn" style="flex:1" href="courier_view.php?id=<?= $sel ?>">Open shipment</a><?php endif; ?></div>
<?php
$form = fn(string $op, string $in, string $go, string $cls = 'pri') => '<form data-sl-form data-sl-reload action="ajax/sl/pickup_ajax.php" method="post" class="op-fm"><input type="hidden" name="op" value="' . $op . '"><input type="hidden" name="id" value="' . $sel . '">' . $in . '<button type="submit" class="tbtn wide ' . $cls . '">' . $go . '</button></form>';
if ($open && $can['driver']) { $o = ''; foreach ($d['driverList'] as $dr) { $nm = trim($dr->fname . ' ' . $dr->lname); $c = count(array_filter($rows[(int) $dr->id] ?? [], fn($r) => $r['open'])); $o .= '<label class="lr op-rad"><input type="radio" name="driver_id" value="' . (int) $dr->id . '" required><span class="av" aria-hidden="true">' . h(sl_initials($nm)) . '</span><span class="tx"><b>' . h($nm) . '</b><small>' . ($c ? $c . ' to collect ' . ($day === $today ? 'today' : 'that day') : 'Free ' . ($day === $today ? 'today' : 'that day')) . '</small></span></label>'; } sl_phoneSheet('assign', 'Rider for ' . $first($p['contact']), $form('driver', '<div>' . $o . '</div>', 'Give this pickup')); }
if ($canCol) sl_phoneSheet('dlg-col', 'Mark collected', $form('collected', '<label class="fld"><span>Who handed it over?</span><input name="person" value="' . h($p['contact']) . '" maxlength="150" required autocomplete="off"></label>', 'Mark collected'));
if ($canRec) { $b = '<option value="">No bay yet</option>'; foreach (sl_wpBays() as $x) $b .= '<option>' . h($x) . '</option>'; sl_phoneSheet('dlg-rec', 'Receive at the warehouse', $form('received', '<label class="fld"><span>Bay</span><select name="bay">' . $b . '</select></label>', 'Receive')); }
if ($p['canCancel']) sl_phoneSheet('dlg-cancel', 'Cancel ' . $p['trk'] . '?', $form('cancel', '<label class="fld"><span>Why?</span><input name="reason" maxlength="500" required autocomplete="off" placeholder="Customer asked for another day"></label>', 'Cancel the pickup', 'red'));
$rowsM = sl_phoneMayRows([
    ['icon' => 'box', 'label' => 'Open shipment', 'href' => 'courier_view.php?id=' . $sel],
    $canCol && $acc ? ['icon' => 'check', 'label' => 'Mark collected', 'attrs' => 'data-sheet="dlg-col"'] : null,
    $p['canLabel'] ? ['icon' => 'print', 'label' => 'Print label', 'href' => 'shipping_label.php?id=' . $sel] : null,
    $p['canReceipt'] ? ['icon' => 'receipt', 'label' => 'Invoice', 'href' => 'print_invoice_package.php?type=air&id=' . $sel] : null,
    $can['driver'] ? ['icon' => 'wheel', 'label' => 'Dispatch board', 'href' => sl_route('RiderDispatch')] : null,
    $p['stage'] === 'requested' && $can['refuse'] ? ['icon' => 'ban', 'label' => 'Refuse the pickup', 'attrs' => 'data-sl-action="ajax/sl/pickup_ajax.php" data-p-op="refuse" data-p-id="' . $sel . '" data-sl-confirm="Refuse pickup ' . h($p['trk']) . '?" data-sl-reload'] : null,
    $p['canCancel'] ? ['icon' => 'x', 'label' => 'Cancel the pickup', 'attrs' => 'data-sheet="dlg-cancel"'] : null,
]);
sl_phoneSheet('more', 'More actions', implode('', array_map('sl_phoneSheetRow', $rowsM)));
endif; ?></section>
</div></main>
