<?php
/**
 * M-CLabel: in-app label preview of one shipment (shipping_label.php). Data: sl_shippingLabelData(). Print opens the real
 * label document (print_label_ship.php, same id/size/copies); Share uses the phone's share sheet (data-mx-share, mx.js);
 * "Save to phone" opens the document to save it as PDF from the browser.
 */
require_once __DIR__ . '/_cmore.php';
require_once CDP_ROOT . '/helpers/sl_phone_tools.php';
$slPhone['tab'] = 'Parcels';
$l = $d['label'] ?? null;
$size = (string) ($d['size'] ?? '46');
$copies = (int) ($d['copies'] ?? 1);
$url = fn(array $p) => sl_url($p);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-cship.css')) ?>">
<?= sl_phoneTop('Shipping label', '', ['back' => $d['back'] ?? sl_route('MyParcels')], sl_phoneIcon('help', 'Get help', sl_phoneHelpUrl())) ?>
<main class="mx-body">
<?php if (!$l): ?>
<?= sl_mxEmpty('print', 'No label to show', 'Only your own shipments can be printed.', 'My parcels', sl_route('MyParcels')) ?>
</main>
<?php return; endif; ?>
<nav class="mx-seg" role="tablist" aria-label="Label size"><a role="tab" aria-selected="<?= $size === '46' ? 'true' : 'false' ?>" class="<?= $size === '46' ? 'on' : '' ?>" href="<?= h($url(['size' => '46'])) ?>">4 × 6 in</a><a role="tab" aria-selected="<?= $size === '12' ? 'true' : 'false' ?>" class="<?= $size === '12' ? 'on' : '' ?>" href="<?= h($url(['size' => '12'])) ?>">1 × 2 in</a></nav>
<?php if ($size === '46'): ?>
<section class="b1-lbl s46" aria-label="4 by 6 inch label preview">
<div class="b1-lh"><span><?= h(mb_strtoupper($l['site'])) ?> · <?= h($l['mode']) ?></span><small>PIECE 1/<?= (int) $l['pieces'] ?></small></div>
<div class="b1-lr"><div><small>Deliver to</small><b><?= h($l['name']) ?></b><?php if ($l['addr'] !== ''): ?><span><?= h($l['addr']) ?></span><?php endif; ?><span><?= h($l['to']) ?><?= $l['phone'] !== '' ? ' · ' . h($l['phone']) : '' ?></span></div><div><?= $d['qr'] ?></div></div>
<div class="b1-lr"><div><small>From</small><span><?= h($l['sender'] !== '' ? $l['sender'] : $l['hub']) ?></span><?php if ($l['from'] !== '' || $l['hubAddr'] !== ''): ?><span><?= h($l['hubAddr'] !== '' ? $l['hubAddr'] : $l['from']) ?></span><?php endif; ?></div><div style="flex-direction:column;gap:0"><small>Locker</small><b style="font-size:16px;white-space:nowrap"><?= h($l['locker'] !== '' ? $l['locker'] : '—') ?></b></div></div>
<div class="b1-lbc"><?= $d['bcBig'] ?><b><?= h($l['track']) ?></b></div>
<div class="b1-lf"><span><?= h(mb_strtoupper($l['weight'] . ' · ' . $l['mode'] . ($l['svc'] !== '' ? ' ' . $l['svc'] : ''))) ?></span><span><?= h($d['date']) ?></span></div>
</section>
<?php else: ?>
<p class="b1-cap" style="text-align:center">Small 1 × 2 in label</p>
<section class="b1-lbl s12" aria-label="1 by 2 inch label preview">
<div class="b1-lbc"><?= $d['bcSmall'] ?><b style="font-size:12px"><?= h($l['track']) ?> · 1/<?= (int) $l['pieces'] ?></b></div>
<div class="b1-lq"><?= $d['qrSmall'] ?></div>
</section>
<?php endif; ?>
<section class="b1-card" style="flex-direction:row;align-items:center"><div style="flex:1"><b style="font-size:15px;display:block">Copies</b><small class="mx-note">One for each box · <?= (int) $l['pieces'] ?> <?= $l['pieces'] === 1 ? 'box' : 'boxes' ?></small></div>
<div class="b1-stp"><a href="<?= h($url(['copies' => max(1, $copies - 1)])) ?>" aria-label="One less"<?= $copies <= 1 ? ' aria-disabled="true"' : '' ?>><i class="ic i-minus" aria-hidden="true"></i></a><b><?= $copies ?></b><a href="<?= h($url(['copies' => min(10, $copies + 1)])) ?>" aria-label="One more"><i class="ic i-plus" aria-hidden="true"></i></a></div></section>
<div class="mx-btns"><a class="mx-btn" href="<?= h($d['printUrl']) ?>" target="_blank" rel="noopener"><i class="ic ic-sm i-print" aria-hidden="true"></i>Print</a></div>
<div class="b1-pair"><button type="button" class="b1-wht" data-mx-share="<?= h($d['printUrl']) ?>" data-title="Label <?= h($l['track']) ?>" data-text="Shipping label <?= h($l['track']) ?>"><i class="ic ic-sm i-send" aria-hidden="true"></i>Share PDF</button><a class="b1-wht" href="<?= h($d['printUrl']) ?>" target="_blank" rel="noopener" download><i class="ic ic-sm i-download" aria-hidden="true"></i>Save to phone</a></div>
<p class="mx-note">Only your own shipments can be printed. Tape the label flat on the biggest side of the box.</p>
</main>
