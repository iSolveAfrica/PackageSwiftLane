<?php
/**
 * File Sharing: pure tests of the share-validity decision (no database).
 * Run: php tests/file_sharing_test.php
 *
 * The in-memory attempt() below mirrors fs_attemptDownload(): decide with fs_shareDecision(), then
 * increment only when the same guard as the SQL UPDATE holds, and always write a log row.
 *
 * Manual acceptance steps (with a database):
 *  1. File Manager → upload a file → Share → Public link, Expires on = tomorrow → copy the link.
 *     Open it in a private window → Download works; Manage Download shows an "ok" row.
 *     In SQL set cdb_fs_share.expires_at to the past (or wait a day) → the link page says
 *     "Link expired" and Manage Download shows a "Denied · expired" row (logged attempt).
 *  2. Share again, download once, then Manage Sharing → Revoke (reason). Reload the already-open link
 *     (page and ?dl=1): it is refused at once with "Link no longer available"; a denied_revoked row is logged.
 *  3. Share with Download limit = 1 → first download works; the second (page or ?dl=1) is refused with
 *     "Download limit reached"; Downloads column stays 1 and a denied_limit row is logged.
 *  4. Customer share: sign in as that customer → Shared files (file_sharing.php?view=mine) → Download;
 *     the share's Downloads count goes up. Another customer opening the link gets "Not shared with this account".
 *  5. Auditor (file_sharing_audit only): sees Manage Sharing / Download / Reports with shortened hashes,
 *     no File Manager, no Edit/Revoke/Delete, and file_sharing.php?get=… returns 403.
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
define('CDP_ROOT', dirname(__DIR__));
require CDP_ROOT . '/helpers/file_sharing.php';

$pass = 0; $fail = 0;
function check(string $name, bool $ok): void
{
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    echo ($ok ? '  ok   ' : '  FAIL ') . $name . "\n";
}
function throws(callable $f): bool
{
    try { $f(); return false; } catch (DomainException $e) { return true; }
}
function share(array $o = []): array
{
    return $o + ['id' => 1, 'hash' => str_repeat('a', 40), 'type' => 'public', 'recipient' => null, 'status' => 'active', 'deleted' => 0,
        'expires_at' => null, 'download_limit' => null, 'downloads' => 0, 'password_hash' => null];
}
/** One download attempt against an in-memory share; returns the outcome and appends to $log. */
function attempt(array &$s, int $now, array &$log, array $ctx = []): string
{
    $out = fs_shareDecision($s, $now, $ctx);
    if ($out === 'ok') {
        $guard = $s['status'] === 'active' && !$s['deleted'] && ($s['download_limit'] === null || $s['downloads'] < $s['download_limit'])
            && ($s['expires_at'] === null || strtotime($s['expires_at']) > $now);
        if ($guard) $s['downloads']++; else $out = 'denied_limit';
    }
    $log[] = ['share' => $s['id'], 'at' => $now, 'outcome' => $out];
    return $out;
}

$now = strtotime('2026-12-02 12:00:00');

echo "Expiring link\n";
$s = share(['expires_at' => date('Y-m-d H:i:s', $now + 3600)]);
$log = [];
check('works before expiry', attempt($s, $now, $log) === 'ok');
check('denied after expiry', attempt($s, $now + 7200, $log) === 'denied_expired');
check('denied attempt is logged', count($log) === 2 && $log[1]['outcome'] === 'denied_expired');
check('denied attempt does not count as a download', $s['downloads'] === 1);
check('expiry exactly now is expired', fs_shareDecision(share(['expires_at' => date('Y-m-d H:i:s', $now)]), $now) === 'denied_expired');
check('stored status expired is expired', fs_shareDecision(share(['status' => 'expired']), $now) === 'denied_expired');

echo "Revocation\n";
$s = share();
$log = [];
check('issued link works', attempt($s, $now, $log) === 'ok');
$s['status'] = 'revoked'; // what fs_revokeShare writes; every request re-reads the row
check('same link denied right after revocation', attempt($s, $now + 1, $log) === 'denied_revoked');
check('revocation denial logged', end($log)['outcome'] === 'denied_revoked');
check('deleted share is revoked', fs_shareDecision(share(['deleted' => 1]), $now) === 'denied_revoked');
check('deleted file is revoked', fs_shareDecision(share(), $now, ['file_ok' => false]) === 'denied_revoked');
check('revoked wins over expired', fs_shareDecision(share(['status' => 'revoked', 'expires_at' => '2020-01-01 00:00:00']), $now) === 'denied_revoked');

echo "Download limit\n";
$s = share(['download_limit' => 1]);
$log = [];
check('limit 1: first download ok', attempt($s, $now, $log) === 'ok');
check('limit 1: second download denied', attempt($s, $now + 5, $log) === 'denied_limit');
check('limit 1: count stays 1', $s['downloads'] === 1);
check('limit 1: both attempts logged', array_column($log, 'outcome') === ['ok', 'denied_limit']);
check('effective status is "used"', fs_effectiveStatus($s, $now) === 'used');
$row = share(['download_limit' => 1]);
$stale = $row; // request B read the row before request A committed
$log = [];
$a = attempt($row, $now, $log);
$bDecidedOk = fs_shareDecision($stale, $now) === 'ok';
$bGuard = $row['downloads'] < $row['download_limit']; // the UPDATE ... WHERE downloads < limit sees A's commit
check('concurrent second request is refused by the guarded UPDATE', $a === 'ok' && $bDecidedOk && !$bGuard);
check('string limit from PDO is honoured', fs_shareDecision(share(['download_limit' => '2', 'downloads' => '2']), $now) === 'denied_limit');

