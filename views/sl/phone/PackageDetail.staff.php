<?php
/** M-PkgDetail: one sea package on a staff phone. $d = views/sl/data/packages.php sl_packageDetailData(). Forms post to ajax/sl/package_ajax.php. */
require_once __DIR__ . '/_e.php';
require_once CDP_ROOT . '/helpers/delivery_service.php';
$slPhone['tab'] = 'Menu'; $slPhone['nav'] = 'staff';
$can = $d['can'];
$id = (int) $d['id'];
$pct = (int) round(($d['stage'] - 1) / 4 * 100);
$canHand = $user->cdp_hasPermission(['view_warehouse_delivery', 'warehouse_deliver_package']) && !$d['done'];
$canVerify = $user->cdp_hasPermission('verify_payments') && $d['payCls'] === 'onway';
$canDrive = $user->cdp_hasPermission('assign_driver_package') && !$d['done'] && !$d['con'];
$canPay = cdp_financeEnabled() && in_array($d['payCls'], ['pending', 'overdue'], true) && $user->cdp_hasPermission(['view_global_payments', 'view_payment_list']);
$hand = sl_route('HandOut', ['customer' => $d['owner']['id']]);
$link = function_exists('dl_parcelLink') ? dl_parcelLink('sea', $id) : null;
$rows = [];
if ($can['code']) $rows[] = ['icon' => 'key', 'label' => 'Pickup code', 'attrs' => 'data-sheet="code"'];
if ($can['edit']) $rows[] = ['icon' => 'edit', 'label' => 'Edit package', 'href' => 'customer_package_edit.php?id=' . $id];
if ($can['track']) $rows[] = ['icon' => 'sliders', 'label' => 'Update status', 'attrs' => 'data-sheet="status"'];
if ($canDrive) $rows[] = ['icon' => 'wheel', 'label' => 'Assign rider', 'attrs' => 'data-sheet="rider"'];
if ($link) $rows[] = ['icon' => 'truck', 'label' => 'Delivery history and proof', 'href' => $link['href'], 'sub' => (string) $link['state']];
$rows[] = ['icon' => 'layers', 'label' => 'Custody trail', 'sub' => 'Who had it, where and when', 'href' => 'custody.php?t=sea&id=' . $id];
if ($can['label']) $rows[] = ['icon' => 'print', 'label' => 'Print label', 'href' => 'print_label_package.php?id=' . $id, 'attrs' => 'target="_blank" rel="noopener"'];
if ($can['print']) $rows[] = ['icon' => 'file', 'label' => 'Print package', 'href' => 'print_invoice_package.php?id=' . $id, 'attrs' => 'target="_blank" rel="noopener"'];
if ($user->cdp_hasPermission('send_email_attachment')) $rows[] = ['icon' => 'mail', 'label' => 'Send mail', 'href' => sl_route('ComposeMessage', ['order' => $d['trk'], 'user' => $d['owner']['id']])];
if ($d['con']) $rows[] = ['icon' => 'layers', 'label' => 'Container ' . $d['con']['code'], 'href' => sl_route('ConsolidationDetail', ['id' => $d['con']['id'], 'type' => 'sea'])];
if ($can['deliver']) $rows[] = ['icon' => 'check', 'label' => 'Deliver package', 'href' => $canHand ? $hand : 'customer_package_deliver.php?id=' . $id . '&view=web'];
if ($can['delete']) $rows[] = ['icon' => 'trash', 'label' => 'Remove package', 'attrs' => 'data-sheet="delete"', 'bad' => true];
$meta = array_filter([$d['office'] !== '—' ? explode(',', $d['office'])[0] : '', $d['done'] || $d['eta'] === 'Not set' ? '' : 'due ' . $d['eta'], $d['con'] ? 'container ' . $d['con']['code'] : '']);
?>
<?= sl_eTop($d['trk'], '', sl_route('SeaPackages'), $rows, '', !$rows) ?>
<main class="mx-body">
<section class="mx-hero <?= $d['done'] ? 'h-ok' : sl_eHero($d['stCls']) ?>"><div class="mx-hk">Sea · New York → Tema<span class="mx-tag<?= $d['payCls'] === 'paid' ? ' ok' : '' ?>"><?= h($d['pay']) ?></span></div><b class="mx-hv"><?= h($d['done'] ? $d['handLabel'] : sl_eSt($d['st'])) ?></b><small><?= h(implode(' · ', $meta)) ?></small><div class="mx-prog" role="img" aria-label="Step <?= (int) $d['stage'] ?> of 5: <?= h($d['steps'][$d['stage'] - 1] ?? '') ?>"><i style="width:<?= max(4, $pct) ?>%"></i></div></section>
<?= sl_mxSec('Details') ?>
<section class="mx-card mx-kv">
<?= sl_eKv('user', 'Customer', '<a href="' . h(sl_route('CustomerProfile', ['id' => $d['owner']['id']])) . '">' . h($d['owner']['name'] . ($d['owner']['locker'] !== '' ? ' · ' . $d['owner']['locker'] : '')) . '</a>') ?>
<?php if ($d['owner']['phone'] !== ''): ?><?= sl_eKv('phone', 'Phone', '<a href="tel:' . h($d['owner']['phone']) . '">' . h($d['owner']['phone']) . '</a>') ?><?php endif; ?>
<?= sl_eKv('box', 'Boxes', h(($d['boxN'] ? $d['boxN'] . ' · ' : '') . $d['weight'])) ?>
<?php foreach (array_slice($d['boxes'], 0, 8) as $b): ?><?= sl_eKv('tag', $b['what'] ?: 'Box ' . $b['n'], h(($b['qty'] > 1 ? $b['qty'] . '× · ' : '') . $b['dims'] . ' · ' . $b['w'])) ?><?php endforeach; ?>
<?= sl_eKv('ship', 'Container', $d['con'] ? '<a href="' . h(sl_route('ConsolidationDetail', ['id' => $d['con']['id'], 'type' => 'sea'])) . '">' . h($d['con']['code'] . ' · ' . sl_eSt($d['con']['st'])) . '</a>' : 'Not in a container yet') ?>
<?php if ($d['supplier'] !== '—'): ?><?= sl_eKv('tag', 'Store', h($d['supplier'] . ($d['postal'] !== '—' ? ' · ' . $d['postal'] : ''))) ?><?php endif; ?>
<?php if ($d['courier'] !== '—'): ?><?= sl_eKv('truck', 'Courier', h($d['courier'])) ?><?php endif; ?>
<?= sl_eKv('clock', 'Registered', h($d['registered'])) ?>
<?= sl_eKv('dollar', 'Charges', h($d['total'] . ' · ' . strtolower($d['pay']))) ?>
<?php if ($d['method'] !== '—'): ?><?= sl_eKv('card', 'Payment', h($d['method'] . ($d['paidOn'] !== '—' ? ' · ' . $d['paidOn'] : ''))) ?><?php endif; ?>
<?php if ($d['deliverTo'] !== '—' && $d['deliverTo'] !== ''): ?><?= sl_eKv('pin', 'Deliver to', h($d['deliverTo'])) ?><?php endif; ?>
</section>
<?php if ($d['files']): ?>
<section class="mx-ph"><?php foreach (array_slice($d['files'], 0, 6) as $f): $img = preg_match('/\.(jpe?g|png|gif|webp)$/i', (string) $f['url']); ?><a href="<?= h($f['url']) ?>" target="_blank" rel="noopener"><span><?php if ($img): ?><img src="<?= h($f['url']) ?>" alt="" loading="lazy"><?php else: ?><i class="ic i-file" aria-hidden="true"></i><?php endif; ?></span><small><?= h($f['name']) ?></small></a><?php endforeach; ?></section>
<?php endif; ?>
<section class="mx-card"><?php if ($d['events']): ?><?= sl_eTimeline($d['events'], !$d['done'] && $d['stage'] < 5 ? [$d['steps'][$d['stage']], $d['eta'] !== 'Not set' ? 'Next · due ' . $d['eta'] : 'Next step', $d['stage'] < 3 ? 'ship' : 'warehouse'] : [], (bool) $d['done'], true) ?><?php else: ?><?= sl_mxEmpty('route', 'No tracking events yet') ?><?php endif; ?></section>
<?php if ($canHand || $canVerify || $canPay): ?><div class="mx-btns">
<?php if ($canHand): ?><a class="mx-btn" href="<?= h($hand) ?>">Hand out with pickup code</a><?php endif; ?>
<?php if ($canVerify): ?><button type="button" class="mx-btn sec" data-sheet="paid" aria-haspopup="dialog">Confirm payment</button><?php elseif ($canPay): ?><a class="mx-btn sec" href="<?= h(sl_route('Payments', ['q' => $d['trk']])) ?>">Record payment</a><?php endif; ?>
</div><?php endif; ?>
</main>
<?php
if ($can['code']) sl_phoneSheet('code', 'Pickup code', '<div class="v2-shb"><p class="mx-note">' . h($d['code']['verified'] ? 'Code checked. Hand over within 30 minutes.' : ($d['code']['live'] ? 'The customer holds a code sent ' . $d['code']['live']['sent_at'] . '.' : 'No code yet. It goes out with the ready message, or send it now by SMS, WhatsApp and e-mail.')) . '</p>'
    . ($canHand ? '<a class="mx-btn" href="' . h($hand) . '">Hand out with pickup code</a>' : '') . (!$d['code']['verified'] ? '<button type="button" class="mx-btn sec" data-sl-action="ajax/sl/warehouse_ajax.php" data-p-op="code_send" data-p-module="sea" data-p-ids="' . $id . '" data-sl-reload>' . ($d['code']['live'] ? 'Send the code again' : 'Send a code') . '</button>' : '') . '</div>');
