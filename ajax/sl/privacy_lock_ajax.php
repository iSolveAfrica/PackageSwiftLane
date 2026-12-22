<?php
/**
 * Privacy lock (dataJs/sl/phone/privacy_lock.js): the signed-in person proves it is still them before the cover over
 * the app goes away. Nothing is opened, changed or switched here: the session stays the same one.
 *   op=password     password = the account password
 *   op=pk_options   a challenge for one of the person's own passkeys (fingerprint, face or screen lock)
 *   op=pk_verify    data = the passkey answer (helpers/webauthn.php)
 * While an administrator is viewing another account, it is the administrator's own password that counts.
 */
require_once __DIR__ . '/../../loader.php';
require_once __DIR__ . '/../../helpers/ajax_guard.php';
require_once __DIR__ . '/../../helpers/sl_view.php';
require_once __DIR__ . '/../../helpers/activity_log.php';
require_once __DIR__ . '/../../helpers/user_sessions.php';
require_once __DIR__ . '/../../helpers/webauthn.php';
require_login();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') sl_json(['success' => false, 'message' => 'POST required'], 405);
if (!cdp_csrf_validate_request()) sl_json(['success' => false, 'message' => 'This page is out of date. Reload it and try again.'], 403);
$uid = us_owner((int) ($_SESSION['userid'] ?? 0));
if ($uid <= 0) sl_json(['success' => false, 'message' => 'Sign in again'], 401);

$tries = array_values(array_filter((array) ($_SESSION['sl_lock_fail'] ?? []), fn($t) => $t > time() - 900));
$fail = function (string $why, string $message) use (&$tries, $uid) {
    $tries[] = time();
    $_SESSION['sl_lock_fail'] = $tries;
    cdp_activityLog(['module' => 'auth', 'action' => 'privacy_lock.fail', 'label' => 'Privacy lock not opened', 'verb' => 'update', 'outcome' => 'failure', 'summary' => 'Privacy lock: ' . $why, 'entity_type' => 'user', 'entity_id' => $uid]);
    $left = 5 - count($tries);
    sl_json(['success' => false, 'message' => $message . ($left > 0 && $left <= 2 ? ' ' . $left . ($left === 1 ? ' try' : ' tries') . ' left.' : '')], 403);
};
if (count($tries) >= 5) sl_json(['success' => false, 'message' => 'Too many wrong tries. Wait 15 minutes, or sign out and sign in again.'], 429);

$rpOk = cdp_passkeysEnabled();
switch ((is_string($_POST['op'] ?? null) ? $_POST['op'] : '')) {
    case 'password':
        $pw = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if ($pw === '') sl_json(['success' => false, 'message' => 'Enter your password'], 422);
        $row = sl_row('SELECT password FROM cdb_users WHERE id = :id AND active = 1', [':id' => $uid]);
        if (!$row || !password_verify($pw, (string) $row->password)) $fail('wrong password', 'That is not your password.');
        $_SESSION['sl_lock_fail'] = [];
        sl_json(['success' => true]);
    case 'pk_options':
        if (!$rpOk) sl_json(['success' => false, 'message' => 'Fingerprint sign-in is turned off.'], 403);
        cdp_waEnsureTable();
        $keys = sl_rows('SELECT credential_id FROM cdb_passkeys WHERE user_id = :u', [':u' => $uid]);
        if (!$keys) sl_json(['success' => false, 'none' => true, 'message' => 'Fingerprint is not set up on your account.'], 404);
        sl_json(['success' => true, 'publicKey' => ['challenge' => cdp_waNewChallenge('unlock'), 'rpId' => cdp_waRpId(), 'timeout' => 60000, 'userVerification' => 'required',
            'allowCredentials' => array_map(fn($k) => ['type' => 'public-key', 'id' => (string) $k->credential_id], $keys)]]);
    case 'pk_verify':
        if (!$rpOk) sl_json(['success' => false, 'message' => 'Fingerprint sign-in is turned off.'], 403);
        $in = json_decode((is_string($_POST['data'] ?? null) ? $_POST['data'] : ''), true);
        $in = is_array($in) ? $in : [];
        $challenge = cdp_waTakeChallenge('unlock');
        $row = sl_row('SELECT * FROM cdb_passkeys WHERE credential_id = :c AND user_id = :u', [':c' => (string) ($in['id'] ?? ''), ':u' => $uid]);
        if (!$row) $fail('passkey of another account', 'That fingerprint belongs to another account.');
        try {
            $count = cdp_waVerifyAssertion($in, $challenge, $row);
        } catch (Throwable $e) {
            $fail('passkey: ' . $e->getMessage(), 'The fingerprint check did not work. Use your password.');
        }
        $db = new Conexion;
        $db->cdp_query('UPDATE cdb_passkeys SET sign_count = :n, last_used_at = NOW() WHERE id = :id');
        $db->bind(':n', $count); $db->bind(':id', (int) $row->id); $db->cdp_execute();
        $_SESSION['sl_lock_fail'] = [];
        sl_json(['success' => true]);
}
sl_json(['success' => false, 'message' => 'Unknown action'], 400);
