<?php
/**
 * File Sharing (staff): ?view=manager|sharing|downloads|reports|settings (&tab=general|configuration).
 * Clients: ?view=mine lists files shared to them; downloads go through share.php (same validated path).
 * Logic: helpers/file_sharing.php. View: views/sl/pages/FileSharing.php.
 */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/file_sharing.php';
sl_gate();

$c = fs_ctx();
$uid = $c['uid'];
$canManager = !$c['client'] && fs_can('view');
$canLogs = !$c['client'] && ($c['audit'] || $canManager);
$canSettings = $c['admin'];
$views = $c['client'] ? ['mine'] : array_keys(array_filter(['manager' => $canManager, 'sharing' => $canLogs, 'downloads' => $canLogs, 'reports' => $canLogs, 'settings' => $canSettings]));
if (!$views) { header('Location: error403.php'); exit; }
$view = in_array($_GET['view'] ?? '', $views, true) ? $_GET['view'] : $views[0];
$folderId = (int) ($_GET['folder'] ?? $_POST['folder'] ?? 0) ?: null;
$error = '';

// ---- writes ---------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if ($c['client']) { header('Location: error403.php'); exit; }
    $op = (string) ($_POST['op'] ?? '');
    $fsAjax = ($_SERVER['HTTP_X_FS_AJAX'] ?? '') === '1';
    $back = ['view' => $_POST['back_view'] ?? $view, 'folder' => $folderId];
    if (!cdp_csrf_validate_request()) {
        $error = 'Your session expired. Reload the page and try again.';
    } else {
        try {
            $id = (int) ($_POST['id'] ?? 0);
            $done = '';
            switch ($op) {
                case 'folder_new': $back['folder'] = fs_createFolder($folderId, (string) ($_POST['name'] ?? '')); $done = 'folder'; break;
                case 'folder_rename': fs_renameFolder($id, (string) ($_POST['name'] ?? '')); $done = 'renamed'; break;
                case 'folder_delete': $back['folder'] = fs_deleteFolder($id); $done = 'deleted'; break;
                case 'upload': $upIds = fs_upload($folderId, $_FILES['files'] ?? [], (array) ($_POST['paths'] ?? [])); $done = 'uploaded'; break;
                case 'version': fs_newVersion($id, $_FILES['file'] ?? null); $done = 'version'; $back['open'] = $id; break;
                case 'file_rename': fs_renameFile($id, (string) ($_POST['name'] ?? '')); $done = 'renamed'; break;
                case 'file_delete': fs_deleteFile($id); $done = 'deleted'; break;
                case 'share_create': $back['shared'] = fs_createShare($id, $_POST); $done = 'shared'; break;
                case 'share_email':
                    $s = fs_share($id);
                    if (!$s || !fs_canEditShare($s)) throw new DomainException('You cannot send this link.');
                    if (!fs_emailShare($id, trim((string) ($_POST['email'] ?? '')) ?: null)) throw new DomainException('The e-mail could not be queued. Check the address.');
                    $back['shared'] = $id; $done = 'emailed'; break;
                case 'share_update': fs_updateShare($id, $_POST); $done = 'updated'; break;
                case 'share_revoke': fs_revokeShare($id, (string) ($_POST['reason'] ?? '')); $done = 'revoked'; break;
                case 'share_delete': fs_deleteShare($id); $done = 'share_deleted'; break;
                case 'settings':
                    if (!$canSettings) throw new DomainException('Only an administrator can change File Sharing settings.');
                    fs_saveSettings($_POST, $uid); fs_purge(); $done = 'settings'; $back['tab'] = 'general'; break;
                case 'purge':
                    if (!$canSettings) throw new DomainException('Only an administrator can run the clean-up.');
                    fs_purge(); $done = 'purged'; $back['tab'] = 'general'; break;
                case 'perm_add':
                    if (!$canSettings) throw new DomainException('Only an administrator can change permissions.');
                    $t = (string) ($_POST['subject_type'] ?? '');
                    $sid = (int) ($_POST['subject_' . $t] ?? 0);
                    if (!in_array($t, ['staff', 'customer', 'role'], true) || !$sid) throw new DomainException('Choose who the permission is for.');
                    $min = trim((string) ($_POST['min_size_kb'] ?? '')); $max = trim((string) ($_POST['max_size_mb'] ?? ''));
                    if (($min !== '' && !ctype_digit($min)) || ($max !== '' && !ctype_digit($max))) throw new DomainException('Sizes must be whole numbers.');
                    fs_q('INSERT INTO cdb_fs_permission(subject_type,subject_id,can_view,can_upload,can_delete,can_download,min_size_kb,max_size_mb,created_by,created_at) VALUES(?,?,?,?,?,?,?,?,?,NOW())',
                        [$t, $sid, !empty($_POST['can_view']) ? 1 : 0, !empty($_POST['can_upload']) ? 1 : 0, !empty($_POST['can_delete']) ? 1 : 0, !empty($_POST['can_download']) ? 1 : 0, $min === '' ? null : (int) $min, $max === '' ? null : (int) $max, $uid]);
                    fs_audit('permission_add', 'permission', (int) fs_db()->lastInsertId(), $t . ' #' . $sid);
                    $done = 'perm'; $back['tab'] = 'configuration'; break;
                case 'perm_delete':
                    if (!$canSettings) throw new DomainException('Only an administrator can change permissions.');
                    fs_q('DELETE FROM cdb_fs_permission WHERE id=?', [$id]);
                    fs_audit('permission_delete', 'permission', $id, '');
                    $done = 'perm_deleted'; $back['tab'] = 'configuration'; break;
                default: throw new DomainException('Unknown action.');
            }
            $back['done'] = $done;
            $q = array_filter($back, fn($v) => $v !== null && $v !== '');
            if (in_array($op, ['share_update', 'share_revoke', 'share_delete'], true) && !empty($_POST['return'])) {
                $ret = (string) $_POST['return'];
                if (preg_match('~^file_sharing\.php\?[\w=&%.\-+]*$~', $ret)) { header('Location: ' . $ret . '&done=' . $done); exit; }
            }
            if ($fsAjax) { header('Content-Type: application/json'); echo json_encode(['ok' => true, 'url' => 'file_sharing.php?' . http_build_query($q)] + ($op === 'upload' ? ['files' => array_map(fn($i) => ['id' => (int) $i, 'version' => (int) (fs_file((int) $i)['version_no'] ?? 1)], $upIds)] : [])); exit; }
            header('Location: file_sharing.php?' . http_build_query($q));
            exit;
        } catch (DomainException $e) {
            $error = $e->getMessage();
        } catch (Throwable $e) {
            error_log('File sharing action failed: ' . $e->getMessage());
            $error = 'That did not work. Please try again.';
        }
    }
    // the drag-and-drop uploader sends in batches and reads the answer itself
    if ($fsAjax) { header('Content-Type: application/json'); http_response_code(422); echo json_encode(['ok' => false, 'message' => $error]); exit; }
}

