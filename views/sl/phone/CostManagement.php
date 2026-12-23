<?php
/**
 * Cost Management on a phone (cost_management.php). M-CostMgmt "Cost Management" is the dashboard; planning gets the
 * budget list with the same filters, one budget (view=plan) a summary with the approve / reject form, and the editor,
 * reports and settings a notice plus links (their tables and forms stay on the web view).
 * Data: $d from cost_management.php (view, manage, dash, rows, f, b, shown, current, state, canDecide, monthly, alerts…);
 * figures through cm_fmt() / cm_statusPill() in the budget currency, totals in the base currency ($dash['ccy']).
 */
$view = (string) ($d['view'] ?? 'dashboard');
$manage = !empty($d['manage']);
$csrf = '<input type="hidden" name="' . h(cdp_csrf_param()) . '" value="' . h(cdp_csrf_token()) . '">';
$spark = function (array $bars): string {
    if (!$bars) return '';
    $h = '<div class="mx-sp" aria-hidden="true">';
    foreach ($bars as $b) $h .= '<i class="' . h($b['c']) . '" style="' . h($b['h']) . '"></i>';
    return $h . '</div>';
};
$kpi = function (string $icon, string $label, string $value, string $note, string $tone = '', array $sp = []) use ($spark): string {
    return '<div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-' . h($icon) . '" aria-hidden="true"></i></span><small>' . h($label) . '</small></div><b>' . h($value) . '</b><em class="' . h($tone) . '">' . h($note) . '</em>' . $spark($sp) . '</div>';
};
$trk = function (string $label, string $value, int $pct, string $cls = ''): string {
    return '<div class="mx-mt"><div><span>' . h($label) . '</span><b>' . h($value) . '</b></div><span class="mx-trk"><i class="' . h($cls) . '" style="width:' . max(0, min(100, $pct)) . '%"></i></span></div>';
};
$seg = function (array $tabs, string $on): string {
    $o = '<div class="mx-seg" role="navigation" aria-label="Sections">';
    foreach ($tabs as [$k, $l, $href]) $o .= '<a class="' . ($k === $on ? 'on' : '') . '" href="' . h($href) . '"' . ($k === $on ? ' aria-current="page"' : '') . '>' . h($l) . '</a>';
    return $o . '</div>';
};
/** "GH₵1.24M" / "GH₵46,200": compact money in a currency, for tiles and budget rows. */
$short = function (int $minor, string $ccy): string {
    $sym = cm_symbol($ccy);
    $a = abs($minor) / 100;
    $n = $a >= 1e6 ? rtrim(rtrim(number_format($a / 1e6, 2), '0'), '.') . 'M' : ($a >= 1e5 ? rtrim(rtrim(number_format($a / 1e3, 0), '0'), '.') . 'k' : number_format($a, 0));
    return ($minor < 0 ? '−' : '') . $sym . $n;
};
$pill = function (string $status): string { [$l, $c] = cm_statusPill($status); return sl_pill($l, $c); };
$budgetIcon = fn(array $b) => $b['status'] === 'pending' ? 'hourglass' : ($b['status'] === 'draft' || $b['status'] === 'rejected' ? 'edit' : ($b['status'] === 'closed' ? 'lock' : 'gauge'));
$budgetSub = function (array $b): string {
    $v = 'v' . (int) $b['current_version'];
    $v .= $b['status'] === 'approved' ? ' approved' : ($b['status'] === 'pending' ? ' · awaiting approval' : ($b['status'] === 'draft' ? ' draft' . ((int) $b['approved_version'] > 0 ? ' · adjustment' : '') : ($b['status'] === 'rejected' ? ' rejected' : '')));
    return $b['number'] . ' · ' . $v . ' · ' . ($b['dept_name'] !== '' && $b['dept_name'] !== null ? $b['dept_name'] : 'Company-wide');
};
$budgetRight = function (array $b) use ($pill, $short): string {
    $fig = (array) $b['fig'];
    return $pill((string) $b['status']) . '<b>' . h($b['status'] === 'approved' ? number_format((float) $fig['pct'], 0) . '%' : $short((int) $fig['budget'], (string) $b['currency'])) . '</b>';
};
$fin = '<a class="nc-fin" href="module_controller.php"><i class="ic ic-sm i-sliders" aria-hidden="true"></i><span>Finance module · can be switched off in <b>Settings › Modules</b></span><i class="ic ic-sm i-right" aria-hidden="true"></i></a>';
require_once __DIR__ . '/_g.php';
$moreRows = [
    ['icon' => 'gauge', 'label' => 'Budgets', 'href' => 'cost_management.php?view=planning'],
    ['icon' => 'dollar', 'label' => 'Operating costs', 'href' => sl_route('CostSettings')],
    ['icon' => 'receipt', 'label' => 'Expenses', 'href' => 'accounting_expenses.php'],
];
$flash = '';
if (!empty($d['error'])) $flash .= '<div class="mx-ban bad"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>' . h((string) $d['error']) . '</span></div>';
if (!empty($d['flash'])) $flash .= '<div class="mx-ban ok"><i class="ic ic-sm i-check" aria-hidden="true"></i><span>' . h((string) $d['flash']) . '</span></div>';
$tabs = array_values(array_filter([['dashboard', 'Dashboard', 'cost_management.php'], ['planning', 'Planning', 'cost_management.php?view=planning'], ['reports', 'Reports', 'cost_management.php?view=reports'], $manage ? ['settings', 'Settings', 'cost_management.php?view=settings'] : null]));
$titles = ['dashboard' => '', 'planning' => 'Budget planning', 'plan' => 'Budget', 'new' => 'New budget', 'edit' => 'Edit budget', 'reports' => 'Budget reports', 'settings' => 'Settings'];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-hrm.css')) ?>">
<?php if ($view === 'unavailable'): ?>
<?= sl_gTop('Cost Management', '', sl_route('BillingHub'), $moreRows) ?>
<main class="mx-body">
<div class="mx-ban bad"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>Cost Management could not open its tables. An administrator needs to run migrations/2026_12_02_cost_management.sql.</span></div>
</main>
<?php return; endif; ?>
<?= sl_gTop('Cost Management', $titles[$view] ?? '', $view === 'dashboard' ? sl_route('BillingHub') : 'cost_management.php', $moreRows) ?>
<main class="mx-body">
<?= $flash ?>
<?php /* ================================================================ M-CostMgmt · dashboard */ if ($view === 'dashboard'):
    $dash = (array) ($d['dash'] ?? []);
    $k = (array) ($dash['kpi'] ?? ['budget' => 0, 'actual' => 0, 'commitments' => 0, 'pending' => 0, 'remaining' => 0, 'pct' => 0, 'over' => false]);
    $ccy = (string) ($dash['ccy'] ?? 'GHS');
    $approved = (array) ($dash['budgets'] ?? []);
    $cats = (array) ($dash['cats'] ?? []);
    $alerts = (array) ($dash['alerts'] ?? []);
    $pendingN = (int) ($dash['pendingApprovals'] ?? 0);
    $others = [];
    try { $others = array_filter(cm_budgets(['status' => 'pending']) + [], fn($b) => true); } catch (Throwable $e) { $others = []; }
    $drafts = [];
    try { $drafts = cm_budgets(['status' => 'draft']); } catch (Throwable $e) { $drafts = []; }
    $list = array_slice(array_merge($others, $approved, $drafts), 0, 8);
    $pct = (float) ($k['pct'] ?? 0);
    $availablePct = (int) $k['budget'] > 0 ? (int) round(max(0, (int) $k['remaining']) / (int) $k['budget'] * 100) : 0;
    $years = array_unique(array_map(fn($b) => substr((string) $b['start_date'], 0, 4), $approved));
    $fy = $years ? 'FY' . implode('/', $years) : 'no open budget';
    // cumulative actual vs straight-line budget for the largest approved budget
    $lead = null; $monthly = null;
    foreach ($approved as $b) if (!$lead || (int) $b['fig']['budget'] > (int) $lead['fig']['budget']) $lead = $b;
    if ($lead) { try { $monthly = cm_monthly($lead, $lead['fig']); } catch (Throwable $e) { $monthly = null; } }
    $firstPending = null;
    foreach ($others as $b) { $firstPending = $b; break; }
