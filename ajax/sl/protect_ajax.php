<?php
/**
 * Protected areas (helpers/protected_area.php): confirm the password to unlock an area, or lock it now.
 * POST area, password → {ok}; POST action=lock, area → {ok}. 5 wrong passwords in 15 minutes pause unlocking for 15 minutes.
 */
require_once __DIR__ . '/../../loader.php';
require_once __DIR__ . '/../../helpers/ajax_guard.php';
require_once __DIR__ . '/../../helpers/protected_area.php';
require_login();
header('Content-Type: application/json');
$out = function (bool $ok, string $m = '', int $code = 200) { http_response_code($code); echo json_encode(['ok' => $ok, 'success' => $ok, 'message' => $m]); exit; };
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') $out(false, 'POST required', 405);
$area = (string) ($_POST['area'] ?? '');
if (!isset(sl_protectedAreas()[$area])) $out(false, 'Unknown area', 400);
if (($_POST['action'] ?? '') === 'lock') {
    unset($_SESSION['sl_prot'][$area]);
    sl_protectedLog($area, 'lock', 'ok', 'locked ' . sl_protectedAreas()[$area][0]);
    $out(true);
}
$tries = array_values(array_filter((array) ($_SESSION['sl_prot_fail'] ?? []), fn($t) => $t > time() - 900));
if (count($tries) >= 5) $out(false, 'Too many wrong passwords. Wait 15 minutes, or sign out and sign in again.', 429);
$pw = (string) ($_POST['password'] ?? '');
$row = sl_row('SELECT password FROM cdb_users WHERE id = :id AND active = 1', [':id' => (int) $_SESSION['userid']]);
if ($pw === '' || !$row || !password_verify($pw, (string) $row->password)) {
    $tries[] = time(); $_SESSION['sl_prot_fail'] = $tries;
    sl_protectedLog($area, 'unlock', 'failure', 'wrong password for ' . sl_protectedAreas()[$area][0]);
    $out(false, 'That is not your password.' . (count($tries) >= 3 ? ' ' . (5 - count($tries)) . ' tries left.' : ''), 403);
}
$_SESSION['sl_prot_fail'] = [];
$_SESSION['sl_prot'][$area] = time();
if (function_exists('session_regenerate_id')) @session_regenerate_id(true);
sl_protectedLog($area, 'unlock', 'ok', 'confirmed the password and opened ' . sl_protectedAreas()[$area][0]);
$out(true);