// ---- direct download by staff (file manager) ------------------------------
if (isset($_GET['get'])) {
    if ($c['client'] || !fs_can('download')) { header('Location: error403.php'); exit; }
    $v = fs_one('SELECT v.*, f.name, f.deleted FROM cdb_fs_file_version v JOIN cdb_fs_file f ON f.id=v.file_id WHERE v.id=? AND v.purged=0', [(int) $_GET['get']]);
    if (!$v || (int) $v['deleted'] || (!$c['full'] && fs_isHidden($v['name'], fs_extList(fs_settings()['hidden_ext'])))) { header('Location: error403.php'); exit; }
    fs_audit('download_direct', 'file', (int) $v['file_id'], 'v' . $v['version_no']);
    $name = $v['name'];
    if ((int) $v['id'] !== (int) fs_q('SELECT current_version_id FROM cdb_fs_file WHERE id=?', [(int) $v['file_id']])->fetchColumn()) {
        $e = fs_ext($name);
        $name = preg_replace('/(\.[^.]*)?$/', ' (v' . (int) $v['version_no'] . ')' . ($e !== '' ? '.' . $e : ''), $name, 1);
    }
    fs_stream($v, $name);
}

$flashes = ['folder' => 'Folder created.', 'renamed' => 'Renamed.', 'deleted' => 'Deleted. Any links to it stopped working.', 'uploaded' => 'Upload complete.',
    'version' => 'New version uploaded. Links that follow the latest version now serve it.', 'shared' => 'Share link created.', 'emailed' => 'The link is on its way by e-mail.',
    'updated' => 'Share updated.', 'revoked' => 'Link revoked. It stopped working immediately.', 'share_deleted' => 'Share deleted.',
    'settings' => 'Settings saved.', 'purged' => 'Clean-up finished.', 'perm' => 'Permission added.', 'perm_deleted' => 'Permission removed.'];
