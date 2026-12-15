<?php
/**
 * M-CPackages "My Packages" (customer_packages_list.php for a customer, view SeaPackages).
 * $d = views/sl/data/packages.php sl_seaPackagesData() scoped to the signed-in customer (GET q, filter, status, container, view, page).
 * Three KPIs, List | By container, status and container pickers, search, package cards (each with its own "More" sheet),
 * then the packages grouped by container.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
$slPhone['nav'] = 'customer';
$slPhone['tab'] = 'Parcels';
$uid = (int) $_SESSION['userid'];
$kn = array_column($d['kpi'], 'n', 'f');
$ready = (int) ($kn['ready'] ?? 0);
$unpaid = (int) sl_scalar('SELECT COUNT(*) FROM cdb_customers_packages WHERE sender_id = :u AND status_invoice = 2 AND status_courier <> 21', [':u' => $uid]);
$hub = $ready > 0 ? sl_row('SELECT o.name_off FROM cdb_customers_packages p INNER JOIN cdb_offices o ON o.id = p.origin_off WHERE p.sender_id = :u AND p.status_courier IN (6,32) ORDER BY p.order_id DESC', [':u' => $uid]) : null;
$pages = max(1, (int) ceil($d['count'] / max(1, $d['per'])));
$keep = array_filter(['q' => $d['q'], 'status' => $d['status'] ?: null, 'container' => $d['container'] ?: null, 'filter' => $d['filter'] !== 'all' ? $d['filter'] : null]);
$byCon = $d['view'] === 'container';
$conName = [];
foreach ($d['containers'] as $c) $conName[(int) $c->consolidate_id] = $c->c_prefix . $c->c_no;
$pct = function (array $r): int {
    if ($r['done']) return 100;
    $s = strtolower($r['st']);
    if (str_contains($s, 'ready')) return 80;
    if (str_contains($s, 'port') || str_contains($s, 'arrived') || str_contains($s, 'custom')) return 70;
    if ($r['stCls'] === 'transit' || str_contains($s, 'transit') || str_contains($s, 'sea') || str_contains($s, 'shipped')) return 50;
    if ($r['inCon'] || str_contains($s, 'load')) return 30;
    return 15;
};
$pill = fn(array $r): string => $r['done'] ? 'delivered' : (str_contains(strtolower($r['st']), 'ready') ? 'delivered' : ($r['stCls'] ?: 'plain'));
$stCls = fn(array $r): string => $r['done'] || str_contains(strtolower($r['st']), 'ready') ? 'ok' : ($r['unpaid'] ? 'bad' : (in_array($r['stCls'], ['sorting', 'pending'], true) ? 'gr' : ''));
// Container groups (ETA from the container's own date), newest first, loose packages last.
$groups = [];
foreach ($d['rows'] as $r) $groups[$r['boxId']][] = $r;
$conMeta = [];
if ($groups) {
    $ids = array_filter(array_keys($groups));
    if ($ids) {
        foreach (sl_rows('SELECT consolidate_id, c_prefix, c_no, c_date, status_courier FROM cdb_consolidate_packages WHERE consolidate_id IN (' . implode(',', array_map('intval', $ids)) . ')') as $c) {
            $conMeta[(int) $c->consolidate_id] = ['code' => $c->c_prefix . $c->c_no, 'date' => sl_date($c->c_date), 'st' => sl_statusLabel($c->status_courier)];
        }
    }
}
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-cust-parcels.css')) ?>">
<?= sl_phoneTop('My Packages', '', ['back' => sl_route('MyParcels')], sl_phoneIcon('help', 'Get help', 'support.php')) ?>
<main class="mx-body">
<section class="mx-k c3">
<?= sl_mxKpi('ship', 'Active', sl_num((int) $d['open']), (int) $d['open'] > 0 ? 'on the water or at port' : 'nothing moving') ?>
<?= sl_mxKpi('check', 'Ready', sl_num($ready), $ready > 0 ? ($hub->name_off ?? 'at the hub') : 'none waiting', $ready > 0 ? 'up' : '') ?>
<?= sl_mxKpi('receipt', 'Unpaid', sl_num($unpaid), $unpaid > 0 ? 'to settle' : 'all settled', $unpaid > 0 ? 'warn' : '') ?>
</section>
<nav class="mx-seg" aria-label="View"><a class="<?= !$byCon ? 'on' : '' ?>" href="<?= h(sl_route('SeaPackages', $keep)) ?>"<?= !$byCon ? ' aria-current="page"' : '' ?>>List</a><a class="<?= $byCon ? 'on' : '' ?>" href="<?= h(sl_route('SeaPackages', $keep + ['view' => 'container'])) ?>"<?= $byCon ? ' aria-current="page"' : '' ?>>By container</a></nav>
<form method="get" action="<?= h(sl_route('SeaPackages')) ?>" class="mx-formcontents">
<?php if ($byCon): ?><input type="hidden" name="view" value="container"><?php endif; ?>
<?php if ($d['filter'] !== 'all'): ?><input type="hidden" name="filter" value="<?= h($d['filter']) ?>"><?php endif; ?>
<div class="b1-2">
<label class="b1-dd"><small>Status</small><div><select name="status" aria-label="Status" onchange="this.form.submit()"><option value="0">All statuses</option><?php foreach ($d['statuses'] as $s): ?><option value="<?= (int) $s->id ?>"<?= (int) $d['status'] === (int) $s->id ? ' selected' : '' ?>><?= h(str_replace('_', ' ', $s->mod_style)) ?></option><?php endforeach; ?></select><i class="ic ic-sm i-down" aria-hidden="true"></i></div></label>
<label class="b1-dd"><small>Container</small><div><select name="container" aria-label="Container" onchange="this.form.submit()"><option value="0">All containers</option><?php foreach ($d['containers'] as $c): ?><option value="<?= (int) $c->consolidate_id ?>"<?= (int) $d['container'] === (int) $c->consolidate_id ? ' selected' : '' ?>><?= h($c->c_prefix . $c->c_no) ?></option><?php endforeach; ?></select><i class="ic ic-sm i-down" aria-hidden="true"></i></div></label>
</div>
<div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" aria-label="Package or container" placeholder="Package or container" autocomplete="off" enterkeyhint="search"></label></div>
</form>
<?php if (!$byCon): foreach ($d['rows'] as $r): $p = $pct($r); $view = sl_route('PackageDetail', ['id' => $r['id']]); ?>
<div class="b1-pc"><a class="b1-pch" href="<?= h($view) ?>"><span class="b1-pi"><i class="ic i-ship" aria-hidden="true"></i></span><div><b><?= h($r['trk']) ?> · <?= h($r['items'] > 1 ? $r['items'] . ' boxes' : mb_strimwidth($r['what'], 0, 28, '…')) ?></b><small class="mono"><?= h($r['inCon'] ? 'Container ' . $r['box'] : 'Registered ' . $r['date']) ?></small></div><span class="b1-st <?= h($stCls($r)) ?>"><?= h(ucfirst(strtolower($r['st']))) ?></span></a>
<div class="b1-grid3"><div><small>Items</small><b><?= h($r['items'] . ($r['items'] === 1 ? ' box' : ' boxes')) ?></b></div><div><small>Weight</small><b><?= h($r['w']) ?></b></div><div><small>Total</small><b><?= h($r['amt']) ?></b></div></div>
<?php if ($r['inCon']): ?><small class="mx-note" style="margin-top:-2px">In container <?= h($r['box']) ?><?php $n = count($groups[$r['boxId']] ?? []) - 1; if ($n > 0): ?> with <?= $n ?> other package<?= $n === 1 ? '' : 's' ?> of yours<?php endif; ?></small><?php endif; ?>
<div class="b1-pbar" role="img" aria-label="<?= $p ?>% of the way"><i class="<?= $p >= 100 ? 'ok' : '' ?>" style="width:<?= $p ?>%"></i></div>
<div class="b1-pf"><span><?= h($r['paid'] ? 'Paid' . ($r['pay'] !== 'Paid' ? ' · ' . $r['pay'] : '') : $r['pay']) ?></span><a href="#more-<?= (int) $r['id'] ?>"><i class="ic ic-sm i-more" aria-hidden="true"></i>More</a></div></div>
<section class="mx-card mx-sheet" id="more-<?= (int) $r['id'] ?>"><div class="mx-grab" aria-hidden="true"></div><b class="mx-sht"><?= h($r['trk']) ?></b><a class="mx-row" href="<?= h($view) ?>"><span class="mx-li"><i class="ic i-eye" aria-hidden="true"></i></span><span class="mx-rm"><b>View details</b></span></a><?php if ($r['canCode'] || str_contains(strtolower($r['st']), 'ready')): ?><a class="mx-row" href="<?= h(sl_route('PickupCodes')) ?>"><span class="mx-li"><i class="ic i-key" aria-hidden="true"></i></span><span class="mx-rm"><b>Pickup code</b></span></a><?php endif; ?><?php if ($r['unpaid']): ?><a class="mx-row" href="add_payment_gateways_package.php?id_order=<?= (int) $r['id'] ?>"><span class="mx-li"><i class="ic i-card" aria-hidden="true"></i></span><span class="mx-rm"><b>Pay now</b></span></a><?php endif; ?><a class="mx-row" href="<?= h($view . '&journey=1') ?>"><span class="mx-li"><i class="ic i-route" aria-hidden="true"></i></span><span class="mx-rm"><b>Full journey</b></span></a></section>
<?php endforeach; endif; ?>
<?php if (!$d['rows']): ?>
<?= sl_mxEmpty('ship', $d['q'] !== '' || $d['status'] || $d['container'] ? 'No matching packages' : 'No sea packages yet', $d['q'] !== '' || $d['status'] || $d['container'] ? 'Try another package number or clear the filters.' : 'Your sea packages appear here as soon as one is registered for you.') ?>
<?php endif; ?>
<?php if ($byCon || $d['rows']): foreach ($groups as $cid => $list): $meta = $conMeta[(int) $cid] ?? null; ?>
<div class="mx-sec"><h2><?= $meta ? h($meta['code']) . ' · ' . h($meta['st']) . ' · ' . h($meta['date']) : 'Not in a container yet' ?></h2><?php if ($meta): ?><a href="<?= h(sl_route('PackageDetail', ['id' => $list[0]['id']]) . '&journey=1') ?>">View container</a><?php endif; ?></div>
<section class="mx-card mx-list">
<?php foreach ($list as $r): ?>
<a class="mx-row" href="<?= h(sl_route('PackageDetail', ['id' => $r['id']])) ?>"><span class="mx-li"><i class="ic i-ship" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r['trk']) ?> · <?= h($r['items'] > 1 ? $r['items'] . ' boxes' : mb_strimwidth($r['what'], 0, 28, '…')) ?></b><small><?= h(implode(' · ', array_filter([$r['w'] !== '—' ? $r['w'] : '', $r['amt'], strtolower($r['pay'])]))) ?></small></span><span class="mx-rr"><span class="sl-pill <?= h($pill($r)) ?>"><?= h(ucfirst(strtolower($r['st']))) ?></span></span></a>
<?php endforeach; ?>
</section>
<?php endforeach; endif; ?>
<?php if ($pages > 1): ?>
<div class="b1-pg"><span><?= h(sl_num($d['count'])) ?> packages · <?= (int) $d['per'] ?> per page</span><div><?php for ($pg = max(1, $d['page'] - 2); $pg <= min($pages, $d['page'] + 2); $pg++): ?><a class="<?= $pg === (int) $d['page'] ? 'on' : '' ?>" href="<?= h(sl_url(['page' => $pg])) ?>" aria-label="Page <?= $pg ?>"<?= $pg === (int) $d['page'] ? ' aria-current="page"' : '' ?>><?= $pg ?></a><?php endfor; ?></div></div>
<?php endif; ?>
</main>
