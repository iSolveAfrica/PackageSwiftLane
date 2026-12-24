<?php
/**
 * File Sharing: a company file manager (folders, files, immutable versions) with share links
 * (public / email / customer / staff), passwords, expiry, download limits, revocation and a
 * download log. Controllers: file_sharing.php (staff + client "Shared with me"), share.php (public).
 *
 * Rules: a share is valid only when it is active, not expired, under its download limit, meant
 * for the person asking (customer / staff shares) and the password (if any) is right. Every
 * request re-reads the share row (no caching), so revocation takes effect at once. A download
 * increments the counter with a guarded UPDATE inside the same transaction as its log row.
 *
 * The first section is pure (no DB, no session) and is covered by tests/file_sharing_test.php.
 */

// ===========================================================================
// Pure functions
// ===========================================================================

const FS_TYPES = ['public' => 'Public link', 'email' => 'Email', 'customer' => 'Customer', 'staff' => 'Staff'];
const FS_OUTCOMES = ['ok' => 'Downloaded', 'denied_expired' => 'Denied · expired', 'denied_revoked' => 'Denied · revoked',
    'denied_limit' => 'Denied · limit reached', 'denied_password' => 'Denied · wrong password', 'denied_access' => 'Denied · not the recipient'];

function fs_isHash($h): bool
{
    return is_string($h) && preg_match('/^[a-f0-9]{40}$/', $h) === 1;
}

function fs_newHash(): string
{
    return bin2hex(random_bytes(20));
}

/** Status as people see it: active | revoked | expired | used (download limit reached). */
function fs_effectiveStatus(array $s, int $now): string
{
    if (($s['status'] ?? '') === 'revoked' || !empty($s['deleted'])) return 'revoked';
    if (($s['status'] ?? '') === 'expired') return 'expired';
    if (!empty($s['expires_at']) && strtotime((string) $s['expires_at']) <= $now) return 'expired';
    if (isset($s['download_limit']) && $s['download_limit'] !== null && $s['download_limit'] !== ''
        && (int) $s['downloads'] >= (int) $s['download_limit']) return 'used';
    return 'active';
}

/**
 * The share-validity decision. $ctx: file_ok (the file/version still exists), recipient_ok
 * (customer/staff share opened by its recipient), password_ok. Returns 'ok' or a denied_* outcome.
 */
function fs_shareDecision(array $s, int $now, array $ctx = []): string
{
    $ctx += ['file_ok' => true, 'recipient_ok' => true, 'password_ok' => true];
    $st = fs_effectiveStatus($s, $now);
    if ($st === 'revoked' || !$ctx['file_ok']) return 'denied_revoked';
    if ($st === 'expired') return 'denied_expired';
    if ($st === 'used') return 'denied_limit';
    if (!$ctx['recipient_ok']) return 'denied_access';
    if (!$ctx['password_ok']) return 'denied_password';
    return 'ok';
}

/** Is the person asking the share's recipient? Public and email links work for whoever holds them. */
function fs_recipientOk(array $s, ?int $uid, bool $isClient): bool
{
    $t = (string) ($s['type'] ?? 'public');
    if ($t === 'public' || $t === 'email') return true;
    if (!$uid) return false;
    if ($t === 'customer' && !$isClient) return false;
    if ($t === 'staff' && $isClient) return false;
    return (int) ($s['recipient'] ?? 0) === $uid;
}

/** Proof kept in the session after the right password: changes when the password changes. */
function fs_unlockToken(array $s): string
{
    return hash('sha256', (string) ($s['hash'] ?? '') . '|' . (string) ($s['password_hash'] ?? ''));
}

function fs_passwordOk(array $s, ?string $given, ?string $unlock = null): bool
{
    $ph = (string) ($s['password_hash'] ?? '');
    if ($ph === '') return true;
    if ($unlock !== null && $unlock !== '' && hash_equals(fs_unlockToken($s), $unlock)) return true;
    return $given !== null && $given !== '' && password_verify($given, $ph);
}

/** Expiry from a date (end of that day) or date-time input; null = never. Throws if not in the future. */
function fs_parseExpiry(?string $in, int $now): ?string
{
    $in = trim((string) $in);
    if ($in === '') return null;
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $in)) $ts = strtotime($in . ' 23:59:59');
    elseif (preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}(:\d{2})?$/', $in)) $ts = strtotime(str_replace('T', ' ', $in));
    else throw new DomainException('Enter the expiry as a date.');
    if (!$ts || $ts <= $now) throw new DomainException('The expiry must be in the future.');
    return date('Y-m-d H:i:s', $ts);
}

function fs_parseLimit($in): ?int
{
    $in = trim((string) $in);
    if ($in === '' || $in === '0') return null;
    if (!ctype_digit($in) || (int) $in > 1000000) throw new DomainException('The download limit must be a whole number.');
    return (int) $in;
}

/** "Chrome 120 · Windows" from a user agent. */
function fs_browser(string $ua): string
{
    if ($ua === '') return 'Unknown';
    $b = 'Other';
    foreach (['Edg/' => 'Edge', 'OPR/' => 'Opera', 'SamsungBrowser/' => 'Samsung Internet', 'Firefox/' => 'Firefox', 'CriOS/' => 'Chrome', 'Chrome/' => 'Chrome', 'Version/' => 'Safari', 'curl/' => 'curl', 'Wget/' => 'Wget'] as $k => $n) {
        if (preg_match('~' . preg_quote($k, '~') . '(\d+)~', $ua, $m)) {
            if ($k === 'Version/' && stripos($ua, 'Safari') === false) continue;
            $b = $n . ' ' . $m[1];
            break;
        }
    }
    $os = '';
    foreach (['Windows' => 'Windows', 'Android' => 'Android', 'iPhone' => 'iOS', 'iPad' => 'iPadOS', 'Mac OS X' => 'macOS', 'Linux' => 'Linux'] as $k => $n) {
        if (stripos($ua, $k) !== false) { $os = $n; break; }
    }
    return $os !== '' ? $b . ' · ' . $os : $b;
}

function fs_size($bytes): string
{
    $b = (float) $bytes;
    foreach (['B', 'KB', 'MB', 'GB'] as $i => $u) {
        if ($b < 1024 || $u === 'GB') return ($i ? number_format($b, $b < 10 ? 1 : 0) : (int) $b) . ' ' . $u;
        $b /= 1024;
    }
    return '';
}

