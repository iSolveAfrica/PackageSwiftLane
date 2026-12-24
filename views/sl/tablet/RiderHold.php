<?php
/** T-RProblems, on hold: parcels Accounts has not cleared. The amount owed is never shown to a rider. $d = rk_holdData(). */
require __DIR__ . '/_rapp.php';
require __DIR__ . '/_rapp_prob.php';
$slPhone['tab'] = 'Jobs';
if (empty($d['isRider'])) { rx_notRider('Problems'); return; }
$slPhone['scripts'][] = 'dataJs/sl/phone/rider_stops.js';
$all = rx_stops($d);
$list = array_map(fn($o) => $o[0]['key'], $d['others']);
$s = $d['stop'] ? rx_find($all, $d['stop']['key']) : (!$d['asked'] && $list ? rx_find($all, $list[0]) : null);
$held = $s ? rk_heldParcels($s) : [];
if ($s && $held && !in_array($s['key'], $list, true)) array_unshift($list, $s['key']);
$facts = $s ? rk_facts($s['parcels']) : [];
$c = $d['contacts'][0] ?? null;
echo rx_probTop('Checked ' . date('H:i')); ?>
<main class="tc fit"><div class="sp2 rx-pb"><?= rx_probs('hold', $d) ?><section class="pn clip rx-is"><div class="bd">
<?php if (count($list) > 1): ?><nav class="chips" aria-label="Which stop"><?php foreach ($list as $k): $x = rx_find($all, $k); if (!$x) continue; ?><a class="<?= $s && $k === $s['key'] ? 'on' : '' ?>" href="<?= h(rk_url('hold', $k)) ?>"><?= h($x['who']) ?></a><?php endforeach; ?></nav><?php endif; ?>
<?php if (!$s): ?><div class="none"><?= rx_ic('check') ?><b><?= $d['asked'] ? 'This job is not on your list' : 'Nothing is on hold' ?></b><span><?= $d['asked'] ? 'It was finished or dispatch moved it.' : 'Accounts has cleared every parcel you carry.' ?></span></div>
<?php else: ?><div class="rowx"><div class="tx wr"><h2><?= $held ? ($s['state'] === 'active' ? 'Do not hand this over yet' : 'Do not take this out yet') : 'No hold on this delivery' ?></h2><small><?= h($s['who'] . ', ' . $s['ref']) ?></small></div><span class="sl-pill <?= $held ? 'overdue' : 'delivered' ?>"><?= $held ? 'On hold' : 'Cleared' ?></span></div>
<div class="note <?= $held ? 'bad' : 'ok' ?>"><?= rx_ic($held ? 'lock' : 'check') ?><span><?= $held ? ($s['state'] === 'active' ? 'Keep the parcel with you. Ask the customer to contact Accounts.' : 'The delivery starts when Accounts clears it.') : 'Accounts has cleared every parcel.' ?></span></div>
<div class="rx-i2"><div><h3><?= count($s['parcels']) === 1 ? 'Parcel' : 'Parcels' ?></h3><?php $bad = array_column($held, 'trk'); foreach ($s['parcels'] as $p) echo rx_li($p['module'] === 'sea' ? 'ship' : 'box', $p['trk'], $facts[$p['module'] . ':' . $p['id']]['w'] ?? '', '<span class="sl-pill ' . (in_array($p['trk'], $bad, true) ? 'overdue">On hold' : 'delivered">Cleared') . '</span>', '', '', 'plain'); ?></div>
<div><h3>While you wait</h3><?= rx_li('route', 'Do another stop first', count($d['open']) > 1 ? (count($d['open']) - 1) . ' more on your list' : '', '', sl_route('RiderQueue')) . ($s['state'] === 'active' && $held ? rx_li('reply', 'Take it back to the hub', 'Report the stop first', '', rk_url('issue', $s['key'])) : '') . ($c ? rx_li('phone', 'Call the office', $c['phone'], '', $c['tel']) : '') ?></div></div><?php endif; ?></div>
<div class="rx-ft"><?php if ($s && !$held): ?><a class="tbtn <?= $s['state'] === 'active' ? 'red' : 'pri' ?> rx-go" href="<?= h($s['state'] === 'active' && $s['src'] === 'request' ? 'rider_proof.php?id=' . $s['key'] : sl_route('RiderQueue') . '?f=all&sel=' . $s['key']) ?>"><?= $s['state'] === 'active' ? 'Hand over' : 'Open the job' ?></a><?php else: ?><button type="button" class="tbtn pri rx-go" data-rk-again="Asking the server"><?= rx_ic('refresh') ?><span>Check again</span></button><?php endif; ?></div></section></div></main>
