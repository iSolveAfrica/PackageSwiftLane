<?php
/**
 * Invoice Builder on a phone (invoice_builder.php). M-InvoiceBld "Invoice Builder" is the build view; the built list,
 * one built invoice (print / PDF / e-mail) and the template list reuse its pieces. The template editor (view=template)
 * stays on a computer: it gets a notice and a link. Data: $d from invoice_builder.php (view, manage, build, templates,
 * q, results, pick, ai, rows, inv, log, …) plus a few counts read here through ib_q(). Amounts via ib_money().
 * Writes go to the same POST handler (op=build, op=email) with the web form's field names and CSRF token.
 */
$view = (string) ($d['view'] ?? 'build');
$manage = !empty($d['manage']);
$csrfName = cdp_csrf_param();
$csrfValue = cdp_csrf_token();
$csrf = '<input type="hidden" name="' . h($csrfName) . '" value="' . h($csrfValue) . '">';
$spark = function (array $bars): string {
    if (!$bars) return '';
    $h = '<div class="mx-sp" aria-hidden="true">';
    foreach ($bars as $b) $h .= '<i class="' . h($b['c']) . '" style="' . h($b['h']) . '"></i>';
    return $h . '</div>';
};
$kpi = function (string $icon, string $label, string $value, string $note, string $tone = '', array $sp = []) use ($spark): string {
    return '<div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-' . h($icon) . '" aria-hidden="true"></i></span><small>' . h($label) . '</small></div><b>' . h($value) . '</b><em class="' . h($tone) . '">' . h($note) . '</em>' . $spark($sp) . '</div>';
};
$seg = function (array $tabs, string $on): string {
    $o = '<div class="mx-seg" role="navigation" aria-label="Sections">';
    foreach ($tabs as [$k, $l, $href]) $o .= '<a class="' . ($k === $on ? 'on' : '') . '" href="' . h($href) . '"' . ($k === $on ? ' aria-current="page"' : '') . '>' . h($l) . '</a>';
    return $o . '</div>';
};
$fin = '<a class="nc-fin" href="module_controller.php"><i class="ic ic-sm i-sliders" aria-hidden="true"></i><span>Finance module · can be switched off in <b>Settings › Modules</b></span><i class="ic ic-sm i-right" aria-hidden="true"></i></a>';
require_once __DIR__ . '/_g.php';
$moreRows = [
    !empty($d['build']) ? ['icon' => 'file', 'label' => 'Built invoices', 'href' => 'invoice_builder.php?view=built'] : null,
    $manage ? ['icon' => 'layers', 'label' => 'Invoice templates', 'href' => 'invoice_builder.php?view=templates'] : null,
    ['icon' => 'users', 'label' => 'Who owes you', 'href' => sl_route('AccountsReceivable')],
];
$flash = '';
if (!empty($d['error'])) $flash .= '<div class="mx-ban bad"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>' . h((string) $d['error']) . '</span></div>';
if (!empty($d['flash'])) $flash .= '<div class="mx-ban ok"><i class="ic ic-sm i-check" aria-hidden="true"></i><span>' . h((string) $d['flash']) . '</span></div>';
$tabs = array_values(array_filter([!empty($d['build']) ? ['build', 'Build invoice', 'invoice_builder.php?view=build'] : null, !empty($d['build']) ? ['built', 'Built invoices', 'invoice_builder.php?view=built'] : null, $manage ? ['templates', 'Templates', 'invoice_builder.php?view=templates'] : null]));
// counts for the KPI tiles (all views)
$monthN = 0; $todayN = 0; $mailedN = 0; $sparkBuilt = [];
try {
    $monthN = (int) ib_q('SELECT COUNT(*) FROM cdb_ib_rendered_invoice WHERE deleted=0 AND built_at>=?', [date('Y-m-01 00:00:00')])->fetchColumn();
    $todayN = (int) ib_q('SELECT COUNT(*) FROM cdb_ib_rendered_invoice WHERE deleted=0 AND built_at>=?', [date('Y-m-d 00:00:00')])->fetchColumn();
    $mailedN = (int) ib_q("SELECT COUNT(*) FROM cdb_ib_rendered_invoice WHERE deleted=0 AND built_at>=? AND delivery_log LIKE '%\"emailed\"%'", [date('Y-m-01 00:00:00')])->fetchColumn();
    $byDay = [];
    foreach (ib_q('SELECT DATE(built_at) d, COUNT(*) n FROM cdb_ib_rendered_invoice WHERE deleted=0 AND built_at>=? GROUP BY DATE(built_at)', [date('Y-m-d 00:00:00', strtotime('-11 days'))])->fetchAll(PDO::FETCH_ASSOC) as $r) $byDay[$r['d']] = (int) $r['n'];
    $mx = max(1, ...array_merge([0], array_values($byDay)));
    for ($i = 11; $i >= 0; $i--) { $day = date('Y-m-d', strtotime("-$i days")); $sparkBuilt[] = ['c' => $i === 0 ? 'now' : '', 'h' => 'height:' . max(8, (int) round(($byDay[$day] ?? 0) / $mx * 100)) . '%']; }
} catch (Throwable $e) { /* counts are decoration; the page still works without them */ }
$logText = function (array $log): string {
    if (!$log) return 'Not printed, downloaded or e-mailed yet';
    $parts = [];
    foreach (array_slice(array_reverse($log), 0, 3) as $e) $parts[] = ['emailed' => 'E-mailed', 'printed' => 'Printed', 'downloaded' => 'Downloaded'][$e['event'] ?? ''] ?? ucfirst((string) ($e['event'] ?? '')) . (!empty($e['at']) ? ' ' . sl_date($e['at'], 'H:i') : '') . (!empty($e['to']) ? ' → ' . $e['to'] : '');
    return implode(' · ', $parts);
};
$dayLabel = fn(string $at) => sl_date($at, 'Y-m-d') === date('Y-m-d') ? 'Today' : (sl_date($at, 'Y-m-d') === date('Y-m-d', strtotime('-1 day')) ? 'Yesterday' : sl_date($at, 'j M'));
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-hrm.css')) ?>">
<?= sl_gTop('Invoice Builder', ['build' => '', 'built' => isset($d['inv']) ? 'Invoice ' . $d['inv']['invoice_no'] : 'Built invoices', 'templates' => 'Invoice templates', 'template' => 'Edit template'][$view] ?? '', $view === 'built' && isset($d['inv']) ? 'invoice_builder.php?view=built' : sl_route('BillingHub'), $moreRows) ?>
<main class="mx-body">
<?= $flash ?>
<section class="mx-k c2">
<?= $kpi('file', 'Built this month', (string) $monthN, $todayN ? $todayN . ' today' : ($monthN ? 'none today' : 'none yet'), $todayN ? 'up' : '', $sparkBuilt) ?>
<?= $kpi('mail', 'E-mailed', (string) $mailedN, 'link works 30 days') ?>
</section>
<?= $fin ?>
<?= $seg($tabs, $view === 'template' ? 'templates' : $view) ?>
<?php /* ================================================================ build */ if ($view === 'build'):
    $post = (array) ($d['post'] ?? []);
    $pick = (array) ($d['pick'] ?? ['kind' => 'air', 'id' => 0]);
    $results = (array) ($d['results'] ?? []);
    if (!$pick['id'] && count($results) === 1) $pick = ['kind' => $results[0]['kind'], 'id' => $results[0]['id']];
    $sel = $pick['id'] ? $pick['kind'] . ':' . $pick['id'] : (string) ($post['order'] ?? '');
    if ($sel !== '' && !$pick['id']) { [$k, $i] = array_pad(explode(':', $sel), 2, 0); $pick = ['kind' => $k === 'sea' ? 'sea' : 'air', 'id' => (int) $i]; }
    $doc = null;
    if ($pick['id'] > 0) { try { $doc = ib_orderDoc($pick['kind'], (int) $pick['id'], sl_phoneMe()['name']); } catch (Throwable $e) { $doc = null; } }
    $q = (string) ($d['q'] ?? '');
    $templates = (array) ($d['templates'] ?? []);
    $qs = 'invoice_builder.php?view=build&q=' . rawurlencode($q);
