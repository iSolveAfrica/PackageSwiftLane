<?php
/** M-CAccount "Menu": the customer's full menu (customer_menu.php). Data: sl_caAccountData() (views/sl/data/customer_app.php). */
require_once __DIR__ . '/_ca_more.php';
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/cust_menu.js';
// Other words people type for the same page (the search box above the menu).
$caWords = [
    'Ship a parcel' => 'create shipment send book new', 'My parcels' => 'packages orders all', 'Air parcels' => 'plane flight shipments', 'Sea parcels' => 'boat container ocean packages shipments',
    'Pre-alerts' => 'announce incoming invoice tell us', 'Deliver to my door' => 'delivery request home rider', 'My deliveries' => 'rider door delivery', 'Delivery prices' => 'cost fee zone',
    'Pickup codes' => 'collect collection hand-out code locker', 'Track my parcels' => 'live tracking where map', 'Track a parcel' => 'search number where', 'My pickups' => 'collect from me',
    'My shipping addresses' => 'warehouse locker suite copy', 'Recipients' => 'people receiver contacts', 'Payments' => 'paid history money', 'My bills' => 'invoice owe pay balance due money', 'Receipts' => 'paid proof',
    'Profile' => 'photo name phone email picture', 'Security and ID' => 'password ghana card code sign in', 'Fingerprint sign-in' => 'face passkey', 'Notifications' => 'messages alerts',
    'Notification settings' => 'whatsapp sms email', 'Notice board' => 'news announcements', 'Shared files' => 'documents download', 'Get a quote' => 'price calculator rate cost how much',
    'My offers' => 'promo discount sale cheap', 'Print or share' => 'label receipt invoice link pdf',
    'Rewards and referrals' => 'points loyalty invite friends', 'Help and support' => 'chat contact call gee question', 'My requests' => 'ticket complaint problem damaged lost', 'Terms and what we carry' => 'banned prohibited rules', 'Close account' => 'delete',
];
$caRows = function (array $rows) use ($caWords): string {
    $out = '';
    foreach ($rows as [$icon, $label, $href, $count]) {
        $out .= '<a class="mx-row" data-cm-row data-icon="' . h($icon) . '" data-words="' . h($caWords[$label] ?? '') . '" href="' . h($href) . '"><span class="mx-li"><i class="ic i-' . h($icon) . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($label) . '</b></span>'
            . ($count > 0 ? '<span class="mx-cnt">' . sl_num($count) . '</span>' : '') . '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>';
    }
    return $out;
};
$d['account'] = array_values(array_filter($d['account'], fn($r) => $r[1] !== 'Account details & contacts')); // already under My shipping
foreach ($d['shipping'] as &$r) $r[1] = ['Air shipments' => 'Air parcels', 'Sea shipments' => 'Sea parcels'][$r[1]] ?? $r[1]; // one word in every list
unset($r);
if (!sl_moduleEnabled('sea')) $d['shipping'] = array_values(array_filter($d['shipping'], fn($r) => $r[1] !== 'Sea parcels'));
$d['account'][] = ['tag', 'My offers', 'my_offers.php', 0];
$d['account'][] = ['print', 'Print or share', sl_route('MyPrint'), 0];
$addrs = (array) ($d['addressesRaw'] ?? []);
$nAddr = count($addrs);
$sub = trim(($d['locker'] !== '' ? 'Locker ' . $d['locker'] : '') . ($d['tier'] !== '' ? ' · ' . $d['tier'] . ' member' : ''), ' ·');
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pages/CustomerApp.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-cust.css')) ?>">
<?= sl_caCss() ?>
<?= sl_phoneTop('Menu', trim($d['name'] . ($d['locker'] !== '' ? ' · ' . $d['locker'] : '')), ['avatar' => $d['ini'], 'href' => sl_route('MyAccount'), 'online' => true], sl_phoneIcon('search', 'Track a parcel', sl_route('PublicTracking')) . sl_phoneIcon('bell', 'Notifications', sl_route('MyNotifications'), (int) $d['unread'])) ?>
<main class="mx-body">
<div class="mx-srch v2-find"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" data-cm-q aria-label="Search help, bills, parcels" placeholder="Search help, bills, parcels…" autocomplete="off" enterkeyhint="search"></label></div>
<div class="v2-res" data-cm-found hidden><p class="mx-note" role="status" data-cm-count></p><section class="mx-card mx-list" data-cm-list></section>
<section class="mx-card v2-empty" data-cm-none hidden><i class="ic i-search" aria-hidden="true"></i><b>Nothing matches that</b><p>Try another word: bill, code, address and delivery all find a page.</p><button type="button" class="mx-btn sec" data-cm-clear>Clear search</button></section></div>
<div class="v2-rest" data-cm-rest>
<div class="mx-sec"><h2>Pinned</h2><small class="v2-dim" data-cm-pintxt>Suggested for you</small></div>
<section class="mx-act c4 v2-pins" data-cm-pins data-start="<?= h(json_encode(array_values(array_filter([sl_route('LiveTracking'), in_array('courier_add_client.php', array_column($d['shipping'], 2), true) ? 'courier_add_client.php' : '', sl_route('PickupCodes'), 'support.php'])))) ?>"></section>
<div class="v2-rest" data-cm-rec hidden><div class="mx-sec"><h2>Recent</h2></div><section class="mx-card mx-list" data-cm-recent></section></div>
<a class="b3-me" href="<?= h(sl_route('MyAccount')) ?>"><span class="b3-av lg" aria-hidden="true"><?= h($d['ini']) ?></span><span class="mx-rm"><b><?= h($d['name']) ?></b><?php if ($sub !== ''): ?><small><?= h($sub) ?></small><?php endif; ?><span class="b3-me2"><?php if ($d['idVerified']): ?><span class="b3-st ok">ID verified</span><?php endif; ?><span class="b3-st "><?= (int) $d['complete'] ?>% complete</span></span></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
<section class="b3-sc">
<a href="<?= h(sl_route('MyAccount')) ?>"><span><i class="ic i-user" aria-hidden="true"></i></span><small>My account</small></a>
<?php if ($d['canPickup']): ?><a href="pickup_add.php"><span><i class="ic i-truck" aria-hidden="true"></i></span><small>Request pickup</small></a>
<?php else: ?><a href="<?= h(sl_route('DeliveryRequest')) ?>"><span><i class="ic i-truck" aria-hidden="true"></i></span><small>Deliver to my door</small></a><?php endif; ?>
<?php if ($nAddr): ?><button type="button" data-sl-open="ap-pop"><span><i class="ic i-pin" aria-hidden="true"></i></span><small>Shipping addresses</small></button>
<?php else: ?><a href="<?= h(sl_route('UserHome')) ?>#addresses"><span><i class="ic i-pin" aria-hidden="true"></i></span><small>Shipping addresses</small></a><?php endif; ?>
<a href="<?= h(sl_route('AccountSecurity')) ?>"><span><i class="ic i-lock" aria-hidden="true"></i></span><small>Password and sign-in</small></a>
<a href="passkeys.php"><span><i class="ic i-key" aria-hidden="true"></i></span><small>Fingerprint sign-in</small></a>
<a href="<?= h(sl_route('CustomerNotifications')) ?>"><span><i class="ic i-bell" aria-hidden="true"></i></span><small>Notification settings</small></a>
</section>
<section class="b3-cd b3-th"><span class="mx-li"><i class="ic i-sun" aria-hidden="true"></i></span><span class="mx-rm"><b>Theme</b><small>Follows your device until you pick</small></span><div class="b3-mini" role="group" aria-label="Theme"><button type="button" data-sl-set-theme="light">Light</button><button type="button" data-sl-set-theme="dark">Dark</button></div></section>
<?php if ($nAddr): ?>
<div class="mx-sec"><h2>My shipping addresses</h2><button type="button" class="mx-lnk" data-sl-open="ap-pop">Copy</button></div>
<section class="mx-card mx-list">
<?php foreach ($addrs as $a): $line = implode(' · ', array_filter([trim((string) $a['address1'], " ·\u{00B7}"), trim((string) ($a['address2'] ?? ''))], fn($v) => $v !== '')); ?>
<button type="button" class="mx-row pc-addr-b" data-sl-open="ap-pop"><span class="mx-li"><i class="ic i-pin" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($a['label']) ?></b><small><?= h($line !== '' ? $line : 'Open the card to copy it') ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></button>
<?php endforeach; ?>
</section>
<?php endif; ?>
<details class="mx-grp" open><summary><span class="mx-gi"><i class="ic ic-sm i-box" aria-hidden="true"></i></span><span>My shipping</span><small><?= count($d['shipping']) ?></small><i class="ic ic-sm i-down" aria-hidden="true"></i></summary><section class="mx-card mx-list"><?= $caRows($d['shipping']) ?></section></details>
<details class="mx-grp" open><summary><span class="mx-gi"><i class="ic ic-sm i-user" aria-hidden="true"></i></span><span>Account</span><small><?= count($d['account']) ?></small><i class="ic ic-sm i-down" aria-hidden="true"></i></summary><section class="mx-card mx-list"><?= $caRows($d['account']) ?></section></details>
<?= sl_mxSec('More for you') ?>
<section class="mx-card mx-list"><?php require_once CDP_ROOT . '/helpers/sl_phone_tools.php'; foreach (sl_phoneOwnTools() as [$l, $s, $ic, $u]) echo sl_caLink($ic, $l, $s, $u); ?>
<?= sl_caLink('phone', 'Talk to ' . (function_exists('cdp_kingName') ? cdp_kingName() : 'Mr. GEE'), 'Type or speak your question', 'support.php') ?></section>
<a class="b3-cd b3-help" href="support.php"><span class="b3-oi"><i class="ic i-help" aria-hidden="true"></i></span><span class="mx-rm"><b>Help and support</b><small>Chat, requests and the help centre</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
<a class="mx-btn sec" href="logout.php"><i class="ic ic-sm i-logout" aria-hidden="true"></i>Sign out</a>
<p class="b3-cap"><?= h($core->site_name ?? 'Swift Lane') ?> customer app · <a href="<?= h(sl_route('Main')) ?>?view=web">view the full website</a></p>
</div>
</main>
