<?php
// Customers with parcels ready at the office and no home delivery asked for. Staff tick customers and
// channels, and each customer gets a personal link to choose a location and see / approve the price.
$cands = $d['offerCands'] ?? [];
$q = trim((string) ($_GET['q'] ?? ''));
$offerState = static function ($o): array {
    if (!$o) return ['', 'Never offered'];
    if ($o->request_id) return ['ok', 'Requested'];
    if ($o->declined_at) return ['bad', 'Declined'];
    if (strtotime((string) $o->expires_at) < time()) return ['', 'Link expired'];
    if ($o->opened_at) return ['warn', 'Opened ' . date('j M', strtotime((string) $o->opened_at))];
    return ['', 'Sent ' . date('j M', strtotime((string) $o->created_at))];
};
?>
<form class="row wrap g8" method="get" action="delivery_dispatch.php"><input type="hidden" name="state" value="offers"><input class="sl-in grow" type="search" name="q" value="<?= h($q) ?>" placeholder="Search customer, phone, locker or tracking"><button class="sl-btn ghost" type="submit">Search</button></form>
<?php if (!dl_offerReady()): ?><div class="sl-banner warn">Open Pricing, Maps and zones once to install the delivery offers table.</div><?php return; endif; ?>
<form class="col g12" method="post" action="ajax/sl/delivery_ajax.php" data-sl-form data-dl-offers>
<input type="hidden" name="op" value="offer_send"><input type="hidden" name="id" value="0">
<section class="sl-card col g12">
  <div class="row between wrap g12"><div class="col"><h2 class="sl-ct">Offer home delivery</h2><p class="mut sm" style="margin:0">These customers have parcels ready at the office and have not asked for delivery. Each one gets a personal link: they pick their location, see the price and approve it.</p></div>
  <div class="row wrap g8 dl-ch" role="group" aria-label="Send on"><?php foreach (DL_OFFER_CHANNELS as $ch => $label): ?><label class="dl-chip"><input type="checkbox" name="channels[]" value="<?= h($ch) ?>" checked> <?= h($label) ?></label><?php endforeach; ?></div></div>
  <div class="row between wrap g8"><label class="row g8 sm"><input type="checkbox" data-dl-all> Select all <?= count($cands) ?></label><button class="sl-btn" type="submit" data-dl-send disabled>Send delivery offer</button></div>
</section>
<section class="sl-card flush"><div class="sl-tw"><table class="sl-table"><thead><tr><th style="width:36px"></th><th>Customer</th><th>Ready parcels</th><th>Waiting</th><th>Last offer</th></tr></thead><tbody>
<?php foreach ($cands as $cu): [$tone, $label] = $offerState($cu['offer'] ?? null); $oldest = min(array_map(static fn($p) => strtotime($p['since']) ?: time(), $cu['parcels'])); ?>
<tr><td><input type="checkbox" name="customers[]" value="<?= (int) $cu['id'] ?>" aria-label="Offer delivery to <?= h($cu['name']) ?>" data-dl-pick></td>
<td class="wrap"><b><?= h($cu['name']) ?></b><br><small class="mut"><?= h(trim(($cu['phone'] ?: '') . ($cu['email'] ? ' · ' . $cu['email'] : '') . ($cu['locker'] ? ' · Locker ' . $cu['locker'] : ''), ' ·')) ?></small></td>
<td class="wrap"><?php foreach ($cu['parcels'] as $p): ?><span class="sl-pill"><?= h(strtoupper($p['module']) . ' ' . $p['trk']) ?></span> <?php endforeach; ?></td>
<td><?= max(0, (int) floor((time() - $oldest) / 86400)) ?> days</td>
<td><span class="sl-pill <?= h($tone) ?>"><?= h($label) ?></span></td></tr>
<?php endforeach; ?>
</tbody></table></div><?php if (!$cands): ?><div class="sl-empty">Every ready parcel already has a delivery request or is marked for pickup.</div><?php endif; ?></section>
</form>
<script>(function(){var f=document.querySelector('[data-dl-offers]');if(!f)return;var all=f.querySelector('[data-dl-all]'),btn=f.querySelector('[data-dl-send]');function sync(){var n=f.querySelectorAll('[data-dl-pick]:checked').length,c=f.querySelectorAll('.dl-ch input:checked').length;btn.disabled=!n||!c;btn.textContent=n?'Send delivery offer to '+n+' customer'+(n>1?'s':''):'Send delivery offer';}f.addEventListener('change',function(e){if(e.target===all)f.querySelectorAll('[data-dl-pick]').forEach(function(i){i.checked=all.checked;});sync();});})();</script>
