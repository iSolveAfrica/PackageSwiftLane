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
require_once 'helpers/sl_device.php';
$visit = max(0, (int) ($_GET['replay'] ?? $_GET['s'] ?? 0));
if (sl_isPhone() && !$embed) { // phone screens: who is here now and past visits, or one visit with its replay
    $who = array_column(sl_rows('SELECT DISTINCT r.role_name FROM cdb_user_roles r INNER JOIN cdb_user_role_permissions p ON p.role_id = r.role_id AND p.permitted = 1 INNER JOIN cdb_user_module_actions a ON a.id = p.module_action_id WHERE a.action_name = :a ORDER BY r.role_id DESC', [':a' => 'view_system_logs']), 'role_name');
    sl_render($visit ? 'Replay' : 'Monitor', ['title' => $visit ? 'Visit replay' : 'Activity monitor', 'board' => 'Monitor'],
        ['ok' => $ok, 'sid' => $visit, 'user' => $person, 'name' => $name, 'retention' => HM_RETENTION_DAYS, 'who' => $who, 'past' => ($_GET['tab'] ?? '') === 'sessions' || $person > 0]);
    exit;
}
if ($embed) header('X-Frame-Options: SAMEORIGIN');
sl_render('Monitor', ['id' => 'monitor', 'title' => $person ? 'Activity · ' . $name : 'Activity monitor', 'board' => 'Monitor', 'wide' => true, 'plain' => $embed,
    'styles' => ['assets/vendor/rrweb/rrweb-player-2.2.2.css'],
    'scripts' => ['assets/vendor/rrweb/rrweb-player-2.2.2.min.js', 'dataJs/sl/hm_monitor.js']],
    ['ok' => $ok, 'tab' => in_array($_GET['tab'] ?? '', ['live', 'sessions', 'heat', 'overview'], true) ? $_GET['tab'] : ($person ? 'overview' : 'live'), 'sid' => $visit,
     'user' => $person, 'name' => $name, 'embed' => $embed, 'retention' => HM_RETENTION_DAYS,
     'rate' => hm_settings()['rate'], 'canSet' => cdp_roleRankById((int) $user->userlevel) >= 3,
     'path' => mb_substr((string) ($_GET['path'] ?? ''), 0, 190), 'days' => (int) ($_GET['days'] ?? 30)]);
