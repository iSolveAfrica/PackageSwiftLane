<?php
/**
 * Rider task list (design: M-RTasks). Data: views/sl/data/rider_ops.php (ro_data).
 * Riders cannot claim open work in this system: dispatch assigns it. The list is what is assigned to the rider and
 * not started; the amount is the rider's share. No "near you", boost, filter chips or live offers: nothing records them.
 */
if (!isset($d)) { $d = []; }
$ph = !empty($roPhone);
if (empty($d['isRider'])) { ro_notRider($ph, 'New jobs'); return; }
$slPhone['tab'] = 'Jobs';
$door = array_values(array_filter($d['new'], fn($s) => $s['src'] === 'request'));
$ship = array_values(array_filter($d['new'], fn($s) => $s['src'] === 'order'));
$card = function (array $s) use ($ph): string {
    $tags = '<span>' . h($s['nTxt']) . '</span>';
    if ($s['km'] !== null) $tags .= '<span>' . h($s['km']) . ' km</span>';
    if ($s['kg'] !== null) $tags .= '<span>' . h($s['kg'] . ' ' . ($ph ? ro_unit() : 'kg')) . '</span>';
    if ($s['collect']) $tags = '<span class="ra-ttag">Collect ' . h($s['feeTxt']) . '</span>' . $tags;
    $lines = ($s['from'] !== '' ? ro_stLine('p', 'Collect the parcels', $s['from']) : '') . ro_stLine('d', $s['addr'] ?: 'Address not supplied', $s['name'] . ' · ' . $s['nTxt']);
    return '<a class="ra-tc" href="' . h($s['offer']) . '"' . ($ph ? ' data-v2-item="' . h($s['ref'] . ' ' . implode(' ', array_map(fn($p) => (string) $p['trk'], $s['parcels']))) . '" data-km="' . h((string) ($s['km'] ?? '')) . '" data-collect="' . ($s['collect'] ? 1 : 0) . '"' : '') . '><div class="ra-tch">' . ($s['src'] === 'request' ? '<span class="ra-th cust">' . h($s['ini']) . '</span>' : '<span class="ra-th hub"><i class="ic i-box" aria-hidden="true"></i></span>')
        . '<span class="mx-rm"><b>' . h($s['src'] === 'request' ? $s['name'] : $s['ref']) . '</b><small>' . h($s['src'] === 'request' ? $s['ref'] . ($s['since'] !== '' ? ' · assigned ' . sl_ago($s['since']) : '') : $s['kindTxt'] . ' · ' . $s['name']) . '</small></span><b class="ra-tp">' . h($s['payTxt']) . '</b></div>'
        . '<ol class="ra-st" aria-label="Stops">' . $lines . '</ol><div class="ra-tm">' . $tags . '</div></a>';
};
$tools = $ph && $d['new'] ? '<button type="button" class="mx-ib" data-ro-find aria-expanded="false" aria-controls="ro-find" aria-label="Search the list"><i class="ic i-search" aria-hidden="true"></i></button><button type="button" class="mx-ib" data-sheet="tasks" aria-haspopup="dialog" aria-label="Filter the list"><i class="ic i-sliders" aria-hidden="true"></i><b data-ro-fn hidden></b></button>' : '';
echo ro_open($ph, $ph ? 'New jobs' : 'Jobs', $ph ? '' : $d['sub'], ['back' => sl_route($ph ? 'RiderQueue' : 'RiderHome')], $tools !== '' ? $tools : sl_mxIcon('route', 'Route map', sl_route('RiderMap')));
?>
<?php if (!$ph): ?><div class="ra-tt"><h2 class="mx-big">New jobs</h2></div><?php endif; ?>
<?php if (!$d['duty']['online']): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span><?php if ($ph): ?>You are offline. No new jobs until you go online.<?php else: ?>You are offline. Dispatch will not send you new door deliveries until you go online on Home.<?php endif; ?></span></div><?php endif; ?>
<?php if (!$d['new']): ?>
<?= sl_mxEmpty('inbox', 'No new jobs', $ph ? '' : 'Dispatch assigns jobs to you. They stay here until you start them.', count($d['active']) ? $ph ? 'Open my jobs' : 'Open my run' : '', sl_route('RiderQueue')) ?>
<?php else: ?>
<?php if ($ph): $first = $ship ? 'ship' : 'door'; ?>
<div class="ro-find" id="ro-find" hidden><i class="ic ic-sm i-search" aria-hidden="true"></i><input type="search" data-v2-filter="#ro-tasks" data-v2-none="#ro-none" aria-label="Search by name, address or tracking number" placeholder="Name, address or tracking" autocomplete="off"></div>
<div class="ra-sw2" role="tablist" aria-label="Task type" data-v2-tabs><button type="button" role="tab" class="<?= $first === 'ship' ? 'on' : '' ?>" aria-selected="<?= $first === 'ship' ? 'true' : 'false' ?>" aria-controls="ra-hub">Shipments <small><?= count($ship) ?></small></button><button type="button" role="tab" class="<?= $first === 'door' ? 'on' : '' ?>" aria-selected="<?= $first === 'door' ? 'true' : 'false' ?>" aria-controls="ra-cust">Door deliveries <small><?= count($door) ?></small></button></div>
<div id="ro-tasks" class="ro-stack">
<div id="ra-hub" role="tabpanel" class="ro-stack"<?= $first === 'ship' ? '' : ' hidden' ?>><div class="mx-sec"><h2>Shipments to deliver</h2><a href="<?= h(sl_route('RiderMap')) ?>">Map view</a></div>
<?php foreach ($ship as $s) echo $card($s); if (!$ship) echo sl_mxEmpty('box', 'No shipments waiting', 'Shipments dispatch gives you appear here.'); ?></div>
<div id="ra-cust" role="tabpanel" class="ro-stack"<?= $first === 'door' ? '' : ' hidden' ?>><div class="mx-sec"><h2>Door deliveries</h2><a href="<?= h(sl_route('RiderMap')) ?>">Map view</a></div>
<?php foreach ($door as $s) echo $card($s); if (!$door) echo sl_mxEmpty('user', 'No door deliveries waiting', 'Customer requests dispatch gives you appear here.'); ?></div>
</div>
<p class="mx-note" id="ro-none" hidden>No job on your list matches.</p>
<?php sl_phoneSheet('tasks', 'Filter the list', '<div class="v2-shb ro-stack"><div class="mx-seg" role="group" aria-label="Distance">' . '<button type="button" class="on" data-ro-km="0" aria-label="Any distance">Any distance</button><button type="button" data-ro-km="5" aria-label="Within 5 km">Within 5 km</button><button type="button" data-ro-km="10" aria-label="Within 10 km">Within 10 km</button></div><button type="button" class="mx-row mx-thr" role="switch" aria-checked="false" aria-label="No fee to collect" data-ro-nocash><span class="mx-li"><i class="ic i-dollar" aria-hidden="true"></i></span><span class="mx-rm"><b>No fee to collect</b><small>Hide jobs where the customer pays you at the door</small></span><span class="mx-sw" aria-hidden="true"></span></button><button type="button" class="mx-btn ro-btn" data-sheet-close aria-label="Show the list">Show the list</button></div>'); ?>
<script>
(function () {
  var km = 0, noCash = false, list = document.getElementById('ro-tasks'), badge = document.querySelector('[data-ro-fn]'), none = document.getElementById('ro-none');
  function apply() {
    var n = 0;
    list.querySelectorAll('.ra-tc').forEach(function (c) { var k = parseFloat(c.dataset.km), hide = (km && !(k <= km)) || (noCash && c.dataset.collect === '1'); c.classList.toggle('ro-out', hide); if (!hide) n++; });
    var f = (km ? 1 : 0) + (noCash ? 1 : 0); badge.hidden = !f; badge.textContent = f; none.hidden = n > 0;
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-ro-km]'), c = e.target.closest('[data-ro-nocash]'), f = e.target.closest('[data-ro-find]');
    if (b) { km = +b.dataset.roKm; b.parentNode.querySelectorAll('button').forEach(function (x) { x.classList.toggle('on', x === b); }); apply(); }
    if (c) { noCash = !noCash; c.setAttribute('aria-checked', String(noCash)); c.querySelector('.mx-sw').classList.toggle('on', noCash); apply(); }
    if (f) { var box = document.getElementById('ro-find'); box.hidden = !box.hidden; f.setAttribute('aria-expanded', String(!box.hidden)); var i = box.querySelector('input'); if (!box.hidden) i.focus(); else { i.value = ''; i.dispatchEvent(new Event('input', { bubbles: true })); } }
  });
})();
</script>
<?php else: ?>
<nav class="ra-sw2" aria-label="Task type"><a class="on" href="#ra-cust">Door deliveries <small><?= count($door) ?></small></a><a href="#ra-hub">Shipments <small><?= count($ship) ?></small></a></nav>
<div class="mx-sec" id="ra-cust"><h2>Door deliveries · <?= count($door) ?></h2></div>
<?php if ($door): ?><div class="mxp-grid"><?php foreach ($door as $s) echo $card($s); ?></div><?php else: ?><p class="mx-note">No customer door deliveries are waiting.</p><?php endif; ?>
<div class="mx-sec" id="ra-hub"><h2>Shipments to deliver · <?= count($ship) ?></h2><a href="<?= h(sl_route('RiderMap')) ?>">Map view</a></div>
<?php if ($ship): ?><div class="mxp-grid"><?php foreach ($ship as $s) echo $card($s); ?></div><?php else: ?><p class="mx-note">No assigned shipments are waiting.</p><?php endif; ?>
<?php endif; ?>
<?php endif; ?>
<?php if ($d['active']): ?><a class="mx-card ra-en" href="<?= h(sl_route('RiderQueue')) ?>"><span class="mx-li"><i class="ic i-box" aria-hidden="true"></i></span><span class="mx-rm"><b><?= $ph ? 'Jobs on the way' : 'My run' ?></b><small><?= count($d['active']) ?> started or to collect</small></span><span class="mx-cnt"><?= count($d['active']) ?></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endif; ?>
<?php if (!$ph): ?><p class="mx-note">Amounts are your share of the delivery fee. Dispatch assigns jobs; to hand one back, message dispatch. Tap a job to see it and start.</p><?php endif; ?>
<?= ro_close($ph) ?>
