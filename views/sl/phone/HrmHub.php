<?php
/**
 * HR & Payroll on a phone (hrm.php). Three design screens share this template, by ?view=:
 *   dashboard (default) → M-HrHub "HR & Payroll"; payroll (&run=ID) → M-Payroll "Payroll <month>"; leave → M-Leave "Leave".
 * Other sections (employees, time, approvals, loans, …) are JavaScript panels on the web page; on a phone they get a
 * compact section list that opens each one (the web view is kept for computers).
 * Data: $d from hrm.php (view, sections, badges, ready) + views/sl/data/phone_hrm.php (server-side, same helpers as the AJAX).
 */
require_once CDP_ROOT . '/views/sl/data/phone_hrm.php';
require_once __DIR__ . '/_g.php';
$view = (string) ($d['view'] ?? 'dashboard');
$sections = array_column((array) ($d['sections'] ?? []), 'label', 'key');
$badges = (array) ($d['badges'] ?? []);
$spark = function (array $bars): string {
    if (!$bars) return '';
    $h = '<div class="mx-sp" aria-hidden="true">';
    foreach ($bars as $b) $h .= '<i class="' . h($b['c']) . '" style="' . h($b['h']) . '"></i>';
    return $h . '</div>';
};
$kpi = function (string $icon, string $label, string $value, string $note, string $tone = '', array $sp = [], string $href = '') use ($spark): string {
    $tag = $href !== '' ? 'a' : 'div';
    return '<' . $tag . ' class="mx-kt"' . ($href !== '' ? ' href="' . h($href) . '"' : '') . '><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-' . h($icon) . '" aria-hidden="true"></i></span><small>' . h($label) . '</small></div><b>' . h($value) . '</b><em class="' . h($tone) . '">' . h($note) . '</em>' . $spark($sp) . '</' . $tag . '>';
};
$trk = function (string $label, string $value, int $pct, string $cls = ''): string {
    return '<div class="mx-mt"><div><span>' . h($label) . '</span><b>' . h($value) . '</b></div><span class="mx-trk"><i class="' . h($cls) . '" style="width:' . max(0, min(100, $pct)) . '%"></i></span></div>';
};
$subNav = function (string $on) use ($sections, $badges): string {
    $tabs = [['dashboard', 'Dashboard', 'hrm.php?view=dashboard'], ['employees', 'Employees', 'hrm.php?view=employees'], ['attendance', 'Attendance', sl_route('Attendance')], ['leave', 'Leave', 'hrm.php?view=leave'], ['payroll', 'Payroll', 'hrm.php?view=payroll'], ['my', 'My HR', sl_route('StaffProfile')]];
    $o = '<nav class="nc-sub" aria-label="HR sections">';
    foreach ($tabs as [$k, $l, $href]) {
        if ($k !== 'my' && $k !== 'attendance' && !isset($sections[$k])) continue;
        $n = (int) ($badges[$k] ?? 0);
        $o .= '<a class="' . ($k === $on ? 'on' : '') . '" href="' . h($href) . '"' . ($k === $on ? ' aria-current="page"' : '') . '>' . h($l) . ($n ? ' ' . $n : '') . '</a>';
    }
    return $o . '</nav>';
};
$moreRows = [
    ['icon' => 'user', 'label' => 'My profile and pay', 'href' => sl_route('StaffProfile')],
    ['icon' => 'calendar', 'label' => 'My HR', 'sub' => 'My shifts, leave and pay', 'href' => 'my_hr.php'],
    ['icon' => 'pin', 'label' => 'My check-in', 'href' => 'attendance.php?view=me'],
    isset($sections['approvals']) ? ['icon' => 'check', 'label' => 'Approvals', 'sub' => ($badges['approvals'] ?? 0) ? (int) $badges['approvals'] . ' waiting' : '', 'href' => 'hrm.php?view=approvals'] : null,
    isset($sections['settings']) ? ['icon' => 'cog', 'label' => 'HR settings', 'href' => 'hrm.php?view=settings'] : null,
];
sl_gHrAsk();
$slPhone['scripts'][] = 'dataJs/sl/phone_hrm.js';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-hrm.css')) ?>">
<?php if (empty($d['ready'])): ?>
<?= sl_gTop('HR & Payroll', '', 'menu.php', $moreRows) ?>
<main class="mx-body">
<div class="mx-ban bad"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>The HR &amp; Payroll tables could not be created. Run migrations/2026_11_30_hrm_payroll.sql (the database user needs the CREATE privilege).</span></div>
</main>
<?php return; endif; ?>
<?php /* ================================================================ M-Payroll */ if ($view === 'payroll'):
    $p = sl_phoneHrmPayroll((int) ($_GET['run'] ?? 0));
    $run = $p['run'];
    if (!$run): ?>
