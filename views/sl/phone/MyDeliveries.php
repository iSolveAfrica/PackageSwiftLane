<?php
/**
 * M-CDeliveries: my door deliveries (my_deliveries.php). Data: sl_myDeliveriesData() (views/sl/data/my_deliveries.php):
 * the customer's cdb_delivery_requests. Active ones open their live screen (delivery_done.php), finished ones the detail here.
 */
require_once __DIR__ . '/_cmore.php';
$slPhone['tab'] = 'Parcels';
$c = $d['counts'] ?? ['all' => 0, 'active' => 0, 'delivered' => 0, 'failed' => 0];
$tabs = [['all', 'All'], ['active', 'Active'], ['delivered', 'Delivered'], ['failed', 'Failed']];
$card = function (array $r): string {
    $o = '<a class="b2-lc" href="' . h($r['href']) . '"><div class="b2-lch"><span class="b2-oi"><i class="ic i-truck" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($r['ref']) . '</b><small>' . h($r['active'] ? $r['sub'] : $r['when'] . ($r['receiver'] !== '' ? ' · received by ' . $r['receiver'] : ($r['failNote'] !== '' ? ' · ' . $r['failNote'] : ''))) . '</small></span><span class="b2-st ' . h($r['cls']) . '">' . h($r['st']) . '</span></div>'
        . '<div class="b2-lcm"><span><small>Deliver to</small><b>' . h($r['address']) . '</b></span><span><small>Amount</small><b>' . h($r['amount']) . '</b></span></div>';
    if ($r['active'] && $r['rider'] !== '') $o .= '<div class="b2-lcr"><i class="ic ic-sm i-scooter" aria-hidden="true"></i><span>' . h($r['rider']) . ($r['state'] === 'onroute' ? ' is on the way' : ' has your delivery') . '</span></div>';
    return $o . '</a>';
};
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-cship.css')) ?>">
<?= sl_phoneTop('My deliveries', '', ['back' => sl_route('MyAccount')], sl_custMore('My deliveries', [['icon' => 'tag', 'label' => 'Delivery pricing', 'href' => sl_route('DeliveryPricing')]])) ?>
<main class="mx-body">
<?php if (empty($d['ready'])): ?>
<?= sl_mxEmpty('truck', 'Door delivery is not available yet', 'We have not opened delivery to your door. You can still collect your parcels with a pickup code.', 'See my pickup codes', sl_route('PickupCodes')) ?>
</main>
<?php return; endif; ?>
<h2 class="b2-hl">Door deliveries<span><?= $c['active'] > 0 ? sl_num($c['active']) . ' active.' : 'Status update.' ?></span></h2>
<section class="b2-ov">
<a class="b2-ot" href="<?= h(sl_url(['filter' => 'active'])) ?>"><div class="b2-oh"><span class="b2-oi"><i class="ic i-truck" aria-hidden="true"></i></span><span class="b2-dd">Today</span></div><b><?= sl_num($d['todayOnWay']) ?></b><small>On the way now</small><div class="b2-of"><em><?= sl_num($c['active']) ?> active in all</em><span class="b2-go"><i class="ic ic-sm i-right" aria-hidden="true"></i></span></div></a>
<a class="b2-ot" href="<?= h(sl_url(['filter' => 'delivered'])) ?>"><div class="b2-oh"><span class="b2-oi"><i class="ic i-dollar" aria-hidden="true"></i></span><span class="b2-dd">This month</span></div><b><?= h($d['monthFees']) ?></b><small>Delivery fees</small><div class="b2-of"><em><?php if ($d['lastMonthFees'] > 0): $up = $d['monthCents'] >= $d['lastMonthFees']; ?><i class="<?= $up ? '' : 'dn' ?>"><?= $up ? '↑' : '↓' ?> <?= (int) round(abs($d['monthCents'] - $d['lastMonthFees']) * 100 / max(1, $d['lastMonthFees'])) ?>%</i> vs <?= date('M', strtotime('first day of last month')) ?><?php else: ?>paid on delivery<?php endif; ?></em><span class="b2-go"><i class="ic ic-sm i-right" aria-hidden="true"></i></span></div></a>
</section>
<?php if (!empty($d['available'])): ?><a class="b2-cta" href="<?= h(sl_route('DeliveryRequest')) ?>"><i class="ic ic-sm i-plus" aria-hidden="true"></i>Request delivery</a><?php endif; ?>
<nav class="mx-seg" role="tablist" aria-label="Show"><?php foreach ($tabs as [$f, $l]): $on = $d['filter'] === $f; ?><a role="tab" aria-selected="<?= $on ? 'true' : 'false' ?>" class="<?= $on ? 'on' : '' ?>" href="<?= h(sl_url(['filter' => $f === 'all' ? null : $f])) ?>"><?= h($l) ?><?= ($c[$f] ?? 0) > 0 ? ' ' . sl_num($c[$f]) : '' ?></a><?php endforeach; ?></nav>
<?php if (!$d['active'] && !$d['past']): ?>
<?= !empty($d['available'])
    ? sl_mxEmpty('truck', 'No deliveries ' . ($d['filter'] === 'all' ? 'yet' : 'here'), 'When a parcel is ready you can have it brought to your door.', 'Request door delivery', sl_route('DeliveryRequest'))
    : sl_mxEmpty('truck', 'No deliveries yet', 'Door delivery is paused at the moment. Your parcels stay safe at the hub.') ?>
<?php endif; ?>
<?php if ($d['active']): ?><?= sl_mxSec('Active') ?><?php foreach ($d['active'] as $r) echo $card($r); ?><?php endif; ?>
<?php if ($d['past']): ?>
<?= sl_mxSec('Past') ?>
<?= $card($d['past'][0]) ?>
<?php if (count($d['past']) > 1): ?>
<section class="mx-card mx-list">
<?php foreach (array_slice($d['past'], 1) as $r): ?>
<a class="mx-row" href="<?= h($r['href']) ?>"><span class="mx-li"><i class="ic i-<?= $r['state'] === 'delivered' ? 'check' : ($r['state'] === 'failed' ? 'alert' : 'x') ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r['ref']) ?> · <?= (int) $r['n'] ?> parcel<?= $r['n'] === 1 ? '' : 's' ?></b><small><?= h($r['when']) ?> · <?= h($r['failNote'] !== '' ? $r['failNote'] : $r['address']) ?></small></span><span class="mx-rr"><span class="sl-pill <?= $r['state'] === 'delivered' ? 'delivered' : ($r['state'] === 'failed' ? 'overdue' : 'plain') ?>"><?= h($r['st']) ?></span><b><?= h($r['amount']) ?></b></span></a>
<?php endforeach; ?>
</section>
<?php endif; endif; ?>
<p class="mx-note">States: Quoted, Pending, Assigned, On the way, Delivered, Failed, Cancelled. Active ones open live tracking.</p>
<?php if (!empty($d['paused'])): ?><div class="mx-ban warn"><i class="ic ic-sm i-clock" aria-hidden="true"></i><span>Door delivery is paused at the moment. Your parcels stay safe at the hub; collect them with your <a class="mx-lnk" href="<?= h(sl_route('PickupCodes')) ?>">pickup code</a>.</span></div><?php endif; ?>
</main>
