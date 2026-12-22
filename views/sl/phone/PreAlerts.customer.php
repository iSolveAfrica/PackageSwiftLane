<?php
/**
 * M-CPreAlerts (customer): my pre-alerts, prealert_list.php. $d = views/sl/data/prealerts.php sl_preAlertsData()
 * (GET q, filter, page); the stats are the same figures as the web page's cards. A card opens the edit screen
 * (prealert_add.php?id=), the + button the add form.
 */
require_once __DIR__ . '/_cmore.php';
$slPhone['tab'] = 'Parcels';
$st = (array) ($d['stats'] ?? []);
$rows = (array) ($d['rows'] ?? []);
$pages = max(1, (int) ceil(($d['count'] ?? 0) / max(1, (int) ($d['per'] ?? 25))));
$tabs = [['open', 'Open', (int) ($st['open'] ?? 0)], ['week', 'This week', (int) ($st['week'] ?? 0)], ['overdue', 'Overdue', (int) ($st['overdue'] ?? 0)], ['matched', 'Arrived', (int) ($st['matchedAll'] ?? 0)], ['closed', 'Closed', 0], ['all', 'All', 0]];
$today = sl_date(date('Y-m-d'));
$stCls = fn(array $r): string => !$r['open'] ? ($r['cls'] === 'delivered' ? 'ok' : '') : ($r['lateBy'] > 0 ? 'bad' : ($r['eta'] === $today ? '' : 'gr'));
$stTxt = fn(array $r): string => $r['open'] ? ($r['lateBy'] > 0 ? 'Overdue' : ($r['eta'] === $today ? 'Due today' : 'Waiting')) : ($r['cls'] === 'delivered' ? 'Arrived' : 'Closed');
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-cship.css')) ?>">
<?= sl_phoneTop('Pre-alerts', '', ['back' => sl_route('MyParcels')], sl_phoneIcon('help', 'Get help', 'support.php')) ?>
<main class="mx-body">
<section class="b1-tiles">
<a class="b1-tile<?= $d['filter'] === 'open' ? ' on' : '' ?>" href="<?= h(sl_url(['filter' => 'open', 'page' => null])) ?>"><div class="b1-th"><span><i class="ic i-clock" aria-hidden="true"></i></span><em>Expected</em></div><b><?= sl_num($st['open'] ?? 0) ?></b><small><?= sl_num($st['today'] ?? 0) ?> due today · <?= sl_num($st['week'] ?? 0) ?> in next 7 days</small><div class="b1-tf"><span class="<?= ($st['today'] ?? 0) > 0 ? 'b1-wn' : '' ?>"><i class="ic ic-sm i-clock" aria-hidden="true"></i> <?= ($st['today'] ?? 0) > 0 ? 'Due today' : 'Nothing due today' ?></span><i><i class="ic ic-sm i-right" aria-hidden="true"></i></i></div></a>
<a class="b1-tile<?= $d['filter'] === 'overdue' ? ' on' : '' ?>" href="<?= h(sl_url(['filter' => 'overdue', 'page' => null])) ?>"><div class="b1-th"><span><i class="ic i-alert" aria-hidden="true"></i></span><em>Overdue</em></div><b><?= sl_num($st['overdue'] ?? 0) ?></b><small>Past the expected date</small><div class="b1-tf"><span class="<?= ($st['overdue'] ?? 0) > 0 ? 'b1-dn' : '' ?>"><i class="ic ic-sm i-alert" aria-hidden="true"></i> <?= ($st['overdue'] ?? 0) > 0 ? sl_num($st['oldest'] ?? 0) . ' day' . (($st['oldest'] ?? 0) === 1 ? '' : 's') . ' late' : 'None late' ?></span><i><i class="ic ic-sm i-right" aria-hidden="true"></i></i></div></a>
<a class="b1-tile<?= $d['filter'] === 'matched' ? ' on' : '' ?>" href="<?= h(sl_url(['filter' => 'matched', 'page' => null])) ?>"><div class="b1-th"><span><i class="ic i-check" aria-hidden="true"></i></span><em>30 days</em></div><b><?= (int) ($st['rate'] ?? 0) ?>%</b><small>Arrived and matched</small><div class="b1-tf"><span class="b1-up"><i class="ic ic-sm i-check" aria-hidden="true"></i> <?= sl_num($st['matched30'] ?? 0) ?> of <?= sl_num($st['sent30'] ?? 0) ?> sent</span><i><i class="ic ic-sm i-right" aria-hidden="true"></i></i></div></a>
<?php if (!empty($st['showValue'])): ?>
<a class="b1-tile<?= $d['filter'] === 'all' ? ' on' : '' ?>" href="<?= h(sl_url(['filter' => 'open', 'page' => null])) ?>"><div class="b1-th"><span><i class="ic i-dollar" aria-hidden="true"></i></span><em>Open</em></div><b><?= h($st['value'] ?? sl_money(0)) ?></b><small>Value still on the way</small><div class="b1-tf"><span><i class="ic ic-sm i-box" aria-hidden="true"></i> <?= sl_num($st['open'] ?? 0) ?> parcel<?= ($st['open'] ?? 0) === 1 ? '' : 's' ?></span><i><i class="ic ic-sm i-right" aria-hidden="true"></i></i></div></a>
<?php endif; ?>
</section>
<h2 class="b1-hl">Tell us what<span>is coming.</span></h2>
<form method="get" action="<?= h(sl_route('PreAlerts')) ?>" role="search" class="mx-srch"><input type="hidden" name="filter" value="<?= h($d['filter']) ?>"><label><i class="ic i-search" aria-hidden="true"></i><input name="q" value="<?= h($d['q']) ?>" aria-label="Tracking, shop or contents" placeholder="Tracking, shop or contents" enterkeyhint="search"></label></form>
<nav class="mx-seg" role="tablist" aria-label="Show"><?php foreach ($tabs as [$f, $l, $n]): $on = $d['filter'] === $f; ?><a role="tab" aria-selected="<?= $on ? 'true' : 'false' ?>" class="<?= $on ? 'on' : '' ?>" href="<?= h(sl_url(['filter' => $f, 'page' => null])) ?>"><?= h($l) ?><?= $n > 0 ? ' ' . sl_num($n) : '' ?></a><?php endforeach; ?></nav>
<?php if (!$rows): ?>
<?= sl_mxEmpty('inbox', $d['q'] !== '' ? 'Nothing matches your search' : 'No pre-alerts here', $d['q'] !== '' ? 'Try the carrier tracking number or the shop.' : 'Pre-alert a parcel and we match it the moment the carrier delivers it.', 'New pre-alert', 'prealert_add.php') ?>
<?php else: foreach ($rows as $r): $e = $r['edit']; ?>
<div class="b1-pc">
<a class="b1-pch" href="prealert_add.php?id=<?= (int) $r['id'] ?>"><span class="b1-pi"><i class="ic i-inbox" aria-hidden="true"></i></span><div><b><?= h($r['what'] !== '' ? $r['what'] : 'Parcel') ?></b><small class="mono"><?= h($r['trk']) ?></small><small><?= h(trim(($r['sup'] !== '' ? $r['sup'] . ' · ' : '') . $r['carrier'] . ' · ' . ($r['open'] ? 'expected ' . $r['eta'] : ($e['closedAt'] !== '' ? 'closed ' . $e['closedAt'] : 'sent ' . $r['sent'])))) ?></small></div><span class="b1-st <?= h($stCls($r)) ?>"><?= h($stTxt($r)) ?></span></a>
<div class="b1-tags"><?php if ($e['ref'] !== ''): ?><span class="b1-tag ok">In the system · <?= h($e['ref']) ?></span><?php endif; ?><?php if ($r['invoice']): ?><span class="b1-tag">Invoice attached</span><?php endif; ?><?php if ($r['lateBy'] > 0): ?><span class="b1-tag bad"><?= (int) $r['lateBy'] ?> day<?= $r['lateBy'] === 1 ? '' : 's' ?> late</span><?php endif; ?><?php if ($r['price'] !== ''): ?><span class="b1-tag"><?= h($r['price']) ?></span><?php endif; ?></div>
<div class="b1-pf"><span><?= $r['canEdit'] ? 'Tap to edit or close' : ($e['refHref'] !== '' ? 'Linked to a parcel' : 'Closed') ?></span><?php if ($r['invoice'] && !empty($d['canInvoice'])): ?><a href="<?= h($r['invoice']) ?>" target="_blank" rel="noopener">Open invoice<i class="ic ic-sm i-right" aria-hidden="true"></i></a><?php elseif ($r['canEdit']): ?><a href="prealert_add.php?id=<?= (int) $r['id'] ?>#invoice">Add invoice<i class="ic ic-sm i-right" aria-hidden="true"></i></a><?php elseif ($e['refHref'] !== ''): ?><a href="<?= h($e['refHref']) ?>">Open parcel<i class="ic ic-sm i-right" aria-hidden="true"></i></a><?php endif; ?></div>
</div>
<?php endforeach; endif; ?>
<?php if ($pages > 1): ?><nav class="mx-two" aria-label="Pages"><?php if ($d['page'] > 1): ?><a class="mx-btn sec" href="<?= h(sl_url(['page' => $d['page'] - 1])) ?>">Previous</a><?php else: ?><span></span><?php endif; ?><?php if ($d['page'] < $pages): ?><a class="mx-btn sec" href="<?= h(sl_url(['page' => $d['page'] + 1])) ?>">Next · page <?= $d['page'] + 1 ?> of <?= $pages ?></a><?php endif; ?></nav><?php endif; ?>
<p class="mx-note">A pre-alert links itself when a package with the same tracking is registered. Pre-alerts close on their own after <?= (int) ($d['closeDays'] ?? 30) ?> days overdue.</p>
</main>
<?php if (!empty($d['canAdd'])): ?><a class="mx-fab" href="prealert_add.php" aria-label="New pre-alert"><i class="ic i-plus" aria-hidden="true"></i></a><?php endif; ?>