<?= sl_gTop('Payroll', 'No payroll run yet', 'hrm.php?view=dashboard', $moreRows) ?>
<main class="mx-body">
<?= $subNav('payroll') ?>
<?= sl_mxEmpty('dollar', 'No payroll run yet', 'Create the first run on a computer (HR & Payroll › Payroll): choose the month, pay group and USD rate, then compute.') ?>
</main>
<?php return; endif;
    $status = (string) $run->status;
    $statusText = ['draft' => 'waiting for approval', 'approved' => 'approved · waiting to be locked', 'locked' => 'locked · payslips final', 'rejected' => 'rejected', 'reversed' => 'reversed'][$status] ?? $status;
    $pctOf = fn(int $part) => $p['totalCost'] > 0 ? (int) round($part / $p['totalCost'] * 100) : 0;
    $methodText = $p['methods'] ? 'to ' . implode(' / ', array_map(fn($m) => ['bank' => 'bank', 'momo' => 'MoMo', 'cash' => 'cash'][$m] ?? $m, $p['methods'])) : 'net pay';
    $step = (int) (['draft' => 1, 'approved' => 2, 'locked' => 3, 'rejected' => 1, 'reversed' => 3][$status] ?? 1);
    $export = fn(string $kind, string $f = 'csv') => 'ajax/hrm/hrm_ajax.php?action=export&kind=' . $kind . '&run_id=' . (int) $run->id . '&format=' . $f;
?>
<?= sl_gTop('Payroll ' . sl_date($run->period . '-01', 'M Y'), $run->ref . ' · ' . $statusText, 'hrm.php?view=dashboard', $moreRows) ?>
<main class="mx-body">
<section class="mx-k c2">
<?= $kpi('dollar', 'Gross pay', sl_phGhs($p['gross'], true), (int) $run->headcount . ' employee' . ((int) $run->headcount === 1 ? '' : 's'), '', $p['sparkGross']) ?>
<?= $kpi('card', 'Net pay', sl_phGhs($p['net'], true), $methodText, 'up', $p['sparkNet']) ?>
<?= $kpi('receipt', 'Tax (PAYE)', sl_phGhs($p['paye'], true), 'due to GRA by ' . $p['dueDay'], 'warn', $p['sparkPaye']) ?>
<?= $kpi('shield', 'SSNIT', sl_phGhs($p['ssnit'], true), 'Tier 1 + Tier 2', '', $p['sparkSsnit']) ?>
</section>
<div class="nc-ref"><span class="mono"><?= h($run->ref) ?></span><span><?= h($run->pay_group_name ?: 'All employees') ?><?= $p['fx'] !== '' ? ' · USD rate ' . h($p['fx']) : '' ?></span></div>
<ol class="mx-steps">
<li class="<?= $step > 1 || $status === 'draft' ? 'done' : '' ?>"><span><i class="ic ic-sm i-check" aria-hidden="true"></i></span>Computed</li>
<li class="<?= $step > 2 ? 'done' : ($step === 2 || $status === 'draft' ? 'cur' : '') ?>"><span><?= $step > 2 ? '<i class="ic ic-sm i-check" aria-hidden="true"></i>' : '2' ?></span>Approved</li>
<li class="<?= $status === 'locked' ? 'done' : ($status === 'approved' ? 'cur' : '') ?>"><span><?= $status === 'locked' ? '<i class="ic ic-sm i-check" aria-hidden="true"></i>' : '3' ?></span>Locked</li>
</ol>
<?php if ($status === 'draft'): ?>
<div class="mx-ban info"><i class="ic ic-sm i-users" aria-hidden="true"></i><span>Prepared by <?= h($p['preparedBy'] ?: 'HR') ?>. A different person must approve it.<?= (int) $run->prepared_by === $p['me'] ? ' You prepared this run, so you cannot approve it.' : '' ?></span></div>
<?php elseif ($status === 'rejected'): ?>
<div class="mx-ban bad"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>Rejected<?= $run->decision_note ? ': ' . h($run->decision_note) : '' ?>. Correct the inputs and compute again.</span></div>
<?php elseif ($status === 'reversed'): ?>
<div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>Reversed<?= $run->reversal_reason ? ': ' . h($run->reversal_reason) : '' ?>.</span></div>
<?php endif; ?>
<?= sl_mxSec('Where the money goes · ' . sl_phGhs($p['totalCost'], true) . ' total cost') ?>
<section class="mx-card mx-mts">
<?= $trk('Net pay', sl_phGhs($p['net']), $pctOf($p['net']), 'ok') ?>
<?= $trk('Tax (PAYE)', sl_phGhs($p['paye']), $pctOf($p['paye']), 'or') ?>
<?= $trk('Employee SSNIT & other deductions', sl_phGhs($p['empSsnit'] + $p['otherDed']), $pctOf($p['empSsnit'] + $p['otherDed'])) ?>
<?= $trk('Employer contributions', sl_phGhs($p['employer']), $pctOf($p['employer'])) ?>
</section>
<?= sl_mxSec('SSNIT contributions') ?>
<section class="mx-card mx-kv">
<div><span><i class="ic ic-sm i-user" aria-hidden="true"></i>Employee SSNIT</span><b><?= h(sl_phGhs($p['empSsnit'])) ?></b></div>
<div><span><i class="ic ic-sm i-warehouse" aria-hidden="true"></i>Employer SSNIT</span><b><?= h(sl_phGhs($p['erSsnit'])) ?></b></div>
<div><span><i class="ic ic-sm i-shield" aria-hidden="true"></i>Tier 1 → SSNIT</span><b><?= h(sl_phGhs($p['tier1'])) ?></b></div>
<div><span><i class="ic ic-sm i-layers" aria-hidden="true"></i>Tier 2 → trustee</span><b><?= h(sl_phGhs($p['tier2'])) ?></b></div>
</section>
<?= sl_mxSec('Variance check · ' . ($p['flagged'] ? count($p['flagged']) . ' of ' . count($p['slips']) . ' need a look' : 'nothing stands out')) ?>
<?php if ($p['flagged']): ?>
<section class="mx-card mx-list">
<?php foreach (array_slice($p['flagged'], 0, 8) as $f): ?>
<?= sl_mxRow($f['ini'], $f['name'], $f['sub'], sl_pill($f['pill'][0], $f['pill'][1]) . '<b>' . h($f['net']) . '</b>', '', true) ?>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('check', 'No pay jumps, leavers or missing people', count($p['slips']) ? 'Every payslip is within the variance limit set in HR settings.' : 'Compute the run to see payslips here.') ?>
<?php endif; ?>
<?= sl_mxSec('Payslips', count($p['slips']) > 6 ? 'All ' . count($p['slips']) : '', count($p['slips']) > 6 ? 'hrm.php?view=payroll&run=' . (int) $run->id . '&all=1' : '') ?>
<?php if ($p['slips']): ?>
<section class="mx-card mx-list">
<?php foreach ((isset($_GET['all']) ? $p['slips'] : array_slice($p['slips'], 0, 6)) as $s):
    $sub = $s->pay_type === 'hourly' ? rtrim(rtrim(number_format((int) $s->hours / 100, 1), '0'), '.') . ' h × ' . sl_phGhs($s->hourly_rate) . ' · SSNIT ' . number_format((int) $s->ssnit_employee / 100, 2) . ' · PAYE ' . number_format((int) $s->paye / 100, 2)
        : 'Gross ' . number_format((int) $s->gross / 100, 2) . ' · SSNIT ' . number_format((int) $s->ssnit_employee / 100, 2) . ' · PAYE ' . number_format((int) $s->paye / 100, 2); ?>
