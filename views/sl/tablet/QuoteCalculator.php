<?php
/**
 * T-CQuote (cotizar.php): what a parcel costs, for each service side by side. Also open to visitors without an account.
 * $d = sl_quoteData(): public tariffs only, with the standard price where a route has none.
 */
$own = $slPhone['nav'];
include __DIR__ . '/_cust.php';
$slPhone['scripts'][] = 'dataJs/sl/tablet/cust.js';
$slPhone['scripts'][] = 'dataJs/sl/phone/charts.js';
$slPhone['tab'] = 'Ship';
$in = !empty($d['loggedIn']);
$customer = $in && sl_userIs('client');
if ($in && empty($GLOBALS['userData'])) $GLOBALS['userData'] = $GLOBALS['user']->cdp_getUserData(); // this page is open to all, so nobody has read who it is
if (!$customer) $slPhone['nav'] = $in ? $own : 'none';
$num = fn($v) => (float) $v > 0 ? rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.') : '';
$unit = rtrim((string) $d['unit'], 's');
$o = (int) $d['origin'] ?: (int) ($d['origins'][0]->id ?? 0);
$to = (int) $d['destiny'] ?: (int) ($d['dests'][0]->id ?? 0);
$flag = ['United States' => ['us', 'USA'], 'United Kingdom' => ['gb', 'UK'], 'Canada' => ['ca', 'Canada'], 'Ghana' => ['gh', 'Ghana'], 'Nigeria' => ['ng', 'Nigeria']];
$cats = [];
foreach (array_slice((array) $d['cats'], 0, 3) as $c) if (preg_match('/^[\p{L}\p{N} .\-]+$/u', (string) $c->name_item)) $cats[(int) $c->id] = str_replace('Ocean', 'Sea', preg_replace('/\s*Freight$/i', '', (string) $c->name_item));
$cat = isset($cats[(int) $d['cat']]) ? (int) $d['cat'] : (int) (array_key_first($cats) ?? 0);
// the same question for each service
$all = [];
if ((float) $d['weight'] > 0 && $d['origin'] && $d['destiny']) {
    $was = $_GET;
    foreach (array_keys($cats) as $k) { $_GET['cat'] = $k; $all[$k] = sl_quoteData($core); }
    $_GET = $was;
}
$line = []; // price by weight, further than the parcel asked for
if ($all) {
    $_GET['weight'] = max(20, min(50, (int) ceil((float) $d['weight'] / 10) * 10));
    foreach (array_keys($cats) as $k) { $_GET['cat'] = $k; $line[$k] = sl_quoteData($core)['chart']['values'] ?? []; }
    $_GET = $was;
}
$q = $all[$cat] ?? null;
$r = $q['result'] ?? null;
$cash = function (?array $r): array { // [large, small]
    if (!$r) return ['', ''];
    $l = $r['promo'] ? $r['promo']['local'] : trim((string) strtok($r['local'], 'a'));
    return $l !== '' ? [str_replace('GHS ', 'GH₵', $l), 'About ' . $r['total']] : [$r['total'], ''];
};
$fig = array_filter(array_map(fn($x) => $x['result'] ? (float) preg_replace('/[^\d.]/', '', $x['result']['total']) : null, $all), fn($x) => $x !== null);
$low = $fig ? array_keys($fig, min($fig)) : [];
$ic = fn(string $l) => stripos($l, 'air') !== false ? 'plane' : (stripos($l, 'sea') !== false ? 'ship' : 'truck');
[$main, $about] = $cash($r);
$go = $customer ? '<a class="tbtn pri" href="courier_add_client.php"><i class="ic i-plane" aria-hidden="true"></i>Ship a parcel</a>' : ($in ? '' : '<a class="tbtn" href="' . h(sl_route('Login')) . '">Sign in</a><a class="tbtn pri" href="' . h(sl_route('SignUp')) . '">Create an account</a>');
?>
<?= sl_tabletTop('Get a quote', $d['rate'] > 0 ? 'Today’s rate $1 = GH₵' . number_format((float) $d['rate'], 2) : '', $go) ?>
<main class="tc fit"><div class="cu-qt">
<form class="pn scr cu-qf" method="get" action="<?= h(sl_route('QuoteCalculator')) ?>" id="quote-form" data-tb-swap aria-label="Your parcel">
<div><b class="cu-h3">From</b><div class="cu-fg"><?php foreach ((array) $d['origins'] as $c): $f = $flag[$c->name] ?? ['', $c->name]; ?><label class="cu-ch"><input type="radio" name="origin" value="<?= (int) $c->id ?>"<?= $o === (int) $c->id ? ' checked' : '' ?>><?php if ($f[0] !== ''): ?><img src="assets/vendor/fonts/flags/4x3/<?= $f[0] ?>.svg" alt="" width="34" height="25"><?php endif; ?><b><?= h($f[1]) ?></b></label><?php endforeach; ?></div></div>
<div><b class="cu-h3">To</b><div class="cu-fg cu-f2"><?php foreach ((array) $d['dests'] as $c): $f = $flag[$c->name] ?? ['', $c->name]; ?><label class="cu-ch"><input type="radio" name="destiny" value="<?= (int) $c->id ?>"<?= $to === (int) $c->id ? ' checked' : '' ?>><?php if ($f[0] !== ''): ?><img src="assets/vendor/fonts/flags/4x3/<?= $f[0] ?>.svg" alt="" width="28" height="21"><?php endif; ?><b><?= h($f[1]) ?></b></label><?php endforeach; ?></div></div>
<div><div class="rowx"><label class="cu-h3" for="q-we" style="margin-right:auto">Weight</label><input class="cu-in cu-nm" id="q-we" name="weight" type="number" inputmode="decimal" min="0.01" step="0.01" required value="<?= h($num($d['weight'])) ?>" placeholder="0"><span class="cu-mu"><?= h($unit) ?></span></div><input type="range" class="cu-rg" min="0" max="50" step="0.5" value="<?= h($num($d['weight']) ?: '0') ?>" data-cu-range="q-we" aria-label="Weight in <?= h($unit) ?>"></div>
<div class="cu-sz"><b class="cu-h3">Size</b><svg viewBox="0 0 260 150" data-cu-box aria-hidden="true"><path fill="#C9975F"/><path fill="#D8A66C"/><path fill="#E6BC88"/><path fill="#F6E3BF"/></svg><div class="cu-3" style="padding:0"><?php foreach (['l' => 'Long', 'w' => 'Wide', 'h' => 'High'] as $k => $l): ?><label class="cu-fd"><span><?= $l ?></span><input class="cu-in" name="<?= $k ?>" type="number" inputmode="decimal" min="0" step="0.1" placeholder="in" value="<?= h($num($d[$k])) ?>"></label><?php endforeach; ?></div></div>
<div class="rowx"><label class="cu-h3" for="q-va" style="margin-right:auto">Worth</label><span class="cu-mu">$</span><input class="cu-in cu-nm" id="q-va" name="value" type="number" inputmode="decimal" min="0" step="0.01" placeholder="0" value="<?= h($num($d['value'])) ?>"></div>
<button type="submit" class="tbtn wide">See the price</button></form>
<div class="cu-qr" data-tb-part="quote" aria-live="polite"><input type="hidden" name="cat" form="quote-form" value="<?= $cat ?>">
<div class="cu-qs"><?php foreach ($cats as $k => $l): $x = $all[$k]['result'] ?? null; [$a, $b] = $cash($x); $on = $k === $cat; ?>
<a class="cu-sv<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['cat' => $k])) ?>" data-tb-swap><span class="rowx"><i class="ic i-<?= $ic($l) ?>" aria-hidden="true"></i><?php if (count($fig) > 1 && $low === [$k]): ?><span class="sl-pill delivered push">Cheapest</span><?php endif; ?></span><b><?= h($l) ?></b><strong><?= h($a !== '' ? $a : '–') ?></strong><small><?= h($a !== '' ? $b : ($all ? 'No price yet' : 'Add the weight')) ?></small></a><?php endforeach; ?></div>
<?php if ($r): $pr = $r['promo']; $ser = [];
foreach (array_keys($cats) as $i => $k) if (!empty($line[$k])) { $v = $line[$k]; $same = array_search($v, array_column($ser, 'v'), true); if ($same !== false) $ser[$same]['l'] .= ', ' . $cats[$k]; else $ser[] = ['l' => $cats[$k], 'v' => $v, 'c' => $i + 1]; } ?>
<div class="cu-qb"><section class="pn cu-qw" aria-label="Price by weight"><div class="ph in"><h2>Price by weight</h2></div><div style="padding:4px 20px 20px"><?= sl_phoneSquareTable(['x' => range(1, $n = count($ser[0]['v'] ?? [])), 'xl' => array_map(fn($w) => $w . ' ' . $unit, range(1, max(1, $n))), 'nc' => true, 'pre' => '$', 'avg' => true, 'last' => true, 'title' => 'Price by weight in dollars', 'series' => array_map(fn($s) => [count($ser) > 1 ? $s['l'] : 'Price', $s['c'], $s['v']], $ser)]) ?><?php if (count($ser) === 1 && count($cats) > 1): ?><p class="cu-mu" style="margin-top:12px">The same price for <?= h(implode(', ', $cats)) ?></p><?php endif; ?></div></section>
<section class="pn cu-qp" aria-label="The price"><div class="cu-mu"><?= h($cats[$cat] ?? '') ?></div><div class="cu-tot"><?= h($main) ?></div><?php if ($about !== ''): ?><div class="cu-mu"><?= h($about) ?></div><?php endif; ?>
<div style="margin-top:12px"><?= sl_cuLine($r['charge'] . ' ' . $unit . ' at ' . $r['perUnit'], $r['freight']) ?><?php if ($pr) echo sl_cuLine($pr['offer'] . ($pr['code'] !== '' ? ', ' . $pr['code'] : ''), '−' . $pr['save']); if ($pr) echo sl_cuLine('You pay', $r['total'], 't'); if ($r['minApplied']) echo sl_cuLine('Lowest price', 'Used'); ?></div>
<div class="cu-hr"><?= sl_cuLine('On the scale', $num($d['weight']) . ' ' . $unit) ?><?= sl_cuLine('By size', (float) str_replace(',', '', $r['vol']) > 0 ? $r['vol'] . ' ' . $unit : 'Not given') ?><?= sl_cuLine('You pay for', $r['charge'] . ' ' . $unit) ?><?php if ($r['declared'] !== '') echo sl_cuLine('Worth', $r['declared']); ?></div>
<div class="cu-end"><small class="cu-mu">The final price comes after we weigh it. Customs duty is extra.</small><?php if ($customer): ?><a class="tbtn red wide" href="courier_add_client.php">Ship this</a><a class="tbtn wide" href="prealert_add.php" data-tb-pane>Tell us it is coming</a><?php elseif (!$in): ?><a class="tbtn red wide" href="<?= h(sl_route('SignUp')) ?>">Get a shipping address</a><?php endif; ?></div></section></div>
<?php else: ?><section class="pn" style="flex:1"><div class="none" style="flex:1"><i class="ic i-tag" aria-hidden="true"></i><b><?= h(($q['error'] ?? '') !== '' ? $q['error'] : 'Add the weight to see the price') ?></b></div></section><?php endif; ?></div>
</div></main>
