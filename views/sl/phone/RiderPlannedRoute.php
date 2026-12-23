<?php
/**
 * Phone screen of the planned route (design: M-RMap): today's stops in the planner's order on a live map, the
 * selected stop with its actions, the load and the rider's day; ?view=load is the loading checklist.
 * Data: $d['rv'] (views/sl/data/rider_route.php sl_riderRouteView). Behaviour (position, live times, offline
 * snapshot, retry, scan, fail dialog) is dataJs/sl/rider_route.js, the same script as the web page: keep its data-rr-* hooks.
 */
if (!isset($d)) { $d = []; }
$rv = $d['rv'];
$inv = $rv['inventory'];
$stats = $d['rpStats'] ?? null;
$view = (string) ($_GET['view'] ?? 'route') === 'load' ? 'load' : 'route';
$slPhone['cls'] = 'rs-r';
$slPhone['tab'] = 'Route';
$slPhone['scripts'] = array_merge((array) ($slPhone['scripts'] ?? []), ['assets/swiftlane/route-map.js', 'assets/swiftlane/rider-device.js', 'dataJs/sl/rider_route.js']);
$rrUrl = sl_route('RiderMap');
$rrLoadUrl = sl_route('RiderMap', ['view' => 'load']);
$rrNum = fn($v) => rtrim(rtrim(number_format((float) $v, 1), '0'), '.');
// The planner works in kilograms; screens show the unit from the settings.
$rrUnit = trim((string) ($GLOBALS['core']->weight_p ?? 'kg')) ?: 'kg';
$rrLb = stripos($rrUnit, 'lb') === 0;
$rrW = fn($kg) => $rrNum((float) $kg * ($rrLb ? 2.20462262 : 1)) . ' ' . $rrUnit;
$rrPl = fn(int $n, string $w) => $n . ' ' . $w . ($n === 1 ? '' : 's');
$rrHL = ['fragile' => 'Fragile', 'cold' => 'Keep cold', 'high_value' => 'High value', 'oversize' => 'Oversize', 'liquid' => 'Liquid'];
$rrHand = fn(array $keys) => implode(' · ', array_map(fn($k) => $rrHL[$k] ?? str_replace('_', ' ', ucfirst((string) $k)), $keys));
$rrIc = fn(string $i, string $c = '') => '<i class="ic ' . $c . ' i-' . $i . '" aria-hidden="true"></i>';
$rrLoadBars = function () use ($rv, $rrLb, $rrUnit) {
    $out = '';
    foreach ($rv['load'] as $b) {
        $val = $b['k'] === 'kg' && $rrLb ? preg_replace_callback('/[\d,]+(?:\.\d+)?/', fn($m) => rtrim(rtrim(number_format((float) str_replace(',', '', $m[0]) * 2.20462262, 1), '0'), '.'), str_replace(' kg', '', $b['val'])) . ' ' . $rrUnit : $b['val'];
        $out .= '<div class="mx-mt"><div><span>' . h($b['label']) . '</span><b>' . h($val) . '</b></div><span class="mx-trk" role="meter" aria-label="' . h($b['label'] . ' used') . '" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . (int) $b['pct'] . '"><i class="' . ((int) $b['pct'] >= 100 ? 'bad' : 'or') . '" style="width:' . (int) $b['pct'] . '%"></i></span></div>';
    }
    return $out;
};
$rrStart = in_array($rv['status'], ['planned', 'loading'], true);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/route-map.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-rider-flow.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-rider-route.css')) ?>">
<?= $view === 'load'
    ? sl_phoneTop('Load the parcels', $rv['status_label'] . ' · ' . $rrPl((int) $inv['total'], 'parcel'), ['back' => $rrUrl], sl_phoneIcon('message', 'Messages', sl_route('RiderChat')))
    : sl_phoneTop('Route', $rv['status_label'] . ' · ' . $rrPl(count($rv['stops']), 'stop'), ['back' => sl_route('RiderQueue')], sl_phoneIcon('message', 'Messages', sl_route('RiderChat'))) ?>
