<?php
/**
 * M-WhHandover: parcels ready to hand over, longest first, by customer. $d = sl_wpReady() (views/sl/data/wh_phone.php).
 * ?show=rider lists the ones that already have a rider. Bays move with ajax/sl/warehouse_ajax.php op=move.
 */
require_once __DIR__ . '/_wh.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Queue';
$slPhone['scripts'][] = 'dataJs/sl/phone/more_rows.js';
$n = $d['n']; $u = fn($k) => 'handover_ready.php?show=' . $k . '#list';
$card = fn($k, $cls, $ic, $l, $em) => '<a class="wh-b ' . ($n[$k] ? $cls : '') . ($d['show'] === $k ? ' on' : '') . '" href="' . h($u($k)) . '"' . ($d['show'] === $k ? ' aria-current="true"' : '') . '><span><i class="ic ic-sm i-' . $ic . '" aria-hidden="true"></i></span><b>' . sl_num($n[$k]) . '</b><small>' . h($l) . '</small><em>' . h($em) . '</em></a>';
$acts = array_filter([
    sl_wpMay('package_intake.php') ? ['scan', 'Receive', sl_route('PackageIntake')] : null, $d['canHand'] ? ['key', 'Hand out', sl_wpMay('pickup_client.php') ? sl_route('HandOut') : sl_route('WarehouseDelivery')] : null,
    sl_wpMay(sl_route('LockerSearch')) ? ['search', 'Locker search', sl_route('LockerSearch')] : null, sl_wpMay(sl_route('RiderDispatch')) ? ['truck', 'Riders', sl_route('RiderDispatch')] : (sl_wpMay(sl_route('LabelStudio')) ? ['print', 'Labels', 'print_jobs.php'] : null),
]);
$title = $d['show'] === 'ready' ? 'Ready to hand over' : ($d['show'] === 'bay' ? 'Not in a bay' : $d['labels'][$d['show']]);
?>
<?= sl_eTop('Ready to hand over', '', sl_wpMay('warehouse.php') ? sl_route('Warehouse') : 'my_queue.php', [sl_wpMay('handover_log.php') ? ['icon' => 'file', 'label' => 'Hand-out log', 'href' => sl_route('HandoverLog')] : null, sl_wpMay('pickup_aging.php') ? ['icon' => 'clock', 'label' => 'Pickup ageing', 'href' => sl_route('PickupAging')] : null]) ?>
<?= sl_wmCss() ?>
<main class="mx-body">
<section class="wh-bk" aria-label="What is waiting">
<?= $card('ready', 'ok', 'check', 'Ready to hand over', $d['customers'] . ' customer' . ($d['customers'] === 1 ? '' : 's') . ' · cleared to go') ?>
<?= $card('past', 'bad', 'clock', 'Past the waiting period', 'over ' . $d['wait'] . ' days') ?>
<?= $card('week', 'warn', 'bell', 'Waiting 7 to ' . $d['wait'] . ' days', 'remind before they pass') ?>
<?= $card('pay', '', 'receipt', 'Not cleared', 'cannot be handed over yet') ?>
<?= $card('bay', '', 'warehouse', 'Not in a bay', 'shelve before they come') ?>
</section>
<?php if ($acts): ?><section class="mx-act c<?= max(3, count($acts)) ?>"><?php foreach ($acts as [$i, $l, $href]): ?><a href="<?= h($href) ?>"><span><i class="ic i-<?= $i ?>" aria-hidden="true"></i></span><small><?= h($l) ?></small></a><?php endforeach; ?></section><?php endif; ?>
<div id="list"></div>
<?= sl_eSeg(array_map(fn($k) => [($k === 'ready' ? 'Ready' : $d['labels'][$k]) . ' ' . $n[$k], $u($k), $d['show'] === $k], ['ready', 'past', 'week', 'pay', 'bay', 'rider']), 'Which parcels') ?>
<form method="get" class="mx-srch" role="search"><input type="hidden" name="show" value="<?= h($d['show']) ?>"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" aria-label="Find in this list" placeholder="Name, locker, number or bay" enterkeyhint="search"></label></form>
<?= sl_mxSec($title . ' · ' . sl_num($d['hits'])) ?>
<?php if (!$d['groups']): ?>
<?= sl_phoneState($d['q'] !== '' ? 'search' : 'check', $d['q'] !== '' ? 'Nothing matches “' . $d['q'] . '”' : ($d['show'] === 'rider' ? 'No waiting parcel has a rider' : 'Nothing here'), $d['q'] !== '' ? 'Try a locker number or part of the name.' : ($d['show'] === 'rider' ? 'Give parcels to a rider on the dispatch page.' : 'No parcel is in this group now.'), $d['q'] !== '' ? [['Show all', $u($d['show']), 1]] : []) ?>
<?php else: ?>
<p class="mx-note">Longest waiting first.<?= $d['canHand'] ? ' Tap a customer to hand out.' : '' ?></p>
<section class="mx-card" data-more="25" data-more-word="customers"><?php foreach (array_slice($d['groups'], 0, 200) as $g):
    $r0 = $g['rows'][0]; $k = count($g['rows']); $clear = count(array_filter($g['rows'], fn($r) => $r['cleared']));
    $href = $d['canHand'] ? (sl_wpMay('pickup_client.php') ? sl_route('HandOut', ['customer' => $g['sender']]) : sl_route('WarehouseDelivery', ['customer' => $g['sender']])) : $r0['href'];
    $sub = $g['rider'] !== '' ? 'Rider ' . $g['rider'] : ($clear === $k ? 'Cleared · ' . mb_strtolower($r0['code']) : ($clear ? $clear . ' of ' . $k . ' cleared' : 'Waiting for Accounts'));
    $opts = implode('|', array_map(fn($r) => $r['module'] . ':' . $r['oid'] . ':' . $r['id'] . ':' . ($r['bay'] === '—' ? '' : $r['bay']), $g['rows'])); ?>
