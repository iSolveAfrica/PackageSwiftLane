<?php
/**
 * M-HandoutLog: the Hand-out Log on a staff phone (handover_log.php). $d = sl_handoverLogData()
 * (views/sl/data/handover_log.php): period KPIs, hand-outs per day and per hour, who handed out, every hand-out.
 * Filters are the web page's GET parameters (range, staff, method, mode, q, page).
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once __DIR__ . '/_nb.php';
require_once __DIR__ . '/_e.php';
$slPhone['tab'] = 'Menu';
$kpi = [];
foreach ($d['kpi'] as $k) $kpi[$k['l']] = $k;
$days = $d['days'] ?? [];
$hours = $d['hours'] ?? [];
$trend = fn(string $s) => strpos($s, '▲') === 0 ? 'up' : (strpos($s, '▼') === 0 ? 'down' : '');
$staffName = 'Everyone';
foreach ($d['staffOpts'] as $o) if ($o['id'] === $d['staff']) $staffName = $o['name'];
if ($d['staff'] && $staffName === 'Everyone') $staffName = 'Me';
$methods = ['' => 'Any', 'code' => 'Code checked', 'skipped' => 'Code skipped', 'legacy' => 'Before the log'];
$modes = ['' => 'Air + sea', 'air' => 'Air', 'sea' => 'Sea'];
$pill = ['code' => 'paid', 'skipped' => 'overdue', 'legacy' => 'plain'];
$pages = max(1, (int) ceil(($d['count'] ?? 0) / max(1, $d['per'])));
$filterOpen = isset($_GET['filters']);
$slPhone['scripts'] = array_merge((array) $slPhone['scripts'], ['dataJs/sl/phone_nb.js']);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-nb.css')) ?>">
<?= sl_eCss() ?>
<?= sl_phoneTop('Hand-out Log', $d['rangeL'] . ' · ' . strtolower($staffName === 'Me' ? 'my hand-outs' : $staffName), ['back' => 'menu.php'], sl_phoneMore(sl_eMoreRows('Hand-out Log'))) ?>
<main class="mx-body">
<?php if (!$d['ok']): ?>
<?= sl_mxEmpty('box', 'The hand-out log is not available', 'Its table could not be created. Ask a developer to run the warehouse hand-over migration.') ?>
<?php else: ?>
<nav class="mx-seg" role="tablist" aria-label="Period"><?php foreach ($d['ranges'] as [$k, $l]): $on = $d['range'] === $k; ?><a role="tab" aria-selected="<?= $on ? 'true' : 'false' ?>" class="<?= $on ? 'on' : '' ?>" href="<?= h(sl_url(['range' => $k, 'page' => null, 'from' => null, 'to' => null])) ?>"><?= h($l) ?></a><?php endforeach; ?></nav>
<section class="mx-k c2">
<?php $k = $kpi['Packages handed out'] ?? null; if ($k): ?><div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-box" aria-hidden="true"></i></span><small>Packages handed out</small></div><b><?= h($k['v']) ?></b><em class="<?= $trend($k['s']) ?>"><?= h($k['s']) ?></em><div class="mx-sp" aria-hidden="true"><?= sl_nbSpark(array_column($days, 'n')) ?></div></div><?php endif; ?>
<?php $k = $kpi['Customers served'] ?? null; if ($k): ?><div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-users" aria-hidden="true"></i></span><small>Customers served</small></div><b><?= h($k['v']) ?></b><em><?= h($k['s']) ?></em></div><?php endif; ?>
<?php $k = $kpi['Per day'] ?? null; if ($k): ?><div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-calendar" aria-hidden="true"></i></span><small>Per day</small></div><b><?= h($k['v']) ?></b><em><?= h($k['s']) ?></em></div><?php endif; ?>
<?php $k = $kpi['Code skipped'] ?? null; if ($k): ?><a class="mx-kt" href="<?= h(sl_url(['method' => 'skipped', 'page' => null])) ?>"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-alert" aria-hidden="true"></i></span><small>Code skipped</small></div><b><?= !empty($k['warn']) ? '<span class="nb-r">' . h($k['v']) . '</span>' : h($k['v']) ?></b><em class="<?= !empty($k['warn']) ? 'down' : '' ?>"><?= h($k['s']) ?></em></a><?php endif; ?>
</section>
<div class="nb-flt">
<a href="<?= h(sl_url(['filters' => 1])) ?>#filters"><i class="ic ic-sm i-user" aria-hidden="true"></i><span>Staff</span><b><?= h($staffName) ?></b></a>
<a href="<?= h(sl_url(['filters' => 1])) ?>#filters"><i class="ic ic-sm i-key" aria-hidden="true"></i><span>Pickup code</span><b><?= h($methods[$d['method']] ?? 'Any') ?></b></a>
<a href="<?= h(sl_url(['filters' => 1])) ?>#filters"><i class="ic ic-sm i-layers" aria-hidden="true"></i><span>Mode</span><b><?= h($modes[$d['mode']] ?? 'Air + sea') ?></b></a>
</div>
<form method="get" class="mx-srch" role="search" id="filters"><?php foreach (['range' => $d['range'], 'staff' => $d['staff'] ?: '', 'method' => $d['method'], 'mode' => $d['mode']] as $k => $val): if ($val !== '' && !$filterOpen): ?><input type="hidden" name="<?= h($k) ?>" value="<?= h((string) $val) ?>"><?php endif; endforeach; ?>
<?php if ($filterOpen): ?><input type="hidden" name="range" value="<?= h($d['range']) ?>"><?php endif; ?>
<label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" aria-label="Tracking, customer or locker" placeholder="Tracking, customer or locker" enterkeyhint="search"></label>
<?php if ($filterOpen): ?>
<section class="mx-card mx-form" style="width:100%;margin-top:8px">
<?php if ($d['all']): ?><label class="mx-f"><small>Staff</small><select class="mx-in" name="staff"><option value="">Everyone</option><?php foreach ($d['staffOpts'] as $o): ?><option value="<?= (int) $o['id'] ?>"<?= $o['id'] === $d['staff'] ? ' selected' : '' ?>><?= h($o['name']) ?></option><?php endforeach; ?></select></label><?php endif; ?>
<div class="mx-two"><label class="mx-f"><small>Pickup code</small><select class="mx-in" name="method"><?php foreach ($methods as $k => $l): ?><option value="<?= h($k) ?>"<?= $k === $d['method'] ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select></label>
<label class="mx-f"><small>Mode</small><select class="mx-in" name="mode"><?php foreach ($modes as $k => $l): ?><option value="<?= h($k) ?>"<?= $k === $d['mode'] ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select></label></div>
<div class="mx-btns" style="padding:0"><button type="submit" class="mx-btn">Apply filters</button><a class="mx-btn sec" href="<?= h(sl_url(['filters' => null, 'staff' => null, 'method' => null, 'mode' => null, 'q' => null, 'page' => null])) ?>">Clear</a></div>
</section>
<?php endif; ?>
</form>
<?php if ($days): ?>
<section class="mx-card mx-bars"><div class="mx-bh"><b>Hand-outs per day</b><small><?= h(sl_date($d['from'], 'j M') . ' – ' . sl_date($d['to'], 'j M')) ?></small></div><div class="mx-bc"><?php foreach ($days as $i => $x): ?><span class="<?= $x['d'] === date('Y-m-d') ? 'now' : '' ?>" title="<?= h($x['tip'] ?? ($x['d'] . ': ' . $x['n'])) ?>"><i style="height:<?= max(4, (int) $x['h']) ?>%"></i><small><?= h($x['l']) ?></small></span><?php endforeach; ?></div></section>
<?php endif; ?>
<?php if ($hours && array_sum(array_column($hours, 'n')) > 0): $peakH = null; foreach ($hours as $x) if ($peakH === null || $x['n'] > $peakH['n']) $peakH = $x; ?>
<section class="mx-card mx-bars"><div class="mx-bh"><b>Busy hours</b><small>Peak <?= h($peakH['l']) ?>:00</small></div><div class="mx-bc"><?php foreach ($hours as $x): ?><span class="<?= $x === $peakH ? 'now' : '' ?>" title="<?= h($x['l'] . ':00 · ' . $x['n']) ?>"><i style="height:<?= max(4, (int) $x['h']) ?>%"></i><small><?= h($x['l']) ?></small></span><?php endforeach; ?></div></section>
<?php endif; ?>
<?php if ($d['all']): ?>
<?= sl_mxSec('Who handed out · ' . strtolower($d['rangeL'])) ?>
<p class="mx-note">Tap a name to see only their hand-outs.</p>
<?php if ($d['staffRows']): ?>
<section class="mx-card nb-stfs">
<?php foreach ($d['staffRows'] as $s): ?>
<a class="nb-stf<?= $s['on'] ? ' on' : '' ?>" href="<?= h(sl_url(['staff' => $s['on'] ? null : $s['id'], 'page' => null])) ?>">
<div class="nb-stft"><span class="mx-ava"><?= h($s['ini']) ?></span><span class="mx-rm"><b><?= h($s['name']) ?></b><small><?= (int) $s['cust'] ?> customers · <?= h($s['perDay']) ?> a day · last <?= h($s['last']) ?></small></span><b class="nb-stn"><?= sl_num($s['n']) ?><small><?= (int) $s['share'] ?>%</small></b></div><span class="mx-trk"><i class="or" style="width:<?= max(2, (int) $s['bar']) ?>%"></i></span>
<div class="nb-stfg"><span><small>Today</small><b><?= sl_num($s['today']) ?></b></span><span><small>This week</small><b><?= sl_num($s['week']) ?></b></span><span><small>This month</small><b><?= sl_num($s['month']) ?></b></span><span><small>Unpaid</small><b><?= sl_num($s['unpaid']) ?></b></span></div>
<?php if ($s['sk'] > 0): ?><span class="sl-pill overdue"><?= (int) $s['sk'] ?> skipped</span><?php endif; ?>
</a>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('users', 'Nobody handed out packages in this period') ?>
<?php endif; ?>
<?php endif; ?>
<?= sl_mxSec('Every hand-out', sl_num($d['count']) . ' package' . ($d['count'] === 1 ? '' : 's'), '#handouts') ?>
<?php if ($d['rows']): ?>
<section class="mx-card nb-hos" id="handouts">
<?php foreach ($d['rows'] as $r): ?>
<a class="nb-ho" href="<?= h($r['href']) ?>">
<div class="nb-hoh"><b class="mono"><?= h($r['trk']) ?></b><span class="sl-pill <?= h($pill[$r['method']] ?? 'plain') ?>"><?= h($r['methodL']) ?></span></div>
<div class="nb-hom"><span><?= h($r['cust']) ?><?= $r['lock'] !== '' ? ' · <span class="mono">' . h($r['lock']) . '</span>' : '' ?></span><span class="mono"><?= h($r['w']) ?></span></div>
<div class="nb-hom"><small><?= h(ucfirst($r['module'])) ?> · <?= $r['module'] === 'sea' ? 'package' : 'parcel' ?> · by <?= h($r['by']) ?> · <?= h($r['when']) ?></small><span class="sl-pill <?= $r['paid'] ? 'paid' : 'pending' ?>"><?= $r['paid'] ? 'Paid' : 'Collected at counter' ?></span></div>
<?php if ($r['reason'] !== ''): ?><p class="nb-hor"><i class="ic ic-sm i-alert" aria-hidden="true"></i><?= h($r['reason']) ?></p><?php endif; ?>
</a>
<?php endforeach; ?>
</section>
<?php if ($pages > 1): ?>
<div class="mx-btns" style="flex-direction:row"><?php if ($d['page'] > 1): ?><a class="mx-btn sec" style="flex:1" href="<?= h(sl_url(['page' => $d['page'] - 1])) ?>#handouts">Previous</a><?php endif; ?><?php if ($d['page'] < $pages): ?><a class="mx-btn sec" style="flex:1" href="<?= h(sl_url(['page' => $d['page'] + 1])) ?>#handouts">Next</a><?php endif; ?></div>
<p class="mx-note">Page <?= (int) $d['page'] ?> of <?= (int) $pages ?></p>
<?php endif; ?>
<?php else: ?>
<?= sl_mxEmpty('box', 'No hand-outs in this period', $d['q'] !== '' || $d['method'] !== '' || $d['mode'] !== '' || $d['staff'] ? 'Try another period or clear the filters.' : 'Packages handed over at the counter are logged here.', $d['q'] !== '' || $d['method'] !== '' || $d['mode'] !== '' ? 'Clear filters' : '', sl_url(['staff' => null, 'method' => null, 'mode' => null, 'q' => null, 'page' => null])) ?>
<?php endif; ?>
<div class="mx-btns"><?php if ($user->cdp_hasPermission(['view_warehouse_delivery', 'warehouse_deliver_package'])): ?><a class="mx-btn" href="<?= h(sl_route('WarehouseDelivery')) ?>"><i class="ic ic-sm i-box" aria-hidden="true"></i>Hand out packages</a><?php endif; ?><?php if (cdp_canExportData()): ?><a class="mx-btn sec" href="<?= h(sl_url(['export' => 'csv', 'page' => null])) ?>">Export CSV</a><?php endif; ?></div>
<?php if ($user->cdp_hasPermission('view_activity_logs')): ?>
<?= sl_mxSec('Trail') ?>
<section class="mx-card mx-list"><?= sl_eGo('shield', 'Custody trail', 'Who changed what on each parcel', sl_route('ActivityLogs')) ?></section>
<?php endif; ?>
<?php endif; ?>
</main>
