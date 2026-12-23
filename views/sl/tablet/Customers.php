<?php
/** T-Customers: the customer list beside the chosen customer. $d = sl_customersData() (GET q, filter, city, page, group_id) and sel. */
require_once __DIR__ . '/_freight.php';
require_once CDP_ROOT . '/helpers/sl_phone_tools.php';
require_once CDP_ROOT . '/views/sl/data/ops_common.php';
require_once CDP_ROOT . '/views/sl/data/customer_profile.php';
$slPhone['nav'] = 'staff';
$l = $d;
$k = array_column($l['kpi'] ?? [], null, 'key');
$st = $l['status'] ?? ['active' => 0, 'quiet' => 0, 'new' => 0, 'blocked' => 0];
$chips = [['all', 'All', $l['total'] ?? 0], ['active', 'Active', $st['active']]];
if (isset($k['due'])) $chips[] = ['due', 'Owes', $k['due']['value']];
$chips = array_merge($chips, [['new', 'New', $st['new']], ['quiet', 'Quiet', $st['quiet']], ['blocked', 'Blocked', $st['blocked']]]);
if (!in_array($l['filter'], array_column($chips, 0), true)) array_splice($chips, 1, 0, [[$l['filter'], $l['filterLabel'], $l['count']]]);
$sel = (int) ($_GET['sel'] ?? 0) ?: (int) ($l['rows'][0]['id'] ?? 0);
$keep = $_GET; $_GET = ['tab' => 'pay']; $c = $sel ? sl_customerProfileData($user, $core, $sel) : null; $_GET = $keep; // the list and the bills both read ?page
$rows = [['icon' => 'download', 'label' => 'Download this list', 'href' => sl_url(['export' => 'csv', 'sel' => null, 'page' => null]), 'attrs' => 'download']];
if (!empty($l['hasApprove'])) $rows[] = ['icon' => 'shield', 'label' => 'Waiting to be approved', 'href' => sl_url(['filter' => 'unapproved', 'page' => null, 'sel' => null])];
if ($user->cdp_hasPermission(['package_intake', 'add_package'])) $rows[] = ['icon' => 'scan', 'label' => 'Scan parcels in', 'href' => sl_route('PackageIntake')];
sl_phoneSheet('more', 'More', implode('', array_map('sl_phoneSheetRow', $rows)));
?>
<?= sl_ftCss() . sl_tabletTop('Customers', sl_num($l['total'] ?? 0) . ' customers · ' . sl_num($l['newM'] ?? 0) . ' new in ' . date('F'), sl_tabletIcon('more', 'More', '', 'data-sheet="more" aria-haspopup="dialog"') . ($user->cdp_hasPermission('add_client') ? '<a class="tbtn pri" href="' . h(sl_route('AddCustomer')) . '"><i class="ic i-plus" aria-hidden="true"></i>Add customer</a>' : '')) ?>
<main class="tc fit"><div class="sp2">
<section class="pn tl" data-tb-part="list" aria-label="Customers"><div class="top"><form method="get" action="customers_list.php" role="search" data-tb-swap><?php foreach (['filter' => $l['filter'] !== 'all' ? $l['filter'] : '', 'ym' => $l['ym'] ?? '', 'city' => $l['city'], 'group_id' => $l['groupId'] ?: ''] as $n => $v) if ((string) $v !== '') echo '<input type="hidden" name="' . $n . '" value="' . h((string) $v) . '">'; ?><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($l['q']) ?>" aria-label="Name, phone or locker" placeholder="Name, phone or locker" autocomplete="off" enterkeyhint="search"></label></form>
<div class="chips"><?php foreach ($chips as [$f, $label, $n]): $on = $f === $l['filter']; ?><a data-tb-swap class="<?= $on ? 'on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['filter' => $f === 'all' ? null : $f, 'page' => null, 'ym' => null, 'city' => null, 'sel' => null])) ?>"><?= h($label) ?> <em><?= h(is_numeric($n) ? sl_num($n) : $n) ?></em></a><?php endforeach; ?></div></div>
<div class="rows" data-tb-scroll="rows"><?php foreach ($l['rows'] as $r): $on = $r['id'] === $sel; $flag = in_array($r['cls'], ['overdue', 'onway', 'pending'], true); ?><a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> data-tb-swap href="<?= h(sl_url(['sel' => $r['id']])) ?>"><span class="av" aria-hidden="true"><?= h($r['ini']) ?></span><span class="tx"><b><?= h($r['name'] ?: 'No name') ?></b><small><?= h(($r['locker'] !== '—' ? $r['locker'] . ' · ' : '') . $r['n'] . ' parcel' . ($r['n'] === 1 ? '' : 's')) ?></small></span><span class="rt"><?php if ($r['cls'] === 'onway'): ?><span class="dn">Owes <?= h($r['bal']) ?></span><?php elseif ($flag): ?><span class="sl-pill <?= h($r['cls']) ?>"><?= h($r['st']) ?></span><?php else: ?><?= h($r['st']) ?><?php endif; ?></span></a><?php endforeach; ?>
<?php if (!$l['rows']): ?><div class="none"><i class="ic i-users" aria-hidden="true"></i><?php if (array_diff_key(array_filter($_GET), ['sel' => 1])): ?><b>Nobody matches</b><a class="tbtn" href="customers_list.php">Show all</a><?php else: ?><b>No customers yet</b><?php endif; ?></div><?php endif; ?></div><?= sl_tabletPager((int) $l['count'], (int) $l['per'], (int) $l['page']) ?></section>
<section class="pn ft-wb" data-tb-part="detail" aria-label="Customer"><?php if ($c): include __DIR__ . '/_customer.php'; else: ?><div class="none" style="flex:1"><i class="ic i-user" aria-hidden="true"></i><b><?= $sel ? 'This customer is not here' : 'Nobody chosen' ?></b></div><?php endif; ?></section>
</div></main>
