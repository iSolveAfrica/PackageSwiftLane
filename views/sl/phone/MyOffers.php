<?php
/** M-CPromo: the offers running now (my_offers.php, sl_myOffersData()). Prices come from the standard price and the promotion itself; nothing runs = an honest empty state. */
require_once __DIR__ . '/_cmore.php';
$slPhone['tab'] = 'Home';
$m = fn($v) => sl_moneyExact($v);
$gh = fn($v) => $d['rate'] > 0 && !(function_exists('sl_showGhs') && sl_showGhs()) ? 'GH₵' . number_format((float) $v * $d['rate'], 2) : '';
$kv = fn($i, $l, $v, $c = '') => '<div><span><i class="ic ic-sm i-' . $i . '" aria-hidden="true"></i>' . h($l) . '</span><b' . ($c ? ' class="' . $c . '"' : '') . '>' . h($v) . '</b></div>';
$n = count($d['offers']);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-j.css')) ?>">
<?= sl_phoneTop('Offers', $n > 1 ? $n . ' running now' : '', ['back' => sl_route('Main')], sl_custMore($n ? $d['offers'][0]['headline'] . ': ' . $d['offers'][0]['offer'] : 'Offers')) ?>
<main class="mx-body">
<?php if (!$n): ?>
<?= sl_phoneState('tag', 'No offers right now', 'When we run one it shows here and on your home screen. Your usual prices apply.', array_values(array_filter([['See prices', sl_route('QuoteCalculator')], cdp_financeEnabled() ? ['My rewards', 'my_rewards.php', true] : null]))) ?>
</main>
<?php return; endif; ?>
<?php foreach ($d['offers'] as $o): $w = $d['weight']; ?>
<section class="v2-promo" data-jo-box><small><?= h($o['scope']) ?></small><b><?= h($o['headline']) ?></b><?php if ($o['now'] !== null): ?><span class="pr"><b><?= h($m($o['now'])) ?></b><s aria-label="usual price"><?= h($m($o['was'])) ?></s><small>per <?= h($d['unit']) ?></small></span><?php else: ?><span class="pr"><b><?= h($o['offer']) ?></b></span><?php endif; ?>
<div class="v2-cd" role="timer" aria-label="Time left" data-jo-ends="<?= (int) $o['endsTs'] ?>"><span><b data-d>–</b> days</span><span><b data-h>–</b> h</span><span><b data-m>–</b> min</span></div></section>
<section class="mx-card mx-kv"><?php
echo $kv('spark', 'Offer', $o['offer']);
if ($o['code'] !== '') echo $kv('tag', 'Code', $o['code'], 'mono');
echo $kv('route', 'For', $o['scope']) . $kv('calendar', 'From', sl_date($o['from'], 'D j M')) . $kv('clock', 'Ends', sl_date($o['ends'], 'D j M, H:i'));
?></section>
<?php if ($o['details'] !== ''): ?><p class="mx-note"><?= nl2br(h($o['details'])) ?></p><?php endif; ?>
<?php if ($o['now'] !== null): $q = $w > 0 ? $w : 1; ?>
<div class="mx-sec"><h2>What you would pay</h2></div>
<div class="v2-cols"><div class="v2-ba"><small>Usual, <?= h(rtrim(rtrim(number_format($q, 1), '0'), '.') . ' ' . $d['unit']) ?></small><b><?= h($m($o['was'] * $q)) ?></b><?php if ($gh(1) !== ''): ?><small><?= h($gh($o['was'] * $q)) ?></small><?php endif; ?></div><div class="v2-ba ok"><small>With the offer</small><b><?= h($m($o['now'] * $q)) ?></b><?php if ($gh(1) !== ''): ?><small><?= h($gh($o['now'] * $q)) ?></small><?php endif; ?></div></div>
<p class="mx-note"><?= $w > 0 ? 'Worked out on the weight of your last air shipment, ' . h($d['weightOf']) . '. ' : '' ?>Weight charge only: insurance and other charges are extra.</p>
<?php endif; ?>
<div class="mx-btns"><?php if ($d['canShip'] && !$o['sea']): ?><a class="mx-btn" href="courier_add_client.php">Ship with this offer</a><?php else: ?><a class="mx-btn" href="<?= h(sl_route('QuoteCalculator')) ?>">See my price</a><?php endif; ?><?php if ($o['code'] !== ''): ?><button type="button" class="mx-btn sec" data-sl-copy="<?= h($o['code']) ?>"><i class="ic ic-sm i-copy" aria-hidden="true"></i>Copy code</button><?php endif; ?></div>
<p class="mx-note"><?= $o['route'] ? 'This offer is for one route. Our team takes it off when they price your parcel on that route.' : ($o['sea'] ? 'Our team takes it off when they price your sea packages.' : 'It is added on its own when you book an air shipment before it ends.') ?></p>
<?php endforeach; ?>
</main>
<style>body[data-phone-view="MyOffers"] .pr-mx{display:none}.v2-promo[data-jo-over]{opacity:.6}</style>
<script>(function(){function t(){var now=Date.now()/1000;document.querySelectorAll('[data-jo-ends]').forEach(function(e){var s=Math.max(0,+e.getAttribute('data-jo-ends')-now);if(!s){e.textContent='This offer has ended';e.closest('[data-jo-box]').setAttribute('data-jo-over','');e.removeAttribute('data-jo-ends');return}e.querySelector('[data-d]').textContent=Math.floor(s/86400);e.querySelector('[data-h]').textContent=Math.floor(s%86400/3600);e.querySelector('[data-m]').textContent=Math.floor(s%3600/60)})}t();setInterval(t,15000)})();</script>