function fs_cleanName(string $n): string
{
    $n = trim(preg_replace('/[\x00-\x1F\x7F\/\\\\:*?"<>|]/u', '', $n));
    return mb_substr($n, 0, 180);
}

function fs_ext(string $name): string
{
    $p = strrpos($name, '.');
    return $p === false ? '' : strtolower(substr($name, $p + 1));
}

/** "exe, .bat ,tmp" → ['exe','bat','tmp'] */
function fs_extList(string $csv): array
{
    return array_values(array_unique(array_filter(array_map(fn($e) => strtolower(trim(ltrim(trim($e), '.'))), explode(',', $csv)))));
}

function fs_isHidden(string $name, array $hiddenExt): bool
{
    $e = fs_ext($name);
    return $e !== '' && in_array($e, $hiddenExt, true);
}

/** Merge permission rows (most permissive wins). */
function fs_permMerge(array $rows): array
{
    $o = ['any' => (bool) $rows, 'view' => false, 'upload' => false, 'delete' => false, 'download' => false, 'min_kb' => null, 'max_mb' => null];
    foreach ($rows as $r) {
        foreach (['view', 'upload', 'delete', 'download'] as $k) $o[$k] = $o[$k] || !empty($r['can_' . $k]);
        if (($r['min_size_kb'] ?? null) !== null && $r['min_size_kb'] !== '') $o['min_kb'] = $o['min_kb'] === null ? (int) $r['min_size_kb'] : min($o['min_kb'], (int) $r['min_size_kb']);
        if (($r['max_size_mb'] ?? null) !== null && $r['max_size_mb'] !== '') $o['max_mb'] = max((int) $o['max_mb'], (int) $r['max_size_mb']);
    }
    return $o;
}

/** Allowed byte range for one upload: settings cap, narrowed by the person's permission rows. */
function fs_sizeRange(int $globalMb, array $perm, bool $full): array
{
    $max = $globalMb * 1048576;
    if (!$full && !empty($perm['max_mb'])) $max = min($max, (int) $perm['max_mb'] * 1048576);
    $min = !$full && !empty($perm['min_kb']) ? (int) $perm['min_kb'] * 1024 : 1;
    return [$min, $max];
}

function fs_allowedMime(string $mime): bool
{
    static $ok = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/heic', 'image/tiff', 'image/bmp',
        'text/plain', 'text/csv', 'application/csv', 'application/json', 'application/xml', 'text/xml',
        'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-powerpoint', 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'application/vnd.oasis.opendocument.text', 'application/vnd.oasis.opendocument.spreadsheet', 'application/vnd.oasis.opendocument.presentation',
        'application/rtf', 'text/rtf', 'application/zip', 'application/x-zip-compressed', 'application/x-7z-compressed', 'application/x-rar',
        'application/vnd.rar', 'application/gzip', 'application/x-tar', 'audio/mpeg', 'audio/mp4', 'video/mp4', 'video/quicktime',
        'application/octet-stream'];
    return in_array($mime, $ok, true);
}

/** Days between two Y-m-d dates inclusive, as Y-m-d keys (capped). */
function fs_days(string $from, string $to, int $cap = 366): array
{
    $out = [];
    for ($t = strtotime($from); $t <= strtotime($to) && count($out) < $cap; $t = strtotime('+1 day', $t)) $out[] = date('Y-m-d', $t);
    return $out;
}

// ===========================================================================
// Database, settings, permissions
// ===========================================================================

function fs_db(): PDO
{
    static $db = null;
    if ($db) return $db;
    $db = (new Conexion())->dbh;
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    try {
        $db->query('SELECT 1 FROM cdb_fs_audit LIMIT 1');
    } catch (Throwable $e) {
        $db->exec(file_get_contents(CDP_ROOT . '/migrations/2026_12_02_file_sharing.sql'));
    }
    return $db;
}

function fs_q(string $sql, array $a = []): PDOStatement
{
    $q = fs_db()->prepare($sql);
    $q->execute($a);
    return $q;
}

function fs_one(string $sql, array $a = []): ?array
{
    $r = fs_q($sql, $a)->fetch(PDO::FETCH_ASSOC);
    return $r ?: null;
}

function fs_settings(bool $fresh = false): array
{
    static $s = null;
    if ($s !== null && !$fresh) return $s;
    $s = ['max_upload_mb' => '25', 'storage_months' => '12', 'public_admin' => '', 'hidden_ext' => ''];
    foreach (fs_q('SELECT k, v FROM cdb_fs_settings')->fetchAll(PDO::FETCH_KEY_PAIR) as $k => $v) $s[$k] = (string) $v;
    return $s;
}

function fs_saveSettings(array $in, int $uid): void
{
    $mb = (int) ($in['max_upload_mb'] ?? 25);
    $months = (int) ($in['storage_months'] ?? 12);
    if ($mb < 1 || $mb > 2048) throw new DomainException('Max size per upload must be between 1 and 2048 MB.');
    if ($months < 1 || $months > 120) throw new DomainException('Storage months must be between 1 and 120.');
    $admin = (int) ($in['public_admin'] ?? 0);
    if ($admin && !in_array($admin, array_map('intval', array_column(fs_staff(), 'id')), true)) throw new DomainException('Choose a staff member as public folder administrator.');
    $vals = ['max_upload_mb' => (string) $mb, 'storage_months' => (string) $months, 'public_admin' => $admin ? (string) $admin : '',
        'hidden_ext' => implode(', ', fs_extList(mb_substr((string) ($in['hidden_ext'] ?? ''), 0, 500)))];
    foreach ($vals as $k => $v) fs_q('INSERT INTO cdb_fs_settings(k,v,updated_by,updated_at) VALUES(?,?,?,NOW()) ON DUPLICATE KEY UPDATE v=VALUES(v), updated_by=VALUES(updated_by), updated_at=NOW()', [$k, $v, $uid]);
    if ($admin) fs_q('UPDATE cdb_fs_folder SET owner_id=? WHERE is_public=1', [$admin]);
    fs_settings(true);
    fs_audit('settings_save', 'settings', null, json_encode($vals));
}

function fs_staff(): array
{
    require_once CDP_ROOT . '/helpers/internal_chat.php';
    $ids = ic_roleIds() ?: [0];
    return fs_q('SELECT id, fname, lname, email, userlevel FROM cdb_users WHERE active=1 AND userlevel IN (' . implode(',', array_map('intval', $ids)) . ') ORDER BY fname, lname')->fetchAll(PDO::FETCH_ASSOC);
}

