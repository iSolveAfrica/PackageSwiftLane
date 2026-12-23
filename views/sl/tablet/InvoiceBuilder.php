<?php
/**
 * T-Billing: build an invoice from a parcel with the paper beside it, the invoices made, and the templates (invoice_builder.php).
 * $d = invoice_builder.php (view, manage, build, templates, q, results, pick, ai, rows, inv, log ...). Writes go to its own POST handler (op = build, email).
 */
require_once __DIR__ . '/_money.php';
$slPhone['nav'] = 'staff';
$slPhone['scripts'][] = 'dataJs/sl/tablet/money.js';
$view = (string) $d['view'];
$manage = !empty($d['manage']);
$canBuild = !empty($d['build']);
$csrf = '<input type="hidden" name="' . h(cdp_csrf_param()) . '" value="' . h(cdp_csrf_token()) . '">';
$up = '<button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the list"><i class="ic i-left" aria-hidden="true"></i></button>';
$flash = (!empty($d['error']) ? '<div class="note bad" role="alert"><i class="ic i-alert" aria-hidden="true"></i><span>' . h((string) $d['error']) . '</span></div>' : '') . (!empty($d['flash']) ? '<div class="note ok" role="status"><i class="ic i-check" aria-hidden="true"></i><span>' . h((string) $d['flash']) . '</span></div>' : '');
$pc = fn(string $k) => ['paid' => 'delivered', 'due' => 'pending', 'overdue' => 'overdue'][$k] ?? 'plain';
if ($view === 'templates' && !isset($_GET['view']) && $canBuild) { // the rail opens the work people do every day, not the designs
    $view = 'build';
    require_once CDP_ROOT . '/helpers/ai_assistant.php';
    $d = ['templates' => ib_q("SELECT t.id, t.name, t.color, MAX(v.version_no) pub FROM cdb_ib_template t JOIN cdb_ib_template_version v ON v.template_id=t.id AND v.status='published' WHERE t.active=1 GROUP BY t.id, t.name, t.color ORDER BY t.name")->fetchAll(PDO::FETCH_ASSOC), 'q' => '', 'results' => [], 'pick' => ['kind' => 'air', 'id' => 0],
        'ai' => function_exists('cdp_aiConfigured') && cdp_aiConfigured() && (!function_exists('cdp_aiCanUse') || cdp_aiCanUse($user))] + $d;
}
$place = $view === 'template' ? 'templates' : $view;
$tabs = '<nav class="chips tm-per tm-tabs" aria-label="Invoices">';
foreach (array_filter([$canBuild ? ['build', 'New invoice', 'invoice_builder.php?view=build'] : null, $canBuild ? ['built', 'Made', 'invoice_builder.php?view=built'] : null, $manage ? ['templates', 'Designs', 'invoice_builder.php?view=templates'] : null]) as [$k, $l, $u]) $tabs .= '<a href="' . $u . '"' . ($k === $place ? ' class="on" aria-current="page"' : '') . '>' . $l . '</a>';
$more = array_filter([
    sl_phoneMayOpen(sl_route('AccountsReceivable')) ? ['icon' => 'users', 'label' => 'Who owes you', 'href' => sl_route('AccountsReceivable')] : null,
    sl_phoneMayOpen(sl_route('BillingHub')) ? ['icon' => 'card', 'label' => 'Billing', 'href' => sl_route('BillingHub')] : null,
    sl_phoneMayOpen('module_controller.php') ? ['icon' => 'sliders', 'label' => 'Finance module', 'sub' => 'Switch it on or off', 'href' => 'module_controller.php'] : null,
]);
if ($more) sl_phoneSheet('more', 'More actions', implode('', array_map('sl_phoneSheetRow', $more)));
echo sl_tmCss() . sl_tabletTop('Invoices', '', $tabs . '</nav>' . ($more ? sl_tabletIcon('more', 'More actions', '', 'data-sheet="more" aria-haspopup="dialog"') : ''));

