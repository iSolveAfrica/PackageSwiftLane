<?php
/** M-PayVerify: proofs of payment waiting for a second person. $d = sl_payVerifyData(); saves to ajax/sl/pay_verify_ajax.php. */
require_once __DIR__ . '/_na_more.php';
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/n.js';
$ajax = 'ajax/sl/pay_verify_ajax.php';
$csrf = '<input type="hidden" name="_csrf_token" value="' . h(cdp_csrf_token()) . '">';
$ghs = fn($v) => 'GH₵' . number_format((float) $v, 2);
$kv = fn($ic, $l, $v) => $v === '' ? '' : '<div><span><i class="ic ic-sm i-' . $ic . '" aria-hidden="true"></i>' . h($l) . '</span><b>' . $v . '</b></div>';
$back = $user->cdp_hasPermission('view_transactions') ? sl_route('Transactions') : 'menu.php';
$more = [$user->cdp_hasPermission('view_transactions') ? ['icon' => 'activity', 'label' => 'Transactions', 'href' => sl_route('Transactions')] : null,
    $user->cdp_hasPermission(['view_global_payments', 'view_payment_shipment_list', 'view_payment_list']) ? ['icon' => 'card', 'label' => 'All payments', 'href' => sl_route('Payments')] : null];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-n.css')) ?>">
<?= sl_phoneTop('Payments to check', '', ['back' => $back], na_more(array_values(array_filter($more)), false)) ?>
<main class="mx-body">
<section class="mx-k c2" aria-label="Today">
<?= na_kpi('clock', 'To check', sl_num(count($d['rows'])), [], $d['rows'] ? sl_moneyExact($d['sum']) : 'nothing waiting', '', false, $d['rows'] ? 'warn' : '') ?>
<?= na_kpi('check', 'Checked today', sl_num($d['done']['n']), [], $d['done']['n'] ? sl_moneyExact($d['done']['sum']) : 'none yet', '', false, $d['done']['n'] ? 'up' : '') ?>
</section>
<?php if ($d['rows']): ?>
<section class="mx-card mx-list n-wrap">
<?php foreach ($d['rows'] as $r):
    $sid = 'pv-' . $r['kind'] . '-' . $r['id'];
    $pill = $r['mine'] ? sl_pill('Not you', 'plain') : ($r['bank'] ? sl_pill('Matches', 'delivered') : ($r['nobank'] ? sl_pill('No match', 'overdue') : sl_pill('To check', 'transit')));
    $sub = $r['mine'] ? 'Recorded by you' : implode(' · ', array_filter([$r['method'], $r['by'] !== '' ? 'recorded by ' . $r['by'] : '', $r['at'] ? sl_date($r['at'], 'j M, H:i') : '']));
    $in = '<span class="mx-li"><i class="ic i-card" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h(sl_moneyExact($r['amount']) . ' · ' . $r['name']) . '</b><small>' . h($r['track'] . ' · ' . $sub) . '</small></span><span class="mx-rr">' . $pill . '</span>';
    echo '<button type="button" class="mx-row" data-sheet="' . $sid . '" aria-haspopup="dialog">' . $in . '</button>';
    $p = 'data-p-kind="' . h($r['kind']) . '" data-p-id="' . $r['id'] . '"';
    sl_phoneSheet($sid, 'Check ' . sl_moneyExact($r['amount']), '<div class="v2-shb"><section class="mx-card mx-kv">'
        . $kv('hash', $r['label'], $r['href'] !== '' ? '<a class="mx-lnk" href="' . h($r['href']) . '">' . h($r['track']) . '</a>' : h($r['track'])) . $kv('user', 'Customer', h($r['name'])) . $kv('card', 'Paid with', h($r['method']))
        . $kv('user', 'Recorded by', h($r['mine'] ? 'you' : $r['by'])) . $kv('clock', 'Sent', h($r['at'] ? sl_date($r['at'], 'j M Y, H:i') : ''))
        . ($d['bank'] ? $kv('check', 'Bank statement', $r['bank'] ? h(sl_date($r['bank']->value_date, 'j M') . ' · ' . $r['bank']->reference . ' · ' . $ghs($r['bank']->amount / 100)) : ($d['bankTo'] !== '' ? h('No line with this number up to ' . sl_date($d['bankTo'], 'j M')) : 'Not loaded yet')) : '')
        . $kv('edit', 'Note', h($r['note'])) . '</section>'
        . ($r['proof'] !== '' ? '<a class="mx-btn sec" href="' . h($r['proof']) . '" target="_blank" rel="noopener"><i class="ic ic-sm i-image" aria-hidden="true"></i>Open the proof</a>' : '')
        . ($r['mine'] ? '<p class="mx-note">You recorded this payment, so somebody else has to check it.</p>'
            : '<div class="mx-btns"><button type="button" class="mx-btn" data-n-post="' . $ajax . '" data-p-op="confirm" ' . $p . '>Confirm payment</button><button type="button" class="mx-btn sec" data-sheet="' . $sid . '-w" aria-haspopup="dialog">Something is wrong</button></div>') . '</div>');
    if (!$r['mine']) sl_phoneSheet($sid . '-w', 'What is wrong?', '<form class="v2-shb" data-n-form action="' . $ajax . '" method="post">' . $csrf . '<input type="hidden" name="op" value="wrong"><input type="hidden" name="kind" value="' . h($r['kind']) . '"><input type="hidden" name="id" value="' . $r['id'] . '">'
        . '<label class="mx-f"><small>The customer sees this</small><textarea class="mx-in" name="reason" rows="3" maxlength="200" required></textarea></label>'
        . '<p class="mx-note">The bill opens again and the proof is taken off. The customer can send a new one.</p><div class="mx-btns"><button type="submit" class="mx-btn bad">Send it back</button><button type="button" class="mx-btn sec" data-sheet-close>Cancel</button></div></form>');