<main class="mx-body rr" id="sl-main" tabindex="-1">
<div class="rr-off" data-rr-offline role="status" hidden><?= $rrIc('alert', 'ic-sm') ?><span data-rr-offline-msg>You are offline. Showing your route as last loaded; actions need a connection.</span><button type="button" data-rr-retry>Try again</button></div>
<?php if ($view === 'load'): $rrDone = (int) $inv['loaded'] + (int) $inv['missing']; $rrTotal = (int) $inv['total']; $rrLocked = !$rv['can_load']; ?>
<section class="rr-load" aria-label="Loading checklist" data-rr-load>
<section class="mx-card mx-mts">
  <div class="mx-mt"><div><span><b data-rr-loaded><?= (int) $inv['loaded'] ?></b> of <?= $rrTotal ?> on board<span data-rr-missing-wrap<?= $inv['missing'] ? '' : ' hidden' ?>> · <span data-rr-missing><?= (int) $inv['missing'] ?></span> missing</span></span></div><span class="mx-trk" role="progressbar" aria-label="Parcels checked" aria-valuemin="0" aria-valuemax="<?= $rrTotal ?>" aria-valuenow="<?= $rrDone ?>"><i class="or" data-rr-loadbar style="width:<?= $rrTotal ? (int) round($rrDone / $rrTotal * 100) : 0 ?>%"></i></span></div>
</section>
<?php if (!$rrLocked): ?>
<form class="ro-code" data-rr-scan autocomplete="off">
  <input id="rr-code" name="code" aria-label="Tracking number" placeholder="Tracking number" enterkeyhint="go" autocapitalize="characters" spellcheck="false" required>
  <button class="mx-btn" type="submit">Load</button>
</form>
<button class="mx-btn sec ro-btn" type="button" data-rr-camera hidden><?= $rrIc('scan', 'ic-sm') ?>Scan with the camera</button>
<div class="rr-cam" data-rr-cam hidden><video playsinline muted aria-label="Camera preview for scanning"></video><button type="button" class="mx-btn sec ro-btn" data-rr-cam-stop>Stop camera</button></div>
<p class="rr-msg" data-rr-scan-msg role="status" aria-live="polite"></p>
<?php endif; ?>
<?php foreach ($rv['load_groups'] as $g): $s = $g['stop']; ?>
<div class="mx-sec"><h2><?= (int) $s['seq'] ?>. <?= h($s['name']) ?></h2><small><?= h($rrPl((int) $s['n'], 'parcel')) ?></small></div>
<section class="mx-card mx-list">
<?php foreach ($g['parcels'] as $p):
    $ls = (string) ($p['load_state'] ?? 'pending'); $oc = (string) ($p['outcome'] ?? 'onboard'); $fixed = $rrLocked || $oc !== 'onboard'; ?>
  <div class="rr-pk ls-<?= h($ls) ?>" data-rr-parcel="<?= h(($p['module'] ?? 'air') . ':' . (int) $p['order_id']) ?>" data-module="<?= h($p['module'] ?? 'air') ?>" data-order="<?= (int) $p['order_id'] ?>" data-tracking="<?= h($p['tracking'] ?? '') ?>">
    <label><input type="checkbox" data-rr-tick <?= $ls === 'loaded' ? 'checked' : '' ?> <?= $fixed || $ls === 'missing' ? 'disabled' : '' ?> aria-label="Loaded: <?= h($p['tracking'] ?? '') ?>">
      <span class="mx-rm"><b class="mono"><?= h($p['tracking'] ?? '') ?></b><small><?= h(implode(' · ', array_filter([(string) ($p['contents'] ?? ''), (float) ($p['kg'] ?? 0) > 0 ? $rrW($p['kg']) : '', $rrHand($p['handling'] ?? [])])) ?: 'Contents not recorded') ?></small></span></label>
    <?php if ($oc !== 'onboard'): ?><span class="sl-pill <?= $oc === 'delivered' ? 'delivered' : 'overdue' ?>"><?= h(ucfirst($oc)) ?></span>
    <?php elseif (!$rrLocked && !$rv['onroute']): ?><button type="button" class="mx-lnk rr-miss" data-rr-missing-btn aria-label="Mark <?= h($p['tracking'] ?? 'parcel') ?> missing or found" aria-pressed="<?= $ls === 'missing' ? 'true' : 'false' ?>"><?= $ls === 'missing' ? 'Found it' : 'Missing' ?></button><?php endif; ?>
  </div>
