<?php
/** Activity monitor: the share of visits whose pages are recorded (cdb_sl_settings hm_sample_rate). Administrators only. POST rate=0-100. */
require_once __DIR__ . '/../../loader.php';
require_once __DIR__ . '/../../helpers/ajax_guard.php';
require_once __DIR__ . '/../../helpers/sl_view.php';
require_once __DIR__ . '/../../helpers/rbac.php';
require_once __DIR__ . '/../../helpers/activity_log.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') sl_json(['success' => false, 'message' => 'POST required'], 405);
$user = new User();
if (cdp_roleRankById((int) $user->userlevel) < 3 || !$user->cdp_hasPermission('view_system_logs')) sl_json(['success' => false, 'message' => 'Only an administrator can change this.'], 403);
$rate = filter_var($_POST['rate'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100]]);
if ($rate === false) sl_json(['success' => false, 'message' => 'Pick a share between 0 and 100 percent.'], 422);
$db = new Conexion();
$db->cdp_query("INSERT INTO cdb_sl_settings (setting_key, setting_value, updated_by, updated_at) VALUES ('hm_sample_rate', :v, :u, NOW()) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by), updated_at = VALUES(updated_at)");
$db->bind(':v', (string) $rate); $db->bind(':u', (int) $_SESSION['userid']);
$ok = $db->cdp_execute();
cdp_activityLog(['module' => 'settings', 'action' => 'monitor_sample_rate', 'action_label' => 'Recorded visits set to ' . $rate . '%', 'verb' => 'update', 'outcome' => $ok ? 'ok' : 'fail', 'summary' => 'set the share of recorded visits to ' . $rate . '%', 'entity_type' => 'setting', 'entity_label' => 'hm_sample_rate']);
sl_json(['success' => (bool) $ok, 'message' => $ok ? ($rate ? 'Saved. ' . $rate . '% of new visits will be recorded.' : 'Saved. New visits will not be recorded. Clicks are still kept.') : 'The setting was not saved. Try again.'], $ok ? 200 : 500);
