<?php
/** Full journey of one parcel for a customer on a computer (M-CJourney). $d = views/sl/data/parcel_journey.php. */
require_once CDP_ROOT . '/helpers/sl_mx.php';
$j = $d;
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/mx.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-cust-parcels.css')) ?>">
<div class="mxp wide">
<?= sl_mxHead('Full journey', trim($j['trk'] . ($j['what'] !== '' ? ' · ' . $j['what'] : '')), $j['back'], sl_mxIcon('help', 'Get help', $j['supportHref'])) ?>
<?php include CDP_ROOT . '/views/sl/pages/partials/parcel_journey_body.php'; ?>
</div>
