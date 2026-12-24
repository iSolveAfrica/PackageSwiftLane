<?php
/**
 * Log Center endpoint (log_center.php, dataJs/sl/log_center.js).
 *
 * POST (CSRF) action=…, source=activity|messages|system|staff, plus:
 *   query       q, range, from, to, page, per, saved_id     → li_run()
 *   facets      q, range, from, to                         → top values of key fields
 *   kpis        range, from, to                            → stat tiles vs previous period
 *   anomalies   range, from, to                            → automatic findings
 *   detail      id                                         → one row in full + related trail
 *   trace       type, id                                   → a record's trail across activity and messages
 *   saved | save_query | delete_query                      → the query library
 *   alerts                                                 → recent saved-query alerts
 *   overview                                               → every allowed source: tiles + top findings
 *   staff_scorecards | staff_heatmap | staff_mix | staff_person (uid)
 *   system_groups | system_cron
 *   ai_translate (question) | ai_ask (question, history) | ai_analyze (q, focus) | ai_explain (id) | ai_history
 * GET action=export&source=…&q=…&range=… → CSV of the query (admins only, like every export).
 * Replies JSON {ok, …} or {ok:false, error}.
 */
require_once __DIR__ . '/../../loader.php';
require_once CDP_ROOT . '/helpers/ajax_guard.php';
require_once CDP_ROOT . '/helpers/sl_view.php';
require_once CDP_ROOT . '/helpers/log_intel.php';

new Core(); // the app's time zone: log lines are stamped in it, so the window has to be too
$user = new User();
require_login();
$user->cdp_getUserPermissions();
header('Cache-Control: private, no-store');

$action = preg_replace('/[^a-z_]/', '', strtolower((string) ($_REQUEST['action'] ?? '')));
$source = preg_replace('/[^a-z]/', '', strtolower((string) ($_REQUEST['source'] ?? 'activity')));
$uid = (int) ($user->uid ?? ($_SESSION['userid'] ?? 0));
$allowed = li_allowedSources($user);
$isGet = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'GET';

$reply = function (array $data, int $status = 200) {
    sl_json($data, $status);
};
$fail = function (string $msg, int $status = 400) use ($reply) {
    $reply(['ok' => false, 'error' => $msg], $status);
};

if (!$allowed) {
    $fail('You do not have access to any log.', 403);
}
$writes = ['save_query', 'delete_query', 'ai_translate', 'ai_ask', 'ai_analyze', 'ai_explain'];
if (!in_array($action, $writes, true) && $action !== 'export') {
    // Reads: keep them out of the audit trail (the auto-logger would record every POST).
    $GLOBALS['cdp_activity_logged'] = true;
}
if ($isGet && $action !== 'export') {
    $fail('Use POST.', 405);
}
$needsSource = !in_array($action, ['overview', 'alerts', 'trace'], true);
if ($needsSource && !($source === 'all' && $action === 'ai_ask') && !in_array($source, $allowed, true)) {
    $fail('You do not have access to this log.', 403);
}

$opts = [
    'range' => in_array((string) ($_REQUEST['range'] ?? ''), array_merge(array_keys(li_ranges()), ['custom']), true) ? (string) $_REQUEST['range'] : '7d',
    'from' => mb_substr((string) ($_REQUEST['from'] ?? ''), 0, 25),
    'to' => mb_substr((string) ($_REQUEST['to'] ?? ''), 0, 25),
    'page' => max(1, (int) ($_REQUEST['page'] ?? 1)),
    'per' => max(10, min(200, (int) ($_REQUEST['per'] ?? 50))),
];
$q = mb_substr((string) ($_REQUEST['q'] ?? ''), 0, 2000);
[$wSince, $wUntil] = li_window($opts);

$aiGate = function () use ($user, $fail) {
    if (!li_aiAvailable($user)) {
        $fail('Mr. GEE is not switched on for this account (Tools › Mr. GEE).', 403);
    }
    $hits = array_filter((array) ($_SESSION['li_ai_hits'] ?? []), fn($t) => $t > time() - 300);
    if (count($hits) >= 20) {
        $fail('Please wait a few minutes before asking Mr. GEE again.', 429);
    }
    $hits[] = time();
    $_SESSION['li_ai_hits'] = $hits;
    @set_time_limit(300);
};

