<?php
/**
 * Public share endpoint (no login for public / e-mail links): ?h=<hash> shows a small download page
 * (with a password form when the link has one); ?h=<hash>&dl=1 downloads. Customer and staff shares
 * need the recipient to be signed in. Every request re-reads the share, so revocation is immediate.
 * Logic: helpers/file_sharing.php (fs_shareDecision, fs_attemptDownload). View: FileSharing.php (public).
 */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/file_sharing.php';

header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store, private');

$hash = strtolower((string) ($_GET['h'] ?? ''));
$s = fs_isHash($hash) ? fs_shareByHash($hash) : null;
$d = ['view' => 'public', 'state' => 'missing', 'hash' => $hash, 'error' => ''];

$render = function (array $d, int $code = 200) {
    http_response_code($code);
    sl_render('FileSharing', ['title' => 'Shared file', 'board' => 'FileSharing', 'plain' => true, 'webOnly' => true], $d);
    exit;
};
if (!$s) $render($d, 404);

$loggedIn = $user->cdp_loginCheck();
$uid = $loggedIn ? (int) ($_SESSION['userid'] ?? 0) : 0;
$isClient = $uid && sl_userIs('client');
$needsLogin = in_array($s['type'], ['customer', 'staff'], true) && !$uid;
$recipientOk = fs_recipientOk($s, $uid ?: null, $isClient);
// A customer whose File Sharing permission row forbids downloads is treated as not the recipient.
if ($recipientOk && $isClient && $s['type'] === 'customer' && !fs_can('download')) $recipientOk = false;
$unlock = $_SESSION['fs_unlock'][$hash] ?? null;

// ---- password form ---------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !$needsLogin) {
    $ver = (int) $s['file_deleted'] ? null : fs_shareVersion($s);
    if (!cdp_csrf_validate_request()) {
        $d['error'] = 'Your session expired. Reload the page and try again.';
    } elseif (fs_passwordLocked((int) $s['id'])) {
        $d['error'] = 'Too many wrong passwords. Try again in 15 minutes.';
    } else {
        $given = (string) ($_POST['password'] ?? '');
        $outcome = fs_shareDecision($s, time(), ['file_ok' => (bool) $ver, 'recipient_ok' => $recipientOk, 'password_ok' => fs_passwordOk($s, $given)]);
        if ($outcome === 'ok') {
            $_SESSION['fs_unlock'][$hash] = fs_unlockToken($s);
            header('Location: share.php?h=' . $hash);
            exit;
        }
        fs_logAttempt((int) $s['id'], $ver ? (int) $ver['id'] : null, $outcome);
        if ($outcome !== 'denied_password') $render(['state' => $outcome, 'share' => fs_publicShare($s, $ver)] + $d, 403);
        $d['error'] = 'That password is not right.';
    }
}

// ---- download ---------------------------------------------------------------
if (!empty($_GET['dl']) && !$needsLogin) {
    [$outcome, $v] = fs_attemptDownload((int) $s['id'], ['recipient_ok' => $recipientOk, 'password_ok' => fs_passwordOk($s, null, $unlock)]);
    if ($outcome === 'ok' && $v) {
        $name = $s['file_name'];
        if ($s['version_id']) {
            $e = fs_ext($name);
            $name = preg_replace('/(\.[^.]*)?$/', ' (v' . (int) $v['version_no'] . ')' . ($e !== '' ? '.' . $e : ''), $name, 1);
        }
        fs_stream($v, $name);
    }
    if ($outcome === 'denied_password') { header('Location: share.php?h=' . $hash); exit; }
    $s = fs_shareByHash($hash);
    $d['state'] = $outcome;
    $render($d + ['share' => fs_publicShare($s)], 403);
}

// ---- page ---------------------------------------------------------------------
$ver = (int) $s['file_deleted'] ? null : fs_shareVersion($s);
$d['share'] = fs_publicShare($s, $ver);
if ($needsLogin) {
    $d['state'] = 'login';
    $d['login'] = 'login.php?next=' . urlencode('share.php?h=' . $hash);
    $render($d);
}
$outcome = fs_shareDecision($s, time(), ['file_ok' => (bool) $ver, 'recipient_ok' => $recipientOk]);
if ($outcome !== 'ok') {
    fs_logAttempt((int) $s['id'], $ver ? (int) $ver['id'] : null, $outcome);
    $d['state'] = $outcome;
    $render($d, 403);
}
$d['state'] = fs_passwordOk($s, null, $unlock) ? 'ready' : 'password';
$render($d);

/** Only what the public page may show about a share. */
function fs_publicShare(?array $s, ?array $v = null): array
{
    if (!$s) return [];
    global $core;
    return ['name' => $s['file_name'], 'size' => $v ? (int) $v['size'] : null, 'version' => $s['version_id'] && $v ? (int) $v['version_no'] : null,
        'expires_at' => $s['expires_at'], 'left' => $s['download_limit'] !== null ? max(0, (int) $s['download_limit'] - (int) $s['downloads']) : null,
        'sharer' => trim((string) fs_q("SELECT fname FROM cdb_users WHERE id=?", [(int) $s['created_by']])->fetchColumn()), 'site' => (string) ($core->site_name ?? 'Swift Lane')];
}
