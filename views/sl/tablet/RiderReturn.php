<?php
/** T-RProblems, back to the hub: parcels of failed stops that are still with the rider. $d = rk_returnData(). */
require __DIR__ . '/_rapp.php';
require __DIR__ . '/_rapp_prob.php';
$slPhone['tab'] = 'Jobs';
if (empty($d['isRider'])) { rx_notRider('Problems'); return; }
$c = $d['contacts'][0] ?? null;
echo rx_probTop($d['nBack'] . ' parcel' . ($d['nBack'] === 1 ? '' : 's') . ' to take back'); ?>
<main class="tc fit"><div class="sp2 rx-pb"><?= rx_probs('return', $d) ?><section class="pn clip rx-is"><div class="bd">
<?php if (!$d['back']): ?><div class="none"><?= rx_ic('check') ?><b>Nothing to take back</b><span>Parcels you could not deliver appear here.</span></div>
<?php else: ?><div class="rowx"><span class="rx-i gold"><?= rx_ic('home') ?></span><div class="tx wr"><h2><?= h(strtok($d['hub']['name'], ',')) ?></h2><small><?= h($d['hub']['name']) ?></small></div></div>
<div><?php foreach ($d['back'] as $b): $s = $b['s']; foreach ($s['parcels'] ?: [null] as $p): $w = $p ? ($d['facts'][$p['module'] . ':' . $p['id']]['w'] ?? '') : ''; ?><a class="lr" href="<?= h(sl_route('RiderQueue') . '?f=' . ($s['state'] === 'failed' ? 'dispatch' : 'all') . '&sel=' . $s['key']) ?>"><span class="rx-i plain"><?= rx_ic(($p['module'] ?? '') === 'sea' ? 'ship' : 'box') ?></span><span class="tx wr"><b><?= h($p['trk'] ?? $s['ref'] . ', ' . $s['nTxt']) ?></b><small><?= h(implode(', ', array_filter([$s['name'], $w]))) ?></small><small><?= h($b['why']) ?></small></span><span class="rt"><span class="sl-pill pending">With you</span><?= $b['at'] !== '' ? h(rx_when($b['at'])) : '' ?></span></a><?php endforeach; endforeach; ?></div>
<div class="note info"><?= rx_ic('info') ?><span>Give them to the desk. A parcel leaves this list when dispatch sends it out again or cancels it.</span></div><?php endif; ?></div>
<div class="rx-ft"><?php if ($d['back']): ?><?php if ($c): ?><a class="tbtn rx-go" href="<?= h($c['tel']) ?>"><?= rx_ic('phone') ?>Tell dispatch</a><?php endif; ?><a class="tbtn pri rx-go" href="<?= h($d['hub']['nav']) ?>" target="_blank" rel="noopener"><?= rx_ic('route') ?>Directions to the hub</a><?php else: ?><a class="tbtn pri rx-go" href="<?= h(sl_route('RiderQueue')) ?>">See my jobs</a><?php endif; ?></div></section></div></main>
