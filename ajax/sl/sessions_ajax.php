<?php
/**
 * Signed-in devices (sessions.php, helpers/user_sessions.php): a person ends other sessions of their own account.
 *   op=end         id = one of the person's own sessions, not the one in use
 *   op=end_others  every session of the person except the one in use
 */
require_once __DIR__ . '/../../loader.php';
require_once __DIR__ . '/../../helpers/ajax_guard.php';
require_once __DIR__ . '/../../helpers/sl_view.php';
require_once __DIR__ . '/../../helpers/activity_log.php';
require_once __DIR__ . '/../../helpers/user_sessions.php';
require_login();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    sl_json(['success' => false, 'message' => 'POST required'], 405);
}
if (!cdp_csrf_validate_request()) {
    sl_json(['success' => false, 'message' => 'This page is out of date. Reload it and try again.'], 403);
}
if (CDP_APP_MODE_DEMO === true) {
    sl_json(['success' => false, 'message' => 'Demo mode: changes are disabled'], 403);
}
if (us_viewingAs()) {
    sl_json(['success' => false, 'message' => 'You are viewing this account. Only its owner can sign devices out here.'], 403);
}
$uid = (int) ($_SESSION['userid'] ?? 0);
if ($uid <= 0) {
    sl_json(['success' => false, 'message' => 'Sign in again'], 401);
}
$log = function (string $summary) use ($uid) {
    cdp_activityLog(['module' => 'auth', 'action' => 'session.end', 'label' => 'Signed out another device', 'verb' => 'update', 'outcome' => 'success', 'summary' => $summary, 'entity_type' => 'user', 'entity_id' => $uid, 'entity_label' => (string) ($_SESSION['name'] ?? $_SESSION['username'] ?? '')]);
};
switch ((is_string($_POST['op'] ?? null) ? $_POST['op'] : '')) {
    case 'end':
        if (!us_endOne($uid, (int) ($_POST['id'] ?? 0))) {
            sl_json(['success' => false, 'message' => 'That device is not signed in to your account any more'], 404);
        }
        $log('Signed out one other device');
        sl_json(['success' => true, 'message' => 'That device is signed out', 'ended' => 1]);
    case 'end_others':
        $n = us_endOthers($uid);
        if ($n < 0) {
            sl_json(['success' => false, 'message' => 'Could not sign the other devices out. Try again.'], 500);
        }
        $log('Signed out every other device (' . $n . ')');
        sl_json(['success' => true, 'message' => 'Only this phone is signed in', 'ended' => $n]);
}
sl_json(['success' => false, 'message' => 'Unknown action'], 400);