if ($can['track']) sl_phoneSheet('status', 'Update status', '<form class="v2-shb" data-sl-form data-sl-reload action="ajax/sl/package_ajax.php" method="post"><input type="hidden" name="op" value="status"><input type="hidden" name="id" value="' . $id . '"><p class="mx-note">The customer is told by WhatsApp and e-mail.</p>'
    . sl_eSel('New status', 'status', sl_eOpts(array_filter($d['statuses'], fn($s) => !cdp_isHandedOver($s->id)), 'mod_style', $d['raw']), true) . '<label class="mx-f"><small>Location</small><input class="mx-in" name="city" placeholder="Where the package is now" autocomplete="off"></label><label class="mx-f"><small>Note for the customer</small><input class="mx-in" name="comment" maxlength="250" placeholder="Optional"></label><button type="submit" class="mx-btn">Save status</button></form>');
if ($canDrive) sl_phoneSheet('rider', 'Assign rider', '<form class="v2-shb" data-sl-form data-sl-reload action="ajax/sl/package_ajax.php" method="post"><input type="hidden" name="op" value="driver"><input type="hidden" name="id" value="' . $id . '">'
    . sl_eSel('Rider', 'driver_id', '<option value="">Choose a rider</option>' . implode('', array_map(fn($r) => '<option value="' . (int) $r->id . '">' . h(trim($r->fname . ' ' . $r->lname)) . '</option>', sl_rows('SELECT id, fname, lname FROM cdb_users WHERE userlevel = 3 AND active = 1 ORDER BY fname'))), true) . '<button type="submit" class="mx-btn">Assign</button></form>');
if ($canVerify) sl_phoneSheet('paid', 'Confirm payment', '<div class="v2-shb"><p class="mx-note">' . h($d['trk'] . ' · ' . $d['total'] . '. The package is marked as paid.') . '</p><button type="button" class="mx-btn" data-sl-action="ajax/sl/package_ajax.php" data-p-op="confirm_payment" data-p-id="' . $id . '" data-sl-reload>Confirm payment</button></div>');
if ($can['delete']) sl_eConfirm('delete', 'Remove this package?', $d['trk'] . ' is deleted with its boxes. This cannot be undone.', 'Remove package', 'ajax/sl/package_ajax.php', ['op' => 'delete', 'id' => $id]);
?>
