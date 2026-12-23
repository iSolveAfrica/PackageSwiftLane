<?php
/**
 * T-HR (hrm.php): overview, the leave calendar with the requests beside it, one payroll run, and the people. ?view= as on the phone.
 * $d from hrm.php lists only the sections this person may open; the figures come from views/sl/data/phone_hrm.php and the buttons
 * post through dataJs/sl/phone_hrm.js to the same endpoint, which checks every action again.
 */
require_once __DIR__ . '/_mg.php';
require_once CDP_ROOT . '/views/sl/data/phone_hrm.php';
require_once CDP_ROOT . '/views/sl/phone/_charts.php';
require_once CDP_ROOT . '/views/sl/phone/_g.php';
$view = (string) ($d['view'] ?? 'dashboard');
$view = $view === 'insights' ? 'dashboard' : $view;
$sec = array_map(fn($s) => ['label' => str_replace(' & ', ' and ', (string) $s['label']), 'lede' => str_replace([' & ', ' / '], [' and ', ' or '], (string) $s['lede'])] + $s, array_column((array) ($d['sections'] ?? []), null, 'key'));
$tidy = fn(string $t) => (string) preg_replace_callback('/\b\d{4}-\d\d-\d\d\b/', fn($m) => sl_date($m[0], 'j M Y'), $t);
$bad = (array) ($d['badges'] ?? []);
$can = fn(string $k): bool => isset($sec[$k]);
$days = fn($n) => rtrim(rtrim(number_format((float) $n, 1), '0'), '.');
$nd = fn($n) => $days($n) . ((float) $n == 1 ? ' day' : ' days');
$span = fn(string $a, string $b) => str_replace(' → ', ' to ', sl_phSpan($a, $b));
$seg = [];
foreach (['dashboard' => 'Overview', 'leave' => 'Leave', 'payroll' => 'Payroll', 'employees' => 'Records'] as $k => $l) if ($can($k)) $seg[] = [$l, 'hrm.php?view=' . $k, $k === $view];
$seg = count($seg) > 1 ? mg_seg($seg, 'HR') : '';
$rest = array_diff_key($sec, array_flip(['dashboard', 'leave', 'payroll', 'employees', 'insights', 'my', 'attendance']));
$icons = ['time' => 'clock', 'approvals' => 'check', 'loans' => 'card', 'performance' => 'star', 'training' => 'book', 'cases' => 'flag', 'exits' => 'logout', 'reports' => 'chart', 'settings' => 'cog'];
$more = mg_more(array_merge([['icon' => 'calendar', 'label' => 'My HR', 'href' => 'my_hr.php'], ['icon' => 'pin', 'label' => 'My check-in', 'href' => 'attendance.php?view=me'], ['icon' => 'clock', 'label' => 'Attendance', 'href' => sl_route('Attendance')]],
    array_map(fn($s) => ['icon' => $icons[$s['key']] ?? 'grid', 'label' => $s['label'], 'href' => 'hrm.php?view=' . $s['key']], array_values($rest))));
sl_gHrAsk();
array_push($slPhone['scripts'], 'dataJs/sl/phone_hrm.js', 'dataJs/sl/tablet/manage.js');
echo mg_css() . sl_phoneChartCss();
if (empty($d['ready'])): echo sl_tabletTop('HR', '', $more); ?><main class="tc"><?= mg_none('alert', 'HR is not ready', 'An administrator needs to run the database upgrade for it.') ?></main><?php return; endif;

