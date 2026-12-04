<?php /** Shipping label preview (design: M-CLabel), web page. Data: sl_shippingLabelData(). */
if (!isset($d)) { $d = []; }
$l = $d['label'] ?? null; $size = (string) ($d['size'] ?? '46'); $copies = (int) ($d['copies'] ?? 1);
?>
<div class="mxp wide">
  <?= sl_mxHead('Shipping label', $l ? $l['track'] : '', $d['back'] ?? sl_route('MyParcels')) ?>
  <?php if (!$l): ?><?= sl_mxEmpty('print', 'No label to show', 'Only your own shipments can be printed.', 'My parcels', sl_route('MyParcels')) ?></div><?php return; endif; ?>
  <div class="mxp-grid">
    <div class="mxp-col">
      <nav class="mx-seg" aria-label="Label size"><a class="<?= $size === '46' ? 'on' : '' ?>" href="<?= h(sl_url(['size' => '46'])) ?>">4 × 6 in</a><a class="<?= $size === '12' ? 'on' : '' ?>" href="<?= h(sl_url(['size' => '12'])) ?>">1 × 2 in</a></nav>
      <?php if ($size === '46'): ?>
      <section class="b1-lbl s46" aria-label="4 by 6 inch label preview">
        <div class="b1-lh"><span><?= h(mb_strtoupper($l['site'])) ?> · <?= h($l['mode']) ?></span><small>PIECE 1/<?= (int) $l['pieces'] ?></small></div>
        <div class="b1-lr"><div><small>Deliver to</small><b><?= h($l['name']) ?></b><?php if ($l['addr'] !== ''): ?><span><?= h($l['addr']) ?></span><?php endif; ?><span><?= h($l['to']) ?><?= $l['phone'] !== '' ? ' · ' . h($l['phone']) : '' ?></span></div><div><?= $d['qr'] ?></div></div>
        <div class="b1-lr"><div><small>From</small><span><?= h($l['sender'] !== '' ? $l['sender'] : $l['hub']) ?></span><span><?= h($l['hubAddr'] !== '' ? $l['hubAddr'] : $l['from']) ?></span></div><div style="flex-direction:column;gap:0"><small>Locker</small><b style="font-size:16px"><?= h($l['locker'] !== '' ? $l['locker'] : '—') ?></b></div></div>
        <div class="b1-lbc"><?= $d['bcBig'] ?><b><?= h($l['track']) ?></b></div>
        <div class="b1-lf"><span><?= h(mb_strtoupper($l['weight'] . ' · ' . $l['mode'])) ?></span><span><?= h($d['date']) ?></span></div>
      </section>
      <?php else: ?>
      <section class="b1-lbl s12" aria-label="1 by 2 inch label preview"><div class="b1-lbc"><?= $d['bcSmall'] ?><b style="font-size:12px"><?= h($l['track']) ?> · 1/<?= (int) $l['pieces'] ?></b></div><div class="b1-lq"><?= $d['qrSmall'] ?></div></section>
      <?php endif; ?>
    </div>
    <div class="mxp-col">
      <section class="b1-card" style="flex-direction:row;align-items:center"><div style="flex:1"><b style="font-size:15px;display:block">Copies</b><small class="mx-note">One for each box · <?= (int) $l['pieces'] ?> <?= $l['pieces'] === 1 ? 'box' : 'boxes' ?></small></div>
        <div class="b1-stp"><a href="<?= h(sl_url(['copies' => max(1, $copies - 1)])) ?>" aria-label="One less"><i class="ic i-minus" aria-hidden="true"></i></a><b><?= $copies ?></b><a href="<?= h(sl_url(['copies' => min(10, $copies + 1)])) ?>" aria-label="One more"><i class="ic i-plus" aria-hidden="true"></i></a></div></section>
      <div class="mx-btns"><a class="mx-btn" href="<?= h($d['printUrl']) ?>" target="_blank" rel="noopener"><i class="ic ic-sm i-print" aria-hidden="true"></i>Print</a></div>
      <div class="b1-pair"><button type="button" class="b1-wht" data-mx-share="<?= h($d['printUrl']) ?>" data-title="Label <?= h($l['track']) ?>"><i class="ic ic-sm i-send" aria-hidden="true"></i>Share PDF</button><a class="b1-wht" href="<?= h($d['printUrl']) ?>" target="_blank" rel="noopener"><i class="ic ic-sm i-download" aria-hidden="true"></i>Save to PDF</a></div>
      <p class="mx-note">Only your own shipments can be printed. Tape the label flat on the biggest side of the box.</p>
    </div>
  </div>
</div>
