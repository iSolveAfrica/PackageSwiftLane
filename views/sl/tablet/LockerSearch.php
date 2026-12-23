<?php
/**
 * T-Search: one field for the whole system, what it found by kind, and the chosen result beside it.
 * $d = views/sl/data/smart_search.php (GET q, in, cust); sel = which result is open. A customer opens as a card, a record
 * opens its own phone screen in the pane. Recent searches: dataJs/sl/phone/desk_search.js, kept on this device only.
 */
require_once CDP_ROOT . '/helpers/sl_phone_tools.php';
require_once CDP_ROOT . '/views/sl/phone/_e.php';
$slPhone['tab'] = 'Home';
$slPhone['scripts'][] = 'dataJs/sl/phone/desk_search.js';
$slPhone['scripts'][] = 'dataJs/sl/tablet/ship.js';
$q = $d['q']; $c = $d['cust'] ?? null; $all = $d['counts'] ?? [];
if ($d['in'] !== 'all' && $all) { // one kind is shown: the other kinds keep their numbers
    $one = $_GET['in'];
    $_GET['in'] = 'all';
    $x = sl_smartSearchData($user, $core);
    $all = $x['counts'] ?? $all;
    $icons = array_column($x['groups'], 'icon', 'key');
    $_GET['in'] = $one;
}
$canScan = $user->cdp_hasPermission(['package_intake', 'add_package']);
$name = ['consolidations' => 'Loads', 'staff' => 'Staff', 'tickets' => 'Tickets', 'shipments' => 'Air parcels', 'packages' => 'Sea parcels'];
$tone = ['shipments' => 'gold', 'packages' => 'gold', 'pickups' => 'gold', 'consolidations' => 'gold', 'customers' => 'blue', 'recipients' => 'blue', 'tickets' => 'red'];
$key = fn(string $g, array $it) => $g . '-' . (isset($it['id']) && $g === 'customers' ? $it['id'] : substr(md5($it['href']), 0, 8));
$sel = is_string($_GET['sel'] ?? null) ? $_GET['sel'] : '';
$open = $first = null; $openG = '';
foreach ($d['groups'] as $gk => $g) foreach ($g['items'] as $it) {
    $k = $key($gk, $it);
    if ($sel === '' && $c && $gk === 'customers' && (int) $it['id'] === (int) $c['id'] && (empty($d['best']) || $d['best']['href'] === $it['href'])) $sel = $k;
    if ($sel === '' && !empty($d['best']) && $d['best']['href'] === $it['href'] && $gk !== 'customers') $sel = $k;
    $first ??= [$k, $it, $gk];
    if ($k === $sel) { $open = $it; $openG = $gk; }
}
if (!$open && $first) [$sel, $open, $openG] = $first;
if ($openG === 'customers' && (!$c || (int) $c['id'] !== (int) $open['id'])) $c = sl_ssCustomer($user, $core, (int) $open['id']);
$frame = $open && in_array($openG, ['shipments', 'packages', 'pickups', 'consolidations', 'prealerts', 'tickets'], true) && !str_contains($open['href'], '#');
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/tablet/ship.css')) ?>">
<main class="tc fit ts-se" data-ds-me="<?= (int) $user->uid ?>" data-ds-q="<?= h($q !== '' && $d['total'] ? $q : '') ?>">
<h1 class="ts-hid">Search</h1>
<form class="ts-sb" method="get" action="<?= h(sl_route('LockerSearch')) ?>" role="search"><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($q) ?>" aria-label="Parcel, customer, locker, phone or load" placeholder="Parcel, customer, locker, phone or load" autocomplete="off" enterkeyhint="search"<?= $q === '' ? ' autofocus' : '' ?>></label><?php if ($q !== ''): ?><a class="mx-ib" href="<?= h(sl_route('LockerSearch')) ?>" aria-label="Clear the search"><i class="ic i-x" aria-hidden="true"></i></a><?php endif; ?><?php if ($canScan): ?><a class="tbtn pri" href="scan.php"><i class="ic i-scan" aria-hidden="true"></i>Scan</a><?php endif; ?></form>
<div class="ts-sg<?= $all ? '' : ' bare' ?><?= $open ? '' : ' none1' ?>">
<div class="ts-sn"><?php if ($all): ?><nav class="ts-kinds" aria-label="Kind of result" data-tb-part="kinds"><a class="<?= $d['in'] === 'all' ? 'on' : '' ?>" href="<?= h(sl_url(['in' => null, 'sel' => null, 'cust' => null])) ?>" data-tb-swap><i class="ic i-layers" aria-hidden="true"></i><span>All</span><b><?= sl_num(array_sum(array_column($all, 'n'))) ?></b></a><?php foreach ($all as $g): $on = $d['in'] === $g['key']; ?><a class="<?= $on ? 'on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['in' => $g['key'], 'sel' => null, 'cust' => null])) ?>" data-tb-swap><i class="ic <?= h($icons[$g['key']] ?? $d['groups'][$g['key']]['icon'] ?? 'i-grid') ?>" aria-hidden="true"></i><span><?= h($name[$g['key']] ?? $g['label']) ?></span><b><?= sl_num($g['n']) ?></b></a><?php endforeach; ?></nav><?php endif; ?>
<div class="ts-rec" data-ds-recent hidden><div class="rowx"><small>Recent</small><button type="button" class="ts-cl push" data-ds-clear>Clear</button></div><div data-ds-list></div></div></div>
<?php if ($q === ''): ?><section class="pn scr"><div class="none" style="flex:1"><i class="ic i-search" aria-hidden="true"></i><b>Find a parcel, person, locker or load</b></div></section>
<?php elseif (!$d['groups']): ?><section class="pn scr"><div class="none" style="flex:1"><i class="ic i-search" aria-hidden="true"></i><b>Nothing found for “<?= h($q) ?>”</b><?php if (!empty($d['canAi'])): ?><a class="tbtn" href="<?= h(sl_route('StaffAI', ['q' => $q])) ?>"><i class="ic i-ai" aria-hidden="true"></i>Ask <?= h(cdp_kingName()) ?></a><?php endif; ?></div></section>
<?php else: ?>
<section class="pn tl" aria-label="Results" data-tb-part="list"><div class="rows" data-tb-scroll="rows" style="padding-top:6px">
<?php foreach ($d['groups'] as $gk => $g): ?><div class="ts-gh"><h2><?= h($name[$gk] ?? $g['label']) ?></h2><?php if ($d['in'] === 'all' && $g['total'] > count($g['items'])): ?><a class="lk" href="<?= h(sl_url(['in' => $gk, 'cust' => null, 'sel' => null])) ?>" data-tb-swap>All <?= sl_num($g['total']) ?></a><?php else: ?><span><?= sl_num($g['total']) ?></span><?php endif; ?></div>
<?php foreach ($g['items'] as $it): $k = $key($gk, $it); $on = $k === $sel; ?><a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['sel' => $k, 'cust' => $gk === 'customers' ? (int) $it['id'] : null])) ?>" data-tb-swap><span class="gi <?= $tone[$gk] ?? 'plain' ?>"><i class="ic <?= h($it['icon'] ?? $g['icon']) ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h($it['t']) ?></b><?php if (($it['s'] ?? '') !== ''): ?><small><?= h($it['s']) ?></small><?php endif; ?></span><?php if (!empty($it['st'])): ?><span class="sl-pill <?= h($it['cls'] ?? '') ?>"><?= h(sl_eSt($it['st'])) ?></span><?php elseif (!empty($it['badge'])): ?><span class="sl-pill pending"><?= h($it['badge']) ?></span><?php elseif (!empty($it['m'])): ?><span class="rt"><?= h($it['m']) ?></span><?php endif; ?></a><?php endforeach; ?>
<?php endforeach; ?></div></section>
<section class="pn ts-form" aria-label="Chosen result" data-tb-part="detail">
<?php if ($openG === 'customers' && $c): ?>
<div class="ph in"><button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the results"><i class="ic i-left" aria-hidden="true"></i></button><span class="av" aria-hidden="true"><?= h($c['ini']) ?></span><div style="flex:1;min-width:0"><h2><?= h($c['name']) ?></h2><small style="color:var(--muted);font-size:14px">Locker <?= h($c['lock']) ?></small></div><span class="sl-pill <?= $c['ok'] ? 'delivered' : 'pending' ?>"><?= $c['ok'] ? 'Active' : 'Not active' ?></span></div>
<div class="ts-fb"><div class="kv"><div><small>Phone</small><b><?= h($c['phone'] ?: 'Not given') ?></b></div><div><small>Customer since</small><b><?= h($c['since'] ?: 'Not known') ?></b></div><?php if (count($c['parcels']) < 40): ?><div><small>In the warehouse</small><b><?= sl_num($c['inWh']) ?></b></div><div><small>On the way</small><b><?= sl_num($c['way']) ?></b></div><?php endif; ?></div>
<div class="rowx" style="min-height:0;padding-top:6px"><h2 style="font-size:16px;font-weight:600">Open parcels</h2><span class="ts-n push"><?= count($c['parcels']) < 40 ? count($c['parcels']) : 'Newest 40' ?></span></div>
<div><?php foreach ($c['parcels'] as $p): ?><a class="rowx ts-ln" style="color:inherit" href="<?= h($p['href']) ?>" data-tb-pane><i class="ic i-<?= $p['mode'] === 'sea' ? 'ship' : 'plane' ?>" aria-hidden="true"></i><span class="tx"><b><?= h($p['id']) ?></b><small><?= h($p['w'] . ' · ' . ($p['bay'] !== '—' ? 'bay ' . $p['bay'] : $p['age'])) ?></small></span><span class="sl-pill push <?= h($p['cls']) ?>"><?= h(sl_eSt($p['st'])) ?></span></a><?php endforeach; ?><?php if (!$c['parcels']): ?><p style="color:var(--muted);margin:0">None now</p><?php endif; ?></div></div>
<div class="foot"><a class="tbtn wide" href="<?= h(sl_route('LiveTracking', ['q' => $c['lock'] !== '—' ? $c['lock'] : $c['name']])) ?>">Track</a><?php if (sl_phoneMayOpen(sl_route('HandOut'))): ?><a class="tbtn wide" href="<?= h(sl_route('HandOut', ['customer' => $c['id']])) ?>">Hand out</a><?php endif; ?><?php if (!empty($c['canProfile'])): ?><a class="tbtn pri wide" href="<?= h(sl_route('CustomerProfile', ['id' => $c['id']])) ?>">Open</a><?php endif; ?></div>
<?php elseif ($open): ?>
<div class="ph in"><button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the results"><i class="ic i-left" aria-hidden="true"></i></button><?php if (!$frame): ?><span class="gi <?= $tone[$openG] ?? 'plain' ?>"><i class="ic <?= h($open['icon'] ?? $d['groups'][$openG]['icon']) ?>" aria-hidden="true"></i></span><?php endif; ?><div style="flex:1;min-width:0"><h2><?= h($open['t']) ?></h2><?php if (!$frame): ?><small style="color:var(--muted);font-size:14px"><?= h($open['s'] ?? '') ?></small><?php endif; ?></div><?php if (!empty($open['st'])): ?><span class="sl-pill <?= h($open['cls'] ?? '') ?>"><?= h(sl_eSt($open['st'])) ?></span><?php endif; ?></div>
<?php if ($frame): ?><div class="ts-fr"><?= sl_tabletFrame('hit', $open['href'], $open['t']) ?></div><?php else: ?><div style="flex:1"></div><?php endif; ?>
<div class="foot"><?php if (!empty($open['track'])): ?><a class="tbtn wide" href="<?= h($open['track']) ?>">Track</a><?php endif; ?><a class="tbtn pri wide" href="<?= h($open['href']) ?>">Open</a></div>
<?php endif; ?>
</section>
<?php endif; ?>
</div></main>
