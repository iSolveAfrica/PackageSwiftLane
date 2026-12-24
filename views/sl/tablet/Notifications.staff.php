<?php
/**
 * T-Alerts: the signed-in person's alerts, the chosen one, and what they hear about. $d = sl_notificationsData() (GET filter, page)
 * and sel. Changes go to ajax/sl/notifications_ajax.php (op read, read_all, pref) as on the phone.
 */
require_once __DIR__ . '/_freight.php';
require_once CDP_ROOT . '/views/sl/data/ops_common.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Notifications';
require_once CDP_ROOT . '/views/sl/phone/_cnote.php';
foreach ($d['items'] as &$i) { [$t, $ic] = sl_staffNoteKind((string) $i['t'], (int) (preg_match('/^Sea/', (string) $i['d']) ? 4 : 0)); $i['t'] = $t; if ($ic !== '') $i['ic'] = 'i-' . $ic; }
unset($i);
$sel = (int) ($_GET['sel'] ?? 0) ?: (int) ($d['items'][0]['id'] ?? 0);
$cur = null; foreach ($d['items'] as $i) if ($i['id'] === $sel) $cur = $i;
$n = $cur ? sl_row('SELECT b.order_id, b.shipping_type, b.notification_date FROM cdb_notifications_users a JOIN cdb_notifications b ON b.notification_id = a.notification_id WHERE a.user_id = :u AND b.notification_id = :n', [':u' => (int) $_SESSION['userid'], ':n' => $cur['id']]) : null;
$sea = $n && (int) $n->shipping_type === 4;
$p = $n && (int) $n->order_id && (int) $n->shipping_type !== 99 && $cur['href'] !== '' ? sl_row('SELECT * FROM ' . ($sea ? 'cdb_customers_packages' : 'cdb_add_order') . ' WHERE order_id = :o', [':o' => (int) $n->order_id]) : null;
if ($p && !sl_opsInScope($p)) $p = null;
$past = $p ? array_slice(sl_trackHistory($p->order_prefix . $p->order_no), 0, 5) : [];
$trk = $wet = []; // the number of the parcel says more than its kind
foreach ($d['items'] as $i) if (preg_match('/^(Sea package|Air shipment) #(\d+)$/', $i['d'], $m)) $trk[$m[1] === 'Sea package' ? 1 : 0][(int) $m[2]] = '';
foreach ($trk as $s => $ids) foreach (sl_rows('SELECT * FROM ' . ($s ? 'cdb_customers_packages' : 'cdb_add_order') . ' WHERE order_id IN (' . implode(',', array_map('intval', array_keys($ids))) . ')') as $r) { $trk[$s][(int) $r->order_id] = $r->order_prefix . $r->order_no; if ($s || cdp_isSeaCategory($r->order_item_category ?? 0)) $wet[$s . '-' . (int) $r->order_id] = 1; }
$what = function (array $i) use ($trk, $wet): string {
    if (preg_match('/^(Sea package|Air shipment) #(\d+)$/', $i['d'], $m)) return ($m[1] === 'Sea package' || isset($wet['0-' . $m[2]]) ? 'Sea' : 'Air') . (($no = $trk[$m[1] === 'Sea package' ? 1 : 0][(int) $m[2]] ?? '') !== '' ? ' · ' . $no : '');
    return (string) preg_replace('/ #\d+$/', '', $i['d']);
};
$url = fn(string $f) => h(sl_url(['filter' => $f === 'all' ? null : $f, 'page' => null, 'sel' => null]));
$d['unread'] = (int) sl_scalar('SELECT COUNT(*) FROM cdb_notifications_users a JOIN cdb_notifications b ON a.notification_id = b.notification_id WHERE a.user_id = :u AND a.notification_read = 0', [':u' => (int) $_SESSION['userid']]); // from the same rows as All
$count = fn(string $f) => $f === $d['filter'] ? $d['count'] : ($f === 'unread' ? $d['unread'] : null);
?>
<?= sl_ftCss() . sl_tabletTop('Notifications', $d['unread'] ? sl_num($d['unread']) . ' new' : 'All read', $d['unread'] ? '<button type="button" class="tbtn" data-sl-action="ajax/sl/notifications_ajax.php" data-p-op="read_all" data-sl-reload><i class="ic i-check" aria-hidden="true"></i>Mark all as read</button>' : '') ?>
<main class="tc fit"><div class="sp3">
<section class="pn tl ft-two-l" data-tb-part="list" aria-label="Notifications"><div class="top"><div class="chips"><?php foreach ([['all', 'All'], ['unread', 'New'], ['shipments', 'Shipments']] as [$f, $l]): $on = $f === $d['filter']; ?><a data-tb-swap class="<?= $on ? 'on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= $url($f) ?>"><?= $l ?><?php if ($count($f) !== null): ?> <em><?= sl_num($count($f)) ?></em><?php endif; ?></a><?php endforeach; ?></div></div>
<div class="rows" data-tb-scroll="rows"><?php foreach ($d['items'] as $i): $on = $i === $cur; ?><a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> data-tb-swap href="<?= h(sl_url(['sel' => $i['id']])) ?>"><span class="gi<?= $i['ic'] === 'i-ship' ? ' blue' : ($i['ic'] === 'i-bell' ? ' plain' : '') ?>"><i class="ic <?= h($i['ic']) ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h($i['t']) ?></b><small><?= h($what($i)) ?></small></span><span class="rt"><?= h(str_replace(' ago', '', $i['w'])) ?><?php if (!$i['read']): ?><i class="ft-dot" role="img" aria-label="New"></i><?php endif; ?></span></a><?php endforeach; ?>
<?php if (!$d['items']): ?><div class="none"><i class="ic i-bell" aria-hidden="true"></i><b><?= $d['filter'] === 'unread' ? 'You have read them all' : 'No notifications yet' ?></b></div><?php endif; ?></div><?= sl_tabletPager((int) $d['count'], (int) $d['per'], (int) $d['page']) ?></section>
<section class="pn ft-wb" data-tb-part="detail" aria-label="Chosen notification"><?php if ($cur): ?>
<div class="ft-wh"><button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the list"><i class="ic i-left" aria-hidden="true"></i></button><span class="gi<?= $sea ? ' blue' : '' ?>"><i class="ic <?= h($cur['ic']) ?>" aria-hidden="true"></i></span><span class="ft-mu" style="flex:1"><?= h(preg_replace('/ #\d+$/', '', $cur['d'])) ?></span><?php if (!$cur['read']): ?><span class="sl-pill pending">New</span><?php endif; ?></div>
<div class="ft-scr"><div class="ft-in"><div><h2 class="ft-big"><?= h($cur['t']) ?></h2><small class="ft-mu"><?= h(sl_ftWhen($n->notification_date ?? null)) ?></small></div>
<?php if ($p): $us = sl_usersById([(int) $p->sender_id]); ?><div class="kv"><div><small>Parcel</small><b class="mono"><?= h($p->order_prefix . $p->order_no) ?></b></div><div><small>Customer</small><b><?= h(sl_userName($us[(int) $p->sender_id] ?? null)) ?></b></div><div><small>Now</small><b><?= h(sl_eSt(sl_statusLabel($p->status_courier))) ?></b></div><div><small>Weight</small><b><?= h(sl_weight($p->total_weight)) ?></b></div></div>
<?php if ($past): ?><b class="ft-h">What happened</b><div class="stp"><?php foreach ($past as $i => $t): ?><div class="<?= $i ? 'ok' : 'now' ?>"><i><i class="ic ic-sm i-<?= $i ? 'check' : ($sea ? 'ship' : 'plane') ?>" aria-hidden="true"></i></i><div><b><?= h(sl_eSt(sl_statusLabel($t->status_courier))) ?></b><small><?= h(sl_ftWhen($t->t_date)) ?></small></div></div><?php endforeach; ?></div><?php endif; ?><?php endif; ?></div></div>
<?php if ($cur['href'] !== '' || !$cur['read']): ?><div class="ft-ft"><?php if (!$cur['read']): ?><button type="button" class="tbtn<?= $cur['href'] === '' ? ' wide' : '' ?>" data-sl-action="ajax/sl/notifications_ajax.php" data-p-op="read" data-p-id="<?= $cur['id'] ?>" data-sl-reload><i class="ic i-check" aria-hidden="true"></i>Mark as read</button><?php endif; ?><?php if ($cur['href'] !== ''): ?><a class="tbtn pri" style="flex:1" href="<?= h($cur['href']) ?>" data-tb-pane>Open the <?= $n && (int) $n->shipping_type === 99 ? 'delivery' : 'parcel' ?></a><?php endif; ?></div><?php endif; ?>
<?php else: ?><div class="none" style="flex:1"><i class="ic i-bell" aria-hidden="true"></i><b>No notification chosen</b></div><?php endif; ?></section>
<section class="pn scr" data-tb-part="side" aria-label="Tell me about"><div class="ph in"><h2>Tell me about</h2></div><div class="ft-tgs"><?php foreach ($d['events'] as $e) echo sl_mxToggle($e['label'], '', (bool) $e['on'], 'ajax/sl/notifications_ajax.php', $e['key'], ['op' => 'pref', 'channel' => 'inapp']); ?></div>
<div class="ph in"><h2>Send it by</h2></div><div class="ft-tgs"><?php foreach ($d['channels'] as $c) echo sl_mxToggle(['inapp' => 'In the app', 'sms' => 'Text message'][$c['key']] ?? $c['label'], '', (bool) $c['on'], 'ajax/sl/notifications_ajax.php', 'all', ['op' => 'pref', 'channel' => $c['key']]); ?></div></section>
</div></main>
