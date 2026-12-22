<?php
/**
 * Hand out at the counter (pickup_client.php): find the customer, check the pickup code, tick or scan each parcel, hand over.
 * Same $d as the web page (views/sl/data/warehouse.php sl_handOutData). Client: dataJs/sl/phone/handout.js, which reads
 * ajax/sl/handout_ajax.php (search, package) and writes ajax/sl/warehouse_ajax.php (verify_customer, send_customer,
 * skip_customer, handover), as the web page does. Pickup codes are never shown to staff.
 */
require_once __DIR__ . '/_e.php';
require_once CDP_ROOT . '/views/sl/data/wh_phone.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Hand out';
$slPhone['scripts'][] = 'dataJs/sl/phone/scan_box.js';
$slPhone['scripts'][] = 'dataJs/sl/phone/handout.js';
$c = $d['c'];
$asked = (int) ($_GET['customer'] ?? 0);
$canSkip = $c && $d['canCode'] && cdp_pickupCodeCanSkip($user);
$canPay = cdp_financeEnabled() && $user->cdp_hasPermission(['fs_record_payment', 'manage_account_payments', 'verify_payments']);
$pl = fn(int $n) => $n . ' parcel' . ($n === 1 ? '' : 's');
$rows = [
    $c && $user->cdp_hasPermission('view_client_list') ? ['icon' => 'user', 'label' => 'Customer profile', 'href' => sl_route('CustomerProfile', ['id' => $c['id']])] : null,
    $user->cdp_hasPermission(['view_warehouse_pickups', 'view_warehouse_delivery']) ? ['icon' => 'clock', 'label' => 'Today’s hand-outs', 'href' => sl_route('WarehousePickups', ['tab' => 'today'])] : null,
    sl_wpMay('handover_log.php') ? ['icon' => 'file', 'label' => 'Hand-out log', 'href' => sl_route('HandoverLog')] : null,
    sl_wpMay('warehouse_delivery.php') ? ['icon' => 'layers', 'label' => 'Hand out by consolidation', 'href' => 'warehouse_delivery.php?view=consolidations'] : null,
    sl_wpMay('pickup_aging.php') ? ['icon' => 'hourglass', 'label' => 'Waiting too long', 'href' => sl_route('PickupAging')] : null,
];
$bay = fn(string $b) => '<span class="wh-bay r1-bay' . ($b === '—' ? ' no' : '') . '"><small>Bay</small>' . ($b === '—' ? 'None' : h($b)) . '</span>';
?>
<?= sl_eTop('Hand out', $c ? '' : 'Counter at ' . $d['office'], $c ? sl_route('HandOut') : (sl_wpMay('warehouse.php') ? sl_route('Warehouse') : 'menu.php'), $rows, '', !$c) ?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-r1.css')) ?>">
<?php if (!$c): ?>
<main class="mx-body" id="ho-find">
<?php if ($asked): ?><div class="mx-ban warn" role="status"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>That customer was not found. Pick one below or search.</span></div><?php elseif ($d['track'] !== ''): ?><div class="mx-ban warn" role="status"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>No customer found for <?= h($d['track']) ?>. Check the number and try again.</span></div><?php endif; ?>
<form method="get" class="mx-srch" role="search" id="ho-sf"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" id="ho-q" value="<?= h($d['q']) ?>" aria-label="Who is collecting?" placeholder="Name, locker or tracking" autocomplete="off" autocapitalize="characters" spellcheck="false" enterkeyhint="search" maxlength="80"></label><button class="mx-ib r1-scanb" type="button" id="ho-scanb" aria-label="Scan a parcel label"><i class="ic i-scan" aria-hidden="true"></i></button></form>
<section class="mx-scan" id="ho-scanw" aria-label="Scanner" hidden><button type="button" class="mx-vf" data-e-scan="#ho-q" aria-label="Start or stop the camera"><i></i><i></i><i></i><i></i><em></em></button><b>Scan any parcel of the customer</b><small>Their parcels open by themselves</small></section>
<div class="mx-ban info" id="ho-hint" role="status" hidden><i class="ic ic-sm i-info" aria-hidden="true"></i><span></span></div>
<section class="mx-k c3"><?= sl_eKpi('users', 'Queue', sl_num($d['qN'])) ?><?= sl_eKpi('check', 'Today', sl_num($d['doneToday'])) ?><?= sl_eKpi('user', 'By you', sl_num($d['mine'])) ?></section>
<div class="mx-sec"><h2 id="ho-lt"><?= $d['q'] !== '' ? 'Matches' : 'Ready to collect' ?></h2><span class="v2-dim" id="ho-n" aria-live="polite"><?= $d['q'] === '' ? 'Longest wait first' : '' ?></span></div>
<section class="mx-card mx-list" id="ho-list"<?= $d['queue'] ? '' : ' hidden' ?>>
<?php foreach ($d['queue'] as $q): ?>
<a class="mx-row" href="<?= h($q['href']) ?>"><span class="mx-ava"><?= h($q['ini']) ?></span><span class="mx-rm"><b><?= h($q['name']) ?></b><small><?= h(($q['lock'] !== '' ? $q['lock'] . ' · ' : '') . 'ready ' . $q['wait']) ?></small></span><span class="mx-rr"><span class="sl-pill delivered"><?= h($q['nL']) ?></span></span></a>
<?php endforeach; ?>
</section>
<div id="ho-none"<?= $d['queue'] ? ' hidden' : '' ?>><?= sl_phoneState('box', $d['q'] !== '' ? 'No match' : 'Nobody is waiting', $d['q'] !== '' ? 'No customer with a ready parcel matches. Try a locker, phone or tracking number.' : 'Customers show here as soon as a parcel is ready for pickup.', sl_wpMay('locker_search.php') ? [['Search every parcel', sl_route('LockerSearch'), 1]] : []) ?></div>
<p class="mx-note" id="ho-more"<?= $d['qN'] > count($d['queue']) ? '' : ' hidden' ?>>Showing <?= count($d['queue']) ?> of <?= sl_num($d['qN']) ?>. Search to find the others.</p>
</main>
<?php elseif (!$c['pkgs']): ?>
<main class="mx-body"><?= sl_phoneState('box', 'Nothing to collect', $c['name'] . ' has no parcel ready at the counter.', array_filter([['Next customer', sl_route('HandOut')], sl_wpMay(sl_route('LockerSearch')) ? ['See all their parcels', sl_route('LockerSearch', ['q' => $c['lock'] !== '' ? $c['lock'] : $c['name']]), 1] : null])) ?></main>
<?php else: $n = count($c['pkgs']); ?>
<main class="mx-body" id="ho-flow" data-customer="<?= (int) $c['id'] ?>" data-verified="<?= h(json_encode($c['verifiedItems'])) ?>" data-many="<?= $d['canUser'] ? 1 : 0 ?>" data-hand="<?= $d['canPkg'] ? 1 : 0 ?>" data-code="<?= $d['canCode'] ? 1 : 0 ?>">
<div data-ho-live><?= sl_phoneSteps(['Code', 'Parcels', 'Checks'], 0) ?></div>
<section class="mx-card r1-cust" data-ho-live><span class="mx-ava"><?= h($c['ini']) ?></span><span class="mx-rm"><b><?= h($c['name']) ?></b><small><?= h(implode(' · ', array_filter([$c['lock'], $c['phone'] !== '' ? cdp_pickupCodeMask($c['phone']) : '', $pl($n)]))) ?></small></span><span class="sl-pill <?= h($c['payCls']) ?>"><?= h($c['payL']) ?></span></section>

