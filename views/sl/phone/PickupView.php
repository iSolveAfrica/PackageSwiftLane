<?php
/**
 * M-CPickupView: one pickup request (pickup_view.php?id=N). Data: sl_pickupViewData() (views/sl/data/pickup_view.php).
 * Cancelling posts reason + id to ajax/sl/pickup_ajax.php op=cancel (the web dialog's fields); customers can cancel only
 * while the pickup is requested, as the endpoint enforces. The code card shows only when a live pickup code exists.
 */
require_once __DIR__ . '/_cmore.php';
$slPhone['tab'] = 'Menu';
$dig = fn($p) => preg_replace('/\D/', '', (string) $p);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-cship.css')) ?>">
<?= sl_phoneTop(!empty($d['trk']) ? 'Pickup ' . $d['trk'] : 'Pickup', '', ['back' => $d['back'] ?? sl_route('Pickups')], sl_custMore('Pickup ' . (string) ($d['trk'] ?? ''), !empty($d['id']) ? [['icon' => 'message', 'label' => 'Ask about this pickup', 'href' => 'support.php?about=pickup:' . (int) $d['id']]] : [])) ?>
<main class="mx-body">
<?php if (!empty($d['missing'])): ?>
<?= sl_mxEmpty('truck', 'Pickup not found', 'It may belong to another account or was removed.', 'My pickups', sl_route('Pickups')) ?>
</main>
<?php return; endif; ?>
<section class="b2-hd"><div class="b2-hdt"><span class="mx-rm"><small>Pickup</small><b><?= h($d['trk']) ?></b></span><span class="b2-st <?= h($d['hd']) ?>"><?= h($d['st']) ?></span></div>
<div class="b2-rt"><i class="ic ic-sm i-route" aria-hidden="true"></i> <?= h(trim(($d['area'] !== '' ? $d['area'] : $d['addr']) . ($d['hub'] !== '' ? ' → ' . $d['hub'] : ''))) ?></div>
<ol class="b2-sp"><?php foreach ($d['steps'] as $s): ?><li class="<?= h($s['cls']) ?>"><i aria-hidden="true"><?= $s['cls'] === 'done' ? '<i class="ic ic-sm i-check" aria-hidden="true"></i>' : '' ?></i><b><?= h($s['label']) ?></b><small><?= h($s['when']) ?></small></li><?php endforeach; ?></ol>
</section>
<?php if ($d['cancelled']): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>This pickup was not collected<?= $d['cancelNote'] !== '' ? ': ' . h($d['cancelNote']) : '' ?>.</span></div><?php endif; ?>
<?php if ($d['driver']): $r = $d['driver']; ?>
<section class="b2-rd"><span class="mx-ava"><?= h($r['ini']) ?></span><span class="mx-rm"><b><?= h($r['name']) ?></b><small>Your rider<?= $r['veh'] !== '' ? ' · ' . h($r['veh']) : '' ?></small></span><a class="b2-chat" href="support.php?about=pickup:<?= (int) $d['id'] ?>" aria-label="Message about this pickup"><i class="ic ic-sm i-headset" aria-hidden="true"></i></a><?php if ($r['phone'] !== ''): ?><a class="b2-call" href="tel:<?= h($dig($r['phone'])) ?>" aria-label="Call <?= h($r['name']) ?>"><i class="ic ic-sm i-phone" aria-hidden="true"></i></a><?php endif; ?></section>
<?php endif; ?>
<?= sl_mxSec('Details') ?>
<section class="mx-card mx-kv">
<div><span><i class="ic ic-sm i-pin" aria-hidden="true"></i>Collect from</span><b><?= h($d['addr']) ?></b></div>
<div><span><i class="ic ic-sm i-info" aria-hidden="true"></i>Contact</span><b><?= h(trim($d['contact'] . ($d['phone'] !== '' ? ' · ' . $d['phone'] : ''))) ?></b></div>
<div><span><i class="ic ic-sm i-calendar" aria-hidden="true"></i>Date</span><b><?= h($d['date']) ?></b></div>
<div><span><i class="ic ic-sm i-clock" aria-hidden="true"></i>Window</span><b><?= h($d['win']) ?></b></div>
<div><span><i class="ic ic-sm i-info" aria-hidden="true"></i>Repeat</span><b><?= h($d['repeat']) ?></b></div>
<?php if ($d['notes'] !== ''): ?><div><span><i class="ic ic-sm i-wheel" aria-hidden="true"></i>Notes for rider</span><b><?= h($d['notes']) ?></b></div><?php endif; ?>
</section>
<?= sl_mxSec('Parcels' . ($d['nItems'] > 0 ? ' · ' . sl_num($d['nItems']) : '')) ?>
<?php if ($d['items']): ?>
<section class="mx-card mx-list"><?php foreach ($d['items'] as $it): ?><div class="mx-row"><span class="mx-li"><i class="ic i-box" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($it['desc'] !== '' ? $it['desc'] : 'Parcel') ?></b><small>Qty <?= h($it['qty']) ?><?= $it['kg'] !== '' ? ' · ' . h($it['kg']) : '' ?></small></span></div><?php endforeach; ?></section>
<?php else: ?><?= sl_mxEmpty('box', 'No parcel details', $d['kg'] !== '' ? 'About ' . $d['kg'] . ' in all.' : 'The rider records the parcels at collection.') ?><?php endif; ?>
<?php if ($d['code']): $c = $d['code']; $digits = preg_split('//u', preg_replace('/\D/', '', $c['code']), -1, PREG_SPLIT_NO_EMPTY); ?>
<section class="b2-cc"><div class="b2-cch"><b>Pickup code</b><span class="b2-st ok">Ready to show</span><button type="button" class="b2-cpy" aria-label="Copy code" data-sl-copy="<?= h($c['code']) ?>"><i class="ic ic-sm i-copy" aria-hidden="true"></i></button></div>
<div class="b2-cch"><div class="b2-code" aria-label="Code <?= h($c['code']) ?>"><?php foreach ($digits as $i => $g): ?><?= $i === 3 ? '<i aria-hidden="true"></i>' : '' ?><span><?= h($g) ?></span><?php endforeach; ?></div></div>
<div class="b2-ccf"><span>Give it to the rider when they collect. The pickup cannot be marked done without it.</span></div></section>
<?php endif; ?>
<div class="b2-row2"><?php if ($d['canLabel']): ?><a class="b2-gh" href="shipping_label.php?id=<?= (int) $d['id'] ?>"><i class="ic ic-sm i-print" aria-hidden="true"></i>Print label</a><?php endif; ?><?php if ($d['canReceipt']): ?><a class="b2-gh" href="print_invoice_package.php?type=air&amp;id=<?= (int) $d['id'] ?>" target="_blank" rel="noopener"><i class="ic ic-sm i-receipt" aria-hidden="true"></i>Invoice</a><?php endif; ?></div>
<?php if ($d['canCancel']): ?>
<button type="button" class="b2-gh b2-bad" data-sheet="cancel" aria-haspopup="dialog"><i class="ic ic-sm i-x" aria-hidden="true"></i>Cancel pickup</button>
<p class="mx-note">You can cancel while a pickup is requested. Once it is scheduled, contact support instead.</p>
<?php ob_start(); ?><form class="v2-shb" data-sl-form action="ajax/sl/pickup_ajax.php" method="post" id="pkv-cancel"><input type="hidden" name="op" value="cancel"><input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
<label class="mx-f"><small>Reason</small><input type="hidden" name="reason" value="I will drop it at the hub myself" data-pkv-reason><select class="mx-in mx-inp" name="reason_pick" required data-pkv-pick><option value="I will drop it at the hub myself">I will drop it at the hub myself</option><option value="Not ready yet, I will book again">Not ready yet, I will book again</option><option value="Booked by mistake">Booked by mistake</option><option value="Other">Other</option></select></label>
<label class="mx-f"><small>Anything else? (optional)</small><input class="mx-in mx-inp" name="note" placeholder="Add a note for the team" maxlength="300"></label>
<button type="submit" class="b2-redb"><i class="ic ic-sm i-x" aria-hidden="true"></i>Cancel pickup</button><button type="button" class="b2-gh" data-sheet-close>Keep pickup</button></form><?php sl_phoneSheet('cancel', 'Cancel ' . $d['trk'] . '?', '<div class="v2-shb"><p class="mx-note">No rider will come. You can book again any time.</p></div>' . (string) ob_get_clean()); ?>
<?php elseif (in_array($d['stage'], ['scheduled', 'collected'], true)): ?>
<p class="mx-note">This pickup is already <?= h(strtolower($d['st'])) ?>. To change or cancel it, <a class="mx-lnk" href="support.php?about=pickup:<?= (int) $d['id'] ?>">contact support</a>.</p>
<?php endif; ?>
</main>
<script>
(function () {
  // the sheet is printed at the end of the page, so listen from the document
  // the endpoint takes one "reason": the chosen reason plus the optional note
  document.addEventListener('submit', function (e) { var f = e.target; if (f.id !== 'pkv-cancel') return; var n = f.querySelector('[name=note]').value.trim(), p = f.querySelector('[data-pkv-pick]').value; f.querySelector('[data-pkv-reason]').value = p + (n ? ' — ' + n : ''); }, true);
  document.addEventListener('sl:done', function (e) { if (e.target.id === 'pkv-cancel' && e.detail && e.detail.success === true) setTimeout(function () { location.href = <?= json_encode(sl_route('Pickups')) ?>; }, 400); });
})();
</script>
