<?php /** MyPayments - the customer's own payment history (my_payments.php, sl_cmPaymentsData()). */ ?>
<div class="sl-head"><div><h1 class="sl-title">Payments</h1><p class="sl-lede"><?= h($d['period']) ?> · only your own payments are shown here.</p></div><div class="row g8"><a class="sl-btn ghost" href="<?= h(sl_url(['export' => 'csv'])) ?>"><i class="ic ic-sm i-download" aria-hidden="true"></i>Export CSV</a><a class="sl-btn" href="<?= h(sl_route('MyBills')) ?>"><i class="ic ic-sm i-receipt" aria-hidden="true"></i>My bills</a></div></div>
<div class="grid cols2" style="gap:16px">
  <section class="sl-card col g4"><span class="mut sm">Paid in <?= h(strtolower($d['rangeLabel'])) ?></span><b style="font-size:24px"><?= h($d['paid']) ?></b><span class="mut sm"><?= h($d['paidTrend']) ?> vs prior period</span></section>
  <section class="sl-card col g4"><span class="mut sm">Payments made</span><b style="font-size:24px"><?= (int) $d['paidN'] ?></b><span class="mut sm"><?= h($d['countTrend']) ?> vs prior period</span></section>
</div>
<form method="get" class="row g8 wrap" style="margin:16px 0">
  <div class="row g6"><?php foreach ($d['ranges'] as [$k, $l]): ?><a class="sl-btn sm <?= $d['range'] === $k ? '' : 'ghost' ?>" href="<?= h(sl_url(['range' => $k])) ?>"><?= h($l) ?></a><?php endforeach; ?></div>
  <input type="hidden" name="range" value="<?= h($d['range']) ?>">
  <input class="sl-in" type="search" name="q" value="<?= h($d['q']) ?>" placeholder="Reference, invoice or tracking">
  <select class="sl-in" name="gateway"><option value="">All gateways</option><?php foreach ($d['gateways'] as $g): ?><option value="<?= h($g) ?>"<?= $d['gateway'] === $g ? ' selected' : '' ?>><?= h(ucfirst($g)) ?></option><?php endforeach; ?></select>
  <select class="sl-in" name="type"><option value="">All types</option><?php foreach ($d['types'] as $k => $l): ?><option value="<?= h($k) ?>"<?= $d['type'] === $k ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select>
  <button class="sl-btn ghost sm" type="submit">Filter</button>
</form>
<section class="sl-card">
<?php if ($d['rows']): ?>
<table class="sl-table"><thead><tr><th>Reference</th><th>Bill</th><th>Method</th><th>Amount</th><th>Date</th><th>Status</th></tr></thead><tbody>
<?php foreach ($d['rows'] as $r): ?><tr><td class="mono"><?= $r['href'] !== '' ? '<a href="' . h($r['href']) . '">' . h($r['ref']) . '</a>' : h($r['ref']) ?></td><td><?= h($r['inv'] ?: '—') ?></td><td><?= h($r['method']) ?></td><td><b><?= h($r['amt']) ?></b></td><td><?= h($r['at']) ?></td><td><span class="sl-pill <?= h($r['cls'] === 'paid' ? 'paid' : ($r['cls'] === 'refunded' ? 'pending' : $r['cls'])) ?>"><?= h($r['st']) ?></span></td></tr><?php endforeach; ?>
</tbody></table>
<?php else: ?><div class="mut" style="padding:24px;text-align:center">No payments in this period.</div><?php endif; ?>
</section>