<?php endforeach; ?>
</section>
<?php endforeach; ?>
<div class="mx-sec"><h2>Room in the <?= h(strtolower($rv['vehicle']['type'])) ?></h2><small><?= h($rv['vehicle']['plate']) ?></small></div>
<section class="mx-card mx-mts"><?= $rrLoadBars() ?></section>
<?php if ($rrStart): ?>
<div class="mx-btns rr-start"><p class="rr-msg" data-rr-start-hint><?= $rv['all_loaded'] ? 'Everything is checked. Missing parcels go back to dispatch.' : 'Tick every parcel, or mark it missing, to start.' ?></p>
<button type="button" class="mx-btn or ro-btn" data-rr-op="start" <?= $rv['all_loaded'] ? '' : 'disabled' ?>><?= $rrIc('truck', 'ic-sm') ?>Start route</button></div>
<?php else: ?>
<div class="mx-btns"><a class="mx-btn" href="<?= h($rrUrl) ?>"><?= $rv['done'] ? 'Back to the route' : 'Go to the next stop' ?></a></div>
<?php endif; ?>
</section>
<?php else: ?>
<?php if ($rrStart): ?>
<a class="mx-card mx-row rr-now" href="<?= h($rrLoadUrl) ?>"><span class="mx-li"><?= $rrIc('scan') ?></span><span class="mx-rm"><b>Load the parcels to start</b><small><?= (int) $inv['loaded'] ?> of <?= (int) $inv['total'] ?> on board</small></span><?= $rrIc('right', 'ic-sm mx-ch') ?></a>
<?php elseif ($rv['done']): ?>
<section class="mx-card mx-row"><span class="mx-li"><?= $rrIc('check') ?></span><span class="mx-rm"><b>Route finished</b><small><?= h(implode(' · ', array_filter([$rv['started_at'] ? 'Started ' . $rv['started_at'] : '', (int) $inv['delivered'] . ' delivered', ((int) $inv['failed'] + (int) $inv['returned']) . ' to bring back']))) ?></small></span></section>
<?php endif; ?>
<section class="mx-k c3">
  <div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><?= $rrIc('pin', 'ic-sm') ?></span><small>Stops</small></div><b><?= (int) $rv['progress']['total'] ?></b><em><?= (int) $rv['progress']['done'] ?> done</em></div>
  <div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><?= $rrIc('route', 'ic-sm') ?></span><small>Total</small></div><b><?= h($rv['total']) ?></b><em><?= h($rv['left_km']) ?> to go</em><?= sl_phoneSpark(array_column($rv['stops'], 'leg_m')) ?></div>
  <div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><?= $rrIc('clock', 'ic-sm') ?></span><small>Time</small></div><b><?= h(str_replace([" h ", " min"], strpos($rv["total_time"], " h ") ? ["h ", ""] : [" h ", " min"], $rv["total_time"])) ?></b><em><?= h($rv['left_time']) ?> left</em><?= sl_phoneSpark(array_column($rv['stops'], 'leg_s')) ?></div>
</section>
<section class="ra-rmap" aria-label="Route map">
  <div class="rr-map" data-rr-map role="region" aria-label="Map of today's stops"><div class="rr-wait">Loading map</div></div>
  <?php if ($rv['open']): ?><div class="ra-rsum"><b><?= h($rv['left_km']) ?></b><span>·</span><b><?= h($rv['left_time']) ?></b><small>left<?= $rv['finish_eta'] ? ' · ETA ' . h($rv['finish_eta']) : '' ?></small></div><?php endif; ?>
