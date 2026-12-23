<?php
/** T-RProblems, waiting to send: what the server has confirmed today and what it has not. Nothing is kept on the device. $d = rk_syncData(). */
require __DIR__ . '/_rapp.php';
require __DIR__ . '/_rapp_prob.php';
$slPhone['tab'] = 'Proof';
if (empty($d['isRider'])) { rx_notRider('Problems'); return; }
$slPhone['scripts'][] = 'dataJs/sl/phone/rider_stops.js';
$all = rx_stops($d);
$n = count($d['wait']);
echo rx_probTop('Checked ' . date('H:i')); ?>
<main class="tc fit"><div class="sp2 rx-pb"><?= rx_probs('sync', $d) ?><section class="pn clip rx-is"><div class="bd">
<div class="kv c3"><div><small>Sent today</small><b><?= count($d['done']) ?></b></div><div><small>Still open</small><b><?= $n ?></b></div><div><small>Reported today</small><b><?= count($d['reported']) ?></b></div></div>
<div class="note <?= $n ? '' : 'ok' ?>"><?= rx_ic($n ? 'clock' : 'check') ?><span><?= $n ? 'A stop is delivered only after the server confirms it. If you lose the signal, send it again.' : 'The server has all you sent.' ?></span></div>
<div class="rx-gp"><?php foreach ($d['wait'] as $w): $s = rx_find($all, $w['key']) ?? $w; echo rx_li('box', $s['who'] ?? $s['name'], $s['ref'] . ', ' . $s['nTxt'], '<span class="sl-pill onway">Open</span>', $s['src'] === 'request' ? 'rider_proof.php?id=' . $s['key'] : $s['open']); endforeach; ?>
<?php foreach ($d['doneNew'] as $s) echo rx_li('check', $s['name'], $s['ref'] . (!in_array($s['atTxt'], ['', '00:00'], true) ? ', ' . $s['atTxt'] : ''), '<span class="sl-pill delivered">' . ($s['pickup'] ? 'Collected' : 'Delivered') . '</span>', $s['donePage'], 'data-tb-pane', 'green'); ?>
<?php foreach ($d['reported'] as $s) echo rx_li('alert', $s['name'], $s['ref'] . ', your report arrived', '<span class="sl-pill overdue">With dispatch</span>', rk_url('return'), '', 'red'); ?></div></div>
<div class="rx-ft"><button type="button" class="tbtn pri rx-go" data-rk-again="Asking the server"><?= rx_ic('refresh') ?><span>Check again</span></button></div></section></div></main>
