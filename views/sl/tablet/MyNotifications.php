<?php
/** T-CAlerts (notifications.php): the customer's messages and the chosen one with its parcel. $d = sl_caNotificationsData(); reading is ajax/sl/notifications_ajax.php. */
include __DIR__ . '/_cust.php';
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/customer_app.js';
$uid = (int) $_SESSION['userid'];
$ids = array_column($d['items'], 'id');
$rows = [];
if ($ids) {
    $b = [':u' => $uid];
    foreach ($ids as $i => $id) $b[':i' . $i] = $id;
    foreach (sl_rows('SELECT b.notification_id AS id, b.order_id, b.shipping_type, b.notification_date AS at FROM cdb_notifications_users a JOIN cdb_notifications b ON b.notification_id = a.notification_id WHERE a.user_id = :u AND b.notification_id IN (' . implode(',', array_slice(array_keys($b), 1)) . ')', $b) as $r) $rows[(int) $r->id] = $r;
}
$key = fn(int $id) => ($r = $rows[$id] ?? null) && (int) $r->order_id && (int) $r->shipping_type !== 99 ? ((int) $r->shipping_type === 4 ? 'p' : 'a') . (int) $r->order_id : '';
$what = sl_cuWhat(array_values(array_filter(array_map($key, $ids))));
require_once CDP_ROOT . '/views/sl/phone/_cnote.php';
$short = $ids ? array_column(sl_custNotes($uid, array_map('intval', $ids), 100), 'title', 'id') : []; // the same short words as on the phone
$say = fn(array $n) => $short[(int) $n['id']] ?? $n['title'];
$sel = in_array((int) ($_GET['sel'] ?? 0), $ids, true) ? (int) $_GET['sel'] : (int) ($ids[0] ?? 0);
$cur = $sel ? $d['items'][array_search($sel, $ids, true)] : null;
$k = $sel ? $key($sel) : '';
$p = $k !== '' ? sl_row('SELECT * FROM ' . ($k[0] === 'p' ? 'cdb_customers_packages' : 'cdb_add_order') . ' WHERE order_id = :o AND sender_id = :u', [':o' => (int) substr($k, 1), ':u' => $uid]) : null;
$past = $p ? array_slice(sl_trackHistory($p->order_prefix . $p->order_no), 0, 5) : [];
$day = fn($t) => date('Y-m-d', strtotime($t)) === date('Y-m-d') ? 'Today' : (strtotime($t) >= strtotime('monday this week') ? 'This week' : 'Before');
$head = '<a class="tbtn" href="' . h(sl_route('CustomerNotifications')) . '" data-tb-pane><i class="ic i-sliders" aria-hidden="true"></i>What we send</a>' . ($d['unread'] ? '<button type="button" class="tbtn pri" data-sl-action="ajax/sl/notifications_ajax.php" data-p-op="read_all" data-sl-reload><i class="ic i-check" aria-hidden="true"></i>Mark all read</button>' : '');
?>
<?= sl_tabletTop('Messages', $d['unread'] ? sl_num($d['unread']) . ' unread' : 'All read', $head) ?>
<main class="tc fit"><div class="sp2 cu-m2">
<section class="pn tl" aria-label="Messages" data-tb-part="list"><div class="top"><nav class="chips" aria-label="Which messages"><?php foreach ([['all', 'All'], ['unread', 'Unread'], ['shipments', 'Parcels']] as [$f, $l]): $on = $d['filter'] === $f; ?><a class="<?= $on ? 'on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['filter' => $f === 'all' ? null : $f, 'page' => null, 'sel' => null])) ?>" data-tb-swap><?= $l ?><?= $f === 'unread' && $d['unread'] ? '<em>' . sl_num($d['unread']) . '</em>' : '' ?></a><?php endforeach; ?></nav></div>
<div class="rows" data-tb-scroll="msg"><?php $g = ''; foreach ($d['items'] as $n): $on = $n['id'] === $sel; $at = (string) ($rows[$n['id']]->at ?? ''); $x = $day($at); $w = $what[$key($n['id'])] ?? ''; if ($x !== $g): $g = $x; ?><div class="cu-day"><?= $x ?></div><?php endif; ?>
<a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['sel' => $n['id']])) ?>" data-tb-swap><?php if ($key($n['id']) !== ''): echo sl_cuArt($w); else: ?><span class="gi" style="width:50px;height:50px"><i class="ic i-<?= h($n['icon']) ?>" aria-hidden="true"></i></span><?php endif; ?><span class="tx"><b<?= $n['read'] ? ' style="font-weight:500"' : '' ?>><?= h($say($n)) ?></b><small><?= h($w !== '' ? $w : $n['sub']) ?></small></span><span class="rt" style="flex-direction:row;align-items:center;gap:10px"><?= h($x === 'Today' ? sl_date($at, 'H:i') : sl_date($at, $x === 'This week' ? 'D' : 'j M')) ?><?php if (!$n['read']): ?><i class="cu-un" role="img" aria-label="Unread"></i><?php endif; ?></span></a><?php endforeach; if (!$d['items']): ?>
<div class="none"><i class="ic i-bell" aria-hidden="true"></i><b><?= $d['filter'] === 'unread' ? 'You have read them all' : 'No messages yet' ?></b><a class="tbtn" href="<?= h(sl_route('LiveTracking')) ?>">Track my parcels</a></div><?php endif; ?></div>
<?= sl_tabletPager((int) $d['count'], (int) $d['per'], (int) $d['page']) ?></section>
<section class="pn scr cu-ms" aria-label="Message" data-tb-part="detail"><?php if (!$cur): ?><div class="none" style="flex:1"><i class="ic i-bell" aria-hidden="true"></i><b>No message chosen</b></div><?php else: ?>
<button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the list"><i class="ic i-left" aria-hidden="true"></i></button><?= $k !== '' ? sl_cuArt($what[$k] ?? '') : '<span class="cu-art cu-aic" aria-hidden="true"><i class="ic i-' . h($cur['icon']) . '"></i></span>' ?>
<div class="in"><div><small class="cu-mu"><?= h(sl_date($rows[$sel]->at ?? '', 'l j F, H:i')) ?></small><h2 style="margin-top:4px"><?= h($say($cur)) ?></h2></div>
<?php if ($p): ?><div><?php if (isset($what[$k])) echo sl_cuLine('Inside', $what[$k]); echo sl_cuLine('Number', $p->order_prefix . $p->order_no); echo sl_cuLine('Now', sl_eSt(sl_statusLabel($p->status_courier))); if ((float) $p->total_weight > 0) echo sl_cuLine('Weight', sl_weight($p->total_weight)); ?></div>
<?php if ($past): ?><div class="stp"><?php foreach ($past as $i => $t): ?><div class="<?= $i ? 'ok' : 'now' ?>"><i><i class="ic ic-sm i-<?= $i ? 'check' : ($k[0] === 'p' ? 'ship' : 'plane') ?>" aria-hidden="true"></i></i><div><b><?= h(sl_eSt(sl_statusLabel($t->status_courier))) ?></b></div><small><?= h(sl_date($t->t_date, 'j M')) ?></small></div><?php endforeach; ?></div><?php endif; endif; ?>
<div class="rowx wrapx cu-end" style="flex-direction:row"><?php if ($cur['href'] !== ''): $to = $k !== '' ? sl_route('MyParcels') . '?filter=all&sel=' . $k : $cur['href']; ?><a class="tbtn pri" style="flex:1" href="<?= h($to) ?>"<?= $cur['read'] ? '' : ' data-ca-read="' . $sel . '"' ?>><?= $k !== '' ? 'Open the parcel' : 'Open the delivery' ?></a><?php endif; ?><?php if (!$cur['read']): ?><button type="button" class="tbtn" style="flex:<?= $cur['href'] !== '' ? 'none' : '1' ?>" data-sl-action="ajax/sl/notifications_ajax.php" data-p-op="read" data-p-id="<?= $sel ?>" data-sl-reload>Mark read</button><?php endif; ?></div></div><?php endif; ?></section>
</div></main>