<section class="mx-card mx-codew" id="ho-codebox" data-ho-live aria-label="Pickup code">
<?php if ($d['canCode']): ?>
<b class="r1-ct">Ask for the pickup code</b>
<small id="ho-sent"><?= $c['code']['live'] ? 'Sent ' . h($c['code']['live']['sent_at']) . ($c['code']['live']['channels'] ? ' by ' . h(implode(', ', $c['code']['live']['channels'])) : '') : 'No code sent yet. Send one, then type it here.' ?></small>
<div class="mx-code r1-code" role="group" aria-label="Pickup code, 6 digits"><?php for ($i = 1; $i <= 6; $i++): ?><input class="ho-digit" inputmode="numeric" pattern="[0-9]*" maxlength="1" aria-label="Digit <?= $i ?>" autocomplete="off"><?php endfor; ?></div>
<div class="mx-ban bad" id="ho-bad" role="alert" hidden><i class="ic ic-sm i-x" aria-hidden="true"></i><span></span></div>
<small>It checks itself on the last digit. Five wrong tries cancel the code.</small>
<div class="r1-two"><button class="mx-btn sec" type="button" id="ho-send"><i class="ic ic-sm i-send" aria-hidden="true"></i><span><?= $c['code']['live'] ? 'Send again' : 'Send code' ?></span></button><?php if ($canSkip): ?><button class="mx-btn sec" type="button" data-sheet="skip" aria-haspopup="dialog">No code</button><?php endif; ?></div>
<?php else: ?>
<div class="mx-ban info"><i class="ic ic-sm i-lock" aria-hidden="true"></i><span>You cannot check pickup codes. Ask a colleague who can, then open this customer again.</span></div>
<?php endif; ?>
</section>
<div class="mx-ban ok" id="ho-okb" role="status" data-ho-live hidden><i class="ic ic-sm i-check" aria-hidden="true"></i><span>Code checked. Give each parcel across and tick it.</span></div>

