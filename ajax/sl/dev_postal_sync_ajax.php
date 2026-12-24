<?php
/**
 * Developer console: postal tracking numbers from main (Deployments > Database). helpers/postal_sync.php.
 *   ps_db       read main's database directly (read-only session; the credentials are used for this one
 *               read and are never stored, logged or sent back)
 *   ps_file     read an uploaded file: main's .sql / .sql.gz dump, or a .csv of the export query
 *   ps_discard  drop the staged comparison
 *   ps_apply    write the staged comparison (password re-entered): adds missing postal numbers and fills
 *               blank fields only, in one transaction, every change logged
 *   ps_undo     take a run back (password re-entered)
 * Gate: CSRF on POST (require_login), view_developer and the "deployments" AND "database" developer
 * sections (sl_ghCan), not in demo mode. Every action goes to cdb_activity_log (no host names or files).
 */
require_once __DIR__ . '/../../loader.php';
require_once __DIR__ . '/../../helpers/ajax_guard.php';
require_once __DIR__ . '/../../helpers/sl_view.php';
require_once __DIR__ . '/../../helpers/activity_log.php';
require_once __DIR__ . '/../../helpers/dev_github.php';
require_once __DIR__ . '/../../helpers/postal_sync.php';
require_login();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    sl_json(['success' => false, 'message' => 'POST required'], 405);
}
require_permission('view_developer');
require_protected('developer');
if (!sl_ghCan($user, 'deployments') || !sl_ghCan($user, 'database')) {
    sl_json(['success' => false, 'message' => 'You do not have access to the database tools'], 403);
}
if (CDP_APP_MODE_DEMO === true) {
    sl_json(['success' => false, 'message' => 'Demo mode: database tools are disabled'], 403);
}
@set_time_limit(900);
$actor = (int) $_SESSION['userid'];
// a long read must not hold the PHP session: the user's other pages keep working meanwhile
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
// a POST larger than post_max_size arrives with no fields at all
if (!$_POST && !$_FILES && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    $msg = 'The file is larger than the server allows (' . sl_dbBytes(sl_dbUploadLimit()) . '). Use the CSV export or the database connection instead.';
    sl_json(['success' => false, 'message' => $msg, 'errors' => ['file' => $msg]], 413);
}
$op = (string) ($_POST['op'] ?? '');
$audit = function (string $action, string $label, string $summary, string $outcome = 'success', array $meta = []) {
    cdp_activityLog(['module' => 'developer', 'action' => 'developer.postal_' . $action, 'action_label' => $label, 'verb' => 'update', 'outcome' => $outcome,
        'summary' => $summary, 'entity_type' => 'database', 'entity_label' => CDP_DB_NAME, 'meta' => $meta]);
};
$reauth = function () use ($actor, $audit) {
    $wait = sl_dbReauthWait($actor);
    if ($wait > 0) sl_json(['success' => false, 'message' => 'Too many wrong passwords. Try again in ' . ceil($wait / 60) . ' minutes.'], 429);
    if (!sl_dbReauthCheck($actor, (string) ($_POST['password'] ?? ''))) {
        $audit('reauth', 'Postal sync: wrong password', 'Password re-entry failed for the postal number tool', 'denied');
        sl_json(['success' => false, 'message' => 'Password is not correct', 'errors' => ['password' => 'Password is not correct']], 422);
    }
};
$n = fn($v) => number_format((int) $v);
$pl = fn($v, string $one, string $many) => number_format((int) $v) . ' ' . ((int) $v === 1 ? $one : $many);
/** Summary line of a report, for messages and the activity log. */
$say = function (array $r) use ($pl): string {
    return $pl($r['matched'] ?? 0, 'shipment', 'shipments') . ' matched by Swift number; ' . $pl($r['add'] ?? 0, 'postal number', 'postal numbers') . ' to add to '
        . $pl($r['addShipments'] ?? 0, 'shipment', 'shipments') . '; ' . $pl(($r['fillPurchase'] ?? 0) + ($r['fillLegacy'] ?? 0), 'blank field', 'blank fields') . ' to fill';
};

