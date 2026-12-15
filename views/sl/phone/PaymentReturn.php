<?php
/**
 * M-CPayResult: outcome of a mobile-money checkout (payment_return.php). $d: state (success|pending|failed),
 * message, reference, and intent (the cdb_fs_payment_intents row when it is this customer's) for the amount and bill.
 */
$slPhone['tab'] = 'Bills';
$state = (string) ($d['state'] ?? 'failed');
$ref = (string) ($d['reference'] ?? '');
$in = $d['intent'] ?? null;
$amount = $in ? 'GH₵' . number_format((float) $in->amount_ghs, 2) : '';
$bill = (string) ($d['billNo'] ?? '');
$when = $in && !empty($in->completed_at) ? sl_date($in->completed_at, 'j M H:i') : sl_date($in->created_at ?? '', 'j M H:i');
$receipt = $in && (int) $in->consolidate_id > 0 ? sl_route('MyBills', ['receipt' => 'consol:' . (int) $in->consolidate_id]) : sl_route('MyBills', ['filter' => 'settled']);
$retry = $in && (int) $in->consolidate_id > 0 ? sl_route('PayCheckout', ['cid' => (int) $in->consolidate_id]) : sl_route('PayCheckout');
$tabs = ['success' => 'Confirmed', 'pending' => 'Pending', 'failed' => 'Not confirmed'];
$cmShare = 'Payment ' . $tabs[$state] . ($ref !== '' ? ' · ref ' . $ref : '');
?>
<?= sl_phoneTop('Payment', '', ['back' => sl_route('MyBills')], '<a class="mx-ib" href="#more" aria-label="More actions"><i class="ic i-more" aria-hidden="true"></i></a>') ?>
<main class="mx-body">
<div class="mx-seg" role="tablist" aria-label="Payment state"><?php foreach ($tabs as $k => $l): ?><span role="tab" aria-selected="<?= $k === $state ? 'true' : 'false' ?>" class="<?= $k === $state ? 'on' : '' ?>"><?= h($l) ?></span><?php endforeach; ?></div>
<?php if ($state === 'success'): ?>
<section class="b2-res"><span class="b2-rsi"><i class="ic i-check" aria-hidden="true"></i></span><h2>Payment confirmed</h2>
<p>We received <?= $amount !== '' ? h($amount) : 'your payment' ?><?= $bill !== '' ? ' for ' . h($bill) : '' ?>.</p>
<?php if ($ref !== ''): ?><span class="mono">Ref <?= h($ref) ?><?= $when !== '' ? ' · ' . h($when) : '' ?></span><?php endif; ?>
<p>Paid parcels are released for pickup once confirmed. Your pickup code comes on WhatsApp when it is ready.</p></section>
<div class="b2-col"><a class="b2-cta" href="<?= h($receipt) ?>"><i class="ic ic-sm i-receipt" aria-hidden="true"></i>View receipt</a><a class="b2-gh" href="<?= h(sl_route('MyBills')) ?>">Back to my bills</a><a class="b2-gh" href="<?= h(sl_route('Main')) ?>"><i class="ic ic-sm i-grid" aria-hidden="true"></i>Dashboard</a></div>
<?php elseif ($state === 'pending'): ?>
<section class="b2-res"><span class="b2-rsi am"><i class="ic i-hourglass" aria-hidden="true"></i></span><h2>Payment pending</h2>
<p>Your bank or MoMo has not told us yet<?= $amount !== '' ? ' about the ' . h($amount) : '' ?><?= $bill !== '' ? ' for ' . h($bill) : '' ?>. We check again in <b data-mx-countdown="<?= h(date('c', time() + 30)) ?>" data-done="a moment">30 s</b>. No need to pay twice.</p>
<?php if ($ref !== ''): ?><span class="mono">Ref <?= h($ref) ?></span><?php endif; ?>
<?php if ($d['message'] !== ''): ?><p><?= h($d['message']) ?></p><?php endif; ?></section>
<div class="b2-col"><a class="b2-cta" href="<?= h(sl_url()) ?>"><i class="ic ic-sm i-refresh" aria-hidden="true"></i>Check again</a><a class="b2-gh" href="<?= h(sl_route('MyBills')) ?>">Back to my bills</a><a class="b2-gh" href="<?= h(sl_route('Main')) ?>"><i class="ic ic-sm i-grid" aria-hidden="true"></i>Dashboard</a></div>
<script>setTimeout(function(){location.replace(<?= json_encode(sl_url()) ?>);},30000);</script>
<?php else: ?>
<section class="b2-res"><span class="b2-rsi bad"><i class="ic i-x" aria-hidden="true"></i></span><h2>Payment not confirmed</h2>
<p>Nothing was taken. Try again or pay at the office<?= $ref !== '' ? ' with ref ' . h($ref) : '' ?>.</p>
<?php if ($d['message'] !== ''): ?><p><?= h($d['message']) ?></p><?php endif; ?></section>
<div class="b2-col"><?php if (!empty($d['canPay'])): ?><a class="b2-cta" href="<?= h($retry) ?>"><i class="ic ic-sm i-card" aria-hidden="true"></i>Try again</a><?php endif; ?><a class="b2-gh" href="<?= h(sl_route('MyBills')) ?>">Back to my bills</a><a class="b2-gh" href="support.php"><i class="ic ic-sm i-help" aria-hidden="true"></i>Ask for help</a></div>
<?php endif; ?>
<p class="b2-cap">Other results</p>
<?php if ($state !== 'pending'): ?><div class="b2-var"><span class="b2-rsi am"><i class="ic i-hourglass" aria-hidden="true"></i></span><span class="mx-rm"><b>Payment pending</b><small>When your bank or MoMo has not told us yet we keep checking. No need to pay twice.</small></span></div><?php endif; ?>
<?php if ($state !== 'failed'): ?><div class="b2-var"><span class="b2-rsi bad"><i class="ic i-x" aria-hidden="true"></i></span><span class="mx-rm"><b>Payment not confirmed</b><small>Nothing is taken. You can try again or pay at the office with the reference.</small></span></div><?php endif; ?>
<?php if ($state !== 'success'): ?><div class="b2-var"><span class="b2-rsi"><i class="ic i-check" aria-hidden="true"></i></span><span class="mx-rm"><b>Payment confirmed</b><small>Paid parcels are released for pickup; the code comes on WhatsApp.</small></span></div><?php endif; ?>
<?php include __DIR__ . '/_cmore.php'; ?>
</main>