if ($view === 'build'):
    $post = (array) $d['post'];
    $pick = (array) $d['pick'];
    $q = (string) $d['q'];
    $list = (array) $d['results'];
    if (!$pick['id'] && !empty($post['order'])) { [$pk, $pi] = array_pad(explode(':', (string) $post['order']), 2, 0); $pick = ['kind' => $pk === 'sea' ? 'sea' : 'air', 'id' => (int) $pi]; }
    if ($q === '') {
        /* newest bills nobody made an invoice for yet */
        require_once CDP_ROOT . '/views/sl/data/ops_common.php';
        foreach (['air' => 'cdb_add_order', 'sea' => 'cdb_customers_packages'] as $kind => $tbl) {
            foreach (sl_rows("SELECT a.order_id, a.order_prefix, a.order_no, a.order_date, a.total_order, a.status_invoice, " . ($kind === 'air' ? 'a.due_date' : 'NULL AS due_date') . ", u.fname, u.lname, u.locker FROM $tbl a LEFT JOIN cdb_users u ON u.id = a.sender_id WHERE a.total_order > 0" . ($kind === 'air' ? ' AND a.is_deleted = 0 AND a.status_courier <> 21' : '') . " AND NOT EXISTS (SELECT 1 FROM cdb_ib_rendered_invoice i WHERE i.deleted = 0 AND i.order_kind = '$kind' AND i.order_id = a.order_id) " . sl_opsScope('a') . ' ORDER BY a.order_id DESC LIMIT 20') as $r)
                $list[] = ['kind' => $kind, 'id' => (int) $r->order_id, 'track' => $r->order_prefix . $r->order_no, 'date' => sl_date($r->order_date, 'j M Y'), 'at' => (string) $r->order_date, 'customer' => trim($r->fname . ' ' . $r->lname) . ($r->locker ? ' · ' . $r->locker : ''), 'total' => sl_money($r->total_order), 'status' => ib_statusLabel($r->status_invoice, $r->due_date ?? null)];
        }
        usort($list, fn($a, $b) => strcmp($b['at'], $a['at']));
        $list = array_slice($list, 0, 30);
    }
    if (!$pick['id'] && $list) $pick = ['kind' => $list[0]['kind'], 'id' => $list[0]['id']];
    $sel = $pick['kind'] . ':' . (int) $pick['id'];
    $doc = null;
    if ($pick['id'] > 0) { try { $doc = ib_orderDoc($pick['kind'], (int) $pick['id'], sl_phoneMe()['name']); } catch (Throwable $e) { $doc = null; } }
    $templates = (array) $d['templates'];
    $cur = (array) ($doc['currency'] ?? []);
    $bill = (array) ($doc['bill_to'] ?? []);
