<?php
/** M-CNotifs: the customer's notification feed. Data: sl_caNotificationsData(). Mark read: ajax/sl/notifications_ajax.php. */
require_once CDP_ROOT . '/helpers/sl_mx.php';
$slPhone['scripts'][] = 'dataJs/sl/customer_app.js';
$chip = fn(string $f, string $label) => '<a class="ca-chip' . ($d['filter'] === $f ? ' on' : '') . '" href="' . h(sl_url(['filter' => $f === 'all' ? null : $f, 'page' => null])) . '"' . ($d['filter'] === $f ? ' aria-current="true"' : '') . '>' . h($label) . '</a>';
require_once __DIR__ . '/_cnote.php';
$byId = array_column($d['items'], null, 'id');
$groups = $byId ? sl_custNoteGroups(sl_custNotes((int) $_SESSION['userid'], array_keys($byId))) : [];
$pages = (int) ceil($d['count'] / max(1, $d['per']));
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pages/CustomerApp.css')) ?>">
<?php require_once __DIR__ . '/_ca_more.php'; ?>
<?= sl_caCss() ?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-cust.css')) ?>">
<?= sl_phoneTop('Notifications', '', ['back' => sl_route('MyAccount')], sl_caMore()) ?>
<main class="mx-body ca">
<div class="b3-nh"><span><b><?= $d['unread'] ? sl_num($d['unread']) . ' unread' : 'All read' ?></b><small><?= sl_num($d['count']) ?> <?= $d['filter'] === 'unread' ? 'unread' : 'in total' ?></small></span><?php if ($d['unread']): ?><button type="button" class="b3-gh sm" data-sl-action="ajax/sl/notifications_ajax.php" data-p-op="read_all" data-sl-reload><i class="ic ic-sm i-check" aria-hidden="true"></i>Mark all read</button><?php endif; ?></div>
<div class="b3-chs" role="group" aria-label="Filter"><?= $chip('all', 'All') ?><?= $chip('unread', 'Unread' . ($d['unread'] ? ' ' . sl_num($d['unread']) : '')) ?><?= $chip('shipments', 'Parcels') ?></div>
<?php if ($d['items']): ?>
<?php
$row = function (array $n, string $icon) use ($byId): string {
    $i = $byId[$n['id']]; // the link and the read state as the feed gives them
    $in = '<b>' . h($n['title']) . '</b><small>' . h($i['when']) . '</small>';
    return '<div class="mx-row b3-nr' . ($i['read'] ? '' : ' un') . '"><span class="mx-li"><i class="ic i-' . h($icon) . '" aria-hidden="true"></i></span>'
        . ($i['href'] !== '' ? '<a class="mx-rm" href="' . h($i['href']) . '"' . ($i['read'] ? '' : ' data-ca-read="' . (int) $i['id'] . '"') . '>' . $in . '</a>' : '<span class="mx-rm">' . $in . '</span>')
        . '<span class="b3-nw">' . ($i['read'] ? '<span class="b3-ud" aria-hidden="true"></span>' : '<button type="button" class="b3-ud on" aria-label="Mark as read" data-sl-action="ajax/sl/notifications_ajax.php" data-p-op="read" data-p-id="' . (int) $i['id'] . '" data-sl-reload></button>') . '</span></div>';
};
foreach ($groups as $head => $list): ?>
<?= sl_mxSec($head) ?>
<section class="mx-card mx-list">
<?php foreach ($list as $g): if (count($g['items']) === 1): echo $row($g['items'][0], $g['icon']); continue; endif; ?>
<details class="cn-g"><summary class="mx-row b3-nr<?= $g['unread'] ? ' un' : '' ?>"><span class="mx-li"><i class="ic i-<?= h($g['icon']) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($g['title']) ?></b><small><?= h($byId[$g['items'][0]['id']]['when'] . (count($g['nos']) > 1 ? ' · ' . implode(', ', array_slice($g['nos'], 0, 2)) . (count($g['nos']) > 2 ? ' and ' . (count($g['nos']) - 2) . ' more' : '') : '')) ?></small></span><i class="ic ic-sm i-down" aria-hidden="true"></i></summary><?php foreach ($g['items'] as $n) echo $row($n, $n['icon']); ?></details>
<?php endforeach; ?>
</section>
<?php endforeach; ?>
<?php if ($pages > 1): ?><div class="mx-two"><?php if ($d['page'] > 1): ?><a class="b3-gh" href="<?= h(sl_url(['page' => $d['page'] - 1])) ?>">Newer</a><?php else: ?><span></span><?php endif; ?><?php if ($d['page'] < $pages): ?><a class="b3-gh" href="<?= h(sl_url(['page' => $d['page'] + 1])) ?>">Older</a><?php endif; ?></div><?php endif; ?>
<?php else: ?>
<section class="b3-em"><span class="b3-oi"><i class="ic i-bell" aria-hidden="true"></i></span><b><?= $d['filter'] === 'all' ? 'No notifications yet' : 'You are all caught up' ?></b><small>We tell you here when a parcel moves.</small><a class="b3-gh" href="<?= h(sl_route('PublicTracking')) ?>"><i class="ic ic-sm i-search" aria-hidden="true"></i>Track a parcel</a></section>
<?php endif; ?>
<a class="b3-cd b3-rw mx-row" href="<?= h(sl_route('CustomerNotifications')) ?>"><span class="mx-li"><i class="ic i-sliders" aria-hidden="true"></i></span><span class="mx-rm"><b>Delivery preferences</b><small>Choose what reaches you by email, SMS or WhatsApp</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
</main>
