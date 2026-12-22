<?php
// Print jobs: labels and receipts opened for printing (activity log), and new parcels that have no label yet.
// Phone screen views/sl/phone/PrintJobs.php.
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate(['print_label', 'print_package']);
require_once 'views/sl/data/wh_phone.php';
sl_wpStaffOnly();
sl_wpPhoneOnly($user->cdp_hasPermission('print_label') ? sl_route('LabelStudio') : sl_route('Main'));
sl_render('PrintJobs', ['title' => 'Print jobs', 'board' => ''], sl_wpPrintJobs($user));