?>
<form class="mx-srch" method="get" action="invoice_builder.php"><input type="hidden" name="view" value="build"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($q) ?>" minlength="2" required aria-label="Find a shipment: tracking #, customer" placeholder="Find a shipment: tracking #, customer"></label><button type="submit" class="mx-btn sec" style="padding:0 14px">Find</button></form>
<?php if ($q !== ''): ?>
<section class="mx-card mx-list">
<?php if (!$results): ?><?= sl_mxEmpty('search', 'No shipments match “' . $q . '”', 'Try the tracking number, the customer’s name, locker or e-mail.') ?>
<?php else: usort($results, fn($a, $b) => (int) ($b['kind'] . ':' . $b['id'] === $sel) <=> (int) ($a['kind'] . ':' . $a['id'] === $sel)); foreach (array_slice($results, 0, 8) as $r): $val = $r['kind'] . ':' . $r['id']; $on = $val === $sel; ?>
<?= sl_mxRow($r['kind'] === 'sea' ? 'ship' : 'plane', $r['track'] . ' · ' . $r['customer'], ($r['kind'] === 'sea' ? 'Sea package' : 'Air shipment') . ' · ' . $r['date'] . ' · ' . $r['total'], $on ? sl_pill('Selected', 'delivered') : sl_pill($r['status'][0], ['paid' => 'paid', 'due' => 'pending', 'overdue' => 'overdue'][$r['status'][1]] ?? 'plain') . '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', $on ? '' : $qs . '&kind=' . $r['kind'] . '&order=' . (int) $r['id'], false, $on ? 'on' : '') ?>
<?php endforeach; if (count($results) > 8): ?><p class="mx-note">Showing 8 of <?= count($results) ?>. Type more of the number or name.</p><?php endif; endif; ?>
</section>
<?php else: ?>
<p class="mx-note">Search for a shipment to build its invoice. Amounts come from the shipment as billed; the invoice keeps the template version it was built with.</p>
<?php endif; ?>
<form method="post" action="<?= h($qs) ?>" id="ib-build" data-ib-build>
<?= $csrf ?><input type="hidden" name="op" value="build"><?php if ($sel !== ''): ?><input type="hidden" name="order" value="<?= h($sel) ?>"><?php endif; ?>
<section class="mx-card mx-form">
<label class="mx-f"><small>Template</small><div class="mx-in sel"><select name="template_id" required<?= $templates ? '' : ' disabled' ?>>
<?php if (!$templates): ?><option value="">No active published templates</option><?php endif; ?>
<?php foreach ($templates as $t): ?><option value="<?= (int) $t['id'] ?>"<?= (int) ($post['template_id'] ?? 0) === (int) $t['id'] ? ' selected' : '' ?>><?= h($t['name']) ?> · v<?= (int) $t['pub'] ?></option><?php endforeach; ?>
</select><i class="ic ic-sm i-down" aria-hidden="true"></i></div><small class="mx-fh">Only active published versions can build invoices</small></label>
<label class="mx-f"><small>Description</small><div class="mx-in area"><textarea name="description" rows="2" maxlength="500" placeholder="Printed under the addresses, e.g. shipment of 3 cartons, Guangzhou → Accra"><?= h((string) ($post['description'] ?? '')) ?></textarea></div></label>
<label class="mx-f"><small>Client note</small><div class="mx-in area"><textarea name="client_note" rows="3" maxlength="4000" placeholder="Leave empty to use the template’s note" data-ib-note><?= h((string) ($post['client_note'] ?? '')) ?></textarea></div></label>
</section>
<?php if (!empty($d['ai'])): ?>
<div class="nc-aib"><button type="button" class="mx-btn sec" data-ib-ai<?= $sel === '' ? ' disabled' : '' ?>><i class="ic ic-sm i-spark" aria-hidden="true"></i>Write client note</button><small data-ib-ai-msg aria-live="polite"><?= $sel === '' ? 'Choose a shipment first.' : 'The assistant drafts a note from the shipment. Check it before you build.' ?></small></div>
<?php endif; ?>
<?php if ($doc): $cur = (array) ($doc['currency'] ?? []); $bill = (array) ($doc['bill_to'] ?? []); $items = (array) ($doc['items'] ?? []); ?>
<?= sl_mxSec('Live preview') ?>
<section class="nc-inv" aria-label="Invoice preview">
<div class="nc-invh"><b><?= h(mb_strtoupper((string) ($doc['company']['name'] ?? ''))) ?></b><span><b>INVOICE</b><small class="mono"><?= h((string) $doc['number']) ?></small></span></div>
<div class="nc-inva"><div><small>Billed to</small><b><?= h((string) ($bill['name'] ?? '')) ?></b><span><?= h(implode(', ', (array) ($bill['lines'] ?? []))) ?></span></div><div><small>Shipment</small><b class="mono"><?= h((string) $doc['number']) ?></b><span><?= h(($pick['kind'] === 'sea' ? 'Sea' : 'Air') . ' · ' . $doc['date']) ?></span></div></div>
<?php foreach (array_slice($items, 0, 4) as $it): $qty = $it['qty'] ?? null; $rate = $it['unit_price'] ?? null; ?>
<div class="nc-invl"><span><?= h((string) $it['name'] . ($qty && $rate && $qty != 1 ? ' · ' . ib_qty($qty) . ($it['unit'] ?? '' ? ' ' . $it['unit'] : '') . ' × ' . ib_money($rate, $cur) : '')) ?></span><b><?= h(ib_money($it['subtotal'] ?? 0, $cur)) ?></b></div>
<?php endforeach; if (count($items) > 4): ?><div class="nc-invl"><span><?= count($items) - 4 ?> more line<?= count($items) - 4 === 1 ? '' : 's' ?></span><b></b></div><?php endif; ?>
<?php foreach ((array) ($doc['taxes'] ?? []) as $tx): ?><div class="nc-invl"><span><?= h((string) $tx['label']) ?></span><b><?= h(ib_money($tx['amount'], $cur)) ?></b></div><?php endforeach; ?>
<?php if ((float) ($doc['discount'] ?? 0) > 0): ?><div class="nc-invl"><span>Discount</span><b><?= h(ib_money(-(float) $doc['discount'], $cur)) ?></b></div><?php endif; ?>
<div class="nc-invt"><span>Grand total</span><b><?= h(ib_money($doc['total'] ?? 0, $cur)) ?></b></div>
<?php if ((float) ($doc['paid'] ?? 0) > 0): ?><div class="nc-invl"><span>Paid<?= $doc['payment_method'] ? ' · ' . h((string) $doc['payment_method']) : '' ?></span><b><?= h(ib_money($doc['paid'], $cur)) ?></b></div><?php endif; ?>
<?php if (($post['client_note'] ?? '') !== ''): ?><p><?= h((string) $post['client_note']) ?></p><?php endif; ?>
</section>
<?php elseif ($sel !== ''): ?>
<div class="mx-ban bad"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>That shipment was not found or is outside your branch.</span></div>
<?php endif; ?>
<div class="mx-btns"><button type="submit" class="mx-btn"<?= $doc && $templates ? '' : ' disabled' ?>><i class="ic ic-sm i-check" aria-hidden="true"></i>Build invoice</button><a class="mx-btn sec" href="invoice_builder.php?view=built">Built invoices</a></div>
</form>
<?= sl_mxSec('Invoice templates', $manage ? 'New template' : '', $manage ? 'invoice_builder.php?view=template' : '') ?>
<section class="mx-card mx-list">
<?php if (!$templates): ?><?= sl_mxEmpty('file', 'No active published template', $manage ? 'Publish a template on a computer (Invoice Builder › Templates) to start building invoices.' : 'Ask an administrator to publish an invoice template.', $manage ? 'Templates' : '', $manage ? 'invoice_builder.php?view=templates' : '') ?>
<?php else: foreach ($templates as $t): ?>
<?= sl_mxRow('file', $t['name'], 'v' . (int) $t['pub'] . ' published', sl_pill('Published', 'delivered'), $manage ? 'invoice_builder.php?view=template&id=' . (int) $t['id'] : '') ?>
<?php endforeach; endif; ?>
</section>
<?php $recent = []; try { $recent = ib_q('SELECT id, invoice_no, customer_name, built_at, delivery_log FROM cdb_ib_rendered_invoice WHERE deleted=0 ORDER BY id DESC LIMIT 3')->fetchAll(PDO::FETCH_ASSOC); } catch (Throwable $e) {} ?>
<?= sl_mxSec('Delivery log', 'All', 'invoice_builder.php?view=built') ?>
<section class="mx-card mx-list">
<?php if (!$recent): ?><?= sl_mxEmpty('mail', 'No invoice built yet', 'Each invoice you build is listed with its prints, downloads and e-mails.') ?>
<?php else: foreach ($recent as $r): $log = json_decode((string) $r['delivery_log'], true) ?: []; ?>
<?= sl_mxRow($log ? 'mail' : 'file', $r['invoice_no'] . ' · ' . $r['customer_name'], $logText($log), '<small>' . h($dayLabel($r['built_at'])) . '</small>', 'invoice_builder.php?view=built&id=' . (int) $r['id']) ?>
<?php endforeach; endif; ?>
</section>
<?php if (!empty($d['ai'])): ?>
<script>
(function(){
 const f=document.getElementById('ib-build'),b=f&&f.querySelector('[data-ib-ai]');if(!b)return;
 const msg=f.querySelector('[data-ib-ai-msg]'),note=f.querySelector('[data-ib-note]');
 b.addEventListener('click',async()=>{const o=f.querySelector('[name=order]');if(!o){msg.textContent='Choose a shipment first.';return;}
  const fd=new FormData();fd.append(<?= json_encode($csrfName) ?>,<?= json_encode($csrfValue) ?>);fd.append('order',o.value);fd.append('description',f.querySelector('[name=description]').value);
  b.disabled=true;msg.textContent='Writing…';
  try{const r=await fetch('ajax/sl/invoice_builder_ai.php',{method:'POST',body:fd,credentials:'same-origin'});const j=await r.json();
   if(r.ok&&j.note){note.value=j.note;msg.textContent='Draft written. Check it before you build.';}else msg.textContent=j.message||'The assistant is unavailable.';}
  catch(e){msg.textContent='The assistant is unavailable.';}finally{b.disabled=false;}});
})();
</script>
<?php endif; ?>
<?php /* ================================================================ one built invoice */ elseif ($view === 'built' && isset($d['inv'])): $inv = $d['inv']; $base = 'invoice_builder.php?view=print&id=' . (int) $inv['id']; ?>
<section class="mx-card nc-rec">
<div class="nc-rech"><span class="mx-rm"><b><?= h($inv['invoice_no']) ?> · <?= h($inv['customer_name']) ?></b><small><?= h($d['tplName']) ?> v<?= (int) $d['verNo'] ?> · built <?= h(sl_date($inv['built_at'], 'j M Y H:i')) ?><?= $d['builder'] ? ' by ' . h($d['builder']) : '' ?></small></span><?= sl_pill($d['log'] ? 'Sent' : 'Built', $d['log'] ? 'delivered' : 'pending') ?></div>
<?php if ((int) $d['newer'] > (int) $d['verNo']): ?><p class="mx-note">The template now has v<?= (int) $d['newer'] ?>; this invoice stays on v<?= (int) $d['verNo'] ?>, the version it was issued with.</p><?php endif; ?>
<?php if ($inv['description'] !== ''): ?><p class="mx-note"><?= h((string) $inv['description']) ?></p><?php endif; ?>
</section>
<section class="mx-act c4">
<a href="<?= h($base . '&do=print') ?>" target="_blank" rel="noopener"><span><i class="ic i-print" aria-hidden="true"></i></span><small>Print</small></a>
<a href="<?= h($base . '&do=pdf') ?>" target="_blank" rel="noopener"><span><i class="ic i-download" aria-hidden="true"></i></span><small>PDF</small></a>
<a href="#ib-email"><span><i class="ic i-mail" aria-hidden="true"></i></span><small>E-mail</small></a>
<a href="invoice_builder.php?view=build&q=<?= h(rawurlencode((string) $inv['customer_name'])) ?>&kind=<?= h($inv['order_kind']) ?>&order=<?= (int) $inv['order_id'] ?>"><span><i class="ic i-copy" aria-hidden="true"></i></span><small>Clone</small></a>
</section>
<form method="post" action="invoice_builder.php?view=built&id=<?= (int) $inv['id'] ?>" class="mx-card mx-form" id="ib-email">
<?= $csrf ?><input type="hidden" name="op" value="email"><input type="hidden" name="id" value="<?= (int) $inv['id'] ?>">
<label class="mx-f"><small>E-mail the invoice to</small><div class="mx-in"><input type="email" name="to" value="<?= h((string) $d['email']) ?>" required placeholder="customer@example.com"></div><small class="mx-fh">The customer gets a link that works for 30 days.</small></label>
<button type="submit" class="mx-btn"><i class="ic ic-sm i-mail" aria-hidden="true"></i>Send e-mail</button>
</form>
<?= sl_mxSec('Delivery log') ?>
<section class="mx-card mx-list">
<?php if (!$d['log']): ?><?= sl_mxEmpty('mail', 'Not printed, downloaded or e-mailed yet', '') ?>
<?php else: foreach ($d['log'] as $e): ?>
<?= sl_mxRow(['emailed' => 'mail', 'printed' => 'print', 'downloaded' => 'download'][$e['event'] ?? ''] ?? 'file', ['emailed' => 'E-mailed', 'printed' => 'Printed', 'downloaded' => 'Downloaded as PDF'][$e['event'] ?? ''] ?? ucfirst((string) ($e['event'] ?? '')), trim((string) ($e['by_name'] ?? '') . (!empty($e['to']) ? ' → ' . $e['to'] : '')), '<small>' . h(sl_date($e['at'] ?? '', 'j M H:i')) . '</small>') ?>
<?php endforeach; endif; ?>
</section>
<?php /* ================================================================ built list */ elseif ($view === 'built'): $rows = (array) ($d['rows'] ?? []); $q = (string) ($d['q'] ?? ''); ?>
<form class="mx-srch" method="get" action="invoice_builder.php"><input type="hidden" name="view" value="built"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($q) ?>" aria-label="Find an invoice: number or customer" placeholder="Find an invoice: number or customer"></label></form>
<?= sl_mxSec('Built invoices' . ($q !== '' ? ' · “' . $q . '”' : ''), 'Build', 'invoice_builder.php?view=build') ?>
<section class="mx-card mx-list">
<?php if (!$rows): ?><?= sl_mxEmpty('file', $q !== '' ? 'No invoice matches' : 'No invoice built yet', $q !== '' ? 'Try the invoice number or the customer’s name.' : 'Build the first one from a shipment.', 'Build invoice', 'invoice_builder.php?view=build') ?>
<?php else: foreach (array_slice($rows, 0, 60) as $r): ?>
<?= sl_mxRow($r['order_kind'] === 'sea' ? 'ship' : 'plane', $r['invoice_no'] . ' · ' . $r['customer_name'], ($r['tpl'] ?? 'Deleted template') . ' v' . (int) $r['version_no'] . ' · ' . sl_date($r['built_at'], 'j M') . ($r['sent'] ? ' · ' . $r['sent'] . ' sent' : ''), sl_pill($r['status'][0], ['paid' => 'paid', 'due' => 'pending', 'overdue' => 'overdue'][$r['status'][1]] ?? 'plain'), 'invoice_builder.php?view=built&id=' . (int) $r['id']) ?>
<?php endforeach; if (count($rows) > 60): ?><p class="mx-note">Showing the newest 60; narrow the search for older ones.</p><?php endif; endif; ?>
</section>
<?php /* ================================================================ templates */ elseif ($view === 'templates'): $rows = (array) ($d['rows'] ?? []); ?>
<?= sl_mxSec('Invoice templates', 'New template', 'invoice_builder.php?view=template') ?>
<section class="mx-card mx-list">
<?php if (!$rows): ?><?= sl_mxEmpty('file', 'No template yet', 'Templates are designed on a computer; invoices can then be built here.') ?>
<?php else: foreach ($rows as $t): ?>
<?= sl_mxRow('file', $t['name'], ($t['pub'] ? 'v' . (int) $t['pub'] . ' published' : 'no published version') . ((int) $t['ver'] > (int) $t['pub'] ? ' · v' . (int) $t['ver'] . ' draft' : '') . ' · ' . (int) $t['used'] . ' invoice' . ((int) $t['used'] === 1 ? '' : 's') . (!$t['active'] ? ' · inactive' : ''), $t['pub'] ? sl_pill('Published', 'delivered') : sl_pill('Draft', 'pending'), 'invoice_builder.php?view=template&id=' . (int) $t['id']) ?>
<?php endforeach; endif; ?>
</section>
<p class="mx-note">Editing a template (colours, columns, logo, notes) needs a larger screen. Opening one here shows its details and a preview.</p>
<?php /* ================================================================ template editor: computer only */ else: $t = (array) ($d['t'] ?? []); ?>
<div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span>The template editor is built for a computer. <?= !empty($t['id']) ? 'You can preview this template here.' : 'Open Invoice Builder › Templates on a computer to create one.' ?></span></div>
<?php if (!empty($t['id'])): ?>
<section class="mx-card nc-rec"><div class="nc-rech"><span class="mx-rm"><b><?= h((string) $t['name']) ?></b><small><?= $d['latest'] ? 'v' . (int) $d['latest']['version_no'] . ' ' . h((string) $d['latest']['status']) : 'no version yet' ?> · <?= (int) ($d['used'] ?? 0) ?> invoice<?= (int) ($d['used'] ?? 0) === 1 ? '' : 's' ?> built</small></span><?= !empty($t['active']) ? sl_pill('Active', 'delivered') : sl_pill('Inactive', 'plain') ?></div></section>
<div class="mx-btns"><a class="mx-btn" href="invoice_builder.php?view=preview&id=<?= (int) $t['id'] ?>" target="_blank" rel="noopener"><i class="ic ic-sm i-eye" aria-hidden="true"></i>Preview with sample data</a><a class="mx-btn sec" href="invoice_builder.php?view=templates">All templates</a></div>
<?php endif; ?>
<?php endif; ?>
</main>
