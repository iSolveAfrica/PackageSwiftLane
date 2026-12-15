<?php
/** M-CPayments: the customer's own payments (my_payments.php, sl_cmPaymentsData() in views/sl/data/customer_money.php). */
$slPhone['tab'] = 'Bills';
$cmShare = 'My payments · ' . $d['period'];
?>
<?= sl_phoneTop('Payments', '', ['back' => 'customer_menu.php'], '<a class="mx-ib" href="#more" aria-label="More actions"><i class="ic i-more" aria-hidden="true"></i></a>') ?>
<main class="mx-body">
<section class="b2-ov">
<div class="b2-ot"><div class="b2-oh"><span class="b2-oi"><i class="ic i-dollar" aria-hidden="true"></i></span><span class="b2-dd"><?= h($d['rangeLabel']) ?></span></div><b><?= h($d['paid']) ?></b><small>Paid in <?= h(strtolower($d['rangeLabel'])) ?></small><div class="b2-of"><em><i class=""><?= h($d['paidTrend']) ?></i> vs prior <?= h(strtolower($d['rangeLabel'])) ?></em><a href="#list" aria-label="Open paid in <?= h(strtolower($d['rangeLabel'])) ?>"><i class="ic ic-sm i-right" aria-hidden="true"></i></a></div></div>
<div class="b2-ot"><div class="b2-oh"><span class="b2-oi"><i class="ic i-receipt" aria-hidden="true"></i></span><span class="b2-dd"><?= h($d['rangeLabel']) ?></span></div><b><?= (int) $d['paidN'] ?></b><small>Payments made</small><div class="b2-of"><em><i class=""><?= h($d['countTrend']) ?></i> vs prior <?= h(strtolower($d['rangeLabel'])) ?></em><a href="#list" aria-label="Open payments made"><i class="ic ic-sm i-right" aria-hidden="true"></i></a></div></div>
</section>
<form method="get" action="my_payments.php" id="pay-f">
<nav class="mx-seg" aria-label="Period"><?php foreach ($d['ranges'] as [$k, $l]): ?><a class="<?= $d['range'] === $k ? 'on' : '' ?>" href="<?= h(sl_url(['range' => $k])) ?>"<?= $d['range'] === $k ? ' aria-current="true"' : '' ?>><?= h($l) ?></a><?php endforeach; ?></nav>
<input type="hidden" name="range" value="<?= h($d['range']) ?>">
<div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" aria-label="Reference, invoice or tracking" placeholder="Reference, invoice or tracking" enterkeyhint="search"></label></div>
<div class="mx-two"><label class="mx-f"><small>Gateway</small><select class="mx-in mx-inp" name="gateway" onchange="this.form.submit()"><option value="">All gateways</option><?php foreach ($d['gateways'] as $g): ?><option value="<?= h($g) ?>"<?= $d['gateway'] === $g ? ' selected' : '' ?>><?= h(ucfirst($g)) ?></option><?php endforeach; ?></select></label><label class="mx-f"><small>Type</small><select class="mx-in mx-inp" name="type" onchange="this.form.submit()"><option value="">All types</option><?php foreach ($d['types'] as $k => $l): ?><option value="<?= h($k) ?>"<?= $d['type'] === $k ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select></label></div>
</form>
<div class="mx-sec" id="list"><h2><?= h($d['period']) ?></h2><a href="<?= h(sl_url(['export' => 'csv'])) ?>">Export CSV</a></div>
<?php if ($d['rows']): ?>
<section class="mx-card mx-list">
<?php foreach ($d['rows'] as $r): $tag = $r['href'] !== '' ? 'a' : 'div'; ?>
<<?= $tag ?> class="mx-row"<?= $r['href'] !== '' ? ' href="' . h($r['href']) . '"' : '' ?>><span class="mx-li"><i class="ic i-receipt" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r['ref']) ?><?= $r['inv'] !== '' ? ' · ' . h($r['inv']) : '' ?></b><small><?= h($r['method']) ?></small></span><span class="mx-rr"><span class="sl-pill <?= h($r['cls'] === 'paid' ? 'paid' : ($r['cls'] === 'refunded' ? 'pending' : $r['cls'])) ?>"><?= h($r['st']) ?></span><b><?= h($r['amt']) ?></b><small><?= h($r['at']) ?></small></span></<?= $tag ?>>
<?php endforeach; ?>
</section>
<section class="mx-card b2-ml"><div class=""><span>Paid<small><?= (int) $d['paidN'] ?> payment<?= $d['paidN'] === 1 ? '' : 's' ?></small></span><em><?= h($d['paid']) ?></em></div>
<?php if ($d['refundedN']): ?><div class="mu"><span>Refunded<small><?= (int) $d['refundedN'] ?> payment<?= $d['refundedN'] === 1 ? '' : 's' ?> · not counted</small></span><em><?= h($d['refunded']) ?></em></div><?php endif; ?>
<div class="tot"><span>Total paid in range</span><em><?= h($d['paid']) ?></em></div></section>
<a class="b2-gh" href="<?= h(sl_url(['export' => 'csv'])) ?>"><i class="ic ic-sm i-download" aria-hidden="true"></i>Export CSV</a>
<?php else: ?>
<section class="mx-card"><?= sl_mxEmpty('receipt', 'No payments in this period', $d['q'] !== '' ? 'Nothing matches “' . $d['q'] . '”.' : 'Payments you make online or at the office show up here.', 'See my bills', sl_route('MyBills')) ?></section>
<?php endif; ?>
<p class="mx-note">Only your own payments are shown here.</p>
<?php include __DIR__ . '/_cmore.php'; ?>
</main>
