<?php
/**
 * T-Schedule: a week of flights and sailings, a row for each lane and a bar from the day it leaves to the day it lands, with the
 * chosen one beside it. GET w (weeks from now), mode (air|sea), late=1, id. $d = sl_freightScheduleData(), which also gives the
 * chosen departure; changes go to ajax/sl/freight_schedule_ajax.php (op create, update, book, status) as on the web page.
 */
require_once __DIR__ . '/_freight.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/tablet/freight.js';
echo sl_ftCss();
if (empty($d['ready'])): ?>
<?= sl_tabletTop('Schedule') ?>
<main class="tc"><section class="pn"><div class="none"><i class="ic i-calendar" aria-hidden="true"></i><b>The schedule is not set up</b><span>Ask an administrator to switch it on.</span></div></section></main>
<?php return; endif;
$can = !empty($d['canManage']);
$sea = sl_moduleEnabled('sea');
$w = max(-26, min(26, (int) ($_GET['w'] ?? 0)));
$mode = $sea ? $d['mode'] : 'air';
$late = !empty($_GET['late']);
$mon = strtotime("monday this week +$w week");
$day = fn($x) => (int) round((strtotime(date('Y-m-d', $x)) - $mon) / 86400);
$isLate = fn($s) => $s->status === 'delayed' || (!$s->arrived_at && $s->status === 'in_transit' && $s->arrives_at && strtotime($s->arrives_at) < time());
$rows = sl_rows("SELECT s.*, p.name AS partner FROM cdb_freight_schedules s LEFT JOIN cdb_freight_partners p ON p.id = s.partner_id WHERE s.status <> 'cancelled' AND s.departs_at < :b AND COALESCE(s.arrived_at, s.arrives_at, s.departs_at) >= :a" . ($mode !== 'all' ? ' AND s.mode = :m' : '') . ' ORDER BY s.mode = \'sea\', s.origin, s.departs_at', [':a' => date('Y-m-d 00:00:00', $mon), ':b' => date('Y-m-d 00:00:00', strtotime('+7 day', $mon))] + ($mode !== 'all' ? [':m' => $mode] : []));
$nLate = count(array_filter($rows, $isLate));
if ($late) $rows = array_values(array_filter($rows, $isLate));
$nAir = count(array_filter($rows, fn($s) => $s->mode !== 'sea')); $nSea = count($rows) - $nAir;
$lanes = [];
foreach ($rows as $s) $lanes[$s->mode . '|' . $s->origin . '|' . $s->destination][] = $s;
$sel = (int) ($_GET['id'] ?? 0);
if (!$sel && $rows) { // what is moving now, else the first of the week
    $sel = (int) $rows[0]->id;
    foreach ($rows as $s) if ($s->status === 'in_transit') { $sel = (int) $s->id; break; }
}
if (!$sel) foreach ($d['rows'] as $r) if ($sea || $r['mode'] !== 'sea') { $sel = (int) $r['id']; break; } // nothing this week: the first of all departures
if ($sel && (int) ($d['d']['id'] ?? 0) !== $sel) { $_GET['id'] = $sel; $d = sl_freightScheduleData($user, $core); }
$cur = $d['d'] ?? null;
$c = $cur ? sl_row('SELECT s.*, p.name AS partner FROM cdb_freight_schedules s LEFT JOIN cdb_freight_partners p ON p.id = s.partner_id WHERE s.id = :id', [':id' => (int) $cur['id']]) : null;
$look = function ($s) use ($isLate) { // colour of a bar and its line
    $end = $s->arrived_at ?: $s->arrives_at;
    if ($s->status === 'arrived') return ['gone', 'Landed ' . date('H:i', strtotime((string) ($end ?: $s->departs_at)))];
    $l = $end ? ($s->mode === 'sea' ? 'In ' . $s->destination . ' ' . date('j M', strtotime($end)) : (date('Y-m-d', strtotime($end)) === date('Y-m-d', strtotime($s->departs_at)) ? 'To ' : 'Lands ') . date('H:i', strtotime($end))) : 'No landing time';
    return [$isLate($s) ? 'late' : (in_array($s->status, ['in_transit', 'boarding'], true) ? 'okay' : 'book'), $l];
};
$end = date('F', $mon) === date('F', strtotime('+6 day', $mon)) ? date('j', $mon) : date('j F', $mon);
$sum = implode(', ', array_filter([$nAir ? $nAir . ' flight' . ($nAir === 1 ? '' : 's') : '', $nSea ? $nSea . ' sailing' . ($nSea === 1 ? '' : 's') : ''])) ?: ($late ? 'nothing late' : 'nothing planned');
$seg = fn($n, $l) => '<a data-tb-swap class="' . ($w === $n ? 'on' : '') . '" href="' . h(sl_url(['w' => $n ?: null, 'id' => null])) . '"' . ($w === $n ? ' aria-current="true"' : '') . '>' . $l . '</a>';
$fills = array_column(sl_rows('SELECT id, capacity_booked, capacity_total, capacity_unit FROM cdb_freight_schedules'), null, 'id');
$fill = function ($r) use ($fills) { $s = $fills[$r['id']] ?? null; return !$s ? $r['fill'] : ((float) $s->capacity_total > 0 ? (int) round($s->capacity_booked / $s->capacity_total * 100) . '% full' : ((float) $s->capacity_booked > 0 ? sl_ftSpace($s->capacity_booked, $s->capacity_unit) : 'No limit set')); };
$chip = fn($on, $l, $p, $i = '') => '<a data-tb-swap class="' . ($on ? 'on' : '') . '"' . ($on ? ' aria-current="true"' : '') . ' href="' . h(sl_url($p + ['id' => null])) . '">' . ($i !== '' ? '<i class="ic ic-sm i-' . $i . '" aria-hidden="true"></i>' : '') . $l . '</a>';
if ($can) sl_phoneSheet('flight', 'Add a flight', sl_ftFlightForm([], $d['partners']));
?>
<?= sl_tabletTop('Schedule', $end . ' to ' . date('j F', strtotime('+6 day', $mon)) . ' · ' . $sum, ($can ? '<button type="button" class="tbtn pri" data-sheet="flight" aria-haspopup="dialog"><i class="ic i-plus" aria-hidden="true"></i>Add a flight</button>' : '')) ?>
<main class="tc fit">
<div class="rowx wrapx" data-tb-part="bar"><div class="chips"><?= $chip($mode === ($sea ? 'all' : 'air') && !$late, 'All', ['mode' => null, 'late' => null]) ?><?php if ($sea): ?><?= $chip($mode === 'air' && !$late, 'Air', ['mode' => 'air', 'late' => null], 'plane') . $chip($mode === 'sea' && !$late, 'Sea', ['mode' => 'sea', 'late' => null], 'ship') ?><?php endif; ?><?= $chip($late, 'Late' . ($nLate ? ' <em>' . $nLate . '</em>' : ''), ['mode' => null, 'late' => 1]) ?></div>
<div class="ft-wk push"><?= sl_tabletIcon('left', 'The week before', sl_url(['w' => $w - 1 ?: null, 'id' => null]), 'data-tb-swap') ?><div class="ft-seg"><?= $seg(0, 'This week') . $seg(1, 'Next week') ?></div><?= sl_tabletIcon('right', 'The week after', sl_url(['w' => $w + 1 ?: null, 'id' => null]), 'data-tb-swap') ?></div></div>
<div class="fsch">
<section class="pn clip ft-cal" data-tb-part="cal" aria-label="Week of <?= h(date('j F', $mon)) ?>">
<div class="ft-cr ft-ch"><span class="ft-ln"></span><?php for ($i = 0; $i < 7; $i++): $t = strtotime("+$i day", $mon); ?><span class="ft-dy<?= date('Y-m-d', $t) === date('Y-m-d') ? ' now' : '' ?>"><small><?= date('D', $t) ?></small><b><?= date('j', $t) ?></b></span><?php endfor; ?></div>
<?php foreach ($lanes as $key => $xs): [$lm, $o, $de] = explode('|', $key); ?><div class="ft-cr"><span class="ft-ln"><b><?= h($o) ?></b><small>to <?= h($de) ?></small></span><?php for ($i = 0; $i < 7; $i++): ?><i class="ft-cell<?= date('Y-m-d', strtotime("+$i day", $mon)) === date('Y-m-d') ? ' now' : '' ?>" style="grid-column:<?= $i + 2 ?>"></i><?php endfor; ?>
<div class="ft-bars"><?php foreach ($xs as $s): [$k, $l] = $look($s); $a = max(0, $day(strtotime($s->departs_at))); $z = $s->arrived_at ?: $s->arrives_at; $b = max($a, min(6, $z ? $day(strtotime($z)) : $a)); ?><a class="ft-bar <?= $k . ((int) $s->id === $sel ? ' on' : '') ?>" data-tb-swap<?= (int) $s->id === $sel ? ' aria-current="true"' : '' ?> style="grid-column:<?= $a + 1 ?>/<?= $b + 2 ?>" href="<?= h(sl_url(['id' => (int) $s->id])) ?>"><b><?= h($s->voyage_no) ?></b><small><?= h($l) ?></small><small><?= $k === 'late' ? 'Late' : h((float) $s->capacity_booked > 0 ? sl_ftSpace($s->capacity_booked, $s->capacity_unit) : 'Nothing booked') ?></small></a><?php endforeach; ?></div></div><?php endforeach; ?>
<?php if (!$lanes): ?><div class="none"><i class="ic i-calendar" aria-hidden="true"></i><b><?= $late ? 'Nothing is late' : 'Nothing planned this week' ?></b></div><?php endif; ?>
</section>
<section class="pn scr ft-one" data-tb-part="detail" aria-label="Chosen flight"><?php if ($c): [$pct, $word, $cls] = sl_ftTrip($c);
$bill = sl_tableExists('cdb_waybills') ? sl_row("SELECT w.id, w.waybill_no, (SELECT COUNT(*) FROM cdb_waybill_items i WHERE i.waybill_id = w.id) AS n FROM cdb_waybills w WHERE w.schedule_id = :s AND w.kind = 'master' ORDER BY w.id LIMIT 1", [':s' => (int) $c->id]) : null;
$full = (float) $c->capacity_total > 0 ? (int) round($c->capacity_booked / $c->capacity_total * 100) : null;
$st = $c->status; $ship = $c->mode === 'sea'; $gone = in_array($st, ['in_transit', 'arrived'], true) || ($st === 'delayed' && strtotime((string) $c->departs_at) < time());
$steps = [['Space booked', 'check', (float) $c->capacity_booked > 0, ''], ['Loading', 'layers', $gone || $st === 'boarding', $c->cutoff_at ? 'Cut-off ' . sl_ftWhen($c->cutoff_at) : ''], [$ship ? 'On water' : 'In the air', $ship ? 'ship' : 'plane', $gone, sl_ftWhen($c->departs_at)], ['Lands in ' . $c->destination, 'pin', $st === 'arrived', sl_ftWhen($c->arrived_at ?: $c->arrives_at)]];
$nowAt = -1; if ($st !== 'cancelled' && $st !== 'arrived') foreach ($steps as $i => $x) if ($x[2]) $nowAt = $i; ?>
<div class="ph in" style="padding-top:18px"><h2 style="font-size:21px"><?= h($c->voyage_no) ?></h2><span class="sl-pill <?= $cls ?>"><?= h($word) ?></span></div>
<div class="ft-in"><?php if (($c->partner ?: $c->carrier_name) != ''): ?><small class="ft-mu"><?= h($c->partner ?: $c->carrier_name) ?></small><?php endif; ?>
<div class="ft-ends"><div><small><?= h($c->origin) ?></small><b><?= h(date('H:i', strtotime((string) $c->departs_at))) ?></b><small><?= h(date('D j M', strtotime((string) $c->departs_at))) ?></small></div><i class="ic i-<?= $ship ? 'ship' : 'plane' ?>" aria-hidden="true"></i><div><small><?= h($c->destination) ?></small><b><?= ($z = $c->arrived_at ?: $c->arrives_at) ? h(date('H:i', strtotime($z))) : 'Not set' ?></b><small><?= $z ? h(date('D j M', strtotime($z))) : '' ?></small></div></div>
<div class="kv"><div><small>Waybill</small><b><?php if ($bill): ?><a class="mono ft-u" href="<?= h(sl_route('Waybills', ['id' => (int) $bill->id])) ?>"><?= h($bill->waybill_no) ?></a><?php else: ?>None yet<?php endif; ?></b></div><div><small>Load</small><b><?php if (trim((string) $c->consolidation_ids) !== '' && sl_phoneMayOpen($cur['consHref'])): ?><a class="mono ft-u" href="<?= h($cur['consHref']) ?>"><?= h($c->consolidation_ids) ?></a><?php else: ?><?= h(trim((string) $c->consolidation_ids) ?: 'None yet') ?><?php endif; ?></b></div><div><small>Booked</small><b><?= h(sl_ftSpace($c->capacity_booked, $c->capacity_unit)) ?></b></div><div><small>Our estimate</small><b><?= h(str_replace(' (actual)', '', $cur['eta']) === '—' ? 'Not known' : str_replace(' (actual)', '', $cur['eta'])) ?></b></div></div>
<?php if ($full !== null): ?><div><div class="rowx"><small class="ft-mu">Space filled</small><b class="push" style="font-weight:600"><?= $full ?>%</b></div><div class="bar" style="margin-top:8px"><i<?= $full > 100 ? ' class="r1"' : '' ?> style="width:<?= min(100, $full) ?>%"></i></div></div><?php endif; ?>
<div class="stp"><?php foreach ($steps as $i => $x): ?><div class="<?= $i === $nowAt ? 'now' : ($x[2] ? 'ok' : '') ?>"><i><i class="ic ic-sm i-<?= $x[2] && $i !== $nowAt ? 'check' : $x[1] ?>" aria-hidden="true"></i></i><b><?= h($x[0]) ?></b><small><?= h($x[3]) ?></small></div><?php endforeach; ?></div>
<?php if ($cur['bars']): ?><small class="ft-mu"><?= h(ucfirst($cur['hist'])) ?></small><?php endif; ?>
<?php if (trim((string) $c->notes) !== ''): ?><div class="note info"><i class="ic i-file" aria-hidden="true"></i><span style="white-space:pre-line"><?= h($c->notes) ?></span></div><?php endif; ?>
<div class="col ft-end" style="gap:10px"><?php if ($can): ?><button type="button" class="tbtn pri wide" data-sheet="move" aria-haspopup="dialog"><i class="ic i-refresh" aria-hidden="true"></i>Update this <?= $ship ? 'sailing' : 'flight' ?></button><?php endif; ?><div class="rowx" style="gap:10px"><?php if ($can): ?><button type="button" class="tbtn wide" data-sheet="times" aria-haspopup="dialog"><i class="ic i-edit" aria-hidden="true"></i>Change</button><?php endif; ?><a class="tbtn wide" href="<?= h($bill ? sl_route('Waybills', ['id' => (int) $bill->id]) : sl_route('Waybills')) ?>"><i class="ic i-file" aria-hidden="true"></i><?= $bill ? 'Waybill' : 'Waybills' ?></a></div></div></div>
<?php if ($can) {
    $s = '<div class="v2-shb">';
    foreach (['boarding' => ['Loading', 'layers'], 'in_transit' => ['Has left', $ship ? 'ship' : 'plane'], 'arrived' => ['Has landed', 'check'], 'delayed' => ['Is late', 'clock'], 'scheduled' => ['Back to booked', 'calendar'], 'cancelled' => ['Cancelled', 'x']] as $k => [$l, $i]) if ($k !== $st) $s .= '<button type="button" class="tbtn wide' . ($k === 'cancelled' ? ' bad' : '') . '" data-sl-action="ajax/sl/freight_schedule_ajax.php" data-sl-reload data-p-op="status" data-p-id="' . (int) $c->id . '" data-p-status="' . $k . '"' . ($k === 'cancelled' ? ' data-sl-confirm="Cancel ' . h($c->voyage_no) . '?"' : '') . '><i class="ic i-' . $i . '" aria-hidden="true"></i>' . $l . '</button>';
    sl_phoneSheet('move', $c->voyage_no, $s . '</div><form class="v2-shb ft-form" data-sl-form data-sl-reload' . ($c->capacity_unit === 'kg' ? sl_ftInKg('qty') : '') . ' action="ajax/sl/freight_schedule_ajax.php" method="post" style="margin-top:10px"><input type="hidden" name="op" value="book"><input type="hidden" name="id" value="' . (int) $c->id . '"><div class="ft-two">' . sl_ftField('Book more space, ' . ($c->capacity_unit === 'kg' ? sl_ftUnit() : ($c->capacity_unit === 'pkgs' ? 'parcels' : sl_frUnit((string) $c->capacity_unit))), 'qty', '', 'required min="0.01" step="0.01" inputmode="decimal"', 'number') . sl_ftField('For load', 'consolidation', '', 'autocomplete="off" placeholder="Optional"') . '</div><button type="submit" class="tbtn pri wide">Book space</button></form>');
    sl_phoneSheet('times', 'Change ' . $c->voyage_no, sl_ftFlightForm($d['edit'], $d['partners']));
} ?>
<?php else: ?><div class="none" style="flex:1"><i class="ic i-plane" aria-hidden="true"></i><b>No flight chosen</b></div><?php endif; ?></section>
<section class="pn tl ft-two-l" data-tb-part="all" aria-label="All departures"><div class="ph in"><h2><?= $mode === 'sea' ? 'Sailings' : ($mode === 'air' ? 'Flights' : 'Flights and sailings') ?></h2><small class="ft-mu"><?= count($all = array_filter($d['rows'], fn($r) => $sea || $r['mode'] !== 'sea')) ?></small></div><div class="rows" data-tb-scroll="all">
<?php foreach ($all as $r): ?><a class="lr<?= $r['id'] === $sel ? ' on' : '' ?>" data-tb-swap href="<?= h(sl_url(['id' => $r['id']])) ?>"><span class="gi<?= $r['mode'] === 'sea' ? ' blue' : '' ?>"><i class="ic <?= h($r['icon']) ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h($r['n'] . ' · ' . $r['route']) ?></b><small><?= h('Leaves ' . $r['dep'] . ($r['cut'] !== '—' ? ' · cut-off ' . $r['cut'] : '')) ?></small></span><span class="rt"><span class="sl-pill <?= h($r['pc']) ?>"><?= h($r['st']) ?></span><?= h($fill($r)) ?></span></a><?php endforeach; ?>
<?php if (!$all): ?><?= sl_tabNone('calendar', 'Nothing planned yet', $can ? 'Add a flight' : '', '', 'data-sheet="flight" aria-haspopup="dialog"') ?><?php endif; ?></div></section>
</div></main>
