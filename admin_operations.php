<?php
/** Shipments: the managers' hub for every parcel on the move, in air, sea, warehouse and delivery (phone screen; computers go to the Control Panels). */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate();
require_once 'views/sl/data/phone_admin.php';
pa_allow(pa_isManager());
pa_webTo(['panels', 'execdash']);
require_once 'views/sl/data/overview.php';
require_once 'views/sl/data/phone_charts.php';
sl_render('AdminOperations', ['title' => 'Shipments', 'board' => ''], pa_operations() + [
    'ov' => sl_overviewData($user, $core, $userData), 'ph' => sl_phoneHomeData($user), 'charts' => sl_phoneCharts($user, ['ship', 'delivered', 'prealerts', 'stages'])]);
