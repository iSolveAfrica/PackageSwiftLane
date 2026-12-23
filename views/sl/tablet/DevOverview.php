<?php
/** T-DevHealth: is the app well right now. $d = sl_dvxOverviewData(). Figures and services refresh through dataJs/sl/phone/dev.js. */
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
require_once CDP_ROOT . '/views/sl/data/phone_charts.php';
require_once CDP_ROOT . '/views/sl/phone/_charts.php';
require_once __DIR__ . '/_dev.php';
$slPhone['nav'] = 'dev';
$slPhone['tab'] = 'Health';
array_push($slPhone['scripts'], 'dataJs/sl/phone/dev.js', 'dataJs/sl/phone/charts.js');
$ok = $d['ok'] ?? [];
$kp = array_column($d['kpis'] ?? [], null, 'k');
$year = function_exists('cdp_reqmDaily') ? cdp_reqmDaily(sl_phoneDayGridDays()) : [];
$days = array_slice($year, -14);
$w24 = function_exists('cdp_reqmWindow') ? cdp_reqmWindow(time() - 86400, time() + 1) : ['n' => 0, 'p95' => null, 'err5' => 0];
$logs = fn(array $q) => !empty($ok['logs']) ? sl_route('DevLogs', $q) : '';
$metrics = !empty($ok['metrics']) ? sl_route('DevMetrics') : '';
$tiles = [
    ['uptime', ['activity', 'Working, 30 days', ($kp['uptime']['v'] ?? '—') . ($kp['uptime']['u'] ?? ''), 'note' => 'Answers without a server error', 'spark' => array_map(fn($x) => $x['has'] ? 100 - (float) $x['err_pct'] : 0, $days), 'href' => $metrics]],
    ['throughput', ['server', 'Requests a minute', $kp['throughput']['v'] ?? '—', 'note' => sl_num((int) $w24['n']) . ' in 24 hours', 'spark' => array_column($days, 'n'), 'href' => sl_phDevCan('metrics') ? sl_route('DevTraces') : '']],
    ['', ['gauge', 'Slowest 5%', $w24['p95'] !== null ? sl_dvxMs($w24['p95']) : '—', 'note' => $w24['p95'] !== null ? 'or longer, last 24 hours' : 'Nothing recorded yet', 'spark' => array_map(fn($x) => (float) $x['p95'], $days), 'href' => $metrics]],
    ['errors', ['alert', 'Errors, 24 hours', ($kp['errors']['v'] ?? '—') . ($kp['errors']['u'] ?? ''), 'note' => sl_num((int) $w24['err5']) . ' of ' . sl_num((int) $w24['n']) . ' requests', 'tone' => $w24['err5'] ? 'dn' : '', 'spark' => array_column($days, 'err5'), 'href' => $logs(['level' => 'ERROR', 'window' => 1440])]],
];
$hours = [];
foreach (sl_phDevSeries('24h')['points'] ?? [] as $i => $p) { // half hours, two to a square
    $k = intdiv($i, 2);
    $hours[$k] ??= ['l' => substr((string) $p['label'], 0, 2), 'xl' => $p['label'], 'n' => 0, 'p' => 0];
    $hours[$k]['n'] += (int) $p['n'];
    $hours[$k]['p'] = max($hours[$k]['p'], (float) $p['p95']);
}
$any = array_sum(array_column($hours, 'n')) > 0;
$dot = ['ok' => '', 'warn' => ' w', 'bad' => ' b'];
$status = $d['status'] ?? [];
usort($status, fn($a, $b) => (['bad' => 0, 'warn' => 1, 'ok' => 2, 'idle' => 3][$a['cls']] ?? 4) <=> (['bad' => 0, 'warn' => 1, 'ok' => 2, 'idle' => 3][$b['cls']] ?? 4));
foreach ($status as &$s) if ($s['key'] === 'ai') $s['name'] = 'Mr. GEE';
unset($s);
$srv = $d['srv'] ?? [];
$tone = fn($p) => $p >= 90 ? 'r1' : ($p >= 75 ? '' : 'g1');
$meters = [];
if (($srv['cpu_pct'] ?? null) !== null) $meters[] = ['Processor', $srv['cpu_pct'], (int) $srv['cores'] . ' cores'];
if (($srv['mem_pct'] ?? null) !== null) $meters[] = ['Memory', $srv['mem_pct'], sl_devBytes($srv['mem_used']) . ' of ' . sl_devBytes($srv['mem_total'])];
if (($srv['disk_pct'] ?? null) !== null) $meters[] = ['Disk', $srv['disk_pct'], sl_devBytes($srv['disk_free']) . ' free'];
$slow = function_exists('cdp_reqmRoutes') ? array_values(array_filter(cdp_reqmRoutes(time() - 86400, time() + 1, 'slow', 6), fn($r) => $r['p95'] !== null)) : [];
$sev = ['critical' => ['High', 'overdue'], 'warning' => ['Medium', 'pending'], 'info' => ['Low', 'plain']];
$env = (string) (sl_dvxOverride('env_name') ?? ((defined('CDP_DISPLAY_ERRORS') && CDP_DISPLAY_ERRORS) ? 'Development' : 'Production'));
$last = $d['deploys'][0] ?? null;
$full = [['icon' => 'warehouse', 'label' => 'My workspace', 'href' => sl_route('Workspace')], ['icon' => 'search', 'label' => 'Search', 'href' => sl_route('LockerSearch')]];
if (!empty($ok['services'])) array_unshift($full, ['icon' => 'server', 'label' => 'All services', 'href' => sl_route('DevServices')]);
?>
<?= sl_phoneChartCss() . sl_tabletTop('Health', trim($env . ' · ' . ($d['host'] ?? ''), ' ·') . ($last && $last['at'] !== '' ? ' · code changed ' . $last['at'] : ''), sl_phoneMore($full) . (!empty($ok['alerts']) ? sl_tabletIcon('bell', 'Open alerts', sl_route('DevAlerts'), '', (int) ($d['alertsOpen'] ?? 0)) : '')) ?>
<main class="tc" data-ph-dev="overview" data-ph-ajax="<?= h($d['ajax'] ?? 'ajax/sl/dev_observe_ajax.php') ?>">
<?= sl_tdvTabs('health', 'now') ?>
<?php if (empty($d['cov']['rows'])): ?><div class="note info"><i class="ic i-info" aria-hidden="true"></i><span>No requests recorded yet. Figures appear as the site is used.</span></div><?php endif; ?>
<div class="kps"><?php foreach ($tiles as [$k, $t]) echo $k !== '' ? str_replace('<b>', '<b data-ph-kpi="' . $k . '">', sl_tabletTile($t)) : sl_tabletTile($t); ?></div>
<section class="g">
<article class="pn pad s8 dv-req"><div class="ph"><h2>Requests</h2></div>
<?php if ($any): ?><?= sl_phoneSquareTable(['x' => array_column($hours, 'l'), 'xl' => array_column($hours, 'xl'), 'series' => [['Requests', 1, array_column($hours, 'n')]], 'title' => 'Requests an hour', 'note' => 'Since ' . $hours[0]['xl']]) ?>
<h3>Slowest 5% of answers</h3><?= sl_phoneSquareTable(['x' => array_column($hours, 'l'), 'xl' => array_column($hours, 'xl'), 'series' => [['Time', 2, array_column($hours, 'p')]], 'title' => 'Response time each hour in milliseconds', 'suf' => ' ms', 'avg' => true, 'last' => true]) ?><?php endif; ?>
<?php if (array_sum(array_column($year, 'n'))): ?><h3>Requests each day</h3><?= sl_phoneDayGrid(['title' => 'Requests', 'series' => [['Requests', 1, array_map(fn($x) => (int) $x['n'], $year)]]], false, true) ?>
<?php else: ?><div class="none"><i class="ic i-activity" aria-hidden="true"></i><b>No request recorded yet</b></div><?php endif; ?></article>
<article class="pn s4 clip dv-sv"><div class="ph in"><h2>Services</h2><?php if (!empty($ok['services'])): ?><a class="lk" href="<?= h(sl_route('DevServices')) ?>">All</a><?php endif; ?></div><div class="dv-l<?= count($status) > 8 ? ' two' : '' ?>">
<?php foreach ($status as $s): $href = !empty($ok['services']) ? $s['href'] : ''; $tag = $href !== '' ? 'a' : 'div'; ?>
<<?= $tag ?> class="lr"<?= $href !== '' ? ' data-tb-pane href="' . h($href) . '" aria-label="' . h($s['name'] . ', ' . $s['st']) . '"' : '' ?>><span class="gi"><i class="ic <?= h($s['icon']) ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h($s['name']) ?></b><small data-ph-svc-sub="<?= h($s['key']) ?>"><?= h($s['sub'] ?: $s['tech']) ?></small></span><span class="sl-pill <?= h(sl_phDevPill($s['cls'])) ?>" data-ph-svc="<?= h($s['key']) ?>"><?= h($s['st']) ?></span></<?= $tag ?>>
<?php endforeach; ?></div></article>
</section>
<section class="g">
<?php if ($meters): ?><article class="pn pad s4 p6"><div class="ph"><h2>The server</h2><?php if (sl_phDevCan('infrastructure')): ?><a class="lk" href="<?= h(sl_route('DevInfrastructure')) ?>">Open</a><?php endif; ?></div>
<?php foreach ($meters as [$t, $p, $s]): ?><div class="dv-mt"><div class="rowx"><span><?= h($t) ?></span><small><?= h($s) ?></small><b class="push"><?= h(sl_num($p, 0)) ?>%</b></div><div class="bar"><i class="<?= $tone($p) ?>" style="width:<?= (int) min(100, max(2, $p)) ?>%"></i></div></div><?php endforeach; ?></article><?php endif; ?>
<article class="pn pad s4 p6"><div class="ph"><h2>Slow pages</h2><?php if (sl_phDevCan('metrics')): ?><a class="lk" href="<?= h(sl_route('DevTraces')) ?>">Requests</a><?php endif; ?></div>
<?= $slow ? sl_phoneSquareRows(array_map(fn($r) => [$r['route'], $r['p95'], $logs(['source' => 'requests', 'q' => $r['route'], 'window' => 1440]), 2, sl_dvxMs($r['p95'])], $slow)) : '<div class="none"><b>Nothing recorded yet</b></div>' ?></article>
<article class="pn clip s4 p12"><div class="ph in"><h2>Needs a look</h2><?php if (!empty($ok['alerts'])): ?><a class="lk" href="<?= h(sl_route('DevAlerts')) ?>">All alerts</a><?php endif; ?></div><div class="dv-l">
<?php foreach (array_slice($d['alerts'] ?? [], 0, 5) as $a): [$w, $c] = $sev[$a['sev']] ?? ['Low', 'plain']; ?><?= sl_tdvRow('alert', $a['t'], $a['s'] . ' · ' . $a['at'], '<span class="sl-pill ' . $c . '">' . $w . '</span>', !empty($ok['alerts']) ? sl_route('DevAlerts', ['alert' => $a['id']]) : '') ?><?php endforeach; ?>
<?php if (empty($d['alerts'])): ?><?= sl_tdvRow('check', 'No open alert', 'Nothing needs you now') ?><?php endif; ?>
<?php foreach (array_slice($d['deploys'] ?? [], 0, 2) as $dp): ?><?= sl_tdvRow('rocket', $dp['t'], trim($dp['s'] . ($dp['at'] !== '' ? ' · ' . $dp['at'] : ''), ' ·'), '', !empty($ok['deployments']) ? $dp['href'] : '') ?><?php endforeach; ?>
</div></article>
</section>
</main>
