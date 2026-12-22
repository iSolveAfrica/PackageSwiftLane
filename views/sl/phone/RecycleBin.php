<?php
/**
 * M-RecycleBin (recycle_bin.php): what was deleted and can come back, what came back, and what is gone for good.
 * Same data, rights and POST actions as the web page (helpers/recycle_bin.php). "Delete for good" opens BinPurge.
 */
$slPhone['tab'] = 'Controls';
$slPhone['scripts'][] = 'dataJs/sl/phone/recycle_bin.js';
$f = $d['f']; $st = $d['stats']; $k = in_array($f['status'], ['restored', 'purged'], true) ? $f['status'] : 'binned';
$list = $d['list'] ?: rb_listBatches($user, ['status' => $k] + $f);
if ($f['status'] === 'all') $list = rb_listBatches($user, ['status' => 'binned'] + $f);
$url = fn(array $p) => 'recycle_bin.php?' . http_build_query(array_filter($p + ['status' => $k, 'q' => $f['q']], fn($v) => $v !== '' && $v !== null));
$icon = function (string $t): string {
    foreach (['add_order' => 'plane', 'courier' => 'plane', 'customers_packages' => 'ship', 'consolidate' => 'layers', 'pre_alert' => 'bell', 'message' => 'message', 'conversation' => 'message', 'campaign' => 'send', 'setting' => 'sliders', 'scan' => 'scan', 'waybill' => 'file', 'exception' => 'alert', 'quer' => 'search', 'zone' => 'pin', 'pickup_code' => 'key', 'users' => 'user', 'recipient' => 'user', 'employee' => 'user', 'hr_' => 'users', 'payment' => 'receipt', 'charge' => 'receipt',
        'invoice' => 'receipt', 'delivery' => 'truck', 'rider' => 'truck', 'ticket' => 'ticket', 'address' => 'pin', 'office' => 'warehouse', 'branch' => 'warehouse', 'warehouse' => 'warehouse', 'file' => 'file', 'notif' => 'bell', 'notice' => 'bell', 'news' => 'news', 'promo' => 'tag'] as $m => $i) if (strpos($t, $m) !== false) return $i;
    return 'box';
};
$who = fn($n) => trim((string) $n) !== '' && stripos((string) $n, 'database:') !== 0 ? explode(' ', trim((string) $n))[0] : 'the system';
$when = fn($t) => $t ? (date('Y-m-d', strtotime($t)) === date('Y-m-d') ? date('H:i', strtotime($t)) : (strtotime($t) > time() - 6 * 86400 ? date('D H:i', strtotime($t)) : sl_date($t, 'M j, Y'))) : '';
$plural = fn(string $w, int $n) => $n === 1 ? $w : (preg_match('/(s|x|history|tracking|staff|news)$/i', $w) ? $w : (preg_match('/[^aeiou]y$/i', $w) ? substr($w, 0, -1) . 'ies' : $w . 's'));
$back = function (array $r) use ($plural, &$names): string { // "2 shipment items and 1 charge / payment"
    $a = [];
    foreach ($r['parts'] as $p) { $n = $p['n'] - ($p['table'] === $r['main_table'] ? 1 : 0); if ($n > 0) $a[] = $n . ' ' . (strpos($l = $names[$p['table']] ?? $p['label'], 'Mr.') === 0 ? $plural($l, $n) : lcfirst($plural($l, $n))); }
    $last = array_pop($a);
    return $a ? implode(', ', $a) . ' and ' . $last : (string) $last;
};
// Plain names for records rb_tableLabel() only knows by their table
$names = ['cdb_users' => 'Account', 'cdb_ai_messages' => 'Mr. GEE message', 'cdb_ai_conversations' => 'Mr. GEE chat', 'cdb_cs_messages' => 'Support message', 'cdb_cs_tasks' => 'Support follow-up', 'cdb_cs_rules' => 'Support rule', 'cdb_cs_kb' => 'Help article', 'cdb_comm_campaigns' => 'Campaign', 'cdb_sl_settings' => 'Setting',
    'cdb_log_saved_queries' => 'Saved log search', 'cdb_hr_payslips' => 'Payslip', 'cdb_warehouse_scans' => 'Warehouse scan', 'cdb_rider_scans' => 'Rider scan', 'cdb_delivery_offers' => 'Delivery offer', 'cdb_delivery_events' => 'Delivery step', 'cdb_delivery_zones' => 'Delivery area', 'cdb_pickup_code_items' => 'Pickup code parcel',
    'cdb_cargo_exceptions' => 'Cargo exception', 'cdb_department_members' => 'Department member', 'cdb_staff_branches' => 'Staff branch'];