</section>
<section class="rr-stops">
<?php if ($rv['open'] > 1): ?>
<div class="mx-seg" role="group" aria-label="Order of the stops"><button type="button" class="on" data-rr-sort="route" aria-pressed="true">Optimised</button><button type="button" data-rr-sort="near" aria-pressed="false">Nearest first</button></div>
<?php endif; ?>
<div class="mx-sec"><h2>Stops</h2><?php if (!$rv['done'] && $rv['open'] > 1): ?><button type="button" class="mx-lnk" data-rr-op="reoptimise">Optimise again</button><?php endif; ?></div>
<div class="mx-ban" data-rr-behind hidden role="status"><?= $rrIc('clock', 'ic-sm') ?><span>You are running behind the plan. Optimise again to use your position now.</span></div>
<section class="mx-card"><ol class="ra-ns ra-ro" data-rr-list>
<?php foreach ($rv['stops'] as $s): $isNext = $rv['next'] && $rv['next']['id'] === $s['id']; $bad = in_array($s['status'], ['failed', 'returned'], true); ?>
<li class="<?= $s['open'] ? ($isNext ? 'next is-sel' : 'later') : ($bad ? 'bad' : 'done') ?>" data-rr-li="<?= (int) $s['id'] ?>" data-seq="<?= (int) $s['seq'] ?>" data-lat="<?= h((string) $s['lat']) ?>" data-lng="<?= h((string) $s['lng']) ?>" data-open="<?= $s['open'] ? 1 : 0 ?>" data-near="<?= (int) $s['near_rank'] ?>">
  <button type="button" class="rr-pick" data-rr-pick="<?= (int) $s['id'] ?>" aria-controls="rr-stop-<?= (int) $s['id'] ?>"><span class="ra-n"><?= (int) $s['seq'] ?></span>
    <span class="rr-m"><b><?= h($s['name']) ?></b><small><?= h(implode(' · ', array_filter([$s['area'] ?: $s['address'], $rrPl((int) $s['n'], 'parcel'), $rrHand($s['handling'])]))) ?></small></span>
    <?php if ($s['open']): ?><span class="rr-r"><em data-rr-eta="<?= (int) $s['id'] ?>"><?= h($s['eta']) ?></em><small data-rr-away="<?= (int) $s['id'] ?>"><?= $s['near_m'] !== null ? h(sl_rrDistance((int) $s['near_m'])) . ' away' : h($s['leg']) ?></small></span>
    <?php else: ?><span class="rr-r"><em><?= h($s['done_at'] ?: $s['status_label']) ?></em></span><span class="ra-lk" aria-hidden="true"><?= $rrIc($bad ? 'x' : 'check', 'ic-sm') ?></span><?php endif; ?>
  </button></li>
<?php endforeach; ?>
</ol></section>
</section>
<?php if ($rv['estimate']): ?><div class="mx-ban info"><?= $rrIc('info', 'ic-sm') ?><span class="rr-est">Times and distances are estimates. Use Navigate for live directions.</span></div><?php endif; ?>