function fs_customers(): array
{
    return fs_q('SELECT id, fname, lname, email, locker FROM cdb_users WHERE active=1 AND userlevel=1 ORDER BY fname, lname LIMIT 5000')->fetchAll(PDO::FETCH_ASSOC);
}

function fs_roles(): array
{
    $out = [];
    foreach (fs_q('SELECT role_id, role_name FROM cdb_user_roles ORDER BY role_name')->fetchAll(PDO::FETCH_ASSOC) as $r) $out[(int) $r['role_id']] = (string) $r['role_name'];
    return $out;
}

/**
 * Who is asking and what they may do. Built from the session on each request.
 * full = admin or holder of the 'file_sharing' permission; audit = may read logs/reports.
 */
function fs_ctx(): array
{
    static $c = null;
    if ($c !== null) return $c;
    global $user;
    $uid = (int) ($_SESSION['userid'] ?? 0);
    $lvl = (int) ($_SESSION['userlevel'] ?? 0);
    $client = $uid && function_exists('sl_userIs') && sl_userIs('client');
    $admin = $uid && !$client && sl_userIs('admin');
    $has = fn($p) => $uid && $user && method_exists($user, 'cdp_hasPermission') && $user->cdp_hasPermission($p);
    $full = $admin || (!$client && $has('file_sharing'));
    $rows = $uid ? fs_q("SELECT * FROM cdb_fs_permission WHERE (subject_type=? AND subject_id=?) OR (subject_type='role' AND subject_id=?)",
        [$client ? 'customer' : 'staff', $uid, $lvl])->fetchAll(PDO::FETCH_ASSOC) : [];
    $perm = fs_permMerge($rows);
    $pubAdmin = $uid && !$client && (int) fs_settings()['public_admin'] === $uid;
    $c = ['uid' => $uid, 'client' => $client, 'admin' => $admin, 'full' => $full, 'perm' => $perm, 'public_admin' => $pubAdmin,
        'audit' => !$client && ($full || $has('file_sharing_audit')),
        'staff_access' => !$client && ($full || $pubAdmin || ($perm['any'] && $perm['view']))];
    return $c;
}

/** view | upload | delete | download for the file manager (staff); customers: view/download of shares to them. */
function fs_can(string $action): bool
{
    $c = fs_ctx();
    if (!$c['uid']) return false;
    if ($c['client']) return in_array($action, ['view', 'download'], true) && (!$c['perm']['any'] || $c['perm'][$action]);
    if ($c['full']) return true;
    if ($c['public_admin'] && in_array($action, ['view', 'upload', 'delete', 'download'], true)) return true;
    return $c['perm']['any'] && !empty($c['perm'][$action]);
}

function fs_audit(string $action, string $entity, ?int $id, string $detail = ''): void
{
    try {
        fs_q('INSERT INTO cdb_fs_audit(user_id,action,entity,entity_id,detail,ip,at) VALUES(?,?,?,?,?,?,NOW())',
            [(int) ($_SESSION['userid'] ?? 0) ?: null, $action, $entity, $id, mb_substr($detail, 0, 500), fs_ip()]);
    } catch (Throwable $e) {
        error_log('File sharing audit failed: ' . $e->getMessage());
    }
}

function fs_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'cli'), 0, 45);
}

// ===========================================================================
// Storage, folders, files, versions
// ===========================================================================

function fs_fileDir(): string
{
    $d = CDP_ROOT . '/uploads/file_sharing';
    if (!is_dir($d)) @mkdir($d, 0750, true);
    if (!is_file($d . '/.htaccess')) @file_put_contents($d . '/.htaccess', "Require all denied\nDeny from all\n");
    if (!is_file($d . '/index.html')) @file_put_contents($d . '/index.html', '');
    return $d;
}

function fs_blobPath(string $key): string
{
    return preg_match('/^[a-f0-9]{40}$/', $key) ? fs_fileDir() . '/' . $key : '';
}

/** The "Public" root folder, created on first use and owned by the public folder administrator. */
function fs_publicFolderId(): int
{
    $id = (int) fs_q('SELECT id FROM cdb_fs_folder WHERE is_public=1 AND deleted=0 ORDER BY id LIMIT 1')->fetchColumn();
    if ($id) return $id;
    fs_q("INSERT INTO cdb_fs_folder(parent_id,name,owner_id,is_public,created_at) VALUES(NULL,'Public',?,1,NOW())", [(int) fs_settings()['public_admin'] ?: (int) ($_SESSION['userid'] ?? 0)]);
    return (int) fs_db()->lastInsertId();
}

function fs_folder(?int $id): ?array
{
    return $id ? fs_one('SELECT * FROM cdb_fs_folder WHERE id=? AND deleted=0', [$id]) : null;
}

/** Root → folder chain for the breadcrumb. */
function fs_chain(?int $id): array
{
    $out = [];
    for ($i = 0; $id && $i < 30; $i++) {
        $f = fs_folder($id);
        if (!$f) break;
        array_unshift($out, $f);
        $id = $f['parent_id'] ? (int) $f['parent_id'] : null;
    }
    return $out;
}

function fs_inPublic(?int $folderId): bool
{
    foreach (fs_chain($folderId) as $f) if ((int) $f['is_public']) return true;
    return false;
}

/** May the current person change (rename / new version / delete) something owned by $owner in $folderId? */
function fs_canChange(int $owner, ?int $folderId, string $action = 'upload'): bool
{
    $c = fs_ctx();
    if ($c['full']) return true;
    if (!fs_can($action)) return false;
    if ($owner === $c['uid']) return true;
    return $c['public_admin'] && fs_inPublic($folderId);
}

function fs_createFolder(?int $parent, string $name): int
{
    $name = fs_cleanName($name);
    if ($name === '') throw new DomainException('Give the folder a name.');
    if ($parent && !fs_folder($parent)) throw new DomainException('That folder no longer exists.');
    if (!fs_can('upload') || ($parent && fs_inPublic($parent) && !fs_canChange(-1, $parent))) throw new DomainException('You cannot create folders here.');
    $dup = fs_q('SELECT 1 FROM cdb_fs_folder WHERE deleted=0 AND name=? AND ' . ($parent ? 'parent_id=?' : 'parent_id IS NULL'), $parent ? [$name, $parent] : [$name])->fetchColumn();
    if ($dup) throw new DomainException('A folder with that name is already here.');
    fs_q('INSERT INTO cdb_fs_folder(parent_id,name,owner_id,created_at) VALUES(?,?,?,NOW())', [$parent, $name, fs_ctx()['uid']]);
    $id = (int) fs_db()->lastInsertId();
    fs_audit('folder_create', 'folder', $id, $name);
    return $id;
}

