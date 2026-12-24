<?php
/** Dispatch phone and emergency number of the rider app (Settings > Dispatch and emergency numbers). Kept in cdb_rider_prefs, rider 0. */
require_once __DIR__ . '/../../loader.php';
require_once __DIR__ . '/../../helpers/ajax_guard.php';
require_once __DIR__ . '/../../helpers/sl_auth.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') sl_json(['success' => false, 'message' => 'POST required'], 405);
if (CDP_APP_MODE_DEMO === true) sl_json(['success' => false, 'message' => 'Demo mode: changes are disabled'], 403);
require_permission('view_tools');
require_once __DIR__ . '/../../helpers/rider_money.php';
if (!sl_tableExists('cdb_rider_prefs')) sl_json(['success' => false, 'message' => 'The rider app tables are missing. Run the database updates first.'], 503);
$in = $errors = [];
foreach (['dispatch_phone' => ['/^\+?\d{6,15}$/', 'Enter a full phone number'], 'emergency_number' => ['/^\+?\d{2,15}$/', 'Enter digits, for example 112']] as $k => [$rule, $say]) {
    if (!isset($_POST[$k])) continue;
    $raw = trim((string) $_POST[$k]);
    $v = preg_replace('/[\s().-]/', '', $raw);
    if ($v !== '' && !preg_match($rule, $v)) $errors[$k] = $say;
    $in[$k] = $v;
}
if ($errors) sl_json(['success' => false, 'message' => 'Check the numbers', 'errors' => $errors], 422);
if (!$in) sl_json(['success' => false, 'message' => 'Nothing to save'], 422);
foreach ($in as $k => $v) if (!sl_riderPrefSet(0, $k, $v)) sl_json(['success' => false, 'message' => 'Could not save the numbers'], 500);
if (function_exists('cdp_activityLog')) cdp_activityLog(['module' => 'settings', 'verb' => 'update', 'action' => 'settings.help_numbers', 'action_label' => 'Dispatch and emergency numbers', 'outcome' => 'ok', 'entity_type' => 'setting', 'entity_id' => 0, 'summary' => 'changed the dispatch and emergency numbers']);
sl_json(['success' => true, 'message' => 'Numbers saved']);
