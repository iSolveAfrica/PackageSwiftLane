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
include __DIR__ . '/_chome.php';
require_once __DIR__ . '/_charts.php';
require_once CDP_ROOT . '/views/sl/data/phone_charts.php';
$slPhone['scripts'][] = 'dataJs/sl/phone/help_prompt.js';
?>
<header class="mx-top"><a class="mx-av" href="<?= h(sl_route('MyAccount')) ?>" aria-label="My account"><?= h($d['ini'] ?? '?') ?><i aria-hidden="true"></i></a><div class="mx-ttl"><h1>Home</h1></div><?= sl_phoneIcon('search', 'Track a parcel', sl_route('LiveTracking')) . sl_phoneIcon('bell', 'Notifications', sl_route('MyNotifications'), $unread) ?></header>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-customer-home.css')) ?>">
<?= sl_caCss() ?>
<main class="mx-body">
<header class="b3-hh"><a class="b3-av" href="<?= h(sl_route('MyAccount')) ?>" aria-label="My account"><?= h($d['ini'] ?? '?') ?></a><span class="b3-hg"><small><i class="ic ic-sm <?= $hour >= 18 || $hour < 5 ? 'i-moon' : 'i-sun' ?>" aria-hidden="true"></i><?= h($greet) ?></small><b><?= h($cuteFirst) ?></b></span><a class="b3-chat" href="support.php">Chat</a><a class="b3-bell" href="<?= h(sl_route('MyNotifications')) ?>" aria-label="Notifications<?= $unread ? ', ' . $unread . ' unread' : '' ?>"><i class="ic i-bell" aria-hidden="true"></i><?php if ($unread): ?><i><?= $unread > 99 ? '99+' : $unread ?></i><?php endif; ?></a></header>
<h2 class="b3-hl"><?php if ($readyN > 0): ?><?= $readyN ?> parcel<?= $readyN === 1 ? '' : 's' ?><span>need<?= $readyN === 1 ? 's' : '' ?> you today.</span><?php elseif ($needs > 0): ?><?= $needs ?> thing<?= $needs === 1 ? '' : 's' ?><span>need<?= $needs === 1 ? 's' : '' ?> you today.</span><?php else: ?>All caught up<span><?= (int) ($d['active'] ?? 0) > 0 ? (int) $d['active'] . ' on the move.' : 'Nothing on the move.' ?></span><?php endif; ?></h2>
<form class="b3-sp" method="get" action="<?= h(sl_route('LiveTracking')) ?>" role="search"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" aria-label="Tracking number" placeholder="Where’s your parcel?" autocomplete="off" autocapitalize="characters" maxlength="100" enterkeyhint="search"></form>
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
<?php if (!empty($d['canBills'])): ?><a class="fin <?= (int) $d['dueN'] > 0 ? 'warn' : '' ?>" href="<?= h(sl_route('MyBills')) ?>"><span class="b3-ki"><i class="ic ic-sm i-receipt" aria-hidden="true"></i></span><b title="<?= h($d['dueMoney'] ?? '') ?>"><?= h($d['dueShort'] ?? $d['dueMoney'] ?? '') ?></b><small>Balance due</small><em<?= ($d['dueAlso'] ?? '') !== '' ? ' style="white-space:normal"' : '' ?>><?= (int) $d['dueN'] ?> bill<?= (int) $d['dueN'] === 1 ? '' : 's' ?><?= ($d['dueAlso'] ?? '') !== '' ? ' ' . h(preg_replace('/\.\d\d$/', '', $d['dueAlso'])) : '' ?></em></a><?php else: ?><a class="" href="<?= h(sl_route('MyParcels')) ?>"><span class="b3-ki"><i class="ic ic-sm i-box" aria-hidden="true"></i></span><b><?= (int) ($d['year'] ?? 0) ?></b><small>This year</small><em>Parcels</em></a><?php endif; ?>
</section>
<?php require_once CDP_ROOT . '/views/sl/inc/promo.php'; sl_promoHero(['compact' => true]); ?>
<?php if ($todo): ?>
<?= sl_mxSec('Also waiting for you') ?>
<section class="mx-card mx-list"><?php foreach (array_slice($todo, 0, 3) as $a) echo sl_caLink($a['icon'], $a['title'], $a['label'], $a['href']); ?></section>
<?php endif; ?>
<?php if (!empty($d['nextActions']['unavailable'])): ?><p class="mx-note" role="status"><?= h(implode(', ', $d['nextActions']['unavailable'])) ?> could not be checked. Open this page again to retry.</p><?php endif; ?>
<?= sl_mxSec('Shipment overview', 'See all', sl_route('MyParcels')) ?>
<section class="b3-ov">
<div class="b3-ot"><div class="b3-oh"><span class="b3-oi"><i class="ic i-box" aria-hidden="true"></i></span></div><b><?= (int) ($d['active'] ?? 0) ?></b><small>Open parcels</small><div class="b3-of"><em><?= (int) ($d['atWh'] ?? 0) ?> at the hub</em><a href="<?= h(sl_route('LiveTracking')) ?>" aria-label="See open parcels"><i class="ic ic-sm i-arrow" aria-hidden="true"></i></a></div></div>
<div class="b3-ot"><div class="b3-oh"><span class="b3-oi"><i class="ic i-check" aria-hidden="true"></i></span></div><b><?= (int) ($d['deliveredYear'] ?? 0) ?></b><small>Delivered this year</small><div class="b3-of"><em><?= ($d['since'] ?? '') !== '' ? 'Since ' . h($d['since']) : (int) ($d['year'] ?? 0) . ' this year' ?></em><a href="<?= h(sl_route('MyParcels') . '?filter=delivered') ?>" aria-label="Open delivered parcels"><i class="ic ic-sm i-arrow" aria-hidden="true"></i></a></div></div>
</section>
<?php
// Parcels registered for them, a year of days: the same figures as the tablet home (Sea only while it is switched on).
$days = ['air' => []];
for ($i = sl_phoneDayGridDays() - 1; $i >= 0; $i--) $days['air'][date('Y-m-d', strtotime("-$i days"))] = 0;
if (sl_moduleEnabled('sea')) $days['sea'] = $days['air'];
foreach (['air' => 'cdb_add_order WHERE is_deleted = 0 AND is_pickup = 0 AND', 'sea' => 'cdb_customers_packages WHERE'] as $k => $t) {
    if (isset($days[$k])) foreach (sl_rows("SELECT DATE(order_date) AS k, COUNT(*) AS n FROM $t sender_id = :u AND order_date >= :s GROUP BY DATE(order_date)", [':u' => $uid, ':s' => array_key_first($days['air'])]) as $r) if (isset($days[$k][$r->k])) $days[$k][$r->k] = (int) $r->n;
}
$series = array_values(array_filter([['Air', 1, array_values($days['air'])], ['Sea', 2, array_values($days['sea'] ?? [])]], fn($s) => array_sum($s[2]) > 0));
if ($series): $slPhone['scripts'][] = 'dataJs/sl/phone/charts.js';
    $grid = ['title' => 'Your parcels', 'icon' => 'box', 'type' => 'grid', 'big' => 1, 'series' => $series]; ?>
<?= sl_phoneChartCss() ?><article class="mx-card pc-card big"><?= sl_phoneChartHead($grid) . sl_phoneDayGrid($grid, true) ?></article>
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
<section class="b3-cd b3-pl2"><?php foreach ($rows as $r): ?><a class="b3-pr" href="<?= h($r['href']) ?>"><span class="b3-oi"><i class="ic <?= $r['mode'] === 'Air' ? 'i-plane' : 'i-ship' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r['id']) ?><?= $r['from'] !== '—' ? ' · ' . h($r['from']) : '' ?></b><small><?= h($r['st']) ?> · <?= h($r['date']) ?><?= $r['c'] !== '—' && cdp_financeEnabled() ? ' · ' . h($r['c']) : '' ?></small><span class="b3-pb"><i style="<?= h($r['pg']) ?>"></i></span></span><span class="b3-st <?= $st($r) ?>"><?= h($r['st']) ?></span></a><?php endforeach; ?></section>
<?php else: ?>
<?= sl_mxEmpty('box', 'No parcels yet', 'Shop with your shipping address below and your parcels show up here.', !empty($d['canPrealert']) ? 'Pre-alert a parcel' : '', 'prealert_add.php') ?>
<?php endif; ?>
<?php if ($addr): ?>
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
