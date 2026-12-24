<?php
// Package detail (PackageDetail artboard). Legacy view (retired): views/customer_packages/customer_packages_view.php.
require_once 'loader.php';
$user = new User(); $core = new Core();
require_once 'helpers/sl_view.php';
sl_gate(['view_package_details', 'view_package_list']);
require_once 'views/sl/data/packages.php';
$d = sl_packageDetailData($user, $core, (int) ($_GET['id'] ?? 0));
if (!$d) {
    require_once 'helpers/error_page.php';
    cdp_errorPage(404, 'This package is not here', 'It may have been deleted, or it belongs to another branch. Pick it from the list.', ['Go to the list' => sl_route('SeaPackages')]);
    exit;
}
if (sl_userIs('client') && !empty($_GET['journey'])) {
    // M-CJourney "Full journey" for a sea package (and its container).
    require_once 'views/sl/data/parcel_journey.php';
    sl_render('ParcelJourney', ['id' => 'sea', 'title' => 'Full journey · ' . $d['trk'], 'board' => 'ShipmentTracking'], sl_parcelJourneySea($user, $core, $d));
    exit;
}
sl_render('PackageDetail', ['id' => 'sea', 'title' => 'Package ' . $d['trk'], 'board' => 'PackageDetail', 'styles' => ['assets/swiftlane/pages/ops.css']], $d);
