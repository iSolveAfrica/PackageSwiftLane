<?php
/**
 * T-Overview: the staff home on a tablet. Same figures and rules as the phone home (views/sl/phone/_home.php):
 * what needs this person, their role's figures, charts for managers, flights, work and activity side by side.
 */
include CDP_ROOT . '/views/sl/phone/_home.php';
$hour = (int) date('G');
$hi = ($hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening'));
$hello = $hi . ', ' . $me['first'];
$flights = $can('view_freight') && sl_rhHas('cdb_freight_schedules') ? sl_rhRows("SELECT id, mode, voyage_no, origin, destination, departs_at, arrives_at, status, capacity_booked, capacity_unit FROM cdb_freight_schedules WHERE status IN ('in_transit','boarding','delayed','scheduled') AND COALESCE(arrives_at, departs_at) >= NOW() - INTERVAL 2 DAY ORDER BY FIELD(status,'in_transit','delayed','boarding','scheduled'), COALESCE(arrives_at, departs_at) LIMIT 3") : [];
$fl = function ($f) { // how far along, a word for it, and its pill
    $a = strtotime((string) $f->departs_at); $b = strtotime((string) $f->arrives_at);
    $pct = $f->status === 'in_transit' && $a && $b > $a ? max(4, min(98, (int) round((time() - $a) / ($b - $a) * 100))) : ($f->status === 'boarding' ? 4 : 0);
    if ($f->status === 'delayed') return [$pct, 'Delayed', 'overdue'];
    if ($f->status === 'in_transit') return [$pct, $b ? ($b >= time() ? 'Lands ' : 'Was due ') . sl_date($f->arrives_at, date('Y-m-d', $b) === date('Y-m-d') ? 'H:i' : 'D H:i') : ($f->mode === 'sea' ? 'At sea' : 'In the air'), $b && $b < time() ? 'pending' : 'transit'];
    return [$pct, ($f->status === 'boarding' ? 'Boarding' : 'Leaves ' . sl_date($f->departs_at, 'D H:i')), 'pending'];
};
$work = [];
foreach ($desk as $x) $work[] = $x;
foreach ($moreWork as $w) if (count($work) < 6) $work[] = [$w['icon'], $w['title'], $w['sub'], $w['pill'], $w['cls'] === 'overdue', $w['href']];
$seen = []; $work = array_values(array_filter($work, function ($x) use (&$seen) { $k = $x[1] . $x[5]; return isset($seen[$k]) ? false : ($seen[$k] = true); }));
$queues = array_slice(array_values(array_filter($d['queues'] ?? [], fn($q) => (int) str_replace(',', '', (string) $q['n']) > 0)), 0, 5);
$first = $work[0] ?? null;
$acts = array_slice($ph['activity'], 0, 5);
$cols = array_filter([(bool) $work, (bool) $flights, (bool) $queues && !$ownDesk && !$charts, (bool) $acts]);
$w = count($cols) >= 4 ? 's3 p6' : (count($cols) === 3 ? 's4 p6' : (count($cols) === 2 ? 's6 p6' : ''));
?>
<?= preg_replace('/<h1>' . preg_quote(h($hi), '/') . '/', '<h1><span data-sl-greet>' . h($hi) . '</span>', sl_tabletTop($hello, date('l j F') . ' · ' . $wsPlace, '<a class="find" aria-label="Find a parcel, person or page" href="' . h(sl_route('LockerSearch')) . '"><i class="ic i-search" aria-hidden="true"></i><span>Find a parcel, person or page</span></a>' . sl_tabletIcon('bell', 'Alerts', sl_route('Notifications'), '', (int) $ph['unread'])), 1) ?>
<main class="tc">
<section class="g">
<div class="hero s5" style="justify-content:space-between;gap:18px"><div class="rowx"><small>Needs you today</small><button type="button" class="sl-pill pending push" data-sheet="ws" aria-haspopup="dialog" style="border:0;cursor:pointer;min-height:44px;height:44px;border-radius:22px;padding:0 16px"><?= h($rv['label']) ?></button></div>
<div><h2><?= $first ? h($first[1]) : 'Nothing needs you' ?></h2><small><?= h($first ? trim($first[2]) . ($nNeeds > 1 ? ($first[2] !== '' ? ' · ' : '') . 'and ' . ($nNeeds - 1) . ' more' : '') : $done . ' done today') ?></small></div>
<div class="rowx wrapx"><?php if ($first): ?><a class="tbtn gold" href="<?= h($first[5]) ?>"><?= h(in_array($first[3], ['Now', 'Watch', 'High', ''], true) ? 'Look now' : $first[3]) ?></a><?php endif; ?><a class="tbtn" style="background:#2E2D2A;color:#FAF9F7" href="<?= h($deskHref) ?>">My queue</a><a class="tbtn" style="background:#2E2D2A;color:#FAF9F7" href="<?= sl_navAllowed('ops:member', []) ? 'attendance.php' : h(sl_route('Workspace')) ?>"><?= h($shiftL) ?></a></div></div>
<div class="s7"><div class="g" style="height:100%">
<?php foreach (array_slice($rv['kpis'], 0, 4) as $k) echo sl_tabletTile([$k['icon'], $k['label'], $k['value'], 'note' => $k['note'], 'tone' => ['up' => 'up', 'down' => 'dn', 'dn' => 'dn', 'warn' => 'wn'][$k['trend']] ?? '', 'spark' => array_map(fn($b) => (float) preg_replace('/[^\d.]/', '', $b['h']), $k['spark'] ?: [])], false, 's6 p6'); ?>
</div></div>
</section>
<?php if ($quick && !$manager): ?><section class="til <?= count($quick) >= 6 ? 'qk' : '' ?>" style="grid-template-columns:repeat(<?= min(8, max(3, count($quick))) ?>,minmax(0,1fr))"><?php foreach ($quick as $a): ?><a href="<?= h($a[2]) ?>"><span class="gi"><i class="ic i-<?= h($a[0]) ?>" aria-hidden="true"></i></span><?= h($a[1]) ?></a><?php endforeach; ?></section><?php endif; ?>
<?= $charts ? sl_phoneChartDeck(array_filter($charts, fn($c) => !empty($c['big']))) : '' ?>
<section class="g">
<?php if ($flights): ?><article class="pn <?= $w ?> clip"><div class="ph in"><h2>Flights<?= in_array('sea', array_column($flights, 'mode'), true) ? ' and vessels' : '' ?></h2><a class="lk" href="<?= h(sl_route('FreightSchedule')) ?>">All</a></div><div style="padding:4px 20px 20px;display:flex;flex-direction:column;gap:20px"><?php foreach ($flights as $f): [$fp, $fw, $fc] = $fl($f); ?><a href="<?= h(sl_route('FreightSchedule', ['id' => (int) $f->id])) ?>"><div class="rowx"><b style="font-weight:600"><?= h($f->voyage_no) ?></b><small style="color:var(--muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= h($f->origin . ' to ' . $f->destination) ?></small><span class="sl-pill <?= $fc ?> push"><?= h($fw) ?></span></div><div class="bar" style="margin-top:12px"><i<?= $fc === 'overdue' ? ' class="r1"' : '' ?> style="width:<?= $fp ?>%"></i></div></a><?php endforeach; ?></div></article><?php endif; ?>
<?php if ($work): ?><article class="pn <?= $w ?> clip"><div class="ph in"><h2>Waiting for you</h2><a class="lk" href="<?= h($deskHref) ?>">My queue</a></div><div style="padding:0 8px 10px"><?php foreach (array_slice($work, 0, 5) as [$di, $dt, $ds, $dp, $dbad, $dh]): ?><a class="lr" href="<?= h($dh) ?>"><span class="gi<?= $dbad ? ' red' : '' ?>"><i class="ic i-<?= h($di) ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h($dt) ?></b><?php if ($ds !== ''): ?><small><?= h($ds) ?></small><?php endif; ?></span><?php if ($dp !== ''): ?><span class="sl-pill <?= $dbad ? 'overdue' : 'pending' ?>"><?= h($dp) ?></span><?php endif; ?></a><?php endforeach; ?></div></article><?php endif; ?>
<?php if ($queues && !$ownDesk && !$charts): ?><article class="pn <?= $w ?> clip"><div class="ph in"><h2>Queues</h2></div><div style="padding:0 8px 10px"><?php foreach ($queues as $q): ?><a class="lr" href="<?= h($q['href']) ?>"><span class="tx"><b><?= h($q['label']) ?></b></span><span class="rt"><b><?= h((string) $q['n']) ?></b></span></a><?php endforeach; ?></div></article><?php endif; ?>
<?php if ($acts): ?><article class="pn <?= $w ?> clip"><div class="ph in"><h2><?= $can('view_activity_logs') ? 'Live activity' : 'Your activity' ?></h2><?php if ($can('view_activity_logs')): ?><a class="lk" href="<?= h(sl_route('ActivityLogs')) ?>">All</a><?php endif; ?></div><div style="padding:0 8px 10px"><?php foreach ($acts as $a): ?><div class="lr" style="cursor:default"><span class="av" aria-hidden="true"><?= h($a['ini']) ?></span><span class="tx"><b><?= h(ucfirst($a['what'])) ?></b><small><?= h($a['who'] . ($a['sub'] !== '' ? ' · ' . $a['sub'] : '')) ?></small></span><span class="rt"><?= h(str_replace(' ago', '', $a['at'])) ?></span></div><?php endforeach; ?></div></article><?php endif; ?>
</section>
<?= $charts ? sl_phoneChartDeck(array_filter($charts, fn($c) => empty($c['big']))) : '' ?>
</main>
