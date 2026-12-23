<?php
/** T-DevHealth, Phone targets: goals nobody measured on a phone yet, and the server's own answer times (helpers/dev_metrics.php). $d = sl_phdPerfData(). */
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
require_once CDP_ROOT . '/views/sl/phone/_charts.php';
require_once __DIR__ . '/_dev.php';
$slPhone['nav'] = 'dev';
$slPhone['tab'] = 'Health';
$slPhone['scripts'][] = 'dataJs/sl/phone/charts.js';
$p = $d['page'];
$a = $d['ajax'];
$mark = (int) $d['mark'];
$ms = fn($v) => $v === null ? 'None' : ($v >= 1000 ? sl_num($v / 1000, 1) . ' s' : sl_dvxMs($v));
$tone = fn($v) => $v !== null && $v > $mark ? 'wn' : '';
$any = !empty($p['samples']) || !empty($a['samples']);
$days = $d['days'];
$name = fn($x, string $f) => date($f, strtotime((string) ($x['day'] ?? $x['d'] ?? 'now')));
?>
<?= sl_phoneChartCss() . sl_tabletTop('Health', 'Phone targets', sl_phDevMore('Full page') . (sl_phDevCan('metrics') ? '<a class="tbtn" href="' . h(sl_route('DevMetrics')) . '"><i class="ic i-activity" aria-hidden="true"></i>Metrics</a>' : '')) ?>
<main class="tc">
<?= sl_tdvTabs('health', 'phone') ?>
<?php if ($any): ?><?= sl_tabletTiles([['file', 'Usual page', $ms($p['p50']), 'note' => 'Half are faster'], ['clock', 'Slow page', $ms($p['p95']), 'note' => '95 of 100 are faster', 'tone' => $tone($p['p95'])], ['refresh', 'Usual button or list', $ms($a['p50']), 'note' => 'Half are faster'], ['clock', 'Slow button or list', $ms($a['p95']), 'note' => '95 of 100 are faster', 'tone' => $tone($a['p95'])]], true) ?><?php endif; ?>
<section class="g dv-st"><article class="pn clip s6"><div class="ph in"><h2>Targets on a phone</h2></div><div class="dv-l"><?php foreach ([['rocket', 'Open the app', '3 s or less'], ['refresh', 'Come back to it', '1 s or less'], ['bolt', 'A tap answers', '0.1 s or less'], ['layers', 'Open a saved tab', '0.3 s or less'], ['globe', 'First page on 4G', '2 s or less'], ['activity', 'Slow frames', 'Under 5% in a list of 1,000 parcels']] as [$i, $t, $s]) echo sl_tdvRow($i, $t, $s, '<span class="sl-pill plain">Not measured</span>'); ?></div></article>
<div class="col s6"><article class="pn pad"><div class="ph"><h2>Slowest 5% on the server</h2></div><?php if ($days && array_filter(array_column($days, 'p95'))): ?><?= sl_phoneSquareTable(['x' => array_map(fn($x) => $name($x, 'j'), $days), 'xl' => array_map(fn($x) => $name($x, 'j F'), $days), 'series' => [['Time', 2, array_column($days, 'p95')]], 'title' => 'Slowest 5% of answers each day', 'suf' => ' ms', 'avg' => true, 'last' => true, 'note' => 'Last ' . count($days) . ' days']) ?><?php else: ?><div class="none"><i class="ic i-activity" aria-hidden="true"></i><b><?= empty($d['cov']['enabled']) ? 'Recording is switched off' : 'Nothing recorded yet' ?></b></div><?php endif; ?></article>
<article class="pn pad"><div class="ph"><h2>Slowest pages</h2><?php if (sl_phDevCan('metrics')): ?><a class="lk" href="<?= h(sl_route('DevTraces')) ?>">Requests</a><?php endif; ?></div><?= $d['slow'] ? sl_phoneSquareRows(array_map(fn($r) => [$r['route'], (float) $r['p95'], '', $r['p95'] > $mark ? 1 : 3, $ms($r['p95'])], $d['slow'])) : '<div class="none"><b>None recorded</b></div>' ?></article>
<article class="pn clip"><div class="ph in"><h2>How it will be measured</h2></div><div class="dv-l"><?= sl_tdvRow('phone', 'Two older phones', 'One Android and one iPhone, with the installed app') . sl_tdvRow('refresh', '30 runs each', 'Phone, system and network written down') . sl_tdvRow('globe', 'A bad connection too', '400 kbps, then no signal') ?></div></article></div></section></main>
