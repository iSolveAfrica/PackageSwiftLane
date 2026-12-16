<?php
/**
 * Activity monitor: who is on the platform now, every visit (customers, staff, riders, visitors) with each page,
 * click, tap, form step, idle and away period in words and times, the replay of the real page, live viewing,
 * and click heatmaps on the real page. See helpers/heatmap.php. Data: ajax/sl/hm_admin.php.
 */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate('view_system_logs');
require_once 'helpers/heatmap.php';
$ok = hm_ensure();
sl_render('Monitor', ['id' => 'monitor', 'title' => 'Activity monitor', 'board' => 'Monitor', 'wide' => true,
    'styles' => ['assets/vendor/rrweb/rrweb-player-2.2.2.css'],
    'scripts' => ['assets/vendor/rrweb/rrweb-player-2.2.2.min.js', 'dataJs/sl/hm_monitor.js']],
    ['ok' => $ok, 'tab' => in_array($_GET['tab'] ?? '', ['live', 'sessions', 'heat'], true) ? $_GET['tab'] : 'live', 'sid' => (int) ($_GET['s'] ?? 0),
     'user' => (int) ($_GET['user'] ?? 0), 'retention' => HM_RETENTION_DAYS]);
