<?php
/** M-MasterRep: one period against the one before. $d: views/sl/data/phone_admin.php pa_report(); figures of helpers/mgmt.php. */
require_once __DIR__ . '/_l.php';
$slPhone['nav'] = pa_isManager() ? 'admin' : 'staff';
$slPhone['tab'] = pa_isManager() ? 'Overview' : 'Menu';
$diff = function ($now, $was) use ($d) {
    if ((float) $was <= 0) return ['nothing ' . $d['before'], ''];
    $p = (int) round(($now - $was) / $was * 100);
    return [($p > 0 ? '+' : '') . $p . '% on ' . $d['before'], $p >= 0 ? 'up' : 'down'];
};
[$inN, $inT] = $diff($d['cur']['in'], $d['prev']['in']);
[$outN, $outT] = $diff($d['cur']['out'], $d['prev']['out']);
[$revN, $revT] = $diff($d['cur']['rev'], $d['prev']['rev']);
$max = max(1, max($d['branches'] ?: [0]));
$p = $d['p'];
?>
<?= sl_lTop('Master report', $d['scope'], sl_route('Main'), [['icon' => 'gauge', 'label' => 'Gerald master view', 'sub' => 'Branches and late parcels', 'href' => 'master_view.php'], sl_deskPage('reports') !== '' ? ['icon' => 'chart', 'label' => 'All reports', 'href' => sl_deskPage('reports')] : []]) ?>
<main class="mx-body">
<?= sl_lSeg('Period', [['This week', 'master_report.php?p=week', $p === 'week'], ['Month', 'master_report.php?p=month', $p === 'month'], ['Year', 'master_report.php?p=year', $p === 'year']]) ?>
<section class="mx-k c2">
<?= sl_gKpi('box', 'Parcels in', sl_num($d['cur']['in']), ['note' => $inN, 'tone' => $inT]) ?>
<?= sl_gKpi('key', 'Handed out', sl_num($d['cur']['out']), ['note' => $outN, 'tone' => $outT]) ?>
<?= sl_gKpi('alert', 'Late now', sl_num($d['late']), ['note' => $d['open'] ? sl_pct($d['late'], $d['open']) . '% of open shipments' : 'no open shipments', 'tone' => $d['late'] ? 'warn' : 'up']) ?>
<?php if ($d['money']): ?><?= sl_gKpi('dollar', 'Revenue', sl_money($d['cur']['rev']), ['note' => $revN, 'tone' => $revT]) ?>
<?php elseif ($d['sea']): ?><?= sl_gKpi('ship', 'By sea', sl_num($d['cur']['pk']), ['note' => 'locker packages']) ?><?php endif; ?>
</section>
<?php if (array_filter($d['line']) || array_filter($d['line2'])): ?>
<?= sl_lChart('Parcels received', $inN, $d['line'], $d['line2'], $d['labels'], ['week' => 'This week', 'month' => 'This month', 'year' => 'This year'][$p], ucfirst($d['before']), $d['slots']) ?>
<?php else: ?><section class="mx-card"><?= sl_mxEmpty('chart', 'No parcels yet', 'Nothing was received in this period or the one before.') ?></section><?php endif; ?>
<?php if ($d['branches']): ?>
<?= sl_gSec('By branch', 'parcels in') ?>
<?= sl_lMeters(array_map(fn($k, $n) => [$k, $n / $max * 100, sl_num($n)], array_keys($d['branches']), $d['branches'])) ?>
<?php endif; ?>
<?php if ($d['pdf'] !== ''): ?><div class="mx-btns"><a class="mx-btn sec" href="<?= h($d['pdf']) ?>"><i class="ic ic-sm i-download" aria-hidden="true"></i>Save as PDF</a></div><?php endif; ?>
<p class="mx-note"><?= h(sl_date($d['from'], 'D j M') . ' to ' . sl_date($d['to'], 'D j M Y')) ?>, compared with the same days <?= h($d['before']) ?>.</p>
</main>
