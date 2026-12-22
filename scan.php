<?php
// Scan (bottom bar of the staff app): one scanner for find, intake, load, unload and hand out. Phone screen
// views/sl/phone/ScanHub.php; lookups go to ajax/sl/wh_scan_ajax.php, which checks every permission again.
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate();
require_once 'views/sl/data/wh_phone.php';
sl_wpStaffOnly();
sl_wpPhoneOnly(sl_route('LockerSearch'));
sl_render('ScanHub', ['title' => 'Scan', 'board' => ''], [
    'see' => sl_wpSee('air') || sl_wpSee('sea'), 'bays' => sl_wpBays(),
    'intake' => sl_wpMay('package_intake.php'), 'hand' => sl_wpMay('pickup_client.php'), 'receive' => sl_wpOn('warehouse.php') && $user->cdp_hasPermission(SL_WP_RECEIVE),
    'loads' => sl_wpOn('consolidate_list.php') && $user->cdp_hasPermission(['view_consolidate_list', 'view_consolidate', 'view_consolidate_package_list', 'view_consolidate_package']),
    'readyHref' => sl_wpMay('handover_ready.php') ? 'handover_ready.php' : '',
]);
