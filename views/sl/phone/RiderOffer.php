<?php
/** Phone screen of the rider app. The markup lives in views/sl/pages/RiderOffer.php, which prints the design's phone frame parts when $roPhone is set. */
require_once CDP_ROOT . '/helpers/sl_mx.php';
$roPhone = true;
$slPhone['cls'] = 'rs-r';
$slPhone['scripts'] = array_merge((array) ($slPhone['scripts'] ?? []), ['assets/swiftlane/route-map.js', 'dataJs/sl/rider_stop_map.js']);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/route-map.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-rider-flow.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-rider-v2.css')) ?>">
<?php
if (!empty($d['isRider']) && empty($d['stop'])):
    /* M-ROfferLost: the job is no longer mine (finished, cancelled or given to another rider; we do not say who). Then what
       is still mine to start. No countdown and no acceptance rate: jobs here are assigned, they do not expire. */
    $slPhone['tab'] = 'Jobs';
    echo sl_phoneTop('Job not available', '', ['back' => sl_route('RiderQueue')], sl_phoneMore([['icon' => 'home', 'label' => 'Home', 'href' => sl_route('RiderHome')], ['icon' => 'shield', 'label' => 'Safety help', 'href' => sl_route('RiderSafety')], ['icon' => 'menu', 'label' => 'Everything', 'href' => sl_route('RiderAccount')]]));
?>
<main class="mx-body" id="sl-main" tabindex="-1">
<?= sl_phoneState('clock', 'This job is no longer yours', 'It was finished, cancelled or given to another rider.') ?>
<div class="mx-btns"><a class="mx-btn" href="<?= h(sl_route('RiderQueue')) ?>">See other jobs</a><a class="mx-btn sec" href="<?= h(sl_route('RiderHome')) ?>">Back to today</a></div>
<?php if ($d['new']): ?><div class="mx-sec"><h2>Waiting for you to start</h2></div>
<section class="mx-card mx-list"><?php foreach (array_slice($d['new'], 0, 6) as $s): ?><a class="mx-row" href="<?= h($s['offer']) ?>"><span class="mx-li"><i class="ic i-<?= $s['pickup'] ? 'download' : 'box' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($s['addr'] !== '' ? strtok($s['addr'], ',') : $s['name']) ?></b><small><?= h($s['payTxt'] . ($s['km'] !== null ? ' · ' . $s['km'] . ' km' : ' · ' . $s['kindTxt'])) ?></small></span><span class="mx-rr"><span class="sl-pill <?= h($s['cls']) ?>"><?= h($s['st']) ?></span></span></a><?php endforeach; ?></section><?php endif; ?>
</main>
<?php return; endif;
include CDP_ROOT . '/views/sl/pages/RiderOffer.php';
