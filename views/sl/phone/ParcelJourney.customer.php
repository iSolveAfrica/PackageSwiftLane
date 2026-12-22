<?php
/**
 * M-CJourney "Full journey" (courier_view.php?journey=1 / customer_packages_view.php?journey=1 for a customer,
 * view ParcelJourney). $d = views/sl/data/parcel_journey.php. Body: views/sl/pages/partials/parcel_journey_body.php.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
$slPhone['nav'] = 'customer';
$slPhone['tab'] = 'Track';
$j = $d;
if (strcasecmp((string) $j['st'], 'Available') === 0) $j['st'] = 'Ready for pickup'; // the customer's word for the status
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-cust-parcels.css')) ?>">
<?php require_once __DIR__ . '/_ca_more.php'; ?>
<?= sl_caCss() ?>
<?= sl_phoneTop('Full journey', trim($j['trk'] . ($j['what'] !== '' ? ' · ' . mb_strimwidth($j['what'], 0, 28, '…') : '')), ['back' => $j['back']], sl_phoneIcon('help', 'Get help', $j['supportHref'])) ?>
<main class="mx-body">
<?php include CDP_ROOT . '/views/sl/pages/partials/parcel_journey_body.php'; ?>
</main>
