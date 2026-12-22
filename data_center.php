<?php
/**
 * Data Center: control tower over shipments, quotes, AI conversations, delays, conversion and revenue,
 * with the tracking list, world map and live transit card. Data: views/sl/data/data_center.php.
 *   ?days=7|30|90|365   period for the KPIs (compared with the period before)
 *   ?q=                 search the tracking list
 */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate(['main_dashboard_index', 'view_exec_dashboard', 'view_dashboard']);
// Company-wide figures: riders and customers hold a dashboard permission of their own, so the role is checked too.
if (sl_userIs('client') || sl_userIs('driver')) {
    header('Location: error403.php');
    exit;
}
require_once 'views/sl/data/data_center.php';
sl_render('DataCenter', ['id' => 'datacenter', 'title' => 'Data Center', 'board' => 'DataCenter', 'wide' => true], sl_dataCenterData($user, $core));