try {
    $pdo = sl_dbPdo();
    sl_psEnsure($pdo);
} catch (Throwable $e) {
    sl_json(['success' => false, 'message' => 'Database: ' . $e->getMessage()], 500);
}
/** A staged run of this user, or a 404. */
$ownRun = function (array $statuses) use ($pdo, $actor): array {
    $st = $pdo->prepare('SELECT * FROM cdb_postal_sync_runs WHERE id = ? AND status IN (' . implode(',', array_fill(0, count($statuses), '?')) . ')');
    $st->execute(array_merge([(int) ($_POST['run'] ?? 0)], $statuses));
    $run = $st->fetch(PDO::FETCH_ASSOC);
    if (!$run || ((int) $run['user_id'] !== $actor && in_array('staged', $statuses, true))) {
        sl_json(['success' => false, 'message' => 'That comparison is no longer available. Read main again.'], 404);
    }
    return $run;
};
/** Load a source into a new run, compare it, keep it staged. */
$busy = fn() => sl_json(['success' => false, 'message' => 'Another postal number read or update is running. Try again in a minute.'], 409);
$stage = function (string $source, string $label, callable $read) use ($pdo, $actor, $audit, $say, $busy) {
    if (!sl_psLock($pdo)) $busy();
    $run = sl_psBegin($pdo, $actor, $source, $label);
    try {
        $kept = $read($run);
        if ($kept === 0) {
            $pdo->prepare("UPDATE cdb_postal_sync_runs SET status = 'discarded' WHERE id = ?")->execute([$run]);
            sl_psTidy($pdo);
            sl_psUnlock($pdo);
            sl_json(['success' => false, 'message' => 'No postal or purchase tracking numbers were found in that source.'], 422);
        }
        $rep = sl_psRun($pdo, $run);
        $pdo->prepare("UPDATE cdb_postal_sync_runs SET status = 'staged', rows_n = ?, report = ? WHERE id = ?")->execute([$kept, json_encode($rep), $run]);
    } catch (Throwable $e) {
        try { $pdo->prepare("UPDATE cdb_postal_sync_runs SET status = 'discarded' WHERE id = ?")->execute([$run]); sl_psTidy($pdo); } catch (Throwable $e2) { /* keep the first error */ }
        sl_psUnlock($pdo);
        $audit('read', 'Postal sync: read failed', 'Reading main for postal numbers failed (' . $source . ')', 'failure');
        sl_json(['success' => false, 'message' => $e instanceof RuntimeException ? $e->getMessage() : 'Reading failed: ' . $e->getMessage()], 422);
    }
    sl_psUnlock($pdo);
    $audit('read', 'Postal sync: compared main with this database', 'Read ' . number_format($kept) . ' tracking values from main (' . $source . '): ' . $say($rep), 'success', ['run' => $run]);
    sl_json(['success' => true, 'message' => 'Compared: ' . $say($rep) . '. Check the preview, then apply.', 'reload' => true]);
};

