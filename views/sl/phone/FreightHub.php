<?php
/**
 * M-FrHub: the freight hub on a phone. Same $d as the web page (views/sl/data/freight.php sl_freightHubData).
 */
require_once __DIR__ . '/_e.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Menu';
$k = [];
foreach ((array) ($d['kpis'] ?? []) as $x) $k[$x['l']] = $x;
$tile = fn(string $icon, string $label, string $key, array $spark) => isset($k[$key]) ? sl_eKpi($icon, $label, (string) preg_replace('/ (flights?|vessels?)$/', '', $k[$key]['v']), ['note' => $k[$key]['s'], 'spark' => $spark]) : '';
$acts = [
    ['calendar', 'Schedule', sl_route('FreightSchedule')], ['file', 'Waybills', sl_route('Waybills')], ['alert', 'Exceptions', sl_route('CargoExceptions')], ['shield', 'Claims', sl_route('InsuranceClaims')],
    ['users', 'Partners', sl_route('FreightPartners')], ['layers', 'Consolidate', sl_route('Consolidations')], ['route', 'Live map', sl_route('LiveTracking')], ['ship', 'Sea (optional)', sl_route('SeaPackages')],
];
if (!sl_moduleEnabled('sea')) array_pop($acts);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-desk.css')) ?>">
<?= sl_eTop('Freight hub', '', 'menu.php') ?>
<main class="mx-body">
<?php if (empty($d['ready'])): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>The freight tables are missing. Ask an administrator to run the freight migration.</span></div>
<?php else: ?>
<section class="mx-k c2">
<?= $tile('plane', 'Flights this week', 'Departing this week', sl_eDays("cdb_freight_schedules WHERE status <> 'cancelled'", 'departs_at')) ?>
<?= $tile('box', 'In the air now', 'In the air', sl_eDays("cdb_freight_schedules WHERE mode = 'air' AND status <> 'cancelled'", 'departs_at', 'SUM(capacity_booked)')) ?>
<?= $tile('alert', 'Open exceptions', 'Open exceptions', sl_eDays('cdb_cargo_exceptions WHERE 1', 'created_at')) ?>
<?= $tile('shield', 'Claims', 'Open claims', sl_tableExists('cdb_insurance_claims') ? sl_eDays('cdb_insurance_claims WHERE 1', 'created_at') : []) ?>
</section>
<?php endif; ?>
<section class="mx-act c4"><?php foreach ($acts as $a): ?><a href="<?= h($a[2]) ?>"><span><i class="ic i-<?= h($a[0]) ?>" aria-hidden="true"></i></span><small><?= h($a[1]) ?></small></a><?php endforeach; ?></section>
<?php if (!empty($d['ready'])): ?>
<?= sl_mxSec('Next arrivals', 'All', sl_route('FreightSchedule', ['show' => 'arr'])) ?>
<?php if ($d['arrs']): ?>
<section class="mx-card mx-list"><?php foreach ($d['arrs'] as $dp): ?><a class="mx-row" href="<?= h(sl_route('FreightSchedule', ['id' => $dp['id']])) ?>"><span class="mx-li"><i class="ic <?= h($dp['icon']) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($dp['t']) ?></b><small><?= h($dp['s']) ?></small></span><span class="mx-rr"><span class="sl-pill <?= h($dp['pc']) ?>"><?= h($dp['st']) ?></span></span></a><?php endforeach; ?></section>
<?php else: ?><?= sl_phoneState('plane', 'Nothing on the way', 'Flights and sailings that have left show here until they land.', [['See the schedule', sl_route('FreightSchedule'), 1]]) ?><?php endif; ?>
<?php if ($d['deps']): ?>
<?= sl_mxSec('Next departures') ?>
<section class="mx-card mx-list"><?php foreach ($d['deps'] as $dp): ?><a class="mx-row" href="<?= h(sl_route('FreightSchedule', ['id' => $dp['id']])) ?>"><span class="mx-li"><i class="ic <?= h($dp['icon']) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($dp['t']) ?></b><small><?= h($dp['s']) ?></small></span><span class="mx-rr"><b><?= h($dp['fill']) ?></b><small>booked</small></span></a><?php endforeach; ?></section>
<?php endif; ?>
<?php if ($d['acts']): ?>
<?= sl_mxSec('Needs attention') ?>
<section class="mx-card mx-list"><?php foreach ($d['acts'] as $a): ?><a class="mx-row" href="<?= h($a['href']) ?>"><span class="mx-li"><i class="ic i-alert" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($a['t']) ?></b><small><?= h($a['s']) ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endforeach; ?></section>
<?php endif; ?>
<?php endif; ?>
</main>