<?php foreach ($rv['stops'] as $s): $isNext = $rv['next'] && $rv['next']['id'] === $s['id']; ?>
<article class="mx-card rr-card" id="rr-stop-<?= (int) $s['id'] ?>" data-rr-card="<?= (int) $s['id'] ?>" data-request="<?= (int) $s['request_id'] ?>" aria-label="Stop <?= (int) $s['seq'] ?>: <?= h($s['name']) ?>"<?= $isNext ? '' : ' hidden' ?>>
  <div class="mx-rch"><span class="mx-ava"><?= h(sl_initials($s['name'])) ?></span><span class="mx-rm"><b><?= h($s['name']) ?></b><small><?= $isNext ? ($s['status'] === 'arrived' ? 'You are here' : 'Next stop') : 'Stop ' . (int) $s['seq'] ?><?php if ($s['open'] && $s['eta']): ?> · ETA <span data-rr-eta="<?= (int) $s['id'] ?>"><?= h($s['eta']) ?></span><?php endif; ?></small></span><span class="sl-pill <?= h($s['cls']) ?>"><?= h($s['status_label']) ?></span></div>
  <div class="mx-rcb">
    <div class="rr-wide"><small>Address</small><span><?= h($s['address'] ?: $s['area'] ?: 'Not recorded') ?></span></div>
    <div><small>Parcels</small><span><?= h($rrPl((int) $s['n'], 'parcel') . ((float) $s['kg'] > 0 ? ' · ' . $rrW($s['kg']) : '')) ?></span></div>
    <?php if ($s['open']): ?><div><small>Distance</small><span><?= h($s['leg']) ?></span></div><?php endif; ?>
    <?php if ($s['window']): ?><div><small>Window</small><span<?= $s['late'] && $s['open'] ? ' class="rr-late"' : '' ?>><?= h($s['window']) ?><?= $s['late'] && $s['open'] ? ' · may be late' : '' ?></span></div><?php endif; ?>
    <?php if ($s['priority'] >= 1): ?><div><small>Priority</small><span class="rr-late"><?= $s['priority'] >= 2 ? 'Urgent' : 'High' ?></span></div><?php endif; ?>
    <?php if ($s['handling']): ?><div><small>Handling</small><span><?= h($rrHand($s['handling'])) ?></span></div><?php endif; ?>
    <?php if ($s['instructions'] !== ''): ?><div class="rr-wide"><small>Note</small><span><?= h($s['instructions']) ?></span></div><?php endif; ?>
  </div>
  <?php if ($s['open']): ?>
  <div class="mx-act rr-actions c4">
    <a data-rr-nav href="<?= h($s['nav_google']) ?>" data-google="<?= h($s['nav_google']) ?>" data-apple="<?= h($s['nav_apple']) ?>" target="_blank" rel="noopener"><span><?= $rrIc('route') ?></span><small>Navigate</small></a>
    <a class="rr-nav-google" data-rr-nav-google href="<?= h($s['nav_google']) ?>" target="_blank" rel="noopener"><span><?= $rrIc('pin') ?></span><small>Google Maps</small></a>
    <?php if ($s['tel']): ?><a href="tel:<?= h($s['tel']) ?>"><span><?= $rrIc('phone') ?></span><small>Call</small></a><?php endif; ?>
    <?php if ($s['wa']): ?><a href="<?= h($s['wa']) ?>" target="_blank" rel="noopener"><span><?= $rrIc('whatsapp') ?></span><small>WhatsApp</small></a><?php endif; ?>
  </div>
  <?php if (!$rv['onroute']): ?>
  <div class="mx-btns"><a class="mx-btn or" href="<?= h($rrLoadUrl) ?>">Load parcels and start (<?= (int) $inv['loaded'] ?>/<?= (int) $inv['total'] ?>)</a></div>
  <?php else: ?>
  <div class="mx-btns rr-do">
    <?php if ($s['status'] === 'pending'): ?><button type="button" class="mx-btn or ro-btn" data-rr-op="arrive" data-stop="<?= (int) $s['id'] ?>"><?= $rrIc('pin', 'ic-sm') ?>I have arrived</button><?php endif; ?>
    <a class="mx-btn<?= $s['status'] === 'pending' ? ' sec' : '' ?>" href="<?= h($s['job_url']) ?>"><?= $rrIc('check', 'ic-sm') ?>Hand over with proof</a>
    <button type="button" class="mx-btn bad ro-btn" data-rr-fail="<?= (int) $s['request_id'] ?>" data-stop="<?= (int) $s['id'] ?>" data-name="<?= h($s['name']) ?>">Could not deliver</button>
  </div>
  <?php endif; ?>
  <?php elseif ($s['status'] === 'delivered'): ?>
  <div class="mx-ban ok"><?= $rrIc('check', 'ic-sm') ?><span>Delivered<?= $s['done_at'] ? ' at ' . h($s['done_at']) : '' ?>.</span></div>
  <?php else: ?>
  <div class="mx-ban bad"><?= $rrIc('alert', 'ic-sm') ?><span><?= h($s['status_label'] . ($s['fail_reason'] ? ': ' . $s['fail_reason'] : '')) ?>. Bring the parcels back to the office.</span></div>
  <?php endif; ?>
  <?php if ($s['parcels']): ?><details class="rr-det"><summary>Parcel details <small><?= (int) $s['n'] ?></small><?= $rrIc('down', 'ic-sm') ?></summary>
    <?php foreach ($s['parcels'] as $p): ?>
    <div class="mx-row"><span class="mx-li"><?= $rrIc(($p['module'] ?? '') === 'sea' ? 'ship' : 'box') ?></span><span class="mx-rm"><b class="mono"><?= h(($p['tracking'] ?? '') ?: '#' . (int) ($p['order_id'] ?? 0)) ?></b><small><?= h(implode(' · ', array_filter([(string) ($p['contents'] ?? ''), (float) ($p['kg'] ?? 0) > 0 ? $rrW($p['kg']) : '', $rrHand($p['handling'] ?? []), (string) ($p['note'] ?? '')])) ?: 'Contents not recorded') ?></small></span></div>
    <?php endforeach; ?></details><?php endif; ?>
</article>
<?php endforeach; ?>