<?= sl_mxRow(sl_initials((string) $s->employee_name), (string) $s->employee_name, $sub, '<b>' . h(sl_phGhs($s->net)) . '</b><small>' . h(['salary' => 'Salaried', 'hourly' => 'Hourly', 'daily' => 'Daily-rated'][$s->pay_type] ?? ucfirst((string) $s->pay_type)) . '</small>', 'ajax/hrm/hrm_ajax.php?action=payslip_pdf&id=' . (int) $s->id, true) ?>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('receipt', 'No payslips yet', 'This run has not been computed.') ?>
<?php endif; ?>
<?php if (!cdp_canExportData()): ?>
<p class="mx-note">The payroll register and the return files are downloaded by an administrator.</p>
<?php else: ?>
<?= sl_mxSec('Downloads') ?>
<section class="mx-card mx-list">
<?php sl_phoneSheet('register', 'Payroll register', implode('', array_map(fn($f) => sl_phoneSheetRow(['icon' => 'download', 'label' => $f[1], 'sub' => $f[2], 'attrs' => '', 'href' => $export('register', $f[0])]), [['csv', 'CSV', 'Opens in any spreadsheet'], ['xlsx', 'Excel', 'One row for each employee'], ['pdf', 'PDF', 'To print or sign']]))); ?>
<button type="button" class="mx-row" data-sheet="register" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-download" aria-hidden="true"></i></span><span class="mx-rm"><b>Payroll register</b><small>CSV · Excel · PDF</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></button>
<?= sl_mxRow('download', 'GRA PAYE return', 'Monthly return', '', $export('paye')) ?>
<?= sl_mxRow('download', 'SSNIT contributions', 'Tier 1 schedule', '', $export('ssnit')) ?>
<?= sl_mxRow('download', 'Tier 2 / Tier 3', 'Grouped by trustee', '', $export('tier2')) ?>
<?php if ($status === 'locked'): ?>
<?= sl_mxRow('card', 'Bank file (GhIPSS) · MoMo payout', 'Payment files for this locked run', '', $export('bank')) ?>
<?php else: ?>
<?= sl_mxRow('lock', 'Bank file (GhIPSS) · MoMo payout', 'After the run is locked') ?>
<?php endif; ?>
<?= sl_mxRow('book', 'GL journal', 'Posts to Accounting', '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', $export('gl')) ?>
</section>
<?php endif; ?>
<p class="mx-note">After approval: lock the run (payslips become final and loan repayments post), then e-mail every payslip as a password-protected PDF.</p>
<div class="mx-btns">
<?php if ($p['canApprove']): ?>
<button type="button" class="mx-btn" data-hr-post="run_decide" data-p-id="<?= (int) $run->id ?>" data-p-decision="approve" data-hr-confirm="Approve <?= h($run->ref) ?>? Payslips can then be locked."><i class="ic ic-sm i-check" aria-hidden="true"></i>Approve run</button>
<button type="button" class="mx-btn bad" data-hr-post="run_decide" data-p-id="<?= (int) $run->id ?>" data-p-decision="reject" data-hr-note="Why is this run rejected?" data-hr-note-field="note">Reject with a note</button>
<?php elseif ($p['canLock']): ?>
<button type="button" class="mx-btn" data-hr-post="run_lock" data-p-id="<?= (int) $run->id ?>" data-hr-confirm="Lock <?= h($run->ref) ?>? Payslips become final and loan repayments are posted."><i class="ic ic-sm i-lock" aria-hidden="true"></i>Lock run</button>
<?php elseif ($status === 'locked' && hr_can('payroll_lock')): ?>
<button type="button" class="mx-btn" data-hr-post="email_payslips" data-p-id="<?= (int) $run->id ?>" data-hr-confirm="E-mail every payslip of <?= h($run->ref) ?> as a protected PDF?"><i class="ic ic-sm i-mail" aria-hidden="true"></i>E-mail payslips</button>
<?php endif; ?>
<?php if (isset($_GET['run'])): ?><a class="mx-btn sec" href="hrm.php?view=payroll">Latest payroll run</a><?php endif; ?>
</div>
<?php if (count($p['runs']) > 1): ?>
<?= sl_mxSec('Other runs') ?>
<section class="mx-card mx-list">
<?php foreach (array_slice($p['runs'], 0, 8) as $r): if ((int) $r->id === (int) $run->id) continue; ?>
<?= sl_mxRow('dollar', 'Payroll ' . sl_date($r->period . '-01', 'M Y'), $r->ref . ' · ' . (int) $r->headcount . ' employees', sl_pill(ucfirst((string) $r->status), ['draft' => 'pending', 'approved' => 'sorting', 'locked' => 'delivered', 'rejected' => 'overdue', 'reversed' => 'plain'][$r->status] ?? 'plain'), 'hrm.php?view=payroll&run=' . (int) $r->id) ?>
<?php endforeach; ?>
</section>
<?php endif; ?>
</main>
<?php /* ================================================================ M-Leave */ elseif ($view === 'leave'):
    $canDecide = hr_can(['leave_approve', 'hr_view']);
    $L = sl_phoneHrmLeave($canDecide);
    $tab = in_array($_GET['tab'] ?? '', ['requests', 'calendar', 'balances'], true) ? $_GET['tab'] : 'requests';
    $daysTxt = fn($n) => rtrim(rtrim(number_format((float) $n, 1), '0'), '.');
