<?php
/** M-AOps: Operations, one of the managers' five places. $d: views/sl/data/phone_admin.php pa_operations(). */
require_once __DIR__ . '/_l.php';
$slPhone['nav'] = 'admin';
$slPhone['tab'] = 'Operations';
$nl = count($d['landing']);
?>
<?= sl_lTop('Operations', $d['scope'], sl_route('Main'), [$d['report'] ? ['icon' => 'chart', 'label' => 'Master report', 'sub' => 'Parcels in, out and late', 'href' => 'master_report.php'] : [], ['icon' => 'check', 'label' => 'Approvals', 'sub' => 'Waiting for your decision', 'href' => 'approvals.php']]) ?>
<main class="mx-body">
<section class="mx-k c2">
<?= sl_gKpi('alert', 'Late', sl_num($d['late']), ['note' => $d['late'] ? $d['lateNote'] : 'nothing past its date', 'tone' => $d['late'] ? 'warn' : 'up', 'href' => $d['late'] ? $d['lateHref'] : '']) ?>
<?php if ($d['freight']): ?>
<?= sl_gKpi('plane', 'Landing today', sl_num($nl), ['note' => $nl ? $d['landing'][0]->voyage_no . ' at ' . sl_date($d['landing'][0]->arrives_at, 'H:i') : pa_n($d['transit'], 'parcel') . ' in the air or at sea', 'href' => sl_deskPage('frsched')]) ?>
<?php else: ?>
<?= sl_gKpi('plane', 'In transit', sl_num($d['transit']), ['note' => 'on the way now']) ?>
<?php endif; ?>
<?= sl_gKpi('clock', 'Over 7 days', sl_num($d['old']), ['note' => $d['oldNote'], 'tone' => $d['old'] ? 'warn' : '', 'href' => $d['old'] ? $d['oldHref'] : '']) ?>
<?= sl_gKpi('truck', 'Riders out', sl_num($d['riders']), ['note' => $d['onTime'] !== null ? round($d['onTime']) . '% of hand-overs on time' : 'of ' . sl_num($d['ridersAll']), 'tone' => $d['onTime'] !== null ? ($d['onTime'] >= 80 ? 'up' : 'warn') : '', 'href' => $d['ridersHref']]) ?>
</section>
<?= sl_gSec('Needs a decision') ?>
<?php if ($d['todo']): ?>
<section class="mx-card mx-list">
<?php foreach ($d['todo'] as [$ic, $t, $s, $w, $c, $u]) echo sl_lRow($ic, $t, $s, $u, [$w, $c]); ?>
</section>
<?php else: ?><section class="mx-card"><?= sl_mxEmpty('check', 'Nothing needs you', 'No open problems, delays or backlogs right now.') ?></section><?php endif; ?>
<?= sl_lTiles($d['tiles']) ?>
</main>
