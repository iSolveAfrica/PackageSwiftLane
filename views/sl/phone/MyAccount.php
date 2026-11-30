<?php
/** M-CAccount: the customer's menu. Data: sl_caAccountData() (views/sl/data/customer_app.php). */
$slPhone['tab'] = 'Menu';
$caRows = function (array $rows): string {
    $out = '';
    foreach ($rows as [$icon, $label, $href, $count]) {
        $out .= '<a class="mx-row" href="' . h($href) . '"><span class="mx-li"><i class="ic i-' . h($icon) . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($label) . '</b></span>'
            . ($count > 0 ? '<span class="mx-cnt">' . sl_num($count) . '</span>' : '') . '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>';
    }
    return $out;
};
$nAddr = count((array) ($d['addressesRaw'] ?? []));
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pages/CustomerApp.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-cust.css')) ?>">
<?= sl_phoneTop('Menu', '', ['avatar' => $d['ini'], 'href' => sl_route('UserHome')], sl_phoneIcon('search', 'Track a parcel', sl_route('PublicTracking')) . sl_phoneIcon('bell', 'Notifications', sl_route('MyNotifications'), (int) $d['unread'])) ?>
<main class="mx-body ca">
<a class="b3-me ca-me" href="<?= h(sl_route('UserHome')) ?>"><span class="b3-av lg" aria-hidden="true"><?= h($d['ini']) ?></span><span class="mx-rm"><b><?= h($d['name']) ?></b>
<span class="pc-chips left">
<?php if ($d['locker'] !== ''): ?><span class="pc-chip lk"><i class="ic ic-sm i-box" aria-hidden="true"></i><b class="mono"><?= h($d['locker']) ?></b></span><?php endif; ?>
<?php if ($d['since'] !== ''): ?><span class="pc-chip"><i class="ic ic-sm i-calendar" aria-hidden="true"></i>Since <?= h($d['since']) ?></span><?php endif; ?>
<?php if ($d['points'] !== null): ?><span class="pc-chip st"><i class="ic ic-sm i-star" aria-hidden="true"></i><?= h(trim(($d['tier'] !== '' ? $d['tier'] . ' · ' : '') . sl_num($d['points']) . ' pts')) ?></span><?php endif; ?>
<?php if ($d['idVerified']): ?><span class="pc-chip ok"><i class="ic ic-sm i-check" aria-hidden="true"></i>ID verified</span><?php endif; ?>
</span></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
<section class="b3-sc">
<a href="<?= h(sl_route('UserHome')) ?>"><span><i class="ic i-user" aria-hidden="true"></i></span><small>My account</small></a>
<?php if ($d['canPickup']): ?><a href="pickup_add.php"><span><i class="ic i-truck" aria-hidden="true"></i></span><small>Request pickup</small></a>
<?php else: ?><a href="<?= h(sl_route('DeliveryRequest')) ?>"><span><i class="ic i-truck" aria-hidden="true"></i></span><small>Deliver to my door</small></a><?php endif; ?>
<?php if ($nAddr): ?><button type="button" data-sl-open="ap-pop"><span><i class="ic i-pin" aria-hidden="true"></i></span><small>Shipping addresses</small></button>
<?php else: ?><a href="<?= h(sl_route('UserHome')) ?>#addresses"><span><i class="ic i-pin" aria-hidden="true"></i></span><small>Shipping addresses</small></a><?php endif; ?>
<a href="<?= h(sl_route('AccountSecurity')) ?>"><span><i class="ic i-lock" aria-hidden="true"></i></span><small>Password and sign-in</small></a>
<a href="<?= h(sl_route('PickupCodes')) ?>"><span><i class="ic i-key" aria-hidden="true"></i></span><small>Pickup codes</small></a>
<a href="<?= h(sl_route('CustomerNotifications')) ?>"><span><i class="ic i-bell" aria-hidden="true"></i></span><small>Notification settings</small></a>
</section>
<?php if ($nAddr): ?>
<section class="mx-card mx-list">
<button type="button" class="mx-row pc-addr-b" data-sl-open="ap-pop"><span class="mx-li"><i class="ic i-pin" aria-hidden="true"></i></span><span class="mx-rm"><b>My shipping addresses</b><small><?= $nAddr ?> warehouse<?= $nAddr === 1 ? '' : 's' ?> · open the cards, copy one or all</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></button>
</section>
<?php endif; ?>
<?= sl_mxSec('My shipping') ?>
<section class="mx-card mx-list"><?= $caRows($d['shipping']) ?></section>
<?= sl_mxSec('Account') ?>
<section class="mx-card mx-list"><?= $caRows($d['account']) ?></section>
<section class="b3-cd b3-th"><span class="mx-li"><i class="ic i-sun" aria-hidden="true"></i></span><span class="mx-rm"><b>Theme</b><small>Light or dark, saved on your account</small></span><div class="b3-mini" role="group" aria-label="Theme"><button type="button" data-sl-set-theme="light">Light</button><button type="button" data-sl-set-theme="dark">Dark</button></div></section>
<a class="b3-cd b3-help" href="support.php"><span class="b3-oi"><i class="ic i-spark" aria-hidden="true"></i></span><span class="mx-rm"><b>Help and support</b><small>Instant answers from our assistant · a person any time</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
<a class="mx-btn sec" href="logout.php"><i class="ic ic-sm i-logout" aria-hidden="true"></i>Sign out</a>
<p class="b3-cap"><?= h($core->site_name ?? 'Swift Lane') ?> customer app · <a href="<?= h(sl_route('Main')) ?>?view=web">view the full website</a></p>
</main>
<?php $apAddrs = (array) ($d['addressesRaw'] ?? []); $apLocker = (string) $d['locker']; $apName = (string) $d['name']; include __DIR__ . '/_addr_pop.php'; ?>