<div class="wp-g"><a class="mx-row" href="<?= h($href) ?>"><span class="wh-bay<?= $r0['bay'] === '—' ? ' no' : '' ?>"><?= $r0['bay'] === '—' ? 'None' : h($r0['bay']) ?></span><span class="mx-rm"><b><?= h($g['cust']) ?> · <?= $k ?> parcel<?= $k === 1 ? '' : 's' ?></b><small><?= h($sub) ?></small><small class="mono"><?= h(implode(' · ', array_slice(array_column($g['rows'], 'id'), 0, 3)) . ($k > 3 ? ' +' . ($k - 3) : '')) ?></small></span><span class="mx-rr"><span class="sl-pill <?= $g['dn'] > $d['wait'] ? 'overdue' : ($g['dn'] >= 7 ? 'pending' : 'delivered') ?>"><?= $g['dn'] ?> day<?= $g['dn'] === 1 ? '' : 's' ?></span></span></a><?php if ($d['canMove'] && $d['bays']): ?><button type="button" class="wp-mv" data-wp-mv="<?= h($opts) ?>" aria-label="Move bay for <?= h($g['cust']) ?>">Move bay</button><?php endif; ?></div>
<?php endforeach; ?></section>
<?php if (count($d['groups']) > 200): ?><p class="mx-note">Showing the 200 longest waiting customers of <?= count($d['groups']) ?>. Search to find another.</p><?php endif; ?>
<?php endif; ?>
<?php if (sl_wpMay('pickup_aging.php') && $n['past']): ?><div class="mx-btns"><a class="mx-btn" href="<?= h(sl_route('PickupAging')) ?>"><i class="ic ic-sm i-send" aria-hidden="true"></i>Remind the ones past the period</a></div><p class="mx-note">Opens Pickup ageing, where you check the list before anything is sent.</p><?php endif; ?>
<?php if ($d['canMove'] && $d['bays']):
    $o = ''; foreach ($d['bays'] as $b) $o .= '<option>' . h($b) . '</option>';
    sl_phoneSheet('bay', 'Move to a bay', '<form class="v2-shb e-form" data-sl-form data-sl-reload action="ajax/sl/warehouse_ajax.php" method="post"><input type="hidden" name="op" value="move"><input type="hidden" name="module"><input type="hidden" name="id">' . sl_eSel('Parcel', 'pick', '') . sl_eSel('New bay', 'bay', $o, true) . '<div class="mx-btns"><button type="submit" class="mx-btn">Move it</button><button type="button" class="mx-btn sec" data-sheet-close>Leave it</button></div></form>'); ?>
<script>
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-wp-mv]'); if (!b) return;
  var f = document.querySelector('#sheet-bay form'), s = f.elements.pick; s.innerHTML = '';
  b.getAttribute('data-wp-mv').split('|').forEach(function (x) { var p = x.split(':'), o = document.createElement('option'); o.value = p[0] + ':' + p[1]; o.textContent = p[2] + (p[3] ? ' · now in ' + p[3] : ' · no bay'); o.dataset.bay = p[3] || ''; s.appendChild(o); });
  var set = function () { var v = s.value.split(':'); f.elements.module.value = v[0]; f.elements.id.value = v[1]; var n = s.selectedOptions[0].dataset.bay; if (n) f.elements.bay.value = n; };
  s.onchange = set; set(); SL.sheet('bay', b);
});
</script>
<?php endif; ?>
</main>
