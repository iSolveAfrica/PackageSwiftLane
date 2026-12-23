<?php
/**
 * T-RRoute: the planned route on a map that fills the screen, the next address, the chosen stop and all stops; ?view=load is the
 * loading checklist. Data: $d['rv'] (views/sl/data/rider_route.php). Position, live times, offline copy, scan and the "could not
 * deliver" dialog are dataJs/sl/rider_route.js, as on the phone and the web: keep its data-rr-* hooks.
 */
require __DIR__ . '/_rapp.php';
$rv = $d['rv'];
$inv = $rv['inventory'];
$view = (string) ($_GET['view'] ?? '') === 'load' ? 'load' : 'route';
$slPhone['tab'] = 'Route';
$slPhone['scripts'][] = 'assets/swiftlane/rider-device.js';
$slPhone['scripts'][] = 'dataJs/sl/rider_route.js';
$url = sl_route('RiderMap');
$loadUrl = sl_route('RiderMap', ['view' => 'load']);
$lb = stripos(ro_unit(), 'lb') === 0; // the planner works in kilograms
$num = fn($v) => rtrim(rtrim(number_format((float) $v, 1), '0'), '.');
$w = fn($kg) => $num((float) $kg * ($lb ? 2.20462262 : 1)) . ' ' . ro_unit();
$pl = fn(int $n, string $x) => $n . ' ' . $x . ($n === 1 ? '' : 's');
$hl = ['fragile' => 'Fragile', 'cold' => 'Keep cold', 'high_value' => 'High value', 'oversize' => 'Oversize', 'liquid' => 'Liquid'];
$hand = fn(array $k) => implode(', ', array_map(fn($x) => $hl[$x] ?? str_replace('_', ' ', ucfirst((string) $x)), $k));
$room = '';
foreach ($rv['load'] as $b) {
    $val = $b['k'] === 'kg' && $lb ? preg_replace_callback('/[\d,]+(?:\.\d+)?/', fn($m) => $num((float) str_replace(',', '', $m[0]) * 2.20462262), str_replace(' kg', '', $b['val'])) . ' ' . ro_unit() : $b['val'];
    $room .= '<div class="rx-mt"><div class="rowx"><span>' . h($b['label']) . '</span><b class="push">' . h($val) . '</b></div><div class="bar" role="meter" aria-label="' . h($b['label'] . ' used') . '" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . (int) $b['pct'] . '"><i' . ((int) $b['pct'] >= 100 ? ' class="r1"' : '') . ' style="width:' . (int) $b['pct'] . '%"></i></div></div>';
}
$start = in_array($rv['status'], ['planned', 'loading'], true);
$offline = '<div class="note bad rx-off" data-rr-offline role="status" hidden>' . rx_ic('alert') . '<span data-rr-offline-msg>You are offline.</span><button type="button" class="tbtn push" data-rr-retry>Try again</button></div>';
$car = trim($rv['vehicle']['type'] . ' ' . $rv['vehicle']['plate']);

if ($view === 'load'):
    $total = (int) $inv['total']; $done = (int) $inv['loaded'] + (int) $inv['missing']; $locked = !$rv['can_load'];
    echo sl_tabletTop('Load the parcels', $rv['status_label'] . ', ' . $pl($total, 'parcel'), rx_sos(), $url); ?>
