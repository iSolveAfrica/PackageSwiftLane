<?php
/**
 * M-Sync (sync.php), every role: the connection, what this phone keeps, and clearing it. Everything is read from the phone
 * itself by dataJs/sl/phone/personal.js: drafts (discard.js), the rider's copy of the route (rider_route.js), recent searches
 * and pages, and the app's own files (assets/swiftlane/pwa/worker.js). Nothing is sent later by itself in this app, so
 * there is no queue: what waits is a draft the person still has to save. $d: rider.
 */
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/personal.js';
require_once CDP_ROOT . '/helpers/finance_switch.php';
$fin = cdp_financeEnabled();
$needs = ['customer' => [$fin ? ['Paying a bill', 'We check the amount with the server first'] : null, ['Tracking a parcel', 'The status comes from the server each time'], ['Sending a message', 'It goes when you tap Send, not later']],
    'rider' => [['Accepting a job', 'Only one rider can get it'], ['Delivering a parcel', 'The code and the payment are checked live'], ['Sending a photo', 'Keep the page open until it says it is saved']],
    'staff' => [['Releasing a parcel', 'The code and any hold are checked live'], $fin ? ['Taking a payment', 'The balance is checked with the server first'] : null, ['Scanning in and out', 'Each scan is saved on the server at once']]][sl_ppRole()] ?? [];
sl_phoneSheet('clear', 'Clear this phone?', '<div class="v2-shb"><p data-sy-what>Drafts, recent searches and saved app files are removed from this phone. Nothing on the server changes, and you stay signed in.</p><div class="mx-btns"><button type="button" class="mx-btn bad" data-sy-clear>Clear this phone</button><button type="button" class="mx-btn sec" data-sheet-close>Keep it</button></div></div>');
?>
<?= sl_phoneTop('Offline and sync', '', ['back' => sl_ppHome()], sl_phoneMore(sl_ppMore('sync.php'))) ?>
<main class="mx-body" data-sync>
<section class="mx-k c2">
<div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-phone" aria-hidden="true"></i></span><small>On this phone</small></div><b data-sy-size>0</b><em data-sy-size-t>things saved</em></div>
<div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-edit" aria-hidden="true"></i></span><small>Waiting</small></div><b data-sy-wait>0</b><em data-sy-wait-t>drafts to finish</em></div>
</section>
<section class="mx-card v2-next"><div class="v2-nh"><span class="mx-li"><i class="ic i-cloud" aria-hidden="true"></i></span><span class="mx-rm"><b data-sy-net>Connected at <?= date('H:i') ?></b><small data-sy-net-t>This page was loaded from the server.</small></span></div><button type="button" class="mx-btn" data-sy-check>Check now</button></section>
<div data-sy-drafts-box hidden><div class="mx-sec"><h2>Drafts to finish</h2></div><section class="mx-card mx-list" data-sy-drafts></section></div>
<div class="mx-sec"><h2>Saved on this phone</h2></div>
<section class="mx-card mx-list" data-sy-list></section>
<section class="mx-card" data-sy-none hidden><?= sl_mxEmpty('phone', 'Nothing is saved here', 'Drafts and recent searches show up as you use the app.') ?></section>
<?php if ($d['rider']): ?><section class="mx-card mx-list"><a class="mx-row" href="rider_sync.php"><span class="mx-li"><i class="ic i-upload" aria-hidden="true"></i></span><span class="mx-rm"><b>Today’s deliveries</b><small>What the server has confirmed and what it has not</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a></section><?php endif; ?>
<div class="mx-sec"><h2>Needs a connection</h2></div>
<section class="mx-card"><?php foreach (array_filter($needs) as [$t, $s]): ?><div class="v2-chk"><span class="v2-dm"><i class="ic ic-sm i-lock" aria-hidden="true"></i></span><span><b><?= h($t) ?></b><small><?= h($s) ?></small></span></div><?php endforeach; ?></section>
<div class="mx-btns"><button type="button" class="mx-btn sec" data-sheet="clear" aria-haspopup="dialog" data-sy-open><i class="ic ic-sm i-trash" aria-hidden="true"></i>Clear this phone</button></div>
<p class="mx-note">Signing out removes drafts, recent searches<?= $d['rider'] ? ', recent pages and the copy of your route' : ' and recent pages' ?>. Passwords, codes and payment details are never saved here.</p>
</main>