function fs_renameFolder(int $id, string $name): void
{
    $f = fs_folder($id);
    $name = fs_cleanName($name);
    if (!$f || $name === '') throw new DomainException('Give the folder a name.');
    if ((int) $f['is_public'] && !fs_ctx()['full']) throw new DomainException('Only an administrator can rename the Public folder.');
    if (!fs_canChange((int) $f['owner_id'], $f['parent_id'] ? (int) $f['parent_id'] : null)) throw new DomainException('You cannot rename this folder.');
    fs_q('UPDATE cdb_fs_folder SET name=?, updated_at=NOW() WHERE id=?', [$name, $id]);
    fs_audit('folder_rename', 'folder', $id, $f['name'] . ' → ' . $name);
}

function fs_deleteFolder(int $id): ?int
{
    $f = fs_folder($id);
    if (!$f) throw new DomainException('That folder no longer exists.');
    if ((int) $f['is_public']) throw new DomainException('The Public folder cannot be deleted.');
    if (!fs_canChange((int) $f['owner_id'], $f['parent_id'] ? (int) $f['parent_id'] : null, 'delete')) throw new DomainException('You cannot delete this folder.');
    $busy = fs_q('SELECT (SELECT COUNT(*) FROM cdb_fs_folder WHERE parent_id=? AND deleted=0) + (SELECT COUNT(*) FROM cdb_fs_file WHERE folder_id=? AND deleted=0)', [$id, $id])->fetchColumn();
    if ($busy) throw new DomainException('Empty the folder before deleting it.');
    fs_q('UPDATE cdb_fs_folder SET deleted=1, updated_at=NOW() WHERE id=?', [$id]);
    fs_audit('folder_delete', 'folder', $id, $f['name']);
    return $f['parent_id'] ? (int) $f['parent_id'] : null;
}

function fs_file(int $id): ?array
{
    return fs_one('SELECT f.*, v.version_no, v.size, v.mime, v.sha256, v.uploaded_at, v.id AS vid
        FROM cdb_fs_file f LEFT JOIN cdb_fs_file_version v ON v.id=f.current_version_id WHERE f.id=? AND f.deleted=0', [$id]);
}

/** Normalise $_FILES['x'] with multiple entries into a list. */
function fs_uploadList(?array $f): array
{
    if (!$f || !isset($f['name'])) return [];
    if (!is_array($f['name'])) return [$f];
    $out = [];
    foreach ($f['name'] as $i => $n) $out[] = ['name' => $n, 'type' => $f['type'][$i] ?? '', 'tmp_name' => $f['tmp_name'][$i] ?? '', 'error' => $f['error'][$i] ?? UPLOAD_ERR_NO_FILE, 'size' => $f['size'][$i] ?? 0];
    return $out;
}

/** Check and move one uploaded file into private storage. Returns version data (not yet in the DB). */
function fs_storeUpload(array $file): array
{
    $c = fs_ctx();
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_INI_SIZE || ($file['error'] ?? 0) === UPLOAD_ERR_FORM_SIZE) throw new DomainException('“' . ($file['name'] ?? 'File') . '” is larger than the server accepts.');
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) throw new DomainException('The file did not upload. Try again.');
    $name = fs_cleanName(basename((string) $file['name'])) ?: 'file';
    $size = (int) filesize($file['tmp_name']);
    [$min, $max] = fs_sizeRange((int) fs_settings()['max_upload_mb'], $c['perm'], $c['full']);
    if ($size > $max) throw new DomainException('“' . $name . '” is ' . fs_size($size) . '; uploads can be up to ' . fs_size($max) . '.');
    if ($size < $min) throw new DomainException('“' . $name . '” is smaller than the ' . fs_size($min) . ' minimum.');
    $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!fs_allowedMime($mime)) throw new DomainException('“' . $name . '” is a file type that cannot be shared (' . $mime . ').');
    if (in_array(fs_ext($name), ['php', 'phtml', 'phar', 'exe', 'bat', 'cmd', 'sh', 'js', 'html', 'htm', 'svg', 'msi', 'com', 'scr', 'jar'], true)) throw new DomainException('“' . $name . '”: this kind of file cannot be uploaded.');
    $key = fs_newHash();
    $sha = hash_file('sha256', $file['tmp_name']);
    if (!move_uploaded_file($file['tmp_name'], fs_fileDir() . '/' . $key)) throw new RuntimeException('Cannot store the file.');
    @chmod(fs_fileDir() . '/' . $key, 0640);
    return ['key' => $key, 'name' => $name, 'size' => $size, 'mime' => $mime, 'sha256' => $sha];
}

function fs_insertVersion(int $fileId, array $v): int
{
    $db = fs_db();
    $no = (int) fs_q('SELECT COALESCE(MAX(version_no),0)+1 FROM cdb_fs_file_version WHERE file_id=?', [$fileId])->fetchColumn();
    fs_q('INSERT INTO cdb_fs_file_version(file_id,version_no,storage_key,original_name,size,mime,sha256,uploaded_by,uploaded_at) VALUES(?,?,?,?,?,?,?,?,NOW())',
        [$fileId, $no, $v['key'], $v['name'], $v['size'], $v['mime'], $v['sha256'], fs_ctx()['uid']]);
    $vid = (int) $db->lastInsertId();
    fs_q('UPDATE cdb_fs_file SET current_version_id=?, updated_at=NOW() WHERE id=?', [$vid, $fileId]);
    return $vid;
}

/**
 * The folder for a path like "Photos/2024" under $base, creating any missing folder on the way
 * (an uploaded folder keeps its own sub-folders, as in Dropbox).
 */
function fs_ensurePath(?int $base, string $dir): ?int
{
    static $seen = [];
    $cur = $base;
    foreach (array_filter(explode('/', str_replace('\\', '/', $dir)), fn($p) => trim($p) !== '' && $p !== '.' && $p !== '..') as $part) {
        $name = fs_cleanName($part);
        if ($name === '') continue;
        $k = (int) $cur . '/' . mb_strtolower($name);
        if (!isset($seen[$k])) {
            $id = fs_q('SELECT id FROM cdb_fs_folder WHERE deleted=0 AND name=? AND ' . ($cur ? 'parent_id=?' : 'parent_id IS NULL') . ' LIMIT 1', $cur ? [$name, $cur] : [$name])->fetchColumn();
            $seen[$k] = $id ? (int) $id : fs_createFolder($cur, $name);
        }
        $cur = $seen[$k];
    }
    return $cur;
}

