<?php
/**
 * M-CPayCheck and M-CPayResult: where the customer lands after a mobile-money checkout (payment_return.php).
 * $d: state (success|pending|failed) as the payment provider answered our server, message, reference, intent (the
 * cdb_fs_payment_intents row, only when it is this customer's), billNo. "Confirmed" shows only for state success.
 */
require_once __DIR__ . '/_cmore.php';
$slPhone['tab'] = 'Bills';
$finOn = cdp_financeEnabled();
if (!$finOn) $slPhone['cls'] = trim($slPhone['cls'] . ' fin-off');
$state = in_array($d['state'] ?? '', ['success', 'pending', 'failed'], true) ? $d['state'] : 'failed';
$ref = (string) ($d['reference'] ?? '');
$in = $d['intent'] ?? null;
$amount = $in ? 'GH₵' . number_format((float) $in->amount_ghs, 2) : '';
$bill = (string) ($d['billNo'] ?? '');
$at = $in && !empty($in->completed_at) ? sl_date($in->completed_at, 'j M, H:i') : '';
$cid = $in ? (int) $in->consolidate_id : 0;
$receipt = $cid > 0 ? sl_route('MyBills', ['receipt' => 'consol:' . $cid]) : sl_route('MyBills', ['filter' => 'settled']);
$retry = $cid > 0 ? sl_route('PayCheckout', ['cid' => $cid]) : sl_route('MyBills');
// One parcel on this payment: go straight to it; more than one: the codes screen.
$orders = $in ? array_values(array_unique(array_filter(array_map('intval', (array) (json_decode((string) $in->orders, true) ?: []))))) : [];
$parcel = count($orders) === 1 ? 'get_parcel.php?id=' . $orders[0] . '&t=air' : sl_route('PickupCodes');
$provider = ['paystack' => 'Paystack', 'hubtel' => 'Hubtel', 'paypal' => 'PayPal'][strtolower((string) ($in->mode ?? ''))] ?? 'the payment service';
$title = ['success' => 'Payment confirmed', 'pending' => 'Checking payment', 'failed' => 'Payment'][$state];
$words = ['success' => 'confirmed', 'pending' => 'being checked', 'failed' => 'not confirmed'][$state];
$msg = trim((string) ($d['message'] ?? ''));
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-j.css')) ?>">
<?= sl_phoneTop($title, '', ['back' => $finOn ? sl_route('MyBills') : sl_route('Main')], sl_custMore($in ? 'Payment ' . $words . ' · ' . $ref : 'Payment')) ?>
<main class="mx-body">
<section class="v2-wall"><span><i class="ic i-lock" aria-hidden="true"></i></span><b>Money tools are switched off</b><p>Your parcels, tracking and pickup codes work as normal. Ask the hub about anything you owe.</p><a class="mx-btn v2-keep" href="<?= h(sl_route('MyParcels')) ?>">Back to my parcels</a></section>
<?php if (!$in): ?>
<?= sl_phoneState('search', $ref === '' ? 'No payment to check' : 'We cannot find this payment', $ref === '' ? 'Open a bill and pay it. The result shows here.' : 'This reference is not on your account. If money left your wallet, send us the reference from your payment message.', [['Open my bills', sl_route('MyBills')], ['Ask for help', 'support.php', true]], 'bad') ?>
<?php elseif ($state === 'success'): ?>
<?= sl_phoneState('check', 'Payment confirmed', $amount . ' was received' . ($at !== '' ? ' on ' . $at : '') . '. Your receipt is ready.', [['See receipt', $receipt], ['Get my parcel', $parcel, true]], 'ok') ?>
<?php elseif ($state === 'pending'): ?>
<section class="v2-st" role="status"><span class="v2-ico wait"><i class="ic i-hourglass" aria-hidden="true"></i></span><h2>Checking your payment</h2><p>We asked <?= h($provider) ?> about <?= h($amount) ?>. The bill is marked paid only when they confirm it.</p><small class="v2-dim">Checking again in <b data-mx-countdown="<?= h(date('c', time() + 30)) ?>" data-done="a moment">30 s</b></small></section>
<div class="mx-btns"><a class="mx-btn" href="<?= h(sl_url()) ?>"><i class="ic ic-sm i-refresh" aria-hidden="true"></i>Check again</a><a class="mx-btn sec" href="<?= h(sl_route('MyBills')) ?>">Back to my bills</a></div>
<?php else: ?>
<?= sl_phoneState('x', 'Payment did not go through', 'The bill is still open.' . ($msg !== '' ? ' ' . $msg : ''), array_values(array_filter([!empty($d['canPay']) ? ['Try again', $retry] : null, ['Back to my bills', sl_route('MyBills'), true], ['Ask for help', 'support.php', true]])), 'bad') ?>
<?php endif; ?>
<?php if ($in): ?>
<section class="mx-card mx-kv">
<div><span><i class="ic ic-sm i-hash" aria-hidden="true"></i>Reference</span><b class="mono"><?= h($ref) ?></b></div>
<?php if ($bill !== ''): ?><div><span><i class="ic ic-sm i-receipt" aria-hidden="true"></i>Bill</span><b><?= h($bill) ?></b></div><?php endif; ?>
<div><span><i class="ic ic-sm i-card" aria-hidden="true"></i>Amount</span><b><?= h($amount) ?></b></div>
<div><span><i class="ic ic-sm i-clock" aria-hidden="true"></i>Started</span><b><?= h(sl_date($in->created_at, 'j M, H:i')) ?></b></div>
</section>
<?php if ($state === 'pending'): ?><div class="mx-ban info"><i class="ic ic-sm i-shield" aria-hidden="true"></i><span>You can close the app, we keep checking. Please do not pay this bill again until you see the answer.</span></div><script>setTimeout(function(){location.replace(<?= json_encode(sl_url(), JSON_HEX_TAG | JSON_HEX_AMP) ?>);},30000);</script><?php endif; ?>
<?php if ($state === 'failed'): ?><div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span>You can also pay at the hub. If money left your wallet, send us the reference above.</span></div><?php endif; ?>
<?php endif; ?>
</main>