?>
<?= sl_gTop('Leave', '', 'hrm.php?view=dashboard', $moreRows) ?>
<main class="mx-body">
<section class="mx-k c2">
<?= $kpi('hourglass', 'Waiting', (string) $L['pendingN'], 'for a decision', $L['pendingN'] ? 'warn' : '') ?>
<?= $kpi('calendar', 'On leave today', (string) $L['onToday'], $L['onTodayNames'] ? implode(', ', $L['onTodayNames']) : 'approved') ?>
<?php if ($L['canSeeMoney']): ?><?= $kpi('dollar', 'Leave liability', sl_phGhs($L['liability'], true), 'unused annual leave') ?><?php else: ?><?= $kpi('users', 'Balances', (string) count($L['balances']), 'employees with annual leave') ?><?php endif; ?>
<?= $kpi('chart', 'Taken this year', $daysTxt($L['takenYear']) . ' days', 'all types') ?>
</section>
<div class="mx-seg" role="tablist" data-mx-seg>
<button type="button" role="tab" aria-selected="<?= $tab === 'requests' ? 'true' : 'false' ?>" class="<?= $tab === 'requests' ? 'on' : '' ?>" data-mx-panel="requests">Requests</button>
<button type="button" role="tab" aria-selected="<?= $tab === 'calendar' ? 'true' : 'false' ?>" class="<?= $tab === 'calendar' ? 'on' : '' ?>" data-mx-panel="calendar">Calendar</button>
<button type="button" role="tab" aria-selected="<?= $tab === 'balances' ? 'true' : 'false' ?>" class="<?= $tab === 'balances' ? 'on' : '' ?>" data-mx-panel="balances">Balances &amp; liability</button>
</div>
<div data-mx-panel-of="requests"<?= $tab !== 'requests' ? ' hidden' : '' ?>>
<?= sl_gSec('Waiting for a decision', $L['pendingN'] . ' request' . ($L['pendingN'] === 1 ? '' : 's')) ?>
<?php if (!$L['requests']): ?>
<?= sl_mxEmpty('check', 'Nothing waiting', $canDecide ? 'New requests from staff appear here for a decision.' : 'Requests from your team appear here.') ?>
<?php endif; ?>
<?php foreach ($L['requests'] as $r): ?>
<section class="mx-card nc-lr">
<div class="nc-lrh"><span class="mx-ava"><?= h($r['ini']) ?></span><span class="mx-rm"><b><?= h($r['name']) ?></b><small><?= h(trim(($r['dept'] !== '' ? $r['dept'] . ' · ' : '') . $r['type'])) ?></small></span><?= sl_pill($r['status'], 'pending') ?></div>
<div class="nc-3"><span><small>Dates</small><b><?= h($r['dates']) ?></b></span><span><small>Working days</small><b><?= h($r['days']) ?></b></span><span><small>Left after</small><b><?= h($r['left']) ?></b></span></div>
<?php if ($r['reason'] !== '' || $r['doc'] || !$r['paid']): ?><p class="nc-lrn"><?= h($r['reason']) ?><?= !$r['paid'] ? ($r['reason'] !== '' ? ' ' : '') . 'Unpaid: reduces the month’s pay.' : '' ?><?php if ($r['doc']): ?> <a class="mx-lnk" href="ajax/hrm/hrm_ajax.php?action=doc_download&id=<?= (int) $r['doc']['id'] ?>"><?= h($r['doc']['title']) ?></a><?php endif; ?></p><?php endif; ?>
<?php if (!$r['mine']): ?>
<div class="mx-two">
<button type="button" class="mx-btn bad" data-hr-post="leave_decide" data-p-id="<?= (int) $r['id'] ?>" data-p-decision="reject" data-hr-note="Why is this request rejected?" data-hr-note-field="comment">Reject</button>
<button type="button" class="mx-btn sec nc-ok" data-hr-post="leave_decide" data-p-id="<?= (int) $r['id'] ?>" data-p-decision="approve" data-hr-confirm="Approve <?= h($r['days']) ?> day(s) of <?= h($r['type']) ?> for <?= h($r['name']) ?>?"><i class="ic ic-sm i-check" aria-hidden="true"></i>Approve</button>
</div>
<?php else: ?>
<p class="mx-note">Your own request: another person decides it.</p>
<?php endif; ?>
</section>
<?php endforeach; ?>
<?php if ($L['balances']): ?>
<?= sl_mxSec('Annual leave balances', count($L['balances']) > 4 ? 'All' : '', count($L['balances']) > 4 ? 'hrm.php?view=leave&tab=balances' : '') ?>
<section class="mx-card mx-mts">
<?php foreach (array_slice($L['balances'], 0, 4) as $b): ?>
<?= $trk($b['name'], $daysTxt($b['left']) . ' of ' . $daysTxt($b['of']) . ' days left', $b['pct'], $b['pct'] >= 60 ? 'ok' : ($b['pct'] <= 20 ? 'warn' : '')) ?>
<?php endforeach; ?>
</section>
<?php endif; ?>
</div>
<div data-mx-panel-of="calendar"<?= $tab !== 'calendar' ? ' hidden' : '' ?>>
<?php
$month = date('Y-m');
$calRows = hr_leaveRequests(['status' => 'approved', 'from' => $month . '-01', 'to' => date('Y-m-t')] + ($canDecide ? [] : ['manager_id' => $L['me']]));
?>
<?= sl_mxSec('Approved leave · ' . date('F Y')) ?>
<?php if ($calRows): ?>
<section class="mx-card mx-list">
<?php foreach (array_slice($calRows, 0, 20) as $r): ?>
<?= sl_mxRow(sl_initials($r->name), $r->name . ' · ' . $r->type_name, sl_phSpan($r->start_date, $r->end_date) . ' · ' . $daysTxt($r->days) . ' day' . ((float) $r->days == 1 ? '' : 's'), sl_pill($r->end_date < hr_today() ? 'Back' : ($r->start_date <= hr_today() ? 'Away now' : 'Upcoming'), $r->start_date <= hr_today() && $r->end_date >= hr_today() ? 'sorting' : 'plain'), '', true) ?>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('calendar', 'No approved leave this month') ?>
<?php endif; ?>
</div>
<div data-mx-panel-of="balances"<?= $tab !== 'balances' ? ' hidden' : '' ?>>
<?php if ($L['balances']): ?>
<?= sl_mxSec('Annual leave balances') ?>
<section class="mx-card mx-mts">
<?php foreach (array_slice($L['balances'], 0, 12) as $b): ?>
<?= $trk($b['name'], $daysTxt($b['left']) . ' of ' . $daysTxt($b['of']) . ' days left', $b['pct'], $b['pct'] >= 60 ? 'ok' : ($b['pct'] <= 20 ? 'warn' : '')) ?>
<?php endforeach; ?>
</section>
<?php elseif ($L['myBalances']): ?>
<?= sl_mxSec('My leave balances') ?>
<section class="mx-card mx-mts">
<?php foreach ($L['myBalances'] as $b): if (!$b['eligible']) continue; $of = (float) $b['entitlement'] + (float) $b['adjustments']; ?>
<?= $trk($b['name'], $daysTxt($b['balance']) . ' of ' . $daysTxt($of) . ' days left', $of > 0 ? (int) round(max(0, (float) $b['balance']) / $of * 100) : 0, 'ok') ?>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('calendar', 'No balances yet', 'Balances appear once employees and leave types are set up in HR & Payroll.') ?>
<?php endif; ?>
</div>
<?= sl_mxSec('Leave types · per year') ?>
<section class="mx-card mx-list">
<?php foreach ($L['types'] as $t):
    $notes = [];
    if ($t->accrual === 'monthly') $notes[] = 'Monthly accrual';
    if ((float) $t->carry_forward_max > 0) $notes[] = 'carry forward ' . $daysTxt($t->carry_forward_max);
    if ((int) $t->needs_document) $notes[] = 'Needs a document';
    if ((int) $t->calendar_days) $notes[] = 'Calendar days';
    if (!(int) $t->paid) $notes[] = 'Not paid'; ?>
