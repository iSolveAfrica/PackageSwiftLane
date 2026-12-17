<?php
/**
 * ShipmentTracking - from docs/handover/artifact-source/ShipmentTracking.dc.html.
 * Data: views/sl/data/shipments.php (sl_shipmentTrackingData).
 * Status updates post to the legacy ajax/courier/add_courier_tracking.php
 * (notifications, pickup-code gate, audit); disputes and privacy to ajax/sl/shipment_action_ajax.php.
 */
if (!isset($d)) { $d = []; }
?>
<div class="sl-head"><div><h1 class="sl-title row g8" style="font-size:22px"><i class="ic i-route" aria-hidden="true"></i>Shipment tracking</h1><p class="sl-lede">One timeline from the US store to the customer's door: warehouse, flight or vessel, customs, hub and rider, updated automatically.</p></div><div class="row g8 wrap"><form method="get" class="sl-search" style="min-width:280px"><i class="ic ic-sm i-search" aria-hidden="true"></i><input name="q" aria-label="Track" placeholder="Tracking, carrier number, AWB or flight" value="<?= h($d['q']) ?>"></form><?php if ($d['id']): ?><a class="sl-btn ghost" href="track.php?order_track=<?= h(rawurlencode($d['track'])) ?>" target="_blank"><i class="ic ic-sm i-eye" aria-hidden="true"></i>Customer view</a><?php endif; ?><?php if (!empty($d['canTrack'])): ?><button type="button" class="sl-btn" data-sl-open="tk-status"><i class="ic ic-sm i-refresh" aria-hidden="true"></i>Add event</button><?php endif; ?></div></div>
<?php if ($d['flash']): ?><div class="tk-ok" role="status" style="background:var(--yellow-bg,#fff6d6);color:inherit"><i class="ic ic-sm i-alert" aria-hidden="true"></i><?= h($d['flash']) ?></div><?php endif; ?>
<?php if (!$d['id'] && !empty($d['tracking']['items'])): $tc = $d['tracking']; $tcTitle = 'Tracking list'; $tcNoun = 'shipments'; $tcExpand = ''; ?>
<?php include __DIR__ . '/partials/track_console.php'; ?>
<?php return; endif; ?>
<?php if (!$d['id']): ?>
<section class="sl-card col g10"><h2 class="sl-ct">Recent open shipments</h2>
<?php foreach ($d['recent'] as $r): ?><a class="row g10 sm" href="<?= h(sl_url(['id' => $r['id'], 'q' => null])) ?>" style="padding:8px 0;border-top:1px solid var(--line);color:inherit"><span class="sl-tile" style="width:32px;height:32px"><i class="ic ic-sm i-box" aria-hidden="true"></i></span><span class="col grow"><b class="mono fw5"><?= h($r['track']) ?></b><span class="mut" style="font-size:14px"><?= h($r['who']) ?> · <?= h($r['date']) ?></span></span><span class="sl-pill <?= h($r['pc']) ?>"><?= h($r['st']) ?></span></a><?php endforeach; ?>
<?php if (!$d['recent']): ?><div class="sl-empty">No open shipments.</div><?php endif; ?>
</section>
<?php return; endif; ?>
<section class="tk-now" aria-label="Shipment you are viewing"><div class="col g6"><span class="up">You are viewing</span><div class="row g12 wrap" style="align-items:center"><a class="tk-now-trk mono" href="<?= sl_route('ShipmentDetail', ['id' => $d['id']]) ?>"><?= h($d['track']) ?></a><span class="sl-pill <?= h($d['stCls']) ?>"><?= h($d['status']) ?></span><span class="sl-badge <?= $d['mode'] === 'Air' ? 'air' : 'sea' ?>"><?= h($d['mode']) ?></span><?php if ($d['consol']): ?><span class="sl-badge">Consolidated · <?= h($d['consol']) ?></span><?php endif; ?></div><span class="mut sm"><?= h($d['cust']) ?><?= $d['recipient'] !== '—' && $d['recipient'] !== $d['cust'] ? ' → ' . h($d['recipient']) : '' ?></span></div><div class="tk-now-step"><small>Step <?= (int) $d['sumStep'] ?> of 10</small><b><?= h($d['sumLabel']) ?></b><span class="mut sm"><?= h($d['sumText']) ?></span><span class="tk-now-bar" aria-hidden="true"><i style="width:<?= (int) round($d['sumStep'] * 10) ?>%"></i></span></div></section>
<?php if ($d['pkgs']): ?><div class="col g6"><span class="up">Other open packages for <?= h($d['cust']) ?> (<?= count($d['pkgs']) ?>)</span><div class="tk-pk"><?php foreach ($d['pkgs'] as $p): ?><a class="tk-p <?= h($p['cls']) ?>" href="<?= h(sl_url(['id' => $p['id'], 'q' => null])) ?>" style="color:inherit"><span class="sl-tile" style="width:32px;height:32px"><i class="ic ic-sm i-box" aria-hidden="true"></i></span><span class="col"><b class="fw5 sm mono"><?= h($p['track']) ?></b><span class="mut" style="font-size:14px"><?= h($p['what']) ?></span></span><span class="sl-pill <?= h($p['pc']) ?>"><?= h($p['st']) ?></span></a><?php endforeach; ?></div></div><?php endif; ?>
<div class="tk-hero"><div class="tk-k"><small>Status · <a href="<?= sl_route('ShipmentDetail', ['id' => $d['id']]) ?>" class="mono"><?= h($d['track']) ?></a></small><b><?= h($d['status']) ?></b><small>Last update <?= h($d['ago']) ?></small></div><div class="tk-k"><small>Predicted delivery</small><b><?= h($d['eta']) ?></b><div class="tk-conf"><i style="<?= h($d['confW']) ?>"></i></div><small><?= (int) $d['conf'] ?>% likely · lane has <?= sl_num($d['laneN']) ?> delivered shipments</small></div><div class="tk-k"><small>Delay risk</small><b style="<?= h($d['riskSty']) ?>"><?= h($d['risk']) ?></b><small><?= h($d['riskWhy']) ?></small></div><div class="tk-k"><small>Event sources</small><b class="row g6"><span class="pr-dot" style="width:8px;height:8px;border-radius:50%;background:var(--green);display:inline-block"></span><?= (int) $d['syncN'] ?> source<?= $d['syncN'] === 1 ? '' : 's' ?></b><small><?= h($d['syncList']) ?> · last <?= h($d['syncAgo']) ?></small></div></div>
<div class="at2"><div class="col g16">
<section class="col g8"><div class="row between wrap g8"><div class="tk-legs"><?php foreach ($d['legs'] as $l): ?><span class="sl-badge <?= h($l['cls']) ?>"><i class="ic ic-sm <?= h($l['icon']) ?>" aria-hidden="true"></i><?= h($l['t']) ?></span><?php endforeach; ?></div><span class="mut sm"><?= h($d['legNote']) ?></span></div>
<?php $sc = $d['scene'] ?? null; $scDone = !empty($d['sceneDone']); include __DIR__ . '/partials/parcel_scene.php'; ?>
<?php include __DIR__ . '/partials/journey_map.php'; ?>
</section>
<section class="sl-card col g12"><div class="sl-ch" style="margin:0"><div><h2 class="sl-ct">Milestones and location history</h2><span class="mut sm">Every scan, flight event and hand-over, with where it came from</span></div><span class="sl-badge"><?= (int) $d['msN'] ?> events</span></div><div class="tk-ms"><?php foreach ($d['ms'] as $m): ?><div class="tk-m <?= h($m['cls']) ?>"><span class="d"><i class="ic ic-sm <?= h($m['icon']) ?>" aria-hidden="true"></i></span><span class="col"><b class="fw5 sm"><?= h($m['date']) ?></b><small><?= h($m['time']) ?></small></span><span class="col"><b class="fw5 sm"><?= h($m['t']) ?></b><small><?= h($m['where']) ?></small></span><span class="tk-src"><?= h($m['src']) ?></span></div><?php endforeach; ?><?php if (!$d['ms']): ?><div class="mut sm">No events recorded yet.</div><?php endif; ?></div></section>
<section class="sl-card col g12"><div class="sl-ch" style="margin:0"><div><h2 class="sl-ct">Customs clearance</h2><span class="mut sm">Automatic: cleared as soon as the shipment reaches the Accra office</span></div><?php if ($d['canManage']): ?><span class="tk-switch"><span class="tk-priv-t">Visible to customer</span><button type="button" class="sl-toggle <?= $d['cusVis'] ? 'on' : '' ?>" role="switch" aria-checked="<?= $d['cusVis'] ? 'true' : 'false' ?>" aria-label="Visible to customer" data-sl-save="ajax/sl/shipment_action_ajax.php" data-p-op="privacy" data-p-key="customs" data-key="value"></button></span><?php endif; ?></div><div class="tk-cus"><?php foreach ($d['cus'] as $c): ?><div class="<?= h($c['cls']) ?>"><i></i><span><?= h($c['t']) ?></span></div><?php endforeach; ?></div><span class="sm"><?= h($d['cusNote']) ?></span></section>
<section class="sl-card col g12"><div class="sl-ch" style="margin:0"><h2 class="sl-ct">Proof of delivery</h2><span class="sl-pill <?= h($d['podPc']) ?>"><?= h($d['podSt']) ?></span></div><div class="tk-pod"><div><span class="up">Received by</span><div class="tk-sig"><?php if ($d['podPc'] === 'delivered'): ?><svg width="160" height="60" viewBox="0 0 160 60" aria-hidden="true"><path d="M8 40 C 20 10 30 50 44 26 S 64 46 78 22 S 98 44 112 30 S 140 18 152 34" fill="none" stroke="#1E1D1A" stroke-width="2.4" stroke-linecap="round"/></svg><?php endif; ?></div><span class="mut" style="font-size:14px"><?= h($d['podWho']) ?></span></div><div><span class="up">Photo at hand-over</span><?php if ($d['podPhoto']): ?><a class="tk-ph" href="<?= h($d['podPhoto']) ?>" target="_blank" style="background:url('<?= h($d['podPhoto']) ?>') center/cover">Open photo</a><?php else: ?><div class="tk-ph">No photo yet</div><?php endif; ?><span class="mut" style="font-size:14px">Taken by the driver or counter staff</span></div><div><span class="up">Pickup code</span><?php if (!empty($d['pcDigits'])): ?><div class="tk-code" aria-label="Pickup code <?= h(implode(' ', str_split($d['pcDigits']))) ?>"><?php foreach (str_split($d['pcDigits']) as $dg): ?><span><?= h($dg) ?></span><?php endforeach; ?></div><?php else: ?><div class="tk-code is-empty" aria-label="Pickup code state"><i class="ic <?= h(str_contains($d['qrNote'], 'verified') ? 'i-check' : 'i-lock') ?>" aria-hidden="true"></i></div><?php endif; ?><span class="mut" style="font-size:14px"><?= h($d['qrNote']) ?></span></div></div></section>
</div>
<aside class="col g16">
<section class="sl-card col g10"><h2 class="sl-ct">Alerts and exceptions</h2><?php foreach ($d['alerts'] as $a): ?><div class="tk-al <?= h($a['lvl']) ?>"><i class="ic ic-sm <?= h($a['icon']) ?>" aria-hidden="true"></i><span class="col grow"><b class="fw5 sm"><?= h($a['t']) ?></b><span class="mut" style="font-size:14px"><?= h($a['d']) ?></span></span></div><?php endforeach; ?></section>
<section class="sl-card col g10"><h2 class="sl-ct">Delivery attempts</h2><?php foreach ($d['tries'] as $t): ?><div class="row g10 sm" style="padding:6px 0;border-top:1px solid var(--line)"><span class="sl-pill <?= h($t['pc']) ?>"><?= h($t['st']) ?></span><span class="col grow"><span><?= h($t['t']) ?></span><span class="mut" style="font-size:14px"><?= h($t['d']) ?></span></span></div><?php endforeach; ?><?php if (!$d['tries']): ?><span class="mut sm">Not out for delivery yet.</span><?php endif; ?><div class="row g8"><a class="sl-btn ghost sm" href="<?= sl_route('DeliveryTracking', ['sel' => $d['id']]) ?>"><i class="ic ic-sm i-truck" aria-hidden="true"></i>Live rider</a></div></section>
<section class="sl-card col"><h2 class="sl-ct" style="margin-bottom:6px">Notifications sent</h2><div class="tk-feed"><?php foreach ($d['notifs'] as $n): ?><div class="tk-fi <?= h($n['cls']) ?>"><i class="ic ic-sm <?= h($n['icon']) ?>" aria-hidden="true"></i><span class="grow"><?= h($n['t']) ?></span><span class="mono mut" style="font-size:13.5px"><?= h($n['at']) ?></span></div><?php endforeach; ?><?php if (!$d['notifs']): ?><span class="mut sm">No messages logged for this shipment.</span><?php endif; ?></div></section>
<section class="sl-card col g12 tk-share" aria-label="Public tracking link">
  <div class="row between wrap g8"><h2 class="sl-ct">Public tracking link</h2><span class="sl-badge">No login needed</span></div>
  <div class="tk-copy"><input class="sl-in mono" value="<?= h($d['pubUrl']) ?>" aria-label="Public link" readonly><button type="button" class="sl-btn ghost sm" data-sl-copy="<?= h($d['pubUrl']) ?>">Copy link</button></div>
  <?php if ($d['canManage']): ?>
  <div class="tk-note" role="note"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>These settings are saved for <b class="fw5">all shipments</b>, not only this one. The public page does not apply them yet: today it always masks the recipient's name, shows cities but never street addresses or phone numbers, lists the items, and the link does not expire.</span></div>
  <div class="tk-privs" role="group" aria-label="What the public page shows">
    <?php foreach ($d['priv'] as $p): ?>
    <div class="tk-priv">
      <span class="tk-priv-t" id="tk-priv-<?= h($p['k']) ?>"><?= h($p['t']) ?></span>
      <button type="button" class="sl-toggle <?= $p['on'] ? 'on' : '' ?>" role="switch" aria-checked="<?= $p['on'] ? 'true' : 'false' ?>" aria-labelledby="tk-priv-<?= h($p['k']) ?>" data-sl-save="ajax/sl/shipment_action_ajax.php" data-p-op="privacy" data-p-key="<?= h($p['k']) ?>" data-key="value"></button>
    </div>
    <?php endforeach; ?>
  </div>
  <div class="tk-exp">
    <span class="tk-priv-t" id="tk-exp-l">Link expires (not applied yet)</span>
    <div class="sl-seg boxed tk-expseg" role="group" aria-labelledby="tk-exp-l"><?php foreach ($d['exps'] as $e): ?><button type="button" class="<?= h($e['cls']) ?>" aria-pressed="<?= $e['cls'] === 'on' ? 'true' : 'false' ?>" data-sl-action="ajax/sl/shipment_action_ajax.php" data-p-op="privacy" data-p-key="expires" data-p-value="<?= h($e['v']) ?>" data-sl-reload><?= h($e['label']) ?></button><?php endforeach; ?></div>
  </div>
  <?php else: ?>
  <p class="mut sm">Settings are managed by an admin.</p>
  <?php endif; ?>
