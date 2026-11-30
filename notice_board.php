<?php
/**
 * Notice Board: list (search, date range, export), add a notice, view one (with who has read it),
 * download its file, delete. Admins manage; staff and clients read the notices meant for them.
 * Logic: helpers/notice_board.php. View: views/sl/pages/NoticeBoard.php.
 */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/rbac.php';
require_once 'helpers/notice_board.php';
sl_gate();

$uid = (int) $_SESSION['userid'];
$manage = nb_canManage();
$depts = nb_departments();
$flash = '';
$error = '';

// ---- writes ---------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!$manage) { header('Location: error403.php'); exit; }
    if (!cdp_csrf_validate_request()) { $error = 'Your session expired. Reload the page and try again.'; }
    elseif (($_POST['op'] ?? '') === 'delete') {
        nb_q('UPDATE cdb_notices SET deleted=1 WHERE id=?', [(int) ($_POST['id'] ?? 0)]);
        header('Location: notice_board.php?done=deleted');
        exit;
    } else {
        try {
            $id = nb_save($_POST, $_FILES['file'] ?? null, $uid);
            nb_publish($id, $uid, !empty($_POST['to_chat']), !empty($_POST['send']));
            header('Location: notice_board.php?id=' . $id . '&done=published');
            exit;
        } catch (DomainException $e) {
            $error = $e->getMessage();
        } catch (Throwable $e) {
            error_log('Notice save failed: ' . $e->getMessage());
            $error = 'The notice could not be saved. Please try again.';
        }
    }
}

// ---- attachment download --------------------------------------------------
if (isset($_GET['file'])) {
    $n = nb_q('SELECT * FROM cdb_notices WHERE id=? AND deleted=0', [(int) $_GET['file']])->fetch(PDO::FETCH_ASSOC);
    $path = $n && $n['file_key'] && preg_match('/^[a-f0-9]{40}$/', $n['file_key']) ? nb_fileDir() . '/' . $n['file_key'] : '';
    if (!$n || !nb_visible($n, $uid) || $path === '' || !is_file($path)) { header('Location: error403.php'); exit; }
    $inline = preg_match('~^(image/|application/pdf)~', (string) $n['file_mime']);
    header('Content-Type: ' . ($n['file_mime'] ?: 'application/octet-stream'));
    header('Content-Length: ' . filesize($path));
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . str_replace('"', '', $n['file_name']) . '"');
    readfile($path);
    exit;
}

// ---- list (and export) ----------------------------------------------------
$q = trim((string) ($_GET['q'] ?? ''));
$from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'] ?? '') ? $_GET['from'] : '';
$to = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'] ?? '') ? $_GET['to'] : '';
$where = 'n.deleted=0';
$args = [];
if ($q !== '') { $where .= ' AND (n.heading LIKE ? OR n.body LIKE ?)'; $args[] = "%$q%"; $args[] = "%$q%"; }
if ($from !== '') { $where .= ' AND n.created_at >= ?'; $args[] = $from . ' 00:00:00'; }
if ($to !== '') { $where .= ' AND n.created_at <= ?'; $args[] = $to . ' 23:59:59'; }
$all = nb_q("SELECT n.*, CONCAT(u.fname,' ',u.lname) author, (SELECT COUNT(*) FROM cdb_notice_reads r WHERE r.notice_id=n.id) reads_n,
    (SELECT 1 FROM cdb_notice_reads r WHERE r.notice_id=n.id AND r.user_id=?) mine_read
    FROM cdb_notices n LEFT JOIN cdb_users u ON u.id=n.created_by WHERE $where ORDER BY n.id DESC LIMIT 500", array_merge([$uid], $args))->fetchAll(PDO::FETCH_ASSOC);
$rows = array_values(array_filter($all, fn($n) => nb_visible($n, $uid)));

if (($_GET['export'] ?? '') === 'csv' && $manage) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="notices-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Notice', 'Date', 'To', 'By', 'Read by', 'Text']);
    foreach ($rows as $n) fputcsv($out, [$n['heading'], substr($n['created_at'], 0, 10), nb_toLabel($n, $depts), $n['author'], $n['reads_n'], nb_text($n['body'])]);
    exit;
}

$d = ['manage' => $manage, 'rows' => $rows, 'depts' => $depts, 'q' => $q, 'from' => $from, 'to' => $to, 'error' => $error,
    'flash' => ['published' => 'Notice published. Everyone it is for is being told.', 'deleted' => 'Notice deleted.'][$_GET['done'] ?? ''] ?? '',
    'mode' => 'list', 'post' => $error !== '' ? $_POST : []];

// ---- one notice -----------------------------------------------------------
if (isset($_GET['id'])) {
    $n = nb_q("SELECT n.*, CONCAT(u.fname,' ',u.lname) author FROM cdb_notices n LEFT JOIN cdb_users u ON u.id=n.created_by WHERE n.id=? AND n.deleted=0", [(int) $_GET['id']])->fetch(PDO::FETCH_ASSOC);
    if (!$n || !nb_visible($n, $uid)) { header('Location: notice_board.php'); exit; }
    nb_q('INSERT IGNORE INTO cdb_notice_reads(notice_id,user_id,read_at) VALUES(?,?,NOW())', [(int) $n['id'], $uid]);
    $d['mode'] = 'view';
    $d['n'] = $n;
    $d['to'] = nb_toLabel($n, $depts);
    if ($manage) {
        $targets = nb_targets($n);
        $read = nb_q("SELECT r.user_id, r.read_at, u.fname, u.lname, u.avatar FROM cdb_notice_reads r JOIN cdb_users u ON u.id=r.user_id WHERE r.notice_id=? ORDER BY r.read_at DESC", [(int) $n['id']])->fetchAll(PDO::FETCH_ASSOC);
        $d['readers'] = array_map(fn($r) => ['name' => trim($r['fname'] . ' ' . $r['lname']), 'avatar' => ic_avatar($r['avatar'] ?? ''), 'at' => $r['read_at']], $read);
        $d['targetN'] = count($targets);
        $d['readN'] = count(array_intersect($targets, array_map('intval', array_column($read, 'user_id'))));
    }
} elseif (isset($_GET['new']) || $error !== '') {
    if (!$manage) { header('Location: error403.php'); exit; }
    $d['mode'] = 'new';
    $d['staff'] = array_map(fn($u) => ['id' => (int) $u['id'], 'name' => trim($u['fname'] . ' ' . $u['lname']), 'dept' => (int) $u['userlevel']], nb_staff());
    $d['clients'] = array_map(fn($u) => ['id' => (int) $u['id'], 'name' => trim($u['fname'] . ' ' . $u['lname']) . ($u['locker'] ? ' · ' . $u['locker'] : '')], nb_clients());
}

sl_render('NoticeBoard', ['id' => 'noticeboard', 'title' => 'Notice Board', 'board' => 'NoticeBoard'], $d);