/* ---- leave ---- */
if ($view === 'leave'):
    $canDecide = hr_can(['leave_approve', 'hr_view']);
    $L = sl_phoneHrmLeave($canDecide);
    $month = preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', (string) ($_GET['month'] ?? '')) ? $_GET['month'] : substr(hr_today(), 0, 7);
    $m1 = strtotime($month . '-01');
    $from = strtotime('monday this week', $m1);
    $to = strtotime('sunday this week', strtotime(date('Y-m-t', $m1)));
    $scope = ['from' => date('Y-m-d', $from), 'to' => date('Y-m-d', $to)] + ($canDecide ? [] : ['manager_id' => $L['me']]);
    $away = [];
    foreach (['approved' => 'info', 'pending_manager' => 'wait', 'pending_hr' => 'wait'] as $st => $c) foreach (hr_leaveRequests($scope + ['status' => $st]) as $r) $away[] = ['n' => (string) $r->name, 't' => (string) $r->type_name, 'a' => $r->start_date, 'b' => $r->end_date, 'c' => $c === 'info' && stripos((string) $r->type_name, 'sick') !== false ? 'sick' : $c];
    $hol = array_column(sl_rows('SELECT name, holiday_date FROM cdb_hr_holidays WHERE holiday_date BETWEEN :a AND :b', [':a' => $scope['from'], ':b' => $scope['to']]), 'name', 'holiday_date');
    $day = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['day'] ?? '')) && strtotime($_GET['day']) >= $from && strtotime($_GET['day']) <= $to ? $_GET['day'] : (substr(hr_today(), 0, 7) === $month ? hr_today() : date('Y-m-d', $m1));
    $on = fn(string $x) => array_values(array_filter($away, fn($r) => $r['a'] <= $x && $r['b'] >= $x));
    $go = fn(array $o) => h(sl_url($o + ['tab' => null]));
    $types = [];
    foreach ($L['types'] as $t) $types[(string) $t->id] = (string) $t->name;
    $sel = fn(string $label, string $name, array $o) => '<label class="fld"><span>' . h($label) . '</span><select name="' . h($name) . '" required><option value="">Choose</option>' . implode('', array_map(fn($k) => '<option value="' . h((string) $k) . '">' . h($o[$k]) . '</option>', array_keys($o))) . '</select></label>';
    $form = fn(string $who) => '<form class="mg-form" data-hr-post="leave_apply">' . $who . $sel('Kind of leave', 'leave_type_id', $types) . '<div class="mg-c"><label class="fld"><span>First day</span><input type="date" name="start_date" value="' . h(hr_today()) . '" required></label><label class="fld"><span>Last day</span><input type="date" name="end_date" value="' . h(hr_today()) . '" required></label></div><label class="fld"><span>Why, if you like</span><input name="reason" maxlength="250"></label><button type="submit" class="tbtn pri wide">Send</button></form>';
    $act = $ask = '';
    $people = [];
    if ($types && hr_can('leave_approve')) foreach (hr_employees() as $e) if ($e['status'] !== 'exited') $people[(string) $e['user_id']] = trim((string) $e['name']);
    if ($types && hr_employeeRow($L['me'])) { sl_phoneSheet('leave-me', 'My leave', $form('')); $ask = '<button type="button" class="tbtn' . ($people ? '' : ' pri') . '" data-sheet="leave-me" aria-haspopup="dialog">Ask for my leave</button>'; }
    if ($people) { sl_phoneSheet('leave-rec', 'Record leave', $form($sel('Person', 'user_id', $people))); $act .= '<button type="button" class="tbtn pri" data-sheet="leave-rec" aria-haspopup="dialog"><i class="ic i-plus" aria-hidden="true"></i>Record leave</button>'; }
    $word = ['info' => ['Approved', 'onway'], 'wait' => ['Asked', 'pending'], 'sick' => ['Sick', 'overdue']];