?>
<main class="tc fit"><?= $flash ?><div class="sp3 tm-inv">
<section class="pn tl" aria-label="Parcels"><div class="top"><form method="get" action="invoice_builder.php" role="search" data-tb-swap><span data-tb-part="lform" hidden><input type="hidden" name="view" value="build"></span><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($q) ?>" aria-label="Customer or tracking number" placeholder="Customer or number" autocomplete="off" enterkeyhint="search"></label></form><div class="tm-pt" data-tb-part="lhead"><h2 class="tm-gh" style="padding:6px 4px 0"><?= $q !== '' ? sl_num(count($list)) . ' found' : 'No invoice yet' ?></h2></div></div>
<div class="rows" data-tb-part="list"><?php foreach ($list as $r): $on = $r['kind'] . ':' . $r['id'] === $sel; ?><a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> data-tb-swap href="<?= h(sl_url(['view' => 'build', 'kind' => $r['kind'], 'order' => $r['id'], 'done' => null])) ?>"><span class="gi plain"><i class="ic i-<?= $r['kind'] === 'sea' ? 'ship' : 'plane' ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h(explode(' · ', (string) $r['customer'])[0] ?: 'No name') ?></b><small class="mono"><?= h($r['track']) ?></small></span><span class="rt"><b><?= h($r['total']) ?></b><span class="<?= ['paid' => 'up', 'overdue' => 'dn', 'due' => 'wn'][$r['status'][1]] ?? '' ?>"><?= h($r['status'][0]) ?></span></span></a><?php endforeach; ?><?php if (!$list): ?><div class="none"><i class="ic i-search" aria-hidden="true"></i><b><?= $q !== '' ? 'Nothing matches' : 'Every bill has an invoice' ?></b></div><?php endif; ?></div></section>
<section class="pn tm-pn" aria-label="Invoice details" data-tb-part="detail"><?php if (!$doc): ?><div class="none" style="flex:1"><i class="ic i-file" aria-hidden="true"></i><b>Choose a parcel</b></div><?php else: ?>
<div class="ph in"><?= $up ?><h2><?= h((string) ($bill['name'] ?? '')) ?></h2></div>
<form method="post" action="invoice_builder.php?view=build" class="tm-d" id="ib-build" data-ib-build><?= $csrf ?><input type="hidden" name="op" value="build"><input type="hidden" name="order" value="<?= h($sel) ?>">
<label class="fld">Design<select name="template_id" required<?= $templates ? '' : ' disabled' ?>><?php if (!$templates): ?><option value="">No design published yet</option><?php endif; foreach ($templates as $t): ?><option value="<?= (int) $t['id'] ?>"<?= (int) ($post['template_id'] ?? 0) === (int) $t['id'] ? ' selected' : '' ?>><?= h($t['name'] . ', version ' . (int) $t['pub']) ?></option><?php endforeach; ?></select></label>
<label class="fld">Description<textarea name="description" rows="2" maxlength="500" placeholder="Shipment of 3 cartons" data-ib-desc><?= h((string) ($post['description'] ?? '')) ?></textarea></label>
<label class="fld">Note to the customer<textarea name="client_note" rows="4" maxlength="4000" placeholder="Empty uses the note of the design" data-ib-note><?= h((string) ($post['client_note'] ?? '')) ?></textarea></label>
<?php if (!empty($d['ai'])): ?><div class="rowx wrapx"><button type="button" class="tbtn" data-ib-ai><i class="ic i-ai" aria-hidden="true"></i>Write the note</button><small class="tm-m" data-ib-ai-msg aria-live="polite"></small></div><?php endif; ?></form>
<div class="foot"><button type="submit" form="ib-build" class="tbtn red wide"<?= $templates ? '' : ' disabled' ?>><i class="ic i-check" aria-hidden="true"></i>Make the invoice</button></div><?php endif; ?></section>
<section class="tm-desk" aria-label="Preview" data-tb-part="side"><?php if ($doc): ?><div class="tm-paper">
<div class="hd"><b><?= h((string) ($doc['company']['name'] ?? '')) ?></b><span><b>Invoice</b><small><?= h(strtotime((string) $doc['date']) ? date('j M Y', strtotime((string) $doc['date'])) : (string) $doc['date']) ?></small></span></div>
<div class="to"><div><small>For</small><b><?= h((string) ($bill['name'] ?? '')) ?></b><span><?= h(implode(', ', array_filter((array) ($bill['lines'] ?? [])))) ?></span></div><div><small>Parcel</small><b class="mono"><?= h((string) $doc['number']) ?></b><span><?= $pick['kind'] === 'sea' ? 'By sea' : 'By air' ?></span></div></div>
<table><thead><tr><th>What for</th><th>How much</th><th>Price</th><th>Total</th></tr></thead><tbody><?php foreach ((array) ($doc['items'] ?? []) as $it): ?><tr><td><?= h((string) $it['name']) ?></td><td><?= isset($it['qty']) && $it['qty'] ? h(ib_qty($it['qty']) . (!empty($it['unit']) ? ' ' . sl_tmLb((string) $it['unit']) : '')) : '' ?></td><td><?= isset($it['unit_price']) && $it['unit_price'] ? h(ib_money($it['unit_price'], ['decimals' => 2] + $cur)) : '' ?></td><td><?= h(ib_money($it['subtotal'] ?? 0, $cur)) ?></td></tr><?php endforeach; ?></tbody></table>
<div class="sm"><?php foreach ((array) ($doc['taxes'] ?? []) as $tx): ?><div><span><?= h((string) $tx['label']) ?></span><b><?= h(ib_money($tx['amount'], $cur)) ?></b></div><?php endforeach; if ((float) ($doc['discount'] ?? 0) > 0): ?><div><span>Taken off</span><b><?= h(ib_money(-(float) $doc['discount'], $cur)) ?></b></div><?php endif; ?><div class="all"><span>To pay</span><b><?= h(ib_money($doc['total'] ?? 0, $cur)) ?></b></div><?php if ((float) ($doc['paid'] ?? 0) > 0): ?><div><span>Paid<?= $doc['payment_method'] ? ', ' . h((string) $doc['payment_method']) : '' ?></span><b><?= h(ib_money($doc['paid'], $cur)) ?></b></div><?php endif; ?></div>
<p data-ib-show><?= h((string) ($post['client_note'] ?? '')) ?></p></div><?php endif; ?></section>
</div></main>
<?php elseif ($view === 'built'):
    $inv = $d['inv'] ?? null;
    $q = (string) ($d['q'] ?? ($_GET['q'] ?? ''));
    $rows = $d['rows'] ?? null;
    if ($rows === null) {
        /* one invoice opened: the list beside it, read as the page reads it */
        $scope = sl_opsScope('a') !== '' ? "AND ((i.order_kind='air'" . sl_opsScope('a') . ") OR (i.order_kind='sea'" . sl_opsScope('p') . '))' : '';
        $rows = ib_q("SELECT i.id, i.order_kind, i.invoice_no, i.customer_name, i.built_at, i.delivery_log, COALESCE(a.status_invoice, p.status_invoice) st, a.due_date due FROM cdb_ib_rendered_invoice i LEFT JOIN cdb_add_order a ON i.order_kind='air' AND a.order_id=i.order_id LEFT JOIN cdb_customers_packages p ON i.order_kind='sea' AND p.order_id=i.order_id WHERE i.deleted=0 AND (i.invoice_no LIKE ? OR i.customer_name LIKE ?) $scope ORDER BY i.id DESC LIMIT 500", ["%$q%", "%$q%"])->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$r) $r['status'] = $r['st'] === null ? ['Parcel removed', 'plain'] : ib_statusLabel($r['st'], $r['due']);
        unset($r);
    } elseif ($rows) {
        $inv = ib_invoice((int) $rows[0]['id']);
        $dj = json_decode((string) $inv['doc_json'], true) ?: [];
        $d['email'] = (string) ($dj['bill_to']['email'] ?? '');
        $d['log'] = array_reverse(json_decode((string) $inv['delivery_log'], true) ?: []);
        $d['tplName'] = $rows[0]['tpl'] ?? 'Deleted template'; $d['verNo'] = (int) $rows[0]['version_no']; $d['newer'] = 0; $d['builder'] = ib_userName((int) $inv['built_by']);
    }
