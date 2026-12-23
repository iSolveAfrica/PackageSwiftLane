<?php
/**
 * T-Track: everything on its way: the list, the chosen one on the map, its next update and its journey.
 * $d = live_tracking.php sl_trackConsoleData() (GET f, q, n) and sel = the key of an item.
 * The update forms post where the phone's do: a shipment to ajax/courier/add_courier_tracking.php (several of one
 * customer: ajax/sl/shipment_action_ajax.php op=status_bulk), a sea package to ajax/sl/package_ajax.php op=status.
 * A load is updated on its own page, which opens in the side panel.
 */
require_once __DIR__ . '/_map.php';
require_once CDP_ROOT . '/views/sl/phone/_e.php';
require_once CDP_ROOT . '/views/sl/data/shipments.php';
require_once CDP_ROOT . '/helpers/pickup_code.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/tablet/ship.js';
$tc = $d['tc'];
$t = $tc['tally'];
$items = $tc['items'];
$riders = [];
if ($user->cdp_hasPermission('view_user_list')) {
    require_once CDP_ROOT . '/views/sl/data/riders.php';
    foreach (sl_rdStats(date('Y-m-d'), date('Y-m-d')) as $rid => $s) if (($s = sl_rdProgress($s))['assigned'] && (int) $s['rider']->active) $riders[] = ['id' => $rid] + $s;
    usort($riders, fn($a, $b) => $b['open'] <=> $a['open']);
}
$out = count(array_filter($riders, fn($r) => $r['road'] > 0));
$air = ($t['air'] ?? 0) + ($t['air_con'] ?? 0); $sea = ($t['sea'] ?? 0) + ($t['sea_con'] ?? 0); $con = ($t['air_con'] ?? 0) + ($t['sea_con'] ?? 0);
$chips = ['all' => ['All', $air + $sea]] + ($air ? ['air' => ['Air', $air]] : []) + ($sea ? ['sea' => ['Sea', $sea]] : []) + ($con ? ['con' => ['Loads', $con]] : []) + ['late' => ['Late', null], 'ready' => ['Ready', null], 'done' => ['Delivered', null]];
$sel = (string) ($_GET['sel'] ?? '');
$it = null;
foreach ($items as $i) if ($i['key'] === $sel) $it = $i;
$it ??= $items[0] ?? null;
$sel = $it['key'] ?? '';
$ref = fn($i) => $i['mode'] === 'air' ? ($i['flight'] ?: ($i['awb'] !== '' ? 'AWB ' . $i['awb'] : '')) : (string) ($i['freight']['container'] ?? '');
$icon = fn($i) => $i['kind'] === 'consolidation' ? 'layers' : ($i['mode'] === 'sea' ? 'ship' : 'plane');
$parts = array_filter([$air ? sl_num($air) . ' by air' : '', $sea ? sl_num($sea) . ' by sea' : '', $out ? $out . ($out === 1 ? ' rider out' : ' riders out') : '']);

