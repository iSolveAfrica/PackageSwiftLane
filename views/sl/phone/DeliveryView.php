<?php
/**
 * M-CDelivView: one finished door delivery (my_deliveries.php?id=N). Data: sl_deliveryViewData() (views/sl/data/my_deliveries.php,
 * on top of sl_caDeliveryDoneData()). Active requests are redirected to delivery_done.php by the controller. The map is a
 * schematic (no stored route); Navigate opens the address in Google Maps. Rating opens the survey the comms engine sent, when one exists.
 */
require_once __DIR__ . '/_cmore.php';
$slPhone['tab'] = 'Parcels';
$r = $d['request'] ?? null;
$money = $d['money'] ?? fn($c) => (string) $c;
$b = (array) ($d['breakdown'] ?? []);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-cship.css')) ?>">
<?= sl_phoneTop($r ? 'Delivery ' . $d['ref'] : 'Delivery', '', ['back' => 'my_deliveries.php'], sl_custMore('Delivery ' . (string) ($d['ref'] ?? ''), $r ? [['icon' => 'message', 'label' => 'Ask about this delivery', 'href' => $d['helpUrl']]] : [])) ?>
<main class="mx-body">
<?php if (!$r): ?>
<?= sl_mxEmpty('truck', 'We could not find that delivery', 'It may have been removed or belongs to another account.', 'My deliveries', 'my_deliveries.php') ?>
</main>
<?php return; endif; ?>
<section class="b2-hd"><div class="b2-hdt"><span class="mx-rm"><small><?= h($r->state === 'delivered' && $r->completed_at ? 'Delivered ' . sl_date($r->completed_at, 'D j M · H:i') : $d['st'] . ' · ' . sl_date($r->updated_at ?: $r->created_at, 'D j M')) ?></small><b><?= h($d['ref']) ?></b></span><span class="b2-st <?= h($d['cls']) ?>"><?= h($d['st']) ?></span></div>
<div class="b2-rt"><i class="ic ic-sm i-route" aria-hidden="true"></i> <?= h(trim((!empty($d['origin']['address']) ? $d['origin']['address'] . ' → ' : '') . $r->address)) ?> · <?= h($d['km']) ?> km by road</div></section>
<section class="b2-dst">
<svg viewBox="0 0 360 120" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><rect width="360" height="120" fill="#E9E6E0"/><rect x="230" y="10" width="70" height="40" rx="8" fill="#DCE7D6"/><rect x="20" y="70" width="60" height="38" rx="8" fill="#DCE7D6"/><g stroke="#F7F5F1" stroke-width="7"><path d="M0 60H360M120 0V120M250 0V120"/></g><g stroke="#F7F5F1" stroke-width="3"><path d="M0 25H360M0 95H360M60 0V120M190 0V120M310 0V120"/></g><polyline points="40,95 120,95 120,60 250,60 250,32" fill="none" stroke="#161615" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/><circle cx="40" cy="95" r="7" fill="#fff" stroke="#161615" stroke-width="3"/><path d="M250 6c-7 0-12 5-12 12 0 9 12 20 12 20s12-11 12-20c0-7-5-12-12-12z" fill="#F6AD00"/><circle cx="250" cy="18" r="4.5" fill="#fff"/></svg>
<div class="b2-dstb"><span class="mx-li"><i class="ic i-pin" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r->address) ?></b><?php if ($r->instructions !== ''): ?><small><?= h($r->instructions) ?></small><?php endif; ?></span><a class="b2-nav" href="<?= h($d['mapUrl']) ?>" target="_blank" rel="noopener"><i class="ic ic-sm i-route" aria-hidden="true"></i>Navigate</a></div>
</section>
<p class="mx-note">Navigate opens Google Maps with this address.</p>
<?= sl_mxSec('Contact') ?>
<section class="mx-card mx-kv">
<div><span><i class="ic ic-sm i-info" aria-hidden="true"></i>Contact</span><b><?= h($r->contact_name) ?></b></div>
<div><span><i class="ic ic-sm i-phone" aria-hidden="true"></i>Phone</span><b><?= h($r->contact_phone) ?></b></div>
<?php if ($d['rider']): ?><div><span><i class="ic ic-sm i-wheel" aria-hidden="true"></i>Rider</span><b><?= h(trim($d['rider']['name'] . ($d['rider']['plate'] !== '' ? ' · ' . $d['rider']['plate'] : ''))) ?></b></div><?php endif; ?>
</section>
<?php if ($r->state === 'delivered'): ?>
<?= sl_mxSec('Proof of delivery') ?>
<?php if ($d['proofUrl'] !== ''): ?>
<section class="mx-ph"><a href="<?= h($d['proofUrl']) ?>" target="_blank" rel="noopener"><span><i class="ic i-image" aria-hidden="true"></i></span><small>Door photo<?= $r->completed_at ? ' ' . h(sl_date($r->completed_at, 'H:i')) : '' ?></small></a></section>
<?php endif; ?>
<section class="mx-card mx-kv">
<div><span><i class="ic ic-sm i-info" aria-hidden="true"></i>Received by</span><b><?= h($r->receiver_name ?: '—') ?></b></div>
<div><span><i class="ic ic-sm i-key" aria-hidden="true"></i>Code checked</span><b><?= !empty($d['codeInfo']['verified']) ? 'Pickup code matched' : 'No code on file' ?></b></div>
<?php if ($r->completed_at): ?><div><span><i class="ic ic-sm i-clock" aria-hidden="true"></i>Time</span><b><?= h(sl_date($r->completed_at, 'D j M · H:i')) ?></b></div><?php endif; ?>
</section>
<?php endif; ?>
<?= sl_mxSec('Fee breakdown') ?>
<section class="mx-card b2-ml">
<?php if ((int) ($b['base_cents'] ?? 0) > 0): ?><div><span>Base fee<?php if (!empty($b['zone_name'])): ?><small><?= h($b['zone_name']) ?></small><?php endif; ?></span><em><?= h($money((int) $b['base_cents'])) ?></em></div><?php endif; ?>
<?php if (isset($b['variable_cents'])): $vl = ['zone' => 'Zone fee', 'kilometre' => 'Distance', 'package' => 'Parcels'][$r->pricing_mode] ?? 'Delivery';
    $vs = $r->pricing_mode === 'kilometre' ? $d['km'] . ' km road × ' . $money((int) ($b['unit_cents'] ?? 0)) . ' a km' : ($r->pricing_mode === 'package' ? (int) ($b['parcels'] ?? count($d['parcels'])) . ' parcels × ' . $money((int) ($b['unit_cents'] ?? 0)) : (string) ($b['zone_name'] ?? '')); ?>
