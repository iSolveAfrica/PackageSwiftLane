<?php
/** Master report: parcels in and out, late parcels and revenue for a week, a month or a year against the one before (phone screen; computers go to the Gerald Master View). ?p=week|month|year */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate();
require_once 'views/sl/data/phone_admin.php';
pa_allow(cdp_mgmtCanView($user));
if (sl_deskPage('masterview') === '') { header('Location: master_view.php'); exit; } // module switched off: that page says so
pa_webTo(['masterview']);
sl_render('MasterReport', ['title' => 'Master report', 'board' => ''], pa_report((is_string($_GET['p'] ?? null) ? $_GET['p'] : 'week')));