<?= sl_mxRow('calendar', (string) $t->name, implode(' · ', $notes), '<b>' . h($daysTxt($t->days_per_year) . ' days') . '</b>') ?>
<?php endforeach; ?>
<?php if (!$L['types']): ?><?= sl_mxEmpty('calendar', 'No leave types', 'Add them in HR settings.') ?><?php endif; ?>
</section>
<?= sl_mxSec('Public holidays · not counted as leave days') ?>
<section class="mx-card mx-list">
<?php foreach ($L['holidays'] as $hd): ?>
<?= sl_mxRow('star', (string) $hd->name, sl_date($hd->holiday_date, 'D j M')) ?>
<?php endforeach; ?>
<?php if (!$L['holidays']): ?><?= sl_mxEmpty('star', 'No upcoming public holidays recorded', 'HR settings › Public holidays.') ?><?php endif; ?>
</section>
<div class="mx-btns">
<?php
$types = []; foreach ($L['types'] as $t) $types[(string) $t->id] = (string) $t->name;
$isEmp = (int) cdp_opsVal("SELECT COUNT(*) FROM cdb_hr_employees WHERE user_id = :u", [':u' => $L['me']]) > 0;
$leaveForm = fn(string $who) => '<form class="v2-shb" data-hr-post="leave_apply">' . $who . sl_gSel('Leave type', 'leave_type_id', $types, '', 'Choose') . '<div class="mx-two">' . sl_gIn('First day', 'start_date', 'date', hr_today()) . sl_gIn('Last day', 'end_date', 'date', hr_today()) . '</div>' . sl_gIn('Reason', 'reason', 'text', '', 'maxlength="250"')
    . '<p class="mx-note">Weekends and public holidays are not counted. The request then follows the usual approval.</p><div class="mx-btns"><button type="submit" class="mx-btn">Send the request</button></div></form>';