?>
<?= sl_tabletTop('Leave', implode(' · ', array_filter([$L['pendingN'] ? sl_num($L['pendingN']) . ' waiting' : 'Nothing waiting', sl_num($L['onToday']) . ' away today'])), $seg . $more . ($act ?: $ask)) ?>
<main class="tc fit"><div class="mg-main">
<section class="pn clip mg-cal" data-tb-part="cal" aria-label="Leave calendar"><div class="mg-top"><h2><?= h(date('F Y', $m1)) ?></h2><span class="mg-key"><i class="info"></i>Approved<i class="wait"></i>Asked<i class="sick"></i>Sick<i class="free"></i>Holiday</span><a class="mx-ib" data-tb-swap href="<?= $go(['month' => date('Y-m', strtotime('-1 month', $m1)), 'day' => null]) ?>" aria-label="Month before"><i class="ic i-left" aria-hidden="true"></i></a><a class="mx-ib" data-tb-swap href="<?= $go(['month' => date('Y-m', strtotime('+1 month', $m1)), 'day' => null]) ?>" aria-label="Next month"><i class="ic i-right" aria-hidden="true"></i></a></div>
<div class="mg-wk" aria-hidden="true"><?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $w): ?><span><?= $w ?></span><?php endforeach; ?></div>
<div class="mg-mo" style="--w:<?= (int) round(($to - $from) / 604800 + .4) ?>"><?php for ($x = $from; $x <= $to; $x = strtotime('+1 day', $x)): $k = date('Y-m-d', $x); $p = $on($k); $h = $hol[$k] ?? ''; $free = (int) date('N', $x) > 5; $room = $h !== '' ? 1 : 2; ?>
<a data-tb-swap href="<?= $go(['day' => $k]) ?>" class="<?= trim((date('Y-m', $x) !== $month ? 'out ' : '') . ($free ? 'we ' : '') . ($k === $day ? 'on ' : '') . ($k === hr_today() ? 'now' : '')) ?>"<?= $k === $day ? ' aria-current="date"' : '' ?> aria-label="<?= h(date('l j F', $x) . ($h !== '' ? ', ' . $h : '') . ', ' . (count($p) ? count($p) . ' away' : 'nobody away')) ?>"><b><?= date('j', $x) ?></b><?php if ($h !== ''): ?><span class="free"><?= h($h) ?></span><?php endif; ?><?php foreach (array_slice($p, 0, count($p) > $room ? $room - 1 : $room) as $r): ?><span class="<?= $r['c'] ?>"><?= h(strtok($r['n'], ' ')) ?></span><?php endforeach; if (count($p) > $room): ?><span class="info"><?= count($p) - $room + 1 ?><?= $room > 1 ? ' more' : ' away' ?></span><?php endif; ?></a>
<?php endfor; ?></div></section>
<div class="mg-col" data-tb-part="side">
<section class="pn clip"><div class="ph in"><h2>Waiting for you</h2><?= $L['pendingN'] ? '<span class="sl-pill pending">' . sl_num($L['pendingN']) . ' waiting</span>' : '' ?></div><div class="mg-rows">
<?php foreach ($L['requests'] as $r): ?><div class="mg-ask"><div class="lr still"><span class="av" aria-hidden="true"><?= h($r['ini']) ?></span><span class="tx"><b><?= h($r['name']) ?></b><small><?= h($r['type'] . ' · ' . str_replace(' → ', ' to ', $r['dates'])) ?></small></span><span class="rt"><b><?= h($nd($r['days'])) ?></b><?= $r['left'] !== '—' ? h(strtok($r['left'], ' ')) . ' left' : '' ?></span></div>
<?php if ($r['reason'] !== '' || !$r['paid'] || $r['doc']): ?><p><?= h(trim($r['reason'] . (!$r['paid'] ? ' Not paid, comes off the month.' : ''))) ?><?php if ($r['doc']): ?> <a href="ajax/hrm/hrm_ajax.php?action=doc_download&amp;id=<?= (int) $r['doc']['id'] ?>"><?= h($r['doc']['title']) ?></a><?php endif; ?></p><?php endif; ?>
<?php if ($r['mine']): ?><p>Your own. Somebody else decides.</p><?php else: ?><div class="mg-c"><button type="button" class="tbtn" data-hr-post="leave_decide" data-p-id="<?= (int) $r['id'] ?>" data-p-decision="reject" data-hr-note="Why do you say no?" data-hr-note-field="comment">Decline</button><button type="button" class="tbtn pri" data-hr-post="leave_decide" data-p-id="<?= (int) $r['id'] ?>" data-p-decision="approve" data-hr-confirm="Approve <?= h($nd($r['days'])) ?> of <?= h(lcfirst($r['type'])) ?> for <?= h($r['name']) ?>?">Approve</button></div><?php endif; ?></div><?php endforeach; ?>
<?php if (!$L['requests']) echo mg_none('check', 'Nothing waiting'); ?></div></section>
<?= mg_card('Away on ' . sl_date($day, 'j F'), implode('', array_map(fn($r) => mg_row('', $r['n'], $r['t'] . ' · until ' . sl_date($r['b'], 'j M'), ['ini' => sl_initials($r['n']), 'pill' => $word[$r['c']]]), $on($day))) ?: mg_none(isset($hol[$day]) ? 'star' : 'users', $hol[$day] ?? 'Nobody is away')) ?>
<?php $bl = $L['balances'] ?: array_map(fn($b) => ['name' => $b['name'], 'left' => $b['balance'], 'of' => $b['entitlement'] + $b['adjustments'], 'pct' => ($b['entitlement'] + $b['adjustments']) > 0 ? max(0, $b['balance']) / ($b['entitlement'] + $b['adjustments']) * 100 : 0], array_filter($L['myBalances'], fn($b) => $b['eligible']));
if ($bl): ?><section class="pn pad"><div class="ph"><h2><?= $L['balances'] ? 'Yearly leave left' : 'My leave left' ?></h2></div><?php if ($L['balances']): ?><div class="mg-line"><span>Taken this year</span><b><?= h($nd($L['takenYear'])) ?></b></div><?php if ($L['canSeeMoney']): ?><div class="mg-line"><span>Worth of what is left</span><b><?= h(sl_phGhs($L['liability'], true)) ?></b></div><?php endif; endif; ?><?php foreach ($bl as $b): ?><div class="mg-line"><span><?= h($b['name']) ?></span><b><?= h($days($b['left']) . ' of ' . $days($b['of'])) ?></b></div><div class="bar"><i style="width:<?= (int) max(0, min(100, $b['pct'])) ?>%"></i></div><?php endforeach; ?></section><?php endif; ?>
<?php if ($L['types']): ?><section class="pn pad"><div class="ph"><h2>Kinds of leave</h2></div><?php foreach ($L['types'] as $t): ?><div class="mg-line"><span><?= h($t->name) ?><small><?= h(implode(', ', array_filter([(int) $t->needs_document ? 'needs a document' : '', !(int) $t->paid ? 'not paid' : '', (float) $t->carry_forward_max > 0 ? $nd($t->carry_forward_max) . ' may move to next year' : '']))) ?></small></span><b><?= h($nd($t->days_per_year)) ?></b></div><?php endforeach; ?><?= $act !== '' ? str_replace('class="tbtn', 'class="tbtn wide', $ask) : '' ?></section><?php endif; ?>
</div></div></main>
<?php
/* ---- payroll ---- */
elseif ($view === 'payroll'):
    $p = sl_phoneHrmPayroll((int) ($_GET['run'] ?? 0));
    $run = $p['run'];
    if (!$run): echo sl_tabletTop('Payroll', '', $seg . $more); ?><main class="tc"><?= mg_none('dollar', 'No payroll yet', 'The first month is made on a computer.') ?></main><?php return; endif;
    $st = (string) $run->status;
    $say = ['draft' => ['Waiting for approval', 'pending'], 'approved' => ['Approved, not locked yet', 'onway'], 'locked' => ['Locked', 'delivered'], 'rejected' => ['Refused', 'overdue'], 'reversed' => ['Taken back', 'plain']];
    $ex = fn(string $kind, string $f = 'csv') => 'ajax/hrm/hrm_ajax.php?action=export&kind=' . $kind . '&run_id=' . (int) $run->id . '&format=' . $f;
    $pc = fn(int $x) => $p['totalCost'] > 0 ? round($x / $p['totalCost'] * 100) . '% of the cost' : '';
    $main = '';
    if ($p['canApprove']) $main = '<button type="button" class="tbtn" data-hr-post="run_decide" data-p-id="' . (int) $run->id . '" data-p-decision="reject" data-hr-note="Why do you say no?" data-hr-note-field="note">Decline</button><button type="button" class="tbtn pri" data-hr-post="run_decide" data-p-id="' . (int) $run->id . '" data-p-decision="approve" data-hr-confirm="Approve ' . h($run->ref) . '? It can then be locked."><i class="ic i-check" aria-hidden="true"></i>Approve</button>';
    elseif ($p['canLock']) $main = '<button type="button" class="tbtn pri" data-hr-post="run_lock" data-p-id="' . (int) $run->id . '" data-hr-confirm="Lock ' . h($run->ref) . '? Payslips become final and loan repayments are posted."><i class="ic i-lock" aria-hidden="true"></i>Lock</button>';
    elseif ($st === 'locked' && hr_can('payroll_lock')) $main = '<button type="button" class="tbtn pri" data-hr-post="email_payslips" data-p-id="' . (int) $run->id . '" data-hr-confirm="Email every payslip of ' . h($run->ref) . ' as a protected PDF?"><i class="ic i-mail" aria-hidden="true"></i>Email payslips</button>';
    if (cdp_canExportData()) {
        $f = [['download', 'All pay, for a spreadsheet', 'CSV', $ex('register')], ['download', 'All pay, for Excel', 'One row for each person', $ex('register', 'xlsx')], ['print', 'All pay, to print or sign', 'PDF', $ex('register', 'pdf')], ['download', 'GRA tax return', 'PAYE for the month', $ex('paye')], ['download', 'SSNIT contributions', 'Tier 1', $ex('ssnit')], ['download', 'Tier 2 and Tier 3', 'By trustee', $ex('tier2')], ['book', 'For the books', 'Journal for accounting', $ex('gl')]];
        if ($st === 'locked') $f[] = ['card', 'Bank and MoMo payments', 'Payment files of this month', $ex('bank')];
        sl_phoneSheet('files', 'Download', implode('', array_map(fn($r) => sl_phoneSheetRow(['icon' => $r[0], 'label' => $r[1], 'sub' => $r[2], 'href' => $r[3], 'attrs' => '']), $f)));
        $main = '<button type="button" class="tbtn" data-sheet="files" aria-haspopup="dialog"><i class="ic i-download" aria-hidden="true"></i>Download</button>' . $main;
    }
    $runs = array_map(fn($r) => [sl_date($r->period . '-01', 'M Y'), 'hrm.php?view=payroll&run=' . (int) $r->id, (int) $r->id === (int) $run->id, null], array_slice($p['runs'], 0, 12));
