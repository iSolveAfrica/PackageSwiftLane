<?php
/**
 * M-CMyAccount "My account": the customer's overview (my_account.php). $d['home'] = sl_userHomeData() plus the
 * extras my_account.php adds (money this year, favourite route, open requests). The full menu is customer_menu.php.
 */
require_once __DIR__ . '/_cmore.php';
$slPhone['tab'] = 'Menu';
$hm = (array) ($d['home'] ?? []);
$fin = !empty($hm['finance']);
$locker = (string) ($d['locker'] ?? '');
$complete = max(0, min(100, (int) ($hm['complete'] ?? 0)));
$dash = round(163.4 * $complete / 100, 1);
$kg = (string) ($core->weight_p ?? 'kg');
$money = fn($v) => sl_money($v);
$mv = fn($v) => $v !== '' && $v !== null ? $v : '—';
$heat = (array) ($hm['heat'] ?? []);   // 7 rows × 52 columns, day-major; the design shows the last 18 weeks
$cells = [];
for ($r = 0; $r < 7; $r++) for ($w = 34; $w < 52; $w++) $cells[] = $heat[$r * 52 + $w] ?? ['c' => 'h0', 't' => ''];
$timeline = (array) ($hm['timeline'] ?? ['groups' => [], 'days' => [], 'k' => '']);
$filters = ['' => 'All', 'parcel' => 'Parcels', 'money' => 'Money', 'msg' => 'Messages', 'account' => 'Account'];
$rows = (array) ($hm['rows'] ?? []);
$billedY = (float) ($hm['billedYear'] ?? 0); $paidY = (float) ($hm['paidYear'] ?? 0); $owedY = (float) ($hm['owedYear'] ?? 0);
$paidPct = sl_pct($paidY, max(1, $billedY)); $owedPct = min(100 - $paidPct, sl_pct($owedY, max(1, $billedY)));
$since = $mv($hm['since'] ?? $d['since']);
if (preg_match('/^[A-Za-z]+ \d{4}$/', (string) $since)) $since = date('M Y', strtotime('1 ' . $since));   // "September 2026" does not fit its third of the card
$cmShare = 'My account · ' . $d['name'];
$ap = fn(string $v, string $cls, string $l, string $s): string => '<button type="button" class="ap-o" role="radio" aria-checked="false" data-v2-theme-set="' . $v . '"><span class="ap-ph ' . $cls . '" aria-hidden="true"><i></i><i></i><i></i><em></em></span><b>' . $l . '</b><small>' . $s . '</small></button>';
sl_phoneSheet('appearance', 'Appearance', '<div class="v2-shb"><p class="mx-note">Pick how the app looks on this phone. The change applies to every screen at once.</p><section class="ap-pick" role="radiogroup" aria-label="Appearance">'
    . $ap('light', 'lt', 'Light', 'Warm paper') . $ap('dark', 'dk2', 'Dark', 'Easy at night') . $ap('auto', 'au', 'Match device', 'Follows its setting') . '</section></div>');
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-cust.css')) ?>">
<?= sl_phoneTop('My account', $locker !== '' ? 'Locker ' . $locker : '', ['back' => 'customer_menu.php'], sl_custMore($cmShare)) ?>
<main class="mx-body">
<button type="button" class="mx-card mx-row" data-sheet="appearance" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-moon" aria-hidden="true"></i></span><span class="mx-rm"><b>Appearance</b><small>Light, dark or match the device</small></span><i class="ic ic-sm i-right mx-ch" aria-hidden="true"></i></button>
<h2 class="b3-hl">Welcome back,<span><?= h(sl_phoneMe()['first'] ?: $d['name']) ?>.</span></h2>
<p class="b3-lede"><?php if ($locker !== ''): ?>Locker <b class="mono"><?= h($locker) ?></b> · <?php endif; ?><?= h(date('F Y')) ?></p>
<div class="b3-pl"><?php if ($fin): ?><a href="<?= h(sl_route('MyBills')) ?>"><i class="ic ic-sm i-receipt" aria-hidden="true"></i>My bills</a><?php endif; ?><a href="<?= h(sl_route('LiveTracking')) ?>"><i class="ic ic-sm i-route" aria-hidden="true"></i>Track</a><?php if (!empty($hm['canPrealert'])): ?><a href="prealert_add.php"><i class="ic ic-sm i-plus" aria-hidden="true"></i>New pre-alert</a><?php endif; ?></div>
<section class="b3-kp">
<a class="" href="<?= h(sl_route('MyParcels')) ?>"><b><?= (int) ($hm['month'] ?? 0) ?></b><small>Shipments</small><em><?php $dm = (int) ($hm['month'] ?? 0) - (int) ($hm['prevMonth'] ?? 0); echo $dm === 0 ? 'same as ' : ($dm > 0 ? '↑ ' . $dm . ' vs ' : '↓ ' . abs($dm) . ' vs '), h(date('M', strtotime('first day of last month'))); ?></em></a>
<a class="" href="<?= h(sl_route('MyParcels')) ?>"><b><?= h((string) ($hm['monthKg'] ?? '0')) ?></b><small>Weight, <?= h($kg) ?></small><em>this month</em></a>
<a class="<?= (int) ($hm['ready'] ?? 0) > 0 ? 'ok' : '' ?>" href="<?= h(sl_route('PickupCodes')) ?>"><b><?= (int) ($hm['atWh'] ?? 0) ?> / <?= (int) ($hm['ready'] ?? 0) ?></b><small>Hub / ready</small><em><?= (int) ($hm['ready'] ?? 0) > 0 ? 'Bring ID' : 'Nothing waiting' ?></em></a>
<?php if ($fin): ?><a class="<?= (int) ($hm['dueN'] ?? 0) > 0 ? 'warn' : '' ?>" href="<?= h(sl_route('MyBills')) ?>"><b><?= h($hm['dueMoney'] ?? $money(0)) ?></b><small>Balance due</small><em><?= ($hm['dueAlso'] ?? '') !== '' ? h($hm['dueAlso']) . ' · ' : '' ?><?= (int) ($hm['dueN'] ?? 0) ?> bill<?= (int) ($hm['dueN'] ?? 0) === 1 ? '' : 's' ?></em></a>
<?php else: ?><a class="" href="<?= h(sl_route('MyParcels')) ?>"><b><?= (int) ($hm['delivered'] ?? 0) ?></b><small>Delivered</small><em>all time</em></a><?php endif; ?>
</section>
<section class="b3-cd b3-pc"><div class="b3-pch"><span class="b3-av lg"<?= !empty($hm['avatar']) ? ' style="background-image:url(\'' . h($hm['avatar']) . '\');background-size:cover;color:transparent"' : '' ?>><?= h($d['ini']) ?></span><span class="mx-rm"><b><?= h($d['name']) ?></b><small><?= h($mv($hm['email'] ?? $d['email'])) ?></small><span class="b3-me2"><?php if (!empty($hm['idVerified'])): ?><span class="b3-st ok">ID verified</span><?php else: ?><a class="b3-st am" href="<?= h(sl_route('AccountSecurity')) ?>">Add your ID</a><?php endif; ?></span></span><span class="b3-ring" style="width:64px;height:64px" role="img" aria-label="Profile <?= $complete ?>% complete"><svg viewBox="0 0 64 64" aria-hidden="true"><circle cx="32" cy="32" r="26" fill="none" stroke="var(--active)" stroke-width="6"/><circle cx="32" cy="32" r="26" fill="none" stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-dasharray="<?= $dash ?> 163.4" transform="rotate(-90 32 32)"/></svg><b><?= $complete ?>%</b></span></div>
<div class="b3-pcf"><span><small>Member since</small><b><?= h($since) ?></b></span><span><small>Last active</small><b><?= h($mv($hm['lastLogin'] ?? '')) ?></b></span><span><small>Last shipment</small><b><?= h($mv($hm['lastShip'] ?? '')) ?></b></span></div>
<div class="b3-pl"><a href="support.php"><i class="ic ic-sm i-headset" aria-hidden="true"></i>Message us</a><a href="my_photo.php"><i class="ic ic-sm i-image" aria-hidden="true"></i>Photo and name</a><a href="<?= h(sl_route('AccountSecurity')) ?>"><i class="ic ic-sm i-lock" aria-hidden="true"></i>Password</a></div></section>
<div class="mx-sec"><h2>My details</h2><a href="customers_profile_edit.php?edit=1">Edit</a></div>
<section class="mx-card mx-kv">
<div><span><i class="ic ic-sm i-key" aria-hidden="true"></i>Locker</span><b class="mono"><?= h($mv($locker)) ?></b></div>
<div><span><i class="ic ic-sm i-mail" aria-hidden="true"></i>Email</span><b><?= h($mv($hm['email'] ?? '')) ?></b></div>
<div><span><i class="ic ic-sm i-phone" aria-hidden="true"></i>Phone / WhatsApp</span><b><?= h($mv($hm['phone'] ?? '')) ?></b></div>
<div><span><i class="ic ic-sm i-pin" aria-hidden="true"></i>Delivery address</span><b><?= h($mv(trim((string) ($hm['address'] ?? '') . (!empty($hm['addressCity']) ? ', ' . $hm['addressCity'] : '')))) ?></b></div>
<div><span><i class="ic ic-sm i-user" aria-hidden="true"></i>Recipients</span><b><?= (int) ($hm['recips'] ?? 0) ?></b></div>
<div><span><i class="ic ic-sm i-info" aria-hidden="true"></i>Alerts</span><b><?= h($mv($hm['alerts'] ?? '')) ?></b></div>
</section>
<section class="b3-cd b3-hm"><div class="b3-ch"><span class="mx-rm"><b>Shipping rhythm</b><small>Last 18 weeks · peak <?= h($hm['peak'] ?? 'no shipments yet') ?></small></span></div>
<div class="b3-hmw"><div class="b3-hmd"><span>S</span><span></span><span>T</span><span></span><span>T</span><span></span><span>S</span></div>
<div class="b3-hmg"><?php foreach ($cells as $c): ?><i class="<?= h($c['c'] ?: 'h0') ?>"<?= !empty($c['t']) ? ' title="' . h($c['t']) . '"' : '' ?>></i><?php endforeach; ?></div></div>
<div class="b3-hml"><small>Less</small><i class="h0"></i><i class="h1"></i><i class="h2"></i><i class="h3"></i><small>More</small></div></section>
<div class="mx-sec"><h2>Parcels pipeline</h2><a href="<?= h(sl_route('MyParcels')) ?>">All parcels</a></div>
<section class="b3-pp"><a class="" href="<?= h(sl_route('MyParcels', ['filter' => 'warehouse'])) ?>"><b><?= (int) ($hm['atWh'] ?? 0) ?></b><span>At hub</span><small>Warehouse</small></a><a class="<?= (int) ($hm['ready'] ?? 0) > 0 ? 'ok' : '' ?>" href="<?= h(sl_route('PickupCodes')) ?>"><b><?= (int) ($hm['ready'] ?? 0) ?></b><span>Ready</span><small>Bring ID</small></a><?php if ($fin): ?><a class="<?= (int) ($hm['invoiced'] ?? 0) > 0 ? 'warn' : '' ?>" href="<?= h(sl_route('MyBills')) ?>"><b><?= (int) ($hm['invoiced'] ?? 0) ?></b><span>Invoiced</span><small>Pay first</small></a><?php endif; ?><a class="" href="<?= h(sl_route('MyParcels', ['filter' => 'delivered'])) ?>"><b><?= (int) ($hm['delivered'] ?? 0) ?></b><span>Delivered</span><small>All time</small></a></section>
<div class="b3-row2"><a class="b3-cd b3-mc" href="<?= h(sl_route('PreAlerts')) ?>"><span class="b3-oi"><i class="ic i-inbox" aria-hidden="true"></i></span><b><?= (int) ($hm['preShip'] ?? 0) + (int) ($hm['prePkg'] ?? 0) ?></b><small>Pre-alerts</small></a><a class="b3-cd b3-mc" href="<?= h(sl_route('DeliveryDone')) ?>"><span class="b3-oi"><i class="ic i-truck" aria-hidden="true"></i></span><b><?= (int) ($hm['pickups'] ?? 0) ?></b><small><?= !empty($hm['nextPickup']) ? 'Delivery booked · ' . h(sl_date($hm['nextPickup']->created_at, 'D')) : 'Pickups all time' ?></small></a></div>
<?php if ($fin): ?>
<section class="b3-cd b3-mo"><div class="b3-ch"><span class="mx-rm"><b>Money this year</b><small>Own bills and payments only</small></span><a class="b3-lk" href="my_payments.php">Payments<i class="ic ic-sm i-right" aria-hidden="true"></i></a></div>
<div class="b3-mob"><i style="width:<?= $paidPct ?>%"></i><i class="ow" style="width:<?= $owedPct ?>%"></i></div>
<div class="b3-pcf"><span><small>Billed</small><b><?= h($money($billedY)) ?></b></span><span><small>Paid</small><b><?= h($money($paidY)) ?></b></span><span><small>Owed</small><b class="<?= $owedY > 0 ? 'bad' : '' ?>"><?= h($money($owedY)) ?></b></span></div></section>
<?php endif; ?>
<div class="mx-sec"><h2>At a glance</h2></div>
<section class="mx-card mx-list">
<div class="mx-row"><span class="mx-li"><i class="ic i-<?= ($hm['favMode'] ?? '') === 'sea' ? 'ship' : 'plane' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b>Favourite route</b><small><?= ($hm['favMode'] ?? '') !== '' ? h('To ' . ($core->c_country ?? 'you') . ' · ' . $hm['favMode']) : 'No shipments yet' ?></small></span><?php if (!empty($hm['favN'])): ?><span class="mx-rr"><small><?= (int) $hm['favN'] ?> of <?= (int) $hm['allN'] ?></small></span><?php endif; ?></div>
<div class="mx-row"><span class="mx-li"><i class="ic i-box" aria-hidden="true"></i></span><span class="mx-rm"><b>Average parcel</b><small><?= !empty($hm['allN']) ? h(number_format((float) $hm['avgKg'], 1) . ' ' . $kg . ($fin ? ' · ' . $money($hm['avgAmt']) : '')) : '—' ?></small></span></div>
<?php if ($d['points'] !== null): ?><a class="mx-row" href="<?= h(sl_route('MyRewards')) ?>"><span class="mx-li"><i class="ic i-star" aria-hidden="true"></i></span><span class="mx-rm"><b>Rewards</b><small><?= h(sl_num($d['points']) . ' points' . ($d['tier'] !== '' ? ' · ' . $d['tier'] : '')) ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endif; ?>
<a class="mx-row" href="support.php?view=requests"><span class="mx-li"><i class="ic i-ticket" aria-hidden="true"></i></span><span class="mx-rm"><b>Open requests</b><small><?= !empty($hm['waitReq']) ? h($hm['waitReq'] . ' waits on you') : ((int) ($hm['openReq'] ?? 0) ? (int) $hm['openReq'] . ' open' : 'None open') ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
</section>
<div class="mx-sec"><h2>Everything in one place</h2></div>
<div class="b3-chs" role="radiogroup" aria-label="Filter"><?php foreach ($filters as $k => $l): if ($k !== '' && !isset($timeline['groups'][$k])) continue; ?><a role="radio" aria-checked="<?= ($timeline['k'] ?? '') === $k ? 'true' : 'false' ?>" class="<?= ($timeline['k'] ?? '') === $k ? 'on' : '' ?>" href="<?= h(sl_url(['k' => $k === '' ? null : $k])) ?>#feed"><?= h($l) ?></a><?php endforeach; ?></div>
<section class="b3-cd" id="feed"><?php if (!empty($timeline['days'])): ?><ol class="b3-fd"><?php $n = 0; foreach ($timeline['days'] as [$dayLabel, $events]): foreach ($events as $e): if ($n++ >= 6) break 2; ?><li><span class="b3-oi sm"><i class="ic <?= h($e['ic'] ?? 'i-activity') ?>" aria-hidden="true"></i></span><div><b><?= h($e['t']) ?></b><?php if (!empty($e['s'])): ?><small><?= h($e['s']) ?></small><?php endif; ?></div><em><?= h($dayLabel === 'Today' || $dayLabel === 'Yesterday' ? $dayLabel : sl_date($e['ts'], 'j M')) ?></em></li><?php endforeach; endforeach; ?></ol><a class="b3-more" href="<?= h(sl_route('MyNotifications')) ?>">Show more</a><?php else: ?><?= sl_mxEmpty('activity', 'Nothing yet', 'Your parcels, payments and messages show up here as they happen.') ?><?php endif; ?></section>
<nav class="b3-ls" aria-label="Sections"><a class="on" href="<?= h(sl_route('MyParcels')) ?>" aria-current="page">Shipments</a><a class="" href="<?= h(sl_route('PreAlerts')) ?>">Pre-alerts</a><a class="" href="<?= h(sl_route('MyParcels', ['filter' => 'sea'])) ?>">Packages</a></nav>
<form method="get" action="<?= h(sl_route('MyParcels')) ?>"><label class="b3-msr" style="cursor:text"><i class="ic ic-sm i-search" aria-hidden="true"></i><input type="search" name="q" placeholder="Search shipments" aria-label="Search shipments" style="border:0;background:transparent;font:inherit;color:inherit;flex:1;min-width:0;outline:none"></label></form>
<section class="b3-cd b3-tb"><div class="b3-tr h"><span>Tracking</span><span>Item</span><span>Status</span></div>
<?php foreach (array_slice($rows, 0, 5) as $r): ?>
<a class="b3-tr" href="<?= h($r['href']) ?>"><span class="mono"><?= h($r['id']) ?></span><span><?= h($r['from'] !== '—' ? $r['from'] : $r['mode'] . ' · ' . $r['w']) ?></span><span><span class="b3-st <?= h($r['cls'] === 'delivered' ? 'ok' : ($r['cls'] === 'overdue' ? 'bad' : ($r['cls'] === 'transit' ? 'air' : ''))) ?>"><?= h($r['st']) ?></span></span></a>
<?php endforeach; if (!$rows): ?><div class="b3-tr"><span class="mut" style="grid-column:1/-1">No shipments yet.</span></div><?php endif; ?></section>
</main>