if ($types && hr_can('leave_approve')) {
    $people = [];
    foreach (cdp_opsQ("SELECT e.user_id, CONCAT(u.fname, ' ', u.lname) name FROM cdb_hr_employees e JOIN cdb_users u ON u.id = e.user_id WHERE e.status <> 'exited' ORDER BY u.fname, u.lname") ?: [] as $pp) $people[(string) $pp->user_id] = trim((string) $pp->name);
    if ($people): sl_phoneSheet('leave-rec', 'Record leave', $leaveForm(sl_gSel('Employee', 'user_id', $people, '', 'Choose'))); ?>
<button type="button" class="mx-btn" data-sheet="leave-rec" aria-haspopup="dialog"><i class="ic ic-sm i-plus" aria-hidden="true"></i>Record leave for an employee</button>
<?php endif; }
if ($types && $isEmp): sl_phoneSheet('leave-me', 'Apply for leave', $leaveForm('')); ?>
<button type="button" class="mx-btn sec" data-sheet="leave-me" aria-haspopup="dialog">Apply for my leave</button>
<?php endif; ?>
</div>
</main>
<?php /* ================================================================ M-HrHub */ elseif ($view === 'dashboard' || $view === 'insights'):
    $H = sl_phoneHrmHub();
    $can = fn($k) => isset($sections[$k]);
