<?php
/**
 * Modules (developer console, section "modules"): switch business modules fully on or off.
 * Enforcement: helpers/sl_modules.php (nav, pages, AJAX, cron, API). Writes: ajax/sl/modules_ajax.php.
 * Access: assigned super admin (cdp_devCanUse) with the "modules" developer section; locked console -> unlock form.
 */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate();
require_once 'helpers/devops.php';
cdp_devRequireSection('modules');
require_once 'helpers/sl_modules.php';
require_once 'helpers/sl_nav.php';
require_once 'helpers/finance_switch.php';

$mods = sl_modules();
// Is the central guard wired (loader.php calls sl_moduleGuardRequest('any'))? Without it only pages that call sl_gate() are refused.
$central = sl_moduleCentralGuard();
$states = sl_moduleStates(true);
$changed = sl_moduleChanged();
$q = trim((string) ($_GET['q'] ?? ''));
$filter = in_array($_GET['filter'] ?? '', ['all', 'on', 'off'], true) ? $_GET['filter'] : 'all';
$groups = [];
$on = $switchable = $offN = 0;
$custOn = $custTotal = 0;
$skipJobs = [];
foreach ($mods as $id => $m) {
    $core_ = !empty($m['core']);
    $enabled = $core_ || $states[$id];
    $switchable += $core_ ? 0 : 1;
    $on += ($enabled && !$core_) ? 1 : 0;
    $offN += $enabled ? 0 : 1;
    if ($m['customer']) { $custTotal++; $custOn += $enabled ? 1 : 0; }
    $imp = sl_moduleImpact($id);
    if (!$enabled && $central) {
        foreach ($imp['jobs'] as $j) $skipJobs[] = basename($j, '.php');
    }
    if ($q !== '' && stripos($m['label'] . ' ' . $m['desc'], $q) === false) continue;
    if ($filter === 'on' && !$enabled) continue;
    if ($filter === 'off' && $enabled) continue;
    $tags = [];
    if ($imp['nav']) $tags[] = count($imp['nav']) . ' menu item' . (count($imp['nav']) === 1 ? '' : 's');
    if ($imp['pages']) $tags[] = count($imp['pages']) . ' page' . (count($imp['pages']) === 1 ? '' : 's');
    if ($imp['ajax']) $tags[] = count($imp['ajax']) . ' endpoint' . (count($imp['ajax']) === 1 ? '' : 's');
    if ($imp['jobs']) $tags[] = count($imp['jobs']) . ' scheduled job' . (count($imp['jobs']) === 1 ? '' : 's');
    if ($m['customer']) $tags[] = 'Customer portal';
    if ($m['api']) $tags[] = 'API';
    $pinned = $id === 'finance' && cdp_financePinnedByConfig();
    $many = fn(array $l, string $one, string $more) => count($l) . ' ' . (count($l) === 1 ? $one : $more);
    $close = array_filter([$imp['nav'] ? $many($imp['nav'], 'menu item', 'menu items') : '', $imp['pages'] ? $many($imp['pages'], 'page', 'pages') : '']);
    // Without the central guard only pages that ask it are refused, so do not promise more than that.
    $confirm = $enabled
        ? 'Switch off ' . $m['label'] . '?'
            . ($close && $central ? ' ' . implode(' and ', $close) . (count($imp['nav']) + count($imp['pages']) === 1 ? ' closes' : ' close') . ' for everyone.' : ' It leaves the menu for everyone.' . ($central ? '' : ' Some of its pages stay open.'))
            . ($m['customer'] ? ' Customers also stop seeing it.' : '')
            . ($imp['jobs'] && $central ? ' ' . $many($imp['jobs'], 'automatic job stops.', 'automatic jobs stop.') : '')
            . ' Nothing is deleted. You can switch it on again at any time.'
        : 'Switch ' . $m['label'] . ' on again? Everyone who had it gets it back.';
    $ch = $changed[$id] ?? null;
    $groups[$m['group']]['items'][] = [
        'id' => $id, 'name' => $m['label'], 'desc' => $m['desc'], 'tags' => $tags, 'on' => $enabled, 'core' => $core_, 'pinned' => $pinned,
        'confirm' => $confirm, 'imp' => $imp,
        'changed' => $ch && $ch['at'] ? ($enabled ? 'On' : 'Off') . ' since ' . sl_ago($ch['at']) . ($ch['by'] !== '' ? ' · ' . $ch['by'] : '') : ($core_ ? 'Always on' : 'On since install'),
    ];
}
$out = [];
foreach (sl_moduleGroups() as $k => $g) {
    if (empty($groups[$k])) continue;
    $n = count(array_filter($groups[$k]['items'], fn($i) => $i['on']));
    $out[] = $g + ['key' => $k, 'items' => $groups[$k]['items'], 'count' => $n . ' / ' . count($groups[$k]['items']) . ' on'];
}
$log = array_map(fn($r) => ['who' => (string) $r->actor_name, 'ini' => sl_initials((string) $r->actor_name), 'what' => (string) $r->summary, 'when' => sl_ago($r->created_at), 'at' => (string) $r->created_at, 'bad' => (string) $r->outcome !== 'ok'],
    sl_tableExists('cdb_activity_log') ? sl_rows("SELECT actor_name, summary, outcome, created_at FROM cdb_activity_log WHERE module = 'modules' ORDER BY id DESC LIMIT 8") : []);

sl_render('ModuleController', ['id' => 'devmod', 'title' => 'Modules', 'board' => 'ModuleController', 'theme' => 'dk dvx', 'styles' => ['assets/swiftlane/dev_theme.css']], [
    'groups' => $out, 'onCount' => $on, 'switchable' => $switchable, 'offCount' => $offN, 'onPct' => sl_pct($on, $switchable),
    'custOn' => $custOn, 'custTotal' => $custTotal, 'custPct' => sl_pct($custOn, $custTotal),
    'skipJobs' => array_values(array_unique($skipJobs)), 'log' => $log, 'q' => $q, 'filter' => $filter,
    'staffN' => (int) sl_scalar('SELECT COUNT(*) FROM cdb_users WHERE userlevel NOT IN (1) AND active = 1'),
    'custN' => (int) sl_scalar('SELECT COUNT(*) FROM cdb_users WHERE userlevel = 1 AND active = 1'),
    'filters' => [['f' => 'all', 'label' => 'All'], ['f' => 'on', 'label' => 'On'], ['f' => 'off', 'label' => 'Off']],
    'financePinned' => cdp_financePinnedByConfig(), 'central' => $central,
]);
