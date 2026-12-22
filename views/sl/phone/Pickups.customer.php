<?php
/**
 * M-CPickups (customer): my pickup requests, pickup_list.php. Same $d as the web page (views/sl/data/pickups.php
 * sl_pickupsData(), scoped to the signed-in customer; GET filter / when / page). Overview tiles count the customer's
 * own pickups; a card opens pickup_view.php?id=; "Request a pickup" opens pickup_add.php.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once __DIR__ . '/_cmore.php';
$slPhone['tab'] = 'Menu';
$rows = (array) ($d['rows'] ?? []);
$pipe = [];
foreach ((array) ($d['pipe'] ?? []) as $p) $pipe[$p['k']] = (int) $p['n'];
$upcoming = array_values(array_filter($rows, fn($r) => in_array($r['stage'], ['requested', 'scheduled', 'collected'], true)));
$past = array_values(array_filter($rows, fn($r) => !in_array($r['stage'], ['requested', 'scheduled', 'collected'], true)));
$uid = (int) $_SESSION['userid'];
$weekN = (int) sl_scalar('SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_pickup = 1 AND a.is_deleted = 0 AND a.sender_id = :u AND a.status_courier IN (1,14,15) AND YEARWEEK(a.order_datetime, 1) = YEARWEEK(CURDATE(), 1)', [':u' => $uid]);
$yearN = (int) sl_scalar('SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_pickup = 1 AND a.is_deleted = 0 AND a.sender_id = :u AND a.status_courier NOT IN (1,14,12,16,21) AND YEAR(a.order_date) = YEAR(CURDATE())', [':u' => $uid]);
$lastYearN = (int) sl_scalar('SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_pickup = 1 AND a.is_deleted = 0 AND a.sender_id = :u AND a.status_courier NOT IN (1,14,12,16,21) AND YEAR(a.order_date) = YEAR(CURDATE()) - 1', [':u' => $uid]);
$openN = ($pipe['requested'] ?? 0) + ($pipe['scheduled'] ?? 0);
$stAm = ['requested' => '', 'scheduled' => 'am', 'collected' => 'am', 'warehouse' => 'ok', 'shipped' => 'ok', 'issues' => 'bad'];
$stepLabels = ['Requested', 'Scheduled', 'Collected', 'Received'];
$tabs = [['Upcoming', ['filter' => 'active'], $openN + ($pipe['collected'] ?? 0)], ['Past', ['filter' => 'all'], 0]];
$steps = function (array $r) use ($stepLabels): string {
    $o = '<ol class="b2-sp">';
    foreach ($stepLabels as $i => $l) {
        $cls = $r['step'] < 0 ? ($i === 0 ? 'done' : '') : ($i < $r['step'] ? 'done' : ($i === $r['step'] ? 'cur' : ''));
        $when = $i === 0 ? sl_date($r['requestedAt'] ?? '') : ($i === 1 && $cls !== '' ? $r['day'] : '');
        $o .= '<li class="' . $cls . '"><i aria-hidden="true">' . ($cls === 'done' ? '<i class="ic ic-sm i-check" aria-hidden="true"></i>' : '') . '</i><b>' . h($l) . '</b><small>' . h((string) $when) . '</small></li>';
    }
    return $o . '</ol>';
};
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-cship.css')) ?>">
<?= sl_phoneTop('My pickups', '', ['back' => sl_route('MyAccount')], sl_custMore('My pickups')) ?>
<main class="mx-body">
<h2 class="b2-hl">My pickups<span><?= $openN > 0 ? sl_num($openN) . ' coming up.' : 'Nothing booked.' ?></span></h2>
<section class="b2-ov">
<a class="b2-ot" href="<?= h(sl_url(['filter' => 'active', 'when' => 'week', 'page' => null])) ?>"><div class="b2-oh"><span class="b2-oi"><i class="ic i-calendar" aria-hidden="true"></i></span><span class="b2-dd">This week</span></div><b><?= sl_num($weekN) ?></b><small>Upcoming pickups</small><div class="b2-of"><em><?= sl_num($openN) ?> open in all</em><span class="b2-go"><i class="ic ic-sm i-right" aria-hidden="true"></i></span></div></a>
<a class="b2-ot" href="<?= h(sl_url(['filter' => 'warehouse', 'when' => null, 'page' => null])) ?>"><div class="b2-oh"><span class="b2-oi"><i class="ic i-box" aria-hidden="true"></i></span><span class="b2-dd">This year</span></div><b><?= sl_num($yearN) ?></b><small>Parcels collected</small><div class="b2-of"><em><?php if ($lastYearN > 0): ?><i class="<?= $yearN >= $lastYearN ? '' : 'dn' ?>"><?= $yearN >= $lastYearN ? '↑' : '↓' ?> <?= sl_num(abs($yearN - $lastYearN)) ?></i> vs <?= date('Y') - 1 ?><?php else: ?>since January<?php endif; ?></em><span class="b2-go"><i class="ic ic-sm i-right" aria-hidden="true"></i></span></div></a>
</section>
<div class="b2-pipe" aria-label="Pickup stages">
<?php foreach ([['requested', 'Requested'], ['scheduled', 'Scheduled'], ['collected', 'Collected'], ['warehouse', 'Received']] as [$k, $l]): ?><a class="<?= $d['filter'] === $k ? 'on' : '' ?>" href="<?= h(sl_url(['filter' => $k, 'when' => null, 'page' => null])) ?>"><b><?= sl_num($pipe[$k] ?? 0) ?></b><small><?= h($l) ?></small></a><?php endforeach; ?>
</div>
<?php if (!empty($d['canAdd'])): ?><a class="b2-cta" href="pickup_add.php"><i class="ic ic-sm i-plus" aria-hidden="true"></i>Request a pickup</a><?php endif; ?>
<nav class="b2-chs" role="tablist" aria-label="When"><?php foreach ($tabs as [$l, $p, $n]): $on = $d['filter'] === $p['filter']; ?><a role="tab" aria-selected="<?= $on ? 'true' : 'false' ?>" class="<?= $on ? 'on' : '' ?>" href="<?= h(sl_url($p + ['when' => null, 'page' => null])) ?>"><?= h($l) ?><?= $n > 0 ? ' ' . sl_num($n) : '' ?></a><?php endforeach; ?></nav>
<?php if (!$rows): ?>
<section class="b2-empty"><span class="b2-oi"><i class="ic i-truck" aria-hidden="true"></i></span><b>No pickups <?= $d['filter'] === 'active' ? 'yet' : 'here' ?></b><small>Request one and a rider collects from your home or office. You get a message with the time window.</small><?php if (!empty($d['canAdd'])): ?><a class="b2-cta" href="pickup_add.php"><i class="ic ic-sm i-plus" aria-hidden="true"></i>Request a pickup</a><?php endif; ?></section>
<?php endif; ?>
<?php foreach ($upcoming as $r): ?>
<a class="b2-lc" href="pickup_view.php?id=<?= (int) $r['id'] ?>">
<div class="b2-lch"><span class="b2-oi"><i class="ic i-truck" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r['trk']) ?></b><small><?= h(implode(' · ', array_filter([(int) $r['items'] > 0 ? (int) $r['items'] . ' parcel' . ((int) $r['items'] === 1 ? '' : 's') : '', $r['kg'] !== '—' ? 'about ' . $r['kg'] : ''])) ?: 'Weighed at collection') ?></small></span><span class="b2-st <?= h($r['late'] ? 'bad' : ($stAm[$r['stage']] ?? '')) ?>"><?= h($r['late'] ? 'Late' : $r['st']) ?></span></div>
<div class="b2-lcm"><span><small>Collect from</small><b><?= h($r['addr'] . ($r['area'] !== '' ? ', ' . $r['area'] : '')) ?></b></span><span><small>When</small><b><?= h(trim($r['day'] . ' · ' . $r['win'], ' ·')) ?></b></span></div>
<?= $steps($r + ['requestedAt' => '']) ?>
<?php if ($r['drv'] !== ''): ?><div class="b2-lcr"><span class="mx-ava"><?= h(sl_initials($r['drv'])) ?></span><span><?= h($r['drv']) ?> · your rider</span></div><?php endif; ?>
</a>
<?php endforeach; ?>
<?php if ($past): ?>
<?= sl_mxSec('Past', $d['count'] > count($rows) ? 'See all ' . sl_num($d['count']) : '', sl_url(['filter' => 'all', 'page' => null])) ?>
<section class="mx-card mx-list">
<?php foreach ($past as $r): ?>
<a class="mx-row" href="pickup_view.php?id=<?= (int) $r['id'] ?>"><span class="mx-li"><i class="ic i-<?= $r['stage'] === 'issues' ? 'x' : 'check' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r['trk']) ?><?= (int) $r['items'] > 0 ? ' · ' . (int) $r['items'] . ' parcel' . ((int) $r['items'] === 1 ? '' : 's') : '' ?></b><small><?= h($r['day']) ?> · <?= h(strtolower($r['st'])) ?></small></span><span class="mx-rr"><span class="sl-pill <?= h($r['stage'] === 'issues' ? 'plain' : 'delivered') ?>"><?= h($r['stage'] === 'issues' ? 'Not collected' : 'Received') ?></span></span></a>
<?php endforeach; ?>
</section>
<?php endif; ?>
<?php if ($d['count'] > $d['per']): $pages = (int) ceil($d['count'] / $d['per']); ?><nav class="mx-two" aria-label="Pages"><?php if ($d['page'] > 1): ?><a class="mx-btn sec" href="<?= h(sl_url(['page' => $d['page'] - 1])) ?>">Previous</a><?php else: ?><span></span><?php endif; ?><?php if ($d['page'] < $pages): ?><a class="mx-btn sec" href="<?= h(sl_url(['page' => $d['page'] + 1])) ?>">Next · <?= $d['page'] + 1 ?> of <?= $pages ?></a><?php endif; ?></nav><?php endif; ?>
</main>
