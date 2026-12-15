<?php
/**
 * Developer console › Database & migrations: run the SQL migrations in migrations/ (and uploaded .sql
 * migrations) with a click, see what is applied, pending, changed or failed, and reach the database
 * import / backups (Deployments › Database). Logic: helpers/dev_migrations.php. View: views/sl/pages/DevDatabase.php.
 * Gate: view_developer, assigned super admin, the owner-only "database" developer section. Running,
 * uploading and "run all" need the password once per sign-in (sl_dbUnlock, up to 8 hours); nothing runs in demo mode.
 */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate('view_developer');
require_once 'helpers/dev_github.php';
require_once 'helpers/database_import.php';
require_once 'helpers/activity_log.php';
require_once 'helpers/dev_migrations.php';
sl_ghPageGate($user, 'database');

$uid = (int) $_SESSION['userid'];
$flash = $_SESSION['dmg_flash'] ?? null;
unset($_SESSION['dmg_flash']);
$audit = function (string $action, string $summary, string $outcome = 'success', array $meta = []) {
    if (function_exists('cdp_activityLog')) cdp_activityLog(['module' => 'developer', 'action' => 'developer.migration_' . $action, 'action_label' => 'Migration ' . str_replace('_', ' ', $action), 'verb' => 'update', 'outcome' => $outcome,
        'summary' => $summary, 'entity_type' => 'database', 'entity_label' => CDP_DB_NAME, 'meta' => $meta]);
};
$done = function (bool $ok, string $msg) { $_SESSION['dmg_flash'] = ['ok' => $ok, 'message' => $msg]; header('Location: dev_database.php' . (isset($_GET['show']) ? '?show=' . rawurlencode((string) $_GET['show']) : ''), true, 303); exit; };

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!cdp_csrf_validate_request()) $done(false, 'Your page expired. Reload and try again.');
    if (defined('CDP_APP_MODE_DEMO') && CDP_APP_MODE_DEMO === true) $done(false, 'Demo mode: migrations are disabled.');
    $op = (string) ($_POST['op'] ?? '');
    $name = preg_replace('/[^A-Za-z0-9_.-]/', '', (string) ($_POST['name'] ?? ''));
    if ($op === 'lock') { sl_dbLock(); $audit('lock', 'Locked the database tools'); $done(true, 'Locked. Your password is needed again to run migrations.'); }
    // The password is asked once per sign-in ("unlock"); after that, runs and uploads go straight through.
    if ($op === 'unlock' || (in_array($op, ['run', 'run_all', 'upload'], true) && !sl_dbUnlockedUntil($uid))) {
        if ($wait = sl_dbReauthWait($uid)) $done(false, 'Too many wrong passwords. Try again in ' . ceil($wait / 60) . ' minutes.');
        if (!sl_dbReauthCheck($uid, (string) ($_POST['password'] ?? ''))) { $audit($op, 'Wrong password for a migration action', 'denied'); $done(false, 'That password is not correct.'); }
        sl_dbUnlock($uid);
        $audit('unlock', 'Unlocked the database tools for this sign-in');
        if ($op === 'unlock') $done(true, 'Unlocked. You can run migrations without your password until ' . date('H:i', sl_dbUnlockedUntil($uid)) . ' or until you sign out.');
    }
    session_write_close();
    @set_time_limit(1800);
    try {
        switch ($op) {
            case 'private_create':
                $rep = sl_ghPrivateReport();
                $okDir = array_values(array_filter($rep, fn($r) => $r['problem'] === ''));
                $audit('private_folder', $okDir ? 'Private folder ready' : 'Private folder could not be created', $okDir ? 'success' : 'failure');
                session_start();
                $done((bool) $okDir, $okDir ? 'Private folder ready: backups and uploads are stored in ' . $okDir[0]['path'] . ' (outside the web root).' : 'No location could be used. See the reasons below and create the folder by hand.');
            case 'run':
                $r = dmg_run($name, $uid, !empty($_POST['backup']));
                $audit('run', ($r['ok'] ? 'Ran ' : 'Failed ') . $name . ' (job #' . (int) ($r['job'] ?? 0) . ')', $r['ok'] ? 'success' : 'failure');
                session_start();
                $done($r['ok'], $r['message']);
            case 'run_all':
                $pending = array_values(array_filter(dmg_list(), fn($f) => $f['status'] === 'pending'));
                if (!$pending) { session_start(); $done(true, 'Nothing to run: no pending migrations.'); }
                $ran = []; $first = true; $msg = '';
                foreach ($pending as $f) {
                    $r = dmg_run($f['name'], $uid, $first && !empty($_POST['backup']));
                    $first = false;
                    if (!$r['ok']) { $msg = $r['message']; break; }
                    $ran[] = $f['name'];
                }
                $audit('run_all', 'Ran ' . count($ran) . ' of ' . count($pending) . ' pending migrations', $msg ? 'failure' : 'success', ['ran' => $ran]);
                session_start();
                $done($msg === '', $msg === '' ? count($ran) . ' migration(s) applied: ' . implode(', ', $ran) . '.' : count($ran) . ' applied, then stopped. ' . $msg);
            case 'mark':
                $reason = trim((string) ($_POST['reason'] ?? ''));
                if ($reason === '') { session_start(); $done(false, 'Give a reason for marking it applied.'); }
                $r = dmg_mark($name, $uid, $reason);
                $audit('mark', 'Marked ' . $name . ' applied: ' . $reason);
                session_start();
                $done($r['ok'], $r['message']);
            case 'upload':
                $r = dmg_upload($_FILES['file'] ?? []);
                $audit('upload', $r['ok'] ? 'Uploaded migration ' . $r['name'] : 'Upload refused: ' . $r['message'], $r['ok'] ? 'success' : 'failure');
                session_start();
                $done($r['ok'], $r['message']);
            case 'delete':
                $r = dmg_deleteUpload($name);
                $audit('delete', $r['message'], $r['ok'] ? 'success' : 'failure');
                session_start();
                $done($r['ok'], $r['message']);
            default:
                session_start();
                $done(false, 'Unknown action.');
        }
    } catch (Throwable $e) {
        error_log('Migrations: ' . $e->getMessage());
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        $done(false, 'The action failed: ' . mb_strimwidth($e->getMessage(), 0, 300, '…'));
    }
}

$files = dmg_list();
$show = preg_replace('/[^A-Za-z0-9_.-]/', '', (string) ($_GET['show'] ?? ''));
$preview = $show !== '' && isset($files[$show]) ? mb_substr((string) file_get_contents($files[$show]['path']), 0, 200000) : null;
$d = ['files' => $files, 'flash' => $flash, 'show' => $show, 'preview' => $preview, 'jobs' => array_values(array_filter(sl_dbJobs(30), fn($j) => in_array($j->kind, ['migration', 'backup'], true))),
    'privateOk' => sl_dbBackupDir() !== '', 'privateDir' => sl_ghPrivateDir(), 'privateReport' => sl_ghPrivateDir() === '' ? sl_ghPrivateReport() : [], 'wait' => sl_dbReauthWait($uid), 'unlockedUntil' => sl_dbUnlockedUntil($uid), 'demo' => defined('CDP_APP_MODE_DEMO') && CDP_APP_MODE_DEMO === true, 'db' => CDP_DB_NAME];
sl_render('DevDatabase', ['id' => 'devdb', 'title' => 'Database & migrations', 'board' => 'DevDatabase', 'theme' => 'dk dvx', 'styles' => ['assets/swiftlane/dev_theme.css'], 'scripts' => []], $d);
