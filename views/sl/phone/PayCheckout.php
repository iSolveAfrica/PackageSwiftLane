<?php
/**
 * M-CPay: pay bills (pay_checkout.php, sl_billsData() owing bills + cid). Online payment is the same flow as the web page:
 * ajax/customer/my_bills_ajax.php action=bill (package checklist) and action=checkout (server-computed amount,
 * Paystack hosted page), driven by dataJs/sl/phone/pay_checkout.js. This page never marks anything as paid.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
$me = sl_phoneMe();
$slPhone['tab'] = 'Bills';
$bills = (array) ($d['bills'] ?? []);
$consol = array_values(array_filter($bills, fn($b) => ($b['kind'] ?? '') === 'consol'));
$orders = array_values(array_filter($bills, fn($b) => ($b['kind'] ?? '') === 'order'));
$cid = (int) ($d['cid'] ?? 0);
if (!$cid && $consol) { $cid = (int) $consol[0]['cid']; }
$online = !empty($d['gateway']) && !empty($d['consolidated']) && $consol;
if ($online) { $slPhone['scripts'][] = 'dataJs/sl/phone/pay_checkout.js'; }
?>
<?php require_once __DIR__ . '/_ca_more.php'; ?>
<?= sl_caCss() ?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-cust.css')) ?>">
<?= sl_phoneTop('Pay', '', ['back' => sl_route('MyBills')], sl_caMore([['icon' => 'receipt', 'label' => 'My bills', 'href' => sl_route('MyBills')]])) ?>
<main class="mx-body">
<?php $sum = ['usd' => 0.0, 'ghs' => 0.0]; foreach ($bills as $b) $sum[$b['ghs'] ? 'ghs' : 'usd'] += (float) $b['balance'];
$lines = array_filter([$sum['usd'] > 0 ? sl_moneyDue($sum['usd']) : '', $sum['ghs'] > 0 ? sl_moneyFmt($sum['ghs'], 'GHS', 2) : '']);
if ($lines): ?><section class="mb-t one"><div><span class="mx-li"><i class="ic i-receipt" aria-hidden="true"></i></span><small><?= $online ? 'Total to pay' : 'Total to bring' ?></small><?php foreach (array_values($lines) as $i => $v): ?><?= $i ? '<em>+ ' . h($v) . '</em>' : '<b>' . h($v) . '</b>' ?><?php endforeach; ?><span><?= count($bills) ?> bill<?= count($bills) === 1 ? '' : 's' ?></span></div></section><?php endif; ?>
<?php if ($online): ?>
<div class="mx-sec"><h2>Choose what to pay</h2></div>
<?php if (count($consol) > 1): ?>
<label class="mx-f"><small>Bill</small><select class="mx-in mx-inp" id="pc-bill"><?php foreach ($consol as $b): ?><option value="<?= (int) $b['cid'] ?>"<?= (int) $b['cid'] === $cid ? ' selected' : '' ?>><?= h($b['no']) ?> · owing <?= h($b['balMoney']) ?></option><?php endforeach; ?></select></label>
<?php else: ?>
<input type="hidden" id="pc-bill" value="<?= $cid ?>">
<?php endif; ?>
<section class="mx-card b2-ck" id="pc-packages" aria-live="polite"><label class="dis"><span class="mx-rm"><b>Loading the packages on this bill…</b></span></label></section>
<?php endif; ?>
<?php if ($bills): ?><div class="mx-sec"><h2>How to pay</h2></div>
<section class="mx-card mx-list">
<?php if ($online): ?><?= sl_mxRow('phone', 'Mobile money or card', 'Here, through Paystack') ?><?php endif; ?>
<?= sl_mxRow('warehouse', 'At the office', 'Cash, mobile money or card') ?>
<?= sl_caLink('dollar', 'Bank transfer', 'Ask us for the details', 'support.php') ?>
</section><?php endif; ?>
<?php if ($online): ?>
<div class="mx-sec"><h2>Summary</h2></div>
<section class="mx-card b2-ml"><div id="pc-summary"></div><div class="tot"><span>Total</span><em id="pc-total">—</em></div></section>
<div class="b2-rt"><i class="ic ic-sm i-lock" aria-hidden="true"></i> Paid through Paystack. We never see your card or PIN.</div>
<?php endif; ?>
<?php if (!$online) $orders = $bills; // everything is paid at the counter
if ($orders): ?>
<div class="mx-sec"><h2><?= $online ? 'Pay at the office' : 'What to pay' ?></h2></div>
<section class="mx-card mx-list">
<?php foreach ($orders as $b): ?>
<div class="mx-row"><span class="mx-li"><i class="ic i-warehouse" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($b['no']) ?></b><small><?= !empty($b['due']) ? 'Due ' . h(implode(' ', array_reverse(explode(' ', (string) $b['due'])))) : 'Billed ' . h(sl_date($b['date'], 'j M')) ?></small></span><span class="mx-rr"><b><?= h($b['ghs'] ? sl_moneyFmt($b['balance'], 'GHS', 2) : sl_moneyDue($b['balance'])) ?></b></span></div>
<?php endforeach; ?>
</section>
<?php endif; ?>
<?php if (!$online): ?>
<?php if (!$orders): ?><section class="mx-card"><?= sl_mxEmpty('check', 'Nothing to pay', 'You have no open bills.') ?></section><?php endif; ?>
<a class="b2-gh" href="<?= h(sl_route('MyBills')) ?>">Back to my bills</a>
<?php endif; ?>
</main>
<?php if ($online): ?>
<div class="mx-foot"><div class="b2-ft"><span><small id="pc-count">Secured by Paystack</small><b id="pc-foot-total">—</b></span><button class="b2-cta pay" type="button" id="pc-pay" disabled><i class="ic ic-sm i-lock" aria-hidden="true"></i><span>Pay</span></button></div></div>
<div id="pc-config" data-cid="<?= $cid ?>" hidden></div>
<?php endif; ?>