?>
<section class="mx-k c2">
<?= $kpi('gauge', 'Allocated', $short((int) $k['budget'], $ccy), $fy . ' · ' . count($approved) . ' open budget' . (count($approved) === 1 ? '' : 's')) ?>
<?= $kpi('chart', 'Actual spend', $short((int) $k['actual'], $ccy), (int) $k['budget'] > 0 ? number_format($pct, 0) . '% used' : 'no budget to compare', $pct >= 100 ? 'down' : ($pct >= 80 ? 'warn' : '')) ?>
<?= $kpi('clock', 'Committed', $short((int) $k['commitments'], $ccy), (int) $k['pending'] > 0 ? 'plus ' . $short((int) $k['pending'], $ccy) . ' pending' : 'not yet expensed') ?>
<?= $kpi('check', 'Still available', $short((int) $k['remaining'], $ccy), (int) $k['remaining'] < 0 ? 'over budget' : $availablePct . '%', (int) $k['remaining'] < 0 ? 'down' : 'up') ?>
</section>
<?= $fin ?>
<?= $seg($tabs, 'dashboard') ?>
<?= sl_mxSec('Budget vs actual by category') ?>
<section class="mx-card mx-mts">
<?php if (!$cats): ?><?= sl_mxEmpty('gauge', 'No approved budget yet', 'Once a budget is approved, each category shows how much of its allocation has been spent.', $manage ? 'Create a budget' : '', $manage ? 'cost_management.php?view=new' : '') ?>
<?php else: foreach (array_slice($cats, 0, 6) as $c):
    $bud = (int) $c['budget']; $act = (int) $c['actual'];
    $p = $bud > 0 ? (int) round($act / $bud * 100) : ($act > 0 ? 100 : 0);
    $cls = $bud > 0 && $act > $bud ? 'bad' : ($p >= 90 ? 'warn' : ($p >= 75 ? 'or' : ($p < 50 ? 'ok' : '')));