<div class="mx-sec" data-ho-live><h2>Parcels to fetch</h2><button type="button" class="mx-lnk r1-all" id="ho-all" hidden>Tick all</button></div>
<div class="r1-scan" data-ho-live><label class="mx-in"><i class="ic ic-sm i-scan" aria-hidden="true"></i><input id="ho-scan-in" aria-label="Scan or type a tracking number" placeholder="Scan or type the label" autocomplete="off" autocapitalize="characters" spellcheck="false" enterkeyhint="done"></label><button class="mx-ib" type="button" id="ho-cam" aria-label="Scan with the camera"><i class="ic i-scan" aria-hidden="true"></i></button></div>
<section class="mx-scan" id="ho-camw" aria-label="Scanner" data-ho-live hidden><button type="button" class="mx-vf" data-e-scan="#ho-scan-in" aria-label="Start or stop the camera"><i></i><i></i><i></i><i></i><em></em></button><b>Scan each parcel to tick it</b><small>One label at a time</small></section>
<div class="mx-ban bad" id="ho-scanbad" role="alert" data-ho-live hidden><i class="ic ic-sm i-x" aria-hidden="true"></i><span></span></div>
<section class="mx-card mx-list" id="ho-items" data-ho-live>
<?php foreach ($c['pkgs'] as $p): ?>
<div class="mx-row r1-pk" data-item="<?= h($p['module'] . ':' . $p['oid']) ?>" data-trk="<?= h($p['id']) ?>" data-post="<?= h($p['post']) ?>" data-cleared="<?= $p['cleared'] ? 1 : 0 ?>" data-paid="<?= $p['paid'] ? 1 : 0 ?>">
<label><input type="checkbox" class="r1-ck" disabled aria-label="Hand over <?= h($p['id']) ?>"><?= $bay($p['bay']) ?><span class="mx-rm"><b class="mono"><?= h($p['id']) ?></b><small><?= h($p['what']) ?></small><small><?= h($p['w']) ?> · <?= $p['module'] === 'sea' ? 'sea' : 'air' ?> · <?= h($p['days']) ?></small><?php if (!$p['cleared']): ?><em class="r1-bad">Not cleared by Accounts</em><?php elseif (!$p['paid']): ?><em class="r1-warn"><?= h($p['pay'][0]) ?></em><?php endif; ?></span></label>
<button type="button" class="mx-ib" data-ho-info aria-haspopup="dialog" aria-label="What is in <?= h($p['id']) ?>"><i class="ic ic-sm i-info" aria-hidden="true"></i></button>
</div>
<?php endforeach; ?>
</section>

