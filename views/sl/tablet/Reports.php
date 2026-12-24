<?php
/**
 * T-Reports: every report beside the one that is open. $d = views/sl/data/reports.php sl_reportsData(); $rv = report_view.php's data when a report is open.
 * Without one the page shows the figures of the period. The table of a report comes from its own endpoint (dataJs/sl/tablet/money.js). GET from, to, range, g, r and the report's own filters.
 */
require_once __DIR__ . '/_money.php';
require_once CDP_ROOT . '/helpers/sl_reports.php';
require_once CDP_ROOT . '/views/sl/data/phone_settings.php';
$slPhone['nav'] = 'staff';
$slPhone['scripts'][] = 'dataJs/sl/phone/charts.js';
$slPhone['scripts'][] = 'dataJs/sl/tablet/money.js';
$rv = $rv ?? null;
$key = $rv ? (string) $rv['key'] : '';
$from = (string) $d['from']; $to = (string) $d['to'];
$grp = (string) ($_GET['g'] ?? '');
$items = []; $chips = [];
foreach ($d['groups'] as $g) {
    $chips[$g['id']] = [$g['title'], count($g['items'])];
    foreach ($g['items'] as $it) {
        $k = basename(strtok($it['href'], '?#'), '.php');
        $items[] = ['g' => $g['id'], 'icon' => preg_replace('/^i-/', '', $g['icon']), 'k' => sl_report($k) ? $k : '', 'href' => $it['href'], 't' => str_replace(' · ', ', ', $it['title']), 's' => $it['sub'], 'n' => $it['n'], 'by' => array_filter((array) $it['by'], fn($b) => ($x = sl_report(basename(strtok($b['href'], '?#'), '.php'))) && $user->cdp_hasPermission($x['perm']))];
    }
}
if (!isset($chips[$grp])) $grp = '';
$short = ['ship' => 'Parcels', 'cons' => 'Loads', 'pick' => 'Pickups', 'fin' => 'Money', 'sys' => 'People'];
$open = null;
foreach ($items as $it) { if ($it['k'] !== '' && $it['k'] === $key) $open = $it; foreach ($it['by'] as $b) if ($key !== '' && !$open && basename(strtok($b['href'], '?#'), '.php') === $key) $open = $it; }
$link = fn(string $k) => 'report_view.php?' . http_build_query(array_filter(['r' => $k, 'from' => $from, 'to' => $to, 'g' => $grp]));
$spans = ['Week' => date('Y-m-d', strtotime('-6 days')), 'Month' => date('Y-m-d', strtotime('-29 days')), 'Quarter' => date('Y-m-d', strtotime('-89 days')), 'Year' => date('Y-m-d', strtotime('-364 days'))];
echo sl_tmCss() . sl_tabletTop('Reports', $d['reportN'] . ($d['reportN'] === 1 ? ' report' : ' reports'), sl_phoneMayOpen('master_report.php') ? '<a class="tbtn" href="master_report.php"><i class="ic i-gauge" aria-hidden="true"></i>Master report</a>' : '');
$up = '<button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the list"><i class="ic i-left" aria-hidden="true"></i></button>';
?>
<main class="tc fit"><div class="sp2 tm-rps">
<section class="pn tl" aria-label="Reports" data-tb-part="list"><div class="top"><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" data-tm-find aria-label="Find a report" placeholder="Find a report" autocomplete="off" enterkeyhint="search"></label><nav class="chips" aria-label="Kind of report"><a data-tb-swap href="<?= h(sl_url(['g' => null])) ?>"<?= $grp === '' ? ' class="on" aria-current="true"' : '' ?>>All</a><?php foreach ($chips as $k => $c): ?><a data-tb-swap href="<?= h(sl_url(['g' => $k])) ?>"<?= $grp === $k ? ' class="on" aria-current="true"' : '' ?>><?= h($short[$k] ?? $c[0]) ?></a><?php endforeach; ?></nav></div>
<div class="rows" data-tb-scroll="rows"><a class="lr<?= $rv ? '' : ' on' ?>"<?= $rv ? '' : ' aria-current="true"' ?> data-tb-swap href="reports.php?<?= h(http_build_query(array_filter(['from' => $from, 'to' => $to, 'g' => $grp]))) ?>"><span class="gi"><i class="ic i-chart" aria-hidden="true"></i></span><span class="tx"><b>At a glance</b><small>The period on one page</small></span></a>
<?php foreach ($items as $it): if ($grp !== '' && $it['g'] !== $grp) continue; $on = $it === $open; ?><a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h($it['k'] !== '' ? $link($it['k']) : $it['href']) ?>"<?= $it['k'] !== '' ? ' data-tb-swap' : '' ?>><span class="gi <?= $it['g'] === 'fin' ? 'green' : '' ?>"><i class="ic i-<?= h($it['icon']) ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h($it['t']) ?></b><small><?= h($it['s']) ?></small></span><?php if ($it['k'] === ''): ?><i class="ic ic-sm i-right" aria-hidden="true"></i><?php elseif ($it['n'] !== ''): ?><span class="rt"><b><?= h($it['n']) ?></b></span><?php endif; ?></a><?php endforeach; ?>
<?php if (!$items): ?><div class="none"><i class="ic i-lock" aria-hidden="true"></i><b>No report for your role</b></div><?php endif; ?><div class="none" data-tm-none hidden><i class="ic i-search" aria-hidden="true"></i><b>Nothing matches</b><button type="button" class="tbtn" data-tm-all>Show all</button></div></div></section>
<section class="pn tm-pn tm-rpt" aria-label="Report" data-tb-part="detail">
<?php
$rep = $rv['rep'] ?? null;
$p = $rep['params'] ?? [];
$sel = fn(string $k) => (int) ($_GET[$k] ?? 0);
$q = ['range' => str_replace('-', '/', $from) . ' - ' . str_replace('-', '/', $to)];
$fields = '';
if ($rv) {
    $one = function (string $name, string $label, string $all, array $rows, string $f) use ($sel, &$q): string {
        $q[$name] = $sel($name);
        $o = '<select name="' . $name . '" aria-label="' . h($label) . '"><option value="0">' . h($all) . '</option>';
        foreach ($rows as $r) $o .= '<option value="' . (int) $r->id . '"' . ($sel($name) === (int) $r->id ? ' selected' : '') . '>' . h(ucfirst(str_replace('_', ' ', (string) $r->$f))) . '</option>';
        return $o . '</select>';
    };
    if (in_array('status_courier', $p, true)) $fields .= $one('status_courier', 'Status', 'Any status', $rv['statuses'], 'mod_style');
    foreach (['agency', 'agency_courier'] as $k) if (in_array($k, $p, true)) $fields .= $one($k, 'Branch', 'All branches', $rv['agencies'], 'name_branch');
    foreach (['method', 'pay_mode'] as $k) if (in_array($k, $p, true)) $fields .= $one($k, 'Way to pay', 'Any payment', $rv['methods'], 'name_pay');
    if (in_array('customer_id', $p, true)) $fields .= $one('customer_id', 'Customer', 'All customers', $rv['customers'], 'n');
    if (in_array('employee_id', $p, true)) $fields .= $one('employee_id', $rep['drivers'] ? 'Rider' : 'Staff', $rep['drivers'] ? 'All riders' : 'All staff', $rv['employees'], 'n');
}
$qs = http_build_query($q + ['page' => str_starts_with($key, 'report_top_users') ? 'topshipper' : 1, 'per_page' => 50]);
$name = $open ? $open['t'] : ($rep['title'] ?? 'At a glance');
$act = $rv ? 'report_view.php' : 'reports.php';
$back = fn(string $f) => $rv ? sl_url(['from' => $f, 'to' => date('Y-m-d'), 'range' => null]) : sl_url(['from' => $f, 'to' => date('Y-m-d'), 'range' => null]);
?>
<div class="ph in"><?= $up ?><h2><?= h($name) ?></h2><?php if ($rv && $rep['excel']): ?><?= sl_tabletIcon('download', 'Download as a spreadsheet', $rep['excel'] . '?' . $qs, 'download') ?><?php endif; ?><?php if ($rv && $rep['print']): ?><?= sl_tabletIcon('print', 'Print', $rep['print'] . '?' . $qs, 'target="_blank" rel="noopener"') ?><?php endif; ?></div>
<div class="tm-rh"><form method="get" action="<?= $act ?>" class="rowx tm-dates" data-tb-swap><?php if ($rv): ?><input type="hidden" name="r" value="<?= h($key) ?>"><?php endif; if ($grp !== ''): ?><input type="hidden" name="g" value="<?= h($grp) ?>"><?php endif; ?><nav class="chips" aria-label="Period"><?php foreach ($spans as $l => $f): $on = $f === $from && $to === date('Y-m-d'); ?><a data-tb-swap href="<?= h($back($f)) ?>"<?= $on ? ' class="on" aria-current="true"' : '' ?>><?= $l ?></a><?php endforeach; ?></nav><label class="tm-date"><span>From</span><input type="date" name="from" value="<?= h($from) ?>"></label><label class="tm-date"><span>To</span><input type="date" name="to" value="<?= h($to) ?>"></label><?= $fields ?></form>
<?php if ($rv && $open && count($open['by'])): ?><nav class="chips" style="margin-top:12px" aria-label="Same report by"><?php foreach (array_merge([['label' => 'In full', 'href' => $open['k'] . '.php']], $open['by']) as $b): $bk = basename(strtok($b['href'], '?#'), '.php'); if (!sl_report($bk)) continue; ?><a data-tb-swap href="<?= h($link($bk)) ?>"<?= $bk === $key ? ' class="on" aria-current="true"' : '' ?>><?= h($b['label']) ?></a><?php endforeach; ?></nav><?php endif; ?></div>
<?php if ($rv): $st = sl_phReportStats($rep, $from, $to); if ($st): ?><div class="tm-d" style="padding-top:0"><div class="tm-big" style="grid-template-columns:repeat(3,minmax(0,1fr))"><div><small><?= h($st['noun']) ?></small><b><?= h(sl_num($st['n'])) ?></b></div><div><small>Weight</small><b><?= h(sl_num($st['w'], $st['w'] > 0 && $st['w'] < 100 ? 1 : 0) . ' ' . sl_tmLb(($core->weight_p ?? '') ?: 'lb')) ?></b></div><?php if ($st['n']): ?><div><small>On average</small><b><?= h(sl_num($st['w'] / $st['n'], 1) . ' ' . sl_tmLb(($core->weight_p ?? '') ?: 'lb')) ?></b></div><?php endif; ?></div><?php if ($st['n'] && count($st['bars']) > 1): ?><div><div class="ph" style="padding-bottom:8px"><h2><?= str_starts_with((string) $st['bars'][0]['l'], 'W') ? 'Week by week' : 'Over the period' ?></h2></div><?= sl_phoneSquareRow($st['noun'], array_column($st['bars'], 'n'), array_column($st['bars'], 'l')) ?></div><?php endif; ?></div><?php endif; ?>
<div class="tm-out"<?= cdp_financeEnabled() && cdp_canViewMoney($user, 'finance') ? '' : ' data-tm-plain' ?> data-tm-report="<?= h($rep['ajax'] . '?' . $qs) ?>" aria-live="polite"><div class="none"><i class="ic i-chart" aria-hidden="true"></i><b>Loading</b></div></div>
<?php else: $k4 = $d['kpi']; ?>
<div class="tm-d" style="padding-top:0"><div class="tm-big tm-4"><?php foreach ($k4 as $x): if ($x['v'] === '••••') continue; $t = strpos($x['d'], '▲') !== false ? 'up' : (strpos($x['d'], '▼') !== false ? 'dn' : ''); ?><div><small><?= h($x['t']) ?></small><b><?= h($x['v']) ?></b><em class="<?= $t ?>"><?= h(ucfirst(str_replace(['▲ ', '▼ ', ' vs last period'], ['up ', 'down ', ''], $x['d']))) ?></em></div><?php endforeach; ?></div>
<?php $m = $d['monthly']; $last = (int) $m['year'] === (int) date('Y') ? (int) date('n') : 12; $sr = []; foreach ($m['values'] as $i => $v) if (array_sum($v['values'])) $sr[] = [$v['name'], [1, 3, 2][$i] ?? 4, array_slice(array_values($v['values']), 0, $last)];
if ($sr): ?><div><div class="ph"><h2>Parcels by month, <?= (int) $m['year'] ?></h2></div><?= sl_phoneSquareTable(['x' => array_map(fn($i) => date('M', mktime(0, 0, 0, $i, 1)), range(1, $last)), 'series' => $sr, 'title' => 'Parcels by month']) ?></div><?php endif; ?>
<div class="tm-ch"><?php foreach ($d['charts'] as $c): if ($c['kind'] !== 'bars') continue; $vals = $c['series'][0]['values'] ?? []; if (!array_sum($vals)) continue; ?><div><div class="ph"><h2><?= h($c['title']) ?></h2></div><div class="pc"><?= sl_phoneSquareRows(array_slice(array_values(array_filter(array_map(fn($l, $v) => [(string) $l, (float) $v, '', 1], $c['labels'], $vals), fn($x) => $x[1] > 0)), 0, 6)) ?></div></div><?php endforeach; ?></div></div>
<?php endif; ?></section>
</div></main>
