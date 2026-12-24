<?php
/**
 * The signed-in person confirms their own password, so a change that decides who can sign in may go on
 * (helpers/security_controls.php sc_requirePassword). Asked for by SL.post (assets/swiftlane/swiftlane.js).
 * POST password -> {success, message}. 5 wrong passwords in 15 minutes pause it for 15 minutes.
 */
require_once __DIR__ . '/../../loader.php';
require_once __DIR__ . '/../../helpers/ajax_guard.php';
require_once __DIR__ . '/../../helpers/sl_view.php';
require_login();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    sl_json(['success' => false, 'message' => 'POST required'], 405);
}
us_refuseWhileViewing();
$why = sc_checkOwnPassword($_POST['password'] ?? '');
sl_json(['success' => $why === '', 'message' => $why], $why === '' ? 200 : 403);
