<?php
/**
 * Data for file_access.php (who can open one file) and file_upload.php. Permissions stay in helpers/file_sharing.php:
 * the owner, the public folder administrator for public files, and full managers may look at a file's access.
 */
require_once CDP_ROOT . '/helpers/file_sharing.php';

/** May the signed-in person see and change who can open this file? */
function sl_fileAccessAllowed(?array $f): bool
{
    $c = fs_ctx();
    if (!$f || $c['client']) return false;
    if (!$c['full'] && fs_isHidden((string) $f['name'], fs_extList(fs_settings()['hidden_ext']))) return false;
    return $c['full'] || fs_canChange((int) $f['owner_id'], $f['folder_id'] ? (int) $f['folder_id'] : null, 'view');
}

function sl_fileAccessData(array $f): array
{
    require_once CDP_ROOT . '/helpers/rbac.php';
    $c = fs_ctx();
    $name = fn($id) => trim((string) fs_q("SELECT CONCAT(COALESCE(fname,''),' ',COALESCE(lname,'')) FROM cdb_users WHERE id=?", [(int) $id])->fetchColumn());
    // Staff who manage every file: administrators and roles holding the file_sharing permission.
    $fullRoles = [];
    foreach (fs_roles() as $rid => $label) {
        if (cdp_roleRankById($rid) < 1) continue;
        $p = cdp_resolveRolePermissions($rid);
        if (cdp_roleRankById($rid) >= 3 || !empty($p['is_wildcard']) || in_array('file_sharing', $p['allowed'], true)) $fullRoles[(int) $rid] = $label;
    }
    $count = fn(int $rid) => (int) fs_q('SELECT COUNT(*) FROM cdb_users WHERE active=1 AND userlevel=?', [$rid])->fetchColumn();
    $roles = [];
    foreach ($fullRoles as $rid => $label) if ($n = $count($rid)) $roles[] = ['name' => $label, 'n' => $n];
    $rows = [];
    $names = fs_roles();
    foreach (fs_q('SELECT * FROM cdb_fs_permission ORDER BY subject_type, id')->fetchAll(PDO::FETCH_ASSOC) as $p) {
        if ($p['subject_type'] === 'customer') continue;   // customers only see files shared with them
        if (!(int) $p['can_view'] && !(int) $p['can_download']) continue;
        $isRole = $p['subject_type'] === 'role';
        if ($isRole && isset($fullRoles[(int) $p['subject_id']])) continue;
        $can = array_keys(array_filter(['see it' => (int) $p['can_view'], 'download it' => (int) $p['can_download'], 'upload' => (int) $p['can_upload'], 'delete' => (int) $p['can_delete']]));
        $rows[] = ['name' => $isRole ? ($names[(int) $p['subject_id']] ?? 'Role') : ($name($p['subject_id']) ?: 'Staff member'), 'role' => $isRole, 'n' => $isRole ? $count((int) $p['subject_id']) : 1, 'can' => $can];
    }
    $st = fs_statusSql();
    $shares = fs_q("SELECT s.*, ($st) eff, CASE WHEN s.type IN ('customer','staff') THEN (SELECT CONCAT(r.fname,' ',r.lname) FROM cdb_users r WHERE r.id=s.recipient) ELSE s.recipient END recipient_name,
        (SELECT MAX(x.at) FROM cdb_fs_download x WHERE x.share_id=s.id AND x.outcome='ok') last_at
        FROM cdb_fs_share s WHERE s.file_id=? AND s.deleted=0 ORDER BY (s.status='active') DESC, s.id DESC LIMIT 100", [(int) $f['id']])->fetchAll(PDO::FETCH_ASSOC);
    foreach ($shares as &$s) $s['can_edit'] = fs_canEditShare($s);
    unset($s);
    $canShare = fs_canShare($f);
    $folder = $f['folder_id'] ? implode(' › ', array_column(fs_chain((int) $f['folder_id']), 'name')) : 'All files';
    return ['file' => $f, 'owner' => $name($f['owner_id']) ?: 'Unknown', 'mine' => (int) $f['owner_id'] === $c['uid'], 'folder' => $folder, 'roles' => $roles, 'rows' => $rows,
        'shares' => $shares, 'canShare' => $canShare, 'canSettings' => $c['admin'], 'canDownload' => fs_can('download'),
        'staff' => $canShare ? array_map(fn($u) => ['id' => (int) $u['id'], 'name' => trim($u['fname'] . ' ' . $u['lname'])], fs_staff()) : [],
        'customers' => $canShare ? array_map(fn($u) => ['id' => (int) $u['id'], 'name' => trim($u['fname'] . ' ' . $u['lname']) . ($u['locker'] ? ' · ' . $u['locker'] : '')], fs_customers()) : [],
        'back' => 'file_sharing.php?' . http_build_query(array_filter(['view' => 'manager', 'folder' => (int) $f['folder_id'] ?: null, 'open' => (int) $f['id']]))];
}

/** Folders the signed-in person may upload into: [id => "Rate cards › 2027"]; 0 = the top. */
function sl_fileUploadFolders(): array
{
    $all = [];
    foreach (fs_q('SELECT id, parent_id, name, is_public FROM cdb_fs_folder WHERE deleted=0 ORDER BY name')->fetchAll(PDO::FETCH_ASSOC) as $r) $all[(int) $r['id']] = $r;
    $out = [0 => 'All files (top)'];
    foreach ($all as $id => $r) {
        $path = []; $public = false; $at = $id;
        for ($i = 0; $at && isset($all[$at]) && $i < 30; $i++) { array_unshift($path, $all[$at]['name']); $public = $public || (int) $all[$at]['is_public']; $at = (int) $all[$at]['parent_id']; }
        if ($at) continue;   // a parent was deleted
        if ($public && !fs_canChange(-1, $id)) continue;
        $out[$id] = implode(' › ', $path);
    }
    asort($out);
    return $out;
}
