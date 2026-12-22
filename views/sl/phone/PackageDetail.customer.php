<?php
/**
 * M-CPackage (customer_packages_view.php for a customer, view PackageDetail): one sea package.
 * $d = views/sl/data/packages.php sl_packageDetailData(). Hero, next step, actions, boxes, details, payment,
 * files, tracking, container, pickup code, delivery history. ?journey=1 is served by ParcelJourney (controller).
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
$slPhone['nav'] = 'customer';
$slPhone['tab'] = 'Parcels';
require_once __DIR__ . '/_ca_more.php';
if (in_array((int) ($d['raw'] ?? 0), [6, 32], true)) $d['st'] = 'Ready for pickup'; // the customer's word for the status
$stage = max(1, min(5, (int) ($d['stage'] ?? 1)));
$ready = in_array((int) ($d['raw'] ?? 0), [6, 32], true);
$done = !empty($d['done']);
$unpaid = !empty($d['can']['pay']);
$pct = $done ? 100 : (int) round($stage / 5 * 100);
$boxN = (int) ($d['boxN'] ?? 0);
$what = $boxN > 1 ? $boxN . ' boxes' : (($d['boxes'][0]['what'] ?? '') !== '' ? mb_strimwidth((string) $d['boxes'][0]['what'], 0, 26, '…') : '1 box');
$events = (array) ($d['events'] ?? []);          // newest first
$steps = (array) ($d['steps'] ?? []);
$todo = array_slice($steps, $stage);
$code = $d['code'] ?? ['verified' => false, 'live' => null];
$digits = '';
if ($ready && !$done && empty($code['verified']) && sl_tableExists('cdb_pickup_codes')) {
    try { $live = cdp_pickupCodeLiveFor('sea', [(int) $d['id']]); $digits = !empty($live[0]) && ctype_digit((string) $live[0]->code) && !empty($live[0]->last_sent_at) ? (string) $live[0]->code : ''; } catch (Throwable $e) { $digits = ''; }
}
$journey = sl_route('PackageDetail', ['id' => (int) $d['id'], 'journey' => 1]);
$deliverHref = sl_route('DeliveryRequest', ['parcel' => (int) $d['id'], 'module' => 'sea']);
$hub = (string) ($d['office'] ?? '');
$hero = $done || $ready ? 'h-ok' : ($unpaid ? 'h-warn' : '');
$icFor = function (string $t): string {
    $s = strtolower($t);
    if (str_contains($s, 'ready')) return 'i-key';
    if (str_contains($s, 'deliver') || str_contains($s, 'picked') || str_contains($s, 'handed')) return 'i-check';
    if (str_contains($s, 'port') || str_contains($s, 'arriv')) return 'i-pin';
    if (str_contains($s, 'load') || str_contains($s, 'ship') || str_contains($s, 'transit')) return 'i-ship';
    return 'i-clock';
};
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-cust-parcels.css')) ?>">
<?php require_once __DIR__ . '/_ca_more.php'; ?>
<?= sl_caCss() ?>
<?= sl_phoneTop((string) $d['trk'], '', ['back' => sl_route('SeaPackages')], sl_phoneIcon('help', 'Get help', 'support.php?about=package:' . (int) $d['id'])) ?>
<main class="mx-body">
<section class="mx-hero <?= h($hero) ?>"><div class="mx-hk">Sea · <?= h($what) ?><span class="mx-tag">Sea</span></div><b class="mx-hv"><?= h($done ? ($d['handLabel'] ?: 'Handed over') : ucfirst(strtolower((string) $d['st']))) ?></b><small>Step <?= $stage ?> of 5<?= ($d['registered'] ?? '') !== '' ? ' · registered ' . h($d['registered']) : '' ?><?= ($d['eta'] ?? 'Not set') !== 'Not set' ? ' · est. arrival ' . h($d['eta']) : '' ?></small><div class="mx-prog" role="img" aria-label="<?= $pct ?>% of the way"><i style="width:<?= max(4, $pct) ?>%"></i></div></section>
<?php if ($ready && !$done): ?>
<section class="b1-next"><div><span><i class="ic i-key" aria-hidden="true"></i></span><div><b>Ready for pickup: bring ID and code</b><small><?= h($hub !== '' && $hub !== '—' ? $hub . '. ' : '') ?>Someone else can collect with your code and their ID.</small></div></div><div class="b1-pair"><a class="b1-amb" href="get_parcel.php?id=<?= (int) $d['id'] ?>&amp;t=sea" style="min-height:48px;font-size:14px">Get my parcel</a><a class="b1-wht" href="<?= h($deliverHref) ?>" style="min-height:48px;font-size:14px"><i class="ic ic-sm i-truck" aria-hidden="true"></i> Deliver it</a></div></section>
<?php elseif ($unpaid): ?>
<section class="b1-next"><div><span><i class="ic i-receipt" aria-hidden="true"></i></span><div><b><?= h($d['total']) ?> to pay</b><small>Settle the bill so the package is released as soon as it is ready.</small></div></div><div class="b1-pair"><a class="b1-amb" href="add_payment_gateways_package.php?id_order=<?= (int) $d['id'] ?>" style="min-height:48px;font-size:14px"><i class="ic ic-sm i-card" aria-hidden="true"></i> Pay now</a><a class="b1-wht" href="<?= h($journey) ?>" style="min-height:48px;font-size:14px">Full journey</a></div></section>
<?php elseif (!$done): ?>
<section class="b1-next"><div><span><i class="ic i-ship" aria-hidden="true"></i></span><div><b>Next: <?= h($todo[0] ?? 'Ready for pickup') ?></b><small><?= ($d['eta'] ?? 'Not set') !== 'Not set' ? 'Estimated arrival ' . h($d['eta']) . '. ' : '' ?>We message you at every step.</small></div></div><div class="b1-pair"><a class="b1-amb" href="<?= h($journey) ?>" style="min-height:48px;font-size:14px">Full journey</a><a class="b1-wht" href="<?= h($deliverHref) ?>" style="min-height:48px;font-size:14px"><i class="ic ic-sm i-truck" aria-hidden="true"></i> Deliver it</a></div></section>
<?php endif; ?>
<section class="b1-acts">
<?php if (!empty($d['can']['label'])): ?><a href="print_label_package.php?id=<?= (int) $d['id'] ?>" target="_blank" rel="noopener"><span><i class="ic i-print" aria-hidden="true"></i></span>Label</a><?php endif; ?>
<?php if (!empty($d['can']['print'])): ?><a href="print_invoice_package.php?id=<?= (int) $d['id'] ?>" target="_blank" rel="noopener"><span><i class="ic i-receipt" aria-hidden="true"></i></span>Invoice</a><?php endif; ?>
<a class="<?= $ready && !$done ? 'amb' : '' ?>" href="<?= h(sl_route('PickupCodes')) ?>"><span><i class="ic i-key" aria-hidden="true"></i></span>Pickup code</a>
<a href="<?= h(sl_route('MyPrint', ['items' => 'p' . (int) $d['id']])) ?>"><span><i class="ic i-send" aria-hidden="true"></i></span>Print or share</a>
<?php if (cdp_financeEnabled()): require_once CDP_ROOT . '/views/sl/data/bill_change.php'; if (!empty(sl_billChangeData((int) $_SESSION['userid'], (int) $d['id'], 'sea')['change'])): ?><a class="amb" href="bill_change.php?id=<?= (int) $d['id'] ?>&amp;t=sea"><span><i class="ic i-alert" aria-hidden="true"></i></span>Bill changed</a><?php endif; endif; ?>
<?php if ($unpaid): ?><a class="amb" href="add_payment_gateways_package.php?id_order=<?= (int) $d['id'] ?>"><span><i class="ic i-card" aria-hidden="true"></i></span>Pay now</a><?php else: ?><a class="off" href="#pk-pay"><span><i class="ic i-card" aria-hidden="true"></i></span><?= h($d['pay'] ?? 'Payment') ?></a><?php endif; ?>
</section>
<div class="b1-shd"><h2>Boxes</h2></div>
<?php if (!empty($d['boxes'])): ?>
<section class="b1-tb"><div class="b1-tr" style="grid-template-columns:22px 1fr 58px 64px"><span>#</span><span>Contents</span><span>Weight</span><span class="r">Declared</span></div>
<?php foreach ((array) $d['boxes'] as $b): ?><div class="b1-tr" style="grid-template-columns:22px 1fr 58px 64px"><span><?= (int) $b['n'] ?></span><span><?= h($b['what'] !== '' ? $b['what'] : 'Box ' . (int) $b['n']) ?><small>Qty <?= h((string) ((float) $b['qty'] == (int) $b['qty'] ? (int) $b['qty'] : $b['qty'])) ?> · <?= h($b['dims']) ?><?= (float) $b['vol'] > 0 ? ' · ' . h($b['vol']) . ' m³' : '' ?></small></span><span class="r"><?= h($b['w']) ?></span><span class="r"><?= h($b['declared']) ?></span></div><?php endforeach; ?>
<div class="b1-tr tot" style="grid-template-columns:22px 1fr 58px 64px"><span></span><span><?= $boxN ?> box<?= $boxN === 1 ? '' : 'es' ?><?= (float) ($d['vol'] ?? 0) > 0 ? ' · ' . h($d['vol']) . ' m³' : '' ?></span><span class="r"><?= h($d['weight']) ?></span><span class="r"><?= h(sl_money(array_sum(array_map(fn($b) => sl_caNum($b['declared']), (array) $d['boxes'])))) ?></span></div></section>
<?php else: ?>
<?= sl_mxEmpty('box', 'No box details yet', 'The warehouse adds contents and measurements when the package is received.') ?>
<?php endif; ?>
<?= sl_mxSec('Details') ?>
<section class="mx-card mx-kv">
<?php $o = $d['owner'] ?? []; ?>
<div><span><i class="ic ic-sm i-truck" aria-hidden="true"></i>Deliver to</span><b><?= h(trim(($o['name'] ?? '') . (($d['deliverTo'] ?? '—') !== '—' ? ' · ' . $d['deliverTo'] : ($hub !== '' && $hub !== '—' ? ' · ' . $hub : '')))) ?></b></div>
<?php if (($d['supplier'] ?? '—') !== '—'): ?><div><span><i class="ic ic-sm i-info" aria-hidden="true"></i>Supplier</span><b><?= h($d['supplier']) ?></b></div><?php endif; ?>
<?php if (($d['postal'] ?? '—') !== '—'): ?><div><span><i class="ic ic-sm i-track" aria-hidden="true"></i>Supplier tracking</span><b class="mono"><?= h($d['postal']) ?></b></div><?php endif; ?>
<?php if (($d['courier'] ?? '—') !== '—'): ?><div><span><i class="ic ic-sm i-info" aria-hidden="true"></i>Carrier</span><b class="sl-carmark"><?= cdp_carrierMark((int) ($d['courierId'] ?? 0), $d['courier'], 'xs') . h($d['courier']) ?> · sea freight</b></div><?php endif; ?>
<?php if (sl_caNum($d['price'] ?? '') > 0): ?><div><span><i class="ic ic-sm i-dollar" aria-hidden="true"></i>Purchase price</span><b><?= h($d['price']) ?></b></div><?php endif; ?>
<div><span><i class="ic ic-sm i-calendar" aria-hidden="true"></i>Registered</span><b><?= h($d['registered'] ?? '') ?></b></div>
</section>
<?= sl_mxSec('Payment') ?>
<section class="mx-card mx-kv" id="pk-pay">
<div><span><i class="ic ic-sm i-dollar" aria-hidden="true"></i>Total</span><b><?= h($d['total'] ?? '') ?></b></div>
<?php foreach ((array) ($d['charges'] ?? []) as $c): if (sl_caNum($c[1]) <= 0) continue; ?><div><span><i class="ic ic-sm i-tag" aria-hidden="true"></i><?= h($c[0]) ?></span><b><?= h($c[1]) ?></b></div><?php endforeach; ?>
<div><span><i class="ic ic-sm i-info" aria-hidden="true"></i>Status</span><b><?= h($d['pay'] ?? '') ?></b></div>
<?php if (($d['method'] ?? '—') !== '—'): ?><div><span><i class="ic ic-sm i-info" aria-hidden="true"></i>Method</span><b><?= h($d['method']) ?></b></div><?php endif; ?>
<?php if (($d['paidOn'] ?? '—') !== '—'): ?><div><span><i class="ic ic-sm i-card" aria-hidden="true"></i>Paid on</span><b><?= h($d['paidOn']) ?></b></div><?php endif; ?>
</section>
<?php if ($unpaid): ?><a class="mx-btn or" href="add_payment_gateways_package.php?id_order=<?= (int) $d['id'] ?>"><i class="ic ic-sm i-card" aria-hidden="true"></i>Pay <?= h($d['total']) ?></a><?php endif; ?>
<?php if (!empty($d['files'])): ?>
<div class="b1-shd"><h2>Files</h2></div>
<section class="mx-card"><?php foreach ((array) $d['files'] as $f): $img = (bool) preg_match('/\.(jpe?g|png|gif|webp)$/i', (string) $f['url']); ?><a class="b1-file" href="<?= h($f['url']) ?>" target="_blank" rel="noopener"><span><i class="ic <?= $img ? 'i-image' : 'i-file' ?>" aria-hidden="true"></i></span><div><b><?= h($f['name']) ?></b><small>Added <?= h($f['date']) ?></small></div><i class="ic ic-sm mx-ch i-download" aria-hidden="true"></i></a><?php endforeach; ?></section>
<?php endif; ?>
<div class="b1-shd"><h2>Tracking</h2><a href="<?= h($journey) ?>">Full journey</a></div>
<section class="b1-card"><ol class="b1-tl">
<?php foreach (array_reverse($events) as $i => $e): $cur = $i === count($events) - 1; ?><li class="<?= $cur ? 'cur' : 'done' ?>"><i aria-hidden="true"><i class="ic ic-sm <?= h($icFor($e['t'])) ?>" aria-hidden="true"></i></i><div><b><?= h(ucfirst($e['t'])) ?></b><small><?= h($e['s']) ?></small></div></li><?php endforeach; ?>
<?php if (!$events): ?><li class="cur"><i aria-hidden="true"><i class="ic ic-sm i-clock" aria-hidden="true"></i></i><div><b><?= h(ucfirst(strtolower((string) $d['st']))) ?></b><small>Registered <?= h($d['registered'] ?? '') ?></small></div><em><?= h($hub) ?></em></li><?php endif; ?>
<?php foreach ($todo as $k => $label): ?><li class="todo"><i aria-hidden="true"><i class="ic ic-sm <?= h($icFor($label)) ?>" aria-hidden="true"></i></i><div><b><?= h($label) ?></b><small><?= $k === 0 && ($d['eta'] ?? 'Not set') !== 'Not set' && !$ready ? 'Expected ' . h($d['eta']) : ($label === 'Handed over' ? 'Waiting for you' : 'Pending') ?></small></div></li><?php endforeach; ?>
</ol></section>
<?php if (!empty($d['con'])): $con = $d['con']; ?>
<section class="b1-card"><div class="b1-ah"><span><i class="ic i-ship" aria-hidden="true"></i></span><div><b>Container <?= h($con['code']) ?></b><small><?= h(implode(' · ', array_filter([$con['n'] . ' package' . ((int) $con['n'] === 1 ? '' : 's'), $con['w'], 'since ' . $con['date']]))) ?></small></div><span class="b1-st <?= $con['cls'] === 'delivered' ? 'ok' : '' ?>"><?= h(ucfirst(strtolower($con['st']))) ?></span></div><a class="b1-wht" href="<?= h($journey) ?>" style="min-height:48px">View container</a></section>
<?php endif; ?>
<section class="b1-card"><b style="font-size:15px">Pickup code</b>
<?php if (!empty($code['verified'])): ?><small class="mx-note">Verified at hand-over.</small>
<?php elseif ($done): ?><small class="mx-note">This package has been handed over.</small>
<?php elseif ($digits !== ''): ?><div class="b1-code" aria-label="Pickup code <?= h(implode(' ', str_split($digits))) ?>"><?php foreach (str_split($digits) as $i => $ch): if ($i === 3): ?><i></i><?php endif; ?><span><?= h($ch) ?></span><?php endforeach; ?></div><div class="b1-grid3" style="grid-template-columns:1fr 1fr"><div><small>Sent to you</small><b><?= h(trim(($code['live']['sent_at'] ?? '') . (!empty($code['live']['channels']) ? ' · ' . implode(', ', $code['live']['channels']) : ''))) ?: 'Sent' ?></b></div><div><small>Verified at hand-over</small><b>Not yet</b></div></div>
<?php elseif ($ready): ?><small class="mx-note">Your code is on its way. Open my pickup codes to see it with your ID at the hub.</small><a class="mx-btn sec" href="<?= h(sl_route('PickupCodes')) ?>"><i class="ic ic-sm i-key" aria-hidden="true"></i>Open my pickup codes</a>
<?php else: ?><div class="b1-code" aria-label="No pickup code yet"><span class="m">•</span><span class="m">•</span><span class="m">•</span><i></i><span class="m">•</span><span class="m">•</span><span class="m">•</span></div><small class="mx-note">The 6 digits arrive when the package is ready for pickup. Bring them with your ID.</small><?php endif; ?>
</section>
<section class="mx-card mx-list">
<a class="mx-row" href="<?= h(sl_route('DeliveryDone')) ?>"><span class="mx-li"><i class="ic i-image" aria-hidden="true"></i></span><span class="mx-rm"><b>Delivery history and proof</b><small>Photos, who received it, every attempt</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
<a class="mx-row" href="<?= h(sl_route('PublicTracking') . '?order_track=' . rawurlencode((string) $d['trk'])) ?>"><span class="mx-li"><i class="ic i-link" aria-hidden="true"></i></span><span class="mx-rm"><b>Public tracking page</b><small>Share it with whoever collects</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
</section>
</main>
