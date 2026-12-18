<?php
/**
 * Promotions (promos.php): list, add and change time-limited price cuts (helpers/promos.php).
 * While one runs, customers see a ribbon on every page, a promo card on their dashboard and the promo price in the
 * rate calculator; new shipments start from the promo price. Saves to ajax/sl/promos_ajax.php.
 * $d: rows[], edit|null, canEdit, sym, themes, countries[], cats[], standard
 */
$e = $d['edit'];
$sym = $d['sym'];
$money = fn($v) => $sym . number_format((float) $v, 2);
$pill = ['running' => ['Running now', 'delivered'], 'scheduled' => ['Scheduled', 'transit'], 'ended' => ['Ended', 'plain'], 'off' => ['Switched off', 'plain']];
$dt = fn($v) => date('j M Y, g:i a', strtotime((string) $v));
$catName = fn($c) => trim(html_entity_decode((string) $c->name_item, ENT_QUOTES));
?>
<div class="sl-wrap col g16 pm-page">
<div class="sl-head"><div><h1 class="sl-title">Promotions</h1><p class="sl-lede">Cut prices for a set time. While a promotion runs, customers see it on every page, on their dashboard with a countdown, and in the rate calculator with the usual price crossed out. New shipments start from the promo price.</p></div>
<div class="row g8 wrap"><a class="sl-btn ghost" href="<?= h(sl_route('QuoteCalculator')) ?>" target="_blank" rel="noopener">See the rate calculator</a><?php if ($d['canEdit'] && !$e): ?><a class="sl-btn" href="promos.php?edit=new"><i class="ic ic-sm i-plus" aria-hidden="true"></i>New promotion</a><?php endif; ?></div></div>

