<?php
/**
 * FreightSchedule - from docs/handover/artifact-source/FreightSchedule.dc.html.
 * Data: views/sl/data/freight.php (sl_freightScheduleData). Writes: ajax/sl/freight_schedule_ajax.php.
 */
if (!isset($d)) { $d = []; }
$cur = $d['d'] ?? null;
$can = !empty($d['canManage']);
$lb = sl_frWt() === 'lb'; // the table keeps kilos: pounds are shown and typed, and turned back when the form is sent
?>
<div class="row g8 mut sm"><a href="<?= sl_route('FreightHub') ?>">Freight</a><i class="ic ic-sm i-right" aria-hidden="true"></i><span style="color:var(--ink)">Departures and arrivals</span></div>
<div class="sl-head"><div><h1 class="sl-title">Departures and arrivals</h1><p class="sl-lede">Book space on flights and sailings, watch cut-offs, and see when cargo will really arrive.</p></div><div class="row g8 wrap"><div class="sl-seg boxed"><?php foreach ((array) sl_get($d, 'modes', []) as $m): ?><a class="<?= sl_v($m, 'cls') ?>" href="<?= sl_v($m, 'href') ?>"><?= sl_v($m, 'label') ?></a><?php endforeach; ?></div><?php if ($can && sl_get($d, 'ready')): ?><button class="sl-btn" data-sl-open="fs-new"><i class="ic ic-sm i-plus" aria-hidden="true"></i>Schedule departure</button><?php endif; ?></div></div>
<?php if (!sl_get($d, 'ready')): ?><div class="sl-banner" role="note"><i class="ic i-info" aria-hidden="true"></i><span>Departures need the freight tables. Run <span class="mono">migrations/2026_11_06_freight_devops.sql</span>.</span></div><?php else: ?>
<?php if (sl_get($d, 'flash')): ?><div class="fr-ok" role="status"><i class="ic ic-sm i-check" aria-hidden="true"></i><?= sl_v($d, 'flash') ?></div><?php endif; ?><div class="sl-stats"><?php foreach ((array) sl_get($d, 'kpis', []) as $k): ?><div class="fr-k"><small><?= sl_v($k, 'l') ?></small><b><?= sl_v($k, 'v') ?></b><small><?= sl_v($k, 's') ?></small></div><?php endforeach; ?></div>
<section class="sl-card col g10"><div class="sl-ch" style="margin:0"><div><h2 class="sl-ct">This week · <?= sl_v($d, 'weekLabel') ?></h2><span class="mut sm">Orange edge = cut-off within 48 hours</span></div></div><div class="fs-cal"><?php foreach ((array) sl_get($d, 'days', []) as $it_d): ?><div class="fs-day <?= sl_v($it_d, 'cls') ?>"><h4><?= sl_v($it_d, 'l') ?></h4><?php foreach ((array) sl_get($it_d, 'evs', []) as $e): ?><a class="fs-ev <?= sl_v($e, 'cls') ?>" href="<?= sl_v($e, 'href') ?>"><b class="fw5"><?= sl_v($e, 't') ?></b><span class="mut"><?= sl_v($e, 's') ?></span></a><?php endforeach; ?></div><?php endforeach; ?></div></section>
<div class="fr-split"><section class="sl-card flush"><div style="padding:16px 18px"><h2 class="sl-ct">All departures</h2></div><div class="sl-tw"><table class="sl-table"><thead><tr><th>Flight / vessel</th><th>Route</th><th>Departs</th><th>Cut-off</th><th>Booked</th><th>Predicted arrival</th><th>Status</th></tr></thead><tbody><?php foreach ((array) sl_get($d, 'rows', []) as $r): ?><tr class="<?= sl_v($r, 'cls') ?>" style="cursor:pointer" onclick="location.href='<?= sl_v($r, 'href') ?>'"><td><a class="row g8" href="<?= sl_v($r, 'href') ?>"><i class="ic ic-sm <?= sl_v($r, 'icon') ?>" aria-hidden="true"></i><b class="fw5"><?= sl_v($r, 'n') ?></b></a></td><td class="sm"><?= sl_v($r, 'route') ?></td><td class="sm"><?= sl_v($r, 'dep') ?></td><td class="sm"><?= sl_v($r, 'cut') ?></td><td style="width:130px"><span class="mono sm"><?= sl_v($r, 'fill') ?></span><div class="fr-bar"><i class="<?= sl_v($r, 'hi') ?>" style="<?= sl_v($r, 'w') ?>"></i></div></td><td class="sm"><b class="fw5"><?= sl_v($r, 'eta') ?></b><br><span class="mut" style="font-size:13.5px"><?= sl_v($r, 'conf') ?></span></td><td><span class="sl-pill <?= sl_v($r, 'pc') ?>"><?= sl_v($r, 'st') ?></span></td></tr><?php endforeach; ?></tbody></table><?php if (!sl_get($d, 'rows')): ?><div class="sl-empty"><span class="sl-tile"><i class="ic i-calendar" aria-hidden="true"></i></span>No departures yet.<?php if ($can): ?> <button class="sl-btn sm" data-sl-open="fs-new">Schedule the first one</button><?php endif; ?></div><?php endif; ?></div></section>
<aside class="col g12"><?php if ($cur): ?><section class="sl-card col g10"><div class="row g10"><span class="sl-tile"><i class="ic <?= sl_v($cur, 'icon') ?>" aria-hidden="true"></i></span><span class="col grow"><b class="fw5"><?= sl_v($cur, 'n') ?></b><span class="mut sm"><?= sl_v($cur, 'route') ?></span></span><span class="sl-pill <?= sl_v($cur, 'pc') ?>"><?= sl_v($cur, 'st') ?></span></div><div class="sl-kv"><div><span>Departs</span><span><?= sl_v($cur, 'dep') ?></span></div><div><span>Cut-off at warehouse</span><span><?= sl_v($cur, 'cut') ?></span></div><div><span>Booked space</span><span class="mono"><?= sl_v($cur, 'fill') ?></span></div><div><span>Consolidation</span><span class="mono"><?= sl_v($cur, 'cons') ?></span></div><div><span>Airline / line ETA</span><span><?= sl_v($cur, 'eta0') ?></span></div><div><span>Our prediction</span><span class="fw5"><?= sl_v($cur, 'eta') ?></span></div></div>
<span class="up">Last 10 trips on this route</span><?php if (sl_get($cur, 'bars')): ?><div class="fs-pred" role="img" aria-label="Last trips on this route"><?php foreach ((array) sl_get($cur, 'bars', []) as $b): ?><i class="<?= sl_v($b, 'c') ?>" style="<?= sl_v($b, 's') ?>" title="<?= sl_v($b, 't') ?>"></i><?php endforeach; ?></div><?php endif; ?><span class="mut" style="font-size:14px"><?= sl_v($cur, 'hist') ?></span>
<?php if (sl_get($cur, 'notes')): ?><span class="sm" style="white-space:pre-line"><?= sl_v($cur, 'notes') ?></span><?php endif; ?>
<div class="row g8 wrap"><a class="sl-btn sm" href="<?= sl_v($cur, 'consHref') ?>">Open consolidation</a><?php if ($can): ?><button class="sl-btn ghost sm" data-sl-open="fs-book">Book more space</button><button class="sl-btn ghost sm" data-sl-open="fs-edit">Edit</button><?php endif; ?><a class="sl-btn ghost sm" href="<?= sl_route('Broadcast') ?>">Tell customers the cut-off</a></div>
<?php if ($can): ?><div class="row g6 wrap"><?php foreach (['boarding' => 'Loading', 'in_transit' => 'Departed', 'arrived' => 'Arrived', 'delayed' => 'Delayed', 'cancelled' => 'Cancel'] as $sk => $sl): if ($sk === ($cur['status'] ?? '')) continue; ?><button class="sl-btn ghost sm" data-sl-action="ajax/sl/freight_schedule_ajax.php" data-p-op="status" data-p-id="<?= (int) $cur['id'] ?>" data-p-status="<?= h($sk) ?>"<?= $sk === 'cancelled' ? ' data-sl-confirm="Cancel this departure?"' : '' ?>><?= h($sl) ?></button><?php endforeach; ?></div><?php endif; ?></section><?php else: ?><section class="sl-card"><div class="sl-empty">Pick a departure to see its details.</div></section><?php endif; ?></aside></div>
<?php endif; ?>
<?php if ($can && sl_get($d, 'ready')):
$form = function (string $dlg, string $op, ?array $v) use ($d, $lb) {
    $val = fn($k) => h($v[$k] ?? '');
?>
<div class="sl-dialog" id="<?= h($dlg) ?>" hidden><form class="sl-modal" data-sl-form<?= $lb ? ' data-ft-kg="capacity_total"' : '' ?> action="ajax/sl/freight_schedule_ajax.php" method="post" role="dialog" aria-label="<?= $op === 'create' ? 'Schedule departure' : 'Edit departure' ?>">
<input type="hidden" name="op" value="<?= h($op) ?>"><input type="hidden" name="id" value="<?= $val('id') ?>">
<h2 class="sl-ct"><?= $op === 'create' ? 'Schedule a departure' : 'Edit ' . $val('voyage_no') ?></h2>
<div class="grid cols2" style="gap:10px"><label class="sl-field"><span class="sl-lab">Mode</span><select class="sl-sel native" name="mode"><option value="air"<?= ($v['mode'] ?? '') === 'sea' ? '' : ' selected' ?>>Air</option><option value="sea"<?= ($v['mode'] ?? '') === 'sea' ? ' selected' : '' ?>>Sea</option></select></label>
<label class="sl-field"><span class="sl-lab">Flight / vessel no.</span><input class="sl-in mono" name="voyage_no" value="<?= $val('voyage_no') ?>" required></label>
<label class="sl-field"><span class="sl-lab">Partner</span><select class="sl-sel native" name="partner_id"><option value="">— none —</option><?php foreach ((array) $d['partners'] as $p): ?><option value="<?= (int) $p['id'] ?>"<?= (int) ($v['partner_id'] ?? 0) === $p['id'] ? ' selected' : '' ?>><?= h($p['label']) ?></option><?php endforeach; ?></select></label>
<label class="sl-field"><span class="sl-lab">Or carrier name</span><input class="sl-in" name="carrier_name" value="<?= $val('carrier_name') ?>"></label>
<label class="sl-field"><span class="sl-lab">From</span><input class="sl-in" name="origin" value="<?= $val('origin') ?>" placeholder="JFK" required></label>
<label class="sl-field"><span class="sl-lab">To</span><input class="sl-in" name="destination" value="<?= $val('destination') ?>" placeholder="ACC" required></label>
<label class="sl-field"><span class="sl-lab">Cut-off</span><input class="sl-in" type="datetime-local" name="cutoff_at" value="<?= $val('cutoff_at') ?>"></label>
<label class="sl-field"><span class="sl-lab">Departs</span><input class="sl-in" type="datetime-local" name="departs_at" value="<?= $val('departs_at') ?>" required></label>
<label class="sl-field"><span class="sl-lab">Carrier ETA</span><input class="sl-in" type="datetime-local" name="arrives_at" value="<?= $val('arrives_at') ?>"></label>
<div class="row g6"><label class="sl-field grow"><span class="sl-lab">Capacity</span><input class="sl-in mono" type="number" step="0.01" min="0" name="capacity_total" value="<?= ($v['capacity_unit'] ?? '') === 'kg' && $lb && (string) ($v['capacity_total'] ?? '') !== '' ? h((string) round((float) $v['capacity_total'] * 2.20462262, 2)) : $val('capacity_total') ?>"></label><label class="sl-field"><span class="sl-lab">Unit</span><select class="sl-sel native" name="capacity_unit"><?php foreach (['pkgs' => 'packages', 'kg' => $lb ? 'lb' : 'kg', 'ft3' => 'ft³'] as $uk => $ul): ?><option value="<?= $uk ?>"<?= ($v['capacity_unit'] ?? 'pkgs') === $uk ? ' selected' : '' ?>><?= $ul ?></option><?php endforeach; ?></select></label></div></div>
<label class="sl-field"><span class="sl-lab">Consolidations on board (comma separated)</span><input class="sl-in mono" name="consolidation_ids" value="<?= $val('consolidation_ids') ?>"></label>
<label class="sl-field"><span class="sl-lab">Notes</span><textarea class="sl-in" name="notes" rows="2"><?= $val('notes') ?></textarea></label>
<div class="row g8"><button type="submit" class="sl-btn"><i class="ic ic-sm i-check" aria-hidden="true"></i>Save</button><button type="button" class="sl-btn ghost" data-sl-close>Cancel</button></div></form></div>
<?php };
$form('fs-new', 'create', null);
if ($cur) {
    $form('fs-edit', 'update', $d['edit']);
?>
<div class="sl-dialog" id="fs-book" hidden><form class="sl-modal" data-sl-form<?= $lb && $cur['unit'] === 'kg' ? ' data-ft-kg="qty"' : '' ?> data-sl-reload action="ajax/sl/freight_schedule_ajax.php" method="post" role="dialog" aria-label="Book space">
<input type="hidden" name="op" value="book"><input type="hidden" name="id" value="<?= (int) $cur['id'] ?>">
<h2 class="sl-ct">Book space on <?= sl_v($cur, 'n') ?></h2><span class="mut sm">Booked now: <?= sl_v($cur, 'fill') ?></span>
<label class="sl-field"><span class="sl-lab">Add (<?= $lb && $cur['unit'] === 'kg' ? 'lb' : sl_v($cur, 'unit') ?>)</span><input class="sl-in mono" type="number" step="0.01" min="0.01" name="qty" required></label>
<label class="sl-field"><span class="sl-lab">For consolidation (optional)</span><input class="sl-in mono" name="consolidation"></label>
<div class="row g8"><button type="submit" class="sl-btn">Book</button><button type="button" class="sl-btn ghost" data-sl-close>Cancel</button></div></form></div>
<?php } ?>
<script>
document.addEventListener('formdata', function (e) {
  var n = e.target.getAttribute('data-ft-kg'), v = n && parseFloat(e.formData.get(n)), u = n && e.formData.get('capacity_unit');
  if (v && (u === null || u === 'kg')) e.formData.set(n, (Math.round(v / 2.20462262 * 100) / 100).toString());
});
</script>
<?php endif; ?>