try {
    switch ($action) {
        case 'query':
            $res = li_run($source, $q, $opts);
            if (!empty($_REQUEST['saved_id'])) {
                li_touchQuery((int) $_REQUEST['saved_id']);
            }
            $reply($res + ['ok' => false], !empty($res['ok']) ? 200 : 422);

        case 'facets':
            $reply(['ok' => true, 'facets' => li_facets($source, $q, $opts)]);

        case 'kpis':
            $reply(['ok' => true, 'kpis' => li_kpis($source, $opts)]);

        case 'anomalies':
            $reply(['ok' => true, 'anomalies' => li_anomalies($source, $opts)]);

        case 'detail':
            if ($source === 'system') {
                require_once CDP_ROOT . '/helpers/log_intel_system.php';
                $row = li_systemDetail((string) ($_REQUEST['id'] ?? ''), max($wSince, time() - 90 * 86400), $wUntil);
                $row ? $reply(['ok' => true, 'source' => 'system', 'row' => $row]) : $fail('That line is no longer in the log window.', 404);
            }
            if ($source === 'staff') {
                require_once CDP_ROOT . '/helpers/log_intel_staff.php';
                [$u, $day] = array_pad(explode(':', (string) ($_REQUEST['id'] ?? ''), 2), 2, '');
                $d = cdp_spDay((int) $u, $day);
                if (!$d || !in_array((int) $u, li_staffIds(), true)) {
                    $fail('That day could not be loaded.', 404);
                }
                $segs = [];
                foreach ($d['segments'] as $s) {
                    $segs[] = ['type' => $s['type'], 'start' => date('H:i', $s['start']), 'end' => date('H:i', $s['end']), 'minutes' => (int) round(($s['end'] - $s['start']) / 60),
                        'actions' => array_map(fn($a) => ['at' => date('H:i', $a['at']), 'label' => $a['label'] ?? '', 'ref' => $a['ref'] ?? ''], array_slice($s['actions'] ?? [], 0, 40))];
                }
                unset($d['segments'], $d['packages_created'], $d['packages_edited']);
                $reply(['ok' => true, 'source' => 'staff', 'row' => $d, 'segments' => $segs]);
            }
            $reply(li_detail($source, (int) ($_REQUEST['id'] ?? 0)));

        case 'trace':
            if (!in_array('activity', $allowed, true) && !in_array('messages', $allowed, true)) {
                $fail('You do not have access to this trail.', 403);
            }
            $trail = li_trace(preg_replace('/[^a-z_]/', '', (string) ($_REQUEST['type'] ?? '')), mb_substr((string) ($_REQUEST['id'] ?? ''), 0, 64));
            $trail = array_values(array_filter($trail, fn($t) => in_array($t['src'], $allowed, true)));
            $reply(['ok' => true, 'trail' => $trail]);

        case 'saved':
            $reply(['ok' => true, 'library' => li_library($source), 'saved' => li_savedQueries($uid, $source)]);

        case 'save_query':
            $th = trim((string) ($_POST['threshold'] ?? ''));
            $r = li_saveQuery($uid, $source, (string) ($_POST['name'] ?? ''), $q, !empty($_POST['shared']), $th === '' ? null : max(1, (int) $th), (string) ($_POST['window'] ?? '1h'), (int) ($_POST['id'] ?? 0));
            if (!empty($r['ok'])) {
                cdp_activityLog(['module' => 'reports', 'action' => 'log_query_save', 'label' => 'Saved a log query', 'verb' => 'create', 'outcome' => 'success',
                    'summary' => 'Saved log query "' . mb_substr((string) ($_POST['name'] ?? ''), 0, 80) . '" (' . $source . ')', 'entity_type' => 'log_query']);
            }
            $reply($r + ['saved' => li_savedQueries($uid, $source)], !empty($r['ok']) ? 200 : 422);

        case 'delete_query':
            $r = li_deleteQuery($uid, (int) ($_POST['id'] ?? 0), (bool) $user->cdp_hasPermission('superadmin'));
            if (!empty($r['ok'])) {
                cdp_activityLog(['module' => 'reports', 'action' => 'log_query_delete', 'label' => 'Deleted a log query', 'verb' => 'delete', 'outcome' => 'success', 'summary' => 'Deleted saved log query #' . (int) ($_POST['id'] ?? 0), 'entity_type' => 'log_query', 'entity_id' => (int) ($_POST['id'] ?? 0)]);
            }
            $reply($r + ['saved' => li_savedQueries($uid, $source)], !empty($r['ok']) ? 200 : 403);

        case 'alerts':
            $reply(['ok' => true, 'alerts' => li_recentAlerts($user, 30)]);

        case 'overview':
            $out = [];
            foreach ($allowed as $s) {
                $out[] = ['source' => $s, 'label' => li_source($s)['label'], 'ready' => li_sourceReady($s), 'kpis' => li_sourceReady($s) ? array_slice(li_kpis($s, $opts), 0, 4) : [],
                    'anomalies' => li_sourceReady($s) ? array_slice(li_anomalies($s, $opts), 0, 6) : []];
            }
            $reply(['ok' => true, 'sources' => $out, 'alerts' => li_recentAlerts($user, 8)]);

        case 'staff_scorecards':
            require_once CDP_ROOT . '/helpers/log_intel_staff.php';
            $reply(['ok' => true] + li_staffScorecards($wSince, $wUntil));

        case 'staff_heatmap':
            require_once CDP_ROOT . '/helpers/log_intel_staff.php';
            $reply(['ok' => true] + li_staffHeatmap($wSince, $wUntil, (int) ($_REQUEST['uid'] ?? 0)));

        case 'staff_mix':
            require_once CDP_ROOT . '/helpers/log_intel_staff.php';
            $reply(['ok' => true] + li_staffModuleMix($wSince, $wUntil));

        case 'staff_person':
            require_once CDP_ROOT . '/helpers/log_intel_staff.php';
            $reply(li_staffPerson((int) ($_REQUEST['uid'] ?? 0), $wSince, $wUntil));

        case 'system_groups':
            require_once CDP_ROOT . '/helpers/log_intel_system.php';
            $reply(['ok' => true, 'groups' => li_systemGroups($wSince, $wUntil, 40)]);

        case 'system_cron':
            require_once CDP_ROOT . '/helpers/log_intel_system.php';
            $reply(['ok' => true, 'cron' => li_systemCron($wSince, $wUntil)]);

        case 'ai_translate':
            $aiGate();
            $question = trim(mb_substr((string) ($_POST['question'] ?? ''), 0, 800));
            if (mb_strlen($question) < 3) $fail('Type what you want to find.', 422);
            $GLOBALS['cdp_activity_logged'] = true;
            $reply(li_aiTranslate($source, $question, $opts));

        case 'ai_ask':
            $aiGate();
            $question = trim(mb_substr((string) ($_POST['question'] ?? ''), 0, 1500));
            if (mb_strlen($question) < 3) $fail('Type a question about the logs.', 422);
            $hist = json_decode((string) ($_POST['history'] ?? '[]'), true);
            $hist = is_array($hist) ? array_slice($hist, -4) : [];
            cdp_activityLog(['module' => 'reports', 'action' => 'log_ai_ask', 'label' => 'Asked Mr. GEE about logs', 'verb' => 'other', 'outcome' => 'success',
                'summary' => 'Asked the logs (' . $source . '): ' . mb_substr($question, 0, 200), 'entity_type' => 'log_ai']);
            $reply(li_aiAsk($user, $source, $question, $opts, $hist));

        case 'ai_analyze':
            $aiGate();
            $GLOBALS['cdp_activity_logged'] = true;
            $reply(li_aiAnalyze($user, $source, $q, $opts, trim(mb_substr((string) ($_POST['focus'] ?? ''), 0, 400))));

        case 'ai_explain':
            $aiGate();
            $GLOBALS['cdp_activity_logged'] = true;
            if ($source === 'system') {
                require_once CDP_ROOT . '/helpers/log_intel_system.php';
                $row = li_systemDetail((string) ($_POST['id'] ?? ''), max($wSince, time() - 90 * 86400), $wUntil);
                if (!$row) $fail('That line is no longer in the log window.', 404);
                $reply(li_aiExplain($user, 'system', ['row' => $row]));
            }
            $d = li_detail($source, (int) ($_POST['id'] ?? 0));
            if (empty($d['ok'])) $fail($d['error'] ?? 'Not found.', 404);
            unset($d['related']);
            $reply(li_aiExplain($user, $source, $d));

        case 'ai_history':
            $reply(['ok' => true, 'available' => li_aiAvailable($user), 'history' => li_aiHistory($uid, $source)]);

        case 'export':
            require_once CDP_ROOT . '/helpers/export_guard.php';
            if (!cdp_canExportData()) {
                $fail('Exports are limited to administrators.', 403);
            }
            $res = li_run($source, $q, $opts + ['export' => true]);
            if (empty($res['ok'])) {
                $fail($res['error'] ?? 'The query failed.', 422);
            }
            cdp_activityLog(['module' => 'reports', 'action' => 'log_export', 'label' => 'Exported logs', 'verb' => 'export', 'outcome' => 'success',
                'summary' => 'Exported ' . count($res['rows']) . ' ' . $source . ' log rows' . ($q !== '' ? ' for "' . mb_substr($q, 0, 120) . '"' : ''), 'entity_type' => 'log_export']);
            li_csv($res, 'logs-' . $source . '-' . date('Ymd-His') . '.csv');
            exit;
    }
    $fail('Unknown action.', 400);
} catch (Throwable $e) {
    error_log('log_center_ajax ' . $action . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    $fail('Something went wrong loading the logs. The error was recorded.', 500);
}
