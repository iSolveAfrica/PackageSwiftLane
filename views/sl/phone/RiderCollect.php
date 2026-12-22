<?php
/**
 * M-RCustody: collect the parcels of my new jobs at the hub. Ticking uses the pickup checklist (ajax/sl/rider_ops_ajax.php
 * op scan and unscan); taking them over is the existing start action of each job, once all its parcels are ticked.
 * Left out: the desk person, seal notes and a receipt number. None of them is recorded.
 */
include __DIR__ . '/_rk.php';
if (empty($d['isRider'])) { ro_notRider(true, 'Collect at hub'); return; }
$take = $d['take'];
$n = $d['nTake'];
echo rk_top('Collect at hub', count($take) . ' new job' . (count($take) === 1 ? '' : 's'), sl_route('RiderScan'), [['icon' => 'scan', 'label' => 'Scan with the camera', 'href' => sl_route('RiderScan')]]);
if ($d['route']): ?>
<section class="mx-card mx-list"><?= sl_mxRow('route', 'Load today’s route', 'Dispatch planned a route for you. Load and start it there.', rk_ch(), sl_route('RiderMap', ['view' => 'load']), false, 'rk-w') ?></section>
<?php endif;
if (!$take): ?>
<?= sl_phoneState('box', 'Nothing to collect', $d['withMe'] ? 'You already have the parcels of your ' . count($d['withMe']) . ' open stop' . (count($d['withMe']) === 1 ? '' : 's') . '.' : 'Parcels appear here when dispatch gives you a delivery.', [[$d['withMe'] ? 'Open my route' : 'See my jobs', $d['withMe'] ? sl_route('RiderMap') : sl_route('RiderQueue')]]) ?>
</main>
<?php return; endif; ?>
<section class="mx-card mx-kv">
<?php if ($d['from'] !== ''): ?>  <div><span><i class="ic ic-sm i-warehouse" aria-hidden="true"></i>From</span><b><?= h($d['from']) ?></b></div><?php endif; ?>
  <div><span><i class="ic ic-sm i-truck" aria-hidden="true"></i>To</span><b><?= h($d['name'] . ($d['vehicle'] !== '' ? ' · ' . $d['vehicle'] : '')) ?></b></div>
  <div><span><i class="ic ic-sm i-clock" aria-hidden="true"></i>Time</span><b><?= h(sl_date(date('Y-m-d H:i:s'), 'D j M, H:i')) ?></b></div>
</section>
<?php if (!$d['scanReady']): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>The checklist needs a database upgrade. Ask the office.</span></div><?php endif; ?>
<div data-rk-collect>
<div class="mx-sec"><h2><span data-rk-n><?= (int) $d['nTicked'] ?></span> of <?= (int) $n ?> parcel<?= $n === 1 ? '' : 's' ?></h2><a href="<?= h(sl_route('RiderScan')) ?>">Scan</a></div>
<?php foreach ($take as $s): ?>
<section class="mx-card mx-list" style="margin-top:12px" data-rk-job="<?= h($s['key']) ?>" data-src="<?= h($s['src']) ?>" data-id="<?= (int) $s['id'] ?>" data-name="<?= h($s['name']) ?>" data-held="<?= (int) $s['held'] ?>">
<?php foreach ($s['parcels'] as $p): $w = $d['facts'][$p['module'] . ':' . $p['id']]['w'] ?? ''; ?>
<div class="mx-row rk-w"><button type="button" class="rk-cb" data-rk-tick="<?= h($p['module'] . ':' . $p['id']) ?>" data-trk="<?= h($p['trk']) ?>" aria-pressed="<?= $p['scanned'] ? 'true' : 'false' ?>" aria-label="I have <?= h($p['trk']) ?>"<?= $d['scanReady'] ? '' : ' disabled' ?>><span class="dp-cb<?= $p['scanned'] ? ' on' : '' ?>"><i class="ic ic-sm i-check" aria-hidden="true"></i></span></button><span class="mx-rm"><b class="mono"><?= h($p['trk']) ?></b><small><?= h(implode(' · ', array_filter([rk_who($s), $w]))) ?></small></span><span class="mx-rr"><span class="sl-pill <?= $p['scanned'] ? 'delivered' : 'plain' ?>" data-rk-pill><?= $p['scanned'] ? 'Ticked' : 'To check' ?></span></span></div>
<?php endforeach; ?>
<?php if ($s['held']): ?><a class="mx-row rk-w" href="<?= h(rk_url('hold', $s['key'])) ?>"><span class="mx-li"><i class="ic i-lock" aria-hidden="true"></i></span><span class="mx-rm"><b>Accounts has a hold on this job</b><small>Leave it at the desk until they clear it</small></span><?= rk_ch() ?></a><?php endif; ?>
</section>
<?php endforeach; ?>
<div class="mx-ban bad" style="margin-top:12px" data-rk-err role="alert" hidden><i class="ic ic-sm i-alert" aria-hidden="true"></i><span></span></div>
<div class="mx-btns" style="margin-top:12px"><button type="button" class="mx-btn" data-rk-take disabled>Tick your parcels</button><a class="mx-btn sec" href="<?= h(sl_route('RiderChat')) ?>">Tell dispatch</a></div>
</div>
<p class="mx-note">Check the label and the box before you tick it. Something wrong? Tell dispatch first. From here you are responsible until each customer or the hub has the parcel.</p>
</main>
