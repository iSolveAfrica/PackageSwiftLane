<?php
/**
 * M-CPreAlertEdit: edit one pre-alert (prealert_add.php?id=N). Data: sl_preAlertEditData() (views/sl/data/prealert_edit.php).
 * The form posts the web dialog's field names to ajax/sl/prealert_ajax.php op=update (data-sl-form); Close / Reopen post
 * op=close / op=reopen (data-sl-action). A linked pre-alert is read-only: its details live on the parcel.
 */
require_once __DIR__ . '/_cmore.php';
$slPhone['nav'] = 'none';
$r = $d['row'] ?? null;
$back = sl_route('PreAlerts');
$hdSt = fn(string $cls): string => $cls === 'delivered' ? 'ok' : ($cls === 'overdue' ? 'bad' : ($cls === 'pending' ? 'am' : ''));
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-cship.css')) ?>">
<?= sl_phoneTop('Edit pre-alert', '', ['back' => $back], sl_custMore('Pre-alert ' . (string) ($d['tracking'] ?? ''))) ?>
<?php if (!$r): ?>
<main class="mx-body"><?= sl_mxEmpty('inbox', 'Pre-alert not found', 'It may have been removed or belongs to another account.', 'My pre-alerts', $back) ?></main>
<?php return; endif; ?>
<form id="pae-form" data-sl-form action="ajax/sl/prealert_ajax.php" method="post" enctype="multipart/form-data"><input type="hidden" name="op" value="update"><input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
<main class="mx-body">
<?php include __DIR__ . '/_discard.php'; ?>
<section class="b2-hd"><div class="b2-hdt"><span class="b2-oi"><i class="ic i-inbox" aria-hidden="true"></i></span><span class="mx-rm"><small>Carrier tracking</small><b class="mono"><?= h($d['tracking']) ?></b></span><span class="b2-st <?= h($hdSt($d['cls'])) ?>"><?= h($d['state'] === 0 ? ($d['late'] ? 'Overdue' : 'Open') : ($d['state'] === 1 ? 'Arrived' : 'Closed')) ?></span></div>
<div class="b2-rt"><i class="ic ic-sm i-tag" aria-hidden="true"></i><?= h(trim(($d['provider'] !== '' ? $d['provider'] . ' · ' : '') . ($d['courierName'] !== '' ? $d['courierName'] . ' · ' : '') . ($d['date'] !== '' ? 'Expected ' . sl_date($d['date'], 'D j M') : 'No expected date') . ($d['hub'] !== '' ? ' at ' . $d['hub'] : ''))) ?></div>
<div class="b2-rt"><i class="ic ic-sm i-refresh" aria-hidden="true"></i> <?= $d['state'] === 1 ? 'Matched to a registered parcel' . ($d['linked']['at'] !== '' ? ' on ' . h($d['linked']['at']) : '') : ($d['state'] === 2 ? 'Closed' . ($d['closedAt'] !== '' ? ' ' . h($d['closedAt']) : '') . ' · no parcel arrived' : 'Not in the system yet · we match it the moment ' . h($d['courierName'] ?: 'the carrier') . ' delivers') ?></div></section>
<?php if ($d['linked']): ?>
<div class="mx-ban warn"><i class="ic ic-sm i-lock" aria-hidden="true"></i><span>Linked to <?= h($d['linked']['ref'] ?: 'a parcel') ?>, editing locked. This pre-alert matched a package we registered<?= $d['linked']['at'] !== '' ? ' on ' . h($d['linked']['at']) : '' ?>, so its details now live on the shipment.</span></div>
<?php if ($d['linked']['href'] !== ''): ?><section class="mx-card mx-list"><a class="mx-row" href="<?= h($d['linked']['href']) ?>"><span class="mx-li"><i class="ic i-link" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($d['linked']['ref']) ?><?= $d['description'] !== '' ? ' · ' . h($d['description']) : '' ?></b><small>Matched<?= $d['linked']['at'] !== '' ? ' ' . h($d['linked']['at']) : '' ?> · open the parcel for weight and charges</small></span><span class="mx-rr"><span class="sl-pill delivered">Linked</span></span></a></section><?php endif; ?>
<?php endif; ?>
<?= sl_mxSec('Details') ?>
<section class="mx-card mx-form">
<label class="mx-f"><small>Carrier tracking number</small><input class="mx-in mx-inp mono" name="tracking" required autocomplete="off" autocapitalize="characters" spellcheck="false" value="<?= h($d['tracking']) ?>"<?= $d['canEdit'] ? '' : ' readonly' ?>></label>
<div class="mx-f"><small>Carrier bringing it</small><?= cdp_carrierPicker('courier', (array) $d['couriers'], $d['courier'], ['size' => 'sm', 'label' => 'Carrier bringing it', 'required' => true, 'disabled' => !$d['canEdit']]) ?></div>
<label class="mx-f"><small>Shop</small><input class="mx-in mx-inp" name="provider" autocomplete="off" placeholder="Amazon, Shein…" value="<?= h($d['provider']) ?>"<?= $d['canEdit'] ? '' : ' readonly' ?>></label>
<label class="mx-f"><small>What is in it?</small><input class="mx-in mx-inp" name="description" required autocomplete="off" value="<?= h($d['description']) ?>"<?= $d['canEdit'] ? '' : ' readonly' ?>></label>
<div class="mx-two"><label class="mx-f"><small>Purchase price</small><input class="mx-in mx-inp" name="price" type="number" step="0.01" min="0" inputmode="decimal" value="<?= h($d['price'] > 0 ? number_format($d['price'], 2, '.', '') : '') ?>"<?= $d['canEdit'] ? '' : ' readonly' ?>></label><label class="mx-f"><small>Expected at warehouse</small><input class="mx-in mx-inp" name="date" type="date" required value="<?= h($d['date']) ?>"<?= $d['canEdit'] ? '' : ' readonly' ?>></label></div>
</section>
<?= sl_mxSec('Invoice') ?>
<section class="mx-card b2-ck" id="invoice">
<?php if ($d['invoice'] !== ''): ?>
<label><span class="mx-li"><i class="ic i-file" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($d['invoiceName']) ?></b><small><?= h(trim('Uploaded ' . $d['sent'] . ($d['invoiceSize'] !== '' ? ' · ' . $d['invoiceSize'] : ''))) ?></small></span><span class="b2-st ok">Attached</span></label>
<?php else: ?>
<label><span class="mx-li"><i class="ic i-file" aria-hidden="true"></i></span><span class="mx-rm"><b>No invoice yet</b><small>PDF or photo · needed for customs</small></span><span class="b2-st am">Missing</span></label>
<?php endif; ?>
</section>
<div class="b2-row2"><?php if ($d['invoice'] !== ''): ?><a class="b2-gh" href="<?= h($d['invoice']) ?>" target="_blank" rel="noopener"><i class="ic ic-sm i-eye" aria-hidden="true"></i>Open invoice</a><?php endif; ?><?php if ($d['canEdit']): ?><label class="b2-gh" style="cursor:pointer"><i class="ic ic-sm i-upload" aria-hidden="true"></i><span data-pae-file><?= $d['invoice'] !== '' ? 'Replace invoice' : 'Add invoice' ?></span><input type="file" name="file_invoice" accept=".pdf,image/*" hidden data-pae-fileinput></label><?php endif; ?></div>
<?= sl_mxSec('Status') ?>
<?php
// Open / Closed: the lit one is the state now; the other one changes it (same action as the button below), where that is allowed.
$seg = function (string $l, bool $on, bool $can, string $op, string $ask) use ($d): string {
    if ($on || !$can) return '<span class="' . ($on ? 'on' : '') . '"' . ($on ? ' aria-current="true"' : ' aria-disabled="true"') . '>' . h($l) . '</span>';
    return '<button type="button" data-sl-action="ajax/sl/prealert_ajax.php" data-p-op="' . $op . '" data-p-id="' . (int) $d['id'] . '"' . ($op === 'close' ? ' data-p-reason="Closed by the customer"' : '') . ($ask !== '' ? ' data-sl-confirm="' . h($ask) . '"' : '') . ' data-sl-reload>' . h($l) . '</button>';
}; ?>
<div class="mx-f"><small>This pre-alert is</small><div class="mx-fseg" role="group" aria-label="Status"><?= $seg($d['state'] === 1 ? 'Arrived' : 'Open', $d['state'] !== 2, !empty($d['canReopen']), 'reopen', '') . $seg('Closed', $d['state'] === 2, !empty($d['canClose']), 'close', 'Close pre-alert ' . $d['tracking'] . '? We stop expecting this parcel.') ?></div></div>
<?php if ($d['canClose']): ?>
<p class="mx-note">Close it if you cancelled the order or it went to another forwarder. You can reopen it any time before it is <?= (int) $d['closeDays'] ?> days overdue.</p>
<button type="button" class="b2-gh b2-bad" data-sl-action="ajax/sl/prealert_ajax.php" data-p-op="close" data-p-id="<?= (int) $d['id'] ?>" data-p-reason="Closed by the customer" data-sl-confirm="Close pre-alert <?= h($d['tracking']) ?>? We stop expecting this parcel." data-sl-reload><i class="ic ic-sm i-x" aria-hidden="true"></i>Close pre-alert</button>
<?php elseif ($d['state'] === 2): ?>
<div class="b2-var"><span class="b2-rsi"><i class="ic i-refresh" aria-hidden="true"></i></span><span class="mx-rm"><b>Closed<?= $d['closedAt'] !== '' ? ' ' . h($d['closedAt']) : '' ?></b><small><?= h($d['closedWhy'] !== '' ? $d['closedWhy'] : 'No package arrived') ?></small></span><?php if ($d['canReopen']): ?><button type="button" class="b2-gh" style="min-height:44px;padding:0 14px;font-size:13px" data-sl-action="ajax/sl/prealert_ajax.php" data-p-op="reopen" data-p-id="<?= (int) $d['id'] ?>" data-sl-reload>Reopen</button><?php endif; ?></div>
<?php endif; ?>
</main>
<?php if ($d['canEdit']): ?>
<div class="mx-foot"><div class="b2-ft"><span><small>Sent <?= h($d['sent']) ?></small><b>PA-<?= (int) $d['id'] ?></b></span><button type="submit" class="b2-cta go"><i class="ic ic-sm i-check" aria-hidden="true"></i>Save changes</button></div></div>
<?php else: ?>
<div class="mx-foot"><div class="b2-ft"><span><small><?= $d['state'] === 1 ? 'Details live on the parcel' : 'Sent ' . h($d['sent']) ?></small><b>PA-<?= (int) $d['id'] ?></b></span><a class="b2-cta" href="<?= h($d['linked']['href'] ?? '' ?: $back) ?>"><?= $d['linked'] && $d['linked']['href'] !== '' ? 'Open parcel' : 'Back to pre-alerts' ?></a></div></div>
<?php endif; ?>
</form>
<script>
(function () {
  var f = document.getElementById('pae-form'); if (!f) return;
  var fi = f.querySelector('[data-pae-fileinput]'), fl = f.querySelector('[data-pae-file]');
  if (fi && fl) fi.addEventListener('change', function () { fl.textContent = fi.files.length ? fi.files[0].name : 'Replace invoice'; });
  f.addEventListener('sl:done', function (e) { if (e.target === f && e.detail && e.detail.success === true) setTimeout(function () { location.href = <?= json_encode($back) ?>; }, 400); });
})();
</script>