?>
<?= sl_tabletTop('Payroll', sl_date($run->period . '-01', 'F Y') . ' · ' . $run->ref, $seg . $more . $main) ?>
<main class="tc"><?php if (count($runs) > 1): ?><nav class="chips" style="margin-bottom:14px" aria-label="Month"><?php foreach ($runs as [$l, $u, $o]): ?><a href="<?= h($u) ?>"<?= $o ? ' class="on" aria-current="page"' : '' ?>><?= h($l) ?></a><?php endforeach; ?></nav><?php endif; ?>
<?php if ($st === 'draft'): ?><div class="note"><i class="ic i-users" aria-hidden="true"></i><span>Made by <?= h($p['preparedBy'] ?: 'HR') ?>. <?= (int) $run->prepared_by === $p['me'] ? 'You made it, so somebody else must approve it.' : 'Somebody else must approve it.' ?></span></div><?php elseif (in_array($st, ['rejected', 'reversed'], true) && ($why = $st === 'rejected' ? $run->decision_note : $run->reversal_reason)): ?><div class="note bad"><i class="ic i-alert" aria-hidden="true"></i><span><?= h($why) ?></span></div><?php endif; ?>
<div class="g"><section class="hero s12 mg-pay"><div><small>To pay out</small><h2><?= h(sl_phGhs($p['net'])) ?></h2><span class="sl-pill <?= $say[$st][1] ?? 'plain' ?>"><?= h($say[$st][0] ?? $st) ?></span></div>
<?php foreach ([['Before deductions', $p['gross'], (int) $run->headcount . ' people'], ['Tax', $p['paye'], 'Due ' . $p['dueDay']], ['SSNIT', $p['ssnit'], 'Tier 1 and Tier 2'], ['Whole cost', $p['totalCost'], $p['fx'] !== '' ? 'USD rate ' . $p['fx'] : ($run->pay_group_name ?: 'Everybody')]] as [$l, $x, $s]): ?><div><small><?= h($l) ?></small><b><?= h(sl_phGhs($x, true)) ?></b><small><?= h($s) ?></small></div><?php endforeach; ?></section>
<section class="pn clip s8"><div class="ph in"><h2>Payslips</h2><small><?= count($p['slips']) ?></small></div><?php if ($p['slips']): ?><div class="mg-x"><table class="tbl"><thead><tr><th>Person</th><th class="n">Before</th><th class="n">Tax</th><th class="n">SSNIT</th><th class="n">To pay</th></tr></thead><tbody><?php foreach ($p['slips'] as $s): ?><tr><td><a href="ajax/hrm/hrm_ajax.php?action=payslip_pdf&amp;id=<?= (int) $s->id ?>" target="_blank" rel="noopener"><div class="who"><span class="av" aria-hidden="true"><?= h(sl_initials((string) $s->employee_name)) ?></span><span class="tx"><b><?= h($s->employee_name) ?></b><small><?= h(['salary' => 'Monthly', 'hourly' => $days((int) $s->hours / 100) . ' hours', 'daily' => 'By the day'][$s->pay_type] ?? (string) $s->pay_type) ?></small></span></div></a></td><td class="n"><?= h(sl_phGhs($s->gross)) ?></td><td class="n"><?= h(sl_phGhs($s->paye)) ?></td><td class="n"><?= h(sl_phGhs($s->ssnit_employee)) ?></td><td class="n"><b><?= h(sl_phGhs($s->net)) ?></b></td></tr><?php endforeach; ?></tbody></table></div><?php else: echo mg_none('receipt', 'No payslips yet'); endif; ?></section>
<div class="s4 mg-stack"><?= mg_card('To look at', implode('', array_map(fn($f) => mg_row('', $f['name'], $f['sub'], ['ini' => $f['ini'], 'wrap' => 1, 'pill' => $f['pill']]), array_slice($p['flagged'], 0, 8))) ?: mg_none('check', 'Nothing stands out')) ?>
<section class="pn pad"><div class="ph"><h2>Where it goes</h2></div><?php foreach ([['To people', $p['net']], ['Tax', $p['paye']], ['SSNIT and other deductions', $p['empSsnit'] + $p['otherDed']], ['Paid by the company on top', $p['employer']]] as [$l, $x]): ?><div class="mg-line"><span><?= h($l) ?><small><?= h($pc((int) $x)) ?></small></span><b><?= h(sl_phGhs($x)) ?></b></div><?php endforeach; ?>
<div class="mg-line"><span>Tier 1, to SSNIT</span><b><?= h(sl_phGhs($p['tier1'])) ?></b></div><div class="mg-line"><span>Tier 2, to the trustee</span><b><?= h(sl_phGhs($p['tier2'])) ?></b></div></section></div>
</div></main>
<?php
/* ---- people ---- */
elseif ($view === 'employees'):
    require_once CDP_ROOT . '/views/sl/data/staff_profile.php';
    $q = trim((string) ($_GET['q'] ?? ''));
    $st = in_array($_GET['status'] ?? '', ['active', 'exited'], true) ? $_GET['status'] : '';
    $all = hr_employees($q !== '' ? ['q' => $q] : []);
    $list = array_values(array_filter($all, fn($e) => $st === '' || $e['status'] === $st));
    $sel = (int) ($_GET['sel'] ?? 0);
    $row = null;
    foreach ($list as $e) if ((int) $e['user_id'] === $sel) $row = $e;
    $row = $row ?? ($list[0] ?? null);
    $n = array_count_values(array_column($all, 'status'));
    $u = fn(?string $s) => sl_url(['status' => $s, 'sel' => null]);