<div><span><?= h($vl) ?><?php if ($vs !== ''): ?><small><?= h($vs) ?></small><?php endif; ?></span><em><?= h($money((int) $b['variable_cents'])) ?></em></div><?php endif; ?>
<?php $sum = (int) ($b['base_cents'] ?? 0) + (int) ($b['variable_cents'] ?? 0); if ($b && (int) ($b['minimum_cents'] ?? 0) > 0): ?><div class="mu"><span>Minimum fee<small><?= h($money((int) $b['minimum_cents'])) ?><?= (int) $r->amount_cents > $sum ? '' : ' · already above it' ?></small></span><em><?= h($money(max(0, (int) $r->amount_cents - $sum))) ?></em></div><?php endif; ?>
<div class="tot"><span>Fee</span><em><?= h($money((int) $r->amount_cents)) ?></em></div>
</section>
<section class="mx-card b2-ml">
<?php if ($r->fee_collected): ?><div class="ok"><span>Collected<small>Paid to the rider<?= $r->completed_at ? ' · ' . h(sl_date($r->completed_at, 'j M H:i')) : '' ?></small></span><em><?= h($money((int) $r->amount_cents)) ?></em></div><div class="mu"><span>Still due</span><em><?= h($money(0)) ?></em></div>
<?php elseif ($r->state === 'cancelled'): ?><div class="mu"><span>Charged<small>Nothing was charged for this request</small></span><em><?= h($money(0)) ?></em></div>
<?php else: ?><div><span>Still due<small>Not recorded as collected</small></span><em><?= h($money((int) $r->amount_cents)) ?></em></div><?php endif; ?>
</section>
<?= sl_mxSec('History') ?>
<section class="mx-card"><ol class="b2-tl">
<?php foreach ($d['history'] as $hh): ?><li class="done"><i aria-hidden="true"><i class="ic ic-sm i-<?= h($hh['ic']) ?>" aria-hidden="true"></i></i><div><b><?= h($hh['t']) ?></b><small><?= h($hh['when']) ?></small></div><?php if ($hh['em'] !== ''): ?><em><?= h($hh['em']) ?></em><?php endif; ?></li><?php endforeach; ?>
</ol></section>
<?= sl_mxSec('Parcels included') ?>
<?php if ($d['parcels']): ?>
<section class="mx-card mx-list">
<?php foreach ($d['parcels'] as $p): ?><a class="mx-row" href="<?= h($p['href']) ?>"><span class="mx-li"><i class="ic i-<?= $r->module === 'air' ? 'plane' : 'ship' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b class="mono"><?= h($p['trk']) ?><?= $p['what'] !== '' ? ' · ' . h($p['what']) : '' ?></b><small><?= $r->module === 'air' ? 'Air' : 'Sea' ?><?= $p['kg'] !== '' ? ' · ' . h($p['kg']) : '' ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endforeach; ?>
</section>
<?php else: ?><?= sl_mxEmpty('box', 'Parcel details are not available', 'The parcels of this request are no longer on your account.') ?><?php endif; ?>
<?php if ($d['surveyUrl'] !== ''): $score = (int) ($d['surveyScore'] ?? 0); ?>
<section class="b2-rate"><b><?= !empty($d['surveyDone']) ? 'Thanks for rating this delivery' : 'Rate this delivery' ?></b><small class="mx-note">Your rating goes to our customer survey and helps riders.</small>
<div class="b2-stars"><?php for ($i = 1; $i <= 5; $i++): ?><a class="<?= $i <= $score ? 'on' : '' ?>" href="<?= h($d['surveyUrl']) ?>" aria-label="<?= $i ?> star<?= $i === 1 ? '' : 's' ?>"><i class="ic i-star" aria-hidden="true"></i></a><?php endfor; ?></div></section>
<?php endif; ?>
<div class="b2-row2"><a class="b2-gh" href="<?= h($d['helpUrl']) ?>"><i class="ic ic-sm i-help" aria-hidden="true"></i>Get help</a><?php if ($d['receiptUrl'] !== ''): ?><a class="b2-gh" href="<?= h($d['receiptUrl']) ?>" target="_blank" rel="noopener"><i class="ic ic-sm i-receipt" aria-hidden="true"></i>Receipt</a><?php endif; ?></div>
<p class="mx-note">Get help opens a support request about this delivery's parcel.</p>
</main>
