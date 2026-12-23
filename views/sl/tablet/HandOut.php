<?php
/**
 * T-HandOut: the counter on a tablet: who is waiting, their parcels, and the pickup code with its own number pad.
 * Same $d as the web page (views/sl/data/warehouse.php sl_handOutData); dataJs/sl/phone/handout.js does the work with the
 * ids and fields of the phone screen (warehouse_ajax.php verify_customer, send_customer, skip_customer, handover).
 * With nobody chosen the longest wait is open. Pickup codes are never shown to staff.
 */
require_once CDP_ROOT . '/views/sl/phone/_e.php';
require_once CDP_ROOT . '/views/sl/data/wh_phone.php';
$slPhone['nav'] = 'staff';
array_push($slPhone['scripts'], 'dataJs/sl/phone/scan_box.js', 'dataJs/sl/phone/handout.js', 'dataJs/sl/tablet/ops.js');
$asked = (int) ($_GET['customer'] ?? 0);
$q = $d['q'];
$list = [];
foreach (sl_whRowsOut(sl_whReady('', [], 3000)) as $r) {
    $c = &$list[$r['sender']];
    $c = $c ?? ['id' => $r['sender'], 'name' => $r['cust'], 'ini' => $r['ini'], 'lock' => $r['locker'], 'n' => 0, 'dn' => 0, 'due' => 0, 'held' => 0];
    $c['n']++; $c['dn'] = max($c['dn'], $r['dn']); $c['due'] += $r['paid'] ? 0 : 1; $c['held'] += $r['cleared'] ? 0 : 1;
    unset($c);
}
$waiting = count($list);
if ($q !== '') { $hit = array_flip(array_column(sl_hoSearch($q, 3000)['rows'], 'id')); $list = array_intersect_key($list, $hit); }
uasort($list, fn($a, $b) => $b['dn'] <=> $a['dn']);
$sets = ['' => ['All', fn($c) => true], 'paid' => ['Paid', fn($c) => !$c['due']], 'due' => ['Not paid', fn($c) => $c['due'] > 0]];
if (!cdp_financeEnabled()) $sets = ['' => $sets['']];
$show = isset($sets[$_GET['show'] ?? '']) ? (string) ($_GET['show'] ?? '') : '';
$n = array_map(fn($s) => count(array_filter($list, $s[1])), $sets);
$list = array_filter($list, $sets[$show][1]);
$c = $d['c'];
if (!$c && !$asked && $d['track'] === '' && $list) $c = sl_whCustomer((int) array_key_first($list));
$sel = $c['id'] ?? 0;
$canSkip = $c && $d['canCode'] && cdp_pickupCodeCanSkip($user);
$canPay = cdp_financeEnabled() && $user->cdp_hasPermission(['fs_record_payment', 'manage_account_payments', 'verify_payments']);
$pl = fn(int $k) => $k . ' parcel' . ($k === 1 ? '' : 's');
$log = sl_wpMay('handover_log.php');
$more = sl_phoneMayRows([
    $user->cdp_hasPermission(['view_warehouse_pickups', 'view_warehouse_delivery']) ? ['icon' => 'clock', 'label' => 'Today’s hand-outs', 'href' => sl_route('WarehousePickups', ['tab' => 'today'])] : null,
    sl_wpMay('warehouse_delivery.php') ? ['icon' => 'layers', 'label' => 'Hand out by consolidation', 'href' => 'warehouse_delivery.php?view=consolidations'] : null,
    sl_wpMay('pickup_aging.php') ? ['icon' => 'hourglass', 'label' => 'Waiting too long', 'href' => sl_route('PickupAging')] : null,
    ['icon' => 'search', 'label' => 'Search every parcel', 'href' => sl_route('LockerSearch')],
]);
sl_phoneSheet('more', 'More actions', implode('', array_map('sl_phoneSheetRow', $more)));
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-r1.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/tablet/ops.css')) ?>">
<?= sl_eCss() ?>
<?= sl_tabletTop('Hand out', sl_num($waiting) . ' customer' . ($waiting === 1 ? '' : 's') . ' waiting · ' . sl_num($d['doneToday']) . ' out today, ' . sl_num($d['mine']) . ' by you', ($log ? '<nav class="op-seg" aria-label="Hand out"><a class="on" href="' . h(sl_route('HandOut')) . '" aria-current="page">Counter</a><a href="' . h(sl_route('HandoverLog')) . '">Log</a></nav>' : '') . sl_tabletIcon('more', 'More actions', '', 'data-sheet="more" aria-haspopup="dialog"')) ?>
<main class="tc fit"><div class="sp3 op-ho">
<section class="pn tl" aria-label="Customers waiting" data-tb-part="list">
<div class="top"><form method="get" action="<?= h(sl_route('HandOut')) ?>" role="search" data-tb-swap><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($q) ?>" aria-label="Who is collecting?" placeholder="Name, locker or parcel" autocomplete="off" spellcheck="false" enterkeyhint="search" maxlength="80"></label></form>
<nav class="chips" aria-label="Show"><?php foreach ($sets as $k => $s): ?><a<?= $k === $show ? ' class="on" aria-current="true"' : '' ?> href="<?= h(sl_url(['show' => $k ?: null, 'customer' => null, 'tracking' => null])) ?>" data-tb-swap><?= $s[0] ?><em><?= sl_num($n[$k]) ?></em></a><?php endforeach; ?></nav>
<?php if ($asked && !$c): ?><div class="note">That customer was not found</div><?php elseif ($d['track'] !== '' && !$c): ?><div class="note">No customer found for <?= h($d['track']) ?></div><?php elseif (preg_match('/^\d{6}$/', $q) && !$list): ?><div class="note info">That looks like a pickup code. Find the customer first.</div><?php endif; ?></div>
<div class="rows" data-tb-scroll="rows">
<?php foreach ($list as $r): $on = $r['id'] === $sel; ?>
<a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['customer' => $r['id'], 'tracking' => null])) ?>" data-tb-swap><span class="av" aria-hidden="true"><?= h($r['ini']) ?></span><span class="tx"><b><?= h($r['name']) ?></b><small><?= h($pl($r['n']) . ($r['lock'] !== '' ? ' · ' . $r['lock'] : '')) ?></small></span><span class="rt"><span class="sl-pill <?= $r['held'] === $r['n'] ? 'pending' : ($r['due'] && cdp_financeEnabled() ? 'overdue' : 'delivered') ?>"><?= $r['held'] === $r['n'] ? 'Not cleared' : ($r['due'] && cdp_financeEnabled() ? 'Not paid' : 'Ready') ?></span><?= $r['dn'] ? $r['dn'] . ' day' . ($r['dn'] === 1 ? '' : 's') : 'Today' ?></span></a>
<?php endforeach; ?>
<?php if (!$list): ?><div class="none"><i class="ic i-box" aria-hidden="true"></i><b><?= $q !== '' ? 'No match' : 'Nobody is waiting' ?></b><span><?= $q !== '' ? 'Try a locker, phone or tracking number' : '' ?></span><?php if ($q !== '' || $show !== ''): ?><a class="tbtn" href="<?= h(sl_route('HandOut')) ?>">Show all</a><?php endif; ?></div><?php endif; ?>
</div></section>
<div class="op-ct" data-tb-part="flow">
<?php if (!$c || !$c['pkgs']): ?>
<section class="pn scr op-two" aria-label="Customer"><div class="none" style="flex:1"><i class="ic i-key" aria-hidden="true"></i><b><?= $c ? 'Nothing to collect' : 'Nobody chosen' ?></b><span><?= $c ? h($c['name'] . ' has no parcel ready at the counter') : '' ?></span><?php if ($c && sl_wpMay(sl_route('LockerSearch'))): ?><a class="tbtn" href="<?= h(sl_route('LockerSearch', ['q' => $c['lock'] !== '' ? $c['lock'] : $c['name']])) ?>">See all their parcels</a><?php endif; ?></div></section>
<?php else: $np = count($c['pkgs']); ?>
<div class="op-ct" id="ho-flow" data-customer="<?= (int) $c['id'] ?>" data-verified="<?= h(json_encode($c['verifiedItems'])) ?>" data-many="<?= $d['canUser'] ? 1 : 0 ?>" data-hand="<?= $d['canPkg'] ? 1 : 0 ?>" data-code="<?= $d['canCode'] ? 1 : 0 ?>">
<section class="pn scr" aria-label="Parcels of <?= h($c['name']) ?>"><div class="op-in">
<div class="rowx" data-ho-live><button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the list"><i class="ic i-left" aria-hidden="true"></i></button><span class="av op-av" aria-hidden="true"><?= h($c['ini']) ?></span><span class="tx"><b style="font-size:20px"><?= h($c['name']) ?></b><small><?= h(implode(' · ', array_filter([$c['lock'], $c['phone'] !== '' ? cdp_pickupCodeMask($c['phone']) : '', $pl($np)]))) ?></small></span><?= $user->cdp_hasPermission('view_client_list') ? sl_tabletIcon('user', 'Customer profile', sl_route('CustomerProfile', ['id' => $c['id']]), 'data-tb-pane') : '' ?></div>
<?php if ($c['unpaid'] && cdp_financeEnabled()): ?><div class="note bad" data-ho-live><i class="ic i-lock" aria-hidden="true"></i><span style="flex:1"><?= $c['unpaid'] ?> of <?= $np ?> not paid</span><?php if ($canPay): ?><a class="tbtn" href="<?= h(sl_route('RecordPayment', ['customer' => $c['id'], 'type' => count($c['byMod']['air']) ? 'shipment' : 'package'])) ?>" data-tb-pane>Take payment</a><?php endif; ?></div><?php endif; ?>
<div class="ph" data-ho-live><h2><span id="ho-count">0 of <?= $np ?></span> chosen</h2><button type="button" class="lk" id="ho-all" hidden>Tick all</button></div>
<div class="rowx" data-ho-live><label class="srch" style="flex:1"><i class="ic i-scan" aria-hidden="true"></i><input id="ho-scan-in" aria-label="Scan or type a tracking number" placeholder="Scan or type the label" autocomplete="off" autocapitalize="characters" spellcheck="false" enterkeyhint="done"></label><button class="mx-ib" type="button" id="ho-cam" aria-label="Scan with the camera"><i class="ic i-scan" aria-hidden="true"></i></button></div>
<section class="mx-scan" id="ho-camw" aria-label="Scanner" data-ho-live hidden><button type="button" class="mx-vf" data-e-scan="#ho-scan-in" aria-label="Start or stop the camera"><i></i><i></i><i></i><i></i><em></em></button><b>Scan each parcel to tick it</b><small>One label at a time</small></section>
<div class="note bad" id="ho-scanbad" role="alert" data-ho-live hidden><i class="ic i-x" aria-hidden="true"></i><span></span></div>
<div class="op-pks" id="ho-items" data-ho-live>
<?php foreach ($c['pkgs'] as $p): ?>
<div class="op-pk" data-item="<?= h($p['module'] . ':' . $p['oid']) ?>" data-trk="<?= h($p['id']) ?>" data-post="<?= h($p['post']) ?>" data-cleared="<?= $p['cleared'] ? 1 : 0 ?>" data-paid="<?= $p['paid'] || !cdp_financeEnabled() ? 1 : 0 ?>"><label class="op-ck"><input type="checkbox" class="r1-ck" disabled aria-label="Hand over <?= h($p['id']) ?>"><span class="op-tag"><?= $p['bay'] === '—' ? 'No bay' : h($p['bay']) ?></span><span class="tx"><b><?= h($p['what']) ?></b><small><span class="mono"><?= h($p['id']) ?></span> · <?= h($p['w']) ?></small></span><span class="sl-pill <?= !$p['cleared'] || (cdp_financeEnabled() && !$p['paid']) ? 'overdue' : 'delivered' ?>"><?= h(!$p['cleared'] ? 'Not cleared' : (cdp_financeEnabled() ? $p['pay'][0] : 'Ready')) ?></span></label><button type="button" class="mx-ib" data-ho-info aria-haspopup="dialog" aria-label="What is in <?= h($p['id']) ?>"><i class="ic i-info" aria-hidden="true"></i></button></div>
<?php endforeach; ?>
</div>
<?php if ($d['canPkg']): ?>
<div class="ph" data-ho-live><h2>Before you hand over</h2></div>
<div class="op-need" id="ho-checks" data-ho-live><label><i class="ic i-user" aria-hidden="true"></i><span>ID card checked</span><input type="checkbox" class="e-sw ho-need" aria-label="ID card checked" data-next="check the ID card"></label>
<?php if ($c['unpaid'] && cdp_financeEnabled()): ?><label><i class="ic i-dollar" aria-hidden="true"></i><span>Balance settled</span><input type="checkbox" class="e-sw ho-need" aria-label="Balance settled" data-next="settle the balance"></label><?php endif; ?>
<label><i class="ic i-edit" aria-hidden="true"></i><span>Customer signed</span><input type="checkbox" class="e-sw ho-need" aria-label="Customer signed" data-next="get the signature"></label></div>
<?php else: ?><div class="note info" data-ho-live><i class="ic i-lock" aria-hidden="true"></i><span>You can look up parcels here but not hand them over.</span></div><?php endif; ?>
<section id="ho-done" class="op-done" hidden tabindex="-1"><i class="op-okc"><i class="ic i-check" aria-hidden="true"></i></i><h2>Handed over</h2><p>Written to the hand-out log.</p><a class="tbtn pri" href="<?= h(sl_route('HandOut')) ?>">Next customer</a><a class="tbtn" id="ho-rest" href="<?= h(sl_route('HandOut', ['customer' => $c['id']])) ?>" hidden></a></section>
</div></section>
<section class="pn scr" aria-label="Pickup code" data-ho-live><div class="op-in op-fill">
<div class="op-code" id="ho-codebox">
<?php if ($d['canCode']): ?>
<div class="ph"><h2>Pickup code</h2><span class="sl-pill pending">Ask for it</span></div>
<div class="op-dg" role="group" aria-label="Pickup code, 6 digits"><?php for ($i = 1; $i <= 6; $i++): ?><input class="ho-digit" inputmode="none" pattern="[0-9]*" maxlength="1" aria-label="Digit <?= $i ?>" autocomplete="off"><?php endfor; ?></div>
<div class="note bad" id="ho-bad" role="alert" hidden><i class="ic i-x" aria-hidden="true"></i><span></span></div>
<div class="op-pad" data-op-pad=".ho-digit"><?php foreach (['1', '2', '3', '4', '5', '6', '7', '8', '9', 'Clear', '0', 'Del'] as $k): ?><button type="button" data-k="<?= $k ?>"><?= $k ?></button><?php endforeach; ?></div>
<small class="op-sent" id="ho-sent"><?= $c['code']['live'] ? 'Sent ' . h($c['code']['live']['sent_at']) . ($c['code']['live']['channels'] ? ' by ' . h(implode(', ', $c['code']['live']['channels'])) : '') : 'No code sent yet' ?></small>
<div class="rowx op-rowb" style="gap:10px"><button class="tbtn" style="flex:1" type="button" id="ho-send"><span><?= $c['code']['live'] ? 'Send again' : 'Send code' ?></span></button><?php if ($canSkip): ?><button class="tbtn" style="flex:1" type="button" data-sheet="skip" aria-haspopup="dialog">No code</button><?php endif; ?></div>
<?php else: ?><div class="note info"><i class="ic i-lock" aria-hidden="true"></i><span>You cannot check pickup codes. Ask a colleague who can.</span></div><?php endif; ?>
</div>
<div class="op-okb" id="ho-okb" role="status" hidden><i class="op-okc"><i class="ic i-check" aria-hidden="true"></i></i><span></span></div>
<?php if ($d['canPkg']): ?><div class="op-go"><small id="ho-next" aria-live="polite">Next: the pickup code</small><button class="tbtn red wide" type="button" id="ho-go">Hand over</button></div><?php endif; ?>
</div></section>
</div>
<?php endif; ?>
</div>
</div></main>
<?php
if ($canSkip) {
    $chips = '';
    foreach (['ID checked in person', 'Code not received', 'Known regular customer', 'Phone lost or off'] as $r) $chips .= '<button type="button" data-ho-why>' . h($r) . '</button>';
    sl_phoneSheet('skip', 'Hand over without the code?', '<form class="v2-shb" id="ho-skipf"><p class="mx-note">This is logged under your name. Check the customer’s ID first.</p><div class="mx-chips" role="group" aria-label="Reason">' . $chips . '</div><label class="mx-f"><small>Why is the code skipped?</small><input class="mx-in" name="reason" maxlength="200" minlength="4" required autocomplete="off"></label><div class="mx-btns"><button type="submit" class="mx-btn">Skip the code</button><button type="button" class="mx-btn sec" data-sheet-close>Back to the code</button></div></form>');
}
if ($c) sl_phoneSheet('parcel', 'Parcel', '<div class="v2-shb" id="ho-pk" data-pay="' . ($canPay ? h(sl_route('RecordPayment')) : '') . '" data-air="' . (sl_wpMay('courier_view.php') ? 1 : 0) . '" data-sea="' . (sl_wpMay('customer_packages_view.php') ? 1 : 0) . '"></div>');