?>
<main class="tc fit"><?= $flash ?><?php if (!$rows && $q === '' && !$inv): ?><section class="pn pad"><div class="none"><i class="ic i-file" aria-hidden="true"></i><b>No invoice made yet</b><a class="tbtn" href="invoice_builder.php?view=build">Make the first one</a></div></section></main><?php return; endif; ?><div class="sp3 tm-made">
<section class="pn tl" aria-label="Invoices"><div class="top"><form method="get" action="invoice_builder.php" role="search" data-tb-swap><span data-tb-part="lform" hidden><input type="hidden" name="view" value="built"></span><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($q) ?>" aria-label="Invoice number or customer" placeholder="Invoice or customer" autocomplete="off" enterkeyhint="search"></label></form></div>
<div class="rows" data-tb-part="list"><?php foreach ($rows as $r): $on = $inv && (int) $r['id'] === (int) $inv['id']; ?><a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> data-tb-swap href="<?= h(sl_url(['id' => $r['id'], 'done' => null])) ?>"><span class="gi plain"><i class="ic i-<?= $r['order_kind'] === 'sea' ? 'ship' : 'plane' ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h($r['customer_name']) ?></b><small><span class="mono"><?= h($r['invoice_no']) ?></span>, <?= h(sl_date($r['built_at'], 'j M')) ?></small></span><span class="rt"><span class="<?= ['paid' => 'up', 'overdue' => 'dn', 'due' => 'wn'][$r['status'][1]] ?? '' ?>"><?= h($r['status'][0]) ?></span></span></a><?php endforeach; ?>
<?php if (!$rows): ?><div class="none"><i class="ic i-file" aria-hidden="true"></i><b><?= $q !== '' ? 'Nothing matches' : 'No invoice made yet' ?></b><?php if ($q === ''): ?><a class="tbtn" href="invoice_builder.php?view=build">Make the first one</a><?php endif; ?></div><?php endif; ?></div></section>
<section class="pn tm-pn" aria-label="Invoice" data-tb-part="detail"><?php if (!$inv): ?><div class="none" style="flex:1"><i class="ic i-file" aria-hidden="true"></i><b>No invoice chosen</b></div><?php else: $base = 'invoice_builder.php?view=print&id=' . (int) $inv['id']; ?>
<div class="ph in"><?= $up ?><h2><?= h($inv['customer_name']) ?></h2></div>
<div class="tm-d"><div class="kv"><div><small>Invoice</small><b class="mono"><?= h($inv['invoice_no']) ?></b></div><div><small>Made</small><b><?= h(sl_date($inv['built_at'], 'j M Y')) ?></b></div><div><small>Design</small><b><?= h($d['tplName'] . ', version ' . (int) $d['verNo']) ?></b></div><div><small>By</small><b><?= h($d['builder'] ?: 'Not known') ?></b></div></div>
<?php if ($inv['description'] !== ''): ?><p class="tm-m"><?= h((string) $inv['description']) ?></p><?php endif; ?>
<div class="rowx wrapx"><a class="tbtn" href="<?= h($base . '&do=print') ?>" target="_blank" rel="noopener"><i class="ic i-print" aria-hidden="true"></i>Print</a><a class="tbtn" href="<?= h($base . '&do=pdf') ?>" target="_blank" rel="noopener"><i class="ic i-download" aria-hidden="true"></i>PDF</a><a class="tbtn" href="invoice_builder.php?view=build&amp;q=<?= h(rawurlencode((string) $inv['customer_name'])) ?>&amp;kind=<?= h($inv['order_kind']) ?>&amp;order=<?= (int) $inv['order_id'] ?>"><i class="ic i-copy" aria-hidden="true"></i>Copy</a></div>
<form method="post" action="invoice_builder.php?view=built&amp;id=<?= (int) $inv['id'] ?>" class="col" style="gap:12px" id="ib-email"><?= $csrf ?><input type="hidden" name="op" value="email"><input type="hidden" name="id" value="<?= (int) $inv['id'] ?>"><label class="fld">E-mail to<input type="email" name="to" value="<?= h((string) $d['email']) ?>" required placeholder="customer@example.com"></label></form>
<div><div class="ph"><h2>Sent and printed</h2></div><?php if (!$d['log']): ?><small class="tm-m">Nothing yet</small><?php else: ?><div class="tm-ls"><?php foreach ($d['log'] as $e) echo sl_tmRow(['emailed' => 'mail', 'printed' => 'print', 'downloaded' => 'download'][$e['event'] ?? ''] ?? 'file', ['emailed' => 'E-mailed', 'printed' => 'Printed', 'downloaded' => 'Saved as PDF'][$e['event'] ?? ''] ?? ucfirst((string) ($e['event'] ?? '')), trim((string) ($e['by_name'] ?? '') . (!empty($e['to']) ? ', to ' . $e['to'] : '')), '<small>' . h(sl_date($e['at'] ?? '', 'j M, H:i')) . '</small>', '', 'plain'); ?></div><?php endif; ?></div></div>
<div class="foot"><button type="submit" form="ib-email" class="tbtn red wide"><i class="ic i-mail" aria-hidden="true"></i>Send by e-mail</button></div><?php endif; ?></section>
<section class="tm-desk" aria-label="The invoice" data-tb-part="side"><?php if ($inv): ?><iframe class="tm-sheet" title="Invoice <?= h($inv['invoice_no']) ?>" src="<?= h($base . '&embed=1') ?>"></iframe><?php endif; ?></section>
</div></main>
<?php else:
    $one = (array) ($d['t'] ?? []);
    $rows = $d['rows'] ?? ib_q("SELECT t.*, (SELECT COUNT(*) FROM cdb_ib_rendered_invoice i WHERE i.template_id=t.id) used, (SELECT MAX(version_no) FROM cdb_ib_template_version v WHERE v.template_id=t.id) ver, (SELECT MAX(version_no) FROM cdb_ib_template_version v WHERE v.template_id=t.id AND v.status='published') pub FROM cdb_ib_template t ORDER BY t.id")->fetchAll(PDO::FETCH_ASSOC);
    $tid = (int) ($one['id'] ?? 0) ?: (int) ($rows[0]['id'] ?? 0);