switch ($op) {
    case 'ps_db':
        $c = ['host' => $_POST['host'] ?? '', 'port' => $_POST['port'] ?? 3306, 'database' => $_POST['database'] ?? '', 'username' => $_POST['username'] ?? '', 'password' => $_POST['main_password'] ?? ''];
        $label = 'main database ' . preg_replace('/[^A-Za-z0-9_$\-]/', '', (string) $c['database']);
        $stage('database', $label, fn(int $run) => sl_psReadMainDb($pdo, $run, $c));
        break;

    case 'ps_file':
        $f = $_FILES['file'] ?? null;
        if (!$f || !is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $f['tmp_name'])) {
            $code = (int) ($f['error'] ?? UPLOAD_ERR_NO_FILE);
            $msg = in_array($code, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? 'The file is larger than the server allows (' . sl_dbBytes(sl_dbUploadLimit()) . '). Use the CSV export or the database connection instead.' : 'Choose a .csv, .sql or .sql.gz file.';
            sl_json(['success' => false, 'message' => $msg, 'errors' => ['file' => $msg]], 422);
        }
        $name = basename((string) $f['name']);
        $tmp = (string) $f['tmp_name'];
        $head = (string) file_get_contents($tmp, false, null, 0, 8192);
        if (preg_match('/\.sql\.gz$/i', $name)) {
            if (substr($head, 0, 2) !== "\x1f\x8b") sl_json(['success' => false, 'message' => 'That file is not gzip data.', 'errors' => ['file' => 'Not gzip']], 422);
            // the gzip trailer holds the unpacked size (mod 4 GB): refuse what would unpack beyond the cap
            $fh = fopen($tmp, 'rb'); fseek($fh, -4, SEEK_END); $isize = (int) (unpack('V', (string) fread($fh, 4))[1] ?? 0); fclose($fh);
            if ($isize > sl_dbGzipCap() || (int) $f['size'] > 4 * 1024 * 1024 * 1024 - 1) sl_json(['success' => false, 'message' => 'That .sql.gz unpacks to more than ' . sl_dbBytes(sl_dbGzipCap()) . '. Use the CSV export or the database connection instead.', 'errors' => ['file' => 'Too large unpacked']], 422);
            $stage('dump', 'dump file', fn(int $run) => sl_psReadDump($pdo, $run, $tmp, true));
        } elseif (preg_match('/\.sql$/i', $name)) {
            if (strpos($head, "\0") !== false) sl_json(['success' => false, 'message' => 'That file is not a text SQL dump.', 'errors' => ['file' => 'Not SQL text']], 422);
            $stage('dump', 'dump file', fn(int $run) => sl_psReadDump($pdo, $run, $tmp, false));
        } elseif (preg_match('/\.(csv|txt)$/i', $name)) {
            if (strpos($head, "\0") !== false) sl_json(['success' => false, 'message' => 'That file is not a text CSV.', 'errors' => ['file' => 'Not text']], 422);
            $stage('csv', 'CSV export', fn(int $run) => sl_psReadCsv($pdo, $run, $tmp));
        } else {
            sl_json(['success' => false, 'message' => 'Only .csv, .sql and .sql.gz files are accepted.', 'errors' => ['file' => '.csv, .sql or .sql.gz']], 422);
        }
        break;

    case 'ps_discard':
        $run = $ownRun(['staged']);
        $pdo->prepare("UPDATE cdb_postal_sync_runs SET status = 'discarded' WHERE id = ?")->execute([(int) $run['id']]);
        sl_psTidy($pdo);
        sl_json(['success' => true, 'message' => 'Comparison discarded', 'reload' => true]);
        break;

    case 'ps_apply':
        $reauth();
        $run = $ownRun(['staged']);
        if (!sl_psLock($pdo)) $busy();
        try {
            // compared again now: this database may have changed since the preview
            $rep = sl_psRun($pdo, (int) $run['id'], true, $actor);
        } catch (Throwable $e) {
            sl_psUnlock($pdo);
            $audit('apply', 'Postal sync: apply failed', 'Applying postal numbers from main failed; nothing was changed', 'failure', ['run' => (int) $run['id']]);
            sl_json(['success' => false, 'message' => 'Nothing was changed: ' . $e->getMessage()], 500);
        }
        sl_psUnlock($pdo);
        $pdo->prepare('UPDATE cdb_postal_sync_runs SET report = ? WHERE id = ?')->execute([json_encode($rep), (int) $run['id']]);
        $a = $rep['applied'] ?? ['postal' => 0, 'fields' => 0];
        $msg = 'Added ' . $pl($a['postal'], 'postal number', 'postal numbers') . ' and filled ' . $pl($a['fields'], 'blank field', 'blank fields') . ' (run #' . (int) $run['id'] . '; it can be undone below).';
        $audit('apply', 'Postal sync: postal numbers from main applied', $msg, 'success', ['run' => (int) $run['id'], 'postal' => (int) $a['postal'], 'fields' => (int) $a['fields']]);
        sl_json(['success' => true, 'message' => $msg, 'reload' => true]);
        break;

    case 'ps_undo':
        $reauth();
        $run = $ownRun(['applied']);
        if (!sl_psLock($pdo)) $busy();
        try {
            $u = sl_psUndo($pdo, (int) $run['id']);
        } catch (Throwable $e) {
            sl_psUnlock($pdo);
            sl_json(['success' => false, 'message' => 'Nothing was changed: ' . $e->getMessage()], 500);
        }
        sl_psUnlock($pdo);
        $msg = 'Run #' . (int) $run['id'] . ' undone: removed ' . $pl($u['postal'], 'postal number', 'postal numbers') . ' and cleared ' . $pl($u['fields'], 'field', 'fields') . ' it had filled (values changed since were kept).';
        $audit('undo', 'Postal sync: run undone', $msg, 'success', ['run' => (int) $run['id']]);
        sl_json(['success' => true, 'message' => $msg, 'reload' => true]);
        break;

    default:
        sl_json(['success' => false, 'message' => 'Unknown action'], 400);
}
