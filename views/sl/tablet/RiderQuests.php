<?php
/** T-RWallet, quests: trip targets the office sets, with this rider's progress. $d = sl_riderQuestsData(). */
require __DIR__ . '/_rapp.php';
$slPhone['tab'] = 'Wallet';
if (empty($d['isRider'])) { rx_notRider('Quests'); return; }
$slPhone['scripts'][] = 'dataJs/sl/phone/charts.js';
require_once CDP_ROOT . '/views/sl/phone/_charts.php';
$ic = ['live' => 'flag', 'soon' => 'calendar', 'earned' => 'check', 'missed' => 'clock'];
$live = count(array_filter($d['quests'], fn($q) => $q['state'] === 'live'));
echo sl_tabletTop('Quests', $live ? $live . ' running' : 'None running now', rx_paySeg('RiderQuests')); ?>
<main class="tc"><?= sl_tabletTiles([['box', 'Trips this week', (string) $d['weekTrips'], 'href' => sl_route('RiderEarnings')], ['dollar', 'Earned this week', $d['weekEarned'], 'href' => sl_route('RiderEarnings')], ['route', 'Open jobs', (string) $d['open'], 'href' => sl_route('RiderQueue')], ['alert', 'Failed attempts', (string) $d['failed']]], true) ?>
<div class="g"><div class="s7 col">
<?php foreach ($d['quests'] as $q): $sq = min(50, $q['target']); $hit = $q['target'] ? (int) floor($q['done'] / $q['target'] * $sq) : 0; ?><section class="pn pad rx-q" aria-label="<?= h($q['title']) ?>"><div class="rowx"><span class="rx-i <?= $q['state'] === 'earned' ? 'green' : ($q['state'] === 'live' ? 'gold' : 'plain') ?>"><?= rx_ic($ic[$q['state']]) ?></span><span class="tx wr"><b><?= h($q['title']) ?></b><small><?= h(str_replace(' – ', ' to ', $q['span'])) ?></small></span><span class="sl-pill <?= h($q['pill'][1]) ?>"><?= h($q['pill'][0]) ?></span></div>
<div class="rowx"><b class="rx-am"><?= (int) $q['done'] ?><small> of <?= (int) $q['target'] ?> trips</small></b><b class="rx-am push"><?= h($q['reward']) ?></b></div>
<div class="rx-sqs" role="img" aria-label="<?= (int) $q['pct'] ?>% done"><?= str_repeat('<i class="f"></i>', $hit) . str_repeat('<i></i>', $sq - $hit) ?></div>
<small><?php if ($q['state'] === 'live'): ?><?= (int) $q['left'] ?> more<?php elseif ($q['state'] === 'earned'): ?>The office adds it to your next settlement<?php elseif ($q['state'] === 'soon'): ?>Starts <?= h(sl_date($q['startsIso'], 'l j F')) ?><?php else: ?>Ended, <?= (int) $q['left'] ?> short<?php endif; ?></small></section><?php endforeach; ?>
<?php if (!$d['quests']): ?><section class="pn"><div class="none"><?= rx_ic('flag') ?><b>No quests are running</b><span><?= $d['ready'] ? 'One the office sets appears here.' : 'Quests are not set up yet.' ?></span></div></section><?php endif; ?></div>
<div class="s5 col"><section class="pn pad"><div class="ph"><h2>Trips this week</h2><small><?= (int) $d['activeDays'] ?> of 7 days</small></div><?= sl_phoneSquareRow('Trips', array_column($d['days'], 'n'), array_column($d['days'], 'l'), ['c' => 1, 'last' => false, 'note' => 'This week']) ?></section>
<?php if ($d['extra']): ?><section class="pn pad"><div class="ph"><h2>Fee rules</h2></div><?php foreach ($d['extra'] as $r) echo rx_li($r['icon'], $r['label'], $r['kind'], '<b>' . h($r['amount']) . '</b>', '', '', $r['kind'] === 'Deduction' ? 'red' : 'gold'); ?></section><?php endif; ?>
<a class="tbtn red wide rx-big" href="<?= h(sl_route('RiderQueue')) ?>"><?= rx_ic('box') ?>Open my jobs</a></div></div></main>
