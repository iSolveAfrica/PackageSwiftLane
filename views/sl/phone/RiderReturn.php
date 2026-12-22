<?php
/**
 * M-RReturn: parcels of failed stops that are still with me. Real reasons from the delivery events and tracking notes.
 * Left out: desk hours, minutes to the hub and "hand over at the desk" with a desk scan. There is no such record.
 */
include __DIR__ . '/_rk.php';
if (empty($d['isRider'])) { ro_notRider(true, 'Return to hub'); return; }
$back = $d['back'];
echo rk_top('Return to hub', $back ? $d['nBack'] . ' parcel' . ($d['nBack'] === 1 ? '' : 's') . ' with you' : '', sl_route('RiderQueue'));
if (!$back): ?>
<?= sl_phoneState('check', 'Nothing to take back', 'Parcels of a stop you could not finish are listed here until dispatch takes them over.', [['See my jobs', sl_route('RiderQueue')]], 'ok') ?>
</main>
<?php return; endif; ?>
<section class="mx-card v2-next"><div class="v2-nh"><span class="mx-li"><i class="ic i-warehouse" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($d['hub']['name']) ?></b><small>Take the parcels back to the desk here</small></span></div><a class="mx-btn" href="<?= h($d['hub']['nav']) ?>" target="_blank" rel="noopener"><i class="ic ic-sm i-route" aria-hidden="true"></i>Start directions</a></section>
<div class="mx-sec"><h2>Going back</h2></div>
<section class="mx-card mx-list">
<?php foreach ($back as $b): foreach ($b['s']['parcels'] as $p): $w = $d['facts'][$p['module'] . ':' . $p['id']]['w'] ?? ''; ?>
<a class="mx-row rk-w" href="<?= h($b['s']['open']) ?>"><span class="mx-li"><i class="ic i-<?= $p['module'] === 'sea' ? 'ship' : 'box' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b class="mono"><?= h($p['trk']) ?></b><small><?= h(implode(' · ', array_filter([$b['why'], $w]))) ?></small><small><?= h(implode(' · ', array_filter([rk_who($b['s']), $b['at'] !== '' ? rk_when($b['at']) : '']))) ?></small></span><span class="mx-rr"><?= rk_pill('onway', 'With you') ?></span></a>
<?php endforeach; if (!$b['s']['parcels']): ?><a class="mx-row rk-w" href="<?= h($b['s']['open']) ?>"><span class="mx-li"><i class="ic i-box" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($b['s']['ref'] . ' · ' . $b['s']['nTxt']) ?></b><small><?= h($b['why']) ?></small><small><?= h(implode(' · ', array_filter([rk_who($b['s']), $b['at'] !== '' ? rk_when($b['at']) : '']))) ?></small></span><span class="mx-rr"><?= rk_pill('onway', 'With you') ?></span></a><?php endif; endforeach; ?>
</section>
<div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span>Give them to the desk and tell dispatch. A parcel leaves this list when dispatch sends it out again or cancels the delivery.</span></div>
<div class="mx-btns"><?= rk_call($d['contacts'], 'Tell dispatch you are at the desk', '') ?><a class="mx-btn sec" href="<?= h(sl_route('RiderHome')) ?>">Back to today</a></div>
<p class="mx-note">You are responsible for these parcels until the desk has them.</p>
</main>
