<?php
/** T-PayVerify: proofs of payment waiting for a second person (payments_verify.php). $d = sl_payVerifyData(). */
require_once __DIR__ . '/_money.php';
require_once __DIR__ . '/_pay_check.php';
$slPhone['scripts'][] = 'dataJs/sl/phone/n.js';
$items = sl_tmCheckItems($d);
$sel = isset($items[$_GET['sel'] ?? '']) ? (string) $_GET['sel'] : (string) array_key_first($items);
$tr = $user->cdp_hasPermission('view_transactions') ? sl_route('Transactions') : '';
$sub = array_filter([$d['rows'] ? sl_moneyExact($d['sum']) . ' to check' : '', $d['done']['n'] ? sl_num($d['done']['n']) . ' checked today' : '']);
echo sl_tmCss() . sl_tabletTop('Payments to check', implode(' · ', $sub), $tr !== '' ? '<a class="tbtn" href="' . h($tr) . '"><i class="ic i-activity" aria-hidden="true"></i>All payments</a>' : '', $tr);
?>
<main class="tc fit"><div class="sp2">
<section class="pn tl" aria-label="Payments to check" data-tb-part="list"><div class="top"><span class="tm-m"><?= sl_num(count($items)) ?> shown</span></div><div class="rows" data-tb-scroll="rows"><?= sl_tmCheckRows($items, $sel) ?><?php if (!$items): ?><div class="none"><i class="ic i-check" aria-hidden="true"></i><b>Every payment is checked</b></div><?php endif; ?></div></section>
<section class="pn tm-pn" aria-label="Payment" data-tb-part="detail"><?= sl_tmCheckDetail($d, $items[$sel] ?? null) ?></section>
</div></main>
