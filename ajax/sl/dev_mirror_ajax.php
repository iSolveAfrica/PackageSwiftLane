<?php
/**
 * Developer console: Live mirror (helpers/live_mirror.php, page dev_mirror.php).
 *   lm_save   save + test live's database connection (password sealed, never shown or logged); refreshes the plan
 *   lm_plan   refresh the table plan from live
 *   lm_on     switch on (password): holds customer messages, first run backs up, then every 15 minutes
 *   lm_off    switch off (the hold on customer messages stays: live's customers are still here)
 *   lm_release let messages to customers go out again (password)
 *   lm_run    run now (password), in the background
 *   lm_final  final sync, then switch off (password), in the background
 *   lm_table  keep a table as staging's own, mirror it, or back to the default rule
 *   lm_forget forget live's connection (and switch off)
 * Gate: CSRF (require_login), view_developer, "deployments" AND "database" developer sections, not demo mode.
 * Changes need the console owner (the mirror rewrites customers in cdb_users). Every action is audited.
 */
require_once __DIR__ . '/../../loader.php';
require_once __DIR__ . '/../../helpers/ajax_guard.php';
require_once __DIR__ . '/../../helpers/sl_view.php';
require_once __DIR__ . '/../../helpers/activity_log.php';
require_once __DIR__ . '/../../helpers/dev_github.php';
require_once __DIR__ . '/../../helpers/dev_access.php';
require_once __DIR__ . '/../../helpers/after_response.php';
require_once __DIR__ . '/../../helpers/live_mirror.php';
require_login();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') sl_json(['success' => false, 'message' => 'POST required'], 405);
require_permission('view_developer');
require_protected('developer');
if (!sl_ghCan($user, 'deployments') || !sl_ghCan($user, 'database')) sl_json(['success' => false, 'message' => 'You do not have access to the database tools'], 403);
if (CDP_APP_MODE_DEMO === true) sl_json(['success' => false, 'message' => 'Demo mode: database tools are disabled'], 403);
@set_time_limit(300);
$actor = (int) $_SESSION['userid'];
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
$op = (string) ($_POST['op'] ?? '');
$audit = function (string $action, string $label, string $summary, string $outcome = 'success') {
    cdp_activityLog(['module' => 'developer', 'action' => 'developer.mirror_' . $action, 'action_label' => $label, 'verb' => 'update', 'outcome' => $outcome,
        'summary' => $summary, 'entity_type' => 'database', 'entity_label' => CDP_DB_NAME]);
};
$owner = function () use ($user) {
    if (!cdp_devIsOwner($user)) sl_json(['success' => false, 'message' => 'Only the console owner can change the live mirror (it rewrites customer accounts).'], 403);
};
$reauth = function () use ($actor, $audit) {
    $wait = sl_dbReauthWait($actor);
    if ($wait > 0) sl_json(['success' => false, 'message' => 'Too many wrong passwords. Try again in ' . ceil($wait / 60) . ' minutes.'], 429);
    if (!sl_dbReauthCheck($actor, (string) ($_POST['password'] ?? ''))) {
        $audit('reauth', 'Live mirror: wrong password', 'Password re-entry failed for the live mirror', 'denied');
        sl_json(['success' => false, 'message' => 'Password is not correct', 'errors' => ['password' => 'Password is not correct']], 422);
    }
};
/** Run in the background after the answer is sent (the page shows it as running). */
$background = function (string $trigger) use ($actor) {
    cdp_afterResponse(function () use ($trigger, $actor) {
        ignore_user_abort(true);
        @set_time_limit(3000);
        try { sl_lmRun($trigger, $actor); } catch (Throwable $e) { error_log('[live mirror] ' . $e->getMessage()); }
    });
};
/** The mirror stops itself when this address changes, so it must be the real one. */
$needAddress = function () {
    $addr = sl_lmAppUrl();
    if ($addr === '' || preg_match('/(^|\.)example\.(com|org|net)(\/|$|:)/', $addr)) {
        sl_json(['success' => false, 'message' => 'Set this site\'s real address first (CDP_APP_URL in config/config.php, or the site address in Settings): the mirror switches itself off when that address changes at the move.'], 422);
    }
    return $addr;
};
$planNow = function (array $s, PDO $here, PDO $live): array {
    $plan = sl_lmPlan($here, $live, $s);
    sl_lmPlanPut($plan);
    return array_count_values(array_column($plan, 'action'));
};
$say = fn(array $c) => number_format($c['mirror'] ?? 0) . ' tables will follow live, ' . number_format($c['keep'] ?? 0) . ' stay staging\'s own'
    . (!empty($c['blocked']) ? ', ' . $c['blocked'] . ' cannot be mirrored (see why)' : '') . (!empty($c['live']) ? ', ' . $c['live'] . ' only on live' : '') . '.';

