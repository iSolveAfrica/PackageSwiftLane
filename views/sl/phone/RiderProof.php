<?php
/**
 * M-RProof as the "Proof" place of the bottom bar: the next stop's proof step on top, then my recent proofs. The
 * handover itself (code, photo, name) stays on delivery_job.php?step=proof. Left out: signature, cash change and GPS
 * stamp, which the system does not record.
 */
$slPhone['tab'] = 'Proof';
include __DIR__ . '/_rk.php';
if (empty($d['isRider'])) { ro_notRider(true, 'Proof of delivery'); return; }
$s = $d['nextProof'];
echo rk_top('Proof of delivery', $s ? implode(' · ', array_unique([$s['ref'], $s['name']])) : '', sl_route('RiderHome'), [['icon' => 'reply', 'label' => 'Return to hub', 'href' => rk_url('return')]]);
$proofUrl = fn($s) => $s['src'] === 'request' ? sl_route('DeliveryJob', ['id' => $s['id'], 'step' => 'proof']) : $s['open'];
if ($s): $steps = $s['src'] === 'request' ? ['Code', 'Photo', 'Confirm'] : ['Name', 'Photo', 'Confirm']; ?>
<section class="mx-card v2-next"><div class="v2-nh"><span class="mx-li"><i class="ic i-pin" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h(rk_who($s)) ?></b><small><?= h(implode(' · ', array_filter([$s['addr'], $s['nTxt']]))) ?></small></span><?= rk_pill($d['proofHeld'] ? 'overdue' : 'onway', $d['proofHeld'] ? 'On hold' : 'Next') ?></div>
<?php if ($d['proofHeld']): ?><a class="mx-btn" href="<?= h(rk_url('hold', $s['key'])) ?>"><i class="ic ic-sm i-lock" aria-hidden="true"></i>See the hold</a>
<?php else: ?><ol class="rb-steps ro-s3" aria-label="What you need"><?php foreach ($steps as $i => $x): ?><li<?= $i === 0 ? ' class="cur"' : '' ?>><i><?= $i + 1 ?></i><span><?= $x ?></span></li><?php endforeach; ?></ol>
<a class="mx-btn" href="<?= h($proofUrl($s)) ?>"><i class="ic ic-sm i-image" aria-hidden="true"></i>Start the proof</a><?php endif; ?>
<a class="mx-btn sec" href="<?= h(rk_url('issue', $s['key'])) ?>">Customer not home</a></section>
<?php else: ?>
<?= sl_phoneState('image', 'No proof to give now', $d['new'] ? 'Start a delivery first. Its proof step then waits here.' : 'When a delivery is on the way, its proof step waits here.', [['See my jobs', sl_route('RiderQueue')]]) ?>
<?php endif; ?>
<?php if ($d['alsoReady']): ?><div class="mx-sec"><h2>Also on the way</h2></div>
<section class="mx-card mx-list"><?php foreach (array_slice($d['alsoReady'], 0, 5) as $x): ?><?= sl_mxRow('truck', rk_who($x), implode(' · ', array_filter([$x['ref'], $x['nTxt']])), rk_ch(), $proofUrl($x)) ?><?php endforeach; ?></section>
<?php if (count($d['alsoReady']) > 5): ?><div class="mx-btns"><a class="mx-btn sec" href="<?= h(sl_route('RiderQueue')) ?>">See all <?= count($d['alsoReady']) ?></a></div><?php endif; endif; ?>
<section class="mx-k c3"><?= sl_mxKpi('check', 'Today', (string) $d['pk']['today'], 'proofs', $d['pk']['today'] ? 'up' : '') ?><?= sl_mxKpi('calendar', 'Week', (string) $d['pk']['week'], 'since Monday') ?><?= sl_mxKpi('image', 'Photos', (string) $d['pk']['photo'], 'of ' . count($d['proofs']) . ' in 30 days') ?></section>
<div class="mx-sec"><h2>My recent proofs</h2><small>30 days</small></div>
<?php if ($d['proofs']): ?>
<?php if (count($d['proofs']) > 6): ?><label class="ro-find"><i class="ic ic-sm i-search" aria-hidden="true"></i><input type="search" data-v2-filter="#rk-proofs" data-v2-none="#rk-none" aria-label="Find a proof" placeholder="Name or number" autocomplete="off"></label><?php endif; ?>
<section class="mx-card mx-list" id="rk-proofs"><?php foreach ($d['proofs'] as $p): $has = !in_array($p['photo'], ['', 'missing'], true); ?><a class="mx-row rk-w" data-v2-item="<?= h($p['ref'] . ' ' . $p['name']) ?>" href="<?= h(sl_route('RiderDone', ['id' => $p['key']])) ?>"><?php if ($has): ?><img class="rk-th" src="<?= h($p['photo']) ?>" alt="" loading="lazy"><?php else: ?><span class="mx-li"><i class="ic i-<?= $p['photo'] === '' ? 'user' : 'image' ?>" aria-hidden="true"></i></span><?php endif; ?><span class="mx-rm"><b><?= h($p['name'] ?: $p['ref']) ?></b><small><?= h($p['ref'] . ' · ' . rk_when($p['at'])) ?></small></span><span class="mx-rr"><?= $p['photo'] === '' ? rk_pill('plain', 'Name only') : ($has ? rk_pill('delivered', 'Photo') : rk_pill('pending', 'Photo not found')) ?></span></a><?php endforeach; ?></section>
<div id="rk-none" hidden><?= sl_mxEmpty('search', 'Nothing matches', 'Try another name or number.') ?></div>
<?php else: ?><?= sl_mxEmpty('image', 'No proof in the last 30 days', 'Each delivery you finish is kept here with its photo and time.') ?><?php endif; ?>
<div class="mx-sec"><h2>Uploads</h2></div>
<section class="mx-card mx-list"><?= sl_mxRow('upload', 'Waiting to send', 'See what the server has confirmed', rk_ch(), rk_url('sync')) ?><?php if ($d['failed']): ?><?= sl_mxRow('reply', 'Return to hub', 'Parcels you could not deliver', rk_ch(), rk_url('return')) ?><?php endif; ?></section>
</main>
