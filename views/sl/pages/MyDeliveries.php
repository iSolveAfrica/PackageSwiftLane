<?php /** My deliveries (design: M-CDeliveries), web page. Data: sl_myDeliveriesData(). */
if (!isset($d)) { $d = []; }
$c = $d['counts'] ?? ['all' => 0, 'active' => 0, 'delivered' => 0, 'failed' => 0];
?>
<div class="mxp wide">
  <?= sl_mxHead('My deliveries', $c['all'] ? sl_num($c['all']) . ' request' . ($c['all'] === 1 ? '' : 's') : '', sl_route('MyAccount'), sl_mxIcon('tag', 'Delivery pricing', sl_route('DeliveryPricing'))) ?>
  <?php if (empty($d['ready'])): ?><?= sl_mxEmpty('truck', 'Door delivery is not available yet', 'We have not opened delivery to your door. You can still collect your parcels with a pickup code.', 'See my pickup codes', sl_route('PickupCodes')) ?></div><?php return; endif; ?>
  <div class="mxp-grid">
    <div class="mxp-col">
      <div class="mx-k c2"><?= sl_mxKpi('truck', 'On the way now', sl_num($d['todayOnWay']), sl_num($c['active']) . ' active in all') ?><?= sl_mxKpi('dollar', 'Delivery fees this month', $d['monthFees'], 'paid on delivery') ?></div>
      <?php if (!empty($d['available'])): ?><div class="mx-btns"><a class="mx-btn" href="<?= h(sl_route('DeliveryRequest')) ?>"><i class="ic ic-sm i-plus" aria-hidden="true"></i>Request delivery</a></div><?php endif; ?>
      <?php if (!empty($d['paused'])): ?><div class="mx-ban warn"><i class="ic ic-sm i-clock" aria-hidden="true"></i><span>Door delivery is paused at the moment. Your parcels stay safe at the hub.</span></div><?php endif; ?>
    </div>
    <div class="mxp-col">
      <nav class="mx-seg" aria-label="Show"><?php foreach ([['all', 'All'], ['active', 'Active'], ['delivered', 'Delivered'], ['failed', 'Failed']] as [$f, $l]): ?><a class="<?= $d['filter'] === $f ? 'on' : '' ?>" href="<?= h(sl_url(['filter' => $f === 'all' ? null : $f])) ?>"><?= h($l) ?><?= ($c[$f] ?? 0) > 0 ? ' ' . sl_num($c[$f]) : '' ?></a><?php endforeach; ?></nav>
      <?php $all = array_merge($d['active'], $d['past']); if (!$all): ?><?= sl_mxEmpty('truck', 'No deliveries here', 'When a parcel is ready you can have it brought to your door.') ?>
      <?php else: ?>
      <section class="mx-card mx-list">
        <?php foreach ($all as $r): ?><a class="mx-row" href="<?= h($r['href']) ?>"><span class="mx-li"><i class="ic i-truck" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r['ref']) ?> · <?= (int) $r['n'] ?> parcel<?= $r['n'] === 1 ? '' : 's' ?></b><small><?= h($r['when']) ?> · <?= h($r['address']) ?></small></span><span class="mx-rr"><span class="sl-pill <?= $r['state'] === 'delivered' ? 'delivered' : ($r['state'] === 'failed' ? 'overdue' : ($r['active'] ? 'transit' : 'plain')) ?>"><?= h($r['st']) ?></span><b><?= h($r['amount']) ?></b></span></a><?php endforeach; ?>
      </section>
      <?php endif; ?>
    </div>
  </div>
</div>