$d = ['view' => $view, 'views' => $views, 'ctx' => $c, 'error' => $error, 'flash' => $flashes[$_GET['done'] ?? ''] ?? '', 'post' => $error !== '' ? $_POST : [],
    'settings' => fs_settings(), 'canSettings' => $canSettings];
$hidden = fs_extList(fs_settings()['hidden_ext']);
$self = 'file_sharing.php?' . http_build_query(array_diff_key($_GET, ['done' => 1]));
$d['self'] = $self;

// ---- customer: files shared with me ---------------------------------------
if ($view === 'mine') {
    $st = FS_STATUS_SQL;
    $d['rows'] = array_values(array_filter(fs_q("SELECT s.id, s.hash, s.expires_at, s.download_limit, s.downloads, s.created_at, s.password_hash IS NOT NULL has_pw, ($st) eff,
        f.name file_name, v.size, CONCAT(u.fname,' ',u.lname) sharer
        FROM cdb_fs_share s JOIN cdb_fs_file f ON f.id=s.file_id AND f.deleted=0
        LEFT JOIN cdb_fs_file_version v ON v.id=COALESCE(s.version_id, f.current_version_id) LEFT JOIN cdb_users u ON u.id=s.created_by
        WHERE s.type='customer' AND s.recipient=? AND s.deleted=0 ORDER BY s.id DESC LIMIT 500", [(string) $uid])->fetchAll(PDO::FETCH_ASSOC),
        fn($r) => !fs_isHidden($r['file_name'], $hidden)));
    $d['canDownload'] = fs_can('download');
    sl_render('FileSharing', ['id' => 'filesharing', 'title' => 'Shared files', 'board' => 'FileSharing'], $d);
    exit;
}

// ---- file manager ----------------------------------------------------------
if ($view === 'manager') {
    if (mt_rand(1, 50) === 1) { try { fs_purge(); } catch (Throwable $e) { error_log('File sharing purge: ' . $e->getMessage()); } }
    $publicId = fs_publicFolderId();
    if ($folderId && !fs_folder($folderId)) { header('Location: file_sharing.php?view=manager'); exit; }
    $d['folder'] = fs_folder($folderId);
    $d['chain'] = fs_chain($folderId);
    $d['publicId'] = $publicId;
    $d['inPublic'] = fs_inPublic($folderId);
    $d['folders'] = fs_q('SELECT fo.*, (SELECT COUNT(*) FROM cdb_fs_file x WHERE x.folder_id=fo.id AND x.deleted=0) n_files FROM cdb_fs_folder fo WHERE fo.deleted=0 AND '
        . ($folderId ? 'fo.parent_id=?' : 'fo.parent_id IS NULL') . ' ORDER BY fo.is_public DESC, fo.name', $folderId ? [$folderId] : [])->fetchAll(PDO::FETCH_ASSOC);
    $files = fs_q("SELECT f.*, v.version_no, v.size, v.mime, v.uploaded_at, v.id vid, CONCAT(u.fname,' ',u.lname) owner_name,
        (SELECT COUNT(*) FROM cdb_fs_share s WHERE s.file_id=f.id AND s.deleted=0 AND s.status='active') n_shares
        FROM cdb_fs_file f LEFT JOIN cdb_fs_file_version v ON v.id=f.current_version_id LEFT JOIN cdb_users u ON u.id=f.owner_id
        WHERE f.deleted=0 AND " . ($folderId ? 'f.folder_id=?' : 'f.folder_id IS NULL') . ' ORDER BY f.name', $folderId ? [$folderId] : [])->fetchAll(PDO::FETCH_ASSOC);
    if (!$c['full']) $files = array_values(array_filter($files, fn($f) => !fs_isHidden($f['name'], $hidden)));
    $versions = [];
    if ($files) {
        foreach (fs_q("SELECT v.*, CONCAT(u.fname,' ',u.lname) uploader FROM cdb_fs_file_version v LEFT JOIN cdb_users u ON u.id=v.uploaded_by WHERE v.file_id IN ("
            . implode(',', array_map(fn($f) => (int) $f['id'], $files)) . ') ORDER BY v.version_no DESC')->fetchAll(PDO::FETCH_ASSOC) as $v) $versions[(int) $v['file_id']][] = $v;
    }
    foreach ($files as &$f) {
        $f['versions'] = $versions[(int) $f['id']] ?? [];
        $fid = $f['folder_id'] ? (int) $f['folder_id'] : null;
        $f['can_change'] = fs_canChange((int) $f['owner_id'], $fid);
        $f['can_delete'] = fs_canChange((int) $f['owner_id'], $fid, 'delete');
        $f['can_share'] = fs_canShare($f);
    }
    unset($f);
    $d['files'] = $files;
    $d['canUpload'] = fs_can('upload') && (!$d['inPublic'] || fs_canChange(-1, $folderId));
    $d['canDownload'] = fs_can('download');
    [, $max] = fs_sizeRange((int) fs_settings()['max_upload_mb'], $c['perm'], $c['full']);
    $d['maxBytes'] = $max;
    $d['open'] = (int) ($_GET['open'] ?? 0);
    // Phone (views/sl/phone/FileSharing.php): the open file's share links and latest download attempts are on the same screen.
    require_once 'helpers/sl_phone.php';
    if ($d['open'] && sl_phoneView('FileSharing') !== '') {
        $st = FS_STATUS_SQL;
        $d['openShares'] = fs_q("SELECT s.*, ($st) eff, CASE WHEN s.type IN ('customer','staff') THEN (SELECT CONCAT(r.fname,' ',r.lname) FROM cdb_users r WHERE r.id=s.recipient) ELSE s.recipient END recipient_name,
            (SELECT CONCAT(x.fname,' ',x.lname) FROM cdb_users x WHERE x.id=s.revoked_by) revoker FROM cdb_fs_share s WHERE s.file_id=? AND s.deleted=0 ORDER BY s.id DESC LIMIT 50", [$d['open']])->fetchAll(PDO::FETCH_ASSOC);
        foreach ($d['openShares'] as &$s) { $s['url'] = fs_shareUrl($s['hash']); $s['can_edit'] = fs_canEditShare($s); }
        unset($s);
        $d['openLog'] = $canLogs ? fs_q("SELECT d.*, s.type, s.hash, CASE WHEN s.type IN ('customer','staff') THEN (SELECT CONCAT(r.fname,' ',r.lname) FROM cdb_users r WHERE r.id=s.recipient) ELSE s.recipient END recipient_name
            FROM cdb_fs_download d JOIN cdb_fs_share s ON s.id=d.share_id WHERE s.file_id=? ORDER BY d.id DESC LIMIT 20", [$d['open']])->fetchAll(PDO::FETCH_ASSOC) : [];
    }
    if (array_filter($files, fn($f) => $f['can_share'])) {
        $d['staff'] = array_map(fn($u) => ['id' => (int) $u['id'], 'name' => trim($u['fname'] . ' ' . $u['lname'])], fs_staff());
        $d['customers'] = array_map(fn($u) => ['id' => (int) $u['id'], 'name' => trim($u['fname'] . ' ' . $u['lname']) . ($u['locker'] ? ' · ' . $u['locker'] : '')], fs_customers());
    }
    if (!empty($_GET['shared'])) {
        $s = fs_share((int) $_GET['shared']);
        if ($s && fs_canEditShare($s)) $d['shared'] = $s + ['url' => fs_shareUrl($s['hash'])];
    }
    sl_render('FileSharing', ['id' => 'filesharing', 'title' => 'File Manager', 'board' => 'FileSharing'], $d);
    exit;
}

// ---- logs and reports -------------------------------------------------------
if (in_array($view, ['sharing', 'downloads', 'reports'], true)) {
    $f = fs_filters($_GET);
    if ($view === 'reports' && !$f['from'] && !$f['to']) { $f['from'] = date('Y-m-d', strtotime('-29 days')); $f['to'] = date('Y-m-d'); }
    $d['f'] = $f;
    $d['staffList'] = ($c['full'] || $c['audit']) ? array_map(fn($u) => ['id' => (int) $u['id'], 'name' => trim($u['fname'] . ' ' . $u['lname'])], fs_staff()) : [];
    $export = ($_GET['export'] ?? '') === 'csv';
    // Auditors see a shortened hash: the full one is the link itself.
    $showHash = fn($h) => $c['full'] || !$c['audit'] || fs_can('download') ? $h : substr($h, 0, 8) . '…';
    if ($view === 'sharing') {
        $rows = fs_shareRows($f);
        foreach ($rows as &$r) { $r['hash_shown'] = $showHash($r['hash']); $r['can_edit'] = fs_canEditShare($r); }
        unset($r);
        if ($export) fs_csv('file-shares', ['Hash', 'Name', 'Type', 'Recipient', 'Expiration', 'Download limit', 'Downloads', 'Password set', 'Sharer', 'Created', 'Updated', 'Status', 'Revoked reason'],
            array_map(fn($r) => [$r['hash_shown'], $r['file_name'], FS_TYPES[$r['type']] ?? $r['type'], $r['recipient_name'], $r['expires_at'] ?: 'Never', $r['download_limit'] ?? 'Unlimited', $r['downloads'],
                $r['password_hash'] ? 'Yes' : 'No', $r['sharer'], $r['created_at'], $r['updated_at'], $r['eff'], $r['revoked_reason']], $rows));
        $d['rows'] = $rows;
        $title = 'Manage Sharing';
    } elseif ($view === 'downloads') {
        $rows = fs_downloadRows($f);
        foreach ($rows as &$r) $r['hash_shown'] = $showHash($r['hash']);
        unset($r);
        if ($export) fs_csv('file-downloads', ['Hash', 'Name', 'Size', 'Expiration', 'Download limit', 'IP', 'Browser', 'Time', 'Outcome', 'Sharer'],
            array_map(fn($r) => [$r['hash_shown'], $r['file_name'], $r['size'] !== null ? fs_size($r['size']) : '', $r['expires_at'] ?: 'Never', $r['download_limit'] ?? 'Unlimited', $r['ip'], $r['browser'], $r['at'], FS_OUTCOMES[$r['outcome']] ?? $r['outcome'], $r['sharer']], $rows));
        $d['rows'] = $rows;
        $title = 'Manage Download';
    } else {
        $shares = fs_shareRows(['status' => '', 'pw' => '', 'hash' => '', 'outcome' => ''] + $f);
        $downloads = fs_downloadRows(['hash' => '', 'outcome' => ''] + $f, 20000);
        foreach ($downloads as &$r) $r['hash_shown'] = $showHash($r['hash']);
        unset($r);
        if ($export) fs_csv('file-sharing-report', ['Time', 'Hash', 'Name', 'Type', 'Outcome', 'IP', 'Browser', 'Sharer'],
            array_map(fn($r) => [$r['at'], $r['hash_shown'], $r['file_name'], FS_TYPES[$r['type']] ?? $r['type'], FS_OUTCOMES[$r['outcome']] ?? $r['outcome'], $r['ip'], $r['browser'], $r['sharer']], $downloads));
        $d['report'] = fs_report($shares, $downloads, $f['from'] ?: date('Y-m-d', strtotime('-29 days')), $f['to'] ?: date('Y-m-d'));
        $d['rows'] = $downloads;
        $title = 'File Sharing Reports';
    }
    sl_render('FileSharing', ['id' => 'filesharing', 'title' => $title, 'board' => 'FileSharing'], $d);
    exit;
}

// ---- settings ---------------------------------------------------------------
$d['tab'] = ($_GET['tab'] ?? '') === 'configuration' ? 'configuration' : 'general';
$d['staffList'] = array_map(fn($u) => ['id' => (int) $u['id'], 'name' => trim($u['fname'] . ' ' . $u['lname'])], fs_staff());
if ($d['tab'] === 'configuration') {
    $d['roles'] = fs_roles();
    $d['customers'] = array_map(fn($u) => ['id' => (int) $u['id'], 'name' => trim($u['fname'] . ' ' . $u['lname']) . ($u['locker'] ? ' · ' . $u['locker'] : '')], fs_customers());
    $d['perms'] = fs_q("SELECT p.*, CONCAT(u.fname,' ',u.lname) creator,
        CASE WHEN p.subject_type='role' THEN (SELECT role_name FROM cdb_user_roles r WHERE r.role_id=p.subject_id) ELSE (SELECT CONCAT(x.fname,' ',x.lname) FROM cdb_users x WHERE x.id=p.subject_id) END subject_name
        FROM cdb_fs_permission p LEFT JOIN cdb_users u ON u.id=p.created_by ORDER BY p.id DESC")->fetchAll(PDO::FETCH_ASSOC);
} else {
    $d['storage'] = fs_q('SELECT COUNT(*) n, COALESCE(SUM(size),0) bytes FROM cdb_fs_file_version WHERE purged=0')->fetch(PDO::FETCH_ASSOC);
}
sl_render('FileSharing', ['id' => 'filesharing', 'title' => 'File Sharing Settings', 'board' => 'FileSharing'], $d);
