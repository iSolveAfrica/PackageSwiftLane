<?php
/**
 * M-RHold: a parcel of my delivery that Accounts has not cleared. The rule is the one the server enforces when a
 * delivery starts or is handed over (DeliveryService::cleared()); the amount owed is never shown to a rider.
 * Left out: who placed the hold and when it was asked (neither is recorded).
 */
include __DIR__ . '/_rk.php';
if (empty($d['isRider'])) { ro_notRider(true, 'Parcel on hold'); return; }
$s = $d['stop'];
$held = $d['held'];
echo rk_top('Parcel on hold', $s ? $s['ref'] : '', $s ? ($s['state'] === 'new' ? $s['offer'] : $s['open']) : sl_route('RiderQueue'));
$heldRow = function (array $s, int $n): string {
    return '<a class="mx-row" href="' . h(rk_url('hold', $s['key'])) . '"><span class="mx-li"><i class="ic i-lock" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($s['name']) . '</b><small>' . h($s['ref'] . ' · ' . $n . ' of ' . $s['nTxt']) . '</small></span><span class="mx-rr">' . rk_pill('overdue', 'On hold') . '</span></a>';
};
if (!$s): ?>
<?php if ($d['asked']): ?><?= sl_phoneState('box', 'This job is not on your list', 'It was finished or dispatch moved it to someone else.') ?>
<?php elseif (!$d['others']): ?><?= sl_phoneState('check', 'Nothing is on hold', 'Accounts has cleared every parcel on your open deliveries.', [['See my jobs', sl_route('RiderQueue')]], 'ok') ?><?php endif; ?>
<?php if ($d['others']): ?><div class="mx-sec"><h2>On hold now</h2></div><section class="mx-card mx-list"><?php foreach ($d['others'] as [$o, $n]) echo $heldRow($o, $n); ?></section>
<?php elseif ($d['asked']): ?><div class="mx-btns"><a class="mx-btn" href="<?= h(sl_route('RiderQueue')) ?>">See my jobs</a></div><?php endif; ?>
</main>
<?php return; endif;
$list = $held ?: $s['parcels'];
$trk = implode(', ', array_slice(array_column($list, 'trk'), 0, 3)) . (count($list) > 3 ? ' and ' . (count($list) - 3) . ' more' : '');
$phone = rk_mask($s['phone']);
?>
<?php if ($held): ?>
<?= sl_phoneState('lock', $s['state'] === 'active' ? 'Don’t hand this over yet' : 'Don’t take this out yet', 'Accounts has not cleared ' . $trk . '. ' . ($s['state'] === 'active' ? 'Keep the parcel with you.' : 'The delivery cannot start until they do.'), [], 'wait') ?>
<?php else: ?>
<?= sl_phoneState('check', 'No hold on this delivery', $s['state'] === 'active' ? 'You can hand it over.' : 'Accounts has cleared every parcel.', [], 'ok') ?>
<?php endif; ?>
<section class="mx-card mx-kv">
  <div><span><i class="ic ic-sm i-user" aria-hidden="true"></i>Customer</span><b><?= h($s['name'] . ($phone !== '' ? ' · ' . $phone : '')) ?></b></div>
<?php foreach ($list as $p): $w = $d['facts'][$p['module'] . ':' . $p['id']]['w'] ?? ''; ?>  <div><span><i class="ic ic-sm i-box" aria-hidden="true"></i>Parcel</span><b><?= h($p['trk'] . ($w !== '' ? ' · ' . $w : '')) ?></b></div>
<?php endforeach; ?>
<?php if ($held): ?>  <div><span><i class="ic ic-sm i-shield" aria-hidden="true"></i>Who can release it</span><b>Accounts</b></div><?php endif; ?>
<?php if (!$held && $d['clearedAt'] !== ''): ?>  <div><span><i class="ic ic-sm i-check" aria-hidden="true"></i>Cleared</span><b><?= h(rk_when($d['clearedAt'])) ?></b></div><?php endif; ?>
  <div><span><i class="ic ic-sm i-clock" aria-hidden="true"></i>Checked</span><b><?= h(date('H:i')) ?></b></div>
</section>
<?php if ($held): ?>
<div class="mx-btns"><button type="button" class="mx-btn" data-rk-again="Asking the server…"><i class="ic ic-sm i-refresh" aria-hidden="true"></i><span>Check again</span></button><?= rk_call($d['contacts'], 'Call the office for Accounts') ?></div>
<div class="mx-sec"><h2>While you wait</h2></div>
<section class="mx-card mx-list"><?= sl_mxRow('route', 'Do another stop first', count($d['open']) > 1 ? (count($d['open']) - 1) . ' more on your list' : 'See your list', rk_ch(), sl_route('RiderQueue')) ?><?php if ($s['state'] === 'active'): ?><?= sl_mxRow('reply', 'Take it back to the hub', 'Report the stop first, so dispatch knows', rk_ch(), rk_url('issue', $s['key'])) ?><?php endif; ?></section>
<p class="mx-note">The amount is private. Ask the customer to contact Accounts.</p>
<?php else: ?>
<div class="mx-btns"><?php if ($s['state'] === 'active' && $s['src'] === 'request'): ?><a class="mx-btn" href="<?= h(sl_route('DeliveryJob', ['id' => $s['id'], 'step' => 'proof'])) ?>">Continue to proof</a><?php else: ?><a class="mx-btn" href="<?= h($s['href']) ?>">Open the job</a><?php endif; ?></div>
<?php endif; ?>
<?php if ($d['others']): ?><div class="mx-sec"><h2>Also on hold</h2></div><section class="mx-card mx-list"><?php foreach ($d['others'] as [$o, $n]) echo $heldRow($o, $n); ?></section><?php endif; ?>
</main>
