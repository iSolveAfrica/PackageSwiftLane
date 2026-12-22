<?php
/**
 * M-Customers: the customer list on a phone. Same $d as the web page (views/sl/data/customers.php
 * sl_customersData): tiles, status counts, search (q), filter, page. Rows open the customer profile.
 */
require_once CDP_ROOT . '/views/sl/data/phone_people.php';
require_once __DIR__ . '/_g.php';
$slPhone['nav'] = 'staff';
$st = $d['status'] ?? ['active' => 0, 'quiet' => 0, 'new' => 0, 'blocked' => 0];
$newKpi = null;
foreach ($d['kpi'] ?? [] as $k) if ($k['key'] === 'new') $newKpi = $k;
$segs = [['all', 'All', $d['total'] ?? 0], ['active', 'Active', $st['active']], ['quiet', 'Quiet', $st['quiet']], ['new', 'New', $st['new']], ['blocked', 'Blocked', $st['blocked']]];
$canScan = $user->cdp_hasPermission(['package_intake', 'add_package']);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-people.css')) ?>">
<?= sl_gTop('Customers', '', 'menu.php', [['icon' => 'download', 'label' => 'Export customers', 'sub' => 'CSV file of this list', 'href' => sl_url(['export' => 'csv']), 'attrs' => 'download']]) ?>
<main class="mx-body">
<section class="mx-k c2">
<?php $up = $newKpi ? (string) $newKpi['sub'] : ''; ?>
  <?= sl_gKpi('users', 'New this month', sl_num($d['newM'] ?? 0), ['note' => trim(str_replace(['▲', '▼'], '', $up)), 'tone' => strpos($up, '▲') === 0 ? 'up' : (strpos($up, '▼') === 0 ? 'down' : ''), 'spark' => array_slice(array_column($d['months'] ?? [], 'v'), -12)]) ?>
  <?= sl_gKpi('clock', 'Ships every', (string) ($d['shipEvery'] ?? '—'), ['spark' => array_slice(array_values($d['activeSeries'] ?? []), -12)]) ?>
</section>
<form class="mx-srch" method="get" action="customers_list.php" role="search">
  <?php if (($d['filter'] ?? 'all') !== 'all'): ?><input type="hidden" name="filter" value="<?= h($d['filter']) ?>"><?php endif; ?>
  <label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q'] ?? '') ?>" aria-label="Name, phone, locker ID" placeholder="Name, phone, locker ID" autocomplete="off" enterkeyhint="search"></label>
  <?php if ($canScan): ?><a class="mx-ib" href="<?= h(sl_route('PackageIntake')) ?>" aria-label="Scan"><i class="ic i-scan" aria-hidden="true"></i></a><?php endif; ?>
</form>
<nav class="mx-seg" aria-label="Filter customers">
<?php foreach ($segs as [$f, $label, $n]): ?>
  <a class="<?= $f === $d['filter'] ? 'on' : '' ?>" href="<?= h(sl_url(['filter' => $f === 'all' ? null : $f, 'page' => null, 'ym' => null, 'city' => null])) ?>"<?= $f === $d['filter'] ? ' aria-current="true"' : '' ?>><?= h($label) ?> <?= sl_num($n) ?></a>
<?php endforeach; ?>
<?php if (!in_array($d['filter'], array_column($segs, 0), true)): ?><a class="on" aria-current="true" href="<?= h(sl_url(['filter' => null, 'page' => null, 'ym' => null])) ?>"><?= h($d['filterLabel']) ?> <?= sl_num($d['count']) ?> ×</a><?php endif; ?>
</nav>
<?php if ($d['rows']): ?>
<section class="mx-card mx-list">
<?php foreach ($d['rows'] as $r): $flag = in_array($r['cls'], ['overdue', 'onway', 'pending'], true); ?>
  <a class="mx-row" href="<?= h(sl_route('CustomerProfile', ['id' => $r['id']])) ?>"><span class="mx-ava"><?= h($r['ini']) ?></span><span class="mx-rm"><b><?= h($r['name']) ?></b><small><?= h($r['locker']) ?> · <?= (int) $r['n'] ?> parcel<?= $r['n'] === 1 ? '' : 's' ?><?= $r['city'] !== '—' ? ' · ' . h($r['city']) : '' ?></small></span><span class="mx-rr"><?php if ($flag): ?><span class="sl-pill <?= h($r['cls']) ?>"><?= h($r['cls'] === 'onway' ? 'Owes ' . $r['bal'] : $r['st']) ?></span><?php else: ?><small><?= h($r['st']) ?></small><?php endif; ?></span></a>
<?php endforeach; ?>
</section>
<?= sl_ppPager((int) $d['page'], (int) $d['per'], (int) $d['count']) ?>
<?php else: ?>
<?= sl_mxEmpty('users', 'No customers match', ($d['q'] ?? '') !== '' ? 'Nothing found for “' . $d['q'] . '”.' : 'No customer is in this group.', 'Show everyone', 'customers_list.php') ?>
<?php endif; ?>
</main>
<?php if ($user->cdp_hasPermission('add_client')): ?><a class="mx-fab" href="<?= h(sl_route('AddCustomer')) ?>" aria-label="Add customer"><i class="ic i-plus" aria-hidden="true"></i></a><?php endif; ?>
