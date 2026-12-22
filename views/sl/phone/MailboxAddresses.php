<?php
/**
 * M-CAddresses: the customer's shipping (warehouse) addresses, client_virtual_mail_box_addresses.php. Data: sl_mailboxData()
 * ('addr' = sl_customerAddresses(): one card per warehouse with the locker filled in). The country tabs switch the card on
 * the page (data-mx-seg / data-mx-panel, mx.js); "Other warehouses" rows open one country (?filter_virtual_mail_boxes=ID).
 */
require_once __DIR__ . '/_cmore.php';
$slPhone['tab'] = 'Menu';
$addrs = array_values((array) ($d['addr'] ?? []));
$locker = (string) ($d['locker'] ?? '');
$name = (string) ($d['name'] ?? '');
$filter = (int) ($d['filter'] ?? 0);
$modeLabel = fn(string $m) => $m === 'sea' ? 'Sea' : ($m === 'air' || $m === 'express' ? 'Air' : 'Air + sea');
$transit = function (array $a) use ($modeLabel): string {
    $t = trim((string) ($a['transit'] ?? ''));
    return $t !== '' ? $modeLabel((string) $a['mode']) . ' ' . $t : '';
};
$fields = function (array $a) use ($name, $locker): array {
    $f = [['Name', $name . ($locker !== '' && empty($a['hasLocker']) ? ' ' . $locker : ''), $locker !== '' && empty($a['hasLocker']) ? $locker : '']];
    $lines = array_values(array_filter(array_map(fn($x) => trim((string) $x, " ·,"), (array) ($a['lines'] ?? [])), 'strlen'));
    foreach ($lines as $i => $ln) $f[] = ['Address ' . ($i + 1), $ln, $locker !== '' && stripos($ln, $locker) !== false ? $locker : ''];
    if (!empty($a['address2'])) $f[] = ['Address 2 / Suite', $a['address2'], $locker];
    if (($a['city'] ?? '') !== '') $f[] = ['City', $a['city'], ''];
    if (($a['zip'] ?? '') !== '') $f[] = ['State / ZIP', $a['zip'], ''];
    if (($a['phone'] ?? '') !== '') $f[] = ['Phone', $a['phone'], ''];
    return $f;
};
$em = fn(string $v, string $mark) => $mark !== '' && stripos($v, $mark) !== false ? str_ireplace($mark, '<em>' . h($mark) . '</em>', h($v)) : h($v);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-cship.css')) ?>">
<?= sl_phoneTop('My shipping addresses', '', ['back' => sl_userIs('client') ? sl_route('MyAccount') : 'menu.php'], sl_phoneIcon('help', 'Get help', 'support.php')) ?>
<main class="mx-body" data-mx-scope>
<h2 class="b1-hl">Shop online,<span>ship to <?= h($core->c_country ?: 'us') ?>.</span></h2>
<p class="b1-lede">Use these when you shop online.<?php if ($locker !== ''): ?> Your locker <b class="mono"><?= h($locker) ?></b> tells us the parcel is yours.<?php endif; ?></p>
<?php if (!$addrs): ?>
<section class="b1-empty"><span><i class="ic i-globe" aria-hidden="true"></i></span><b>No shipping address yet</b><small>We are adding warehouses. Ask us and we tell you when one opens.</small><div class="b1-btns"><a class="b1-lk" href="support.php">Ask us</a></div></section>
<?php else: ?>
<?php if (count($addrs) > 1): ?>
<div class="mx-seg" role="tablist" data-mx-seg><?php foreach ($addrs as $i => $a): ?><button type="button" role="tab" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>" class="<?= $i === 0 ? 'on' : '' ?>" data-mx-panel="addr<?= $i ?>"><?= h($a['countryName'] !== '' ? $a['countryName'] : $a['label']) ?></button><?php endforeach; ?></div>
<?php elseif ($filter): ?><div class="mx-sec"><h2><?= h($addrs[0]['countryName'] !== '' ? $addrs[0]['countryName'] : $addrs[0]['label']) ?></h2><a href="client_virtual_mail_box_addresses.php">All countries</a></div><?php endif; ?>
<?php foreach ($addrs as $i => $a): $f = $fields($a); $tr = $transit($a); ?>
<section class="b1-card" data-mx-panel-of="addr<?= $i ?>"<?= $i > 0 ? ' hidden' : '' ?>>
<div class="b1-ah"><span><?= h($a['cc']) ?></span><div><b><?= h($a['label']) ?></b><small><?= h($tr !== '' ? $tr : ($a['countryName'] !== '' ? $a['countryName'] : 'Warehouse')) ?></small></div><span class="b1-st ok"><?= h($modeLabel((string) $a['mode'])) ?></span></div>
<?php foreach ($f as [$k, $v, $mark]): ?>
<div class="b1-cf"><div><small><?= h($k) ?></small><b><?= $em((string) $v, (string) $mark) ?></b></div><button type="button" aria-label="Copy <?= h($k) ?>" data-sl-copy="<?= h($v) ?>"><i class="ic ic-sm i-copy" aria-hidden="true"></i></button></div>
<?php endforeach; ?>
<div class="b1-pair"><button type="button" class="b1-amb" style="padding:0 12px;font-size:14px" data-sl-copy="<?= h((string) ($a['full'] ?? '')) ?>"><i class="ic ic-sm i-copy" aria-hidden="true"></i>Copy full address</button><?php if ($locker !== ''): ?><button type="button" class="b1-wht" style="padding:0 12px;font-size:14px" data-sl-copy="<?= h($locker) ?>">Copy locker</button><?php else: ?><a class="b1-wht" style="padding:0 12px;font-size:14px" href="<?= h(sl_route('UserHome')) ?>">My account</a><?php endif; ?></div>
</section>
<?php endforeach; ?>
<?php if (count($addrs) > 1): ?>
<?= sl_mxSec('Other warehouses') ?>
<section class="mx-card mx-list">
<?php foreach ($addrs as $a): $tr = $transit($a); ?>
<a class="mx-row" href="client_virtual_mail_box_addresses.php?filter_virtual_mail_boxes=<?= (int) ($a['id'] ?? 0) ?>"><span class="mx-li"><i class="ic i-pin" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h(($a['countryName'] !== '' ? $a['countryName'] . ' · ' : '') . $a['label']) ?></b><small><?= h(trim(implode(', ', array_slice((array) $a['lines'], 0, 2)) . ($tr !== '' ? ' · ' . $tr : ''), ' ·')) ?></small></span><span class="mx-rr"><span class="sl-pill plain"><?= h($modeLabel((string) $a['mode'])) ?></span></span></a>
<?php endforeach; ?>
</section>
<?php endif; ?>
<?php endif; ?>
<a class="b1-pc" href="prealert_add.php" style="flex-direction:row;align-items:center"><span class="b1-ins" style="border:0;padding:0;background:none"><span><i class="ic ic-sm i-inbox" aria-hidden="true"></i></span></span><span class="mx-rm"><b>Pre-alert what you bought</b><small>Tell us the tracking so we receive it faster</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
</main>
