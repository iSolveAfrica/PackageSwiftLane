<?php
/** Data for the Log Center on a phone (views/sl/phone/LogCenter.php): the same logs, queries and rights as the web page. */
require_once CDP_ROOT . '/helpers/log_intel.php';
require_once CDP_ROOT . '/helpers/log_intel_system.php';

function sl_logPhoneData($user, array $allowed): array
{
    $uid = (int) $_SESSION['userid'];
    $src = (is_string($_GET['tab'] ?? null) ? $_GET['tab'] : '');
    if (!in_array($src, $allowed, true)) $src = in_array('system', $allowed, true) ? 'system' : $allowed[0];
    $range = in_array($_GET['range'] ?? '', ['24h', '7d', '30d'], true) ? $_GET['range'] : '24h';
    $asked = isset($_GET['q']);
    $q = $asked ? trim(mb_substr((string) $_GET['q'], 0, 2000)) : ($src === 'system' ? 'level:err' : '');
    $page = max(1, min(200, (int) ($_GET['page'] ?? 1)));
    $out = ['src' => $src, 'range' => $range, 'q' => $q, 'page' => $page, 'ready' => li_sourceReady($src), 'res' => null, 'chart' => null, 'groups' => null, 'alert' => null, 'alerts' => [],
        'sources' => [], 'ai' => li_aiAvailable($user), 'per' => 30];
    foreach ($allowed as $k) $out['sources'][$k] = li_source($k)['label'];
    if (!$out['ready']) return $out;
    $opts = ['range' => $range, 'page' => $page, 'per' => $out['per']];
    $out['res'] = li_run($src, $q, $opts);
    $filter = trim((string) (preg_split('/\s*\|\s*/', $q)[0] ?? ''));
    if ($src !== 'staff' && $page === 1) {
        $c = li_run($src, trim($filter . ' | timechart span=' . ($range === '24h' ? '1h' : '1d')), ['range' => $range]);
        if (!empty($c['ok']) && !empty($c['chart']['series'][0])) $out['chart'] = ['labels' => $c['chart']['labels'], 'data' => $c['chart']['series'][0]['data'], 'sum' => (int) $c['chart']['series'][0]['sum']];
    }
    // The first look at the system log: the same errors counted once.
    if ($src === 'system' && !$asked && $page === 1) {
        [$a, $b] = li_window($opts);
        $out['groups'] = array_values(array_filter(li_systemGroups($a, $b, 40), fn($g) => $g['level'] === 'err'));
    }
    if ($src === 'system') {
        foreach (li_savedQueries($uid, 'system') as $s) if ($s['mine'] && $s['q'] === 'level:err' && $s['alert'] && $s['alert']['threshold'] === 10 && $s['alert']['window'] === '1h') $out['alert'] = $s['id'];
        $out['alerts'] = array_values(array_filter(li_recentAlerts($user, 5), fn($x) => strtotime((string) $x['at']) > time() - 86400));
    }
    return $out;
}

/** Icon of one line, by what it is about. */
function sl_logIcon(array $r, string $src): string
{
    if ($src === 'messages') return ($r['channel'] ?? '') === 'email' ? 'mail' : 'message';
    if ($src === 'staff') return 'user';
    if ($src === 'activity') return ['auth' => 'key', 'security' => 'shield', 'system' => 'cog', 'reports' => 'file'][$r['module'] ?? ''] ?? 'activity';
    return ($r['level'] ?? '') === 'err' ? 'alert' : (($r['level'] ?? '') === 'warn' ? 'info' : 'file');
}