?>
<?= $trk($c['label'] . ($bud > 0 && $act > $bud ? ' · over budget' : ($bud === 0 ? ' · unbudgeted' : '')), $short($act, $ccy) . ($bud > 0 ? ' of ' . $short($bud, $ccy) : ''), $p, $cls) ?>
<?php endforeach; endif; ?>
</section>
<?php if ($monthly && $lead): $acts = array_values(array_filter($monthly['actual'], fn($v) => $v !== null)); $labels = array_slice($monthly['labels'], 0, count($acts)); $buds = array_slice($monthly['budget'], 0, count($acts));
    $mx = max(1, ...array_merge([0], $acts, $buds)); $n = count($acts); $start = max(0, $n - 12); ?>
<section class="mx-card mx-bars"><div class="mx-bh"><b>Cumulative actual vs straight-line budget (<?= h($lead['currency']) ?>)</b><small><?= h($lead['name']) ?></small></div>
<?php if ($n): ?><?php $cut = fn(array $v) => array_slice($v, $start); echo sl_phoneSquareTable(['x' => array_map(fn($l) => substr($l, 0, 3), $cut($labels)), 'xl' => $cut($labels), 'title' => 'Spent against the plan', 'last' => true, 'pre' => cm_symbol((string) $lead['currency']), 'series' => [['Spent', 1, array_map(fn($v) => $v / 100, $cut($acts))], ['Plan', 2, array_map(fn($v) => $v / 100, $cut($buds))]]]); ?>
<p class="mx-note">Straight-line budget to date: <?= h(cm_fmt((int) end($buds), (string) $lead['currency'], 0)) ?> · actual <?= h(cm_fmt((int) end($acts), (string) $lead['currency'], 0)) ?>.</p>
<?php else: ?><p class="mx-note">The budget period has not started yet.</p><?php endif; ?></section>
<?php endif; ?>
<?= sl_mxSec('Budgets', $manage ? 'New budget' : 'All', $manage ? 'cost_management.php?view=new' : 'cost_management.php?view=planning') ?>
<section class="mx-card mx-list">
<?php if (!$list): ?><?= sl_mxEmpty('gauge', 'No budget yet', 'Plan a budget by type and department, send it for approval and track spend against it.', $manage ? 'Create a budget' : '', $manage ? 'cost_management.php?view=new' : '') ?>
<?php else: foreach ($list as $b): ?>
<?= sl_mxRow($budgetIcon($b), $b['name'], $budgetSub($b), $budgetRight($b), 'cost_management.php?view=plan&id=' . (int) $b['id']) ?>
<?php endforeach; endif; ?>
</section>
<?= sl_mxSec('Alerts sent') ?>
<section class="mx-card mx-list">
<?php if (!$alerts): ?><?= sl_mxEmpty('bell', 'No alert sent yet', 'Alert levels (for example 80% and 100%) are set under Settings › Alerts; crossings are listed here.') ?>
<?php else: foreach ($alerts as $a): $p = (int) round((float) $a['percent']); ?>
<?= sl_mxRow($p >= 100 ? 'alert' : 'bell', $a['budget_name'] . ' reached ' . $p . '%', ((int) $a['notified'] > 0 ? 'E-mailed ' . (int) $a['notified'] . ' recipient' . ((int) $a['notified'] === 1 ? '' : 's') : 'In-app only') . ' · ' . $a['level_name'] . ' · ' . $a['number'], sl_pill($p . '%', $p >= 100 ? 'overdue' : 'pending') . '<small>' . h(sl_date($a['sent_at'], 'j M')) . '</small>', 'cost_management.php?view=plan&id=' . (int) $a['budget_id']) ?>
<?php endforeach; endif; ?>
</section>
<?= sl_mxSec('Data integration') ?>
<section class="mx-card mx-list">
<?= sl_mxRow('dollar', 'Operating costs', 'Rates used for shipment profit', '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', sl_route('CostSettings')) ?>
<?= sl_mxRow('receipt', 'Expenses', !empty($d['ledger']) ? 'Accounting › Expenses feeds actuals' : 'Accounting ledger not set up yet', '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', 'accounting_expenses.php') ?>
<?= sl_mxRow('users', 'Payroll', 'Locked runs feed staff costs', '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', 'hrm.php?view=payroll') ?>
</section>
<div class="mx-btns">
<?php if ($firstPending): ?><a class="mx-btn" href="cost_management.php?view=plan&id=<?= (int) $firstPending['id'] ?>"><i class="ic ic-sm i-check" aria-hidden="true"></i>Review <?= h($firstPending['name']) ?></a><?php endif; ?>
<?php if ($manage): ?><a class="mx-btn<?= $firstPending ? ' sec' : '' ?>" href="cost_management.php?view=new">Create a budget</a><?php endif; ?>
</div>
<?php if ($pendingN > count($others)): ?><p class="mx-note"><?= $pendingN ?> budget version<?= $pendingN === 1 ? '' : 's' ?> awaiting approval in all.</p><?php endif; ?>
<?php /* ================================================================ planning list */ elseif ($view === 'planning'): $rows = (array) ($d['rows'] ?? []); $f = (array) ($d['f'] ?? []); $status = (string) ($f['status'] ?? ''); $q = (string) ($f['q'] ?? ''); ?>
<?= $fin ?>
<?= $seg($tabs, 'planning') ?>
<form class="mx-srch" method="get" action="cost_management.php"><input type="hidden" name="view" value="planning"><?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= h($status) ?>"><?php endif; ?><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($q) ?>" aria-label="Find a budget: number or name" placeholder="Find a budget: number or name"></label></form>
<div class="nc-chips">
<?php foreach (['' => 'All', 'draft' => 'Drafts', 'pending' => 'Awaiting approval', 'approved' => 'Approved', 'closed' => 'Closed'] as $k => $l): ?><a class="<?= $status === $k ? 'on' : '' ?>" href="cost_management.php?view=planning<?= $k !== '' ? '&status=' . $k : '' ?><?= $q !== '' ? '&q=' . rawurlencode($q) : '' ?>"><?= h($l) ?></a><?php endforeach; ?>
</div>
<?= sl_mxSec('Budgets · ' . count($rows), cdp_canExportData() ? 'Export CSV' : '', 'cost_management.php?view=planning&export=csv' . ($status !== '' ? '&status=' . $status : '') . ($q !== '' ? '&q=' . rawurlencode($q) : '')) ?>
<section class="mx-card mx-list">
<?php if (!$rows): ?><?= sl_mxEmpty('gauge', 'No budget here', $q !== '' || $status !== '' ? 'Nothing matches this filter.' : 'Plan a budget by type and department, send it for approval and track spend against it.', $manage ? 'Create a budget' : '', $manage ? 'cost_management.php?view=new' : '') ?>
<?php else: foreach (array_slice($rows, 0, 60) as $b): ?>
<?= sl_mxRow($budgetIcon($b), $b['name'], $budgetSub($b) . ' · ' . sl_date($b['start_date'], 'M y') . ' – ' . sl_date($b['end_date'], 'M y'), $budgetRight($b), 'cost_management.php?view=plan&id=' . (int) $b['id']) ?>
<?php endforeach; endif; ?>
</section>
<?php if ($manage): ?><div class="mx-btns"><a class="mx-btn" href="cost_management.php?view=new"><i class="ic ic-sm i-plus" aria-hidden="true"></i>Create a budget</a></div><?php endif; ?>
<?php /* ================================================================ one budget */ elseif ($view === 'plan' && isset($d['b'])):
    $b = (array) $d['b']; $shown = (array) $d['shown']; $fig = (array) $shown['fig']; $ccy = (string) $b['currency']; $current = $d['current'] ? (array) $d['current'] : null; $state = $d['state'];
    $usePct = (float) $fig['pct'];
    $cls = !empty($fig['over']) ? 'bad' : ($usePct >= 90 ? 'warn' : ($usePct >= 75 ? 'or' : 'ok'));
    $nextStep = $state && ($state['next']['state'] ?? '') === 'pending' ? (array) ($state['next']['step'] ?? []) : null;
