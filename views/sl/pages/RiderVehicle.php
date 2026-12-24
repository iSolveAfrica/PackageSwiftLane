<?php
/** Rider app · My vehicle (M-RVehicle): the vehicle, its papers, the last routes and the time. $d = sl_riderVehicleData(). Pieces: views/sl/phone/_sr.php. */
if (!isset($d)) { $d = []; }
require_once CDP_ROOT . '/helpers/sl_phone.php';
require_once CDP_ROOT . '/views/sl/phone/_sr.php';
echo rt_css();
echo sl_rmOpen('My vehicle', '', ['back' => sl_route('RiderAccount')], '', true);
if (!$d['isRider']) { echo sl_rmNotRider(), sl_rmClose(); return; }
if (!$d['ready']) { echo sl_mxEmpty('scooter', 'Not set up yet', '', 'Back to account', sl_route('RiderAccount')), sl_rmClose(); return; }
$ph = !empty($GLOBALS['slRmPhone']);
if ($ph) rt_vehicleSheets(['vehicle' => $d['vehicle'], 'name' => $d['name']], false);
?>
<div class="mxp-grid rt-w">
<div class="mxp-col"><?= rt_vehicleCard($d['vehicle'], false, $ph) ?><?php if (!$ph): ?><section class="rt-card" id="rt-docs" aria-label="Documents"><div class="rt-h"><h2>Documents</h2></div><?= rt_docs($d['vehicle']['docs']) ?></section><?php endif; ?>
<a class="rt-b wide" href="<?= h(sl_route('RiderChat')) ?>?f=dispatch"><?= rt_ic('message') ?><span>Ask for a change</span></a></div>
<div class="mxp-col"><?= rt_stats($d['stats'], $d['ranges']) . rt_routes(null, $d['earlier'], '', '', false) ?></div>
</div>
<?= sl_rmClose() ?>
<?php if (!$ph): ?><script src="<?= h(cdp_asset('dataJs/sl/phone/charts.js')) ?>" defer></script><?php endif; ?>
