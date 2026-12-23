<?php
/**
 * T-CPickups, collecting at the hub (pickup_codes.php): the customer's live codes and what is ready without one; the chosen parcel with its
 * code and the ways to get it (sel = c + code ID, or a / p + parcel ID, also of a parcel that has a code). Our records have no opening hours or booking of a time, so none are shown.
 */
include __DIR__ . '/_cust.php';
require_once CDP_ROOT . '/views/sl/data/portal.php';
require_once CDP_ROOT . '/views/sl/data/get_parcel.php';
$slPhone['tab'] = 'Parcels';
$slPhone['scripts'][] = 'dataJs/sl/tablet/cust.js';
$uid = (int) $_SESSION['userid'];
$has = $items = [];
foreach ((array) $d['codes'] as $c) {
    $trk = array_values(array_filter(array_map('trim', explode(',', (string) $c->parcels))));
    foreach ($trk as $t) $has[$t] = true;
    $items['c' . (int) $c->id] = ['code' => $c, 'trk' => $trk, 'key' => ''];
}
$ids = $items ? sl_rows('SELECT i.code_id, i.module, i.order_id FROM cdb_pickup_code_items i JOIN cdb_pickup_codes c ON c.id = i.code_id WHERE c.owner_id = :u AND i.used_at IS NULL ORDER BY i.order_id DESC', [':u' => $uid]) : [];
$by = []; // a parcel's own address opens its code
foreach ($ids as $r) if (isset($items['c' . $r->code_id])) { $k = ($r->module === 'sea' ? 'p' : 'a') . (int) $r->order_id; $items['c' . $r->code_id]['key'] = $k; $by[$k] = 'c' . $r->code_id; }
$ready = [];
foreach (sl_portalShipments($uid, 12, 0, '', 'ready') as $r) if (!isset($has[$r['id']])) $ready[$r['key']] = ['code' => null, 'trk' => [$r['id']], 'key' => $r['key'], 'st' => $r['st']];
$items = $ready + $items;
$what = sl_cuWhat(array_values(array_filter(array_column($items, 'key'))));
$sel = is_string($_GET['sel'] ?? null) ? $_GET['sel'] : '';
$sel = isset($items[$sel]) ? $sel : ($by[$sel] ?? (string) (array_key_first($items) ?? ''));
$it = $items[$sel] ?? null;
$name = fn(array $i) => count($i['trk']) > 1 ? count($i['trk']) . ' parcels' : ($what[$i['key']] ?? $i['trk'][0]);
$gp = $it && $it['key'] !== '' ? sl_getParcelData($uid, (int) substr($it['key'], 1), $it['key'][0] === 'p' ? 'sea' : 'air') : ['missing' => true];
$sg = '<nav class="cu-sg" aria-label="Pickups"><a class="on" aria-current="page" href="' . h(sl_route('PickupCodes')) . '">Collect at the hub</a><a href="' . h(sl_route('Pickups')) . '">We come to you</a></nav>';
sl_phoneSheet('more', 'More actions', implode('', array_map('sl_phoneSheetRow', [['icon' => 'truck', 'label' => 'Bring it to my door', 'href' => sl_route('DeliveryRequest')], ['icon' => 'layers', 'label' => 'My deliveries', 'href' => sl_route('MyDeliveries')], ['icon' => 'help', 'label' => 'Help with a code', 'href' => 'support.php?q=' . rawurlencode('I need help with my pickup code')]])));
$nc = count((array) $d['codes']);
?>
<?= sl_tabletTop('Pickups', implode(' · ', array_filter([$ready ? sl_num(count($ready)) . ' ready at the hub' : '', $nc ? sl_num($nc) . ' code' . ($nc === 1 ? '' : 's') . ' to show' : ''])) ?: 'Nothing to collect', $sg . sl_tabletIcon('more', 'More actions', '', 'data-sheet="more" aria-haspopup="dialog"')) ?>
<main class="tc fit"><div class="sp2">
<section class="pn tl" aria-label="To collect" data-tb-part="list"><div class="ph in"><h2>To collect</h2></div><div class="rows" data-tb-scroll="codes"><?php foreach ($items as $k => $i): $on = (string) $k === $sel; $t = $name($i); ?>
<a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['sel' => $k])) ?>" data-tb-swap><?= sl_cuArt(count($i['trk']) > 1 ? '' : $t) ?><span class="tx"><b><?= h($t) ?></b><small><?= $i['code'] ? 'Until ' . h(sl_date($i['code']->expires_at, 'j M')) : 'Ready now' ?></small></span><span class="rt"><span class="sl-pill <?= $i['code'] ? 'transit' : 'delivered' ?>"><?= $i['code'] ? 'Has a code' : 'Ready' ?></span></span></a>
<?php endforeach; if (!$items): ?><div class="none"><i class="ic i-key" aria-hidden="true"></i><b>Nothing to collect yet</b><a class="tbtn" href="<?= h(sl_route('LiveTracking')) ?>">Track my parcels</a></div><?php endif; ?></div></section>
<section class="cu-col" aria-label="Collect" data-tb-part="detail"><?php if (!$it): ?><div class="pn" style="flex:1"><div class="none" style="flex:1"><i class="ic i-box" aria-hidden="true"></i><b>No parcel chosen</b></div></div><?php else: $c = $it['code']; $code = $c ? (string) $c->code : ''; $t = $name($it); $x = !empty($gp['missing']) ? null : $gp; ?>
<div class="cu-tik"><button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the list"><i class="ic i-left" aria-hidden="true"></i></button><?= sl_cuArt(count($it['trk']) > 1 ? '' : $t) ?><div class="a"><?php if ($t !== $it['trk'][0]): ?><small class="mono"><?= h(implode(', ', array_slice($it['trk'], 0, 3))) ?></small><?php endif; ?><b><?= h($t) ?></b><small><?= $x && $x['p']['weight'] !== '' ? h($x['p']['weight']) . '. ' : '' ?><?= $c ? 'Works once, until ' . h(sl_date($c->expires_at, 'j F')) . '.' : 'Ready to collect.' ?></small></div>
<div class="b"<?= $c ? ' data-cu-code' : '' ?>><div class="cu-dg" role="img" aria-label="<?= $c ? 'Code hidden' : 'No code yet' ?>"<?= $c ? ' data-c="' . h($code) . '"' : '' ?>><?php foreach ($c ? str_split($code) : ['', '', '', '', '', ''] as $ch): ?><i><?= $c ? '•' : '–' ?></i><?php endforeach; ?></div><div class="rowx" style="justify-content:center"><?php if ($c): ?><button type="button" class="tbtn" data-cu-show aria-expanded="false">Show code</button><button type="button" class="tbtn cu-gh" data-sl-action="ajax/sl/pickup_code_new_ajax.php" data-p-code_id="<?= (int) $c->id ?>" data-sl-confirm="Get a new code? The one you have now stops working straight away." data-sl-reload>New code</button><?php else: ?><a class="tbtn" href="<?= h('support.php?q=' . rawurlencode('Please send me the pickup code for ' . $it['trk'][0])) ?>">Ask for my code</a><?php endif; ?></div></div></div>
<div class="pn scr" style="flex:1"><div style="padding:18px 20px 20px;display:flex;flex-direction:column;gap:16px;flex:1">
<?php if ($x): $dv = $x['delivery']; $pl = $x['place']; $rq = $dv['request']; ?>
<b class="cu-h3">How do you want it</b>
<div class="cu-3" style="padding:0"><div class="cu-ch on" style="cursor:default"><span class="gi"><i class="ic i-user" aria-hidden="true"></i></span><span class="tx"><b>I collect it</b><small>Bring your ID</small></span></div>
<?php if ($rq): ?><a class="cu-ch" href="<?= h(sl_route('MyDeliveries')) ?>"><span class="gi"><i class="ic i-truck" aria-hidden="true"></i></span><span class="tx"><b>Delivery asked</b><small>See it</small></span></a><?php elseif ($x['ready'] && $dv['on'] && $dv['free']): ?><a class="cu-ch" href="<?= h(sl_route('DeliveryRequest', ['parcel' => (int) $x['p']['id'], 'module' => $x['p']['type']])) ?>"><span class="gi"><i class="ic i-truck" aria-hidden="true"></i></span><span class="tx"><b>To my door</b><small><?= $dv['estimate'] !== null ? 'About ' . h(dl_money((int) $dv['estimate'], $dv['currency'])) : 'See the price first' ?></small></span></a><?php endif; ?>
<a class="cu-ch" href="<?= h('support.php?q=' . rawurlencode('Somebody else collects ' . $it['trk'][0] . ' for me')) ?>"><span class="gi"><i class="ic i-users" aria-hidden="true"></i></span><span class="tx"><b>Someone else</b><small>Tell us who</small></span></a></div>
<div class="kv"><div><small>Status</small><b><?= h($x['p']['label']) ?></b></div><?php if ($pl['since'] !== ''): ?><div><small>Since</small><b><?= h(sl_date($pl['since'], 'D j F')) ?></b></div><?php endif; ?><?php if ($x['collectBy'] !== ''): ?><div><small>Collect by</small><b><?= h(sl_date($x['collectBy'], 'D j F')) ?></b></div><?php endif; ?><div><small>Way</small><b><?= $x['p']['sea'] ? 'By sea' : 'By air' ?></b></div></div>
<?php if ($pl['office'] !== ''): ?><div class="cu-bx rowx"><span class="gi"><i class="ic i-warehouse" aria-hidden="true"></i></span><span class="tx wr"><b><?= h($pl['office']) ?></b><?php if ($pl['address'] !== ''): ?><small><?= h($pl['address']) ?></small><?php endif; ?></span><?php if ($pl['phone'] !== ''): ?><a class="mx-ib" href="tel:<?= h(preg_replace('/[^0-9+]/', '', $pl['phone'])) ?>" aria-label="Call <?= h($pl['office']) ?>"><i class="ic i-phone" aria-hidden="true"></i></a><?php endif; ?></div><?php endif; ?>
<?php endif; ?>
<div><b class="cu-h3">Bring with you</b><div class="lr" style="padding:0;cursor:default"><span class="gi"><i class="ic i-user" aria-hidden="true"></i></span><span class="tx"><b>Photo ID</b></span></div><div class="lr" style="padding:0;cursor:default"><span class="gi"><i class="ic i-key" aria-hidden="true"></i></span><span class="tx"><b>Your code</b><small>Show it only to who hands over the parcel</small></span></div></div>
<div class="rowx wrapx" style="margin-top:auto"><a class="tbtn" style="flex:1" href="<?= h(sl_route('MyParcels') . '?filter=all&q=' . rawurlencode($it['trk'][0]) . ($it['key'] !== '' ? '&sel=' . $it['key'] : '')) ?>"><i class="ic i-box" aria-hidden="true"></i>Open the parcel</a><a class="tbtn" style="flex:1" href="<?= h('support.php?q=' . rawurlencode('When is the hub open to collect ' . $it['trk'][0] . '?')) ?>"><i class="ic i-clock" aria-hidden="true"></i>Opening hours</a></div>
</div></div><?php endif; ?></section>
</div></main>
