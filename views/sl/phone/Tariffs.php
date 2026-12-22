<?php
/**
 * M-Rates: rates & tariffs. Same $d as the web page (views/sl/data/tariffs.php). Read only: "Edit" opens the
 * page that already saves each group (settings_form.php?f=taxes, delivery_settings.php).
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/views/sl/data/dev_phone.php'; // sl_phSetMore(): the "..." sheet of the settings screens
$can = $d['can'];
require_once CDP_ROOT . '/helpers/sl_modules.php';
$seaOn = sl_moduleEnabled('sea');
$slPhone['tab'] = 'Menu';
$row = function (array $r): string {
    $muted = isset($r['set']) && !$r['set'];
    return sl_mxRow($r['icon'], $r['t'], $r['s'], '<b' . ($muted ? ' class="sp-off"' : '') . '>' . h($r['v']) . '</b>');
};
$edit = fn(string $group, string $label) => '<div class="mx-btns"><a class="mx-btn" href="' . h(sl_tariffsEditUrl($group)) . '">' . h($label) . '</a></div>';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-staff.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-settings.css')) ?>">
<?= sl_phoneTop('Rates & tariffs', '', ['back' => $user->cdp_hasPermission('view_tools') ? sl_route('SettingsHub') : 'menu.php'], sl_phSetMore('Open the full page', '', $d['canSend'] ? [['icon' => 'send', 'label' => 'Send prices', 'sub' => 'To customers by message', 'href' => sl_route('SendPrices')]] : [])) ?>
<main class="mx-body" data-mx-scope>
<div class="mx-seg" data-mx-seg role="group" aria-label="Rate group">
  <button type="button" class="on" aria-pressed="true" data-mx-panel="air">Air</button>
<?php if ($seaOn): ?>  <button type="button" aria-pressed="false" data-mx-panel="sea">Sea</button>
<?php endif; ?>
  <button type="button" aria-pressed="false" data-mx-panel="delivery">Delivery</button>
</div>
<?php foreach ($seaOn ? ['air' => 'plane', 'sea' => 'ship'] : ['air' => 'plane'] as $mode => $ic): $own = array_values(array_filter($d['bands'], fn($r) => $r['icon'] === $ic)); ?>
<div class="sp-panel sp-wrap" data-mx-panel-of="<?= $mode ?>"<?= $mode === 'air' ? '' : ' hidden' ?>>
  <section class="mx-card mx-list ph-wrap"><?php
    foreach ($d['freight'] as $r) echo $row(['icon' => $r['icon'] === 'plane' ? $ic : $r['icon'], 's' => str_replace(', air and sea', '', $r['s'])] + $r);
    foreach ($own as $r) echo $row($r);
    foreach ($d['charges'] as $r) echo $row($r); ?></section>
  <p class="mx-note"><?= $own ? 'The public rate calculator quotes from the route prices.' : 'No ' . $mode . ' route prices are set, so every route uses the freight price.' ?> 0% means the charge is not applied.</p>
  <?php if ($can['taxes']) echo $edit('taxes', 'Edit rates'); ?>
</div>
<?php endforeach; ?>
<div class="sp-panel sp-wrap" data-mx-panel-of="delivery" hidden>
<?php if (!$d['deliveryOn']): ?>
  <section class="mx-card"><?= sl_mxEmpty('truck', 'Door delivery is off', 'Customers collect at the hub. Turn delivery on to set its prices.') ?></section>
<?php else: ?>
<?php if ($d['delivery']): ?><section class="mx-card mx-list"><?php foreach ($d['delivery'] as $r) echo $row($r); ?></section><?php endif; ?>
<?php if ($d['zoneMode']): ?>
  <div class="mx-sec"><h2>Delivery zones</h2></div>
<?php if ($d['zones']): ?>
  <section class="mx-card mx-list"><?php foreach ($d['zones'] as $r) echo $row($r); ?></section>
<?php else: ?>
  <section class="mx-card"><?= sl_mxEmpty('pin', 'No active zones', 'Add a zone with its flat fee to price deliveries by area.') ?></section>
<?php endif; ?>
<?php endif; ?>
<?php endif; ?>
  <?php if ($can['delivery']) echo $edit('delivery', 'Edit delivery prices'); ?>
</div>
<div class="mx-sec"><h2>Prices by route</h2></div>
<section class="mx-card mx-list"><a class="mx-row" href="rate_bands.php"><span class="mx-li"><i class="ic i-route" aria-hidden="true"></i></span><span class="mx-rm"><b>Route prices</b><small>Price per weight, for the rate calculator</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a></section>
<?php if (sl_navAllowed(['manage_taxes_and_fees', 'view_tools', 'manage_freight'], [])): ?>
<div class="mx-sec"><h2>Offers</h2></div>
<section class="mx-card mx-list"><a class="mx-row" href="<?= h(sl_route('Promos')) ?>"><span class="mx-li"><i class="ic i-tag" aria-hidden="true"></i></span><span class="mx-rm"><b>Promotions</b><small>Discounts customers can use</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a></section>
<?php endif; ?>
</main>
