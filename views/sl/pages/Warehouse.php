<?php
/**
 * Warehouse: the parcels ready to hand over, with the figures that matter at the counter on top
 * (ready, past the waiting period, waiting 7+ days, awaiting clearance, not in a bay). Receiving is on
 * Package intake; the bay map and scan feed are no longer shown here.
 * Data: views/sl/data/warehouse.php (sl_warehouseData). Receive / move bay: ajax/sl/warehouse_ajax.php.
 * Pickup codes are never displayed to staff, only whether one was sent or verified.
 */
if (!isset($d)) { $d = []; }
?>
        <div class="sl-head">
          <div><h1 class="sl-title">Warehouse</h1><p class="sl-lede"><?= h($d['lede']) ?></p></div>
          <div class="row g8 wrap"><a class="sl-btn ghost" href="<?= sl_route('LabelStudio') ?>"><i class="ic ic-sm i-print" aria-hidden="true"></i>Print bay labels</a><a class="sl-btn ghost" href="<?= sl_route('LockerSearch') ?>"><i class="ic ic-sm i-search" aria-hidden="true"></i>Locker search</a><?php if ($d['canReceive']): ?><a class="sl-btn ghost" href="<?= sl_route('PackageIntake') ?>"><i class="ic ic-sm i-scan" aria-hidden="true"></i>Receive parcels</a><?php endif; ?><?php if ($d['canHand']): ?><a class="sl-btn" href="<?= sl_route('HandOut') ?>"><i class="ic ic-sm i-truck" aria-hidden="true"></i>Hand out</a><?php endif; ?></div>
        </div>
        <?php $S = $d['stats'];
        sl_statsFoldOpen('warehouse', 'Hand-over figures · ready · past the period · waiting · clearance · bays', [
            ['label' => 'Ready to hand over', 'value' => sl_num($S['ready'])],
            ['label' => 'Past the waiting period', 'value' => sl_num($S['past'])],
            ['label' => 'Waiting 7–' . (int) $S['waitDays'] . ' days', 'value' => sl_num($S['week'])],
            ['label' => 'Awaiting clearance', 'value' => sl_num($S['clearance'])],
        ]); ?>
        <section class="wh-stats" aria-label="Hand-over figures" data-sf-tiles>
          <a class="wh-st" href="#ready"><span class="wh-ic"><i class="ic i-box" aria-hidden="true"></i></span><b><?= sl_num($S['ready']) ?></b><span>Ready to hand over</span><small><?= sl_num($S['customers']) ?> customer<?= $S['customers'] === 1 ? '' : 's' ?> · <?= sl_num($S['cleared']) ?> cleared to go</small></a>
          <a class="wh-st bad" href="<?= $d['paNotify']['can'] ? '#pickup-ageing' : '#ready' ?>"><span class="wh-ic"><i class="ic i-clock" aria-hidden="true"></i></span><b><?= sl_num($S['past']) ?></b><span>Past the waiting period</span><small>over <?= (int) $S['waitDays'] ?> days<?= $S['oldest'] ? ' · oldest ' . (int) $S['oldest'] . ' days' : '' ?></small></a>
          <div class="wh-st warn"><span class="wh-ic"><i class="ic i-hourglass" aria-hidden="true"></i></span><b><?= sl_num($S['week']) ?></b><span>Waiting 7–<?= (int) $S['waitDays'] ?> days</span><small>remind before they pass the period</small></div>
          <div class="wh-st"><span class="wh-ic"><i class="ic i-receipt" aria-hidden="true"></i></span><b><?= sl_num($S['clearance']) ?></b><span>Awaiting payment clearance</span><small>cannot be handed over yet</small></div>
          <div class="wh-st"><span class="wh-ic"><i class="ic i-layers" aria-hidden="true"></i></span><b><?= sl_num($S['noBay']) ?></b><span>Not in a bay</span><small>shelve before the customer comes</small></div>
        </section>
        <?php sl_statsFoldClose(); ?>
        <section class="sl-card flush" id="ready">
          <form method="get" class="row between wrap g12" style="padding: 16px 20px"><div><h2 class="sl-ct">Ready to hand over · <?= sl_num($d['count']) ?></h2><span class="mut sm">Longest waiting first · click a parcel to see its details</span></div><div class="sl-search" style="min-width: 200px"><i class="ic ic-sm i-search" aria-hidden="true"></i><input name="q" value="<?= h($d['q']) ?>" aria-label="Filter" placeholder="Name, locker, phone or tracking"></div></form>
          <div class="sl-tw"><table class="sl-table"><thead><tr><th>Parcel</th><th>Customer</th><th>Bay</th><th>Waiting</th><th>Pickup code</th><th></th></tr></thead><tbody>
            <?php foreach ($d['rows'] as $r): ?>
            <tr class="wh-row<?= $r['dn'] > $S['waitDays'] ? ' past' : '' ?>" data-href="<?= h($r['href']) ?>"><td><a class="id" href="<?= h($r['href']) ?>"><?= h($r['id']) ?></a><span class="sub"><?= $r['module'] === 'sea' ? 'Sea' : 'Air' ?> · <?= h($r['w']) ?></span></td><td><div class="sl-cell"><span class="sl-av sm"><?= h($r['ini']) ?></span><span><?= h($r['cust']) ?><span class="sub mono"><?= h($r['locker']) ?></span></span></div></td><td class="mono sm"><?= h($r['bay']) ?><?php if ($d['canReceive']): ?> <button type="button" class="sl-ib sm" data-sl-open="wh-move" data-mv-id="<?= (int) $r['oid'] ?>" data-mv-m="<?= h($r['module']) ?>" data-mv-trk="<?= h($r['id']) ?>" aria-label="Move <?= h($r['id']) ?>"><i class="ic ic-sm i-edit" aria-hidden="true"></i></button><?php endif; ?></td><td><?php if ($r['dn'] >= 7): ?><span class="sl-pill pending"><?= h($r['days']) ?></span><?php else: ?><?= h($r['days']) ?><?php endif; ?></td><td class="fw5"><?= h($r['code']) ?><span class="sub"><?= h($r['cs']) ?></span></td>
              <td><span class="row g4"><?php if ($d['canHand'] && $r['cleared']): ?><a class="sl-btn sm" href="<?= sl_route('HandOut', ['customer' => $r['sender']]) ?>">Hand over</a><?php elseif (!$r['cleared']): ?><span class="sl-badge">Awaiting clearance</span><?php endif; ?><?php if ($d['canCode'] && !$r['verified']): ?><button type="button" class="sl-btn ghost sm" data-sl-open="sp-code" data-code-id="<?= (int) $r['oid'] ?>" data-code-trk="<?= h($r['id']) ?>" data-code-module="<?= h($r['module']) ?>"><?= $r['dn'] >= 7 ? 'Send reminder' : 'Pickup code' ?></button><?php endif; ?></span></td></tr>
            <?php endforeach; ?>
            <?php if (!$d['rows']): ?><tr><td colspan="6"><div class="sl-empty"><span class="sl-tile"><i class="ic i-box" aria-hidden="true"></i></span>Nothing is waiting to be handed over.</div></td></tr><?php endif; ?>
          </tbody></table></div>
          <?= sl_pager($d['page'], $d['per'], $d['count'], 'parcels') ?>
        </section>
