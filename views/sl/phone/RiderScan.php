<?php
/** Phone screen of the rider app. The markup lives in views/sl/pages/RiderScan.php, which prints the design's phone frame parts when $roPhone is set. */
require_once CDP_ROOT . '/helpers/sl_mx.php';
$roPhone = true;
$slPhone['cls'] = 'rs-r';
$slPhone['scripts'][] = 'dataJs/sl/phone/rider_scan_check.js';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-rider-flow.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-rider-v2.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-rider-stops.css')) ?>">
<?php include CDP_ROOT . '/views/sl/pages/RiderScan.php';
if (!empty($d['isRider'])):
/* M-RMismatch: the answer of the server after a scan, shown in the place of the viewfinder (dataJs/sl/phone/rider_scan_check.js).
   A label that is not on my list shows only what I scanned: never whose parcel it is or where it should be. */
$bars = '';
foreach (explode(' ', '0:3 6:2 11:5 19:2 24:3 30:6 39:2 44:4 51:2 56:6 65:3 71:2 76:5 84:3 90:2 95:6 104:3 110:2 115:4 122:2 127:6 136:3 142:2 147:3') as $b) { [$x, $w] = explode(':', $b); $bars .= '<rect x="' . $x . '" y="0" width="' . $w . '" height="58"></rect>'; }
?>
<template id="ro-check"><section class="rk-res" data-rc tabindex="-1" aria-live="polite">
<section class="v2-vf" data-rc-vf><div class="fr"><svg viewBox="0 0 150 58" aria-hidden="true"><?= $bars ?></svg></div><p data-rc-p></p></section>
<div class="mx-ban" data-rc-ban hidden><i class="ic ic-sm" aria-hidden="true"></i><span></span></div>
<div class="v2-cols" data-rc-cols hidden><div class="v2-ba"><small>You need</small><b data-rc-need></b><small data-rc-who></small></div><div class="v2-ba bad"><small>You scanned</small><b data-rc-got></b><small>Do not take it</small></div></div>
<div class="mx-btns"><button type="button" class="mx-btn" data-rc-next>Scan the next one</button><a class="mx-btn sec" href="<?= h(sl_route('RiderChat')) ?>" data-rc-tell>Tell the hub</a></div>
</section></template>
<?php endif;
