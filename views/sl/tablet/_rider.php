<?php
/**
 * T-Riders: the riders and one of them, shared by Drivers.php (drivers_list.php) and RiderDetail.php (rider_detail.php).
 * Needs $list = sl_driversData() or null and $r = sl_riderDetailData() or null (views/sl/data/riders.php).
 * Money shows to people who may see it; pausing is the web list's own action (ajax/sl/staff_status_ajax.php).
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/helpers/sl_phone_centres.php';
require_once CDP_ROOT . '/views/sl/phone/_e.php';
require_once CDP_ROOT . '/views/sl/phone/_charts.php';
$slPhone['nav'] = 'staff';
$money = cdp_financeEnabled() && ($user->cdp_hasPermission(['view_financial_overview', 'manage_rider_fees']) || sl_userIs('superadmin'));
$rows = []; $canPause = false;
if ($r) {
    $t = $r['today']; $m = $r['month'];
    $next = null; foreach ($r['run'] as $k) if ($k['state'] === 'open') { $next = $k; break; }
    $tel = slpc_tel($r['phone']); $wa = slpc_wa($r['phone']);
    $week = slpc_riderDaily(7, (int) $r['id']);
    $canPause = $r['canEdit'] && $user->cdp_hasPermission('edit_user');
    $rows = sl_phoneMayRows([$r['canEdit'] ? ['icon' => 'edit', 'label' => 'Edit ' . $r['fname'], 'href' => 'drivers_edit.php?user=' . (int) $r['id']] : null, $r['canDispatch'] ? ['icon' => 'route', 'label' => 'Dispatch board', 'href' => sl_route('RiderDispatch')] : null, ['icon' => 'message', 'label' => 'Send a message', 'href' => sl_route('ComposeMessage', ['to' => $r['id']])]]);
    $pill = ['onway' => 'transit'][$r['st'][1]] ?? $r['st'][1];
}
$rows[] = ['icon' => 'pin', 'label' => 'Live map', 'href' => sl_route('RiderTracking')];
sl_phoneSheet('more', 'More actions', implode('', array_map('sl_phoneSheetRow', $rows)));
$sets = $list ? ['all' => ['All', $list['n']], 'route' => ['Busy', $list['tot']['onroute']], 'avail' => ['Free', $list['tot']['avail']], 'off' => ['Paused', $list['tot']['off']], 'licence' => ['Papers', $list['tot']['licBad']]] : [];
$fees = $money && sl_phoneMayRows([['icon' => 'sliders', 'label' => '', 'href' => sl_route('RiderSettings')]]);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/tablet/ops.css')) ?>">
<?= sl_phoneChartCss() ?>
<?= sl_tabletTop('Riders', $list ? sl_num($list['tot']['onroute']) . ' busy, ' . sl_num($list['tot']['avail']) . ' free · ' . sl_num($list['tot']['done']) . ' done ' . strtolower($list['label']) : '', ($fees ? '<nav class="op-seg" aria-label="Riders"><a class="on" aria-current="page" href="' . h(sl_route('Drivers')) . '">Riders</a><a href="' . h(sl_route('RiderSettings')) . '">Fees</a></nav>' : '') . sl_tabletIcon('more', 'More actions', '', 'data-sheet="more" aria-haspopup="dialog"') . ($list && $list['canAdd'] ? '<a class="tbtn pri" href="' . h(sl_route('InviteStaff')) . '"><i class="ic i-plus" aria-hidden="true"></i>Add rider</a>' : '')) ?>
<main class="tc fit"><div class="<?= $list ? 'sp3' : 'op-side' ?>">
<?php if ($list): ?><section class="pn tl" aria-label="Riders" data-tb-part="list"><div class="top"><form method="get" role="search" data-tb-swap><input type="hidden" name="filter" value="<?= h($list['filter']) ?>"><input type="hidden" name="period" value="<?= h($list['period']) ?>"><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($list['q']) ?>" aria-label="Find a rider" placeholder="Name, phone or plate" autocomplete="off" enterkeyhint="search"></label></form>
<nav class="chips" aria-label="Show"><?php foreach ($sets as $k => [$l, $n]): if ($k === 'licence' && !$n) continue; ?><a<?= $k === $list['filter'] ? ' class="on" aria-current="true"' : '' ?> href="<?= h(sl_url(['filter' => $k, 'page' => null, 'id' => null])) ?>" data-tb-swap><?= $l ?><em><?= sl_num($n) ?></em></a><?php endforeach; ?></nav></div>
<div class="rows" data-tb-scroll="rows"><?php foreach ($list['rows'] as $x): $on = $r && $x['id'] === (int) $r['id']; ?><a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['id' => $x['id'], 'hp' => null])) ?>" data-tb-swap><span class="av" aria-hidden="true"><?= h($x['ini']) ?></span><span class="tx"><b><?= h($x['name']) ?></b><small><?= h($x['zone'] ?: ucfirst(preg_replace('/^Vehicle (?=.)/', '', $x['veh']))) ?></small></span><span class="rt"><span class="sl-pill <?= ['onway' => 'transit'][$x['cls']] ?? h($x['cls']) ?>"><?= ['Available' => 'Free', 'Suspended' => 'Paused'][$x['st']] ?? h($x['st']) ?></span><?= $x['assigned'] ? (int) $x['done'] . ' of ' . (int) $x['assigned'] : 'No jobs' ?></span></a><?php endforeach; ?>
<?php if (!$list['rows']): ?><div class="none"><i class="ic i-users" aria-hidden="true"></i><b><?= $list['q'] !== '' ? 'No match' : 'No riders here' ?></b></div><?php endif; ?></div><?= sl_tabletPager((int) $list['count'], (int) $list['per'], (int) $list['page']) ?></section><?php endif; ?>
<div class="op-ct" data-tb-part="one"><?php if (!$r): ?><section class="pn op-none"><div class="none" style="height:100%"><i class="ic i-wheel" aria-hidden="true"></i><b>No rider chosen</b></div></section>
<?php else: ?>
<section class="pn scr" aria-label="<?= h($r['name']) ?>"><div class="op-in">
<div class="hero"><div class="rowx"><?= $list ? '<button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the list"><i class="ic i-left" aria-hidden="true"></i></button>' : '' ?><?php if ($r['photo']): ?><img class="op-face" src="<?= h($r['photo']) ?>" alt=""><?php else: ?><span class="av op-av" style="background:#3A3935;color:#FAF9F7" aria-hidden="true"><?= h($r['ini']) ?></span><?php endif; ?><span class="tx"><h2><?= h($r['name']) ?></h2><small><?= h(ucfirst(preg_replace('/^Vehicle (?=.)/', '', $r['veh'])) . ($r['zone'] !== '—' ? ' · ' . $r['zone'] : '')) ?></small></span><span class="sl-pill <?= h($pill) ?>"><?= ['Available' => 'Free', 'Suspended' => 'Paused'][$r['st'][0]] ?? h($r['st'][0]) ?></span></div>
<div class="op-bar"><i style="width:<?= (int) sl_pct($t['done'], max(1, $t['assigned'])) ?>%"></i></div><small><?= $t['assigned'] ? (int) $t['done'] . ' of ' . (int) $t['assigned'] . ' done' . ($t['failed'] ? ', ' . (int) $t['failed'] . ' failed' : '') . ($next ? ' · next ' . h($next['cust']) : '') : 'No jobs today' ?></small></div>
<div class="op-acts"><?php if ($tel): ?><a class="tbtn" href="<?= h($tel) ?>"><i class="ic i-phone" aria-hidden="true"></i>Call</a><?php endif; ?><?php if ($wa): ?><a class="tbtn" href="<?= h($wa) ?>" target="_blank" rel="noopener"><i class="ic i-whatsapp" aria-hidden="true"></i>WhatsApp</a><?php endif; ?><a class="tbtn" href="<?= h(sl_route('RiderTracking', ['rider' => $r['id']])) ?>"><i class="ic i-pin" aria-hidden="true"></i>See live</a><?php if ($r['canDispatch'] && $r['active']): ?><a class="tbtn pri" href="<?= h(sl_route('RiderDispatch')) ?>"><i class="ic i-plus" aria-hidden="true"></i>Assign job</a><?php endif; ?></div>
<div><div class="ph"><h2><?= $r['run'] ? 'Today' : 'Last jobs' ?></h2></div>
<?php if ($r['run']): ?><div class="stp"><?php foreach ($r['run'] as $k): ?><div class="<?= $k['state'] === 'done' ? 'ok' : ($next && $k['id'] === $next['id'] ? 'now' : '') ?>"><i><i class="ic ic-sm i-<?= $k['state'] === 'done' ? 'check' : ($k['state'] === 'failed' ? 'x' : ($k['pickup'] ? 'home' : 'pin')) ?>" aria-hidden="true"></i></i><a href="<?= h(sl_route('ShipmentDetail', ['id' => $k['id']])) ?>" data-tb-pane class="op-stl"><b><?= h($k['cust']) ?></b><small><?= h($k['addr'] !== '—' ? $k['addr'] : $k['trk']) ?></small></a><span><?= h($k['at'] ?: $k['st']) ?></span></div><?php endforeach; ?></div>
<?php elseif ($r['history']): foreach (array_slice($r['history'], 0, 12) as $k): ?><a class="lr" style="padding-left:0;padding-right:0" href="<?= h(sl_route('ShipmentDetail', ['id' => $k['id']])) ?>" data-tb-pane><span class="tx"><b><?= h($k['who']) ?></b><small><span class="mono"><?= h($k['trk']) ?></span> · <?= h($k['kind']) ?></small></span><span class="rt"><span class="sl-pill <?= ['onway' => 'transit'][$k['cls']] ?? h($k['cls']) ?>"><?= h(str_replace('_', ' ', $k['st'])) ?></span><?= h($k['date']) ?></span></a><?php endforeach; else: ?><div class="none"><i class="ic i-box" aria-hidden="true"></i><b>No jobs yet</b></div><?php endif; ?></div>
</div></section>
<section class="pn scr" aria-label="Figures and papers"><div class="op-in op-fill">
<div class="ph"><h2>Last 7 days</h2><span style="color:var(--muted);font-size:14px"><?= sl_num(array_sum(array_column($week, 'n'))) ?> done</span></div>
<div class="op-wk"><?= sl_phoneSquareRow('Jobs done', array_column($week, 'n'), array_map(fn($x) => date('D', strtotime($x['d'])), $week), ['c' => 3, 'xl' => array_map(fn($x) => $x['d'] === date('Y-m-d') ? 'Today' : date('l j M', strtotime($x['d'])), $week)]) ?></div>
<div class="kv"><?php if ($money): ?><div><small>Earned this month</small><b><?= h(sl_money($m['rid'])) ?></b></div><div><small>Not settled yet</small><b><?= h($r['due'] ? $r['due']['txt'] : sl_money(0)) ?></b></div><?php endif; ?><div><small>Done this month</small><b><?= sl_num($m['done']) ?><?= $m['failed'] ? ', ' . (int) $m['failed'] . ' failed' : '' ?></b></div><div><small>Jobs ever</small><b><?= sl_num($r['life']['n']) ?></b></div><div><small>Phone</small><b><?= h($r['phone']) ?></b></div><div><small>Rider since</small><b><?= h($r['since']) ?></b></div></div>
<div><div class="ph"><h2>Papers</h2></div><div class="op-cr <?= $r['lic'][2] === 'ok' ? 'ok' : ($r['lic'][2] === 'warn' ? 'warn' : 'bad') ?>"><i class="op-cd"><i class="ic i-<?= $r['lic'][2] === 'ok' ? 'check' : 'alert' ?>" aria-hidden="true"></i></i><span class="tx"><b>Driving licence</b><small><?= h($r['lic'][1]) ?></small></span></div><?php if ($r['idDoc'] !== ''): ?><div class="op-cr ok"><i class="op-cd"><i class="ic i-user" aria-hidden="true"></i></i><span class="tx"><b>Identity card</b><small><?= h($r['idDoc']) ?></small></span></div><?php endif; ?><?php if ($r['plate'] !== ''): ?><div class="op-cr"><i class="op-cd"><i class="ic i-truck" aria-hidden="true"></i></i><span class="tx"><b><?= h($r['plate']) ?></b><small><?= h($r['region'] ?: 'Number plate') ?></small></span></div><?php endif; ?></div>
<?php if ($canPause): ?><button type="button" class="tbtn wide <?= $r['active'] ? 'bad' : 'pri' ?>" style="margin-top:auto" data-sl-action="ajax/sl/staff_status_ajax.php" data-p-op="<?= $r['active'] ? 'suspend' : 'activate' ?>" data-p-id="<?= (int) $r['id'] ?>" data-sl-confirm="<?= h($r['active'] ? 'Pause ' . $r['name'] . '? They cannot sign in until you turn them back on.' : 'Turn ' . $r['name'] . ' back on?') ?>" data-sl-reload><?= $r['active'] ? 'Pause' : 'Turn on' ?> <?= h($r['fname']) ?></button><?php endif; ?>
</div></section>
<?php endif; ?></div>
</div></main>