$more = [];
if ($user->cdp_hasPermission('view_user_list')) $more[] = ['icon' => 'wheel', 'label' => 'Dispatch board', 'href' => sl_route('RiderDispatch')];
if ($user->cdp_hasPermission('track_shipment')) $more[] = ['icon' => 'plane', 'label' => 'Air control tower', 'href' => sl_route('AirShipments', ['panel' => 'tower'])];
$more[] = ['icon' => 'search', 'label' => 'Find a parcel, load or customer', 'href' => sl_route('LockerSearch')];
sl_phoneSheet('more', 'More actions', implode('', array_map('sl_phoneSheetRow', $more)));
if ($riders) sl_phoneSheet('riders', 'Riders today', implode('', array_map(fn($r) => '<a class="lr" href="' . h(sl_route('RiderDetail', ['id' => $r['id']])) . '" data-tb-pane><span class="av" aria-hidden="true">' . h(sl_initials($r['rider']->name)) . '</span><span class="tx"><b>' . h($r['rider']->name) . '</b><small>' . (int) $r['done'] . ' of ' . (int) $r['assigned'] . ' done' . ($r['failed'] ? ', ' . (int) $r['failed'] . ' failed' : '') . '</small></span><span class="rt"><span class="sl-pill ' . ($r['road'] ? 'transit' : ($r['open'] ? 'pending' : 'delivered')) . '">' . ($r['road'] ? 'On route' : ($r['open'] ? 'Busy' : 'Done')) . '</span></span></a>', $riders)));
$scan = $user->cdp_hasPermission(['package_intake', 'add_package']) && is_file(CDP_ROOT . '/scan.php') ? '<a class="tbtn" href="scan.php"><i class="ic i-scan" aria-hidden="true"></i>Scan</a>' : '';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/tablet/ship.css')) ?>">
<?= sl_tabletTop('Track', implode(', ', $parts), $scan . ($riders ? '<button type="button" class="tbtn" data-sheet="riders" aria-haspopup="dialog"><i class="ic i-truck" aria-hidden="true"></i>Riders</button>' : '') . sl_tabletIcon('more', 'More actions', '', 'data-sheet="more" aria-haspopup="dialog"')) ?>
<main class="tc fit"><div class="sp3 ts-trk">
<section class="pn tl" aria-label="On their way" data-tb-part="list">
<div class="top"><form method="get" action="<?= h(sl_route('LiveTracking')) ?>" role="search" data-tb-swap><?php if ($d['filter'] !== 'all'): ?><input type="hidden" name="f" value="<?= h($d['filter']) ?>"><?php endif; ?><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" aria-label="Tracking, name or locker" placeholder="Tracking, name or locker" autocomplete="off" enterkeyhint="search"></label></form>
<nav class="chips" aria-label="Show"><?php foreach ($chips as $k => [$l, $n]): ?><a class="<?= $k === $d['filter'] ? 'on' : '' ?>" href="<?= h(sl_url(['f' => $k === 'all' ? null : $k, 'sel' => null, 'n' => null, 'tab' => null])) ?>" data-tb-swap<?= $k === $d['filter'] ? ' aria-current="true"' : '' ?>><?= h($l) ?><?= $n !== null ? '<b>' . sl_num($n) . '</b>' : '' ?></a><?php endforeach; ?></nav></div>
<div class="rows" data-tb-scroll="rows">
<?php foreach ($items as $i): $on = $i['key'] === $sel; ?>
<a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['sel' => $i['key'], 'tab' => null])) ?>" data-tb-swap><span class="gi<?= $i['late'] ? ' red' : ($i['arrived'] ? ' green' : ($i['mode'] === 'sea' ? ' blue' : '')) ?>"><i class="ic i-<?= $icon($i) ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h($i['kind'] === 'consolidation' ? $i['code'] : $i['customer']) ?></b><small<?= $i['kind'] === 'consolidation' ? '' : ' class="mono"' ?>><?= h($i['kind'] === 'consolidation' ? $i['customer'] : $i['code']) ?></small></span><span class="rt"><span class="sl-pill <?= h($i['cls']) ?>"><?= h($i['kind'] === 'consolidation' && stripos($i['st'], 'consolid') === 0 ? 'Loading' : sl_eSt($i['st'])) ?></span><?= $i['late'] ? '<span class="dn">Late, ' . h(sl_date($i['eta'], 'j M')) . '</span>' : ($i['eta'] !== 'Not set' ? h(sl_date($i['eta'], 'j M')) : '') ?></span></a>
<?php endforeach; ?>
<?php if (!$items): ?><div class="none"><i class="ic i-route" aria-hidden="true"></i><b><?= $d['q'] !== '' ? 'Nothing matches' : 'Nothing here now' ?></b><?php if ($d['q'] !== '' || $d['filter'] !== 'all'): ?><a class="tbtn" href="<?= h(sl_route('LiveTracking')) ?>" data-tb-swap>Show all</a><?php endif; ?></div><?php endif; ?>
</div>
<?php if ($tc['shown'] < $tc['total']): ?><div class="rowx" style="padding:8px 14px;border-top:1px solid var(--line)"><small style="color:var(--muted);font-size:14px"><?= sl_num($tc['shown']) ?> of <?= sl_num($tc['total']) ?></small><?php if ($d['limit'] < 1200): ?><a class="tbtn push" href="<?= h(sl_url(['n' => $d['limit'] + 60])) ?>" data-tb-swap>Show more</a><?php endif; ?></div><?php endif; ?>
</section>
<?php if (!$it): ?>
<section class="pn clip ts-tmap" data-tb-part="map"><div class="map ts-map" style="height:100%"><?= sl_tbMap(sl_tbMoving($user, $core), '') ?></div></section>
<section class="pn scr" data-tb-part="detail"><div class="none" style="flex:1"><i class="ic i-route" aria-hidden="true"></i><b>Nothing chosen</b></div></section>
<section class="pn scr" data-tb-part="side"><i class="ts-no"></i></section>
</div></main>
<?php return; endif;
$me = ['id' => 'me', 'name' => $ref($it) ?: $it['code'], 'mode' => $it['mode'], 'from' => $it['from']['code'], 'to' => $it['to']['code'], 'pct' => (int) $it['pct'], 'late' => $it['late'], 'word' => $it['st']];
$others = array_filter(sl_tbMoving($user, $core), fn($m) => $m['mode'] !== $it['mode'] || ($m['from'] . $m['to']) !== ($me['from'] . $me['to']));
$ship = $it['kind'] === 'shipment' ? sl_shipmentTrackingData($user, $core, (int) $it['id']) : null;
$pack = $it['kind'] === 'package' && $user->cdp_hasPermission('track_package') && $it['fk'] !== 'done' ? (int) sl_scalar('SELECT status_courier FROM cdb_customers_packages WHERE order_id = :i', [':i' => $it['id']], 0) : 0;
if ($pack && cdp_isHandedOver($pack)) $pack = 0;
$form = $ship && !empty($ship['canTrack']) ? 'air' : ($pack ? 'sea' : '');
$quick = [3 => ['In transit', $it['mode'] === 'sea' ? 'ship' : 'plane'], 4 => ['Warehouse', 'warehouse'], 6 => ['Ready', 'check'], 7 => ['Out for delivery', 'truck'], 28 => ['Held', 'alert']];
$now = $form === 'air' ? (int) ($ship['shownId'] ?? $ship['statusId']) : $pack;
$stat = $form === 'air' ? $ship['statuses'] : ($form ? sl_rows('SELECT id, mod_style FROM cdb_styles ORDER BY mod_style') : []);
if ($form === 'sea') $stat = array_filter($stat, fn($s) => !cdp_isHandedOver((int) $s->id));
$have = array_map(fn($s) => (int) $s->id, $stat);
$quick = array_intersect_key($quick, array_flip($have));
?>
<section class="pn clip ts-tmap" aria-label="Map" data-tb-part="map"><div class="map ts-map" style="height:100%"><?= sl_tbMap(array_merge(array_values($others), [$me]), 'me', true) ?><div class="ts-card"><div class="rowx"><b><?= h($me['name']) ?></b><small class="push"><?= h($it['from']['city'] . ' to ' . $it['to']['city']) ?></small></div><div class="bar"><i<?= $it['late'] ? ' class="r1"' : '' ?> style="width:<?= max(3, (int) $it['pct']) ?>%"></i></div><small><?= h($it['where'] . ($it['eta'] !== 'Not set' && !$it['arrived'] ? ' · due ' . sl_date($it['eta'], 'j M') : '')) ?></small></div></div><button type="button" class="mx-ib tb-up ts-over" data-tb-list aria-label="Back to the list"><i class="ic i-left" aria-hidden="true"></i></button></section>
<section class="pn ts-form" aria-label="Update tracking" data-tb-part="detail">
<?php if ($form): ?>
<form data-sl-form method="post" action="<?= $form === 'air' ? 'ajax/courier/add_courier_tracking.php' : 'ajax/sl/package_ajax.php' ?>" data-ts-upd="<?= $form ?>">
<div class="ph in"><h2>Update tracking</h2><span class="mono" style="color:var(--muted);font-size:14px"><?= h($it['code']) ?></span></div>
<div class="ts-fb">
<div class="ts-qk" role="group" aria-label="New status"><?php foreach ($quick as $s => [$l, $ic]): ?><button type="button" data-ts-st="<?= $s ?>" class="<?= $s === $now ? 'on' : '' ?>" aria-pressed="<?= $s === $now ? 'true' : 'false' ?>"><i class="ic ic-sm i-<?= $ic ?>" aria-hidden="true"></i><?= $l ?></button><?php endforeach; ?></div>
<?php if ($form === 'air'):
    $last = sl_row('SELECT t_dest, t_city, office_id FROM cdb_courier_track WHERE order_track = :t ORDER BY id DESC LIMIT 1', [':t' => $it['code']]);
    $gated = implode(',', array_filter($have, 'cdp_pickupCodeGatedStatus'));
    $sib = sl_rows("SELECT a.order_id, a.order_prefix, a.order_no FROM cdb_add_order a WHERE a.sender_id = :s AND a.is_deleted = 0 AND a.status_courier NOT IN (8,12,15,21) AND a.order_id <> :i " . sl_opsScope('a') . ' ORDER BY a.order_id DESC LIMIT 8', [':s' => $ship['custId'], ':i' => $it['id']]); ?>