?>
<?= sl_tabletTop('Records', sl_num(count($all)) . (count($all) === 1 ? ' person' : ' people'), $seg . $more) ?>
<main class="tc fit"><div class="sp2"><section class="pn tl" aria-label="People" data-tb-part="list"><div class="top"><?= mg_search('hrm.php', 'Name, number or job', $q, ['view' => 'employees', 'status' => $st]) ?><?= mg_chips(array_filter([['All', $u(null), $st === '', count($all)], ['Working', $u('active'), $st === 'active', $n['active'] ?? 0], ($n['exited'] ?? 0) || $st === 'exited' ? ['Left', $u('exited'), $st === 'exited', $n['exited'] ?? 0] : null]), 'State') ?></div>
<div class="rows" data-tb-scroll="rows"><?php foreach ($list as $e) echo mg_row('', (string) $e['name'], implode(' · ', array_filter([$e['job_title'], $e['employee_no']])), ['ini' => sl_initials((string) $e['name']), 'href' => sl_url(['sel' => (int) $e['user_id']]), 'attrs' => 'data-tb-swap', 'on' => $row && $e['user_id'] === $row['user_id'], 'right' => $e['status'] === 'active' ? '<span class="rt">' . h((string) ($e['department_name'] ?? '')) . '</span>' : '<span class="sl-pill plain">' . h($e['status'] === 'exited' ? 'Left' : ucfirst((string) $e['status'])) . '</span>']);
if (!$list) echo mg_none('search', 'Nobody matches'); ?></div></section>
<section class="pn clip mg-sp" aria-label="Person" data-tb-part="detail"><?php $p = $row ? sl_staffProfileData($user, $core, (int) $row['user_id']) : null;
if ($p && empty($p['denied'])) { $ptab = (string) ($_GET['tab'] ?? 'papers'); $puser = true; $inHr = true; include __DIR__ . '/_staff_detail.php'; }
elseif ($row) { ?><div class="mg-h"><?= mg_up() ?><span class="av lg" aria-hidden="true"><?= h(sl_initials((string) $row['name'])) ?></span><div><h2><?= h($row['name']) ?></h2><small><?= h((string) $row['job_title']) ?></small></div></div><div class="mg-in"><?= mg_kv([['Number', $row['employee_no']], ['Started', $row['hire_date'] ? sl_date($row['hire_date'], 'j M Y') : ''], ['Contract', ucfirst((string) $row['contract_type'])], ['Pay by', ['bank' => 'Bank', 'momo' => 'MoMo', 'cash' => 'Cash'][$row['pay_method']] ?? '']]) ?></div><?php }
else echo mg_none('users', 'Nobody chosen'); ?></section></div></main>
<?php
/* ---- overview ---- */
elseif ($view === 'dashboard'):
    $H = sl_phoneHrmHub();
    $look = [['alert', 'Pay details missing', $H['missing'] ? $H['missingWho'] . ($H['missing'] > 1 ? ' and ' . ($H['missing'] - 1) . ' more' : '') : 'Everybody has a bank or MoMo account', $H['missing'], $can('employees') ? 'hrm.php?view=employees' : ''], ['calendar', 'Contracts that end soon', $H['contract'] ? $tidy((string) $H['contract'][0]['text']) : 'None', count($H['contract']), ''], ['file', 'Papers missing', $H['docsA'] ? $tidy((string) $H['docsA'][0]['text']) : 'None', count($H['docsA']), $can('employees') ? 'hrm.php?view=employees' : ''], ['shield', 'Odd in the pay', $H['anomalies'] ? 'Same account twice, sudden jumps, people who left' : 'Nothing found', $H['anomalies'], $can('payroll') ? 'hrm.php?view=payroll' : '']];
