<?php
/**
 * T-Owed: bills nobody has paid, the customer who owes and what they were told (accounts_receivable.php, finance on).
 * $d = views/sl/data/finance.php sl_arData() (GET filter, q, page) and sel = kind-id of a bill. Reminders: ajax/sl/ar_remind_ajax.php.
 */
require_once __DIR__ . '/_money.php';
$slPhone['nav'] = 'staff';
$b = array_column($d['buckets'], null, 'f');
$late = $b['1-30']['n'] + $b['31-60']['n'] + $b['60']['n'];
$lateOpts = ['overdue' => ['All late', $late, $late === 1 ? 'Late bill' : 'Late bills', ['user', sl_num($d['overdueCustomers']) . ($d['overdueCustomers'] === 1 ? ' customer' : ' customers'), 'dn']]];
foreach (['1-30' => '1 to 30 days', '31-60' => '31 to 60 days', '60' => 'Over 60 days'] as $k => $l) if ($b[$k]['n'] || $d['filter'] === $k) $lateOpts[$k] = [$l, $b[$k]['n'], $l, ['dollar', $b[$k]['v'], 'dn']];
$tiles = sl_tabletFilters([
    ['receipt', 'Open bills', ['all' => ['All owed', $d['n'], $d['n'] === 1 ? 'Open bill' : 'Open bills', ['dollar', $d['total']]]]],
    ['calendar', 'Not late yet', ['current' => ['Not late yet', $b['current']['n'], 'Not late yet', ['dollar', $b['current']['v']]]]],
    ['hourglass', 'Late bills', $lateOpts],
    ['check', 'Paid bills', ['paid' => ['Paid', $d['paidN'], $d['paidN'] === 1 ? 'Paid bill' : 'Paid bills']]],
], 'filter', $d['filter'] === 'pending' ? 'current' : $d['filter']);
$sel = (string) ($_GET['sel'] ?? '');
if ($sel === '' && $d['rows']) $sel = $d['rows'][0]['kind'] . '-' . $d['rows'][0]['id'];
$canRemind = $user->cdp_hasPermission('view_receivable_accounts') && !sl_userIs('client');
sl_phoneSheet('more', 'More actions', sl_phoneSheetRow(['icon' => 'download', 'label' => 'Download this list', 'href' => sl_url(['export' => 'csv', 'sel' => null]), 'attrs' => 'download'])
    . (sl_phoneMayOpen(sl_route('BillingHub')) ? sl_phoneSheetRow(['icon' => 'receipt', 'label' => 'Billing', 'href' => sl_route('BillingHub')]) : ''));
echo sl_tmCss() . sl_tabletTop('Owed', $d['total'] . ' not paid', sl_tabletIcon('more', 'More actions', '', 'data-sheet="more" aria-haspopup="dialog"')
    . ($d['canRemind'] && $d['overdueCustomers'] ? '<button type="button" class="tbtn pri" data-sl-action="ajax/sl/ar_remind_ajax.php" data-p-op="overdue" data-sl-confirm="Send a payment reminder to the customers with late bills?"><i class="ic i-send" aria-hidden="true"></i>Remind all late</button>' : ''));