try {
    $here = sl_dbPdo();
    sl_lmEnsure($here);
    $s = sl_lmState();
    switch ($op) {
        case 'lm_save':
            $owner();
            $reauth();
            if (sl_ghEncrypt('x') === null) sl_json(['success' => false, 'message' => 'This server cannot seal the password: set CDP_APP_KEY in config/config.php or create the private folder outside the web root (swiftlane_private).'], 422);
            $pass = (string) ($_POST['main_password'] ?? '');
            $c = ['host' => trim((string) ($_POST['host'] ?? '')), 'port' => (int) ($_POST['port'] ?? 3306), 'database' => trim((string) ($_POST['database'] ?? '')), 'username' => trim((string) ($_POST['username'] ?? ''))];
            if ($pass === '' && $s['pass'] !== '' && $c['database'] === $s['database'] && $c['username'] === $s['username']
                && strtolower($c['host']) === strtolower((string) $s['host']) && $c['port'] === (int) $s['port']) $pass = (string) sl_ghDecrypt($s['pass']);
            try {
                $live = sl_lmConnect($c + ['password' => $pass], $here);
            } catch (RuntimeException $e) {
                sl_json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            $s = array_merge($s, $c, ['pass' => $pass !== '' ? (string) sl_ghEncrypt($pass) : '']);
            sl_lmSave($s);
            $counts = $planNow($s, $here, $live);
            $audit('save', 'Live mirror: connection saved', 'Saved and tested live\'s database connection (database ' . $c['database'] . ')');
            sl_json(['success' => true, 'reload' => true, 'message' => 'Connected to live. ' . $say($counts)]);

        case 'lm_plan':
            $live = sl_lmConnectSaved($s, $here);
            $counts = $planNow($s, $here, $live);
            sl_json(['success' => true, 'reload' => true, 'message' => $say($counts)]);

        case 'lm_on':
            $owner();
            $reauth();
            sl_lmConnectSaved($s, $here);
            $needAddress();
            $stop = trim((string) ($_POST['stop_at'] ?? ''));
            if ($stop !== '' && (!strtotime($stop) || strtotime($stop) <= time())) sl_json(['success' => false, 'message' => 'The stop time must be in the future.', 'errors' => ['stop_at' => 'Must be in the future']], 422);
            $s = array_merge($s, ['enabled' => true, 'appUrl' => sl_lmAppUrl(), 'siteUrl' => sl_lmSiteUrl(), 'enabledAt' => date('Y-m-d H:i:s'), 'enabledBy' => $actor,
                'stopAt' => $stop !== '' ? date('Y-m-d H:i', strtotime($stop)) : '', 'needBackup' => true, 'stopped' => '', 'moved' => '',
                // staff here now stay staff here, whatever live's copy of the same ids says later
                'staff' => array_map('intval', array_keys(sl_lmStaffIds($here, $s)))]);
            sl_lmSave($s);
            sl_lmSetHold(true, $actor);
            $audit('on', 'Live mirror switched on', 'Staging now follows live\'s database every 15 minutes; messages to customers are held');
            $background('manual');
            sl_json(['success' => true, 'reload' => true, 'message' => 'Switched on. A full backup is taken, then the first run starts now (a few minutes); refresh to follow it.']);

        case 'lm_off':
            $owner();
            sl_lmStop('Switched off on the page', $actor);
            $audit('off', 'Live mirror switched off', 'The live mirror was switched off; messages to customers stay held');
            sl_json(['success' => true, 'reload' => true, 'message' => 'Switched off. Messages to live\'s customers stay held while their data is here.']);

        case 'lm_release':
            $owner();
            $reauth();
            if ($s['enabled']) sl_json(['success' => false, 'message' => 'Switch the mirror off first.'], 409);
            sl_lmSetHold(false, $actor);
            $audit('release', 'Live mirror: messages released', 'Messages to customers go out from this site again');
            sl_json(['success' => true, 'reload' => true, 'message' => 'Messages to customers go out from this site again.']);

        case 'lm_run':
        case 'lm_final':
            $owner();
            $reauth();
            if (($why = sl_lmMovedWhy($s)) !== '') {
                sl_json(['success' => false, 'message' => 'This copy has been moved (' . $why . '). The mirror never writes over it now; switch it on again only if this is still staging.'], 409);
            }
            sl_lmConnectSaved($s, $here);
            if (!$s['enabled']) $needAddress();
            if (!$s['enabled']) {
                // a one-off run while off still replaces staging's rows: hold customer messages and keep staff as they are now
                $s['needBackup'] = true;
                if (empty($s['appUrl'])) { $s['appUrl'] = sl_lmAppUrl(); $s['siteUrl'] = sl_lmSiteUrl(); }
                $s['staff'] = array_values(array_unique(array_merge(array_map('intval', (array) ($s['staff'] ?? [])), array_map('intval', array_keys(sl_lmStaffIds($here, $s))))));
                sl_lmSave($s);
                sl_lmSetHold(true, $actor);
            }
            $audit($op === 'lm_final' ? 'final' : 'run', $op === 'lm_final' ? 'Live mirror: final sync' : 'Live mirror: run now', $op === 'lm_final' ? 'Final sync from live, then the mirror switches off' : 'Ran the live mirror by hand');
            $background($op === 'lm_final' ? 'final' : 'manual');
            sl_json(['success' => true, 'reload' => true, 'message' => $op === 'lm_final' ? 'Final sync started. The mirror switches itself off when it finishes.' : 'Started. Refresh in a minute to see the result.']);

        case 'lm_table':
            $owner();
            $t = (string) ($_POST['table'] ?? '');
            $to = (string) ($_POST['to'] ?? '');
            if (!preg_match('/^[A-Za-z0-9_$]{1,64}$/', $t) || !in_array($to, ['keep', 'mirror', 'default'], true)) sl_json(['success' => false, 'message' => 'Unknown table or choice'], 422);
            if ($to === 'mirror' && (sl_lmKeepReason($t) !== '' || preg_match('/^(cdb_api_|cdb_wa_)/', $t))) {
                sl_json(['success' => false, 'message' => 'This table holds this site\'s own keys, sign-ins, roles, queues or console data, so it always stays staging\'s own.'], 422);
            }
            if ($to === 'default') unset($s['tables'][$t]); else $s['tables'][$t] = $to;
            sl_lmSave($s);
            // show the choice at once; the next run or "Refresh plan" checks the table against live
            $pg = sl_lmPlanGet();
            if (in_array($pg['tables'][$t]['action'] ?? '', ['keep', 'mirror'], true)) {
                $keep = sl_lmKeepReason($t);
                $isKeep = $to === 'keep' || ($to === 'default' && $keep !== '');
                $pg['tables'][$t]['action'] = $isKeep ? 'keep' : 'mirror';
                $pg['tables'][$t]['why'] = $isKeep ? ($to === 'keep' ? 'kept: set on this page' : 'kept: ' . $keep) : 'follows live (refresh the plan to check it)';
                cdp_opsSettingSet('live_mirror', 'plan', json_encode($pg, JSON_INVALID_UTF8_SUBSTITUTE));
            }
            $audit('table', 'Live mirror: table rule', "$t: " . ($to === 'default' ? 'default rule' : $to));
            sl_json(['success' => true, 'reload' => true, 'message' => $t . ': ' . ($to === 'keep' ? 'stays staging\'s own' : ($to === 'mirror' ? 'follows live' : 'back to the default rule')) . '.']);

        case 'lm_forget':
            $owner();
            sl_lmStop('Connection forgotten', $actor);
            $s = sl_lmState();
            $s = array_merge($s, ['pass' => '', 'database' => '', 'username' => '']);
            sl_lmSave($s);
            cdp_opsSettingSet('live_mirror', 'plan', '');
            $audit('forget', 'Live mirror: connection forgotten', 'Removed the saved connection to live\'s database');
            sl_json(['success' => true, 'reload' => true, 'message' => 'Live\'s connection was removed from this server.']);
    }
    sl_json(['success' => false, 'message' => 'Unknown action'], 400);
} catch (RuntimeException $e) {
    sl_json(['success' => false, 'message' => $e->getMessage()], 422);
} catch (Throwable $e) {
    error_log('[live mirror] ' . $e->getMessage());
    sl_json(['success' => false, 'message' => 'The live mirror could not do that: ' . mb_substr($e->getMessage(), 0, 200)], 500);
}
