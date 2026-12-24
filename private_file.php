<?php
/**
 * Customers' files behind a sign-in: photos, invoices, ID cards, signatures and proofs.
 * Pages keep their old addresses (order_files/x.jpg); the root .htaccess sends them here
 * as ?f=order_files/x.jpg. Who may open what: helpers/private_files.php.
 */
require_once 'loader.php';
require_once 'helpers/private_files.php';
$user = new User();
$f = pf_path(is_string($_GET['f'] ?? null) ? $_GET['f'] : '');
$signedIn = $user->cdp_loginCheck();
if (!$signedIn) {
    // An app that got the address from the API sends its API key.
    require_once 'api/v1/ApiAuth.php';
    $token = ApiAuth::extractBearerToken();
    $row = $token !== '' ? (new ApiAuth())->validateToken($token) : null;
    if ($row) {
        ApiAuth::memorySession(['userid' => (int) $row->id, 'username' => $row->username, 'userlevel' => $row->userlevel, 'name_off' => $row->name_off ?? '']);
        $user->uid = (int) $row->id;
        $user->userlevel = (int) $row->userlevel;
        $signedIn = true;
    }
}
header('X-Robots-Tag: noindex');
header('Cache-Control: no-store');
if (!$signedIn) {
    $page = ($_SERVER['HTTP_SEC_FETCH_DEST'] ?? '') === 'document' || strpos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'text/html') === 0;
    if ($page && $f !== '') {
        $base = rtrim(str_replace('\\', '/', dirname((string) $_SERVER['SCRIPT_NAME'])), '/');
        header('Location: ' . $base . '/login.php?next=' . rawurlencode('private_file.php?f=' . $f));
        exit;
    }
    http_response_code(401);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Sign in to open this file.');
}
$abs = $f !== '' ? realpath(CDP_ROOT . '/' . $f) : false;
// The same answer for "not there" and "not yours", so names cannot be tried out.
if (!$abs || strpos($abs, realpath(CDP_ROOT) . DIRECTORY_SEPARATOR) !== 0 || !is_file($abs) || !pf_allowed($f, $user)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit('This file is not here, or you may not open it.');
}
pf_send($abs);