echo "Password\n";
$s = share(['password_hash' => password_hash('secret1', PASSWORD_DEFAULT)]);
check('no password → denied_password', fs_shareDecision($s, $now, ['password_ok' => fs_passwordOk($s, null)]) === 'denied_password');
check('wrong password → denied_password', fs_shareDecision($s, $now, ['password_ok' => fs_passwordOk($s, 'nope')]) === 'denied_password');
check('right password → ok', fs_shareDecision($s, $now, ['password_ok' => fs_passwordOk($s, 'secret1')]) === 'ok');
$tok = fs_unlockToken($s);
check('session unlock token works', fs_passwordOk($s, null, $tok));
$s2 = $s; $s2['password_hash'] = password_hash('other', PASSWORD_DEFAULT);
check('unlock token stops working when the password changes', !fs_passwordOk($s2, null, $tok));
check('expired beats password', fs_shareDecision(share(['password_hash' => 'x', 'expires_at' => '2020-01-01 00:00:00']), $now, ['password_ok' => false]) === 'denied_expired');
check('no password set → always ok', fs_passwordOk(share(), null));

echo "Recipients\n";
$c = share(['type' => 'customer', 'recipient' => '7']);
check('customer share: that customer', fs_recipientOk($c, 7, true));
check('customer share: another customer', !fs_recipientOk($c, 8, true));
check('customer share: staff with same id', !fs_recipientOk($c, 7, false));
check('customer share: signed out', !fs_recipientOk($c, null, false));
check('wrong recipient → denied_access', fs_shareDecision($c, $now, ['recipient_ok' => fs_recipientOk($c, 8, true)]) === 'denied_access');
check('staff share: that staff member', fs_recipientOk(share(['type' => 'staff', 'recipient' => '3']), 3, false));
check('public link: anyone', fs_recipientOk(share(), null, false));
check('e-mail link: anyone holding it', fs_recipientOk(share(['type' => 'email', 'recipient' => 'a@b.co']), null, false));

echo "Inputs and helpers\n";
check('expiry date means end of that day', fs_parseExpiry('2026-12-10', $now) === '2026-12-10 23:59:59');
check('expiry today (end of day) accepted', fs_parseExpiry('2026-12-02', $now) === '2026-12-02 23:59:59');
check('past expiry rejected', throws(fn() => fs_parseExpiry('2026-12-01', $now)));
check('garbage expiry rejected', throws(fn() => fs_parseExpiry('tomorrow', $now)));
check('empty expiry = never', fs_parseExpiry('', $now) === null);
check('empty limit = unlimited', fs_parseLimit('') === null);
check('limit parsed', fs_parseLimit('3') === 3);
check('bad limit rejected', throws(fn() => fs_parseLimit('-1')) && throws(fn() => fs_parseLimit('1.5')));
check('hash is 40 hex chars', fs_isHash(fs_newHash()) && !fs_isHash('abc') && !fs_isHash(str_repeat('g', 40)));
check('hashes differ', fs_newHash() !== fs_newHash());
check('browser: Chrome on Windows', fs_browser('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36') === 'Chrome 120 · Windows');
check('browser: Safari on iOS', fs_browser('Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1') === 'Safari 17 · iOS');
check('browser: Edge', strpos(fs_browser('Mozilla/5.0 (Windows NT 10.0) Chrome/120.0 Safari/537.36 Edg/120.0'), 'Edge 120') === 0);
check('size format', fs_size(512) === '512 B' && fs_size(1536) === '1.5 KB' && fs_size(25 * 1048576) === '25 MB');
check('hidden extensions', fs_isHidden('notes.TMP', fs_extList(' .tmp, bak')) && !fs_isHidden('a.pdf', fs_extList('tmp')));
check('clean name strips path characters', fs_cleanName("../a/b\\c:d.pdf") === '..abcd.pdf');
$p = fs_permMerge([['can_view' => 1, 'can_upload' => 0, 'can_delete' => 0, 'can_download' => 0, 'min_size_kb' => null, 'max_size_mb' => '5'],
    ['can_view' => 0, 'can_upload' => 1, 'can_delete' => 0, 'can_download' => 1, 'min_size_kb' => '10', 'max_size_mb' => '8']]);
check('permission rows merge (most permissive)', $p['view'] && $p['upload'] && $p['download'] && !$p['delete'] && $p['max_mb'] === 8 && $p['min_kb'] === 10);
check('size range: row max under settings cap', fs_sizeRange(25, $p, false) === [10240, 8 * 1048576]);
check('size range: full managers get the settings cap', fs_sizeRange(25, $p, true) === [1, 25 * 1048576]);
check('no rows → no rights', !fs_permMerge([])['any'] && !fs_permMerge([])['view']);
check('day buckets inclusive', fs_days('2026-11-29', '2026-12-02') === ['2026-11-29', '2026-11-30', '2026-12-01', '2026-12-02']);
check('allowed mime: pdf yes, html no', fs_allowedMime('application/pdf') && !fs_allowedMime('text/html') && !fs_allowedMime('image/svg+xml'));

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
