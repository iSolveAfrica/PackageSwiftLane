<?php
/**
 * M-CHome (index.php, customer, view ClientDashboard): greeting, parcel counts, ready-for-pickup card, overview,
 * the last 7 days of registered parcels, quick links, active parcels and the shipping address.
 * Data: sl_clientDashboardData(); plus the unread count and the first parcel ready for pickup (own rows only).
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once __DIR__ . '/_ca_more.php';
global $core;
$slPhone['nav'] = 'customer';
$slPhone['tab'] = 'Home';
$uid = (int) ($d['uid'] ?? 0);
$unread = (int) sl_scalar('SELECT COUNT(*) FROM cdb_notifications_users WHERE user_id = :u AND notification_read = 0', [':u' => $uid]);
$hour = (int) date('G');
$greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
// The parcels waiting at the hub (own rows only): the first one is the card at the top.
$readyN = (int) ($d['ready'] ?? 0);
$ready = $readyN > 0 ? sl_portalShipments($uid, 1, 0, '', 'ready')[0] ?? null : null;
$st = function (array $r): string {
    if (stripos($r['st'], 'ready') !== false) return 'ok';
    if (in_array($r['st'], ['Delivered', 'Picked up'], true)) return 'ink';
    if (in_array($r['cls'], ['overdue'], true) || stripos($r['st'], 'payment') !== false) return 'bad';
    return $r['mode'] === 'Air' ? 'air' : 'am';
};
$act = (array) ($d['parcelActivity'] ?? []);
$week = array_slice($act, -7, 7, true);
$weekTop = max(5, ...array_values($week ?: [0]));
$weekSum = array_sum($week);
$prevSum = array_sum(array_slice($act, 0, 7));
$rate = (float) ($core->exchange_rate ?? 0);
$addrs = (array) ($d['addresses'] ?? []);
$addr = $addrs[0] ?? null;
$ship = $d['mobileRows'][0] ?? null; // newest parcel still on its way
// What needs the customer: parcels to collect, then bills, deliveries and pre-alerts (helpers/customer_actions.php).
$todo = !empty($d['nextActions']['allowed']) ? array_values((array) $d['nextActions']['items']) : [];
$needs = $readyN + count($todo);
$first = $ready ? null : array_shift($todo);
$where = function (array $r) use ($d): array {
    // Four plain steps for the journey dots, from the parcel's own status.
    if (stripos($r['st'], 'ready') !== false) return [['Received', 'Landed', 'Ready', 'Collected'], 2];
    $row = sl_row('SELECT status_courier FROM ' . ($r['src'] === 'air' ? 'cdb_add_order' : 'cdb_customers_packages') . ' WHERE order_id = :id AND sender_id = :u', [':id' => $r['oid'], ':u' => (int) $d['uid']]);
    $i = (int) (sl_trackSteps((int) ($row->status_courier ?? 1), $r['mode'] === 'Air')['index'] ?? 0);
    return [['Registered', 'Packed', 'In transit', 'In Accra', 'Delivered'], $i];
};
// The greeting uses one word: the first part of the first name, in normal case (HENRY NTIAKO AYI -> Henry).
$cuteFirst = (string) (preg_split('/\s+/u', trim((string) ($d['first'] ?? '')))[0] ?? '');
$cuteFirst = $cuteFirst !== '' ? mb_convert_case(mb_strtolower($cuteFirst), MB_CASE_TITLE, 'UTF-8') : 'there';
$slPhone['scripts'][] = 'dataJs/sl/phone/help_prompt.js';
$rows = (array) ($d['mobileRows'] ?? []);
if (!$rows) $rows = array_slice((array) ($d['rows'] ?? []), 0, 3);
?>
<header class="mx-top"><a class="mx-av" href="<?= h(sl_route('MyAccount')) ?>" aria-label="My account"><?= h($d['ini'] ?? '?') ?><i aria-hidden="true"></i></a><div class="mx-ttl"><h1>Home</h1></div><?= sl_phoneIcon('search', 'Track a parcel', sl_route('LiveTracking')) . sl_phoneIcon('bell', 'Notifications', sl_route('MyNotifications'), $unread) ?></header>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-customer-home.css')) ?>">
<?= sl_caCss() ?>
<main class="mx-body">
<header class="b3-hh"><a class="b3-av" href="<?= h(sl_route('MyAccount')) ?>" aria-label="My account"><?= h($d['ini'] ?? '?') ?></a><span class="b3-hg"><small><i class="ic ic-sm <?= $hour >= 18 || $hour < 5 ? 'i-moon' : 'i-sun' ?>" aria-hidden="true"></i><?= h($greet) ?></small><b><?= h($cuteFirst) ?></b></span><a class="b3-chat" href="support.php">Chat</a><a class="b3-bell" href="<?= h(sl_route('MyNotifications')) ?>" aria-label="Notifications<?= $unread ? ', ' . $unread . ' unread' : '' ?>"><i class="ic i-bell" aria-hidden="true"></i><?php if ($unread): ?><i><?= $unread > 99 ? '99+' : $unread ?></i><?php endif; ?></a></header>
<h2 class="b3-hl"><?php if ($readyN > 0): ?><?= $readyN ?> parcel<?= $readyN === 1 ? '' : 's' ?><span>need<?= $readyN === 1 ? 's' : '' ?> you today.</span><?php elseif ($needs > 0): ?><?= $needs ?> thing<?= $needs === 1 ? '' : 's' ?><span>need<?= $needs === 1 ? 's' : '' ?> you today.</span><?php else: ?>All caught up<span><?= (int) ($d['active'] ?? 0) > 0 ? (int) $d['active'] . ' on the move.' : 'Nothing on the move.' ?></span><?php endif; ?></h2>
<div class="b3-sr"><a class="b3-sp" href="<?= h(sl_route('PublicTracking')) ?>"><i class="ic i-search" aria-hidden="true"></i><span>Where’s your parcel?</span></a><a class="b3-scan" href="<?= h(sl_route('LiveTracking')) ?>" aria-label="Track my parcels"><i class="ic i-scan" aria-hidden="true"></i></a></div>
<?php if ($ready || $first || $ship): $card = $ready ?: ($first ? null : $ship); ?>
<section class="mx-card v2-next" aria-label="Next step">
<?php if ($card): [$steps, $at] = $where($card); ?>
<a class="v2-nh" href="<?= h($card['href']) ?>"><span class="mx-li"><i class="ic <?= $card['mode'] === 'Air' ? 'i-plane' : 'i-ship' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= $ready ? ($readyN === 1 ? 'Your parcel is ready to collect' : $readyN . ' parcels ready to collect') : h($card['from'] !== '—' ? $card['from'] : 'Your newest parcel') ?></b><small><span class="mono"><?= h($card['id']) ?></span> · <?= h($card['mode']) ?><?= $card['w'] !== '—' ? ' · ' . h($card['w']) : '' ?></small></span><span class="sl-pill <?= $ready ? 'delivered' : 'transit' ?>"><?= h($ready ? 'Ready' : $card['st']) ?></span></a>
<?= sl_phoneRoute($steps, $at) ?>
<div class="mx-two"><?php if ($ready): ?><a class="mx-btn" href="<?= h(sl_route('PickupCodes')) ?>">Show code</a><a class="mx-btn sec" href="<?= h(sl_route('DeliveryRequest')) ?>">Deliver to me</a><?php else: ?><a class="mx-btn" href="<?= h(sl_route('LiveTracking') . '?q=' . rawurlencode($card['id'])) ?>">Track live</a><a class="mx-btn sec" href="<?= h($card['href']) ?>">See parcel</a><?php endif; ?></div>
<div class="v2-last"><i class="ic ic-sm i-clock" aria-hidden="true"></i><span><?= $ready ? 'Bring your ID and the pickup code. ' : '' ?>Registered <?= h($card['date']) ?>.</span></div>
<?php else: ?>
<a class="v2-nh" href="<?= h($first['href']) ?>"><span class="mx-li"><i class="ic i-<?= h($first['icon']) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($first['title']) ?></b><small><?= h($first['detail']) ?></small></span></a>
<a class="mx-btn" href="<?= h($first['href']) ?>"><?= h($first['label']) ?></a>
<?php endif; ?>
</section>
<?php endif; ?>
<section class="b3-kp">
<a class="" href="<?= h(sl_route('LiveTracking')) ?>"><span class="b3-ki"><i class="ic ic-sm i-plane" aria-hidden="true"></i></span><b><?= (int) ($d['onWay'] ?? 0) ?></b><small>On the way</small><em><?= (int) ($d['active'] ?? 0) ?> active</em></a>
<a class="" href="<?= h(sl_route('MyParcels')) ?>"><span class="b3-ki"><i class="ic ic-sm i-warehouse" aria-hidden="true"></i></span><b><?= (int) ($d['atWh'] ?? 0) ?></b><small>At warehouse</small><em>In process</em></a>
<a class="<?= (int) ($d['ready'] ?? 0) > 0 ? 'ok' : '' ?>" href="<?= h(sl_route('PickupCodes')) ?>"><span class="b3-ki"><i class="ic ic-sm i-key" aria-hidden="true"></i></span><b><?= (int) ($d['ready'] ?? 0) ?></b><small>Ready</small><em><?= (int) ($d['ready'] ?? 0) > 0 ? 'Bring ID' : 'Nothing yet' ?></em></a>
<?php if (!empty($d['canBills'])): ?><a class="fin <?= (int) $d['dueN'] > 0 ? 'warn' : '' ?>" href="<?= h(sl_route('MyBills')) ?>"><span class="b3-ki"><i class="ic ic-sm i-receipt" aria-hidden="true"></i></span><b><?= h($d['dueMoney'] ?? '') ?></b><small>Balance due</small><em><?= (int) $d['dueN'] ?> bill<?= (int) $d['dueN'] === 1 ? '' : 's' ?></em></a><?php else: ?><a class="" href="<?= h(sl_route('MyParcels')) ?>"><span class="b3-ki"><i class="ic ic-sm i-box" aria-hidden="true"></i></span><b><?= (int) ($d['year'] ?? 0) ?></b><small>This year</small><em>Parcels</em></a><?php endif; ?>
</section>
<?php if ($todo): ?>
<?= sl_mxSec('Also waiting for you') ?>
<section class="mx-card mx-list"><?php foreach (array_slice($todo, 0, 3) as $a) echo sl_caLink($a['icon'], $a['title'], $a['label'], $a['href']); ?></section>
<?php endif; ?>
<?php if (!empty($d['nextActions']['unavailable'])): ?><p class="mx-note" role="status"><?= h(implode(', ', $d['nextActions']['unavailable'])) ?> could not be checked. Open this page again to retry.</p><?php endif; ?>
<?= sl_mxSec('Shipment overview', 'See all', sl_route('MyParcels')) ?>
<section class="b3-ov">
<div class="b3-ot"><div class="b3-oh"><span class="b3-oi"><i class="ic i-box" aria-hidden="true"></i></span></div><b><?= (int) ($d['active'] ?? 0) ?></b><small>Parcels moving</small><div class="b3-of"><em><?= (int) ($d['atWh'] ?? 0) ?> at the warehouse</em><a href="<?= h(sl_route('LiveTracking')) ?>" aria-label="Open parcels moving"><i class="ic ic-sm i-arrow" aria-hidden="true"></i></a></div></div>
<div class="b3-ot"><div class="b3-oh"><span class="b3-oi"><i class="ic i-check" aria-hidden="true"></i></span></div><b><?= (int) ($d['deliveredYear'] ?? 0) ?></b><small>Delivered this year</small><div class="b3-of"><em><?= ($d['since'] ?? '') !== '' ? 'Since ' . h($d['since']) : (int) ($d['year'] ?? 0) . ' this year' ?></em><a href="<?= h(sl_route('MyParcels') . '?filter=delivered') ?>" aria-label="Open delivered parcels"><i class="ic ic-sm i-arrow" aria-hidden="true"></i></a></div></div>
</section>
<?php if ($week):
    // Range picker data: the last 7 days, this month by day, this year by month.
    $hc = [
        'week' => ['name' => 'This week', 'note' => 'Parcels registered for you each day over the last 7 days.', 'prev' => (int) $prevSum,
            'tip' => sl_date((string) array_key_last($week), 'D j M Y'),
            'bars' => array_map(fn($day, $n) => ['l' => date('D', strtotime($day)), 't' => sl_date($day, 'D j M'), 'v' => (int) $n], array_keys($week), array_values($week))],
        'month' => ['name' => 'This month', 'note' => 'Parcels registered for you each day in ' . date('F') . '.', 'prev' => (int) ($d['actPrevMonth'] ?? 0),
            'tip' => h(date('F Y')),
            'bars' => array_map(fn($day, $n) => ['l' => (string) (int) date('j', strtotime($day)), 't' => sl_date($day, 'D j M'), 'v' => (int) $n], array_keys((array) ($d['actMonth'] ?? [])), array_values((array) ($d['actMonth'] ?? [])))],
        'year' => ['name' => 'This year', 'note' => 'Parcels registered for you each month in ' . date('Y') . '.', 'prev' => (int) ($d['actPrevYear'] ?? 0),
            'tip' => h(date('Y')),
            'bars' => array_map(fn($ym, $n) => ['l' => date('M', strtotime($ym . '-01')), 't' => date('F Y', strtotime($ym . '-01')), 'v' => (int) $n], array_keys((array) ($d['actYear'] ?? [])), array_values((array) ($d['actYear'] ?? [])))],
    ];
    $slPhone['scripts'][] = 'dataJs/sl/phone/home_chart.js';
?>
<section class="b3-wk" data-hc aria-label="Parcels registered for you"><div class="b3-wkh"><b>Overview</b><div class="b3-rng" role="group" aria-label="Range"><button type="button" class="on" data-hc-r="week" aria-pressed="true">7 days</button><button type="button" data-hc-r="month" aria-pressed="false">Month</button><button type="button" data-hc-r="year" aria-pressed="false">Year</button></div></div><div class="b3-wkb"><div class="b3-ya" aria-hidden="true" data-hc-ya><?php for ($k = 5; $k >= 0; $k--): ?><span><?= h((string) round($weekTop * $k / 5)) ?></span><?php endfor; ?></div><div class="b3-bs" data-hc-bars><?php $last = array_key_last($week); foreach ($week as $day => $n): ?><span class="<?= $day === $last ? 'cur' : '' ?>" title="<?= h(sl_date($day, 'D j M')) ?>: <?= (int) $n ?>"><i style="height:<?= max(3, round($n / $weekTop * 100)) ?>%"></i><small><?= h(date('D', strtotime($day))) ?></small></span><?php endforeach; ?><div class="b3-tip" style="right:0"><span><?= h(sl_date($last, 'D j M Y')) ?></span><div><small>Registered</small><b><?= (int) $week[$last] ?></b></div><div><small>This week</small><em><?= $weekSum ?><?= $prevSum ? ' vs ' . $prevSum : '' ?></em></div></div></div></div></section>
<p class="mx-note" data-hc-note>Parcels registered for you each day over the last 7 days.</p>
<script type="application/json" id="hc-data"><?= json_encode($hc, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<?php endif; ?>
<?= sl_mxSec('Quick links') ?>
<section class="b3-qa">
<?php if (!empty($d['canShip'])): ?><a href="courier_add_client.php"><span><i class="ic i-plus" aria-hidden="true"></i></span><small>Ship a parcel</small></a><?php endif; ?>
<?php if (!empty($d['canPrealert'])): ?><a href="prealert_add.php"><span><i class="ic i-inbox" aria-hidden="true"></i></span><small>Pre-alert</small></a><?php endif; ?>
<a href="delivery_request.php"><span><i class="ic i-truck" aria-hidden="true"></i></span><small>Request delivery</small></a>
<a href="<?= h(sl_route('PickupCodes')) ?>"><span><i class="ic i-key" aria-hidden="true"></i></span><small>Pickup codes</small></a>
<?php if (!empty($d['canBills'])): ?><a href="<?= h(sl_route('MyBills')) ?>"><span><i class="ic i-receipt" aria-hidden="true"></i><?php if ((int) $d['dueN'] > 0): ?><em><?= (int) $d['dueN'] ?> due</em><?php endif; ?></span><small>Pay bills</small></a><?php endif; ?>
<a href="support.php"><span><i class="ic i-help" aria-hidden="true"></i></span><small>Get help</small></a>
</section>
<?php if ($rate > 0): ?><a class="b3-fx" href="<?= h(sl_route('QuoteCalculator')) ?>"><i class="ic ic-sm i-globe" aria-hidden="true"></i><span>USD 1 = <b>GH₵<?= h(number_format($rate, 2)) ?></b></span><small>rate used for prices</small></a><?php endif; ?>
<?= sl_mxSec('Your parcels', 'View all', sl_route('MyParcels')) ?>
<?php if ($rows): ?>
<section class="b3-cd b3-pl2"><?php foreach ($rows as $r): ?><a class="b3-pr" href="<?= h($r['href']) ?>"><span class="b3-oi"><i class="ic <?= $r['mode'] === 'Air' ? 'i-plane' : 'i-ship' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r['id']) ?><?= $r['from'] !== '—' ? ' · ' . h($r['from']) : '' ?></b><small><?= h($r['st']) ?> · <?= h($r['date']) ?><?= $r['c'] !== '—' ? ' · ' . h($r['c']) : '' ?></small><span class="b3-pb"><i style="<?= h($r['pg']) ?>"></i></span></span><span class="b3-st <?= $st($r) ?>"><?= h($r['st']) ?></span></a><?php endforeach; ?></section>
<?php else: ?>
<?= sl_mxEmpty('box', 'No parcels yet', 'Shop with your shipping address below and your parcels show up here.', !empty($d['canPrealert']) ? 'Pre-alert a parcel' : '', 'prealert_add.php') ?>
<?php endif; ?>
<?php if ($addr): $city = trim($addr['city'] . ' ' . $addr['zip']); $fields = array_filter([
    'Name' => $addr['recipient'] . ($addr['hasLocker'] || ($d['locker'] ?? '') === '' ? '' : ' (' . $d['locker'] . ')'),
    'Address' => trim(implode(', ', array_filter($addr['lines'], fn($l) => $l !== $city)), " ·\u{00B7}"),
    'Suite' => $addr['hasLocker'] || ($d['locker'] ?? '') === '' ? '' : 'Suite ' . $d['locker'],
    'City and ZIP' => $city, 'Phone' => $addr['phone'],
], fn($v) => trim((string) $v) !== ''); ?>
<?= sl_mxSec('Shipping address', 'All addresses', 'client_virtual_mail_box_addresses.php') ?>
<section class="b3-cd b3-ad" id="addresses"><div class="b3-ch"><span class="mx-rm"><b>Your <?= h($addr['label']) ?> address</b><small>Use it at checkout<?= $addr['transit'] !== '' ? ' · ' . h($addr['transit']) : '' ?></small></span><?php if ($addr['cc'] !== ''): ?><span class="b3-flag"><?= h($addr['cc']) ?></span><?php endif; ?></div>
<?php foreach ($fields as $l => $v): ?><div class="b3-cr"><span><small><?= h($l) ?></small><b><?= h($v) ?></b></span><button type="button" class="b3-cp" data-sl-copy="<?= h($v) ?>" aria-label="Copy <?= h(mb_strtolower($l)) ?>"><i class="ic ic-sm i-copy" aria-hidden="true"></i></button></div><?php endforeach; ?>
<div class="b3-row2"<?= count($addrs) > 1 ? '' : ' style="grid-template-columns:1fr"' ?>><button type="button" class="b3-gh" data-sl-copy="<?= h($addr['full']) ?>"><i class="ic ic-sm i-copy" aria-hidden="true"></i>Copy full address</button><?php if (count($addrs) > 1): ?><a class="b3-gh" href="client_virtual_mail_box_addresses.php"><i class="ic ic-sm i-globe" aria-hidden="true"></i><?= count($addrs) - 1 ?> more</a><?php endif; ?></div></section>
<?php endif; ?>
<?= sl_mxSec('Need a hand?', 'Help centre', 'support.php?view=help') ?>
<div class="b3-pl">
<a href="support.php"><i class="ic ic-sm i-route" aria-hidden="true"></i>Where is my parcel?</a>
<a href="support.php?view=help"><i class="ic ic-sm i-clock" aria-hidden="true"></i>Pickup hours</a>
<a href="terms.php"><i class="ic ic-sm i-ban" aria-hidden="true"></i>What can I ship?</a>
<a href="<?= h(sl_route('QuoteCalculator')) ?>"><i class="ic ic-sm i-dollar" aria-hidden="true"></i>Get a quote</a>
</div>
</main>