?>
<section class="mx-card nc-rec">
<div class="nc-rech"><span class="mx-rm"><b><?= h($b['name']) ?></b><small><?= h($b['number'] . ' · ' . ($b['type_name'] ?? '') . ' · ' . ($b['dept_name'] !== '' ? $b['dept_name'] : 'Company-wide') . ' · ' . sl_date($b['start_date'], 'j M Y') . ' – ' . sl_date($b['end_date'], 'j M Y')) ?></small></span><?= $pill((string) $b['status']) ?></div>
<div class="nc-3"><span><small>Budget v<?= (int) $shown['version_no'] ?></small><b><?= h($short((int) $fig['budget'], $ccy)) ?></b></span><span><small>Actual</small><b><?= h($short((int) $fig['actual'], $ccy)) ?></b></span><span><small>Remaining</small><b><?= h($short((int) $fig['remaining'], $ccy)) ?></b></span></div>
<?= $trk(number_format($usePct, 0) . '% used' . ((int) $fig['commitments'] > 0 ? ' · ' . $short((int) $fig['commitments'], $ccy) . ' committed' : ''), cm_fmt((int) $fig['actual'], $ccy, 0) . ' of ' . cm_fmt((int) $fig['budget'], $ccy, 0), (int) round($usePct), $cls) ?>
<?php if (!empty($fig['rate_missing'])): ?><p class="mx-note">No exchange rate from the base currency to <?= h($ccy) ?>: actuals are shown unconverted.</p><?php endif; ?>
<?php if (!empty($b['description'])): ?><p class="mx-note"><?= h((string) $b['description']) ?></p><?php endif; ?>
</section>
<?php if ($nextStep): ?>
<div class="mx-ban info"><i class="ic ic-sm i-hourglass" aria-hidden="true"></i><span>v<?= (int) $current['version_no'] ?> is awaiting approval<?= !empty($nextStep['name']) ? ' · step “' . h((string) $nextStep['name']) . '”' : '' ?>.</span></div>
<?php if (!empty($d['canDecide'])): ?>
<form method="post" action="cost_management.php?view=plan&id=<?= (int) $b['id'] ?>" class="mx-card mx-form">
<?= $csrf ?><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
<label class="mx-f"><small>Note (required to reject)</small><div class="mx-in area"><textarea name="note" rows="2" maxlength="1000" placeholder="Why you approve or reject this version"></textarea></div></label>
<div class="ph-hr-two"><button type="submit" name="op" value="reject" class="mx-btn bad"><i class="ic ic-sm i-x" aria-hidden="true"></i>Reject</button><button type="submit" name="op" value="approve" class="mx-btn"><i class="ic ic-sm i-check" aria-hidden="true"></i>Approve</button></div>
</form>
<?php endif; endif; ?>
<?= sl_mxSec('Lines · v' . (int) $shown['version_no']) ?>
<section class="mx-card mx-mts">
<?php $lines = (array) ($fig['lines'] ?? []); if (!$lines): ?><?= sl_mxEmpty('gauge', 'No lines in this version', 'The whole amount is tracked against company-wide spend.') ?>
<?php else: foreach (array_slice($lines, 0, 12) as $l): $amt = (int) $l['amount']; $act = $l['actual']; $p = $act === null ? 0 : ($amt > 0 ? (int) round((int) $act / $amt * 100) : 100); ?>
<?= $trk((string) ($l['category_name'] ?: 'Uncategorised') . ($act !== null && (int) $act > $amt ? ' · over' : ''), ($act === null ? '—' : $short((int) $act, $ccy)) . ' of ' . $short($amt, $ccy), $p, $act !== null && (int) $act > $amt ? 'bad' : ($p >= 90 ? 'warn' : '')) ?>
<?php endforeach; if (count($lines) > 12): ?><p class="mx-note">+<?= count($lines) - 12 ?> more lines on the web view.</p><?php endif; endif; ?>
</section>
<?php $hist = (array) ($d['history'] ?? []); if ($hist): ?>
<?= sl_mxSec('Decisions') ?>
<section class="mx-card mx-list">
<?php foreach (array_slice($hist, 0, 6) as $hh): ?>
<?= sl_mxRow(($hh['decision'] ?? '') === 'approved' ? 'check' : 'x', 'v' . (int) $hh['version_no'] . ' ' . ($hh['decision'] ?? ''), trim(cm_userName((int) ($hh['decided_by'] ?? 0)) . (!empty($hh['note']) ? ' · ' . $hh['note'] : '')), '<small>' . h(sl_date($hh['decided_at'] ?? '', 'j M')) . '</small>') ?>
<?php endforeach; ?>
</section>
<?php endif; ?>
<div class="mx-btns">
<?php if ($manage && $current && in_array($current['status'], ['draft', 'rejected'], true) && $b['status'] !== 'closed'): ?><a class="mx-btn" href="cost_management.php?view=edit&id=<?= (int) $b['id'] ?>"><i class="ic ic-sm i-edit" aria-hidden="true"></i>Edit v<?= (int) $current['version_no'] ?></a><?php endif; ?>
<a class="mx-btn sec" href="cost_management.php?view=planning">All budgets</a>
</div>
<p class="mx-note">Submitting, adjusting, discarding and closing a budget, and its monthly table and audit trail, are on the web view.</p>
<?php /* ================================================================ reports / settings / editor: computer */ else: ?>
<?= $fin ?>
<?= $seg($tabs, in_array($view, ['new', 'edit'], true) ? 'planning' : $view) ?>
<?php if ($view === 'reports'): $rep = (array) ($d['rep'] ?? []); $list = cm_reportList(); $report = (string) ($d['report'] ?? 'bva'); ?>
<div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span><?= cdp_canExportData() ? 'Report tables are built for a larger screen. Export any of them as CSV from here.' : 'Report tables are built for a larger screen. Open them on a computer; an administrator can export them.' ?></span></div>
<?= sl_mxSec('Budget reports') ?>
<section class="mx-card mx-list">
<?php foreach ($list as $k => $r): $label = is_array($r) ? (string) ($r[0] ?? $r['name'] ?? $k) : (string) $r; ?>
<?= sl_mxRow('chart', $label, $k === $report && isset($rep['rows']) ? count((array) $rep['rows']) . ' row' . (count((array) $rep['rows']) === 1 ? '' : 's') : '', cdp_canExportData() ? '<i class="ic ic-sm mx-ch i-download" aria-hidden="true"></i>' : '', cdp_canExportData() ? 'cost_management.php?view=reports&report=' . rawurlencode($k) . '&export=csv' : '', false, $k === $report ? 'on' : '') ?>
<?php endforeach; ?>
</section>
<?php else: ?>
<div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span><?= $view === 'settings' ? 'Cost Management settings (types, categories, approval steps, alert levels, rates) are edited on a computer.' : 'The budget editor is built for a computer: open Cost Management › Planning there to ' . ($view === 'new' ? 'create' : 'edit') . ' a budget.' ?></span></div>
<?php if ($view === 'settings' && $manage): ?>
<?= sl_mxSec('Settings groups') ?>
<section class="mx-card mx-list">
<?php foreach (cm_settingsGroups() as $k => $g): $label = is_array($g) ? (string) ($g[0] ?? $g['name'] ?? $k) : (string) $g; ?>
<?= sl_mxRow('sliders', $label, '', '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', 'cost_management.php?view=settings&group=' . rawurlencode($k)) ?>
<?php endforeach; ?>
</section>
<?php endif; ?>
<div class="mx-btns"><a class="mx-btn sec" href="cost_management.php?view=planning">Back to planning</a></div>
<?php endif; ?>
<?php endif; ?>
</main>