<?php if ($e && $d['canEdit']): $th = $d['themes']; ?>
<div class="pm-edit">
<form class="sl-card col g16" data-sl-form action="ajax/sl/promos_ajax.php" method="post" id="pm-form">
<input type="hidden" name="op" value="save"><input type="hidden" name="id" value="<?= (int) $e->id ?>">
<h2 class="sl-ct"><?= $e->id ? 'Change promotion' : 'New promotion' ?></h2>
<div class="grid cols2">
<label class="sl-field"><span class="sl-lab">Name (for staff)</span><input class="sl-in" name="title" maxlength="120" required value="<?= h($e->title) ?>" placeholder="e.g. December air sale"></label>
<label class="sl-field"><span class="sl-lab">Promo code <span class="mut">(optional, shown to customers)</span></span><input class="sl-in mono" name="code" maxlength="40" value="<?= h($e->code) ?>" placeholder="e.g. XMAS20"></label>
</div>
<label class="sl-field"><span class="sl-lab">Headline customers see</span><input class="sl-in" name="headline" maxlength="190" value="<?= h($e->headline) ?>" placeholder="e.g. Holiday air freight sale" data-pm="headline"></label>
<label class="sl-field"><span class="sl-lab">More details <span class="mut">(optional)</span></span><textarea class="sl-in" name="details" rows="2" maxlength="1000" placeholder="e.g. Book before 20 December. Applies to parcels weighed during the promotion." data-pm="details"><?= h($e->details) ?></textarea></label>
<div class="grid cols2">
<label class="sl-field"><span class="sl-lab">How the price changes</span><select class="sl-in" name="kind" data-pm="kind">
<?php foreach (['percent' => 'Percentage off', 'amount' => 'Amount off per lb', 'price' => 'New price per lb'] as $k => $l): ?><option value="<?= $k ?>"<?= $e->kind === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label>
<label class="sl-field"><span class="sl-lab" data-pm-vlab>Discount</span><input class="sl-in" name="value" type="number" inputmode="decimal" step="0.01" min="0.01" required value="<?= h($e->value === '' ? '' : rtrim(rtrim(number_format((float) $e->value, 2, '.', ''), '0'), '.')) ?>" data-pm="value"></label>
</div>
<div class="grid cols3">
<label class="sl-field"><span class="sl-lab">Service</span><select class="sl-in" name="category"><option value="0">Every service</option><?php foreach ($d['cats'] as $c): ?><option value="<?= (int) $c->id ?>"<?= (int) $e->category_id === (int) $c->id ? ' selected' : '' ?>><?= h($catName($c)) ?></option><?php endforeach; ?></select></label>
<label class="sl-field"><span class="sl-lab">From</span><select class="sl-in" name="origin"><option value="0">Any country</option><?php foreach ($d['countries'] as $c): ?><option value="<?= (int) $c->id ?>"<?= (int) $e->origin_id === (int) $c->id ? ' selected' : '' ?>><?= h($c->name) ?></option><?php endforeach; ?></select></label>
<label class="sl-field"><span class="sl-lab">To</span><select class="sl-in" name="destiny"><option value="0">Any country</option><?php foreach ($d['countries'] as $c): ?><option value="<?= (int) $c->id ?>"<?= (int) $e->destiny_id === (int) $c->id ? ' selected' : '' ?>><?= h($c->name) ?></option><?php endforeach; ?></select></label>
</div>
<div class="grid cols2">
<label class="sl-field"><span class="sl-lab">Starts</span><input class="sl-in" type="datetime-local" name="starts" required value="<?= h(substr(str_replace(' ', 'T', (string) $e->starts_at), 0, 16)) ?>"></label>
<label class="sl-field"><span class="sl-lab">Ends</span><input class="sl-in" type="datetime-local" name="ends" required value="<?= h(substr(str_replace(' ', 'T', (string) $e->ends_at), 0, 16)) ?>"></label>
</div>
<div class="sl-field"><span class="sl-lab">Colour</span><div class="pm-themes" role="radiogroup" aria-label="Colour">
<?php foreach ($th as $k => $t): ?><label class="pm-theme" style="--a:<?= h($t[1]) ?>;--b:<?= h($t[2]) ?>"><input type="radio" name="theme" value="<?= h($k) ?>"<?= $e->theme === $k ? ' checked' : '' ?> data-pm="theme" data-a="<?= h($t[1]) ?>" data-b="<?= h($t[2]) ?>" data-ink="<?= h($t[3]) ?>"><span aria-hidden="true"></span><?= h($t[0]) ?></label><?php endforeach; ?>
</div></div>
<label class="row g8 sm"><input type="checkbox" name="active" value="1"<?= (int) $e->active ? ' checked' : '' ?>> Switched on (it runs between the start and the end)</label>
<input type="hidden" name="active" value="0" disabled data-pm-off>
<div class="row g8 wrap"><button type="submit" class="sl-btn"><?= $e->id ? 'Save promotion' : 'Create promotion' ?></button><a class="sl-btn ghost" href="promos.php">Cancel</a></div>
</form>
<aside class="col g12 pm-preview" aria-label="Preview">
<b class="fw5">What customers see</b>
<div class="pr-ribbon" data-pm-ribbon><span class="pr-tag"><span aria-hidden="true">&#127881;</span>Promo</span><span class="pr-offer" data-pm-offer></span><span class="grow"><b data-pm-head></b></span><span class="pr-clock">Ends soon</span><a class="pr-go" href="#" tabindex="-1">See the new prices</a></div>
<section class="pr-hero" data-pm-hero style="grid-template-columns:1fr"><div><span class="pr-tag"><span aria-hidden="true">&#127881;</span>Limited-time promo</span><h2 data-pm-head></h2><div class="pr-big" data-pm-offer></div>
<?php if ($d['standard'] > 0): ?><div class="pr-was" data-pm-was><span>Usual price <s><?= h($money($d['standard'])) ?></s></span><span>Promo price <b data-pm-now></b> per lb</span></div><?php endif; ?>
<p style="margin-top:10px" data-pm-details></p></div></section>
<p class="mut sm">The usual price here is the standard price per lb from Settings (<?= h($money($d['standard'])) ?>). Route prices are cut the same way.</p>
</aside>
</div>
<?php endif; ?>

<?php if (!$d['rows'] && !$e): ?>
<div class="sl-card col g8 pm-empty"><b class="fw5">No promotions yet</b><span class="mut">Create one to cut prices for a while. Customers see it everywhere until it ends.</span><?php if ($d['canEdit']): ?><a class="sl-btn" style="align-self:flex-start" href="promos.php?edit=new">New promotion</a><?php endif; ?></div>
<?php endif; ?>

