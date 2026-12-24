<?php
/** M-DataCenter: quotes, bookings, volume and routes. $d: views/sl/data/data_center.php. Money only while Finance is on. */
require_once CDP_ROOT . '/views/sl/data/phone_admin.php';
require_once __DIR__ . '/_l.php';
$slPhone['nav'] = 'staff';
$slPhone['tab'] = 'Operations';
$k = [];
foreach ($d['kpis'] as $x) $k[$x['id']] = $x;
$last = count($d['months']) - 1;
$q = (int) $d['mQuotes'][$last]; $b = (int) $d['mBook'][$last];
$air = array_sum($d['mAir']); $sea = sl_moduleEnabled('sea') ? array_sum($d['mSea']) : 0; $road = array_sum($d['mRoad']);
$tot = $air + $sea + $road;
$pc = fn($n) => $tot ? round($n / $tot * 100) : 0;
$vol = [['Air', $pc($air), $pc($air) . '%']];
if (sl_moduleEnabled('sea')) $vol[] = ['Sea', $pc($sea), $pc($sea) . '%'];
if ($road) $vol[] = ['Road', $pc($road), $pc($road) . '%'];
$lanes = array_values(array_filter($d['lanes'], fn($l) => $l[0] !== '' && $l[0] !== 'Unknown'));
$waiting = 0; $claims = 0;
foreach ($d['exc'] as $x) { if ($x[0] === 'Road quotes waiting') $waiting = (int) $x[1]; if ($x[0] === 'Open claims') $claims = (int) $x[1]; }
$c = $d['care'];
$periods = [7 => '7 days', 30 => '30 days', 90 => '90 days', 365 => 'Year'];
$mix = array_filter(['air' => $d['mix']['Air'], 'sea' => sl_moduleEnabled('sea') ? $d['mix']['Sea'] : 0, 'by road' => $d['mix']['Road']]);
$delta = fn($x) => $x['delta'] === null ? '' : ($x['delta'] >= 0 ? '+' : '') . round($x['delta']) . '% on the ' . $d['days'] . ' days before';
?>
<?= sl_lTop('Data centre', 'Updated ' . $d['updated'], pa_isManager() ? 'admin_operations.php' : sl_route('Main'), [sl_deskPage('masterview') !== '' ? ['icon' => 'gauge', 'label' => 'Master report', 'href' => 'master_report.php'] : [], sl_deskPage('execdash') !== '' ? ['icon' => 'chart', 'label' => 'Executive dashboard', 'href' => sl_deskPage('execdash')] : []]) ?>
<main class="mx-body">
<?php if (array_filter($d['mQuotes']) || array_filter($d['mBook'])): ?>
<?= sl_lChart('Bookings and quotes', 'Last 6 months', $d['mBook'], $d['mQuotes'], $d['months'], 'Bookings', 'Quotes') ?>
<p class="mx-note"><?= h(pa_n($b, 'booking') . ' and ' . pa_n($q, 'quote') . ' in ' . date('F') . '.') ?><?= $k['conv']['v'] !== '—' && $d['totals']['q'] ? ' ' . h(round((float) $k['conv']['v']) . '% of quotes in the last ' . $d['days'] . ' days were approved.') : '' ?></p>
<?php else: ?><section class="mx-card"><?= sl_mxEmpty('chart', 'No activity yet', 'Bookings and quotes of the last six months show here.') ?></section><?php endif; ?>
<?php if ($tot): ?>
<?= sl_gSec('Volume', 'last 6 months') ?>
<section class="mx-card mx-sqc"><?= sl_phoneChartCss() . sl_phoneSquareRows(array_map(fn($v) => [$v[0], $v[1], sl_deskPage('livetrack'), ['Air' => 1, 'Sea' => 2, 'Road' => 3][$v[0]], $v[2]], $vol)) ?></section>
<?php endif; ?>
<?php if ($lanes): ?>
<?= sl_gSec('Busiest places', 'parcels') ?>
<section class="mx-card mx-sqc"><?= sl_phoneChartCss() . sl_phoneSquareRows(array_map(fn($l) => [$l[0], $l[1], sl_deskPage('livetrack') !== '' ? sl_route('LiveTracking', ['q' => $l[0]]) : ''], array_slice($lanes, 0, 5))) ?></section>
<?php endif; ?>
<?= sl_gSec('Now and the last ' . ($d['days'] === 365 ? 'year' : $d['days'] . ' days')) ?>
<?= sl_lSeg('Period', array_map(fn($n, $t) => [$t, 'data_center.php?days=' . $n, (int) $d['days'] === $n], array_keys($periods), $periods)) ?>
<section class="mx-k c2 l-odd">
<?= sl_gKpi('plane', 'Open parcels', sl_num(array_sum($mix)), ['note' => implode(', ', array_map(fn($n, $t) => sl_num($n) . ' ' . $t, $mix, array_keys($mix))), 'href' => sl_deskPage('livetrack')]) ?>
<?= sl_gKpi('alert', 'Past arrival', $k['late']['v'], ['note' => (int) $k['late']['v'] ? 'should have landed' : 'none past its date', 'tone' => (int) $k['late']['v'] ? 'warn' : 'up', 'href' => sl_deskPage('livetrack') !== '' ? $k['late']['href'] : '']) ?>
<?= sl_gKpi('tag', 'Quotes', $k['quotes']['v'], ['note' => $waiting ? sl_num($waiting) . ' waiting for a price' : 'none waiting', 'tone' => $waiting ? 'warn' : '', 'href' => sl_deskPage('deliverydispatch')]) ?>
<?php if (sl_deskPage('frins') !== ''): ?><?= sl_gKpi('shield', 'Open claims', sl_num($claims), ['note' => $claims ? 'waiting for an answer' : 'none', 'tone' => $claims ? 'warn' : 'up', 'href' => sl_deskPage('frins')]) ?><?php endif; ?>
<?php if (sl_moduleEnabled('ai') && $c['new'] && ($c['gee'] || $c['carebot'] || $c['staff'])): ?><?= sl_gKpi('ai', 'Answered by Mr. GEE', round((float) $c['selfServe']) . '%', ['note' => 'of ' . pa_n((int) $c['new'], 'chat'), 'href' => sl_deskPage('aicenter')]) ?><?php endif; ?>
<?php if ($d['money'] && cdp_financeEnabled() && isset($k['rev'])): ?><?= sl_gKpi('dollar', 'Revenue', $k['rev']['v'], ['note' => $delta($k['rev']), 'tone' => (float) $k['rev']['delta'] >= 0 ? 'up' : 'down']) ?><?php endif; ?>
</section>
<?php if (sl_deskPage('livetrack') !== ''): ?><section class="mx-card mx-list"><?= sl_lRow('route', 'Live transit', 'Every flight and ship', sl_deskPage('livetrack')) ?></section><?php endif; ?>
</main>
