<?php
/** M-APeople: People, one of the managers' five places. $d: views/sl/data/phone_admin.php pa_people(). */
require_once __DIR__ . '/_l.php';
$slPhone['nav'] = 'admin';
$slPhone['tab'] = 'People';
foreach ($d['awayList'] as $a) $awayRows = ($awayRows ?? '') . sl_lRow('user', $a->name, $a->type . ' · back after ' . sl_date($a->end_date, 'D j M'));
if ($d['awayList']) sl_phoneSheet('away', 'Away today', $awayRows);
?>
<?= sl_lTop('People', $d['scope'], sl_route('Main'), [['icon' => 'check', 'label' => 'Approvals', 'sub' => 'Waiting for your decision', 'href' => 'approvals.php'], sl_deskPage('staffhub') !== '' ? ['icon' => 'warehouse', 'label' => 'Staff and branches', 'sub' => 'Shifts, tasks and transfers', 'href' => sl_deskPage('staffhub')] : []]) ?>
<main class="mx-body">
<section class="mx-k c2">
<?= $d['on'] !== null ? sl_gKpi('users', 'On shift', sl_num($d['on']), ['note' => 'of ' . sl_num($d['total']) . ($d['late'] ? ' · ' . sl_num($d['late']) . ' late' : ''), 'tone' => $d['late'] ? 'warn' : '', 'href' => sl_deskPage('attendance')]) : sl_gKpi('users', 'Active staff', sl_num($d['total']), ['note' => 'nobody clocks in yet', 'href' => sl_deskPage('staff')]) ?>
<?php if ($d['awayList']): ?>
<button type="button" class="mx-kt lx-kb" data-sheet="away" aria-haspopup="dialog"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-calendar" aria-hidden="true"></i></span><small>Away</small></div><b><?= h(sl_num($d['away'])) ?></b><em><?= h($d['awayNote']) ?></em></button>
<?php else: ?><?= sl_gKpi('calendar', 'Away', sl_num($d['away']), ['note' => 'nobody on leave today']) ?><?php endif; ?>
</section>
<?= sl_gSec('Waiting for you') ?>
<?php if ($d['waiting'] || $d['money']): ?>
<section class="mx-card mx-list">
<?php foreach ($d['waiting'] as [$ic, $t, $s, $u]) echo sl_lRow($ic, $t, $s, $u, ['Decide', 'onway']); ?>
<?php if ($d['money']) echo sl_lRow('receipt', pa_n($d['money'], 'money request'), 'Payroll, refunds, payouts and expenses', 'approvals.php?tab=money', ['Decide', 'onway']); ?>
</section>
<?php else: ?><section class="mx-card"><?= sl_mxEmpty('check', 'Nothing is waiting', 'Leave and other requests show here when staff send them.') ?></section><?php endif; ?>
<?= sl_lTiles($d['tiles']) ?>
<?php if ($d['branches']): ?>
<?= sl_gSec('Branches', $d['branches'][0][2] === null && !array_filter($d['branches'], fn($b) => $b[2] !== null) ? 'staff' : 'on shift') ?>
<section class="mx-card mx-list">
<?php foreach ($d['branches'] as [$n, $staff, $ci, $plan]): $short = $ci !== null && $plan > $ci; ?>
<<?= $d['staffHub'] !== '' ? 'a href="' . h($d['staffHub']) . '"' : 'div' ?> class="mx-row"><span class="mx-li"><i class="ic i-warehouse" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($n) ?></b><small><?= $staff ? h(pa_n($staff, 'person', 'people')) : 'No staff linked yet' ?><?= $short ? ' · ' . h(sl_num($plan - $ci)) . ' not in yet' : '' ?></small></span><span class="mx-rr"><b><?= h(sl_num($ci ?? $staff)) ?></b></span></<?= $d['staffHub'] !== '' ? 'a' : 'div' ?>>
<?php endforeach; ?>
</section>
<?php endif; ?>
</main>
