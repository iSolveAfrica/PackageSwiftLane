<?php
/** T-RRoute without a planned route: the open stops on the map in the order they were given. $d = ro_data(). GET sel. */
require __DIR__ . '/_rapp.php';
$slPhone['tab'] = 'Route';
if (empty($d['isRider'])) { rx_notRider('Route'); return; }
$rows = array_values(array_filter(rx_stops($d), fn($s) => in_array($s['grp'], ['route', 'way', 'start'], true)));
$cur = rx_find($rows, (string) ($_GET['sel'] ?? '')) ?? ($rows[0] ?? null);
$pts = array_values(array_filter(array_map(fn($s) => ($p = rx_point($s)) ? ['next' => $cur && $s['key'] === $cur['key']] + $p : null, $rows)));
$run = ro_runLink($d['open']);
?>
<main class="rx-rr"><h1 class="mx-vh">Route</h1><div class="rx-pt" data-tb-part="map"><?= rx_map($pts, 'Map of your open stops', ['line' => false, 'class' => 'rx-full'], rx_mapBtns()) ?></div>
<?php if (!$cur): ?><div class="rx-lc"><section class="rx-f rx-bar"><div class="none"><?= rx_ic('route') ?><b>No stops now</b><span>Your route appears here when dispatch sends you a job.</span></div><a class="tbtn wide rx-big" href="<?= h(sl_route('RiderQueue')) ?>">See my jobs</a></section></div>
<?php else: ?>
<div class="rx-lc" data-tb-part="job"><section class="rx-f rx-bar" aria-label="Chosen stop"><div class="rowx"><div class="tx wr"><h2><?= h($cur['who']) ?></h2><small><?= h($cur['addr'] !== '' ? $cur['addr'] : $cur['ref']) ?></small></div><?= rx_reach($cur, true) ?></div>
<div class="fg"><div><b><?= $cur['km'] !== null ? h((string) $cur['km']) : 'Not set' ?></b><small>km by road</small></div><div><b><?= (int) $cur['n'] ?></b><small><?= $cur['n'] === 1 ? 'parcel' : 'parcels' ?></small></div><div><b><?= h($cur['payTxt']) ?></b><small>your pay</small></div></div>
<?php if ($cur['note'] !== ''): ?><p class="rx-nt"><?= h($cur['note']) ?></p><?php endif; ?><div class="rx-ft"><?= rx_actions($cur, count(rk_heldParcels($cur))) ?></div></section></div>
<section class="rx-f rx-sl tl" aria-label="Stops" data-tb-part="list"><div class="hd"><h2>Stops <small><?= count($rows) ?> to do</small></h2><?php if ($run !== ''): ?><a class="tbtn" href="<?= h($run) ?>" target="_blank" rel="noopener"><?= rx_ic('ext') ?>Open in Maps</a><?php endif; ?></div>
<div class="ls1 rows" data-tb-scroll="rows"><?php foreach ($rows as $s) echo rx_row($s, sl_url(['sel' => $s['key']]), $s['key'] === $cur['key'], 'data-tb-swap data-rx-stop="' . h($s['key']) . '"'); ?></div></section>
<?php endif; ?></main>
