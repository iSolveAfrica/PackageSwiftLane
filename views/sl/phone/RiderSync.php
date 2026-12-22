<?php
/**
 * M-RSync: what the server has confirmed today and what it has not. The app never keeps a delivery, a code or a photo
 * on the phone to send later (assets/swiftlane/pwa/worker.js), so there is no upload queue to show: a stop is either
 * confirmed by the server or still open. Left out: upload progress, retry of a stored photo, "kept for 24 hours".
 */
$slPhone['tab'] = 'Proof';
include __DIR__ . '/_rk.php';
if (empty($d['isRider'])) { ro_notRider(true, 'Waiting to send'); return; }
echo rk_top('Waiting to send', 'Checked ' . date('H:i'), rk_url('proof'));
$n = count($d['wait']);
?>
<div class="mx-ban <?= $n ? 'warn' : 'ok' ?>" data-rk-net><i class="ic ic-sm i-<?= $n ? 'clock' : 'check' ?>" aria-hidden="true"></i><span><?= $n ? 'These stops are not delivered yet for the customer. They change when the server confirms.' : 'Nothing is waiting. The server has everything you sent.' ?></span></div>
<section class="mx-k c3"><?= sl_mxKpi('check', 'Sent', (string) count($d['done']), 'today', $d['done'] ? 'up' : '') ?><?= sl_mxKpi('clock', 'Open', (string) $n, 'on the way', $n ? 'warn' : '') ?><?= sl_mxKpi('flag', 'Failed', (string) count($d['reported']), 'reported today') ?></section>
<?php if ($n): ?><div class="mx-sec"><h2>Still open</h2></div>
<section class="mx-card mx-list"><?php foreach ($d['wait'] as $s): $to = $s['src'] === 'request' ? sl_route('DeliveryJob', ['id' => $s['id'], 'step' => 'proof']) : $s['open']; ?><a class="mx-row" href="<?= h($to) ?>"><span class="mx-li"><i class="ic i-box" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h(rk_who($s)) ?></b><small><?= h($s['ref'] . ' · ' . $s['nTxt']) ?></small></span><span class="mx-rr"><?= rk_pill('onway', 'Open') ?></span></a><?php endforeach; ?></section><?php endif; ?>
<?php if ($d['doneNew'] || $d['reported']): ?><div class="mx-sec"><h2>Confirmed today</h2></div>
<section class="mx-card mx-list"><?php foreach ($d['doneNew'] as $s): ?><a class="mx-row" href="<?= h($s['donePage']) ?>"><span class="mx-li"><i class="ic i-check" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h(rk_who($s)) ?></b><small><?= h($s['ref'] . (!in_array($s['atTxt'], ['', '00:00'], true) ? ' · confirmed ' . $s['atTxt'] : '')) ?></small></span><span class="mx-rr"><?= rk_pill('delivered', $s['pickup'] ? 'Collected' : 'Delivered') ?></span></a><?php endforeach; ?><?php foreach ($d['reported'] as $s): ?><a class="mx-row" href="<?= h(rk_url('return')) ?>"><span class="mx-li"><i class="ic i-flag" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h(rk_who($s)) ?></b><small><?= h($s['ref']) ?> · your report arrived</small></span><span class="mx-rr"><?= rk_pill('overdue', 'With dispatch') ?></span></a><?php endforeach; ?></section><?php endif; ?>
<div class="mx-btns"><button type="button" class="mx-btn" data-rk-again="Asking the server…"><i class="ic ic-sm i-refresh" aria-hidden="true"></i><span>Check again now</span></button></div>
<div class="mx-sec"><h2>Good to know</h2></div>
<section class="mx-card"><?= rk_note('image', 'Stay on the proof screen until it says delivered', 'If you lose signal, the photo is not kept. Send it again when you are connected.') ?><?= rk_note('lock', 'Codes are checked live', 'You can’t hand over without a connection') ?><?= rk_note('shield', 'Nothing is stored on this phone', 'Codes, photos and names stay with the server') ?></section>
</main>