<main class="tc fit"><?= $offline ?><div class="sp2 rx-load" data-rr-load>
<section class="pn pad scr" aria-label="Load"><div><small>On board</small><b class="rx-am"><span data-rr-loaded><?= (int) $inv['loaded'] ?></span> of <?= $total ?></b><span class="dn" data-rr-missing-wrap<?= $inv['missing'] ? '' : ' hidden' ?>><span data-rr-missing><?= (int) $inv['missing'] ?></span> missing</span></div>
<div class="bar" role="progressbar" aria-label="Parcels checked" aria-valuemin="0" aria-valuemax="<?= $total ?>" aria-valuenow="<?= $done ?>"><i data-rr-loadbar style="width:<?= $total ? (int) round($done / $total * 100) : 0 ?>%"></i></div>
<?php if (!$locked): ?><form class="rowx" data-rr-scan autocomplete="off"><label class="srch" style="flex:1"><?= rx_ic('scan') ?><input name="code" aria-label="Tracking number" placeholder="Tracking number" enterkeyhint="go" autocapitalize="characters" spellcheck="false" required></label><button class="tbtn pri" type="submit">Load</button></form>
<button class="tbtn wide" type="button" data-rr-camera hidden><?= rx_ic('scan') ?>Scan with the camera</button><div class="rx-cam" data-rr-cam hidden><video playsinline muted aria-label="Camera"></video><button type="button" class="tbtn wide" data-rr-cam-stop>Stop camera</button></div><p class="rx-say" data-rr-scan-msg role="status" aria-live="polite"></p><?php endif; ?>
<div class="ph"><h2>Room</h2><small><?= h($car) ?></small></div><?= $room ?>
<div class="rr-start rx-end"><?php if ($start): ?><p class="rx-say" data-rr-start-hint><?= $rv['all_loaded'] ? 'Everything is checked. Missing parcels go back to dispatch.' : (int) $inv['pending_load'] . ' still to check' ?></p><button type="button" class="tbtn red wide rx-big" data-rr-op="start"<?= $rv['all_loaded'] ? '' : ' disabled' ?>><?= rx_ic('truck') ?>Start route</button><?php else: ?><a class="tbtn red wide rx-big" href="<?= h($url) ?>"><?= $rv['done'] ? 'Back to the route' : 'Go to the next stop' ?></a><?php endif; ?></div></section>
<section class="pn scr rx-lg" aria-label="Parcels"><?php foreach ($rv['load_groups'] as $g): $s = $g['stop']; ?>
<div class="rx-gr"><div class="ph"><span class="rx-n"><?= (int) $s['seq'] ?></span><h2><?= h($s['name']) ?></h2><small><?= h($pl((int) $s['n'], 'parcel')) ?></small></div><?php foreach ($g['parcels'] as $p):
    $ls = (string) ($p['load_state'] ?? 'pending'); $oc = (string) ($p['outcome'] ?? 'onboard'); $fixed = $locked || $oc !== 'onboard'; $trk = (string) ($p['tracking'] ?? ''); ?>