$name = function (array $r) use ($names): string {
    $l = trim((string) $r['label']);
    if ($r['main_table'] === 'cdb_sl_settings') $l = ucfirst(str_replace('_', ' ', ltrim($l, '#')));
    return trim(($names[$r['main_table']] ?? preg_replace('/^Hr /', 'HR ', $r['type'])) . ' ' . $l);
};
if ($k === 'binned' && ($d['canRestore'] || $d['canPurge'])) sl_phoneSheet('binrow', 'Deleted record', '<div class="v2-shb"><p data-rb-text></p><div class="mx-btns">'
    . ($d['canRestore'] ? '<button type="button" class="mx-btn" data-rb-restore><i class="ic ic-sm i-reply" aria-hidden="true"></i><span>Restore everything</span></button>' : '')
    . ($d['canPurge'] ? '<a class="mx-btn sec" href="recycle_bin.php" data-rb-purge><i class="ic ic-sm i-trash" aria-hidden="true"></i>Delete for good</a>' : '<button type="button" class="mx-btn sec" data-sheet-close>Close</button>') . '</div></div>');
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-q.css')) ?>">
<?= sl_phoneTop('Recycle bin', '', ['back' => sl_userIs('admin') ? 'admin_controls.php' : 'menu.php'], sl_phoneMore([['icon' => 'home', 'label' => 'Home', 'href' => sl_route('Main')], ['icon' => 'menu', 'label' => 'Everything', 'href' => 'menu.php']])) ?>
<main class="mx-body">
<nav class="mx-seg" aria-label="Which records"><?php foreach (['binned' => 'In the bin', 'restored' => 'Restored', 'purged' => 'Gone'] as $s => $l): ?><a href="<?= h($url(['status' => $s])) ?>"<?= $s === $k ? ' class="on" aria-current="page"' : '' ?>><?= $l ?><?= (int) $st[$s] ? ' ' . number_format((int) $st[$s]) : '' ?></a><?php endforeach; ?></nav>
<?php if ($st['binned'] + $st['restored'] + $st['purged'] > 5 || $f['q'] !== ''): ?><form class="mx-srch" method="get" action="recycle_bin.php" role="search"><input type="hidden" name="status" value="<?= h($k) ?>"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($f['q']) ?>" aria-label="Search the bin" placeholder="Number, name or who deleted it" autocomplete="off" enterkeyhint="search"></label></form><?php endif; ?>
<?php if (!$list['rows']): ?>
<section class="mx-card"><?= $f['q'] !== '' ? sl_mxEmpty('search', 'Nothing found', 'Try another number or name.') : sl_mxEmpty($k === 'binned' ? 'trash' : ($k === 'restored' ? 'reply' : 'check'), ['binned' => 'The bin is empty', 'restored' => 'Nothing restored yet', 'purged' => 'Nothing deleted for good'][$k], ['binned' => 'Records people delete wait here.', 'restored' => 'Records you bring back show here.', 'purged' => 'The number, who, when and why stay here.'][$k]) ?></section>
<?php else: ?>
<section class="mx-card mx-list"><?php foreach ($list['rows'] as $r): $act = $k === 'binned' && ($d['canRestore'] || $d['canPurge']); $more = $back($r);
$sub = $k === 'binned' ? 'Deleted by ' . $who($r['deleted_by_name']) . ' · ' . $when($r['deleted_at']) : ($k === 'restored' ? 'Restored by ' . $who($r['restored_by_name']) . ' · ' . $when($r['restored_at']) : $who($r['purged_by_name']) . ' · ' . $when($r['purged_at']) . ($r['purge_reason'] ? ' · reason: ' . $r['purge_reason'] : '')); ?>
<<?= $act ? 'button type="button" data-rb="' . h($r['batch_id']) . '" data-rb-name="' . h($name($r)) . '" data-rb-line="' . h(($more !== '' ? 'Comes back with ' . $more . '.' : 'It comes back as it was.') . ($r['reason'] ? ' Reason given: ' . $r['reason'] . '.' : '')) . '" aria-haspopup="dialog"' : 'div' ?> class="mx-row"><span class="mx-li"><i class="ic i-<?= $k === 'purged' ? 'trash' : ($k === 'restored' ? 'reply' : h($icon($r['main_table']))) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b class="q-x"><?= h($name($r)) ?></b><small<?= $k === 'purged' ? ' style="white-space:normal"' : '' ?>><?= h($sub . ($k === 'binned' && $more !== '' ? ' · with ' . $more : '')) ?></small></span><?php if ($k !== 'binned'): ?><span class="mx-rr"><span class="sl-pill <?= $k === 'restored' ? 'delivered' : 'plain' ?>"><?= $k === 'restored' ? 'Restored' : 'Gone' ?></span></span><?php elseif ($act): ?><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i><?php endif; ?></<?= $act ? 'button' : 'div' ?>><?php endforeach; ?></section>
<?php $pages = (int) ceil($list['total'] / $list['per']); if ($pages > 1): ?><div class="mx-two"><?php if ($list['page'] > 1): ?><a class="mx-btn sec" href="<?= h($url(['page' => $list['page'] - 1])) ?>">Newer</a><?php else: ?><span></span><?php endif; ?><?php if ($list['page'] < $pages): ?><a class="mx-btn sec" href="<?= h($url(['page' => $list['page'] + 1])) ?>">Older</a><?php endif; ?></div><p class="mx-note">Page <?= (int) $list['page'] ?> of <?= $pages ?></p><?php endif; ?>
<?php endif; ?>
<p class="mx-note"><?= $k === 'binned' ? ($d['canRestore'] ? 'Restoring brings back every linked record, or none.' : 'You can look, but not restore. Ask an administrator.') : ($k === 'purged' ? 'These cannot come back.' : 'Restored records are back where they were.') ?></p>
</main>
