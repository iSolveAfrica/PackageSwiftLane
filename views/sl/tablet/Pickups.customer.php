<?php
/**
 * T-CPickups, a rider comes to them (pickup_list.php, customer): their requests and the chosen one (sel = order ID).
 * $d = sl_pickupsData(); the request itself, its code and cancelling are pickup_view.php and pickup_add.php.
 */
include __DIR__ . '/_cust.php';
require_once CDP_ROOT . '/views/sl/data/pickup_view.php';
global $user, $core;
$slPhone['tab'] = 'Parcels';
$rows = (array) $d['rows'];
$pipe = array_column((array) $d['pipe'], 'n', 'k');
$f = (string) $d['filter'];
$open = ($pipe['requested'] ?? 0) + ($pipe['scheduled'] ?? 0);
$ids = array_column($rows, 'id');
$sel = (int) ($_GET['sel'] ?? 0) ?: (int) ($ids[0] ?? 0);
$r = null;
foreach ($rows as $x) if ($x['id'] === $sel) $r = $x;
$what = sl_cuWhat(array_map(fn($i) => 'a' . $i, $ids));
$pill = fn(array $x) => $x['late'] || $x['stage'] === 'issues' ? 'overdue' : (in_array($x['stage'], ['warehouse', 'shipped'], true) ? 'delivered' : ($x['stage'] === 'requested' ? 'pending' : 'transit'));
$tabs = [['active', 'Coming up', $open + ($pipe['collected'] ?? 0)], ['requested', 'Requested', $pipe['requested'] ?? 0], ['scheduled', 'Planned', $pipe['scheduled'] ?? 0], ['collected', 'Collected', $pipe['collected'] ?? 0], ['warehouse', 'Received', $pipe['warehouse'] ?? 0], ['all', 'All', 0]];
$v = $r ? sl_pickupViewData($user, $core, $sel) : null;
$sg = '<nav class="cu-sg" aria-label="Pickups"><a href="' . h(sl_route('PickupCodes')) . '">Collect at the hub</a><a class="on" aria-current="page" href="' . h(sl_route('Pickups')) . '">We come to you</a></nav>';
$ask = !empty($d['canAdd']) ? '<a class="tbtn pri" href="pickup_add.php" data-tb-pane><i class="ic i-plus" aria-hidden="true"></i>Ask for a pickup</a>' : '';
?>
<?= sl_tabletTop('Pickups', $open ? sl_num($open) . ' coming up' : 'Nothing booked', $sg . $ask) ?>
<main class="tc fit"><div class="sp2">
<section class="pn tl" aria-label="My pickups" data-tb-part="list"><div class="top"><nav class="chips" aria-label="Which pickups"><?php foreach ($tabs as [$k, $l, $n]): ?><a class="<?= $k === $f ? 'on' : '' ?>"<?= $k === $f ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['filter' => $k, 'when' => null, 'page' => null, 'sel' => null])) ?>" data-tb-swap><?= $l ?><?= $n > 0 ? '<em>' . sl_num($n) . '</em>' : '' ?></a><?php endforeach; ?></nav></div>
<div class="rows" data-tb-scroll="pks"><?php foreach ($rows as $x): $on = $x['id'] === $sel; $t = $what['a' . $x['id']] ?? $x['trk']; ?>
<a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['sel' => $x['id']])) ?>" data-tb-swap><?= sl_cuArt($t) ?><span class="tx"><b><?= h($t) ?></b><small><?= h(trim($x['day'] . ' · ' . $x['win'], ' ·')) ?></small></span><span class="rt"><span class="sl-pill <?= $pill($x) ?>"><?= h($x['late'] ? 'Late' : $x['st']) ?></span><?= $x['kg'] !== '—' ? h($x['kg']) : '' ?></span></a>
<?php endforeach; if (!$rows): ?><div class="none"><i class="ic i-truck" aria-hidden="true"></i><b>No pickups here</b><span>A rider collects at your home or office</span></div><?php endif; ?></div>
<?= sl_tabletPager((int) $d['count'], (int) $d['per'], (int) $d['page']) ?></section>
<section class="pn scr" aria-label="Pickup" data-tb-part="detail"><?php if (!$v || !empty($v['missing'])): ?><div class="none" style="flex:1"><i class="ic i-truck" aria-hidden="true"></i><b>No pickup chosen</b></div><?php else: $t = $what['a' . $sel] ?? $v['trk']; $view = 'pickup_view.php?id=' . $sel; ?>
<div class="cu-hd"><button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the list"><i class="ic i-left" aria-hidden="true"></i></button><?= sl_cuArt($t) ?><div style="flex:1;min-width:0"><h2><?= h($t) ?></h2><div class="cu-mu" style="margin-top:4px"><?php if ($t !== $v['trk']): ?><span class="mono"><?= h($v['trk']) ?></span><?php endif; ?><?= $r['kg'] !== '—' ? ' · about ' . h($r['kg']) : '' ?></div></div><span class="sl-pill <?= $pill($r) ?>"><?= h($r['late'] ? 'Late' : $r['st']) ?></span></div>
<div class="cu-bdy" style="padding-top:4px"><div><b style="font-size:19px;font-weight:600;display:block;margin-bottom:18px"><?= $v['cancelled'] ? 'Not collected' : h(trim($r['day'] . ', ' . $r['win'], ', ')) ?></b><?php if ($v['cancelled'] && $v['cancelNote'] !== ''): ?><div class="note bad" style="margin-bottom:16px"><i class="ic i-alert" aria-hidden="true"></i><span><?= h($v['cancelNote']) ?></span></div><?php endif; ?>
<div class="stp"><?php foreach ($v['steps'] as $s): $c = $s['cls'] === 'done' ? 'ok' : ($s['cls'] === 'cur' ? 'now' : ''); ?><div class="<?= $c ?>"><i><i class="ic ic-sm i-<?= $c === 'ok' ? 'check' : h(['Requested' => 'clock', 'Scheduled' => 'calendar', 'Collected' => 'truck', 'Received' => 'warehouse'][$s['label']] ?? 'pin') ?>" aria-hidden="true"></i></i><div><b><?= h($s['label']) ?></b></div><small><?= h($s['when']) ?></small></div><?php endforeach; ?></div>
<?php if ($v['items']): ?><b class="cu-h3" style="display:block;margin:20px 0 4px">Inside</b><?php foreach ($v['items'] as $i) echo sl_cuLine(($i['desc'] !== '' ? $i['desc'] : 'Parcel') . ' × ' . $i['qty'], (string) $i['kg']); endif; ?></div>
<div class="cu-side"><div class="cu-bx"><h3>Collect from</h3><div><?= h(in_array($v['addr'], ['', '—'], true) ? 'No address given' : $v['addr']) ?></div><small class="cu-mu"><?= h(trim($v['contact'] . ($v['phone'] !== '' ? ' · ' . $v['phone'] : ''), ' ·')) ?></small></div>
<?php if ($v['notes'] !== ''): ?><div class="cu-bx"><h3>Note for the rider</h3><small class="cu-mu"><?= h($v['notes']) ?></small></div><?php endif; ?>
<?php if ($v['driver']): $dr = $v['driver']; ?><div class="cu-bx rowx"><span class="av" aria-hidden="true"><?= h($dr['ini']) ?></span><span class="tx"><b><?= h($dr['name']) ?></b><small>Your rider<?= $dr['veh'] !== '' ? ' · ' . h($dr['veh']) : '' ?></small></span><?php if ($dr['phone'] !== ''): ?><a class="mx-ib" href="tel:<?= h(preg_replace('/\D/', '', $dr['phone'])) ?>" aria-label="Call <?= h($dr['name']) ?>"><i class="ic i-phone" aria-hidden="true"></i></a><?php endif; ?></div><?php endif; ?>
<?php if ($v['code']): $cd = (string) $v['code']['code']; ?><div class="cu-bx"><h3>Code for the rider</h3><div class="cu-code" aria-label="Code <?= h(implode(' ', str_split($cd))) ?>"><?php foreach (str_split($cd) as $ch): ?><b><?= h($ch) ?></b><?php endforeach; ?></div></div><?php endif; ?>
<a class="tbtn wide" href="<?= h($view) ?>" data-tb-pane><i class="ic i-<?= $v['canCancel'] ? 'edit' : 'file' ?>" aria-hidden="true"></i><?= $v['canCancel'] ? 'Details, papers or cancel' : 'Details and papers' ?></a><a class="tbtn wide" href="support.php?about=pickup:<?= $sel ?>"><i class="ic i-headset" aria-hidden="true"></i>Ask about it</a></div></div><?php endif; ?></section>
</div></main>