?>
<main class="tc fit"><?= $flash ?><?php if (!$rows): ?><section class="pn pad"><div class="none"><i class="ic i-file" aria-hidden="true"></i><b>No design yet</b><small>Designs are drawn on a computer</small></div></section></main><?php return; endif; ?><div class="sp2">
<section class="pn tl" aria-label="Designs" data-tb-part="list"><div class="rows" data-tb-scroll="rows" style="padding-top:12px"><?php foreach ($rows as $t): $on = (int) $t['id'] === $tid; ?><a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> data-tb-swap href="invoice_builder.php?view=template&amp;id=<?= (int) $t['id'] ?>"><span class="gi plain"><i class="ic i-file" aria-hidden="true"></i></span><span class="tx"><b><?= h($t['name']) ?></b><small><?= h(sl_num($t['used']) . ((int) $t['used'] === 1 ? ' invoice' : ' invoices') . ((int) $t['ver'] > (int) $t['pub'] ? ', draft waiting' : '')) ?></small></span><span class="rt"><span class="<?= $t['pub'] && $t['active'] ? 'up' : 'wn' ?>"><?= !$t['active'] ? 'Off' : ($t['pub'] ? 'In use' : 'Draft') ?></span></span></a><?php endforeach; ?></div></section>
<section class="tm-desk" aria-label="Design" data-tb-part="detail"><?php if ($tid): ?><div class="ph tm-only"><?= $up ?></div><iframe class="tm-sheet" title="Preview with sample figures" onload="try{this.contentDocument.querySelector('.ib-toolbar').remove()}catch(e){}" src="invoice_builder.php?view=preview&amp;id=<?= $tid ?>"></iframe><?php endif; ?></section>
</div></main>
<?php endif;