?>
<main class="tc fit"><?= $tiles ?><div class="sp3 tm-owe">
<section class="pn tl" aria-label="Bills">
<div class="top"><form method="get" action="<?= h(sl_route('AccountsReceivable')) ?>" role="search" data-tb-swap><span data-tb-part="lform" hidden><?php if ($d['filter'] !== 'all'): ?><input type="hidden" name="filter" value="<?= h($d['filter']) ?>"><?php endif; ?></span><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" aria-label="Name, locker or bill" placeholder="Name, locker or bill" autocomplete="off" enterkeyhint="search"></label></form><div class="tm-pt" data-tb-part="lhead"><div class="rowx" style="min-height:44px;padding:0 4px"><span class="tm-m"><?= sl_num($d['count']) ?> shown</span><?php if ($d['filter'] !== 'all' || $d['q'] !== ''): ?><a class="push lk-all" href="<?= h(sl_route('AccountsReceivable')) ?>">Show all</a><?php endif; ?></div></div></div>
<div class="rows" data-tb-part="list">
<?php foreach ($d['rows'] as $r): $k = $r['kind'] . '-' . $r['id']; $on = $k === $sel; ?>
<a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['sel' => $k])) ?>" data-tb-swap><span class="av" aria-hidden="true"><?= h($r['ini']) ?></span><span class="tx"><b><?= h($r['name']) ?></b><small class="mono"><?= h($r['inv']) ?></small></span><span class="rt"><b><?= h($r['amt']) ?></b><span class="<?= $r['cls'] === 'overdue' ? 'dn' : ($r['cls'] === 'paid' ? 'up' : 'wn') ?>"><?= h(preg_match('/(\d+) d$/', $r['st'], $m) ? sl_num($m[1]) . ($m[1] === '1' ? ' day late' : ' days late') : ($r['cls'] === 'paid' ? 'Paid' : 'Not late yet')) ?></span></span></a>
<?php endforeach; if (!$d['rows']): ?><div class="none"><i class="ic i-check" aria-hidden="true"></i><b><?= $d['q'] !== '' ? 'Nothing matches' : 'Nothing owed here' ?></b></div><?php endif; ?>
</div>
<div class="tm-pt" data-tb-part="lpage"><?= sl_tabletPager((int) $d['count'], (int) $d['per'], (int) $d['page']) ?></div></section>
<?php
[$kind, $id] = array_pad(explode('-', $sel, 2), 2, '');
$u = sl_arBillsSql();
$age = 'DATEDIFF(CURDATE(), COALESCE(x.due_date, x.issued))';
$cur = (int) $id > 0 ? sl_row("SELECT x.*, $age AS age, u.fname, u.lname, u.locker, u.phone, u.email FROM $u x LEFT JOIN cdb_users u ON u.id = x.sender_id WHERE x.kind = :k AND x.id = :i" . (sl_userIs('client') ? ' AND x.sender_id = ' . (int) $_SESSION['userid'] : ''), [':k' => $kind, ':i' => (int) $id]) : null;
if (!$cur): ?>
<section class="pn" data-tb-part="detail"><div class="none" style="flex:1"><i class="ic i-receipt" aria-hidden="true"></i><b><?= $sel !== '' ? 'Bill not found' : 'No bill chosen' ?></b></div></section><section class="pn" data-tb-part="side" hidden></section>
<?php else:
    $uid = (int) $cur->sender_id;
    $name = trim(($cur->fname ?? '') . ' ' . ($cur->lname ?? '')) ?: 'Customer';
    $isOpen = (int) $cur->status_invoice === 23;
    $bills = $uid ? sl_rows("SELECT x.*, $age AS age FROM $u x WHERE x.sender_id = :c AND x.status_invoice = 23 ORDER BY age DESC LIMIT 60", [':c' => $uid]) : ($isOpen ? [$cur] : []);
    $owes = array_sum(array_map(fn($r) => (float) $r->amt, $bills));
    $old = $bills ? max(0, (int) $bills[0]->age) : 0;
    $route = fn($r) => sl_phoneMayOpen($x = sl_route(['shipment' => 'ShipmentDetail', 'package' => 'PackageDetail', 'consolidation' => 'ConsolidationDetail'][$r->kind], ['id' => (int) $r->id])) ? $x : '';
    $who = $uid && sl_phoneMayOpen($x = sl_route('CustomerProfile', ['id' => $uid])) ? $x : '';
    $pay = $isOpen && $uid && sl_phoneMayOpen(sl_route('RecordPayment')) ? sl_route('RecordPayment', ['type' => $cur->kind, 'customer' => $uid, 'id' => (int) $cur->id]) : '';
    $phone = preg_replace('/\D+/', '', (string) $cur->phone);
    $word = ['shipment' => 'Air shipment', 'package' => 'Sea package', 'consolidation' => 'Load'];
    $sent = $uid && sl_tableExists('cdb_message_log') ? sl_rows("SELECT created_at, channel, status, entity_label, sent_by_name FROM cdb_message_log WHERE recipient_user_id = :c AND source = 'ar_reminder' ORDER BY id DESC LIMIT 8", [':c' => $uid]) : [];
