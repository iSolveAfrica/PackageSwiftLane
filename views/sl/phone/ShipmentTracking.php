<?php
/**
 * M-ShipTrack: update tracking (courier_shipment_tracking.php?id=). Same $d as the web page
 * (views/sl/data/shipments.php sl_shipmentTrackingData). The form posts to the web page's endpoint,
 * ajax/courier/add_courier_tracking.php, with its field names: shipment_id, status_courier, t_date, office, country,
 * address, flight_no, awb_no, comments, notify_whatsapp_sender, notify_sms_sender, notify_sms_receiver.
 * Tapping more of the customer's open parcels updates them together: then the form posts status and note to
 * ajax/sl/shipment_action_ajax.php op=status_bulk. The design's "override locked status" is left out (no such field).
 */
require_once __DIR__ . '/_e.php';
$slPhone['nav'] = 'staff';
$slPhone['tab'] = 'Menu';
$id = (int) $d['id'];
$more = $id && !empty($d['canTrack']) ? sl_rows("SELECT a.order_id, a.order_prefix, a.order_no FROM cdb_add_order a WHERE a.sender_id = :s AND a.is_deleted = 0 AND a.status_courier NOT IN (8,12,15,21) AND a.order_id <> :i " . sl_opsScope('a') . ' ORDER BY a.order_id DESC LIMIT 8', [':s' => $d['custId'], ':i' => $id]) : [];
$gated = '';
require_once CDP_ROOT . '/helpers/pickup_code.php';
foreach ($d['statuses'] ?? [] as $s) if (cdp_pickupCodeGatedStatus((int) $s->id)) $gated .= ',' . (int) $s->id;
$rows = $id ? [['icon' => 'eye', 'label' => 'Customer view', 'href' => 'track.php?order_track=' . rawurlencode($d['track'])], ['icon' => 'box', 'label' => 'Open shipment', 'href' => sl_route('ShipmentDetail', ['id' => $id])]] : [];
?>
<?= sl_eTop('Update tracking', '', $id ? sl_route('ShipmentDetail', ['id' => $id]) : 'menu.php', $rows) ?>
<main class="mx-body">
<form method="get" class="mx-srch" role="search"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" aria-label="Scan or type a tracking number" placeholder="Scan or type tracking numbers" autocapitalize="characters" enterkeyhint="search"></label><a class="mx-ib" href="<?= h(sl_route('PackageIntake')) ?>" aria-label="Scan"><i class="ic i-scan" aria-hidden="true"></i></a></form>
<?php if ($d['flash'] !== ''): ?><div class="mx-ban warn" role="status"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span><?= h($d['flash']) ?></span></div><?php endif; ?>
<?php if (!$id): ?>
<?php $items = array_values(array_filter($d['tracking']['items'] ?? [], fn($it) => $it['mode'] === 'air')); ?>
<?= sl_mxSec('Pick a shipment to update') ?>
<?php if ($items || $d['recent']): ?>
<section class="mx-card mx-list">
<?php if ($items): foreach ($items as $it): ?>
<a class="mx-row" href="<?= h(sl_url(['id' => $it['id'], 'q' => null])) ?>"><span class="mx-li"><i class="ic i-box" aria-hidden="true"></i></span><span class="mx-rm"><b class="mono"><?= h($it['code']) ?></b><small><?= h($it['customer']) ?> · <?= h($it['created']) ?></small></span><span class="mx-rr"><span class="sl-pill <?= h($it['cls']) ?>"><?= h($it['st']) ?></span></span></a>
<?php endforeach; else: foreach ($d['recent'] as $r): ?>
<a class="mx-row" href="<?= h(sl_url(['id' => $r['id'], 'q' => null])) ?>"><span class="mx-li"><i class="ic i-box" aria-hidden="true"></i></span><span class="mx-rm"><b class="mono"><?= h($r['track']) ?></b><small><?= h($r['who']) ?> · <?= h($r['date']) ?></small></span><span class="mx-rr"><span class="sl-pill <?= h($r['pc']) ?>"><?= h($r['st']) ?></span></span></a>
<?php endforeach; endif; ?>
</section>
<?php else: ?><?= sl_phoneState('box', 'No open shipments', 'Every shipment is delivered or closed.', [['Air shipments', sl_route('AirShipments'), 1]]) ?><?php endif; ?>
<?php else: ?>
<?php if (!empty($d['canTrack'])): ?>
<div class="mx-chips" role="group" aria-label="Shipments to update"><button type="button" class="on mono" aria-pressed="true" disabled><?= h($d['track']) ?></button><?php foreach ($more as $m): ?><button type="button" class="mono" data-e-add="<?= (int) $m->order_id ?>" aria-pressed="false"><?= h($m->order_prefix . $m->order_no) ?></button><?php endforeach; ?></div>
<?php if ($more): ?><p class="mx-note">Tap more of <?= h($d['cust']) ?>’s open parcels to update them together.</p><?php endif; ?>
<div class="mx-sec"><h2 data-e-title>1 shipment selected</h2><span class="sl-pill <?= h($d['stCls']) ?>"><?= h(sl_eSt($d['status'])) ?></span></div>
<form data-sl-form action="ajax/courier/add_courier_tracking.php" method="post" id="tk-form" class="e-form">
<input type="hidden" name="shipment_id" value="<?= $id ?>"><input type="hidden" name="ids" value="<?= $id ?>"><input type="hidden" name="op" value="" disabled>
<section class="mx-card mx-form">
<?= sl_eSel('New status', 'status_courier', sl_eOpts($d['statuses'], 'mod_style', $d['statusId']), true) ?>
<div class="e-form" data-e-one>
<?= sl_eSel('Office', 'office', sl_eOpts($d['offices'], 'name_off', $d['office']), true) ?>
<label class="mx-f"><small>Location</small><input class="mx-in" name="address" placeholder="Where the parcel is now" required autocomplete="off" data-sl-address></label>
<?= sl_eSel('Country', 'country', '<option value="">Choose a country</option>' . implode('', array_map(fn($c) => '<option value="' . h($c->name) . '">' . h($c->name) . '</option>', $d['countries'])), true) ?>
<label class="mx-f"><small>Date</small><input class="mx-in" type="date" name="t_date" value="<?= h(date('Y-m-d')) ?>" required></label>
<div class="mx-two"><label class="mx-f"><small>Flight number</small><input class="mx-in mono" name="flight_no" autocomplete="off" autocapitalize="characters"></label><label class="mx-f"><small>AWB number</small><input class="mx-in mono" name="awb_no" autocomplete="off"></label></div>
</div>
<label class="mx-f"><small>Note for customer</small><textarea class="mx-in" name="comments" maxlength="250"></textarea></label>
</section>
<section class="mx-card mx-tgs" data-e-one>
<div class="mx-tg"><span class="mx-rm"><b>Notify customer</b><small>WhatsApp to the sender</small></span><button type="button" class="mx-sw on" role="switch" aria-checked="true" aria-label="Notify customer on WhatsApp" data-input="#tk-wa"></button><input type="hidden" name="notify_whatsapp_sender" id="tk-wa" value="1"></div>
<div class="mx-tg"><span class="mx-rm"><b>SMS to the sender</b></span><button type="button" class="mx-sw" role="switch" aria-checked="false" aria-label="SMS to the sender" data-input="#tk-ss"></button><input type="hidden" name="notify_sms_sender" id="tk-ss" value="0"></div>
<div class="mx-tg"><span class="mx-rm"><b>SMS to the recipient</b></span><button type="button" class="mx-sw" role="switch" aria-checked="false" aria-label="SMS to the recipient" data-input="#tk-sr"></button><input type="hidden" name="notify_sms_receiver" id="tk-sr" value="0"></div>
</section>
<div class="mx-btns"><button type="submit" class="mx-btn" data-e-go>Update 1 shipment</button></div>
</form>
<?php else: ?>
<div class="mx-ban info"><i class="ic ic-sm i-lock" aria-hidden="true"></i><span>This shipment cannot be updated (cancelled, or you lack the tracking permission).</span></div>
<?php endif; ?>
<?= sl_mxSec('Latest events') ?>
<?php if ($d['ms']): ?>
<section class="mx-card"><?= sl_eTimeline(array_map(fn($m) => ['t' => $m['t'], 's' => $m['date'] . ' ' . $m['time'] . ($m['where'] !== '' ? ' · ' . $m['where'] : '')], $d['ms']), [], false, $d['mode'] === 'Sea', 6) ?></section>
<?php else: ?><?= sl_mxEmpty('route', 'No events yet') ?><?php endif; ?>
<?php endif; ?>
</main>
<?php if ($id && !empty($d['canTrack'])): ?>
<script>
(function () {
  var f = document.getElementById('tk-form'), one = f.getAttribute('action'), base = f.elements.ids.value, gated = '<?= h($gated) ?>,'.split(',');
  // Two or more parcels: status and note only, through the bulk endpoint; one parcel: the full tracking form.
  function draw() {
    var on = Array.prototype.slice.call(document.querySelectorAll('[data-e-add][aria-pressed=true]')), n = on.length + 1, many = n > 1;
    f.elements.ids.value = [base].concat(on.map(function (b) { return b.getAttribute('data-e-add'); })).join(',');
    f.setAttribute('action', many ? 'ajax/sl/shipment_action_ajax.php' : one); f.action = f.getAttribute('action');
    f.elements.op.disabled = !many; f.elements.op.value = many ? 'status_bulk' : '';
    f.querySelectorAll('[data-e-one]').forEach(function (b) { b.hidden = many; b.querySelectorAll('input,select').forEach(function (i) { i.disabled = many; }); });
    Array.prototype.forEach.call(f.elements.status_courier.options, function (o) { o.disabled = many && gated.indexOf(o.value) > 0; });
    document.querySelector('[data-e-title]').textContent = n + (many ? ' shipments selected' : ' shipment selected');
    document.querySelector('[data-e-go]').textContent = 'Update ' + n + (many ? ' shipments' : ' shipment');
  }
  document.addEventListener('click', function (e) { var b = e.target.closest('[data-e-add]'); if (!b) return; var y = b.getAttribute('aria-pressed') !== 'true'; b.setAttribute('aria-pressed', String(y)); b.classList.toggle('on', y); draw(); });
  f.addEventListener('sl:done', function (e) {
    var j = e.detail || {};
    if (j.success) { if (j.messages) SL.toast(j.messages.join(' ')); setTimeout(function () { location.reload(); }, 600); }
    else if (j.errors) { var m = Object.keys(j.errors).map(function (k) { return j.errors[k]; }).join(' '); if (m) SL.toast(m, true); }
  });
})();
</script>
<?php endif; ?>
