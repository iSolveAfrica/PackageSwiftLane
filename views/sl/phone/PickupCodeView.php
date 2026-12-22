<?php
/**
 * M-CCodeView: one pickup code, hidden until the customer taps "Show code" and hidden again after 30 seconds
 * (pickup_codes.php?code=ID, sl_pickupCodeView()). "Get a new code" posts to ajax/sl/pickup_code_new_ajax.php.
 */
require_once __DIR__ . '/_cmore.php';
$slPhone['tab'] = 'Parcels';
$v = $d['view'] ?? null;
echo '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/phone-j.css')) . '">';
echo sl_phoneTop('Pickup code', '', ['back' => sl_route('PickupCodes')], sl_phoneMore([
    ['icon' => 'home', 'label' => 'Home', 'href' => sl_route('Main')], ['icon' => 'key', 'label' => 'All my codes', 'href' => sl_route('PickupCodes')],
    ['icon' => 'help', 'label' => 'Get help', 'href' => 'support.php?q=' . rawurlencode('I need help with my pickup code')], ['icon' => 'menu', 'label' => 'Everything', 'href' => 'customer_menu.php']]));
if (!$v):
    echo '<main class="mx-body">' . sl_phoneState('key', 'This code is not in use', 'It was used, replaced or has expired. Your live codes are in one list.', [['My pickup codes', sl_route('PickupCodes')]], 'bad') . '</main>';
    return;
endif;
$c = $v['code'];
$code = (string) $c->code;
$ps = $v['parcels'];
$n = count($ps);
$boxes = array_sum(array_column($ps, 'boxes'));
$what = $n === 1 && $boxes > 0 ? $boxes . ' ' . ($boxes === 1 ? 'box' : 'boxes') : $n . ' ' . ($n === 1 ? 'parcel' : 'parcels');
$canNew = $v['status'] === 'active';
if ($canNew) {
    sl_phoneSheet('newcode', 'Get a new code?', '<div class="v2-shb"><p style="margin:0">The code you have now stops working straight away. Use this if somebody else may have seen it.</p>'
        . '<form data-sl-form data-jc-new action="ajax/sl/pickup_code_new_ajax.php" method="post"><input type="hidden" name="code_id" value="' . (int) $c->id . '"><div class="mx-btns"><button type="submit" class="mx-btn bad">Replace my code</button><button type="button" class="mx-btn sec" data-sheet-close>Keep this code</button></div></form></div>');
}
?>
<main class="mx-body">
<?php if (isset($_GET['new'])): ?><div class="mx-ban ok" role="status"><i class="ic ic-sm i-check" aria-hidden="true"></i><span>This is your new code. The old one no longer works.</span></div><?php endif; ?>
<section class="mx-card"><div class="v2-nh" style="padding:14px 14px 0"><span class="mx-li"><i class="ic i-<?= $c->module === 'sea' ? 'ship' : 'plane' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($what) ?> · <?= $c->module === 'sea' ? 'Sea' : 'Air' ?></b><small class="mono"><?= h((string) $c->parcels) ?></small></span></div>
<div class="v2-code" data-jc-hid><span class="v2-mask"><b role="img" aria-label="Code hidden"><?= str_repeat('•', min(6, max(4, strlen($code)))) ?></b></span><small class="v2-dim">Hidden so nobody can read it over your shoulder</small></div>
<div class="v2-code" data-jc-shown hidden><b data-jc-code role="img" aria-label="Code <?= h(implode(' ', str_split($code))) ?>"><?= h($code) ?></b><small class="v2-dim" aria-live="polite">Hides again in <span data-jc-left>30</span> seconds</small></div></section>
<div class="mx-btns"><button type="button" class="mx-btn" data-jc-toggle aria-expanded="false"><i class="ic ic-sm i-eye" aria-hidden="true"></i><span>Show code</span></button><?php if ($canNew): ?><button type="button" class="mx-btn sec" data-sheet="newcode" aria-haspopup="dialog"><i class="ic ic-sm i-refresh" aria-hidden="true"></i>Get a new code</button><?php endif; ?></div>
<?php if ($v['status'] === 'verified'): ?><div class="mx-ban ok"><i class="ic ic-sm i-check" aria-hidden="true"></i><span>Our staff have checked this code. They can hand over your parcel now.</span></div><?php endif; ?>
<section class="mx-card mx-kv">
<div><span><i class="ic ic-sm i-clock" aria-hidden="true"></i>Works until</span><b><?= h(sl_date($c->expires_at, 'D j M, H:i')) ?></b></div>
<div><span><i class="ic ic-sm i-refresh" aria-hidden="true"></i>Times it can be used</span><b>Once for each parcel</b></div>
<?php if ($v['office'] !== ''): ?><div><span><i class="ic ic-sm i-pin" aria-hidden="true"></i>Parcel is at</span><b><?= h($v['office']) ?></b></div><?php endif; ?>
</section>
<div class="mx-sec"><h2>Keep it safe</h2></div>
<section class="mx-card"><div class="v2-chk"><span class="v2-dm add"><i class="ic ic-sm i-check" aria-hidden="true"></i></span><span><b>Show it at the counter or to your rider only</b><small>Staff never ask for it by phone or chat</small></span></div><div class="v2-chk"><span class="v2-dm add"><i class="ic ic-sm i-check" aria-hidden="true"></i></span><span><b>Bring a photo ID</b><small>It goes with the code at hand-over</small></span></div></section>
<section class="mx-card mx-list"><?php foreach (array_slice($ps, 0, 5) as $p): ?><a class="mx-row" href="get_parcel.php?id=<?= (int) $p['id'] ?>&amp;t=<?= h($p['type']) ?>"><span class="mx-li"><i class="ic i-box" aria-hidden="true"></i></span><span class="mx-rm"><b>Ways to get <?= h($p['trk']) ?></b><small>Collect it or have it delivered</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endforeach; ?><a class="mx-row" href="support.php?q=<?= h(rawurlencode('Someone else will collect my parcel ' . $c->parcels)) ?>"><span class="mx-li"><i class="ic i-users" aria-hidden="true"></i></span><span class="mx-rm"><b>Let someone collect for me</b><small>Tell us who before they come</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a></section>
</main>
<?php $slPhone['scripts'][] = 'dataJs/sl/phone/j_code.js'; ?>
