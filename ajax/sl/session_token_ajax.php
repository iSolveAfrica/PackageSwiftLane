<?php
/**
 * The form token of the session in use (GET). A page that stayed open while the person signed in
 * again in another tab asks for it, so what was typed can still be saved (SL.post in
 * assets/swiftlane/swiftlane.js). Read by our own pages only: other sites cannot read the answer.
 */
require_once __DIR__ . '/../../loader.php';
require_once __DIR__ . '/../../helpers/ajax_guard.php';
require_once __DIR__ . '/../../helpers/sl_view.php';
require_login();
header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || !in_array($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin', ['same-origin', 'none'], true)) {
    sl_json(['success' => false, 'message' => 'Load the page again.'], 403);
}
sl_json(['success' => true, 'token' => cdp_csrf_token(), 'user' => (int) $_SESSION['userid']]);
