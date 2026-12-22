<?php
/** M-MyWeek: my own shift, hours, leave and payslips (my_hr.php). Leave goes to ajax/hrm/hrm_ajax.php, which checks again that it is the person's own. */
require_once __DIR__ . '/_na_more.php';
require_once __DIR__ . '/_g.php';
$slPhone['tab'] = 'Menu';
array_push($slPhone['scripts'], 'dataJs/sl/phone_hrm.js', 'dataJs/sl/phone/n.js');
$s = $d['shift'];
$hm = fn(int $m) => intdiv($m, 60) . ' h' . ($m % 60 ? ' ' . $m % 60 . ' m' : '');
$num = fn($n) => rtrim(rtrim(number_format((float) $n, 1), '0'), '.');
if ($d['types']) sl_phoneSheet('mw-leave', 'Ask for leave', '<form class="v2-shb" data-hr-post="leave_apply">' . sl_gSel('What kind', 'leave_type_id', $d['types'], '', 'Choose') . '<div class="mx-two">' . sl_gIn('First day', 'start_date', 'date', date('Y-m-d'), 'required') . sl_gIn('Last day', 'end_date', 'date', date('Y-m-d'), 'required') . '</div>' . sl_gIn('Reason', 'reason', 'text', '', 'maxlength="250"') . '<p class="mx-note">Weekends and public holidays are not counted. ' . h($d['manager'] !== '' ? $d['manager'] . ' decides first, then HR.' : 'HR decides.') . '</p><div class="mx-btns"><button type="submit" class="mx-btn">Send the request</button></div></form>');
$go = '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-n.css')) ?>">
<?= sl_phoneTop('My HR', '', ['back' => sl_route('Main')], na_more([['icon' => 'user', 'label' => 'My profile', 'href' => sl_route('StaffProfile')], ['icon' => 'pin', 'label' => 'My check-in', 'href' => 'attendance.php?view=me']], false)) ?>
<main class="mx-body">
<?php if (!$d['ready']): ?><?= sl_phoneState('users', 'HR is not set up yet', 'Your hours, leave and payslips show here once it is.') ?></main><?php return; endif; ?>
<section class="mx-card v2-next"><div class="v2-nh"><span class="mx-li"><i class="ic i-clock" aria-hidden="true"></i></span><span class="mx-rm"><?php if ($s): ?><b><?= $s['by'] === 'signin' ? 'Signed in since ' : 'On shift since ' ?><?= h(date('H:i', strtotime($s['in']))) ?></b><small><?= h(($s['place'] !== '' ? $s['place'] . ' · ' : '') . $hm($s['min']) . ' so far') ?></small><?php else: $t = $d['days'][date('Y-m-d')] ?? null; ?><b><?= $t ? 'Checked out at ' . h(date('H:i', strtotime($t['out']))) : 'Not checked in today' ?></b><small><?= $t ? h($hm($t['min']) . ' today') : 'Check in when you reach the office' ?></small><?php endif; ?></span><?= $s ? sl_pill('In', 'delivered') : sl_pill('Out', 'plain') ?></div>
<a class="mx-btn sec" href="attendance.php?view=me"><?= $s && $s['by'] === 'checkin' ? 'Check out' : ($s ? 'My check-in' : 'Check in') ?></a></section>
<section class="mx-k c2" aria-label="This week and leave">
<?= sl_gKpi('calendar', 'This week', $hm($d['week']), ['note' => $d['target'] ? 'of ' . intdiv($d['target'], 60) : 'since Monday']) ?>
<?= sl_gKpi('sun', 'Leave left', $d['annual'] ? $num(max(0, $d['annual']['balance'])) . ' days' : '–', ['note' => $d['annual'] ? ($d['annual']['pending'] > 0 ? $num($d['annual']['pending']) . ' waiting' : 'this year') : 'no annual leave set']) ?>
</section>
<?= sl_mxSec('For you') ?>
<section class="mx-card mx-list n-wrap">
<?php foreach (array_slice($d['missing'], 0, 3) as $day): ?><?= sl_mxRow('alert', date('D', strtotime($day)) . ': no check-out', 'Ask HR to correct ' . sl_date($day, 'j M'), sl_pill('Missing', 'overdue'), 'attendance.php?view=me') ?><?php endforeach; ?>
<?php if ($d['types']): ?><button type="button" class="mx-row" data-sheet="mw-leave" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-calendar" aria-hidden="true"></i></span><span class="mx-rm"><b>Ask for leave</b><small><?= h($d['manager'] !== '' ? $d['manager'] . ' approves' : 'HR approves') ?></small></span><?= $go ?></button><?php endif; ?>
<?= sl_mxRow('message', 'Ask HR a question', 'Pay, hours or leave · opens Team chat', $go, 'internal_chat.php') ?>
</section>
<?php if (!$d['emp']): ?><p class="mx-note">HR has not added you as an employee yet, so leave and payslips are not shown.</p><?php endif; ?>
<?php if ($d['requests']): ?>
<?= sl_mxSec('My leave') ?>
<section class="mx-card mx-list n-wrap"><?php foreach ($d['requests'] as $r): $wait = in_array($r->status, ['pending_manager', 'pending_hr'], true); ?>
<div class="mx-row"><span class="mx-li"><i class="ic i-calendar" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r->type_name ?? $r->leave_name ?? 'Leave') ?></b><small><?= h($num($r->days) . ((float) $r->days === 1.0 ? ' day · ' : ' days · ') . sl_date($r->start_date, 'j M') . ($r->end_date !== $r->start_date ? ' to ' . sl_date($r->end_date, 'j M') : '') . ($r->comment ? ' · ' . $r->comment : '')) ?></small></span><span class="mx-rr"><?= ['approved' => sl_pill('Approved', 'delivered'), 'rejected' => sl_pill('Declined', 'overdue'), 'cancelled' => sl_pill('Cancelled', 'plain')][$r->status] ?? sl_pill($r->status === 'pending_hr' ? 'With HR' : 'With manager', 'transit') ?></span><?php if ($wait): ?><button type="button" class="mx-ib" aria-label="Cancel this leave request" data-n-post="ajax/hrm/hrm_ajax.php?action=leave_cancel" data-p-id="<?= (int) $r->id ?>" data-n-ask="Cancel this leave request? You can ask again later." data-n-yes="Cancel the request"><i class="ic ic-sm i-x" aria-hidden="true"></i></button><?php endif; ?></div>
<?php endforeach; ?></section>
<?php endif; ?>
<?php if ($d['money'] && $d['emp']): ?>
<?= sl_mxSec('Payslips') ?>
<?php if ($d['slips']): ?><section class="mx-card mx-list"><?php foreach ($d['slips'] as $i => $p): ?><?= sl_mxRow('file', sl_date($p->period . '-01', 'F Y') . ' payslip', $p->payment_status === 'paid' ? 'Paid' : 'Final · payment not marked yet', $go, 'ajax/hrm/hrm_ajax.php?action=payslip_pdf&id=' . (int) $p->id) ?><?php endforeach; ?></section><p class="mx-note">Only you and payroll can open these.</p>
<?php else: ?><?= sl_mxEmpty('file', 'No payslips yet', 'Each one shows here once payroll closes the month.') ?><?php endif; ?>
<?php endif; ?>
</main>
