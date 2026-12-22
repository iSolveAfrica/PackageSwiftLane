<?php
/**
 * M-CShipDone: "Shipment created" (courier_add_client.php?done=ID). Data: views/sl/data/shipment_done.php
 * sl_shipmentDoneData() — the shipment just saved by the add form, its pricing lines and the pre-alert it came from.
 * The label size toggle only changes where "Print label" goes (shipping_label.php?size=46|12).
 */
require_once __DIR__ . '/_cmore.php';
$slPhone['tab'] = 'Parcels';
$lines = (array) ($d['lines'] ?? []);
$size = (string) ($d['labelSize'] ?? '46');
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-cship.css')) ?>">
<?= sl_phoneTop('Shipment created', '', ['back' => sl_route('MyParcels')], sl_phoneIcon('help', 'Get help', 'support.php')) ?>
<main class="mx-body">
<?php if (!empty($d['missing'])): ?>
<?= sl_mxEmpty('box', 'We could not find that shipment', 'It may belong to another account or was removed.', 'My parcels', sl_route('MyParcels')) ?>
</main>
<?php return; endif; ?>
<section class="b1-ok"><span><i class="ic i-check" aria-hidden="true"></i></span><small>Shipment created</small><b class="mono"><?= h($d['track']) ?></b><small><?= h(trim($d['service'] . ($d['route'] !== '' ? ' · ' . $d['route'] : ''))) ?><br><?= $d['weighed'] ? 'Weighed at ' . h($d['kg']) : 'Final price confirmed when weighed' ?></small></section>
<?php if (!empty($d['canLabel'])): ?>
<section class="b1-card" data-mx-scope><b style="font-size:15px">Print a label for the box</b>
<div class="mx-seg" role="tablist" data-sd-sizes><button type="button" role="tab" aria-selected="<?= $size === '46' ? 'true' : 'false' ?>" class="<?= $size === '46' ? 'on' : '' ?>" data-size="46">4 × 6 in</button><button type="button" role="tab" aria-selected="<?= $size === '12' ? 'true' : 'false' ?>" class="<?= $size === '12' ? 'on' : '' ?>" data-size="12">1 × 2 in</button></div>
<a class="mx-btn" href="<?= h($d['labelUrl'] . '&size=' . $size) ?>" data-sd-label data-base="<?= h($d['labelUrl']) ?>"><i class="ic ic-sm i-print" aria-hidden="true"></i>Print label</a></section>
<?php endif; ?>
<div class="b1-pair"><a class="b1-wht" href="courier_add_client.php"><i class="ic ic-sm i-plus" aria-hidden="true"></i>New shipment</a><a class="b1-amb" href="<?= h(sl_route('ShipmentDetail', ['id' => (int) $d['id']])) ?>">View shipment</a></div>
<?= sl_mxSec('Pricing summary') ?>
<section class="mx-card mx-kv">
<?php foreach ($lines as [$ic, $label, $val]): ?><div><span><i class="ic ic-sm i-<?= h($ic) ?>" aria-hidden="true"></i><?= h($label) ?></span><b><?= h($val) ?></b></div><?php endforeach; ?>
</section>
<?php if (!empty($d['prealert'])): $pa = $d['prealert']; ?>
<div class="mx-ban ok"><i class="ic ic-sm i-link" aria-hidden="true"></i><span>Linked to your pre-alert PA-<?= (int) $pa['id'] ?><?= $pa['shop'] !== '' || $pa['tracking'] !== '' ? ' · ' . h(trim($pa['shop'] . ' ' . $pa['tracking'])) : '' ?>. We match it when the box arrives.</span></div>
<?php endif; ?>
<p class="mx-note">We message you when it reaches the warehouse, when it flies and when it is ready for you.</p>
</main>
<script>
(function () {
  var seg = document.querySelector('[data-sd-sizes]'), a = document.querySelector('[data-sd-label]');
  if (!seg || !a) return;
  seg.addEventListener('click', function (e) {
    var b = e.target.closest('[data-size]'); if (!b) return;
    seg.querySelectorAll('[data-size]').forEach(function (x) { var on = x === b; x.classList.toggle('on', on); x.setAttribute('aria-selected', String(on)); });
    a.href = a.getAttribute('data-base') + '&size=' + b.getAttribute('data-size');
  });
})();
</script>
