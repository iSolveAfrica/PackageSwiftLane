<?php
/** T-RShifts: the week with the hours the rider booked, the chosen one, and booking another. $d = sl_riderShiftsData(). GET day, shift. */
require __DIR__ . '/_rapp.php';
$slPhone['tab'] = 'Jobs';
if (empty($d['isRider'])) { rx_notRider('Shifts'); return; }
if (!$d['ready']) { echo sl_tabletTop('Shifts', '', '', sl_route('RiderQueue')); echo '<main class="tc"><section class="pn"><div class="none">' . rx_ic('calendar') . '<b>Shifts are not set up yet</b><span>Ask the office.</span></div></section></main>'; return; }
$today = date('Y-m-d'); $now = time();
$mon = date('Y-m-d', strtotime('monday this week', strtotime($d['sel'])));
$add = fn($k, $n) => date('Y-m-d', strtotime("$k +$n day"));
$sun = $add($mon, 6);
$last = $add($today, 13);
$week = sl_rmShifts((int) $d['id'], $mon, $sun);
$pick = null;
foreach ($week as $s) if ((int) $s->id === (int) ($_GET['shift'] ?? 0)) $pick = $s;
if (!$pick) foreach ($week as $s) if (($s->day === $d['sel'] || !isset($_GET['day'])) && strtotime($s->day . ' ' . $s->end_time) > $now) { $pick = $s; break; }
$min = fn($t) => (int) substr($t, 0, 2) * 60 + (int) substr($t, 3, 2);
$from = 6; $to = 22;
foreach ($week as $s) { $from = min($from, (int) floor($min($s->start_time) / 60)); $to = max($to, (int) ceil($min($s->end_time) / 60)); }
$y = fn($m) => round(($m - $from * 60) / (($to - $from) * 60) * 100, 3);
$len = fn($s) => rtrim(rtrim(number_format(($min($s->end_time) - $min($s->start_time)) / 60, 1), '0'), '.') . ' h';
$rows = array_column($d['rows'], null, 'id');
$url = fn($k, $id = 0) => sl_route('RiderShifts', ['day' => max($k, $today)] + ($id ? ['shift' => $id] : []));
$nx = $d['rows'][0] ?? null;
$hrs = function (string $t, bool $end = false): string { $o = '<option value="">Choose</option>'; for ($m = 300; $m <= 1425; $m += 30) $o .= '<option' . (sprintf('%02d:%02d', intdiv($m, 60), $m % 60) === $t ? ' selected' : '') . '>' . sprintf('%02d:%02d', intdiv($m, 60), $m % 60) . '</option>'; return $o; };
echo sl_tabletTop('Shifts', sl_date($mon, 'j') . (substr($mon, 5, 2) !== substr($sun, 5, 2) ? ' ' . sl_date($mon, 'F') : '') . ' to ' . sl_date($sun, 'j F'), ($mon > date('Y-m-d', strtotime('monday this week')) ? sl_tabletIcon('left', 'The week before', $url($add($mon, -7))) : '') . ($add($mon, 7) <= $last ? sl_tabletIcon('right', 'The week after', $url($add($mon, 7))) : ''), sl_route('RiderQueue')); ?>
<main class="tc fit"><div class="strip"><?php foreach ([['Booked this week', $d['weekHours']], ['Next 14 days', $d['allHours']], ['Booked times', (string) $d['allN']], ['Next', $nx ? ($nx['running'] ? 'Now' : ($nx['when'] === 'Today' ? substr($nx['time'], 0, 5) : $nx['dow'] . ' ' . substr($nx['time'], 0, 5))) : 'None']] as [$l, $v]): ?><div><small><?= $l ?></small><b><?= h($v) ?></b></div><?php endforeach; ?></div>
<div class="rx-sf">
<section class="pn clip rx-cl" aria-label="Week" data-tb-part="week"><div class="hd"><i></i><?php for ($i = 0; $i < 7; $i++): $k = $add($mon, $i); $free = $k >= $today && $k <= $last; $in = '<small>' . sl_date($k, 'D') . '</small><b>' . sl_date($k, 'j') . '</b>'; $c = trim(($k === $today ? 'now ' : '') . ($k === $d['sel'] ? 'sel' : '')); ?><?php if ($free): ?><a class="<?= $c ?>" href="<?= h($url($k)) ?>" data-tb-swap aria-label="<?= h(sl_date($k, 'l j F')) ?>"><?= $in ?></a><?php else: ?><span class="off"><?= $in ?></span><?php endif; ?><?php endfor; ?></div>
<div class="bd"><div class="hrs"><?php for ($t = $from + 2; $t < $to; $t += 2): ?><span style="top:<?= $y($t * 60) ?>%"><?= sprintf('%02d:00', $t) ?></span><?php endfor; ?></div><?php for ($i = 0; $i < 7; $i++): $k = $add($mon, $i); ?><div class="dy<?= $k === $d['sel'] ? ' sel' : '' ?>"><?php if ($k >= $today && $k <= $last): ?><a class="fr" href="<?= h($url($k)) ?>" data-tb-swap tabindex="-1" aria-label="<?= h(sl_date($k, 'l j F')) ?>"></a><?php endif; ?><?php foreach ($week as $s): if ($s->day !== $k) continue; $end = strtotime($s->day . ' ' . $s->end_time) <= $now; $a = $min($s->start_time); $b = $min($s->end_time); ?><a class="bl<?= $end ? ' old' : '' ?><?= $pick && $pick->id === $s->id ? ' on' : '' ?>" style="top:<?= $y($a) ?>%;height:<?= round(($b - $a) / (($to - $from) * 60) * 100, 3) ?>%" href="<?= h(sl_route('RiderShifts', ['day' => max($k, $today), 'shift' => (int) $s->id])) ?>" data-tb-swap aria-label="<?= h(sl_date($k, 'l j F') . ', ' . substr($s->start_time, 0, 5) . ' to ' . substr($s->end_time, 0, 5)) ?>"><b><?= h(substr($s->start_time, 0, 5)) ?></b><span><?= h($s->hub !== '' ? $s->hub : 'Any area') ?></span><span><?= $end ? 'Done' : h($len($s)) ?></span></a><?php endforeach; if ($k === $today && ($m = (int) date('G') * 60 + (int) date('i')) > $from * 60 && $m < $to * 60): ?><i class="at" style="top:<?= $y($m) ?>%" aria-hidden="true"></i><?php endif; ?></div><?php endfor; ?></div></section>
<div class="rx-ss" data-tb-part="side">
<?php if ($pick): $r = $rows[(int) $pick->id] ?? null; ?><section class="pn pad rx-pk1" aria-label="Chosen shift"><div class="rowx"><span class="tx wr"><small><?= h(sl_date($pick->day, 'l j F')) ?></small><h2><?= h(substr($pick->start_time, 0, 5) . ' to ' . substr($pick->end_time, 0, 5)) ?></h2></span><span class="sl-pill <?= !$r ? 'plain' : ($r['running'] ? 'onway' : 'delivered') ?>"><?= !$r ? 'Done' : ($r['running'] ? 'On shift' : 'Booked') ?></span></div>
<div class="kv"><div><small>Area</small><b><?= h($pick->hub !== '' ? $pick->hub : 'Any area') ?></b></div><div><small>Length</small><b><?= h($len($pick)) ?></b></div></div>
<?php if ($r): ?><div class="rowx"><?php if ($r['nav'] !== ''): ?><a class="tbtn rx-big" style="flex:1" href="<?= h($r['nav']) ?>" target="_blank" rel="noopener"><?= rx_ic('route') ?>Directions</a><?php endif; ?><button type="button" class="tbtn bad rx-big" style="flex:1" data-sl-action="ajax/sl/rider_app_ajax.php" data-p-op="shift_cancel" data-p-id="<?= (int) $r['id'] ?>" data-sl-confirm="Cancel <?= h($r['dow'] . ' ' . $r['dom'] . ', ' . $r['time']) ?>?" data-sl-reload>Cancel</button></div><?php endif; ?></section><?php endif; ?>
<section class="pn pad rx-bk" aria-label="Book a shift"><form class="rx-rs" data-sl-form data-sl-reload action="ajax/sl/rider_app_ajax.php" method="post"><input type="hidden" name="op" value="shift_book"><input type="hidden" name="day" value="<?= h($d['sel']) ?>"><div class="ph"><h2>Book <?= h(sl_date($d['sel'], 'l j F')) ?></h2></div>
<div class="rowx"><label class="fld">Start<select name="start_time" required><?= $hrs('') ?></select></label><label class="fld">End<select name="end_time" required><?= $hrs('') ?></select></label></div>
<label class="fld">Area<select name="hub"><option value="">Any area</option><?php foreach ($d['hubs'] as $x): ?><option><?= h($x) ?></option><?php endforeach; ?></select></label>
<button type="submit" class="tbtn red wide rx-big"><?= rx_ic('plus') ?>Book this shift</button><small class="rx-say">Pay stays per finished trip.</small></form></section>
</div></div></main>
