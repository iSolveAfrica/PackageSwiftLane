<?php
/**
 * M-CBillChange: the price of one parcel before and after a recorded change (bill_change.php, sl_billChangeData()).
 * No recorded change: today's price and an honest line, never an invented "before".
 */
require_once __DIR__ . '/_cmore.php';
$slPhone['tab'] = 'Bills';
echo '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/phone-j.css')) . '">';
if (!empty($d['off'])): ?>
<?= sl_phoneTop('Bill change', '', ['back' => sl_route('MyParcels')], sl_custMore('')) ?>
<main class="mx-body"><section class="v2-wall" style="display:flex"><span><i class="ic i-lock" aria-hidden="true"></i></span><b>Money tools are switched off</b><p>Your parcels, tracking and pickup codes work as normal. Ask the hub about anything you owe.</p><a class="mx-btn v2-keep" href="<?= h(sl_route('MyParcels')) ?>">Back to my parcels</a></section></main>
<?php return; endif;
if (!empty($d['missing'])): ?>
<?= sl_phoneTop('Bill change', '', ['back' => sl_route('MyBills')], sl_custMore('')) ?>
<main class="mx-body"><?= sl_phoneState('receipt', 'We cannot find this bill', 'It is not on your account, or it was removed.', [['My bills', sl_route('MyBills')]], 'bad') ?></main>
<?php return; endif;
$p = $d['p']; $c = $d['change']; $now = sl_moneyExact($d['now']);
$ask = 'support.php?q=' . rawurlencode($c ? 'The bill for ' . $p['trk'] . ' changed from ' . sl_moneyExact($c['was']) . ' to ' . $now . '. Why did it change?' : 'A question about the bill for ' . $p['trk']);
?>
<?= sl_phoneTop('Bill change', $p['trk'], ['back' => $p['href']], sl_custMore('', [['icon' => 'receipt', 'label' => 'My bills', 'href' => sl_route('MyBills')], ['icon' => 'box', 'label' => 'Open the parcel', 'href' => $p['href']]])) ?>
<main class="mx-body">
<?php if ($c): ?>
<?= sl_phoneState('receipt', 'This bill changed', ($c['wNow'] !== null && (float) $c['wNow'] !== (float) $c['wWas'] ? 'The weight of your parcel was updated on ' : 'The price of your parcel was updated on ') . sl_date($c['at'], 'j M') . ' at ' . sl_date($c['at'], 'H:i') . '.', [], 'wait') ?>
<div class="v2-cols"><div class="v2-ba"><small>Before</small><b><?= h(sl_moneyExact($c['was'])) ?></b><?= $c['wWas'] !== null ? '<small>' . h(sl_weight($c['wWas'])) . '</small>' : '' ?></div><div class="v2-ba"><small>Now</small><b><?= h($now) ?></b><?= $c['wNow'] !== null || $p['weight'] !== '' ? '<small>' . h($c['wNow'] !== null ? sl_weight($c['wNow']) : $p['weight']) . '</small>' : '' ?></div></div>
<section class="mx-card mx-kv"><div><span><i class="ic ic-sm i-hash" aria-hidden="true"></i>Parcel</span><b class="mono"><?= h($p['trk']) ?></b></div><?php if ($c['by'] !== ''): ?><div><span><i class="ic ic-sm i-user" aria-hidden="true"></i>Changed by</span><b><?= h($c['by']) ?></b></div><?php endif; ?><div><span><i class="ic ic-sm i-clock" aria-hidden="true"></i>Changed</span><b><?= h(sl_date($c['at'], 'D j M, H:i')) ?></b></div><div><span><i class="ic ic-sm i-dollar" aria-hidden="true"></i>Difference</span><b><?= h(($d['now'] >= $c['was'] ? '+' : '−') . sl_moneyExact(abs($d['now'] - $c['was']))) ?></b></div></section>
<?php else: ?>
<?= sl_phoneState('receipt', 'No price change on record', $d['now'] > 0 ? 'We have no record of this bill going up or down.' : 'This parcel has no price yet.', [], 'ok') ?>
<section class="mx-card mx-kv"><div><span><i class="ic ic-sm i-hash" aria-hidden="true"></i>Parcel</span><b class="mono"><?= h($p['trk']) ?></b></div><?php if ($p['weight'] !== ''): ?><div><span><i class="ic ic-sm i-box" aria-hidden="true"></i>Weight</span><b><?= h($p['weight']) ?></b></div><?php endif; ?><div><span><i class="ic ic-sm i-dollar" aria-hidden="true"></i>Price now</span><b><?= $d['now'] > 0 ? h($now) : 'Not set' ?></b></div></section>
<?php endif; ?>
<div class="mx-btns"><?php if ($d['payHref'] !== ''): ?><a class="mx-btn go" href="<?= h($d['payHref']) ?>"><?= $c ? 'Accept ' . h($now) . ' and pay' : 'Pay ' . h($now) ?></a><?php endif; ?><a class="mx-btn sec" href="<?= h($ask) ?>"><i class="ic ic-sm i-message" aria-hidden="true"></i>Ask about this</a></div>
<p class="mx-note"><?= $d['unpaid'] ? 'Nothing has been charged.' : ($d['paid'] ? 'This bill is paid.' : '') ?></p>
</main>