<?php if ($d['paNotify']['can']): ?>
        <section class="sl-card flush" id="pickup-ageing">
          <div class="row between wrap g12" style="padding: 16px 20px"><div><h2 class="sl-ct">Pickup ageing · <?= sl_num($d['agingN']) ?> waiting over 14 days</h2><span class="mut sm"><?= (int) $d['paNotify']['packages'] ?> package(s) from <?= (int) $d['paNotify']['customers'] ?> customer(s) are due the 14-day reminder</span></div><div class="row g8 wrap"><?php $paNotify = $d['paNotify']; include CDP_ROOT . '/views/sl/inc/pickup_aging_notify.php'; ?><a class="sl-btn" href="<?= sl_route('PickupAging') ?>">Open pickup ageing</a></div></div>
          <div class="sl-tw"><table class="sl-table"><thead><tr><th>Parcel</th><th>Customer</th><th>Stage</th><th>Ready since</th><th>Waiting</th></tr></thead><tbody>
            <?php foreach ($d['aging'] as $r): ?><tr><td><a class="id" href="<?= h($r['href']) ?>"><?= h($r['id']) ?></a><span class="sub"><?= $r['module'] === 'sea' ? 'Sea' : 'Air' ?></span></td><td><?= h($r['cust']) ?><span class="sub mono"><?= h($r['locker']) ?></span></td><td><?= h($r['st']) ?></td><td><?= h($r['ready']) ?></td><td><span class="ov-pill <?= h($r['wc']) ?>"><?= (int) $r['dn'] ?> d</span></td></tr><?php endforeach; ?>
            <?php if (!$d['aging']): ?><tr><td colspan="5"><div class="sl-empty"><span class="sl-tile"><i class="ic i-check" aria-hidden="true"></i></span>No parcel has waited over 14 days.</div></td></tr><?php endif; ?>
          </tbody></table></div>
        </section>
<?php endif; ?>
<?php if ($d['canReceive']): ?>
<div class="sl-dialog" id="wh-move" hidden><form class="sl-modal" data-sl-form data-sl-reload action="ajax/sl/warehouse_ajax.php" method="post" role="dialog" aria-label="Move bay"><input type="hidden" name="op" value="move"><input type="hidden" name="id" id="wh-mv-id"><input type="hidden" name="module" id="wh-mv-m">
  <b class="fw5">Move <span class="mono" id="wh-mv-trk"></span></b>
  <label class="sl-field"><span class="sl-lab">New bay</span><span class="sl-sel native"><select name="bay" required><?php foreach ($d['bayList'] as $b): ?><option><?= h($b) ?></option><?php endforeach; ?></select><i class="ic ic-sm i-down" aria-hidden="true"></i></span></label>
  <div class="row g8"><button class="sl-btn" type="submit">Move</button><button type="button" class="sl-btn ghost" data-sl-close>Cancel</button></div></form></div>
<script>
(function () {
  document.addEventListener('click', function (e) { var b = e.target.closest('[data-mv-id]'); if (b) { document.getElementById('wh-mv-id').value = b.getAttribute('data-mv-id'); document.getElementById('wh-mv-m').value = b.getAttribute('data-mv-m'); document.getElementById('wh-mv-trk').textContent = b.getAttribute('data-mv-trk'); } });
})();
</script>
<?php endif; ?>
<?php if ($d['canCode']) { $slCodeModule = 'air'; include CDP_ROOT . '/views/sl/inc/pickup_code_dialog.php'; } ?>
<script>
document.addEventListener('click', function (e) { var r = e.target.closest('tr.wh-row'); if (!r || e.target.closest('a,button,input,select,label')) return; location.href = r.getAttribute('data-href'); });
</script>
