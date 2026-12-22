<?php
/**
 * Pickup ageing (pickup_aging.php): parcels ready for collection and how long they have waited. Same $d as the web page
 * (views/sl/data/warehouse.php sl_pickupAgingData). Send code: ajax/sl/warehouse_ajax.php op=code_send. The 14-day
 * reminder: op=aging_notify behind the typed number of customers, as on the web.
 */
require_once __DIR__ . '/_e.php';
require_once CDP_ROOT . '/views/sl/data/wh_phone.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Queue';
$slPhone['scripts'][] = 'dataJs/sl/phone/pickup_aging.js';
$pl = fn(int $n, string $w = 'parcel') => sl_num($n) . ' ' . $w . ($n === 1 ? '' : 's');
$pa = $d['paNotify']; $due = !empty($pa['can']) && !empty($pa['packages']);
$hand = sl_wpMay('pickup_client.php');
$band = fn(int $n) => $n < 3 ? 'u3' : ($n <= 14 ? 'm14' : 'o14');
$csv = sl_url(['export' => 'csv']);
require_once CDP_ROOT . '/helpers/export_guard.php';
$tile = fn($k, $ic, $l, $n, $note, $tone) => '<button type="button" class="mx-kt r1-tab" data-pa-band="' . $k . '" aria-pressed="false"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-' . $ic . '" aria-hidden="true"></i></span><small>' . h($l) . '</small></div><b>' . sl_num($n) . '</b><em class="' . $tone . '">' . h($note) . '</em></button>';
$avgs = array_filter($d['series']);
?>
<?= sl_eTop('Pickup ageing', '', sl_wpMay('warehouse.php') ? sl_route('Warehouse') : 'menu.php', [$hand ? ['icon' => 'key', 'label' => 'Hand out a parcel', 'href' => sl_route('HandOut')] : null, sl_wpMay('handover_ready.php') ? ['icon' => 'box', 'label' => 'Ready to hand over', 'href' => 'handover_ready.php'] : null, cdp_canExportData() ? ['icon' => 'download', 'label' => 'Export', 'sub' => 'A file for Excel', 'href' => $csv, 'attrs' => 'download'] : null]) ?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-r1.css')) ?>">
<main class="mx-body">
<?= sl_eSeg(array_map(fn($k, $l) => [$l, sl_url(['mode' => $k === 'all' ? null : $k]), $d['mode'] === $k], ['all', 'air', 'sea'], ['All', 'Air', 'Sea']), 'Air or sea') ?>
<?php if (!$d['n']): ?>
<?= sl_phoneState('check', 'Nothing is waiting', 'Every ' . ($d['mode'] === 'air' || $d['mode'] === 'sea' ? $d['mode'] . ' ' : '') . 'parcel that was ready has been collected.', $d['mode'] !== 'all' ? [['Show air and sea', sl_url(['mode' => null]), 1]] : [], 'ok') ?>
<?php else: ?>
<section class="mx-hero"><div class="mx-hk">Waiting for collection</div><b class="mx-hv"><?= h($pl($d['n'])) ?></b><small><?= h($d['avg']) ?> days on average so far</small></section>
<section class="mx-k c3" role="group" aria-label="Filter by days waiting"><?= $tile('u3', 'check', 'Under 3', $d['u3'], $d['u3p'] . '%', 'up') . $tile('m14', 'hourglass', '3 to 14', $d['m14'], $d['m14p'] . '%', 'warn') . $tile('o14', 'alert', 'Over 14', $d['o14'], $d['o14p'] . '%', 'down') ?></section>
<?php if ($due): ?><div class="mx-ban warn"><i class="ic ic-sm i-clock" aria-hidden="true"></i><span><?= h($pl((int) $pa['customers'], 'customer') . ' with ' . $pl((int) $pa['packages'])) ?> <?= (int) $pa['customers'] === 1 ? 'is' : 'are' ?> due the 14-day reminder.</span></div><div class="mx-btns"><button type="button" class="mx-btn" data-sheet="remind" aria-haspopup="dialog"><i class="ic ic-sm i-send" aria-hidden="true"></i>Remind <?= h($pl((int) $pa['customers'], 'customer')) ?></button></div><?php endif; ?>
<div class="mx-sec"><h2 id="pa-t">Waiting parcels</h2><span class="v2-dim">Oldest first</span></div>
<div class="mx-srch" role="search"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" id="pa-q" aria-label="Find in this list" placeholder="Name, locker or tracking" autocomplete="off" enterkeyhint="search"></label></div>
<section class="mx-card mx-list" id="pa-list">
<?php foreach ($d['rows'] as $i => $r): ?>
<button type="button" class="mx-row" aria-haspopup="dialog" data-pa="<?= h($band($r['dn'])) ?>" data-m="<?= h($r['module']) ?>" data-id="<?= (int) $r['oid'] ?>" data-trk="<?= h($r['id']) ?>" data-cust="<?= h($r['cust']) ?>" data-href="<?= h($r['href']) ?>" data-s="<?= (int) $r['sender'] ?>" data-code="<?= h($r['code'] . ($r['cs'] !== '' ? ' · ' . $r['cs'] : '')) ?>" data-st="<?= h(sl_eSt($r['st'])) ?>" data-ready="<?= h($r['ready']) ?>" data-bay="<?= h($r['bay']) ?>"<?= $i >= 25 ? ' hidden' : '' ?>><span class="mx-li"><i class="ic i-<?= $r['module'] === 'sea' ? 'ship' : 'plane' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r['cust']) ?></b><small class="mono"><?= h($r['id']) ?><?= $r['locker'] !== '' ? ' · ' . h($r['locker']) : '' ?></small><small><?= h($r['code']) ?></small></span><span class="mx-rr"><span class="sl-pill <?= ['u3' => 'delivered', 'm14' => 'pending', 'o14' => 'overdue'][$band($r['dn'])] ?>"><?= h($r['days']) ?></span></span></button>
<?php endforeach; ?>
</section>
<div id="pa-none" hidden><?= sl_mxEmpty('search', 'No parcel here', 'Try another name or show every group.') ?></div>
<div class="mx-btns" id="pa-more" hidden><button type="button" class="mx-btn sec">Show more</button></div>
<?php if ($d['n'] > count($d['rows'])): ?><p class="mx-note">These are the <?= count($d['rows']) ?> oldest of <?= sl_num($d['n']) ?>. Pick Air or Sea to see more of one kind.</p><?php endif; ?>
<section class="mx-card mx-bars"><div class="mx-bh"><b>Days waiting</b><small>Parcels per group</small></div><div class="mx-bc r1-bc" role="img" aria-label="<?= h('Parcels by days waiting: ' . implode(', ', array_map(fn($b) => $b['l'] . ' days ' . $b['n'], $d['hist']))) ?>"><?php $top = max(1, ...array_column($d['hist'], 'n')); foreach ($d['hist'] as $i => $b): ?><span class="<?= $i >= 6 ? 'now' : '' ?>"><b><?= (int) $b['n'] ?></b><i style="height:<?= $b['n'] ? max(4, (int) round($b['n'] / $top * 74)) : 2 ?>%"></i><small><?= h($b['l']) ?></small></span><?php endforeach; ?></div></section>
<?php endif; ?>
<?php if ($avgs): ?><section class="mx-card mx-bars"><div class="mx-bh"><b>Average wait</b><small>Days from ready to handed over</small></div><div class="mx-bc r1-bc" role="img" aria-label="<?= h('Average days from ready to handed over: ' . implode(', ', array_map(fn($l, $v) => $l . ' ' . $v, $d['lab'], $d['series']))) ?>"><?php $top = max($d['series']); foreach ($d['series'] as $i => $v): ?><span class="<?= $i === count($d['series']) - 1 ? 'now' : '' ?>"><b><?= $v > 0 ? h($v) : '—' ?></b><i style="height:<?= $v > 0 ? max(4, (int) round($v / $top * 74)) : 2 ?>%"></i><small><?= h($d['lab'][$i]) ?></small></span><?php endforeach; ?></div></section><?php endif; ?>
</main>
<?php
$acts = ($hand ? sl_phoneSheetRow(['icon' => 'key', 'label' => 'Hand out', 'sub' => 'Open this customer at the counter', 'href' => sl_route('HandOut'), 'attrs' => 'data-pa-hand']) : '')
    . ($d['canCode'] ? sl_phoneSheetRow(['icon' => 'send', 'label' => 'Send the pickup code', 'sub' => 'By the channels switched on for the customer', 'attrs' => 'data-pa-send']) : '')
    . sl_phoneSheetRow(['icon' => 'box', 'label' => 'Open the parcel', 'href' => sl_route('AirShipments'), 'attrs' => 'data-pa-open']);
sl_phoneSheet('parcel', 'Parcel', '<div class="v2-shb"><section class="mx-card mx-kv" id="pa-kv"></section></div>' . $acts);
if ($due) {
    $n = (int) $pa['customers'];
    sl_phoneSheet('remind', 'Message ' . $pl($n, 'customer') . '?', '<form class="v2-shb" data-sl-form data-sl-reload action="ajax/sl/warehouse_ajax.php" method="post"><input type="hidden" name="op" value="aging_notify"><p class="mx-note">This sends the 14-day pickup reminder by WhatsApp and e-mail to ' . h($pl($n, 'customer')) . ' about ' . h($pl((int) $pa['packages'])) . ', and sets those parcels to Pending collection. It cannot be undone.</p><label class="mx-f"><small>Type ' . $n . ' to confirm</small><input class="mx-in" name="confirm_customers" inputmode="numeric" autocomplete="off" required pattern="' . $n . '" title="Type ' . $n . ' to confirm"></label><div class="mx-btns"><button type="submit" class="mx-btn bad">Send to ' . h($pl($n, 'customer')) . '</button><button type="button" class="mx-btn sec" data-sheet-close>Do not send</button></div></form>');
}
?>