/**
 * Upload files into a folder. A file with the same name in that folder gets a new version.
 * $paths (same order as the files) holds each file's relative path when a whole folder is uploaded.
 */
function fs_upload(?int $folder, array $files, array $paths = []): array
{
    if (!fs_can('upload')) throw new DomainException('You cannot upload files.');
    if ($folder && !fs_folder($folder)) throw new DomainException('That folder no longer exists.');
    if ($folder && fs_inPublic($folder) && !fs_canChange(-1, $folder)) throw new DomainException('Only the public folder administrator can upload here.');
    $done = [];
    foreach (fs_uploadList($files) as $i => $f) {
        if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
        $rel = trim((string) ($paths[$i] ?? ''));
        $target = $rel !== '' && str_contains($rel, '/') ? fs_ensurePath($folder, dirname($rel)) : $folder;
        $v = fs_storeUpload($f);
        $db = fs_db();
        $db->beginTransaction();
        try {
            $ex = fs_one('SELECT * FROM cdb_fs_file WHERE deleted=0 AND name=? AND ' . ($target ? 'folder_id=?' : 'folder_id IS NULL') . ' FOR UPDATE', $target ? [$v['name'], $target] : [$v['name']]);
            if ($ex && !fs_canChange((int) $ex['owner_id'], $target)) throw new DomainException('“' . $v['name'] . '” already exists here and belongs to someone else.');
            if ($ex) {
                $id = (int) $ex['id'];
            } else {
                fs_q('INSERT INTO cdb_fs_file(folder_id,name,owner_id,created_at) VALUES(?,?,?,NOW())', [$target, $v['name'], fs_ctx()['uid']]);
                $id = (int) $db->lastInsertId();
            }
            $vid = fs_insertVersion($id, $v);
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            @unlink(fs_fileDir() . '/' . $v['key']);
            throw $e;
        }
        fs_audit($ex ? 'version_upload' : 'file_upload', 'file', $id, $v['name'] . ' · v' . $vid . ' · ' . $v['sha256']);
        $done[] = $id;
    }
    if (!$done) throw new DomainException('Choose at least one file.');
    return $done;
}