</section>
<section class="sl-card col g10"><h2 class="sl-ct">Dispute a status</h2><span class="mut" style="font-size:14px">Customer says it isn't right? Log it here; the team is notified.</span><form class="col g8" data-sl-form data-sl-reload action="ajax/sl/shipment_action_ajax.php" method="post"><input type="hidden" name="op" value="dispute"><input type="hidden" name="id" value="<?= (int) $d['id'] ?>"><input type="hidden" name="reason" value="<?= h($d['dis'][0]) ?>" data-tk-reason><div class="row wrap g6"><?php foreach ($d['dis'] as $i => $x): ?><button type="button" class="chipbtn <?= $i === 0 ? 'on' : '' ?>" data-tk-dis="<?= h($x) ?>"><?= h($x) ?></button><?php endforeach; ?></div><input class="sl-in" name="note" maxlength="500" placeholder="What happened (optional)"><button type="submit" class="sl-btn">Log dispute</button></form></section>
</aside></div>
<section class="sl-card col g10"><h2 class="sl-ct">Tracking features on this page</h2><div class="tk-cov"><?php foreach ($d['cov'] as $c): ?><span><i class="ic ic-sm i-check" aria-hidden="true" style="color:var(--green-ink)"></i><?= h($c) ?></span><?php endforeach; ?></div></section>
<?php if (!empty($d['canTrack'])): ?>
<div class="sl-dialog" id="tk-status" hidden><form class="sl-modal" data-sl-form action="ajax/courier/add_courier_tracking.php" method="post" role="dialog" aria-label="Add tracking event">
  <input type="hidden" name="shipment_id" value="<?= (int) $d['id'] ?>">
  <div class="row g10"><span class="sl-tile"><i class="ic i-refresh" aria-hidden="true"></i></span><div class="col grow"><b class="fw5">Add an event to <?= h($d['track']) ?></b><span class="mut sm">The status changes and the customer is notified by the channels enabled in Settings.</span></div></div>
  <div class="grid cols2" style="gap:10px">
    <label class="sl-field"><span class="sl-lab">Status</span><span class="sl-sel native"><select name="status_courier" required><?php foreach ($d['statuses'] as $s): ?><option value="<?= (int) $s->id ?>" <?= (int) $s->id === $d['statusId'] ? 'selected' : '' ?>><?= h(str_replace('_', ' ', $s->mod_style)) ?></option><?php endforeach; ?></select><i class="ic ic-sm i-down" aria-hidden="true"></i></span></label>
    <label class="sl-field"><span class="sl-lab">Date</span><input class="sl-in" type="date" name="t_date" value="<?= date('Y-m-d') ?>" required></label>
    <label class="sl-field"><span class="sl-lab">Office</span><span class="sl-sel native"><select name="office" required><?php foreach ($d['offices'] as $o): ?><option value="<?= (int) $o->id ?>" <?= (int) $o->id === $d['office'] ? 'selected' : '' ?>><?= h($o->name_off) ?></option><?php endforeach; ?></select><i class="ic ic-sm i-down" aria-hidden="true"></i></span></label>
    <label class="sl-field"><span class="sl-lab">Country</span><span class="sl-sel native"><select name="country" required><?php foreach ($d['countries'] as $c): ?><option value="<?= h($c->name) ?>"><?= h($c->name) ?></option><?php endforeach; ?></select><i class="ic ic-sm i-down" aria-hidden="true"></i></span></label>
    <label class="sl-field" style="grid-column:1/-1"><span class="sl-lab">Location / address</span><input class="sl-in" name="address" placeholder="Where the parcel is now" required data-sl-address></label>
    <label class="sl-field"><span class="sl-lab">Flight number</span><input class="sl-in mono" name="flight_no" placeholder="KQ 101"></label>
    <label class="sl-field"><span class="sl-lab">AWB number</span><input class="sl-in mono" name="awb_no"></label>
    <label class="sl-field" style="grid-column:1/-1"><span class="sl-lab">Comment</span><input class="sl-in" name="comments" maxlength="250"></label>
  </div>
  <div class="row g12 wrap sm"><label class="row g6"><input type="checkbox" name="notify_whatsapp_sender" value="1" checked>WhatsApp sender</label><label class="row g6"><input type="checkbox" name="notify_sms_sender" value="1">SMS sender</label><label class="row g6"><input type="checkbox" name="notify_sms_receiver" value="1">SMS recipient</label></div>
  <div class="row g8"><button type="submit" class="sl-btn">Save event</button><button type="button" class="sl-btn ghost" data-sl-close>Cancel</button></div>
</form></div>
<?php endif; ?>
<script>
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-tk-dis]'); if (!b) return;
  var f = b.closest('form'); f.querySelector('[data-tk-reason]').value = b.getAttribute('data-tk-dis');
  f.querySelectorAll('[data-tk-dis]').forEach(function (x) { x.classList.toggle('on', x === b); });
});
document.addEventListener('sl:done', function (e) {
  var f = e.target; if (!f.matches || !f.matches('form[action$="add_courier_tracking.php"]')) return;
  var j = e.detail || {};
  if (j.success) { SL.toast((j.messages || ['Event saved']).join(' ')); setTimeout(function () { location.reload(); }, 400); }
  else if (j.errors) { var m = Object.keys(j.errors).map(function (k) { return j.errors[k]; }).join(' '); if (m) SL.toast(m, true); }
}, true); // sl:done does not bubble: listen in the capture phase
</script>
