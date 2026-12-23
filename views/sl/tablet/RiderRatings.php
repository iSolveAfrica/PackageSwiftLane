<?php
/** T-RWallet, ratings: finished and failed trips of the last 90 days. Customers do not rate riders yet. $d = sl_riderRatingsData(). */
require __DIR__ . '/_rapp.php';
$slPhone['tab'] = 'Wallet';
if (empty($d['isRider'])) { rx_notRider('Ratings'); return; }
require_once CDP_ROOT . '/views/sl/phone/_charts.php';
$p = $d['p']; $n = $p['done'] + $p['failed'];
echo sl_tabletTop('Ratings', 'Last ' . (int) $p['days'] . ' days', rx_paySeg('RiderRatings')); ?>
<main class="tc"><?= sl_tabletTiles([['check', 'Finished', (string) $p['done']], ['alert', 'Failed attempts', (string) $p['failed']], ['chart', 'Completion', $p['finish'] !== null ? $p['finish'] . '%' : 'No trips'], ['clock', 'Handover time', $p['handoverN'] ? $d['handover'] : 'No trips']], true) ?>
<div class="g"><section class="pn pad s7"><div class="ph"><h2>Finished trips a week</h2><small>12 weeks</small></div><?= sl_phoneSquareRow('Finished trips', array_column($d['bars'], 'n'), array_map(fn($b) => sl_date($b['d'], 'j M'), $d['bars']), ['xl' => array_map(fn($b) => 'Week of ' . sl_date($b['d'], 'j M'), $d['bars']), 'c' => 3, 'last' => false, 'note' => 'In 12 weeks']) ?></section>
<section class="pn pad s5"><div class="ph"><h2>What they were</h2></div><?= $n ? sl_phoneSquareRows([['Deliveries', max(0, $p['done'] - $p['door'] - $p['pickups']), '', 1], ['Door deliveries', $p['door'], '', 2], ['Pickups', $p['pickups'], '', 3], ['Failed', $p['failed'], '', 5]]) : '<div class="none">' . rx_ic('box') . '<b>No trips yet</b></div>' ?></section>
<section class="pn pad s7"><div class="ph"><h2>Latest trips</h2><a class="lk" href="<?= h(sl_route('RiderEarnings')) ?>">By week</a></div><?= $d['recent'] ? rx_trips($d['recent']) : '<div class="none">' . rx_ic('box') . '<b>No finished trips yet</b></div>' ?></section>
<section class="pn pad s5"><div class="ph"><h2>Since you joined</h2></div><div class="rx-ls"><div><span>Finished</span><b><?= sl_num($d['lifetime']) ?></b></div><div><span>Rider since</span><b><?= h($d['since']) ?></b></div><div><span>Open now</span><b><?= (int) $p['open'] ?></b></div></div><div class="note info"><?= rx_ic('star') ?><span>Customers cannot rate riders yet.</span></div></section></div></main>
