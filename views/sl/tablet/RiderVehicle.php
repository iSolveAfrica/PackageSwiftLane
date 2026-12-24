<?php
/** T-RVehicle: the rider's own vehicle, papers, last routes and time on a tablet. $d = sl_riderVehicleData(). Pieces: views/sl/phone/_sr.php. */
require __DIR__ . '/_rapp.php';
require_once CDP_ROOT . '/views/sl/phone/_sr.php';
$slPhone['tab'] = 'Menu';
$slPhone['scripts'] = array_merge((array) $slPhone['scripts'], ['dataJs/sl/phone/charts.js']); // a period without work shows no chart, the next one may
if (empty($d['isRider'])) { rx_notRider('My vehicle'); return; }
echo rt_css() . sl_tabletTop('My vehicle', $d['name'], '<a class="tbtn" href="' . h(sl_route('RiderChat')) . '?f=dispatch">' . rx_ic('message') . 'Ask for a change</a>');
if (!$d['ready']): ?><main class="tc fit"><section class="pn"><div class="none" style="height:100%"><?= rx_ic('scooter') ?><b>Not set up yet</b></div></section></main><?php return; endif; ?>
<main class="tc"><div class="rt-page" data-tb-part="rider">
<div class="rt-col"><?= rt_vehicleCard($d['vehicle'], false, false) ?><section class="rt-card" aria-label="Documents"><div class="rt-h"><h2>Documents</h2></div><?= rt_docs($d['vehicle']['docs']) ?></section></div>
<div class="rt-col"><?= rt_stats($d['stats'], $d['ranges'], 'data-tb-swap') . rt_routes(null, $d['earlier'], '', '', false) ?></div>
</div></main>
