<?php
/**
 * T-Rates: what is charged for air, sea and delivery, with a price to try beside it (shipping_tariffs.php).
 * $d = views/sl/data/tariffs.php; the tried price is the public calculator's own (sl_quoteData, GET cat, origin, destiny, weight, l, w, h, value). GET tab.
 */
require_once __DIR__ . '/_money.php';
require_once CDP_ROOT . '/helpers/sl_modules.php';
require_once CDP_ROOT . '/views/sl/data/portal.php';
$slPhone['nav'] = 'staff';
$can = $d['can'];
$seaOn = sl_moduleEnabled('sea');
$tab = (string) ($_GET['tab'] ?? 'air');
if (!in_array($tab, ['air', 'sea', 'delivery'], true) || ($tab === 'sea' && !$seaOn)) $tab = 'air';
$ic = $tab === 'sea' ? 'ship' : 'plane';
$bands = array_values(array_filter($d['bands'], fn($r) => $r['icon'] === $ic));
$fx = (float) ($core->exchange_rate ?? 0);
$quote = sl_quoteData($core);
if (!$quote['asked'] && $quote['origins'] && $quote['dests']) { $quote['origin'] = (int) $quote['origins'][0]->id; $quote['destiny'] = (int) $quote['dests'][0]->id; }
$row = function (array $r): string { $off = isset($r['set']) && !$r['set']; return sl_tmRow($r['icon'], $r['t'], $r['s'], '<b' . ($off ? ' class="wn"' : '') . '>' . h($r['v']) . '</b>', '', 'plain'); };
$more = array_filter([
    $d['canSend'] && sl_phoneMayOpen(sl_route('SendPrices')) ? ['icon' => 'send', 'label' => 'Send prices', 'sub' => 'To customers by message', 'href' => sl_route('SendPrices')] : null,
    sl_navAllowed(['manage_taxes_and_fees', 'view_tools', 'manage_freight'], []) ? ['icon' => 'tag', 'label' => 'Offers', 'sub' => 'Discounts customers can use', 'href' => sl_route('Promos')] : null,
    sl_phoneMayOpen(sl_route('QuoteCalculator')) ? ['icon' => 'globe', 'label' => 'Public calculator', 'href' => sl_route('QuoteCalculator')] : null,
]);
if ($more) sl_phoneSheet('more', 'More actions', implode('', array_map('sl_phoneSheetRow', $more)));
$edit = $tab === 'delivery' ? ($can['delivery'] ? sl_tariffsEditUrl('delivery') : '') : ($can['taxes'] ? sl_tariffsEditUrl('taxes') : '');
echo sl_tmCss() . sl_tabletTop('Rates', $fx > 0 ? '$1 is GH₵' . number_format($fx, 2) . ' today' : '', ($more ? sl_tabletIcon('more', 'More actions', '', 'data-sheet="more" aria-haspopup="dialog"') : '') . '<a class="tbtn' . ($can['taxes'] ? ' pri' : '') . '" href="rate_bands.php"><i class="ic i-route" aria-hidden="true"></i>Prices by route</a>');
$num = fn($v) => (float) $v > 0 ? rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.') : '';
$pick = function (string $name, array $opts, int $now): string { $o = '<select name="' . $name . '">'; foreach ($opts as $v => $l) $o .= '<option value="' . (int) $v . '"' . ($v === $now ? ' selected' : '') . '>' . h($l) . '</option>'; return $o . '</select>'; };
$names = fn(array $a, string $f) => array_combine(array_map(fn($c) => (int) $c->id, $a), array_map(fn($c) => html_entity_decode((string) $c->$f, ENT_QUOTES), $a));
$r = $quote['result'];
$promo = $r['promo'] ?? null;
?>
<main class="tc fit"><div class="sp2 tm-rates">
<section class="pn tm-pn" aria-label="Rates" data-tb-part="list"><div class="top tm-rt"><nav class="chips" aria-label="Rate group"><?php foreach (array_filter(['air' => ['plane', 'Air'], 'sea' => $seaOn ? ['ship', 'Sea'] : null, 'delivery' => ['truck', 'Delivery']]) as $k => [$i, $l]): ?><a data-tb-swap href="<?= h(sl_url(['tab' => $k === 'air' ? null : $k])) ?>"<?= $k === $tab ? ' class="on" aria-current="true"' : '' ?>><i class="ic ic-sm i-<?= $i ?>" aria-hidden="true"></i><?= $l ?></a><?php endforeach; ?></nav></div>
<div class="tm-d"><?php if ($tab === 'delivery'): ?>
<?php if (!$d['deliveryOn']): ?><div class="none"><i class="ic i-truck" aria-hidden="true"></i><b>Door delivery is off</b><small>Customers collect at the hub</small></div><?php else: ?><div class="tm-ls"><?= implode('', array_map($row, $d['delivery'])) ?></div><?php if ($d['zoneMode']): ?><div><div class="ph"><h2>Delivery zones</h2></div><?php if ($d['zones']): ?><div class="tm-ls"><?= implode('', array_map($row, $d['zones'])) ?></div><?php else: ?><?= sl_tabNone('pin', 'No zone yet', $can['delivery'] && sl_phoneMayOpen('delivery_zones.php') ? 'Add a zone' : '', 'delivery_zones.php') ?><?php endif; ?></div><?php endif; ?><?php endif; ?>
<?php else: ?><div class="tm-ls"><?php foreach ($d['freight'] as $f) echo $row(['icon' => $f['icon'] === 'plane' ? $ic : $f['icon'], 's' => str_replace(', air and sea', '', $f['s'])] + $f); ?></div>
<div><div class="ph"><h2>Added on top</h2></div><div class="tm-ls"><?= implode('', array_map($row, $d['charges'])) ?></div></div>
<div><div class="ph"><h2>By route</h2><a class="lk" href="rate_bands.php">All routes</a></div><?php if ($bands): ?><div class="tm-ls"><?php foreach ($bands as $b) echo $row(['icon' => 'route', 't' => str_replace(' → ', ' to ', $b['t'])] + $b); ?></div><?php else: ?><div class="none"><i class="ic i-route" aria-hidden="true"></i><b>No route has its own price</b><small>Every route uses the freight price</small></div><?php endif; ?></div><?php endif; ?></div>
<?php if ($edit !== ''): ?><div class="foot"><a class="tbtn wide" href="<?= h($edit) ?>"><i class="ic i-edit" aria-hidden="true"></i><?= $tab === 'delivery' ? 'Change delivery prices' : 'Change these prices' ?></a></div><?php endif; ?></section>
<section class="pn tm-pn" aria-label="Try a price" data-tb-part="side"><div class="ph in"><h2>Try a price</h2></div>
<form method="get" action="<?= h(sl_self()) ?>" data-tb-swap class="tm-d"><?php if ($tab !== 'air'): ?><input type="hidden" name="tab" value="<?= h($tab) ?>"><?php endif; ?>
<div class="tm-2"><label class="fld">From<?= $pick('origin', $names($quote['origins'], 'name'), (int) $quote['origin']) ?></label><label class="fld">To<?= $pick('destiny', $names($quote['dests'], 'name'), (int) $quote['destiny']) ?></label></div>
<div class="tm-2"><label class="fld">Weight, <?= h(rtrim((string) $quote['unit'], 's')) ?><input name="weight" type="number" inputmode="decimal" min="0.01" step="0.01" required value="<?= h($num($quote['weight'])) ?>" placeholder="7"></label><label class="fld">Sent as<?= $pick('cat', [0 => 'Any kind'] + $names($quote['cats'], 'name_item'), (int) $quote['cat']) ?></label></div>
<div class="fld"><span>Size in inches: length, width, height</span><div class="tm-3"><input name="l" type="number" inputmode="decimal" min="0" step="0.1" aria-label="Length" value="<?= h($num($quote['l'])) ?>"><input name="w" type="number" inputmode="decimal" min="0" step="0.1" aria-label="Width" value="<?= h($num($quote['w'])) ?>"><input name="h" type="number" inputmode="decimal" min="0" step="0.1" aria-label="Height" value="<?= h($num($quote['h'])) ?>"></div></div>
<?php if ($quote['error'] !== ''): ?><div class="note wn" role="alert"><i class="ic i-alert" aria-hidden="true"></i><span><?= h($quote['error']) ?></span></div><?php endif; ?>
<?php if ($r): ?><div class="tm-ink" aria-live="polite"><small>Customer pays for freight</small><b><?= h($r['total']) ?></b><?php if ($promo ? $promo['local'] !== '' : $r['local'] !== ''): ?><small><?= h($promo ? $promo['local'] : $r['local']) ?></small><?php endif; ?><dl><div><dt><?= h($r['charge'] . ' ' . rtrim((string) $quote['unit'], 's') . ' at ' . $r['perUnit']) ?></dt><dd><?= h($r['freight']) ?></dd></div><?php if ($promo): ?><div><dt><?= h($promo['headline']) ?></dt><dd>−<?= h($promo['save']) ?></dd></div><?php endif; ?><div><dt>Price used</dt><dd><?= h($r['standard'] ? 'Freight price' : 'Route, ' . $r['band'] . ' ' . rtrim((string) $quote['unit'], 's')) ?></dd></div><?php if ((float) $r['vol'] > 0): ?><div><dt>Weight by size</dt><dd><?= h($r['vol'] . ' ' . rtrim((string) $quote['unit'], 's')) ?></dd></div><?php endif; ?></dl></div><?php endif; ?>
<button type="submit" class="tbtn pri wide">Show the price</button></form></section>
</div></main>