?>
<section class="pn tm-pn" aria-label="Customer" data-tb-part="detail">
<div class="ph in"><button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the list"><i class="ic i-left" aria-hidden="true"></i></button><span class="av" aria-hidden="true"><?= h(sl_initials($name)) ?></span><div class="tx"><b style="font-size:18px"><?= h($name) ?></b><?php if ($cur->locker): ?><small>Locker <?= h($cur->locker) ?></small><?php endif; ?></div><?= $who !== '' ? sl_tabletIcon('user', 'Open the customer', $who, 'data-tb-pane') : '' ?></div>
<div class="tm-d">
<?php if (!$isOpen): ?><div class="note ok"><i class="ic i-check" aria-hidden="true"></i><span><?= h($cur->inv . ', ' . sl_money($cur->amt) . ', is paid' . ($cur->payment_date ? ' since ' . sl_date($cur->payment_date, 'j M Y') : '')) ?></span></div><?php endif; ?>
<div class="rowx"><div style="flex:1;min-width:0"><small class="tm-m"><?= $bills ? 'Owes' : 'Owes nothing' ?></small><div class="tm-fig"><?= h(sl_money($owes)) ?></div></div><?php if ($old): ?><span class="sl-pill overdue"><?= sl_num($old) . ($old === 1 ? ' day' : ' days') ?> late</span><?php elseif ($bills): ?><span class="sl-pill pending">Not late yet</span><?php endif; ?></div>
<?php if ($bills): ?><table class="tbl tm-bills"><thead><tr><th>Bill</th><th>Late</th><th class="n">Amount</th></tr></thead><tbody>
<?php foreach ($bills as $r): $x = $route($r); $t = '<b class="mono">' . h($r->inv) . '</b><small>' . h($word[$r->kind] . ', ' . sl_date($r->issued, 'j M')) . '</small>'; ?><tr<?= $r->kind === $kind && (int) $r->id === (int) $id ? ' class="on"' : '' ?>><td><?= $x !== '' ? '<a class="tm-b" href="' . h($x) . '" data-tb-pane>' . $t . '</a>' : '<span class="tm-b">' . $t . '</span>' ?></td><td class="<?= $r->age > 0 ? 'dn' : '' ?>"><?= $r->age > 0 ? sl_num($r->age) . ($r->age == 1 ? ' day' : ' days') : 'No' ?></td><td class="n"><b style="font-weight:600"><?= h(sl_money($r->amt)) ?></b></td></tr><?php endforeach; ?>
</tbody></table><?php endif; ?>
</div>
<?php if ($pay !== ''): ?><div class="foot"><a class="tbtn pri wide" href="<?= h($pay) ?>" data-tb-pane><i class="ic i-dollar" aria-hidden="true"></i>Record payment</a></div><?php endif; ?>
</section>
<section class="pn tm-pn" aria-label="Reminder" data-tb-part="side"><div class="ph in"><h2><?= $isOpen ? 'Reminder' : 'This bill' ?></h2><?= $phone !== '' ? sl_tabletIcon('phone', 'Call ' . $name, 'tel:+' . $phone) . sl_tabletIcon('whatsapp', 'WhatsApp ' . $name, 'https://wa.me/' . $phone, 'target="_blank" rel="noopener"') : '' ?></div>
<div class="tm-d"><div class="kv c1"><div><small>Bill</small><b class="mono"><?= h($cur->inv) ?></b></div><div><small>Amount</small><b><?= h(sl_money($cur->amt)) ?></b></div><div><small><?= $isOpen ? 'Goes to' : 'Reach them on' ?></small><b style="overflow-wrap:anywhere"><?= h(implode(', ', array_filter([(string) $cur->phone, (string) $cur->email])) ?: 'No phone or email') ?></b></div></div>
<?php if ($sent): ?><div><div class="ph"><h2>Sent so far</h2></div><div class="stp"><?php foreach ($sent as $m): $ok = in_array($m->status, ['sent', 'delivered', 'read', 'queued'], true); ?><div class="<?= $ok ? 'ok' : '' ?>"><i><i class="ic ic-sm i-<?= $ok ? 'check' : 'x' ?>" aria-hidden="true"></i></i><div><b><?= h(['whatsapp' => 'WhatsApp', 'email' => 'Email', 'sms' => 'SMS'][$m->channel] ?? ucfirst($m->channel)) ?> <?= h($ok ? ($m->status === 'queued' ? 'is waiting to go' : $m->status) : 'did not go') ?></b><small><?= h(implode(' · ', array_filter([$m->entity_label, $m->sent_by_name]))) ?></small></div><small style="color:var(--muted)"><?= h(sl_date($m->created_at, 'j M')) ?></small></div><?php endforeach; ?></div></div><?php endif; ?></div>
<?php if ($canRemind && $isOpen && $uid): ?><div class="foot"><button type="button" class="tbtn red wide" data-sl-action="ajax/sl/ar_remind_ajax.php" data-p-op="one" data-p-kind="<?= h($cur->kind) ?>" data-p-id="<?= (int) $cur->id ?>" data-sl-reload><i class="ic i-send" aria-hidden="true"></i>Send reminder</button></div><?php endif; ?>
</section>
<?php endif; ?>
</div></main>
