<?php /** One pickup request (design: M-CPickupView), web page. Data: sl_pickupViewData(). */
if (!isset($d)) { $d = []; }
?>
<div class="mxp wide">
  <?= sl_mxHead(!empty($d['trk']) ? 'Pickup ' . $d['trk'] : 'Pickup', !empty($d['st']) ? $d['st'] : '', $d['back'] ?? sl_route('Pickups')) ?>
  <?php if (!empty($d['missing'])): ?><?= sl_mxEmpty('truck', 'Pickup not found', 'It may belong to another account or was removed.', 'Pickups', sl_route('Pickups')) ?></div><?php return; endif; ?>
  <div class="mxp-grid">
    <div class="mxp-col">
      <section class="b2-hd"><div class="b2-hdt"><span class="mx-rm"><small>Pickup</small><b><?= h($d['trk']) ?></b></span><span class="b2-st <?= h($d['hd']) ?>"><?= h($d['st']) ?></span></div>
        <div class="b2-rt"><i class="ic ic-sm i-route" aria-hidden="true"></i> <?= h(trim(($d['area'] !== '' ? $d['area'] : $d['addr']) . ($d['hub'] !== '' ? ' → ' . $d['hub'] : ''))) ?></div>
        <ol class="b2-sp"><?php foreach ($d['steps'] as $s): ?><li class="<?= h($s['cls']) ?>"><i aria-hidden="true"><?= $s['cls'] === 'done' ? '<i class="ic ic-sm i-check" aria-hidden="true"></i>' : '' ?></i><b><?= h($s['label']) ?></b><small><?= h($s['when']) ?></small></li><?php endforeach; ?></ol></section>
      <?php if ($d['driver']): $r = $d['driver']; ?><section class="b2-rd"><span class="mx-ava"><?= h($r['ini']) ?></span><span class="mx-rm"><b><?= h($r['name']) ?></b><small>Rider<?= $r['veh'] !== '' ? ' · ' . h($r['veh']) : '' ?></small></span><?php if ($r['phone'] !== ''): ?><a class="b2-call" href="tel:<?= h(preg_replace('/\D/', '', $r['phone'])) ?>" aria-label="Call"><i class="ic ic-sm i-phone" aria-hidden="true"></i></a><?php endif; ?></section><?php endif; ?>
      <?= sl_mxSec('Details') ?>
      <section class="mx-card mx-kv">
        <div><span><i class="ic ic-sm i-pin" aria-hidden="true"></i>Collect from</span><b><?= h($d['addr']) ?></b></div>
        <div><span><i class="ic ic-sm i-info" aria-hidden="true"></i>Contact</span><b><?= h(trim($d['contact'] . ($d['phone'] !== '' ? ' · ' . $d['phone'] : ''))) ?></b></div>
        <div><span><i class="ic ic-sm i-calendar" aria-hidden="true"></i>Date</span><b><?= h($d['date']) ?></b></div>
        <div><span><i class="ic ic-sm i-clock" aria-hidden="true"></i>Window</span><b><?= h($d['win']) ?></b></div>
        <div><span><i class="ic ic-sm i-info" aria-hidden="true"></i>Repeat</span><b><?= h($d['repeat']) ?></b></div>
        <?php if ($d['notes'] !== ''): ?><div><span><i class="ic ic-sm i-wheel" aria-hidden="true"></i>Notes for rider</span><b><?= h($d['notes']) ?></b></div><?php endif; ?>
      </section>
    </div>
    <div class="mxp-col">
      <?= sl_mxSec('Parcels · ' . sl_num($d['nItems'])) ?>
      <?php if ($d['items']): ?><section class="mx-card mx-list"><?php foreach ($d['items'] as $it): ?><div class="mx-row"><span class="mx-li"><i class="ic i-box" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($it['desc'] !== '' ? $it['desc'] : 'Parcel') ?></b><small>Qty <?= h($it['qty']) ?><?= $it['kg'] !== '' ? ' · ' . h($it['kg']) : '' ?></small></span></div><?php endforeach; ?></section>
      <?php else: ?><?= sl_mxEmpty('box', 'No parcel details', 'The rider records the parcels at collection.') ?><?php endif; ?>
      <div class="b2-row2"><?php if ($d['canLabel']): ?><a class="b2-gh" href="shipping_label.php?id=<?= (int) $d['id'] ?>"><i class="ic ic-sm i-print" aria-hidden="true"></i>Print label</a><?php endif; ?><?php if ($d['canReceipt']): ?><a class="b2-gh" href="print_invoice_package.php?type=air&amp;id=<?= (int) $d['id'] ?>" target="_blank" rel="noopener"><i class="ic ic-sm i-receipt" aria-hidden="true"></i>Invoice</a><?php endif; ?></div>
      <?php if ($d['canCancel']): ?>
      <form class="mx-card mx-form" data-sl-form action="ajax/sl/pickup_ajax.php" method="post"><input type="hidden" name="op" value="cancel"><input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
        <b>Cancel <?= h($d['trk']) ?>?</b>
        <label class="mx-f"><small>Reason</small><input class="mx-in mx-inp" name="reason" required placeholder="I will drop it at the hub myself"></label>
        <button type="submit" class="b2-redb"><i class="ic ic-sm i-x" aria-hidden="true"></i>Cancel pickup</button></form>
      <?php endif; ?>
    </div>
  </div>
</div>