function fs_newVersion(int $fileId, ?array $file): void
{
    $f = fs_file($fileId);
    if (!$f) throw new DomainException('That file no longer exists.');
    if (!fs_canChange((int) $f['owner_id'], $f['folder_id'] ? (int) $f['folder_id'] : null)) throw new DomainException('You cannot add versions to this file.');
    $list = fs_uploadList($file);
    if (!$list || ($list[0]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) throw new DomainException('Choose the new version.');
    $v = fs_storeUpload($list[0]);
    $db = fs_db();
    $db->beginTransaction();
    try {
        fs_q('SELECT id FROM cdb_fs_file WHERE id=? FOR UPDATE', [$fileId]);
        $vid = fs_insertVersion($fileId, $v);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        @unlink(fs_fileDir() . '/' . $v['key']);
        throw $e;
    }
    fs_audit('version_upload', 'file', $fileId, $v['name'] . ' · version id ' . $vid . ' · ' . $v['sha256']);
}

function fs_renameFile(int $id, string $name): void
{
    $f = fs_file($id);
    $name = fs_cleanName($name);
    if (!$f || $name === '') throw new DomainException('Give the file a name.');
    if (!fs_canChange((int) $f['owner_id'], $f['folder_id'] ? (int) $f['folder_id'] : null)) throw new DomainException('You cannot rename this file.');
    fs_q('UPDATE cdb_fs_file SET name=?, updated_at=NOW() WHERE id=?', [$name, $id]);
    fs_audit('file_rename', 'file', $id, $f['name'] . ' → ' . $name);
}

/** Soft delete; its active shares are revoked at once. Blobs are purged after the storage period. */
function fs_deleteFile(int $id): void
{
    $f = fs_file($id);
    if (!$f) throw new DomainException('That file no longer exists.');
    if (!fs_canChange((int) $f['owner_id'], $f['folder_id'] ? (int) $f['folder_id'] : null, 'delete')) throw new DomainException('You cannot delete this file.');
    $uid = fs_ctx()['uid'];
    fs_q('UPDATE cdb_fs_file SET deleted=1, deleted_at=NOW(), deleted_by=? WHERE id=?', [$uid, $id]);
    fs_q("UPDATE cdb_fs_share SET status='revoked', revoked_by=?, revoked_at=NOW(), revoked_reason='File deleted', updated_at=NOW() WHERE file_id=? AND status='active'", [$uid, $id]);
    fs_audit('file_delete', 'file', $id, $f['name']);
}

function fs_versions(int $fileId): array
{
    return fs_q("SELECT v.*, CONCAT(u.fname,' ',u.lname) uploader FROM cdb_fs_file_version v LEFT JOIN cdb_users u ON u.id=v.uploaded_by WHERE v.file_id=? ORDER BY v.version_no DESC", [$fileId])->fetchAll(PDO::FETCH_ASSOC);
}

/** Remove stored bytes of files deleted longer ago than the storage period; mark lapsed shares expired. */
function fs_purge(): int
{
    $months = max(1, (int) fs_settings()['storage_months']);
    $rows = fs_q("SELECT v.id, v.storage_key FROM cdb_fs_file_version v JOIN cdb_fs_file f ON f.id=v.file_id
        WHERE f.deleted=1 AND f.deleted_at < (NOW() - INTERVAL $months MONTH) AND v.purged=0 LIMIT 500")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        $p = fs_blobPath((string) $r['storage_key']);
        if ($p !== '' && is_file($p)) @unlink($p);
        fs_q('UPDATE cdb_fs_file_version SET purged=1 WHERE id=?', [(int) $r['id']]);
    }
    fs_q("UPDATE cdb_fs_share SET status='expired' WHERE status='active' AND expires_at IS NOT NULL AND expires_at <= ?", [date('Y-m-d H:i:s')]);
    if ($rows) fs_audit('purge', 'file', null, count($rows) . ' stored versions removed');
    return count($rows);
}

// ===========================================================================
// Shares
// ===========================================================================

function fs_shareUrl(string $hash): string
{
    global $core;
    $base = defined('SITE_URL') ? (string) SITE_URL : (string) ($core->site_url ?? '');
    if ($base === '' && !empty($_SERVER['HTTP_HOST'])) {
        $base = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
    }
    return rtrim($base, '/') . '/share.php?h=' . $hash;
}

/** Validate the share form against the DB (recipient exists etc.); returns column values. */
function fs_shareInput(array $in, array $file, bool $isNew): array
{
    $now = time();
    $o = [];
    if ($isNew) {
        $type = (string) ($in['type'] ?? '');
        if (!isset(FS_TYPES[$type])) throw new DomainException('Choose how to share the file.');
        $o['type'] = $type;
        $rec = null;
        if ($type === 'email') {
            $rec = strtolower(trim((string) ($in['recipient_email'] ?? '')));
            if (!filter_var($rec, FILTER_VALIDATE_EMAIL)) throw new DomainException('Enter the email address to share with.');
        } elseif ($type === 'customer') {
            $rec = (int) ($in['recipient_customer'] ?? 0);
            if (!$rec || !fs_one('SELECT id FROM cdb_users WHERE id=? AND userlevel=1 AND active=1', [$rec])) throw new DomainException('Choose the customer to share with.');
        } elseif ($type === 'staff') {
            $rec = (int) ($in['recipient_staff'] ?? 0);
            if (!$rec || !in_array($rec, array_map('intval', array_column(fs_staff(), 'id')), true)) throw new DomainException('Choose the staff member to share with.');
        }
        $o['recipient'] = $rec === null ? null : (string) $rec;
        $ver = (int) ($in['version_id'] ?? 0);
        if ($ver && !fs_one('SELECT id FROM cdb_fs_file_version WHERE id=? AND file_id=?', [$ver, (int) $file['id']])) throw new DomainException('Choose a version of this file.');
        $o['version_id'] = $ver ?: null;
    }
    $o['expires_at'] = fs_parseExpiry($in['expires_at'] ?? '', $now);
    $o['download_limit'] = fs_parseLimit($in['download_limit'] ?? '');
    $pw = (string) ($in['password'] ?? '');
    if ($pw !== '') {
        if (mb_strlen($pw) < 4 || mb_strlen($pw) > 128) throw new DomainException('The password must be 4 to 128 characters.');
        $o['password_hash'] = password_hash($pw, PASSWORD_DEFAULT);
    } elseif (!empty($in['clear_password'])) {
        $o['password_hash'] = null;
    }
    return $o;
}

function fs_canShare(array $file): bool
{
    $c = fs_ctx();
    if ($c['full']) return true;
    return fs_can('download') && ((int) $file['owner_id'] === $c['uid'] || ($c['public_admin'] && fs_inPublic($file['folder_id'] ? (int) $file['folder_id'] : null)) || fs_can('upload'));
}

function fs_createShare(int $fileId, array $in): int
{
    $f = fs_file($fileId);
    if (!$f) throw new DomainException('That file no longer exists.');
    if (!fs_canShare($f)) throw new DomainException('You cannot share this file.');
    $o = fs_shareInput($in, $f, true);
    $hash = fs_newHash();
    fs_q('INSERT INTO cdb_fs_share(hash,file_id,version_id,type,recipient,password_hash,expires_at,download_limit,created_by,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,NOW(),NOW())',
        [$hash, $fileId, $o['version_id'], $o['type'], $o['recipient'], $o['password_hash'] ?? null, $o['expires_at'], $o['download_limit'], fs_ctx()['uid']]);
    $id = (int) fs_db()->lastInsertId();
    fs_audit('share_create', 'share', $id, $o['type'] . ' · ' . $f['name'] . ($o['recipient'] ? ' → ' . $o['recipient'] : ''));
    if (!empty($in['send_email'])) fs_emailShare($id, null);
    return $id;
}

function fs_share(int $id): ?array
{
    return fs_one('SELECT s.*, f.name file_name, f.folder_id, f.owner_id file_owner FROM cdb_fs_share s JOIN cdb_fs_file f ON f.id=s.file_id WHERE s.id=? AND s.deleted=0', [$id]);
}

/** Creator of the share or a full manager may change it; auditors never. */
function fs_canEditShare(array $s): bool
{
    $c = fs_ctx();
    return $c['full'] || ((int) $s['created_by'] === $c['uid'] && fs_can('download'));
}

function fs_updateShare(int $id, array $in): void
{
    $s = fs_share($id);
    if (!$s || !fs_canEditShare($s)) throw new DomainException('You cannot change this share.');
    if ($s['status'] === 'revoked') throw new DomainException('A revoked link cannot be changed. Create a new share.');
    $o = fs_shareInput($in, ['id' => $s['file_id']], false);
    $sets = 'expires_at=?, download_limit=?, updated_at=NOW()';
    $args = [$o['expires_at'], $o['download_limit']];
    if (array_key_exists('password_hash', $o)) { $sets .= ', password_hash=?'; $args[] = $o['password_hash']; }
    // Extending the expiry of a lapsed link makes it active again.
    $sets .= ", status=IF(status='expired', 'active', status)";
    $args[] = $id;
    fs_q("UPDATE cdb_fs_share SET $sets WHERE id=?", $args);
    fs_audit('share_update', 'share', $id, 'expires ' . ($o['expires_at'] ?? 'never') . ' · limit ' . ($o['download_limit'] ?? 'none') . (array_key_exists('password_hash', $o) ? ' · password ' . ($o['password_hash'] ? 'changed' : 'removed') : ''));
}

function fs_revokeShare(int $id, string $reason): void
{
    $s = fs_share($id);
    if (!$s || !fs_canEditShare($s)) throw new DomainException('You cannot revoke this share.');
    $reason = mb_substr(trim($reason), 0, 255);
    if ($reason === '') throw new DomainException('Give a reason for revoking the link.');
    fs_q("UPDATE cdb_fs_share SET status='revoked', revoked_by=?, revoked_at=NOW(), revoked_reason=?, updated_at=NOW() WHERE id=?", [fs_ctx()['uid'], $reason, $id]);
    fs_audit('share_revoke', 'share', $id, $reason);
}

/** Delete = revoke and hide from the list; the download log keeps pointing at it. */
function fs_deleteShare(int $id): void
{
    $s = fs_share($id);
    if (!$s || !fs_canEditShare($s)) throw new DomainException('You cannot delete this share.');
    fs_q("UPDATE cdb_fs_share SET deleted=1, status='revoked', revoked_by=COALESCE(revoked_by,?), revoked_at=COALESCE(revoked_at,NOW()), revoked_reason=COALESCE(revoked_reason,'Deleted'), updated_at=NOW() WHERE id=?", [fs_ctx()['uid'], $id]);
    fs_audit('share_delete', 'share', $id, '');
}

/** Email the link (never the password). $to null = the share's own recipient. */
function fs_emailShare(int $id, ?string $to): bool
{
    $s = fs_share($id);
    if (!$s) return false;
    if ($to === null) {
        if ($s['type'] === 'email') $to = (string) $s['recipient'];
        elseif (in_array($s['type'], ['customer', 'staff'], true)) $to = (string) fs_q('SELECT email FROM cdb_users WHERE id=?', [(int) $s['recipient']])->fetchColumn();
    }
    $to = strtolower(trim((string) $to));
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
    global $core;
    $site = (string) ($core->site_name ?? 'Swift Lane');
    $sender = trim((string) fs_q("SELECT CONCAT(fname,' ',lname) FROM cdb_users WHERE id=?", [(int) $s['created_by']])->fetchColumn());
    $body = ($sender !== '' ? $sender : $site) . " shared a file with you: " . $s['file_name'] . "\n\nDownload it here: " . fs_shareUrl($s['hash'])
        . ($s['expires_at'] ? "\nThe link works until " . date('j M Y, H:i', strtotime($s['expires_at'])) . '.' : '')
        . ($s['download_limit'] ? "\nIt can be downloaded " . (int) $s['download_limit'] . ' time' . ((int) $s['download_limit'] === 1 ? '' : 's') . '.' : '')
        . ($s['password_hash'] ? "\nThe link is protected by a password, which you will receive separately." : '')
        . ($s['type'] === 'customer' ? "\nSign in to your account to download it." : '');
    try {
        require_once CDP_ROOT . '/helpers/comms.php';
        if (!function_exists('cdp_commQueueRaw')) return false;
        $r = cdp_commQueueRaw($to, 'email', [], ['event' => 'file_share', 'kind' => 'transactional', 'subject' => 'File shared with you: ' . $s['file_name'],
            'body' => $body, 'dedupe' => 'file_share:' . $id . ':' . $to . ':' . date('YmdHi')]);
        fs_audit('share_email', 'share', $id, $to);
        return !empty($r['queued']);
    } catch (Throwable $e) {
        error_log('File share email failed: ' . $e->getMessage());
        return false;
    }
}

/** Live share row by hash, straight from the DB (never cached). */
function fs_shareByHash(string $hash): ?array
{
    if (!fs_isHash($hash)) return null;
    return fs_one('SELECT s.*, f.name file_name, f.deleted file_deleted, f.current_version_id FROM cdb_fs_share s JOIN cdb_fs_file f ON f.id=s.file_id WHERE s.hash=?', [$hash]);
}

/** Version a share serves: the pinned one, or the file's latest. */
function fs_shareVersion(array $s): ?array
{
    $vid = $s['version_id'] ? (int) $s['version_id'] : (int) $s['current_version_id'];
    return $vid ? fs_one('SELECT * FROM cdb_fs_file_version WHERE id=? AND file_id=? AND purged=0', [$vid, (int) $s['file_id']]) : null;
}

function fs_logAttempt(int $shareId, ?int $versionId, string $outcome): void
{
    $ua = mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    fs_q('INSERT INTO cdb_fs_download(share_id,file_version_id,user_id,ip,user_agent,browser,at,outcome) VALUES(?,?,?,?,?,?,NOW(),?)',
        [$shareId, $versionId, (int) ($_SESSION['userid'] ?? 0) ?: null, fs_ip(), $ua, fs_browser($ua), $outcome]);
}

/** Too many wrong passwords from this address for this share in the last 15 minutes. */
function fs_passwordLocked(int $shareId): bool
{
    return (int) fs_q("SELECT COUNT(*) FROM cdb_fs_download WHERE share_id=? AND ip=? AND outcome='denied_password' AND at > (NOW() - INTERVAL 15 MINUTE)", [$shareId, fs_ip()])->fetchColumn() >= 10;
}

/**
 * One download attempt through a share. Locks the share row, decides, increments the counter with a
 * guarded UPDATE and writes the log row, all in one transaction. Returns [outcome, version|null].
 */
function fs_attemptDownload(int $shareId, array $ctx): array
{
    $db = fs_db();
    $db->beginTransaction();
    try {
        $s = fs_one('SELECT s.*, f.deleted file_deleted, f.current_version_id FROM cdb_fs_share s JOIN cdb_fs_file f ON f.id=s.file_id WHERE s.id=? FOR UPDATE', [$shareId]);
        if (!$s) { $db->rollBack(); return ['denied_revoked', null]; }
        $v = (int) $s['file_deleted'] ? null : fs_shareVersion($s);
        $blob = $v ? fs_blobPath((string) $v['storage_key']) : '';
        $ctx['file_ok'] = $v && $blob !== '' && is_file($blob);
        $now = time();
        $outcome = fs_shareDecision($s, $now, $ctx);
        if ($outcome === 'ok') {
            $nowS = date('Y-m-d H:i:s', $now);
            $u = fs_q("UPDATE cdb_fs_share SET downloads=downloads+1 WHERE id=? AND status='active' AND deleted=0
                AND (download_limit IS NULL OR downloads < download_limit) AND (expires_at IS NULL OR expires_at > ?)", [$shareId, $nowS]);
            if ($u->rowCount() !== 1) $outcome = 'denied_limit';
        } elseif ($outcome === 'denied_expired' && $s['status'] === 'active') {
            fs_q("UPDATE cdb_fs_share SET status='expired' WHERE id=? AND status='active'", [$shareId]);
        }
        fs_logAttempt($shareId, $v ? (int) $v['id'] : null, $outcome);
        $db->commit();
        return [$outcome, $outcome === 'ok' ? $v : null];
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}

/** Send stored bytes as an attachment (never inline, so a crafted file cannot run in our origin). */
function fs_stream(array $v, string $name): void
{
    $path = fs_blobPath((string) $v['storage_key']);
    if ($path === '' || !is_file($path)) { http_response_code(404); exit('File not found.'); }
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    while (ob_get_level()) ob_end_clean();
    $ascii = preg_replace('/[^\x20-\x7E]|["\\\\]/', '_', $name);
    header('Content-Type: ' . ($v['mime'] ?: 'application/octet-stream'));
    header('Content-Length: ' . filesize($path));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store, private');
    header("Content-Security-Policy: default-src 'none'; sandbox");
    header('Content-Disposition: attachment; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($name));
    readfile($path);
    exit;
}

// ===========================================================================
// Lists (sharing, downloads, reports)
// ===========================================================================

/** A link's state now, for table alias s. */
function fs_statusSql(): string
{
    return "CASE WHEN s.status='revoked' OR s.deleted=1 THEN 'revoked' WHEN s.status='expired' OR (s.expires_at IS NOT NULL AND s.expires_at <= " . Conexion::appNow() . ") THEN 'expired'
    WHEN s.download_limit IS NOT NULL AND s.downloads >= s.download_limit THEN 'used' ELSE 'active' END";
}

function fs_date($v): string
{
    return is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
}

/** Filters shared by Manage Sharing / Manage Download / Reports. Non-full staff only see their own shares. */
function fs_filters(array $g): array
{
    $f = ['staff' => (int) ($g['staff'] ?? 0), 'type' => isset(FS_TYPES[$g['type'] ?? '']) ? $g['type'] : '',
        'status' => in_array($g['status'] ?? '', ['active', 'revoked', 'expired', 'used'], true) ? $g['status'] : '',
        'pw' => in_array($g['pw'] ?? '', ['yes', 'no'], true) ? $g['pw'] : '', 'from' => fs_date($g['from'] ?? ''), 'to' => fs_date($g['to'] ?? ''),
        'hash' => preg_match('/^[a-f0-9]{4,40}$/', (string) ($g['hash'] ?? '')) ? $g['hash'] : '',
        'outcome' => isset(FS_OUTCOMES[$g['outcome'] ?? '']) ? $g['outcome'] : ''];
    $c = fs_ctx();
    if (!$c['full'] && !$c['audit']) $f['staff'] = $c['uid'];
    return $f;
}

function fs_shareRows(array $f): array
{
    $w = 's.deleted=0';
    $a = [];
    if ($f['staff']) { $w .= ' AND s.created_by=?'; $a[] = $f['staff']; }
    if ($f['type']) { $w .= ' AND s.type=?'; $a[] = $f['type']; }
    if ($f['pw'] === 'yes') $w .= ' AND s.password_hash IS NOT NULL';
    if ($f['pw'] === 'no') $w .= ' AND s.password_hash IS NULL';
    if ($f['from']) { $w .= ' AND s.created_at >= ?'; $a[] = $f['from'] . ' 00:00:00'; }
    if ($f['to']) { $w .= ' AND s.created_at <= ?'; $a[] = $f['to'] . ' 23:59:59'; }
    if ($f['hash']) { $w .= ' AND s.hash LIKE ?'; $a[] = $f['hash'] . '%'; }
    $st = fs_statusSql();
    if ($f['status']) { $w .= " AND ($st)=?"; $a[] = $f['status']; }
    return fs_q("SELECT s.*, ($st) eff, f.name file_name, CONCAT(u.fname,' ',u.lname) sharer,
        CASE WHEN s.type IN ('customer','staff') THEN (SELECT CONCAT(r.fname,' ',r.lname) FROM cdb_users r WHERE r.id=s.recipient) ELSE s.recipient END recipient_name
        FROM cdb_fs_share s JOIN cdb_fs_file f ON f.id=s.file_id LEFT JOIN cdb_users u ON u.id=s.created_by WHERE $w ORDER BY s.id DESC LIMIT 5000", $a)->fetchAll(PDO::FETCH_ASSOC);
}

function fs_downloadRows(array $f, int $limit = 5000): array
{
    $w = '1=1';
    $a = [];
    if ($f['staff']) { $w .= ' AND s.created_by=?'; $a[] = $f['staff']; }
    if ($f['type']) { $w .= ' AND s.type=?'; $a[] = $f['type']; }
    if ($f['hash']) { $w .= ' AND s.hash LIKE ?'; $a[] = $f['hash'] . '%'; }
    if ($f['outcome']) { $w .= ' AND d.outcome=?'; $a[] = $f['outcome']; }
    if ($f['from']) { $w .= ' AND d.at >= ?'; $a[] = $f['from'] . ' 00:00:00'; }
    if ($f['to']) { $w .= ' AND d.at <= ?'; $a[] = $f['to'] . ' 23:59:59'; }
    return fs_q("SELECT d.*, s.hash, s.type, s.expires_at, s.download_limit, s.file_id, f.name file_name, v.size, v.version_no, CONCAT(u.fname,' ',u.lname) sharer
        FROM cdb_fs_download d JOIN cdb_fs_share s ON s.id=d.share_id JOIN cdb_fs_file f ON f.id=s.file_id
        LEFT JOIN cdb_fs_file_version v ON v.id=d.file_version_id LEFT JOIN cdb_users u ON u.id=s.created_by
        WHERE $w ORDER BY d.id DESC LIMIT " . (int) $limit, $a)->fetchAll(PDO::FETCH_ASSOC);
}

/** Report figures computed from the same row sets the tables show, so totals always match. */
function fs_report(array $shares, array $downloads, string $from, string $to): array
{
    $days = array_fill_keys(fs_days($from, $to), 0);
    $files = [];
    $ok = 0;
    foreach ($downloads as $d) {
        if ($d['outcome'] !== 'ok') continue;
        $ok++;
        $k = substr((string) $d['at'], 0, 10);
        if (isset($days[$k])) $days[$k]++;
        $files[$d['file_name']] = ($files[$d['file_name']] ?? 0) + 1;
    }
    arsort($files);
    $types = array_fill_keys(array_keys(FS_TYPES), 0);
    foreach ($shares as $s) $types[$s['type']] = ($types[$s['type']] ?? 0) + 1;
    return ['days' => $days, 'types' => $types, 'top' => array_slice($files, 0, 8, true),
        'totals' => ['attempts' => count($downloads), 'ok' => $ok, 'denied' => count($downloads) - $ok, 'shares' => count($shares)]];
}

function fs_csv(string $name, array $head, array $rows): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $name . '-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, $head);
    foreach ($rows as $r) fputcsv($out, array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v, $r));
    exit;
}

function fs_statusPill(string $eff): string
{
    $map = ['active' => ['Active', 'delivered'], 'revoked' => ['Revoked', 'overdue'], 'expired' => ['Expired', 'plain'], 'used' => ['Limit reached', 'pending']];
    [$l, $c] = $map[$eff] ?? [$eff, 'plain'];
    return sl_pill($l, $c);
}