<?php if ($d['rows']): ?>
<div class="pm-list">
<?php foreach ($d['rows'] as $r): [$pl, $pc] = $pill[$r->state]; $t = $d['themes'][$r->theme] ?? $d['themes']['sunset']; ?>
<article class="sl-card col g10 pm-card<?= $r->state === 'running' ? ' live' : '' ?>" style="--a:<?= h($t[1]) ?>;--b:<?= h($t[2]) ?>">
<div class="row between g8 wrap"><span class="sl-pill <?= $pc ?>"><?= $pl ?></span><span class="pm-offer"><?= h($r->offer) ?></span></div>
<div class="col g4"><b class="pm-h"><?= h($r->headline !== '' ? $r->headline : $r->title) ?></b><?php if ($r->headline !== '' && $r->headline !== $r->title): ?><span class="mut sm"><?= h($r->title) ?></span><?php endif; ?></div>
<div class="col g4 sm"><span><i class="ic ic-sm i-route" aria-hidden="true"></i> <?= h($r->scope) ?></span><span><i class="ic ic-sm i-calendar" aria-hidden="true"></i> <?= h($dt($r->starts_at)) ?> to <?= h($dt($r->ends_at)) ?></span><?php if ($r->code !== ''): ?><span>Code <b class="mono"><?= h($r->code) ?></b></span><?php endif; ?>
<?php if ($r->example && $r->example[1] < $r->example[0]): ?><span>Standard price <s class="mut"><?= h($money($r->example[0])) ?></s> → <b><?= h($money($r->example[1])) ?></b> per lb</span><?php endif; ?></div>
<?php if ($d['canEdit']): ?>
<div class="row g6 wrap pm-acts">
<a class="sl-btn ghost sm" href="promos.php?edit=<?= (int) $r->id ?>"><i class="ic ic-sm i-edit" aria-hidden="true"></i>Edit</a>
<form data-sl-form action="ajax/sl/promos_ajax.php" method="post"><input type="hidden" name="op" value="toggle"><input type="hidden" name="id" value="<?= (int) $r->id ?>"><input type="hidden" name="active" value="<?= (int) $r->active ? 0 : 1 ?>"><button type="submit" class="sl-btn ghost sm"><?= (int) $r->active ? 'Switch off' : 'Switch on' ?></button></form>
<?php if ($r->state === 'running' || $r->state === 'scheduled'): ?><a class="sl-btn ghost sm" href="<?= h(sl_route('CommsSend') . '?' . http_build_query(['mode' => 'campaign', 'goal' => ($r->headline !== '' ? $r->headline : $r->title) . ': ' . $r->offer . ($r->scope !== 'Every service and route' ? ' on ' . $r->scope : '') . ', until ' . date('j F', strtotime((string) $r->ends_at)) . ($r->code !== '' ? '. Code ' . $r->code : '')])) ?>"><i class="ic ic-sm i-send" aria-hidden="true"></i>Tell customers</a><?php endif; ?>
<form data-sl-form action="ajax/sl/promos_ajax.php" method="post" data-pm-confirm="Delete this promotion?"><input type="hidden" name="op" value="delete"><input type="hidden" name="id" value="<?= (int) $r->id ?>"><button type="submit" class="sl-ib" aria-label="Delete <?= h($r->title) ?>"><i class="ic ic-sm i-trash" aria-hidden="true"></i></button></form>
</div>
<?php endif; ?>
</article>
<?php endforeach; ?>
</div>
<?php endif; ?>
</div>
<script>
(function () {
  // Ask before deleting (runs before the shared form handler).
  document.addEventListener('submit', function (e) { var f = e.target.closest && e.target.closest('[data-pm-confirm]'); if (f && !confirm(f.getAttribute('data-pm-confirm'))) { e.preventDefault(); e.stopImmediatePropagation(); } }, true);
  var f = document.getElementById('pm-form'); if (!f) return;
  var std = <?= json_encode((float) $d['standard']) ?>, sym = <?= json_encode($sym) ?>;
  var on = f.querySelector('input[name="active"][type="checkbox"]'), off = f.querySelector('[data-pm-off]');
  function sync() { off.disabled = on.checked; }
  on.addEventListener('change', sync); sync();
  function q(s) { return document.querySelectorAll(s); }
  function draw() {
    var kind = f.kind.value, v = parseFloat(f.value.value) || 0, head = f.headline.value.trim() || f.title.value.trim() || 'Your headline', t = f.querySelector('[name="theme"]:checked');
    var n = (Math.round(v * 100) / 100).toString(), offer = kind === 'percent' ? n + '% off' : kind === 'amount' ? sym + v.toFixed(2) + ' off per lb' : 'Now ' + sym + v.toFixed(2) + ' per lb';
    var now = kind === 'percent' ? std * (1 - Math.min(100, v) / 100) : kind === 'amount' ? Math.max(0, std - v) : Math.min(std, v);
    document.querySelector('[data-pm-vlab]').textContent = kind === 'percent' ? 'Percentage off' : kind === 'amount' ? 'Amount off per lb (' + sym.trim() + ')' : 'New price per lb (' + sym.trim() + ')';
    q('[data-pm-offer]').forEach(function (x) { x.textContent = v > 0 ? offer : 'Your offer'; });
    q('[data-pm-head]').forEach(function (x) { x.textContent = head; });
    var d = document.querySelector('[data-pm-details]'); if (d) d.textContent = f.details.value.trim();
    var w = document.querySelector('[data-pm-was]'); if (w) { w.hidden = !(v > 0 && now < std); var b = document.querySelector('[data-pm-now]'); if (b) b.textContent = sym + now.toFixed(2); }
    if (t) q('[data-pm-ribbon],[data-pm-hero]').forEach(function (x) { x.style.setProperty('--pr-a', t.getAttribute('data-a')); x.style.setProperty('--pr-b', t.getAttribute('data-b')); x.style.setProperty('--pr-ink', t.getAttribute('data-ink')); });
  }
  f.addEventListener('input', draw); f.addEventListener('change', draw); draw();
})();
</script>