<div class="rx-pk ls-<?= h($ls) ?>" data-rr-parcel="<?= h(($p['module'] ?? 'air') . ':' . (int) $p['order_id']) ?>" data-module="<?= h($p['module'] ?? 'air') ?>" data-order="<?= (int) $p['order_id'] ?>" data-tracking="<?= h($trk) ?>"><label><input type="checkbox" data-rr-tick <?= $ls === 'loaded' ? 'checked' : '' ?> <?= $fixed || $ls === 'missing' ? 'disabled' : '' ?> aria-label="Loaded <?= h($trk) ?>"><span class="tx"><b class="mono"><?= h($trk) ?></b><small><?= h(implode(' · ', array_filter([(string) ($p['contents'] ?? ''), (float) ($p['kg'] ?? 0) > 0 ? $w($p['kg']) : '', $hand($p['handling'] ?? [])])) ?: 'Contents not recorded') ?></small></span></label><?php if ($oc !== 'onboard'): ?><span class="sl-pill <?= $oc === 'delivered' ? 'delivered' : 'overdue' ?>"><?= h(ucfirst($oc)) ?></span><?php elseif (!$locked && !$rv['onroute']): ?><button type="button" class="tbtn" data-rr-missing-btn aria-label="Mark <?= h($trk ?: 'the parcel') ?> missing or found" aria-pressed="<?= $ls === 'missing' ? 'true' : 'false' ?>"><?= $ls === 'missing' ? 'Found it' : 'Missing' ?></button><?php endif; ?></div>
<?php endforeach; ?></div><?php endforeach; ?><?php if (!$rv['load_groups']): ?><div class="none"><?= rx_ic('box') ?><b>No parcels on this route</b></div><?php endif; ?></section>
</div></main>
<script type="application/json" id="rr-data"><?= json_encode($rv['json'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?></script>
<?php return; endif;

/* ---------- the route ---------- */
$next = $rv['next'];
$then = null;
if ($next) foreach ($rv['open_stops'] as $s) if ($s['seq'] > $next['seq']) { $then = $s; break; }
$fee = [];
foreach ($rv['stops'] as $s) $fee[$s['id']] = ro_stop(ro_data($user, $core), 'd' . $s['request_id'])['feeTxt'] ?? '';
$map = $rv['json']['map'] ?? [];
$pts = array_map(fn($s) => ['id' => $s['id'], 'seq' => $s['seq'], 'lat' => $s['lat'], 'lng' => $s['lng'], 'label' => $s['name'], 'status' => $s['open'] ? 'pending' : $s['status'], 'eta' => $s['eta_iso'], 'next' => $next && $s['id'] === $next['id']], $rv['stops']);
$place = fn($s) => trim(strtok((string) $s['address'], ',') ?: ($s['area'] ?: 'Address not recorded'));
$nav = fn($s, $c, $in, $l = '') => '<a class="' . $c . '" data-rr-nav href="' . h($s['nav_google']) . '" data-google="' . h($s['nav_google']) . '" data-apple="' . h($s['nav_apple']) . '" target="_blank" rel="noopener"' . ($l !== '' ? ' aria-label="' . h($l) . '"' : '') . '>' . $in . '</a>';
$stats = $d['rpStats'] ?? null;
ob_start(); ?>
<div class="v2-shb rx-rs"><div class="kv c3"><div><small>Whole route</small><b><?= h($rv['total']) ?></b></div><div><small>Planned time</small><b><?= h($rv['total_time']) ?></b></div><div><small>Done</small><b><?= (int) $rv['progress']['done'] ?> of <?= (int) $rv['progress']['total'] ?></b></div></div>
<div class="ph"><h2><?= $rv['onroute'] || $rv['done'] ? 'On board now' : 'To load' ?></h2><small><?= h($car) ?></small></div><?= $room ?>
<?= sl_phoneSheetRow(['icon' => 'box', 'label' => 'Parcel checklist', 'sub' => implode(', ', array_filter([(int) $inv['onboard'] . ' on board', (int) $inv['delivered'] . ' delivered', $inv['pending_load'] ? (int) $inv['pending_load'] . ' to load' : '', $inv['missing'] ? (int) $inv['missing'] . ' missing' : '', $inv['failed'] + $inv['returned'] ? ((int) $inv['failed'] + (int) $inv['returned']) . ' to bring back' : ''])), 'href' => $loadUrl]) ?>
<?php if ($stats): ?><div class="ph"><h2>Your day</h2><small><?= h(sl_rrDistance((int) ($stats['distance_m'] ?? 0))) ?> travelled</small></div><div class="kv"><?php foreach (['onway_s' => 'On the way', 'loading_s' => 'Loading', 'waiting_s' => 'Waiting', 'break_s' => 'Break'] as $k => $l): ?><div><small><?= $l ?></small><b><?= h(sl_rrDuration((int) ($stats['by_category'][$k] ?? 0))) ?></b></div><?php endforeach; ?></div>
<?php if ($rv['onroute']): $rest = ($d['rpActivity'] ?? '') === 'break'; ?><button type="button" class="tbtn wide" data-rr-break="<?= $rest ? 'onway' : 'break' ?>"><?= rx_ic($rest ? 'truck' : 'clock') . ($rest ? 'End the break' : 'Take a break') ?></button><?php endif; endif; ?></div>
<?php sl_phoneSheet('route', 'Route', ob_get_clean()); ?>
<main class="rx-rr"><h1 class="mx-vh">Route</h1>
<?php $btns = '<div class="rx-z">' . rx_sos() . '<button type="button" class="mx-ib" data-rx-me aria-label="Show where I am">' . rx_ic('pin') . '</button><button type="button" class="mx-ib" data-rx-zoom="in" aria-label="Zoom in">' . rx_ic('plus') . '</button><button type="button" class="mx-ib" data-rx-zoom="out" aria-label="Zoom out">' . rx_ic('minus') . '</button><button type="button" class="mx-ib" data-rx-zoom="fit" aria-label="Show all stops">' . rx_ic('expand') . '</button><button type="button" class="mx-ib" data-sheet="route" aria-haspopup="dialog" aria-label="Load and your day">' . rx_ic('sliders') . '</button></div>';
echo rx_map($pts, "Map of today's stops", ['depot' => $map['depot'] ?? null, 'path' => $map['path'] ?? null, 'riders' => isset($map['rider_pos']['lat']) ? [['id' => 'me', 'name' => 'You', 'color' => '#F6AD00'] + $map['rider_pos']] : [], 'class' => 'rx-full'], $btns); ?>
<?php if ($next && !$start): ?><section class="rx-f rx-tn" aria-label="Next address"><div class="rowx"><?= $nav($next, 'bx', rx_ic('route'), 'Navigate to ' . $next['name']) ?><div class="tx wr"><b class="m"><?= h($next['near_m'] !== null ? sl_rrDistance((int) $next['near_m']) : $next['leg']) ?></b><span class="t"><?= h($place($next)) ?></span></div></div>
<div class="n"><?= rx_ic('pin') ?><span class="tx"><?= $then ? 'Then ' . h($place($then)) : 'The last stop' ?></span><?= $nav($next, 'tbtn gold', 'Navigate') ?></div></section><?php endif; ?>
<div class="rx-lc">
<?php if ($rv['done'] || !$rv['stops']): ?><section class="rx-f rx-bar"><div class="none"><?= rx_ic('check') ?><b><?= $rv['done'] ? 'Route finished' : 'No stops left on this route' ?></b><span><?= h(implode(', ', array_filter([$rv['started_at'] ? 'Started ' . $rv['started_at'] : '', (int) $inv['delivered'] . ' delivered', ((int) $inv['failed'] + (int) $inv['returned']) . ' to bring back']))) ?></span></div><a class="tbtn wide rx-big" href="<?= h(sl_route('RiderQueue')) ?>">See my jobs</a></section><?php endif; ?>
<?php if (!$rv['done']) foreach ($rv['stops'] as $s): $me = $next && $next['id'] === $s['id']; ?>
<article class="rx-f rx-bar" id="rr-stop-<?= (int) $s['id'] ?>" data-rr-card="<?= (int) $s['id'] ?>" data-request="<?= (int) $s['request_id'] ?>" aria-label="Stop <?= (int) $s['seq'] ?>, <?= h($s['name']) ?>"<?= $me ? '' : ' hidden' ?>>
<div class="rowx"><div class="tx wr"><h2><?= h($s['name']) ?></h2><small><?= h(implode(' · ', array_filter(['Stop ' . $s['seq'] . ' of ' . count($rv['stops']), $place($s), $fee[$s['id']]]))) ?></small></div><?php if ($s['open']): if (!$me) echo $nav($s, 'mx-ib rx-o rx-rb', rx_ic('route'), 'Navigate to ' . $s['name']); if ($s['tel']): ?><a class="mx-ib rx-o rx-rb" href="tel:<?= h($s['tel']) ?>" aria-label="Call <?= h($s['name']) ?>"><?= rx_ic('phone') ?></a><?php endif; if ($s['wa'] && $me): ?><a class="mx-ib rx-o rx-rb" href="<?= h($s['wa']) ?>" target="_blank" rel="noopener" aria-label="WhatsApp <?= h($s['name']) ?>"><?= rx_ic('whatsapp') ?></a><?php endif; else: ?><span class="sl-pill <?= h($s['cls']) ?>"><?= h($s['status_label']) ?></span><?php endif; ?></div>
<?php if ($s['open']): ?><div class="fg"><div><b><?= max(1, (int) round($s['leg_s'] / 60)) ?></b><small>min by road</small></div><div><b><?= h($num($s['leg_m'] / 1000)) ?></b><small>km from the stop before</small></div><div><b data-rr-eta="<?= (int) $s['id'] ?>"><?= h($s['eta']) ?></b><small<?= $s['late'] ? ' class="dn"' : '' ?>><?= $s['late'] ? 'may be late' : 'arrive' ?></small></div></div>
<?php if ($s['instructions'] !== '' || $s['handling'] || $s['window'] !== '' || $s['priority'] >= 1): ?><p class="rx-nt"><?= h(implode('. ', array_filter([$s['instructions'], $hand($s['handling']), $s['window'] !== '' ? 'Between ' . str_replace('–', ' and ', $s['window']) : '', $s['priority'] >= 2 ? 'Urgent' : ($s['priority'] === 1 ? 'High priority' : '')]))) ?></p><?php endif; ?>
<div class="rowx rr-do"><?php if (!$rv['onroute']): ?><a class="tbtn red rx-big" style="flex:1" href="<?= h($loadUrl) ?>"><?= rx_ic('scan') ?>Load to start, <?= (int) $inv['loaded'] ?> of <?= (int) $inv['total'] ?></a><?php else: ?><button type="button" class="tbtn rx-big rx-ib" data-rr-fail="<?= (int) $s['request_id'] ?>" data-stop="<?= (int) $s['id'] ?>" data-name="<?= h($s['name']) ?>" aria-label="Could not deliver"><?= rx_ic('alert') ?></button><?php $hasGo = $s['request_state'] === 'onroute'; $handUrl = $hasGo ? 'rider_proof.php?id=d' . (int) $s['request_id'] : $s['job_url']; if ($s['status'] === 'pending'): ?><button type="button" class="tbtn red rx-big" style="flex:1" data-rr-op="arrive" data-stop="<?= (int) $s['id'] ?>">I have arrived</button><a class="tbtn rx-big" href="<?= h($handUrl) ?>">Hand over</a><?php else: ?><a class="tbtn red rx-big" style="flex:1" href="<?= h($handUrl) ?>"><?= rx_ic('check') ?>Hand over with proof</a><?php endif; endif; ?></div>
<?php else: ?><p class="rx-say"><?= h($s['status'] === 'delivered' ? 'Delivered' . ($s['done_at'] ? ' at ' . $s['done_at'] : '') : $s['status_label'] . ($s['fail_reason'] ? ', ' . $s['fail_reason'] : '') . '. Bring the parcels back.') ?></p><?php endif; ?></article>
<?php endforeach; ?></div>
<section class="rx-f rx-sl" aria-label="Stops"><div class="hd"><h2>Stops <small><?= (int) $rv['open'] ?> left<?= $rv['open'] ? ' · ' . h($rv['left_km']) : '' ?></small></h2><?php if (!$rv['done'] && $rv['open'] > 1): ?><button type="button" class="tbtn" data-rr-op="reoptimise"><?= rx_ic('wand') ?>Best order</button><?php endif; ?></div>
<?= $offline ?><div class="note" data-rr-behind hidden role="status"><?= rx_ic('clock') ?><span>You are behind the plan. Best order starts from where you are.</span></div>
<?php if ($rv['open'] > 1): ?><div class="chips" role="group" aria-label="Order of the stops"><button type="button" class="on" data-rr-sort="route" aria-pressed="true">Planned order</button><button type="button" data-rr-sort="near" aria-pressed="false">Nearest first</button></div><?php endif; ?>
<ol class="ls1" data-rr-list><?php foreach ($rv['stops'] as $s): $me = $next && $next['id'] === $s['id']; $bad = in_array($s['status'], ['failed', 'returned'], true); ?><li class="<?= $s['open'] ? ($me ? 'nx is-sel' : '') : ($bad ? 'bad' : 'ok') ?>" data-rr-li="<?= (int) $s['id'] ?>" data-seq="<?= (int) $s['seq'] ?>" data-lat="<?= h((string) $s['lat']) ?>" data-lng="<?= h((string) $s['lng']) ?>" data-open="<?= $s['open'] ? 1 : 0 ?>"><button type="button" data-rr-pick="<?= (int) $s['id'] ?>" aria-controls="rr-stop-<?= (int) $s['id'] ?>"><span class="no"><?= $s['open'] ? (int) $s['seq'] : rx_ic($bad ? 'x' : 'check', 'ic-sm') ?></span><span class="tx"><b><?= h($s['name']) ?></b><small><?= h($place($s) . ' · ' . $pl((int) $s['n'], 'parcel')) ?></small></span><span class="rt"><?php if ($s['open']): ?><b data-rr-eta="<?= (int) $s['id'] ?>"><?= h($s['eta']) ?></b><span data-rr-away="<?= (int) $s['id'] ?>"><?= $s['near_m'] !== null ? h(sl_rrDistance((int) $s['near_m'])) . ' away' : h($s['leg']) ?></span><?php else: ?><b><?= h($s['done_at']) ?></b><?= h($s['status_label']) ?><?php endif; ?></span></button></li><?php endforeach; ?></ol>
<?php if ($rv['estimate']): ?><p class="rx-est rr-est">Times are estimates.</p><?php endif; ?></section>
</main>
<dialog class="rx-dlg" data-rr-fail-dialog aria-labelledby="rr-fail-h"><form method="dialog" data-rr-fail-form novalidate><h2 id="rr-fail-h">Could not deliver to <span data-rr-fail-name></span></h2>
<fieldset><legend>What happened?</legend><?php foreach (array_merge($rv['fail_reasons'], ['Other']) as $r): ?><label><input type="radio" name="reason" value="<?= h($r) ?>"><span><?= h($r) ?></span></label><?php endforeach; ?></fieldset>
<label class="fld">Note for dispatch<textarea name="note" maxlength="400" rows="2"></textarea></label><p class="rx-bad" data-rr-fail-err role="alert" hidden></p>
<div class="rowx"><button type="button" class="tbtn rx-big" data-rr-fail-cancel>Back</button><button type="submit" class="tbtn red rx-big" style="flex:1">Tell dispatch</button></div></form></dialog>
<script type="application/json" id="rr-data"><?= json_encode($rv['json'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?></script>
