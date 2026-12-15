<?php
/**
 * M-AddrPop: the customer's warehouse addresses as the home page's wallet stack, inside a pop-up.
 * Open it with any element carrying data-sl-open="ap-pop". Copy every address at once, one card's
 * full address, or any single line (the wallet's own copy buttons).
 * Expects $apAddrs (sl_customerAddresses()), $apLocker, $apName. Prints nothing without addresses.
 */
$apAddrs = array_values((array) ($apAddrs ?? []));
if (!$apAddrs) return;
$apAll = [];
foreach ($apAddrs as $a) {
    $t = ($a['label'] !== '' && $a['label'] !== 'Warehouse') ? $a['label'] : (string) ($a['countryName'] ?? 'Warehouse');
    $apAll[] = $t . "\n" . (string) ($a['full'] ?? '');
}
?>
<div class="sl-dialog" id="ap-pop" hidden><div class="sl-modal col g12 ap-modal" role="dialog" aria-label="My shipping addresses">
<div class="row between"><h2 class="sl-ct">My shipping addresses</h2><button type="button" class="mx-ib" data-sl-close aria-label="Close"><i class="ic i-x" aria-hidden="true"></i></button></div>
<p class="ap-hint">Shop online with one of these addresses. Your locker ID <b class="mono"><?= h((string) $apLocker) ?></b> tells us a parcel is yours.</p>
<div class="ap-scroll b3-wl">
<?php $addrs = $apAddrs; $locker = (string) ($apLocker ?? ''); $awName = (string) ($apName ?? ''); $awAssets = true; include CDP_ROOT . '/views/sl/pages/partials/address_wallet.php'; ?>
</div>
<button type="button" class="mx-btn sec" data-sl-copy="<?= h(implode("\n\n", $apAll)) ?>"><i class="ic ic-sm i-copy" aria-hidden="true"></i>Copy all addresses</button>
</div></div>
