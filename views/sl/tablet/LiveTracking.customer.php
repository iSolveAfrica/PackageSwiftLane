<?php
/**
 * T-CTrack (live_tracking.php, customer): the parcels that are moving on a map that fills the screen, and the chosen one (sel = item key).
 * $d['tc'] = sl_trackConsoleData() of the customer's own parcels; q, f and n as on the web page.
 */
include __DIR__ . '/_cust.php';
$slPhone['tab'] = 'Track';
$slPhone['scripts'][] = 'dataJs/sl/tablet/cust.js';
$tc = (array) ($d['tc'] ?? []);
$items = (array) ($tc['items'] ?? []);
$counts = (array) ($tc['counts'] ?? []);
$t = (array) ($tc['tally'] ?? []);
$filter = (string) ($d['filter'] ?? 'all');
$q = (string) ($d['q'] ?? '');
$it = $items[0] ?? null;
foreach ($items as $i) if ($i['key'] === (string) ($_GET['sel'] ?? '')) $it = $i;
$pk = fn(array $i) => $i['kind'] === 'consolidation' ? '' : ($i['kind'] === 'package' ? 'p' : 'a') . (int) $i['id'];
$what = sl_cuWhat(array_values(array_filter(array_map($pk, $items))));
$name = fn(array $i) => $what[$pk($i)] ?? $i['code'];
$pill = fn(array $i) => !empty($i['late']) ? 'overdue' : (!empty($i['arrived']) ? 'delivered' : 'transit');
$rows = [['icon' => 'search', 'label' => 'Track any number', 'href' => sl_route('PublicTracking')], ['icon' => 'sliders', 'label' => 'Notification settings', 'href' => sl_route('CustomerNotifications')]];
if ($GLOBALS['user']->cdp_hasPermission('courier_add_client')) $rows[] = ['icon' => 'plus', 'label' => 'Ship a parcel', 'href' => 'courier_add_client.php'];
sl_phoneSheet('more', 'More actions', implode('', array_map('sl_phoneSheetRow', $rows)));