<input type="hidden" name="shipment_id" value="<?= (int) $it['id'] ?>"><input type="hidden" name="ids" value="<?= (int) $it['id'] ?>" data-gated="<?= h($gated) ?>"><input type="hidden" name="op" value="" disabled>
<label class="fld">Status<select name="status_courier" required><?= sl_eOpts($stat, 'mod_style', $now) ?></select></label>
<div class="ts-2" data-ts-one><label class="fld">Office<select name="office" required><option value="">Choose</option><?= sl_eOpts($ship['offices'], 'name_off', $ship['office']) ?></select></label><label class="fld">Date<input type="date" name="t_date" value="<?= h(date('Y-m-d')) ?>" required></label>
<label class="fld">Where<input name="address" placeholder="Where it is now" required autocomplete="off" data-sl-address></label><label class="fld">Country<select name="country" required><option value="">Choose</option><?php foreach ($ship['countries'] as $c): ?><option<?= $last && $c->name === $last->t_dest ? ' selected' : '' ?>><?= h($c->name) ?></option><?php endforeach; ?></select></label></div>
<label class="fld">Note for the customer<input name="comments" maxlength="250" autocomplete="off"></label>
<div class="ts-2" data-ts-one><label class="fld">Flight number<input class="mono" name="flight_no" autocomplete="off" autocapitalize="characters"></label><label class="fld">AWB number<input class="mono" name="awb_no" autocomplete="off"></label></div>
<div data-ts-one><?php foreach ([['wa', 'notify_whatsapp_sender', 'WhatsApp to the sender', 1], ['ss', 'notify_sms_sender', 'SMS to the sender', 0], ['sr', 'notify_sms_receiver', 'SMS to the recipient', 0]] as [$k, $n, $l, $v]): ?><div class="rowx ts-sw"><span><?= $l ?></span><button type="button" class="sw push<?= $v ? ' on' : '' ?>" role="switch" aria-checked="<?= $v ? 'true' : 'false' ?>" aria-label="<?= $l ?>" data-ts-sw="<?= $n ?>"></button><input type="hidden" name="<?= $n ?>" value="<?= $v ?>"></div><?php endforeach; ?></div>
<?php if ($sib): ?><fieldset class="ts-sib"><legend>Update with it</legend><div class="chips w"><?php foreach ($sib as $m): ?><button type="button" class="mono" data-ts-add="<?= (int) $m->order_id ?>" aria-pressed="false"><?= h($m->order_prefix . $m->order_no) ?></button><?php endforeach; ?></div></fieldset><?php endif; ?>
<?php else: ?>
<input type="hidden" name="op" value="status"><input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
<label class="fld">Status<select name="status" required><?= sl_eOpts($stat, 'mod_style', $now) ?></select></label>
<label class="fld">Where<input name="city" maxlength="250" placeholder="Where it is now" autocomplete="off"></label>
<label class="fld">Note for the customer<input name="comment" maxlength="250" autocomplete="off"></label>
<?php endif; ?>
</div><div class="foot"><button type="submit" class="tbtn red wide" data-ts-go="<?= h($it['code']) ?>">Update <?= h($it['code']) ?></button></div></form>
<?php else: ?>
<div class="ph in"><h2><?= $it['kind'] === 'consolidation' ? 'Load' : h($it['kindL']) ?></h2><span class="mono" style="color:var(--muted);font-size:14px"><?= h($it['code']) ?></span></div>
<div class="ts-fb"><div class="kv"><div><small>Status</small><b><?= h($it['kind'] === 'consolidation' && stripos($it['st'], 'consolid') === 0 ? 'Loading' : sl_eSt($it['st'])) ?></b></div><div><small>Weight</small><b><?= h($it['weight']) ?></b></div><div><small>Expected</small><b class="<?= $it['late'] ? 'dn' : '' ?>"><?= h($it['eta']) ?></b></div><div><small><?= $it['kind'] === 'consolidation' ? 'Inside' : 'Customer' ?></small><b><?= h($it['customer']) ?></b></div></div>
<div><?php foreach (array_slice($it['actions'], 1) as $a): ?><a class="lr" href="<?= h($a[1]) ?>" data-tb-pane><span class="gi plain"><i class="ic <?= h($a[2]) ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h($a[0]) ?></b></span><i class="ic ic-sm i-right" aria-hidden="true"></i></a><?php endforeach; ?></div></div>
<div class="foot"><a class="tbtn pri wide" href="<?= h($it['href']) ?>">Open <?= h($it['code']) ?></a></div>
<?php endif; ?>
</section>
<section class="pn scr" aria-label="Journey and details" data-tb-part="side"><div style="padding:14px 20px 20px;display:flex;flex-direction:column;gap:18px">
<div class="ts-seg" role="group" aria-label="What to show" data-tb-tabs><button type="button" class="on" aria-pressed="true" aria-controls="tk-j">Journey</button><?php if ($it['contents']): ?><button type="button" aria-pressed="false" aria-controls="tk-c">Contents</button><?php endif; ?><button type="button" aria-pressed="false" aria-controls="tk-d">Details</button></div>
<div id="tk-j"><?php if ($it['hist']): ?><div class="stp"><?php foreach ($it['hist'] as $i => $e): $ic = sl_eEvIcon($e['t']); ?><div class="<?= $i || $it['arrived'] ? 'ok' : 'now' ?>"><i><i class="ic ic-sm i-<?= $i ? 'check' : ($ic === 'plane' && $it['mode'] === 'sea' ? 'ship' : $ic) ?>" aria-hidden="true"></i></i><div><b><?= h(sl_eSt($e['t'])) ?></b><small><?= h(implode(' · ', array_unique(array_filter([$e['loc'], mb_strtolower($e['c']) === mb_strtolower($e['t']) ? '' : $e['c']])))) ?></small></div><small><?= h($e['at']) ?></small></div><?php endforeach; ?></div><?php else: ?><div class="none"><i class="ic i-route" aria-hidden="true"></i><b>No updates yet</b></div><?php endif; ?></div>
<?php if ($it['contents']): ?><div id="tk-c" hidden><?php foreach ($it['contents'] as $c): ?><div class="lr"><span class="gi plain"><i class="ic i-box" aria-hidden="true"></i></span><span class="tx"><b class="mono"><?= h($c['code'] ?? '') ?></b><small><?= h($c['who'] ?? '') ?></small></span><span class="rt"><span class="sl-pill <?= h($c['cls']) ?>"><?= h(sl_eSt($c['st'])) ?></span><?= h($c['w']) ?></span></div><?php endforeach; ?></div><?php endif; ?>
<div id="tk-d" hidden><div class="kv"><?php foreach ($it['details'] as [$k, $v]): ?><div><small><?= h($k) ?></small><b><?= h($v) ?></b></div><?php endforeach; ?><?php if ($it['driver']): ?><div><small>Rider</small><b><?= h($it['driver']['name']) ?></b></div><?php endif; ?></div></div>
<?php if ($form): ?><div class="rowx" style="gap:10px"><a class="tbtn wide" href="<?= h($it['href']) ?>"><i class="ic i-box" aria-hidden="true"></i>Open</a><?php if ($it['kind'] === 'shipment'): ?><a class="tbtn wide" href="track.php?order_track=<?= h(rawurlencode($it['code'])) ?>" target="_blank" rel="noopener"><i class="ic i-eye" aria-hidden="true"></i>Customer view</a><?php endif; ?></div><?php endif; ?>
</div></section>
</div></main>
