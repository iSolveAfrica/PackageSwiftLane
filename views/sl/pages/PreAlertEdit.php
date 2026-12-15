<?php /** Edit pre-alert (design: M-CPreAlertEdit), web page. Data: sl_preAlertEditData(). Same endpoint as the list's dialog. */
if (!isset($d)) { $d = []; }
$r = $d['row'] ?? null; $back = sl_route('PreAlerts');
?>
<div class="mxp wide">
  <?= sl_mxHead('Edit pre-alert', $r ? 'PA-' . (int) $d['id'] . ' · ' . $d['tracking'] : '', $back) ?>
  <?php if (!$r): ?><?= sl_mxEmpty('inbox', 'Pre-alert not found', 'It may have been removed or belongs to another account.', 'All pre-alerts', $back) ?></div><?php return; endif; ?>
  <form data-sl-form action="ajax/sl/prealert_ajax.php" method="post" enctype="multipart/form-data" class="mxp-grid"><input type="hidden" name="op" value="update"><input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
    <div class="mxp-col">
      <section class="b2-hd"><div class="b2-hdt"><span class="b2-oi"><i class="ic i-inbox" aria-hidden="true"></i></span><span class="mx-rm"><small>Carrier tracking</small><b class="mono"><?= h($d['tracking']) ?></b></span><span class="b2-st <?= $d['state'] === 1 ? 'ok' : ($d['late'] ? 'bad' : 'am') ?>"><?= h($d['state'] === 0 ? ($d['late'] ? 'Overdue' : 'Open') : ($d['state'] === 1 ? 'Arrived' : 'Closed')) ?></span></div>
        <div class="b2-rt"><i class="ic ic-sm i-tag" aria-hidden="true"></i><?= h(trim(($d['provider'] !== '' ? $d['provider'] . ' · ' : '') . $d['courierName'] . ($d['date'] !== '' ? ' · Expected ' . sl_date($d['date'], 'D j M') : ''), ' ·')) ?></div></section>
      <?php if ($d['linked']): ?><div class="mx-ban warn"><i class="ic ic-sm i-lock" aria-hidden="true"></i><span>Linked to <?= h($d['linked']['ref'] ?: 'a parcel') ?>, editing locked: its details now live on the shipment.</span></div><?php endif; ?>
      <?= sl_mxSec('Details') ?>
      <section class="mx-card mx-form">
        <label class="mx-f"><small>Carrier tracking number</small><input class="mx-in mx-inp mono" name="tracking" required value="<?= h($d['tracking']) ?>"<?= $d['canEdit'] ? '' : ' readonly' ?>></label>
        <div class="mx-two"><label class="mx-f"><small>Carrier</small><select class="mx-in mx-inp" name="courier" required<?= $d['canEdit'] ? '' : ' disabled' ?>><?php foreach ((array) $d['couriers'] as $c): ?><option value="<?= (int) $c->id ?>"<?= (int) $c->id === $d['courier'] ? ' selected' : '' ?>><?= h($c->name_com) ?></option><?php endforeach; ?></select></label><label class="mx-f"><small>Shop</small><input class="mx-in mx-inp" name="provider" value="<?= h($d['provider']) ?>"<?= $d['canEdit'] ? '' : ' readonly' ?>></label></div>
        <label class="mx-f"><small>What is in it?</small><input class="mx-in mx-inp" name="description" required value="<?= h($d['description']) ?>"<?= $d['canEdit'] ? '' : ' readonly' ?>></label>
        <div class="mx-two"><label class="mx-f"><small>Purchase price</small><input class="mx-in mx-inp" name="price" type="number" step="0.01" min="0" value="<?= h($d['price'] > 0 ? number_format($d['price'], 2, '.', '') : '') ?>"<?= $d['canEdit'] ? '' : ' readonly' ?>></label><label class="mx-f"><small>Expected at warehouse</small><input class="mx-in mx-inp" name="date" type="date" required value="<?= h($d['date']) ?>"<?= $d['canEdit'] ? '' : ' readonly' ?>></label></div>
      </section>
      <?php if ($d['canEdit']): ?><div class="mx-btns"><button type="submit" class="mx-btn"><i class="ic ic-sm i-check" aria-hidden="true"></i>Save changes</button></div><?php endif; ?>
    </div>
    <div class="mxp-col">
      <?= sl_mxSec('Invoice') ?>
      <section class="mx-card b2-ck"><label><span class="mx-li"><i class="ic i-file" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($d['invoice'] !== '' ? $d['invoiceName'] : 'No invoice yet') ?></b><small><?= $d['invoice'] !== '' ? h(trim('Uploaded ' . $d['sent'] . ($d['invoiceSize'] !== '' ? ' · ' . $d['invoiceSize'] : ''))) : 'PDF or photo · needed for customs' ?></small></span><span class="b2-st <?= $d['invoice'] !== '' ? 'ok' : 'am' ?>"><?= $d['invoice'] !== '' ? 'Attached' : 'Missing' ?></span></label></section>
      <div class="b2-row2"><?php if ($d['invoice'] !== ''): ?><a class="b2-gh" href="<?= h($d['invoice']) ?>" target="_blank" rel="noopener"><i class="ic ic-sm i-eye" aria-hidden="true"></i>Open invoice</a><?php endif; ?><?php if ($d['canEdit']): ?><label class="b2-gh" style="cursor:pointer"><i class="ic ic-sm i-upload" aria-hidden="true"></i><?= $d['invoice'] !== '' ? 'Replace invoice' : 'Add invoice' ?><input type="file" name="file_invoice" accept=".pdf,image/*" hidden></label><?php endif; ?></div>
      <?= sl_mxSec('Status') ?>
      <?php if ($d['canClose']): ?>
      <p class="mx-note">Close it if you cancelled the order or it went to another forwarder. You can reopen it any time before it is <?= (int) $d['closeDays'] ?> days overdue.</p>
      <button type="button" class="b2-gh b2-bad" data-sl-action="ajax/sl/prealert_ajax.php" data-p-op="close" data-p-id="<?= (int) $d['id'] ?>" data-p-reason="Closed by the customer" data-sl-confirm="Close pre-alert <?= h($d['tracking']) ?>?" data-sl-reload><i class="ic ic-sm i-x" aria-hidden="true"></i>Close pre-alert</button>
      <?php elseif ($d['state'] === 2): ?>
      <div class="b2-var"><span class="b2-rsi"><i class="ic i-refresh" aria-hidden="true"></i></span><span class="mx-rm"><b>Closed<?= $d['closedAt'] !== '' ? ' ' . h($d['closedAt']) : '' ?></b><small><?= h($d['closedWhy'] !== '' ? $d['closedWhy'] : 'No package arrived') ?></small></span><?php if ($d['canReopen']): ?><button type="button" class="b2-gh" style="min-height:44px;padding:0 14px;font-size:13px" data-sl-action="ajax/sl/prealert_ajax.php" data-p-op="reopen" data-p-id="<?= (int) $d['id'] ?>" data-sl-reload>Reopen</button><?php endif; ?></div>
      <?php elseif ($d['linked'] && $d['linked']['href'] !== ''): ?>
      <section class="mx-card mx-list"><a class="mx-row" href="<?= h($d['linked']['href']) ?>"><span class="mx-li"><i class="ic i-link" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($d['linked']['ref']) ?></b><small>Matched<?= $d['linked']['at'] !== '' ? ' ' . h($d['linked']['at']) : '' ?></small></span><span class="mx-rr"><span class="sl-pill delivered">Linked</span></span></a></section>
      <?php endif; ?>
    </div>
  </form>
</div>