$list = function () use ($items, $it, $name, $q, $filter): string {
    $o = '';
    foreach ($items as $i) {
        $on = $it && $i['key'] === $it['key'];
        $o .= '<a class="lr cu-rw' . ($on ? ' on' : '') . '"' . ($on ? ' aria-current="true"' : '') . ' href="' . h(sl_url(['sel' => $i['key']])) . '" data-tb-swap>' . sl_cuArt($name($i)) . '<span class="tx"><b>' . h($name($i)) . '</b><small>' . h(sl_eSt((string) $i['st'])) . ' · ' . h((string) $i['where']) . '</small><span class="bar" role="img" aria-label="' . (int) $i['pct'] . '% of the way"><i style="width:' . (int) $i['pct'] . '%"></i></span></span></a>';
    }
    if ($o === '') $o = '<div class="none"><i class="ic i-route" aria-hidden="true"></i><b>' . ($q !== '' ? 'Not one of yours' : 'Nothing is moving right now') . '</b>' . ($q !== '' ? '<a class="tbtn" href="' . h(sl_route('PublicTracking') . '?order_track=' . rawurlencode($q)) . '">Track this number</a>' : ($filter !== 'all' ? '<a class="tbtn" href="live_tracking.php">Show all</a>' : '')) . '</div>';
    return $o;
};
$chips = '';
foreach (sl_tcFilters() as $k => $l) {
    if ($k === 'con' && !isset($t['air_con']) && !isset($t['sea_con'])) continue;
    $chips .= '<a class="' . ($k === $filter ? 'on' : '') . '"' . ($k === $filter ? ' aria-current="true"' : '') . ' href="' . h(sl_url(['f' => $k === 'all' ? null : $k, 'sel' => null, 'n' => null])) . '" data-tb-swap>' . ($k === 'all' ? 'All' : h($l)) . ($k === $filter && isset($counts[$k]) ? '<em>' . (int) $counts[$k] . '</em>' : '') . '</a>';
}
$steps = '';
if ($it) {
    $hist = array_reverse(array_slice((array) $it['hist'], 0, 6));
    foreach ($hist as $i => $e) {
        $now = $i === count($hist) - 1;
        $steps .= '<div class="' . ($now ? 'now' : 'ok') . '"><i><i class="ic ic-sm i-' . ($now ? h(sl_eEvIcon((string) $e['t'])) : 'check') . '" aria-hidden="true"></i></i><div><b>' . h(sl_eSt((string) $e['t'])) . '</b>' . ($e['loc'] !== '' ? '<small>' . h($e['loc']) . '</small>' : '') . '</div><small>' . h($e['at']) . '</small></div>';
    }
    if (!$hist) $steps .= '<div class="now"><i><i class="ic ic-sm i-box" aria-hidden="true"></i></i><div><b>' . h(sl_eSt((string) $it['st'])) . '</b></div><small>' . h($it['created']) . '</small></div>';
    if (empty($it['arrived'])) $steps .= '<div><i><i class="ic ic-sm i-pin" aria-hidden="true"></i></i><div><b>Arrives in ' . h((string) $it['to']['city']) . '</b></div><small>' . h($it['eta'] !== 'Not set' ? $it['eta'] : 'No date yet') . '</small></div>';
    $facts = '<div class="kv cu-kv3"><div><small>Weight</small><b>' . h($it['weight']) . '</b></div>' . (!empty($it['money']) ? '<div><small>Total</small><b>' . h($it['total']) . '</b></div><div><small>Payment</small><b>' . h($it['pay']) . '</b></div>' : '') . '</div>';
    $open = $pk($it) !== '' ? sl_route('MyParcels') . '?filter=all&q=' . rawurlencode((string) $it['code']) . '&sel=' . $pk($it) : $it['href'];
    $go = '<div class="rowx"><a class="tbtn pri" style="flex:1" href="' . h($open) . '">Open parcel</a><a class="tbtn" href="' . h('support.php?q=' . rawurlencode('Help with ' . $it['code'])) . '"><i class="ic i-headset" aria-hidden="true"></i>Help</a></div>';
    $h2 = !empty($it['arrived']) ? 'Arrived in ' . $it['to']['city'] : ($it['eta'] !== 'Not set' ? 'Expected ' . $it['eta'] : (preg_match('/^(en route|on the|out for|with|in |at )/i', (string) $it['where']) ? $it['where'] : 'Now in ' . $it['where']));
    $top = '<div class="rowx"><span class="tx"><b style="font-size:17px">' . h($name($it)) . '</b>' . ($name($it) !== $it['code'] ? '<small class="mono">' . h($it['code']) . '</small>' : '') . '</span><span class="sl-pill ' . $pill($it) . '">' . h(!empty($it['late']) ? 'Delayed' : sl_eSt((string) $it['st'])) . '</span></div>';
}
$total = (int) ($counts[$filter] ?? count($items));
$more = $total > count($items) && $q === '' ? '<a class="tbtn wide" href="' . h(sl_url(['n' => count($items) + 20])) . '" data-tb-swap>Show more</a>' : '<a class="tbtn wide" href="' . h(sl_route('MyParcels')) . '">All my parcels</a>';
$find = '<form method="get" action="live_tracking.php" role="search" data-tb-swap>' . ($filter !== 'all' ? '<input type="hidden" name="f" value="' . h($filter) . '">' : '') . '<label class="srch cu-find"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="' . h($q) . '" aria-label="Tracking number or shop" placeholder="Tracking number or shop" autocomplete="off" enterkeyhint="search"></label></form>';
?>
<?= sl_tabletTop('Track', $q !== '' ? 'Found for “' . $q . '”' : sl_num((int) ($counts['all'] ?? count($items))) . ' parcels to follow', $find . sl_tabletIcon('more', 'More actions', '', 'data-sheet="more" aria-haspopup="dialog"')) ?>
<main class="tc fit">
<section class="cu-full" data-tb-part="map" aria-label="Map">
<?php if ($it): ?>
<?= sl_cuMap($it['mode'], !empty($it['arrived']) ? 1.0 : min(.94, $it['pct'] / 100), ['wd' => [1210, 770, [100, 230, 385, 410]], 'mid' => [880, 570, [125, 60, 345, 380]], 'up' => [780, 640, [90, 120, 250, 120]]], $name($it) . ', ' . $it['where']) ?>
<div class="cu-zm"><button type="button" class="mx-ib" data-cu-zoom="in" aria-label="Closer"><i class="ic i-plus" aria-hidden="true"></i></button><button type="button" class="mx-ib" data-cu-zoom="out" aria-label="Further away" disabled><i class="ic i-minus" aria-hidden="true"></i></button></div>
<div class="cu-fl cu-d cu-ls"><?= $top ?><h2><?= h($h2) ?></h2><div class="cu-mu"><?= h(($it['mode'] === 'sea' ? 'By sea' : 'By air') . ' · ' . $it['where'] . ($it['eta'] !== 'Not set' ? ' · ' . $it['estimate'] : '')) ?></div><div class="bar"><i style="width:<?= (int) $it['pct'] ?>%"></i></div><?= $facts . $go ?></div>
<div class="cu-fl cu-t cu-pt"><?= $top ?><h2 style="margin:10px 0 4px"><?= h($h2) ?></h2><div class="cu-mu" style="margin-bottom:12px"><?= h(($it['mode'] === 'sea' ? 'By sea' : 'By air') . ' · ' . $it['where'] . ($it['eta'] !== 'Not set' ? ' · ' . $it['estimate'] : '')) ?></div><div class="bar" style="margin-bottom:14px"><i style="width:<?= (int) $it['pct'] ?>%"></i></div><?= $go ?></div>
<?php else: ?><div class="cu-map"></div><?php endif; ?>
<div class="cu-fl cu-l cu-ls"><nav class="chips" style="padding:14px 14px 8px" aria-label="Which parcels"><?= $chips ?></nav><div style="flex:1;min-height:0;overflow:hidden auto;padding:0 8px 8px" data-tb-scroll="track-l"><?= $list() ?></div><?php if ($it): ?><details class="cu-st"><summary><i class="ic i-route" aria-hidden="true"></i><span>Where it has been</span><i class="ic ic-sm i-down push" aria-hidden="true"></i></summary><div class="stp"><?= $steps ?></div></details><?php endif; ?><div class="foot" style="padding:12px 14px"><?= $more ?></div></div>
</section>
<section class="cu-two cu-pt" data-tb-part="below"><div class="pn tl"><div class="top"><nav class="chips" aria-label="Which parcels"><?= $chips ?></nav></div><div class="rows" data-tb-scroll="track-p"><?= $list() ?></div><div class="foot" style="padding:12px 14px"><?= $more ?></div></div>
<div class="pn scr"><div class="ph in"><h2>Where it has been</h2></div><?php if ($it): ?><div style="padding:4px 20px 20px"><div class="stp"><?= $steps ?></div><div style="margin-top:14px"><?= $facts ?></div></div><?php else: ?><div class="none"><i class="ic i-route" aria-hidden="true"></i><b>No parcel chosen</b></div><?php endif; ?></div></section>
</main>
