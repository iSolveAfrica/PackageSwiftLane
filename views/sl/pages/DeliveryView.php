<?php /** One finished delivery (design: M-CDelivView), web page. Data: sl_deliveryViewData(). */
if (!isset($d)) { $d = []; }
$r = $d['request'] ?? null; $money = $d['money'] ?? fn($c) => (string) $c; $b = (array) ($d['breakdown'] ?? []);
?>
<div class="mxp wide">
  <?= sl_mxHead($r ? 'Delivery ' . $d['ref'] : 'Delivery', $r ? $d['st'] : '', 'my_deliveries.php') ?>
  <?php if (!$r): ?><?= sl_mxEmpty('truck', 'We could not find that delivery', 'It may have been removed or belongs to another account.', 'My deliveries', 'my_deliveries.php') ?></div><?php return; endif; ?>
  <div class="mxp-grid">
    <div class="mxp-col">
      <section class="b2-hd"><div class="b2-hdt"><span class="mx-rm"><small><?= h($r->completed_at ? 'Delivered ' . sl_date($r->completed_at, 'D j M · H:i') : $d['st']) ?></small><b><?= h($d['ref']) ?></b></span><span class="b2-st <?= h($d['cls']) ?>"><?= h($d['st']) ?></span></div>
        <div class="b2-rt"><i class="ic ic-sm i-route" aria-hidden="true"></i> <?= h($r->address) ?> · <?= h($d['km']) ?> km by road · <a class="mx-lnk" href="<?= h($d['mapUrl']) ?>" target="_blank" rel="noopener">Navigate</a></div></section>
      <?= sl_mxSec('Contact') ?>
      <section class="mx-card mx-kv"><div><span>Contact</span><b><?= h($r->contact_name) ?></b></div><div><span>Phone</span><b><?= h($r->contact_phone) ?></b></div><?php if ($d['rider']): ?><div><span>Rider</span><b><?= h($d['rider']['name']) ?></b></div><?php endif; ?></section>
      <?php if ($r->state === 'delivered'): ?>
      <?= sl_mxSec('Proof of delivery') ?>
      <section class="mx-card mx-kv"><div><span>Received by</span><b><?= h($r->receiver_name ?: '—') ?></b></div><div><span>Code checked</span><b><?= !empty($d['codeInfo']['verified']) ? 'Pickup code matched' : 'No code on file' ?></b></div><?php if ($d['proofUrl'] !== ''): ?><div><span>Photo</span><b><a class="mx-lnk" href="<?= h($d['proofUrl']) ?>" target="_blank" rel="noopener">Open the door photo</a></b></div><?php endif; ?></section>
      <?php endif; ?>
      <?= sl_mxSec('History') ?>
      <section class="mx-card"><ol class="b2-tl"><?php foreach ($d['history'] as $hh): ?><li class="done"><i aria-hidden="true"><i class="ic ic-sm i-<?= h($hh['ic']) ?>" aria-hidden="true"></i></i><div><b><?= h($hh['t']) ?></b><small><?= h($hh['when']) ?></small></div><?php if ($hh['em'] !== ''): ?><em><?= h($hh['em']) ?></em><?php endif; ?></li><?php endforeach; ?></ol></section>
    </div>
    <div class="mxp-col">
      <?= sl_mxSec('Fee breakdown') ?>
      <section class="mx-card b2-ml">
        <?php if ((int) ($b['base_cents'] ?? 0) > 0): ?><div><span>Base fee</span><em><?= h($money((int) $b['base_cents'])) ?></em></div><?php endif; ?>
        <?php if (isset($b['variable_cents'])): ?><div><span><?= h(['zone' => 'Zone fee', 'kilometre' => 'Distance', 'package' => 'Parcels'][$r->pricing_mode] ?? 'Delivery') ?></span><em><?= h($money((int) $b['variable_cents'])) ?></em></div><?php endif; ?>
        <div class="tot"><span>Fee</span><em><?= h($money((int) $r->amount_cents)) ?></em></div>
        <div class="<?= $r->fee_collected ? 'ok' : 'mu' ?>"><span><?= $r->fee_collected ? 'Collected by the rider' : ($r->state === 'cancelled' ? 'Nothing charged' : 'Still due') ?></span><em><?= h($money($r->fee_collected || $r->state === 'cancelled' ? ($r->fee_collected ? (int) $r->amount_cents : 0) : (int) $r->amount_cents)) ?></em></div>
      </section>
      <?= sl_mxSec('Parcels included') ?>
      <?php if ($d['parcels']): ?><section class="mx-card mx-list"><?php foreach ($d['parcels'] as $p): ?><a class="mx-row" href="<?= h($p['href']) ?>"><span class="mx-li"><i class="ic i-box" aria-hidden="true"></i></span><span class="mx-rm"><b class="mono"><?= h($p['trk']) ?></b><small><?= h(trim(($p['what'] !== '' ? $p['what'] . ' · ' : '') . $p['kg'], ' ·')) ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endforeach; ?></section>
      <?php else: ?><?= sl_mxEmpty('box', 'Parcel details are not available') ?><?php endif; ?>
      <div class="b2-row2"><a class="b2-gh" href="<?= h($d['helpUrl']) ?>"><i class="ic ic-sm i-help" aria-hidden="true"></i>Get help</a><?php if ($d['surveyUrl'] !== ''): ?><a class="b2-gh" href="<?= h($d['surveyUrl']) ?>"><i class="ic ic-sm i-star" aria-hidden="true"></i>Rate this delivery</a><?php endif; ?></div>
    </div>
  </div>
</div>