?>
<?= sl_tabletTop('HR', implode(' · ', [sl_num($H['headcount']) . ' people', sl_num($H['atWork']) . ' at work now']), $seg . $more) ?>
<main class="tc"><div class="mg-kp mg-k4"><?= sl_tabletTile(['users', 'People', sl_num($H['headcount']), 'note' => $H['joiners'] ? $H['joiners'] . ' new in 90 days' : 'Nobody new in 90 days', 'href' => $can('employees') ? 'hrm.php?view=employees' : ''], true) . ($H['money'] ? sl_tabletTile(['dollar', 'Payroll cost', $H['cost'] !== null ? sl_phGhs((int) $H['cost'], true) : 'None yet', 'note' => $H['costLabel'], 'href' => $can('payroll') ? 'hrm.php?view=payroll' : ''], true) : '') . sl_tabletTile(['calendar', 'Away today', sl_num($H['onLeave']), 'note' => 'Approved leave', 'href' => $can('leave') ? 'hrm.php?view=leave' : ''], true) . sl_tabletTile(['alert', 'Waiting', sl_num($H['waiting']), 'note' => ucfirst($H['waitingText']), 'tone' => $H['waiting'] ? 'wn' : ''], true) ?></div>
<div class="mg-two-col" style="margin-top:16px"><div>
<?= mg_card('Waiting for a second person', implode('', array_map(fn($a) => mg_row($a['kind'] === 'run' ? 'dollar' : 'calendar', $a['title'], str_replace(' → ', ' to ', $a['sub']), ($a['kind'] === 'run' ? [] : ['ini' => $a['ini']]) + ['href' => $a['href'], 'pill' => $a['pill']]), $H['approvals'])) ?: mg_none('check', 'Nothing waiting')) ?>
<?= mg_card('To look at', implode('', array_map(fn($r) => mg_row($r[0], $r[1], $r[2], ['tone' => 'plain', 'href' => $r[4], 'pill' => $r[3] ? [sl_num($r[3]), 'pending'] : ['Good', 'delivered']]), $look))) ?>
<?php if ($can('loans')): ?><?= mg_card('Loans and advances', implode('', array_map(fn($l) => mg_row('', $l['title'], $l['sub'], ['ini' => $l['ini'], 'right' => '<span class="rt"><b>' . h($l['amount']) . '</b>' . h($l['note']) . '</span>']), $H['loans'])) ?: mg_none('card', 'No loans')) ?><?php endif; ?></div><div>
<section class="pn pad"><div class="ph"><h2>People by department</h2></div><?= $H['depts'] ? sl_phoneSquareRows(array_map(fn($x) => [$x['label'], $x['n'], '', 1], array_slice($H['depts'], 0, 8))) : mg_none('users', 'No departments yet') ?></section>
<?php if ($rest): ?><?= mg_card('More of HR', implode('', array_map(fn($s) => mg_row($icons[$s['key']] ?? 'grid', $s['label'], $s['lede'], ['tone' => 'plain', 'href' => 'hrm.php?view=' . $s['key']] + (!empty($bad[$s['key']]) ? ['pill' => [sl_num($bad[$s['key']]), 'pending']] : [])), array_values($rest)))) ?><?php endif; ?>
<section class="pn pad"><div class="ph"><h2>Rates in Ghana today</h2></div><?php foreach ($H['rates'] as [$i, $l, $x]): ?><div class="mg-line"><span><?= h(str_replace(' → ', ', to ', $l)) ?></span><b><?= h($x) ?></b></div><?php endforeach; ?></section>
</div></div></main>
<?php
/* ---- parts that are worked on at a computer, as on the phone ---- */
else: ?>
<?= sl_tabletTop(str_replace(' & ', ' and ', (string) ($d['label'] ?? 'HR')), $view === 'my' ? '' : 'Worked on at a computer', $more, $can('dashboard') ? 'hrm.php' : sl_route('Main')) ?>
<main class="tc"><?= mg_card('What you can open here', implode('', array_map(fn($s) => mg_row(['dashboard' => 'grid', 'leave' => 'calendar', 'payroll' => 'dollar', 'employees' => 'users', 'attendance' => 'pin', 'my' => 'user'][$s['key']], $s['label'], $s['lede'], ['tone' => 'plain', 'href' => $s['key'] === 'attendance' ? sl_route('Attendance') : ($s['key'] === 'my' ? 'my_hr.php' : 'hrm.php?view=' . $s['key'])]), array_values(array_intersect_key($sec, array_flip(['dashboard', 'leave', 'payroll', 'employees', 'attendance', 'my'])))))) ?></main>
<?php endif; ?>