endforeach; ?>
</section>
<?php else: ?><?= sl_phoneState('check', 'Every payment is checked', 'When a customer or a colleague attaches a proof of payment, it waits here.', [], 'ok') ?><?php endif; ?>
<?php if ($d['wait']): ?>
<div class="mx-sec"><h2>Waiting for the payment company</h2><small><?= sl_num(count($d['wait'])) ?></small></div>
<section class="mx-card mx-list n-wrap">
<?php foreach ($d['wait'] as $w): $sid = 'pv-i-' . (int) $w->id; ?>
<button type="button" class="mx-row" data-sheet="<?= $sid ?>" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-clock" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($ghs($w->amount_ghs) . ' · ' . ($w->name ?: 'Customer')) ?></b><small><?= h('Paid online · started ' . sl_date($w->created_at, 'j M, H:i')) ?></small></span><span class="mx-rr"><?= sl_pill('No answer', 'transit') ?></span></button>
<?php sl_phoneSheet($sid, 'No answer yet', '<div class="v2-shb"><section class="mx-card mx-kv">' . $kv('hash', 'Reference', '<span class="mono">' . h($w->reference) . '</span>') . $kv('card', 'Amount', h($ghs($w->amount_ghs))) . $kv('clock', 'Started', h(sl_date($w->created_at, 'j M Y, H:i'))) . '</section><p class="mx-note">The payment company has not said if this went through. The bill stays open until it does.</p><div class="mx-btns"><button type="button" class="mx-btn" data-n-post="ajax/reports/financial_sheet_ajax.php" data-p-action="check_intent" data-p-reference="' . h($w->reference) . '"><i class="ic ic-sm i-refresh" aria-hidden="true"></i>Check again</button></div></div>'); endforeach; ?>
</section>
<?php endif; ?>
<div class="mx-ban info"><i class="ic ic-sm i-shield" aria-hidden="true"></i><span>The person who records a payment can’t be the one who checks it.</span></div>
</main>