<div class="mx-sec"><h2><?= $rv['onroute'] || $rv['done'] ? 'On board now' : 'Load for this route' ?></h2><small><?= h(trim($rv['vehicle']['type'] . ' · ' . $rv['vehicle']['plate'], ' ·')) ?></small></div>
<section class="mx-card mx-mts"><?= $rrLoadBars() ?></section>
<section class="mx-card mx-list"><a class="mx-row" href="<?= h($rrLoadUrl) ?>"><span class="mx-li"><?= $rrIc('box') ?></span><span class="mx-rm"><b>Parcel checklist</b><small><?= h(implode(' · ', array_filter([(int) $inv['onboard'] . ' on board', (int) $inv['delivered'] . ' delivered', $inv['pending_load'] ? (int) $inv['pending_load'] . ' to load' : '', $inv['missing'] ? (int) $inv['missing'] . ' missing' : '', $inv['failed'] + $inv['returned'] ? ((int) $inv['failed'] + (int) $inv['returned']) . ' to bring back' : '']))) ?></small></span><?= $rrIc('right', 'ic-sm mx-ch') ?></a></section>
<?php if ($stats): $bc = $stats['by_category'] ?? []; $tot = max(1, array_sum(array_map('intval', $bc))); ?>
<section class="rr-stats">
<div class="mx-sec"><h2>Your day</h2><small><?= h(sl_rrDistance((int) ($stats['distance_m'] ?? 0))) ?> travelled</small></div>
<section class="mx-card mx-mts"><?php foreach (['onway_s' => ['On the way', 'or'], 'loading_s' => ['Loading', ''], 'waiting_s' => ['Waiting', 'warn'], 'break_s' => ['Break', '']] as $k => [$lbl, $tone]): $sec = (int) ($bc[$k] ?? 0); ?><div class="mx-mt"><div><span><?= h($lbl) ?></span><b><?= h(sl_rrDuration($sec)) ?></b></div><span class="mx-trk"><i class="<?= $tone ?>" style="width:<?= (int) round($sec / $tot * 100) ?>%"></i></span></div><?php endforeach; ?></section>
<?php if ($rv['onroute']): $onBreak = ($d['rpActivity'] ?? '') === 'break'; ?>
<section class="mx-card mx-list"><button type="button" class="mx-row mx-thr" role="switch" aria-checked="<?= $onBreak ? 'true' : 'false' ?>" data-rr-break="<?= $onBreak ? 'onway' : 'break' ?>"><span class="mx-li"><?= $rrIc('clock') ?></span><span class="mx-rm"><b>On a break</b><small>Dispatch sees that you have paused</small></span><span class="mx-sw<?= $onBreak ? ' on' : '' ?>" aria-hidden="true"></span></button></section>
<?php endif; ?>
</section>
<?php endif; ?>
<div class="mx-btns"><?php if ($rv['next'] && $rv['onroute']): $s = $rv['next']; ?><a class="mx-btn" data-rr-nav href="<?= h($s['nav_google']) ?>" data-google="<?= h($s['nav_google']) ?>" data-apple="<?= h($s['nav_apple']) ?>" target="_blank" rel="noopener"><?= $rrIc('route', 'ic-sm') ?>Start navigation</a><?php endif; ?><a class="mx-btn sec" href="<?= h(sl_route('RiderQueue')) ?>">Back to jobs</a></div>
<?php endif; ?>
</main>
<dialog class="rr-dlg" data-rr-fail-dialog aria-labelledby="rr-fail-h"><div class="mx-grab" aria-hidden="true"></div><form method="dialog" data-rr-fail-form novalidate>
<h2 id="rr-fail-h">Could not deliver to <span data-rr-fail-name></span></h2>
<p>Dispatch is told now. Keep the parcels on board and bring them back to the office.</p>
<fieldset><legend>What happened?</legend><?php foreach (array_merge($rv['fail_reasons'], ['Other']) as $reason): ?><label><input type="radio" name="reason" value="<?= h($reason) ?>"><span><?= h($reason) ?></span></label><?php endforeach; ?></fieldset>
<label class="rr-note"><span>Note for dispatch (optional)</span><textarea class="ro-in" name="note" maxlength="400" rows="2" placeholder="Called twice, gate locked"></textarea></label>
<p class="ro-bad" data-rr-fail-err role="alert" hidden></p>
<div class="rr-two"><button type="button" class="mx-btn sec ro-btn" data-rr-fail-cancel>Back</button><button type="submit" class="mx-btn bad ro-btn">Report failed</button></div>
</form></dialog>
<script type="application/json" id="rr-data"><?= json_encode($rv['json'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?></script>
