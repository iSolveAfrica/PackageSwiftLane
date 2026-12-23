<?php
/**
 * T-Freight: the freight hub on a tablet. $d = views/sl/data/freight.php sl_freightHubData(); partners come from
 * sl_freightPartnersData() (GET type, id), the figures from the same tables.
 */
require_once __DIR__ . '/_freight.php';
require_once CDP_ROOT . '/views/sl/phone/_charts.php';
require_once CDP_ROOT . '/views/sl/data/phone_charts.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Menu';
array_push($slPhone['scripts'], 'dataJs/sl/phone/charts.js', 'dataJs/sl/tablet/freight.js');
echo sl_ftCss() . sl_phoneChartCss();
if (empty($d['ready'])): ?>
<?= sl_tabletTop('Freight') ?>
<main class="tc"><section class="pn"><div class="none"><i class="ic i-plane" aria-hidden="true"></i><b>Freight is not set up</b><span>Ask an administrator to run the freight migration.</span></div></section></main>
<?php return; endif;
$sea = sl_moduleEnabled('sea');
$onlyAir = $sea ? '' : " AND s.mode = 'air'";
$can = $user->cdp_hasPermission('manage_freight');
$mon = date('Y-m-d', strtotime('monday this week'));
$week = sl_rows("SELECT s.* FROM cdb_freight_schedules s WHERE s.status <> 'cancelled' AND s.departs_at >= :a AND s.departs_at < :b + INTERVAL 7 DAY$onlyAir", [':a' => $mon, ':b' => $mon]);
$from = array_values(array_unique(array_map(fn($s) => $s->origin, $week)));
$to = array_values(array_unique(array_map(fn($s) => $s->destination, $week)));
$list = fn(array $x) => count($x) > 1 ? implode(', ', array_slice($x, 0, -1)) . ' and ' . end($x) : ($x[0] ?? '');
$up = sl_rows("SELECT s.*, (SELECT w.waybill_no FROM cdb_waybills w WHERE w.schedule_id = s.id AND w.kind = 'master' ORDER BY w.id LIMIT 1) AS awb FROM cdb_freight_schedules s WHERE s.status = 'in_transit' AND s.arrived_at IS NULL$onlyAir ORDER BY s.mode = 'sea', s.arrives_at IS NULL, s.arrives_at LIMIT 2");
$air = count(array_filter($up, fn($s) => $s->mode === 'air'));
$arr = sl_rows("SELECT s.* FROM cdb_freight_schedules s WHERE s.arrived_at IS NULL AND s.status NOT IN ('arrived','cancelled')$onlyAir ORDER BY s.arrives_at IS NULL, s.arrives_at LIMIT 5");
$today = (int) sl_scalar("SELECT COUNT(*) FROM cdb_freight_schedules s WHERE s.arrived_at IS NULL AND s.status NOT IN ('arrived','cancelled') AND DATE(s.arrives_at) = CURDATE()$onlyAir");
$kg = fn(string $a, string $b) => (float) sl_scalar("SELECT COALESCE(SUM(capacity_booked),0) FROM cdb_freight_schedules WHERE mode = 'air' AND capacity_unit = 'kg' AND status <> 'cancelled' AND departs_at >= :a AND departs_at < :b", [':a' => $a, ':b' => $b]);
$w1 = $kg($mon, date('Y-m-d', strtotime("$mon +7 day"))); $w0 = $kg(date('Y-m-d', strtotime("$mon -7 day")), $mon);
$chg = $w0 > 0 ? (int) round(($w1 - $w0) / $w0 * 100) : null;
$weeks = function (string $sql) { // twelve weeks, the last one now
    $o = [];
    for ($i = 11; $i >= 0; $i--) $o[date('oW', strtotime("monday this week -$i week"))] = 0.0;
    foreach (sl_rows($sql) as $r) if (isset($o[$r->w])) $o[$r->w] = (float) $r->n;
    return array_values($o);
};
$k = array_column($d['kpis'], null, 'l');
$ex = $k['Open exceptions']; $cl = $k['Open claims'];
$tiles = [
    ['plane', 'Flights', count(array_filter($week, fn($s) => $s->mode === 'air')), 'note' => $today ? $today . ' landing today' : 'This week', 'href' => sl_route('FreightSchedule'), 'spark' => $weeks("SELECT DATE_FORMAT(departs_at,'%x%v') w, COUNT(*) n FROM cdb_freight_schedules WHERE mode = 'air' AND status <> 'cancelled' GROUP BY w")],
    ['gauge', 'Air weight', sl_ftSpace($w1, 'kg'), 'note' => $chg === null || $chg === 0 ? 'Booked this week' : abs($chg) . '% ' . ($chg > 0 ? 'up' : 'down') . ' on last week', 'tone' => $chg ? ($chg > 0 ? 'up' : 'dn') : '', 'spark' => $weeks("SELECT DATE_FORMAT(departs_at,'%x%v') w, SUM(capacity_booked) n FROM cdb_freight_schedules WHERE mode = 'air' AND capacity_unit = 'kg' AND status <> 'cancelled' GROUP BY w")],
    ['alert', 'Open problems', $ex['v'], 'note' => (int) $ex['s'] ? (int) $ex['s'] . ' urgent' : 'None urgent', 'tone' => (int) $ex['s'] ? 'dn' : '', 'href' => sl_route('CargoExceptions'), 'spark' => $weeks("SELECT DATE_FORMAT(created_at,'%x%v') w, COUNT(*) n FROM cdb_cargo_exceptions GROUP BY w")],
    ['shield', 'Open claims', $cl['v'], 'note' => (int) $cl['v'] ? str_replace(' claimed', ' asked for', $cl['s']) : 'Nothing waiting', 'href' => sl_route('InsuranceClaims'), 'spark' => sl_tableExists('cdb_insurance_claims') ? $weeks("SELECT DATE_FORMAT(created_at,'%x%v') w, COUNT(*) n FROM cdb_insurance_claims GROUP BY w") : []],
];
/* a year of days: weight that left by air, one colour for each carrier */
$days = sl_phoneDayGridDays();
$by = []; $x1 = sl_ftUnit() === 'lb' ? 2.20462262 : 1;
foreach (sl_rows("SELECT COALESCE(p.name, NULLIF(s.carrier_name,''), 'No carrier') AS c, DATE(s.departs_at) AS d, SUM(s.capacity_booked) AS n FROM cdb_freight_schedules s LEFT JOIN cdb_freight_partners p ON p.id = s.partner_id WHERE s.mode = 'air' AND s.capacity_unit = 'kg' AND s.status IN ('in_transit','arrived') AND s.departs_at >= CURDATE() - INTERVAL $days DAY AND s.departs_at < CURDATE() + INTERVAL 1 DAY GROUP BY c, d") as $r) $by[$r->c][$r->d] = round((float) $r->n * $x1);
uasort($by, fn($a, $b) => array_sum($b) <=> array_sum($a));
if (count($by) > 4) { $rest = array_slice($by, 3, null, true); $by = array_slice($by, 0, 3, true); foreach ($rest as $x) foreach ($x as $day => $n) $by['Others'][$day] = ($by['Others'][$day] ?? 0) + $n; }
$series = [];
foreach ($by as $name => $x) {
    $v = [];
    for ($i = $days - 1; $i >= 0; $i--) $v[] = $x[date('Y-m-d', strtotime("-$i day"))] ?? 0;
    if (array_sum($v) > 0) $series[] = [(string) $name, count($series) + 1, $v];
}
$grid = ['icon' => 'plane', 'title' => 'Weight flown, ' . sl_ftUnit(), 'type' => 'grid', 'series' => $series];
/* partners */
$gid = $_GET['id'] ?? null; $_GET['id'] = $_GET['partner'] ?? null; // the partners list reads ?id
$ps = sl_freightPartnersData($user, $core);
if ($gid === null) unset($_GET['id']); else $_GET['id'] = $gid;
$ptype = (string) ($_GET['type'] ?? 'all');
$types = array_column(sl_rows('SELECT type, COUNT(*) AS n FROM cdb_freight_partners WHERE active = 1 GROUP BY type ORDER BY n DESC'), 'n', 'type');
$p = $ps['p'] ?? null;
$load = sl_phoneMayOpen(sl_route('Consolidations')) ? sl_route('Consolidations') : '';
$map = sl_phoneMayOpen(sl_route('LiveTracking')) ? sl_route('LiveTracking') : '';
$more = sl_phoneMayRows([['icon' => 'users', 'label' => 'Partners', 'href' => sl_route('FreightPartners')], ['icon' => 'layers', 'label' => 'Loads', 'href' => sl_route('Consolidations')], ['icon' => 'route', 'label' => 'Live map', 'href' => sl_route('LiveTracking')], $sea ? ['icon' => 'ship', 'label' => 'Sea packages', 'href' => sl_route('SeaPackages')] : null]);
sl_phoneSheet('more', 'More', implode('', array_map('sl_phoneSheetRow', $more)));
if ($can) sl_phoneSheet('flight', 'Add a flight', sl_ftFlightForm([], sl_frPartnerOptions()));
?>
<?= sl_tabletTop('Freight', 'Week of ' . date('j F', strtotime($mon)) . ($from ? ' · ' . $list($from) . ' to ' . $list($to) : ''), sl_tabletIcon('more', 'More', '', 'data-sheet="more" aria-haspopup="dialog"') . ($can ? sl_tabletIcon('plus', 'Add a flight', '', 'data-sheet="flight" aria-haspopup="dialog"') : '') . '<a class="tbtn pri" href="' . h(sl_route('FreightSchedule')) . '"><i class="ic i-calendar" aria-hidden="true"></i>Open schedule</a>') ?>
<main class="tc">
<section class="g">
<div class="hero s7 ft-air"><?php if ($up): ?><div class="rowx"><small><?= $air === count($up) ? 'In the air now' : 'On the way now' ?></small><small class="push"><?= count($up) ?></small></div>
<?php foreach ($up as $s): [$pct, $word, $cls] = sl_ftTrip($s); ?><a class="ft-trip" href="<?= h(sl_route('FreightSchedule', ['id' => (int) $s->id])) ?>"><span class="ft-line"><b><?= h($s->origin) ?></b><span class="ft-way" role="img" aria-label="<?= $pct ?>% of the way"><i style="width:<?= $pct ?>%"></i><em class="ic i-<?= $s->mode === 'sea' ? 'ship' : 'plane' ?>" style="left:<?= $pct ?>%"></em></span><b><?= h($s->destination) ?></b></span>
<span class="ft-hrs"><small><?= h(sl_ftWhen($s->departs_at)) ?></small><small><?= h(sl_ftWhen($s->arrives_at)) ?></small></span>
<span class="rowx"><span class="ft-id"><?= h(implode(' · ', array_filter([$s->voyage_no, trim((string) $s->consolidation_ids), (float) $s->capacity_booked > 0 ? sl_ftSpace($s->capacity_booked, $s->capacity_unit) : '']))) ?></span><span class="sl-pill <?= $cls ?> push"><?= h($word) ?></span></span></a><?php endforeach; ?>
<?php else: ?><small>In the air now</small><h2>Nothing is on the way</h2><small><?= h($k['Departing this week']['s']) ?></small><?php endif; ?>
<?php if ($map || $load): ?><div class="rowx wrapx" style="margin-top:auto"><?php if ($map): ?><a class="tbtn gold" href="<?= h($map) ?>"><i class="ic i-route" aria-hidden="true"></i>Track on the map</a><?php endif; ?><?php if ($load): ?><a class="tbtn ft-dk" href="<?= h($load) ?>"><i class="ic i-layers" aria-hidden="true"></i>Loads</a><?php endif; ?></div><?php endif; ?></div>
<div class="s5"><div class="g ft-k4" style="height:100%"><?php foreach ($tiles as $t) echo sl_tabletTile($t, false, 's6 p3'); ?></div></div>
</section>
<?php if ($series): ?><section class="pn pad ft-grid"><?= sl_phoneChartHead($grid) . sl_phoneDayGrid($grid) ?></section><?php endif; ?>
<section class="g">
<article class="pn s6 p6 clip"><div class="ph in"><h2>Next arrivals</h2><a class="lk" href="<?= h(sl_route('FreightSchedule')) ?>">Whole week</a></div><div style="padding:0 8px 10px">
<?php foreach ($arr as $s): [, $word, $cls] = sl_ftTrip($s); ?><a class="lr" href="<?= h(sl_route('FreightSchedule', ['id' => (int) $s->id])) ?>"><span class="gi<?= $s->mode === 'sea' ? ' blue' : '' ?>"><i class="ic i-<?= $s->mode === 'sea' ? 'ship' : 'plane' ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h($s->voyage_no . ' from ' . $s->origin) ?></b><small><?= h(sl_ftWhen($s->arrives_at) . ((float) $s->capacity_booked > 0 ? ' · ' . sl_ftSpace($s->capacity_booked, $s->capacity_unit) : '')) ?></small></span><span class="sl-pill <?= $cls ?>"><?= h($word) ?></span></a><?php endforeach; ?>
<?php if (!$arr): ?><div class="none"><i class="ic i-plane" aria-hidden="true"></i><b>Nothing on its way</b></div><?php endif; ?></div></article>
<article class="pn s6 p6 clip"><div class="ph in"><h2>Needs attention</h2><?php if ((int) $ex['v']): ?><a class="lk" href="<?= h(sl_route('CargoExceptions')) ?>">Problems</a><?php endif; ?></div><div style="padding:0 8px 10px">
<?php foreach (array_slice($d['acts'], 0, 5) as $a): $claim = strpos($a['href'], 'insurance') !== false; $wb = strpos($a['href'], 'waybill') !== false; ?><a class="lr" href="<?= h($a['href']) ?>"><span class="gi<?= $a['c'] === 'var(--red)' ? ' red' : '' ?>"><i class="ic i-<?= $claim ? 'shield' : ($wb ? 'file' : (strpos($a['href'], 'schedule') !== false ? 'clock' : 'alert')) ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h($a['t']) ?></b><small><?= h($a['s']) ?></small></span></a><?php endforeach; ?>
<?php if (!$d['acts']): ?><div class="none"><i class="ic i-check" aria-hidden="true"></i><b>Nothing needs you</b></div><?php endif; ?></div></article>
</section>
<?php if ($types): ?><section class="g">
<article class="pn s8 clip" data-tb-part="partners"><div class="ph in"><h2>Partners</h2><div class="chips"><a data-tb-swap class="<?= $ptype === 'all' ? 'on' : '' ?>" href="<?= h(sl_url(['type' => null, 'partner' => null])) ?>">All</a><?php foreach (array_slice(array_keys($types), 0, 4) as $ty): ?><a data-tb-swap class="<?= $ptype === $ty ? 'on' : '' ?>" href="<?= h(sl_url(['type' => $ty, 'partner' => null])) ?>"><?= h(sl_frTypes()[$ty] ?? ucfirst(str_replace('_', ' ', $ty))) ?></a><?php endforeach; ?></div></div>
<table class="tbl"><thead><tr><th>Company</th><th>Does</th><th class="n">On time</th><th class="n">Problems</th><th class="n">Contract ends</th></tr></thead><tbody>
<?php foreach ($ps['rows'] as $r): ?><tr class="<?= $r['cls'] ?>"><td><a class="ft-co" data-tb-swap href="<?= h(sl_url(['partner' => $r['id']])) ?>"<?= $r['cls'] === 'on' ? ' aria-current="true"' : '' ?>><?= h($r['n']) ?></a></td><td class="ft-mu"><?= h($r['lane'] !== '—' ? $r['lane'] : ucfirst(str_replace('_', ' ', $r['type']))) ?></td><td class="n"><?= h($r['ot'] === '—' ? 'No trips yet' : $r['ot']) ?></td><td class="n"><?= h($r['iss']) ?></td><td class="n"><?= h($r['con'] === '—' ? 'Not set' : $r['con']) ?></td></tr><?php endforeach; ?>
</tbody></table></article>
<article class="pn s4 clip" data-tb-part="partner"><?php if ($p): ?><div class="ph in"><h2><?= h($p['n']) ?></h2><span class="sl-pill plain"><?= h(ucfirst(str_replace('_', ' ', $p['type']))) ?></span></div><div style="padding:0 20px 18px;display:flex;flex-direction:column;gap:14px"><div class="kv"><?php foreach (['Contact' => $p['who'], 'Phone and email' => $p['ph'], 'Trips this year' => $p['vol'], 'On time' => $p['ot'], 'Usual delay' => $p['delay'], 'Contract ends' => $p['con']] as $l => $v): ?><div><small><?= $l ?></small><b><?= h($v === '—' ? 'Not known' : $v) ?></b></div><?php endforeach; ?></div><a class="tbtn wide" href="<?= h(sl_route('FreightPartners', ['id' => $p['id']])) ?>" data-tb-pane>Open partner</a></div><?php endif; ?></article>
</section><?php endif; ?>
</main>
