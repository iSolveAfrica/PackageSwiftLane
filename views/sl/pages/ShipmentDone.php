<?php
/** Shipment created (design: M-CShipDone), the web page. Data: sl_shipmentDoneData() (views/sl/data/shipment_done.php). */
if (!isset($d)) { $d = []; }
$lines = (array) ($d['lines'] ?? []);
?>
<div class="mxp wide">
  <?= sl_mxHead('Shipment created', !empty($d['track']) ? $d['track'] : '', sl_route('MyParcels')) ?>
  <?php if (!empty($d['missing'])): ?>
    <?= sl_mxEmpty('box', 'We could not find that shipment', 'It may belong to another account or was removed.', 'My parcels', sl_route('MyParcels')) ?>
  </div>
  <?php return; endif; ?>
  <div class="mxp-grid">
    <div class="mxp-col">
      <section class="b1-ok"><span><i class="ic i-check" aria-hidden="true"></i></span><small>Shipment created</small><b class="mono"><?= h($d['track']) ?></b><small><?= h(trim($d['service'] . ($d['route'] !== '' ? ' · ' . $d['route'] : ''))) ?><br><?= $d['weighed'] ? 'Weighed at ' . h($d['kg']) : 'Final price confirmed when weighed' ?></small></section>
      <?php if (!empty($d['canLabel'])): ?>
      <section class="b1-card"><b style="font-size:15px">Print a label for the box</b>
        <div class="mx-two"><a class="mx-btn" href="<?= h($d['labelUrl']) ?>&size=46"><i class="ic ic-sm i-print" aria-hidden="true"></i>4 × 6 in label</a><a class="mx-btn sec" href="<?= h($d['labelUrl']) ?>&size=12"><i class="ic ic-sm i-print" aria-hidden="true"></i>1 × 2 in label</a></div></section>
      <?php endif; ?>
      <div class="b1-pair"><a class="b1-wht" href="courier_add_client.php"><i class="ic ic-sm i-plus" aria-hidden="true"></i>New shipment</a><a class="b1-amb" href="<?= h(sl_route('ShipmentDetail', ['id' => (int) $d['id']])) ?>">View shipment</a></div>
    </div>
    <div class="mxp-col">
      <?= sl_mxSec('Pricing summary') ?>
      <section class="mx-card mx-kv">
        <?php foreach ($lines as [$ic, $label, $val]): ?><div><span><i class="ic ic-sm i-<?= h($ic) ?>" aria-hidden="true"></i><?= h($label) ?></span><b><?= h($val) ?></b></div><?php endforeach; ?>
      </section>
      <?php if (!empty($d['prealert'])): $pa = $d['prealert']; ?>
      <div class="mx-ban ok"><i class="ic ic-sm i-link" aria-hidden="true"></i><span>Linked to your pre-alert PA-<?= (int) $pa['id'] ?><?= $pa['shop'] !== '' || $pa['tracking'] !== '' ? ' · ' . h(trim($pa['shop'] . ' ' . $pa['tracking'])) : '' ?>. We match it when the box arrives.</span></div>
      <?php endif; ?>
      <p class="mx-note">We message you when it reaches the warehouse, when it flies and when it is ready for you.</p>
    </div>
  </div>
</div>
