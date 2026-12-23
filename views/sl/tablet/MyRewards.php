<?php
/** T-CRewards (my_rewards.php): points, what they buy and the friends invited. $d = sl_caRewardsData(). Our team uses the points on a bill, so a reward opens a message. */
include __DIR__ . '/_cust.php';
require_once CDP_ROOT . '/views/sl/inc/promo.php';
$slPhone['tab'] = 'Rewards';
$kinds = ['earn' => ['plus', 'Points earned'], 'redeem' => ['tag', 'Points used'], 'referral' => ['users', 'A friend joined'], 'adjust' => ['edit', 'Corrected']];
if (empty($d['on'])): ?>
<?= sl_tabletTop('Rewards') ?>
<main class="tc fit"><div class="pn" style="flex:1"><div class="none" style="flex:1"><i class="ic i-star" aria-hidden="true"></i><b>Rewards are not open now</b><a class="tbtn" href="<?= h(sl_route('Main')) ?>">Home</a></div></div></main>
<?php return; endif;
$pt = fn($n) => sl_num($n) . ' point' . ((int) $n === 1 ? '' : 's');
$s = $d['settings'];
$tiers = [['Standard', 0], ['Silver', (int) $s['loyalty_tier_silver']], ['Gold', (int) $s['loyalty_tier_gold']]];
$promo = sl_promoShow();
$first = sl_phoneMe()['first'];
$have = (int) $d['balance'];
$cards = [[$d['stepValue'] . ' off a bill', (int) $d['step'], 'gift', '#FBE1BE']];
$look = [['boxes', '#DCEADC'], ['suitcase', '#D6E6F3'], ['bag', '#F5D9D7'], ['headphones', '#FBE1BE'], ['jacket', '#DCEADC']];
foreach ((array) $d['rewards'] as $i => $w) $cards[] = [(string) $w->title, (int) $w->points_cost, ...$look[$i % count($look)]];
$rate = fn(float $r) => rtrim(rtrim(number_format($r, 2), '0'), '.') . ' point' . ($r == 1 ? '' : 's');
$earn = array_values(array_filter([$d['rateAir'] > 0 ? ['plane', 'By air', $rate($d['rateAir'])] : null, $d['rateSea'] > 0 ? ['ship', 'By sea', $rate($d['rateSea'])] : null]));
$full = (int) round($d['pct'] / 2); // fifty squares
$hist = '';
foreach ((array) $d['events'] as $e) { $k = $kinds[$e->kind] ?? ['star', ucfirst((string) $e->kind)]; $hist .= '<div class="lr" style="cursor:default"><span class="gi"><i class="ic i-' . h($k[0]) . '" aria-hidden="true"></i></span><span class="tx"><b>' . h($e->note ?: $k[1]) . '</b><small>' . h(sl_date($e->created_at)) . '</small></span><span class="rt"><b>' . ($e->points > 0 ? '+' : '−') . sl_num(abs((int) $e->points)) . '</b></span></div>'; }
if ($hist !== '') sl_phoneSheet('hist', 'Points history', '<div class="rows">' . $hist . '</div>');
$share = 'Ship with ' . $d['site'] . '. Register with my code ' . $d['code'] . ': ' . $d['signupLink'];
?>
<?= sl_tabletTop('Rewards', $pt($have), ($hist !== '' ? '<button type="button" class="tbtn" data-sheet="hist" aria-haspopup="dialog"><i class="ic i-clock" aria-hidden="true"></i>Points history</button>' : '') . '<a class="tbtn" href="' . h(sl_route('MyBills')) . '"><i class="ic i-receipt" aria-hidden="true"></i>My bills</a>') ?>
<main class="tc cu-rwp"><section class="cu-rh<?= $promo ? '' : ' w' ?>" aria-label="My points"><div class="cu-rs"><div class="cu-sq5" role="img" aria-label="<?= (int) $d['pct'] ?>% of the way<?= $d['next_tier'] ? ' to ' . h($d['next_tier'][0]) : '' ?>"><?php for ($i = 0; $i < 50; $i++): ?><i<?= $i < $full ? ' class="f"' : '' ?>></i><?php endfor; ?></div></div>
<div><small><?= $have >= $d['step'] ? 'Worth ' . h($d['worth']) . ' off your bills' : h($pt($have)) ?></small><h2><?= h($first !== '' ? $first . ', you are ' . $d['tier'] : 'You are ' . $d['tier']) ?></h2><?php if ($d['next_tier']): ?><small><?= h($pt($d['toNext'])) ?> more and you are <?= h($d['next_tier'][0]) ?></small><?php endif; ?>
<div class="cu-ti"><?php foreach ($tiers as [$l, $n]): ?><div<?= $l === $d['tier'] ? ' class="on"' : '' ?>><b><?= $l ?></b><small><?= h($pt($n)) ?></small></div><?php endforeach; ?></div></div></section>
<?php if ($promo): ?><section class="cu-prm" aria-label="Offer"><i class="ic i-plane" aria-hidden="true"></i><small><?= h($promo['headline']) ?></small><b><?= h($promo['offer']) ?></b><?php if ($promo['example']): ?><small><?= h($promo['symbol'] . rtrim(rtrim(number_format((float) $promo['example']['now'], 2), '0'), '.')) ?> a <?= h($promo['unit']) ?>, not <?= h($promo['symbol'] . rtrim(rtrim(number_format((float) $promo['example']['was'], 2), '0'), '.')) ?></small><?php endif; ?><small>Until <?= h(sl_date($promo['ends'], 'D j F, H:i')) ?></small><div class="rowx wrapx"><?php if ($promo['code'] !== ''): ?><button type="button" class="tbtn" data-sl-copy="<?= h($promo['code']) ?>"><i class="ic i-copy" aria-hidden="true"></i><?= h($promo['code']) ?></button><?php endif; ?><a class="tbtn" href="<?= h(sl_route('QuoteCalculator')) ?>">See my price</a></div></section><?php endif; ?>
<section class="cu-rc2" aria-label="Use points"><?php foreach ($cards as [$t, $n, $a, $bg]): $ok = $have >= $n; ?>
<article class="pn"><span class="cu-art cu-a-<?= $a ?>" style="background-color:<?= $bg ?>" aria-hidden="true"></span><div><b><?= h($t) ?></b><small><?= h($pt($n)) ?></small><div class="bar" role="img" aria-label="<?= (int) min(100, round($have * 100 / max(1, $n))) ?>%"><i class="<?= $ok ? 'gn' : 'ow' ?>" style="width:<?= (int) min(100, round($have * 100 / max(1, $n))) ?>%"></i></div><?php if ($ok): ?><a class="tbtn wide" href="<?= h('support.php?q=' . rawurlencode('Please use ' . sl_num($n) . ' of my points: ' . $t)) ?>">Ask to use it</a><?php else: ?><span class="cu-mu cu-end"><?= h(sl_num($n - $have)) ?> more</span><?php endif; ?></div></article><?php endforeach; ?>
<?php if ($earn): ?><article class="pn"><span class="cu-art cu-aic" aria-hidden="true"><i class="ic i-<?= $earn[0][0] ?>"></i></span><div><b>How you earn</b><small style="margin-bottom:8px">After we deliver, for every <?= h($d['unit']) ?></small><?php foreach ($earn as [, $l, $r]) echo sl_cuLine($l, $r); ?></div></article><?php endif; ?></section>
<?php if ($d['referralOn']): ?><section class="pn cu-frn" aria-label="Invite a friend"><div class="rowx"><b class="cu-h3" style="flex:1">Invite a friend</b><b style="color:var(--green-ink)"><?= h('+' . $pt($d['referrerPoints'])) ?></b></div>
<div class="kv"><div><small>Joined</small><b><?= sl_num($d['referrals']) ?></b></div><div><small>You earned</small><b><?= h($pt($d['referralPoints'])) ?></b></div></div>
<div class="cu-bx rowx"><span class="tx"><small>Your code</small><b class="mono" style="font-size:18px"><?= h($d['code']) ?></b></span><button type="button" class="mx-ib" data-sl-copy="<?= h($d['code']) ?>" aria-label="Copy my code"><i class="ic i-copy" aria-hidden="true"></i></button></div>
<div class="note"><i class="ic i-users" aria-hidden="true"></i><span><?= h($pt($d['referrerPoints'])) ?> for you after their first parcel<?= $d['friendReward'] !== '' ? '. For them: ' . h($d['friendReward']) : '' ?></span></div>
<div class="rowx cu-end" style="flex-direction:row"><button type="button" class="tbtn" style="flex:1" data-sl-copy="<?= h($d['signupLink']) ?>"><i class="ic i-link" aria-hidden="true"></i>Copy link</button><a class="tbtn red" style="flex:1" href="https://wa.me/?text=<?= h(rawurlencode($share)) ?>" target="_blank" rel="noopener"><i class="ic i-whatsapp" aria-hidden="true"></i>WhatsApp</a></div></section><?php endif; ?>
</main>