<?php if ($d['canPkg']): ?>
<?= str_replace('<div class="mx-sec">', '<div class="mx-sec" data-ho-live>', sl_mxSec('Before you hand over')) ?>
<section class="mx-card mx-tgs" id="ho-checks" data-ho-live>
<label class="mx-tg"><span class="mx-rm"><b>ID card checked</b><small>The name matches the customer</small></span><input type="checkbox" class="e-sw ho-need" aria-label="ID card checked" data-next="check the ID card"></label>
<?php if ($c['unpaid']): ?><label class="mx-tg"><span class="mx-rm"><b>Balance settled</b><small><?= $c['unpaid'] ?> unpaid <?= $c['unpaid'] === 1 ? 'parcel' : 'parcels' ?></small></span><input type="checkbox" class="e-sw ho-need" aria-label="Balance settled" data-next="settle the balance"></label><?php endif; ?>
<label class="mx-tg"><span class="mx-rm"><b>Customer signed</b></span><input type="checkbox" class="e-sw ho-need" aria-label="Customer signed" data-next="get the signature"></label>
</section>
<?php if ($c['unpaid'] && $canPay): ?><div class="mx-btns" data-ho-live><a class="mx-btn sec" href="<?= h(sl_route('RecordPayment', ['customer' => $c['id'], 'type' => count($c['byMod']['air']) ? 'shipment' : 'package'])) ?>"><i class="ic ic-sm i-card" aria-hidden="true"></i>Take a payment first</a></div><?php endif; ?>
<?php else: ?>
<div class="mx-ban info" data-ho-live><i class="ic ic-sm i-lock" aria-hidden="true"></i><span>You can look up parcels here but not hand them over.</span></div>
<?php endif; ?>

<section id="ho-done" hidden tabindex="-1"><?= sl_phoneState('check', 'Handed over', 'Written to the hand-out log.', [['Next customer', sl_route('HandOut')]], 'ok') ?><div class="mx-btns"><a class="mx-btn sec" id="ho-rest" href="<?= h(sl_route('HandOut', ['customer' => $c['id']])) ?>" hidden></a></div></section>
</main>
<?php if ($d['canPkg']): ?><div class="mx-foot" data-ho-live><div class="b2-ft r1-ft"><span><small id="ho-next" aria-live="polite">Next: the pickup code</small><b id="ho-count">0 of <?= $n ?></b></span><button class="b2-cta go" type="button" id="ho-go">Hand over</button></div></div><?php endif; ?>
<?php
if ($canSkip) {
    $chips = '';
    foreach (['ID checked in person', 'Code not received', 'Known regular customer', 'Phone lost or off'] as $r) $chips .= '<button type="button" data-ho-why>' . h($r) . '</button>';
    sl_phoneSheet('skip', 'Hand over without the code?', '<form class="v2-shb" id="ho-skipf"><p class="mx-note">This is logged under your name. Check the customer’s ID first.</p><div class="mx-chips" role="group" aria-label="Reason">' . $chips . '</div><label class="mx-f"><small>Why is the code skipped?</small><input class="mx-in" name="reason" maxlength="200" minlength="4" required autocomplete="off"></label><div class="mx-btns"><button type="submit" class="mx-btn">Skip the code</button><button type="button" class="mx-btn sec" data-sheet-close>Back to the code</button></div></form>');
}
sl_phoneSheet('parcel', 'Parcel', '<div class="v2-shb" id="ho-pk" data-pay="' . ($canPay ? h(sl_route('RecordPayment')) : '') . '" data-air="' . (sl_wpMay('courier_view.php') ? 1 : 0) . '" data-sea="' . (sl_wpMay('customer_packages_view.php') ? 1 : 0) . '"></div>');
endif; ?>
