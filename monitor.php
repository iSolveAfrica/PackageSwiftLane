<?php
/**
 * Activity monitor: who is on the platform now, every visit (customers, staff, riders, visitors) with each page,
 * click, tap, form step, idle and away period in words and times, the replay of the real page, live viewing,
 * and click heatmaps on the real page. See helpers/heatmap.php. Data: ajax/sl/hm_admin.php.
 *   ?user=<id>            one person: their visits and heatmaps over a period (up to 180 days)
 *   ?user=<id>&embed=1    the same without the app frame, shown inside a customer or staff profile
 */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate('view_system_logs');
require_once 'helpers/heatmap.php';
$ok = hm_ensure();
$person = max(0, (int) ($_GET['user'] ?? 0));
$embed = $person > 0 && !empty($_GET['embed']);
$name = '';
if ($person) {
    $u = sl_row('SELECT fname, lname, username FROM cdb_users WHERE id = :id', [':id' => $person]);
    $name = $u ? (trim($u->fname . ' ' . $u->lname) ?: (string) $u->username) : 'User #' . $person;
}
if ($embed) header('X-Frame-Options: SAMEORIGIN');
sl_render('Monitor', ['id' => 'monitor', 'title' => $person ? 'Activity · ' . $name : 'Activity monitor', 'board' => 'Monitor', 'wide' => true, 'plain' => $embed,
    'styles' => ['assets/vendor/rrweb/rrweb-player-2.2.2.css'],
    'scripts' => ['assets/vendor/rrweb/rrweb-player-2.2.2.min.js', 'dataJs/sl/hm_monitor.js']],
    ['ok' => $ok, 'tab' => in_array($_GET['tab'] ?? '', ['live', 'sessions', 'heat', 'overview'], true) ? $_GET['tab'] : ($person ? 'overview' : 'live'), 'sid' => (int) ($_GET['s'] ?? 0),
     'user' => $person, 'name' => $name, 'embed' => $embed, 'retention' => HM_RETENTION_DAYS,
     'path' => mb_substr((string) ($_GET['path'] ?? ''), 0, 190), 'days' => (int) ($_GET['days'] ?? 30)]);