?>
<?= sl_gTop('HR & Payroll', '', 'menu.php', $moreRows) ?>
<main class="mx-body">
<section class="mx-k c2">
<?= $kpi('users', 'Active employees', sl_num($H['headcount']), $H['joiners'] ? $H['joiners'] . ' joiner' . ($H['joiners'] === 1 ? '' : 's') . ' in 90 days' : ($H['leavers'] ? $H['leavers'] . ' left in 90 days' : 'no joiners in 90 days'), '', $H['sparkHead'], $can('employees') ? 'hrm.php?view=employees' : '') ?>
<?php if ($H['money']): ?><?= $kpi('dollar', 'Payroll cost', $H['cost'] !== null ? sl_phGhs((int) $H['cost'], true) : '—', $H['costLabel'], '', $H['sparkCost'], $can('payroll') ? 'hrm.php?view=payroll' : '') ?>
<?php else: ?><?= $kpi('calendar', 'On leave today', sl_num($H['onLeave']), 'approved', '', [], $can('leave') ? 'hrm.php?view=leave' : '') ?><?php endif; ?>
<?= $kpi('clock', 'At work now', sl_num($H['atWork']), 'of ' . sl_num($H['dueToday']) . ' due today', $H['atWork'] ? 'up' : '', [], sl_route('Attendance')) ?>
<?= $kpi('alert', 'Waiting for you', sl_num($H['waiting']), $H['waitingText'], $H['waiting'] ? 'warn' : '', [], $can('approvals') ? 'hrm.php?view=approvals' : '') ?>
</section>
<?= $subNav('dashboard') ?>
<section class="mx-act c4">
<?php if ($can('employees')): ?><a href="hrm.php?view=employees"><span><i class="ic i-users" aria-hidden="true"></i></span><small>Employees</small></a><?php endif; ?>
<?php if ($can('leave')): ?><a href="hrm.php?view=leave"><span><i class="ic i-calendar" aria-hidden="true"></i></span><small>Leave</small></a><?php endif; ?>
<?php if ($can('payroll')): ?><a href="hrm.php?view=payroll"><span><i class="ic i-dollar" aria-hidden="true"></i></span><small>Payroll</small></a><?php endif; ?>
<a href="<?= h(sl_route('Attendance')) ?>"><span><i class="ic i-clock" aria-hidden="true"></i></span><small>Attendance</small></a>
<a href="<?= h(sl_route('Attendance')) ?>?view=me"><span><i class="ic i-pin" aria-hidden="true"></i></span><small>Check in</small></a>
<?php if ($user->cdp_hasPermission('view_role_assignment')): ?><a href="<?= h(sl_route('StaffRoles')) ?>"><span><i class="ic i-key" aria-hidden="true"></i></span><small>Roles</small></a><?php endif; ?>
<?php if ($user->cdp_hasPermission('view_activity_logs')): ?><a href="<?= h(sl_route('ActivityLogs')) ?>"><span><i class="ic i-activity" aria-hidden="true"></i></span><small>Activity</small></a><?php endif; ?>
<a href="<?= h(sl_route('StaffProfile')) ?>"><span><i class="ic i-user" aria-hidden="true"></i></span><small>My profile</small></a>
</section>
<?= sl_mxSec('Headcount by department') ?>
<?php if ($H['depts']): ?>
<section class="mx-card mx-mts">
<?php foreach (array_slice($H['depts'], 0, 8) as $i => $dp): ?>
<?= $trk($dp['label'], (string) $dp['n'], (int) round($dp['n'] / $H['maxDept'] * 100), $i === 0 ? 'or' : '') ?>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('users', 'No employees yet', 'Employees are brought in from the staff accounts on the first HR visit.', $can('employees') ? 'Open Employees' : '', 'hrm.php?view=employees') ?>
<?php endif; ?>
<?= sl_mxSec('Approvals (second person)', $can('leave') ? 'Leave' : '', 'hrm.php?view=leave') ?>
<?php if ($H['approvals']): ?>
<section class="mx-card mx-list">
<?php foreach ($H['approvals'] as $a): ?>
<?= sl_mxRow($a['kind'] === 'run' ? 'dollar' : $a['ini'], $a['title'], $a['sub'], sl_pill($a['pill'][0], $a['pill'][1]), $a['href'], $a['kind'] !== 'run') ?>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('check', 'Nothing waits for a second person', 'Payroll runs, leave, pay changes and loans needing approval appear here.') ?>
<?php endif; ?>
<?php if ($can('loans')): ?>
<?= sl_mxSec('Loans & advances', 'All', 'hrm.php?view=loans') ?>
<?php if ($H['loans']): ?>
<section class="mx-card mx-list">
<?php foreach ($H['loans'] as $l): ?>
<?= sl_mxRow($l['ini'], $l['title'], $l['sub'], '<b>' . h($l['amount']) . '</b><small>' . h($l['note']) . '</small>', '', true) ?>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('card', 'No loans or advances', 'Staff loans and salary advances recovered through payroll appear here.') ?>
<?php endif; ?>
<?php endif; ?>
<?= sl_mxSec('Ghana statutory rates') ?>
<section class="mx-card mx-kv">
<?php foreach ($H['rates'] as [$ic, $l, $v]): ?>
<div><span><i class="ic ic-sm i-<?= h($ic) ?>" aria-hidden="true"></i><?= h($l) ?></span><b><?= h($v) ?></b></div>
<?php endforeach; ?>
</section>
<?= sl_mxSec('Needs attention') ?>
<section class="mx-card mx-list">
<?= sl_mxRow('alert', 'Missing pay details', $H['missing'] ? $H['missingWho'] . ' · no bank / MoMo' . ($H['missing'] > 1 ? ' · and ' . ($H['missing'] - 1) . ' more' : '') : 'Everyone has a bank account or MoMo number', $H['missing'] ? sl_pill((string) $H['missing'], 'overdue') : sl_pill('Clear', 'delivered'), $can('employees') ? 'hrm.php?view=employees' : '') ?>
<?= sl_mxRow('calendar', 'Contract & probation expiry', $H['contract'] ? $H['contract'][0]['text'] : 'None ending soon', $H['contract'] ? sl_pill((string) count($H['contract']), 'pending') : sl_pill('Clear', 'delivered')) ?>
<?= sl_mxRow('file', 'Needs a document', $H['docsA'] ? $H['docsA'][0]['text'] : 'Ghana Card, SSNIT card, contract', $H['docsA'] ? sl_pill((string) count($H['docsA']), 'pending') : sl_pill('Clear', 'delivered'), $can('employees') ? 'hrm.php?view=employees' : '') ?>
<?= sl_mxRow('shield', 'Insights & anomalies', 'Ghost workers, duplicate accounts, pay jumps', $H['anomalies'] ? sl_pill((string) $H['anomalies'], 'pending') : sl_pill('Clear', 'delivered'), $can('insights') ? 'hrm.php?view=insights' : '') ?>
</section>
<?= sl_mxSec('More HR') ?>
<section class="mx-card mx-list">
<?php if ($can('performance')): ?><?= sl_mxRow('star', 'Performance', 'Appraisal cycles, KPIs, increments', '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', 'hrm.php?view=performance') ?><?php endif; ?>
<?php if ($can('training')): ?><?= sl_mxRow('book', 'Training', 'Courses, certificates, bonds', '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', 'hrm.php?view=training') ?><?php endif; ?>
<?php if ($can('cases')): ?><?= sl_mxRow('flag', 'Discipline & grievance', 'Case log with a full trail', '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', 'hrm.php?view=cases') ?><?php endif; ?>
<?php if ($can('exits')): ?><?= sl_mxRow('logout', 'Exits & final settlement', 'Notice, clearance, final pay', '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', 'hrm.php?view=exits') ?><?php endif; ?>
<?php if ($can('reports')): ?><?= sl_mxRow('download', 'Reports & returns', 'GRA PAYE, SSNIT, Tier 2/3, GL journal', '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', 'hrm.php?view=reports') ?><?php endif; ?>
<?php if ($can('settings')): ?><?= sl_mxRow('cog', 'HR settings', 'Office sign-in, idle logout, pay groups', '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', 'hrm.php?view=settings') ?><?php endif; ?>
</section>
</main>
<?php /* ================================================================ other sections: compact list */ else: ?>
<?= sl_gTop((string) ($d['label'] ?? 'HR & Payroll'), (string) ($d['lede'] ?? ''), 'hrm.php?view=dashboard', $moreRows) ?>
<main class="mx-body">
<?= $subNav($view) ?>
<?php if ($view === 'my'): ?>
<div class="mx-ban info"><i class="ic ic-sm i-user" aria-hidden="true"></i><span>Your payslips, leave, hours and loans are on your profile.</span></div>
<div class="mx-btns"><a class="mx-btn" href="<?= h(sl_route('StaffProfile')) ?>"><i class="ic ic-sm i-user" aria-hidden="true"></i>Open my profile</a></div>
<?php else: ?>
<div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span>This section’s tables and forms are built for a larger screen. The sections you can open are below.</span></div>
<?php endif; ?>
<?= sl_mxSec('HR & Payroll sections') ?>
<section class="mx-card mx-list">
<?php $icons = ['dashboard' => 'grid', 'insights' => 'spark', 'employees' => 'users', 'attendance' => 'pin', 'leave' => 'calendar', 'time' => 'clock', 'payroll' => 'dollar', 'approvals' => 'check', 'loans' => 'card', 'performance' => 'star', 'training' => 'book', 'cases' => 'flag', 'exits' => 'logout', 'reports' => 'chart', 'settings' => 'cog', 'my' => 'user'];
foreach ((array) ($d['sections'] ?? []) as $s): $n = (int) ($badges[$s['key']] ?? 0); ?>
<?= sl_mxRow($icons[$s['key']] ?? 'grid', $s['label'], $s['lede'], ($n ? sl_pill((string) $n, 'pending') : '') . '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', $s['key'] === 'attendance' ? sl_route('Attendance') : ($s['key'] === 'my' ? sl_route('StaffProfile') : 'hrm.php?view=' . $s['key']), false, $s['key'] === $view ? 'on' : '') ?>
<?php endforeach; ?>
</section>
</main>
<?php endif; ?>
