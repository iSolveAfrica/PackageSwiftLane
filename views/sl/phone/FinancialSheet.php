<?php
/**
 * M-Sheet: price the items of a consolidation, bill each customer, take payments and discounts, clear packages
 * (financial_sheet_consolidation.php). The web page shows three columns; the phone shows them one after the other, each with its
 * own address so Back works: consolidations, then ?id= its customers, then ?id=&sid= one customer.
 * Same reads and writes as the web script (ajax/reports/financial_sheet_ajax.php); the server keeps every money rule and
 * checks the permission of each action. Script: dataJs/sl/phone/r3_fs.js.
 */
require_once __DIR__ . '/_r3.php';
$slPhone['nav'] = 'staff';
$slPhone['scripts'][] = 'dataJs/sl/phone/r3_fs.js';
$cid = (int) $d['cid'];
$sid = $cid ? (int) $d['sid'] : 0;
$self = 'financial_sheet_consolidation.php';
$print = 'views/print/print_financial_sheet';
$money = $user->cdp_hasPermission('view_financial_overview');
sl_phoneSheet('fs', 'Financial sheet', '<div class="v2-shb" id="fs-b" aria-live="polite"></div>');
?>
<?= sl_gTop($sid ? 'Customer' : ($cid ? 'Consolidation' : 'Financial sheet'), $cid ? 'Financial sheet' : 'Prices, bills and payments', $sid ? $self . '?id=' . $cid : ($cid ? $self : sl_route('BillingHub')), [
    $cid ? ['icon' => 'print', 'label' => 'Print the financial sheet', 'href' => $print . '.php?consolidate_id=' . $cid, 'attrs' => 'target="_blank" rel="noopener"'] : null,
    $cid ? ['icon' => 'download', 'label' => 'Download for Excel', 'href' => $print . '_excel.php?consolidate_id=' . $cid, 'attrs' => 'download'] : null,
    $d['canRate'] ? ['icon' => 'sliders', 'label' => 'Weight rate', 'sub' => 'Now ' . $d['symbol'] . $d['weightRate'] . ' per ' . $d['unit'], 'attrs' => 'data-fs="rate"'] : null,
    $money ? ['icon' => 'chart', 'label' => 'Financial overview', 'href' => sl_route('FinancialOverview')] : null,
    ['icon' => 'card', 'label' => 'Billing and finance', 'href' => sl_route('BillingHub')],
]) ?>
<main class="mx-body" id="fs-app">
<div class="mx-seg r3-half" id="fs-cur" role="group" aria-label="Show amounts in"><button type="button" class="on" data-cur="ghs" aria-pressed="true">Cedis (₵)</button><button type="button" data-cur="usd" aria-pressed="false">Dollars ($)</button></div>
<?php if (!$cid): ?>
<div class="mx-seg" id="fs-by" role="group" aria-label="Search by"><button type="button" class="on" data-by="consol" aria-pressed="true">Consolidation</button><button type="button" data-by="package" aria-pressed="false">Package</button><button type="button" data-by="customer" aria-pressed="false">Customer</button></div>
<div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" id="fs-q" aria-label="Search" placeholder="Consolidation number" autocomplete="off"></label></div>
<?php endif; ?>
<div id="fs-main" class="r3-col" aria-live="polite" aria-busy="true"><section class="mx-card"><p class="mx-note r3-none">Loading…</p></section></div>
<p class="mx-note">Rate: $1 = ₵<span id="fs-rate"><?= h(rtrim(rtrim(number_format((float) $d['rate'], 4, '.', ''), '0'), '.')) ?></span><span id="fs-ratelog"></span>. Prices are kept in dollars; bills, payments and discounts in cedis at the rate of the day.</p>
<noscript><div class="mx-ban bad"><span>This screen needs JavaScript.</span></div></noscript>
</main>
<script>window.FS = <?= json_encode(['cid' => $cid, 'sid' => $sid, 'rate' => (float) $d['rate'], 'weightRate' => $d['weightRate'], 'unit' => $d['unit'], 'symbol' => $d['symbol']], JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
