<?php
/**
 * M-ShipDetail: one air shipment on a staff phone. $d = views/sl/data/shipments.php sl_shipmentDetailData().
 * Actions follow sl_shipmentActions() (same permissions as the web list); forms post to the web page's endpoints.
 */
require_once __DIR__ . '/_e.php';
$slPhone['tab'] = 'Queue'; $slPhone['nav'] = 'staff';
if (!empty($d['missing'])):
?>
<?= sl_eTop('Shipment', '', sl_route('AirShipments')) ?>
<main class="mx-body"><?= sl_phoneState('plane', 'Shipment not found', 'It was removed, or it is outside the branches you can see.', [['All shipments', sl_route('AirShipments')]]) ?></main>
<?php return; endif;
require_once CDP_ROOT . '/helpers/delivery_service.php';
$id = (int) $d['id'];
$o = sl_row('SELECT * FROM cdb_add_order WHERE order_id = :id', [':id' => $id]);
$acts = [];
foreach ($o ? sl_shipmentActions($user, $o, false) : [] as $a) $acts[$a['action'] ?? $a['dialog'] ?? $a['label']] = $a;
$pk = $d['pickup'] ?? ['assigned' => false];
$done = !empty($d['ch']['done']);
$steps = count($d['steps']); // the published journey has ten steps
$pct = (int) round(($d['step'] - 1) / max(1, $steps - 1) * 100);
$items = implode(', ', array_map(fn($i) => ($i['qty'] > 1 ? $i['qty'] . '× ' : '') . $i['desc'], $d['items']));
$declared = (float) ($d['ch']['declared'] ?? 0);
$insured = array_sum(array_map(fn($c) => $c['l'] === 'Insurance' ? $c['v'] : 0, $d['ch']['charges'] ?? []));
$canHand = $user->cdp_hasPermission(['view_warehouse_delivery', 'warehouse_deliver_package']) && !$done;
$hand = sl_route('HandOut', ['customer' => $d['sender']['id']]);
$link = function_exists('dl_parcelLink') ? dl_parcelLink('air', $id) : null;
$track = sl_route('ShipmentTracking', ['id' => $id]);
$phone = $d['sender']['phone'] !== '—' ? preg_replace('/\D+/', '', (string) $d['sender']['phone']) : '';
$mail = $acts['Send e-mail']['href'] ?? '';
$canCode = !empty($pk['assigned']) || $canHand;
$rows = [];
if ($canCode) $rows[] = ['icon' => 'key', 'label' => 'Pickup code', 'attrs' => 'data-sheet="code"'];
if ($d['canEdit']) $rows[] = ['icon' => 'edit', 'label' => 'Edit shipment', 'href' => 'courier_edit.php?id=' . $id];
if (isset($acts['Accept shipment'])) $rows[] = ['icon' => 'check', 'label' => 'Accept shipment', 'href' => $acts['Accept shipment']['href']];
if ($d['canTrack']) $rows[] = ['icon' => 'sliders', 'label' => 'Update status', 'href' => $track];
if (isset($acts['driver'])) $rows[] = ['icon' => 'wheel', 'label' => $d['driver'] ? 'Change rider' : 'Assign rider', 'attrs' => 'data-sheet="rider"'];
$rows[] = ['icon' => 'route', 'label' => 'Shipment tracking', 'href' => $track];
if ($link) $rows[] = ['icon' => 'truck', 'label' => 'Delivery history and proof', 'href' => $link['href'], 'sub' => (string) $link['state']];
$rows[] = ['icon' => 'layers', 'label' => 'Custody trail', 'sub' => 'Who had it, where and when', 'href' => 'custody.php?t=air&id=' . $id];
if ($d['canLabel']) $rows[] = ['icon' => 'print', 'label' => 'Print label', 'href' => sl_route('Label4x6', ['id' => $id]), 'attrs' => 'target="_blank" rel="noopener"'];
if ($d['canPrint']) $rows[] = ['icon' => 'file', 'label' => 'Print shipment', 'href' => 'print_inv_ship.php?id=' . $id, 'attrs' => 'target="_blank" rel="noopener"'];
if ($mail !== '') $rows[] = ['icon' => 'mail', 'label' => 'Send mail', 'href' => $mail];
if ($d['canVerify']) $rows[] = ['icon' => 'dollar', 'label' => 'Verify payment', 'href' => 'payments_verify.php'];
if ($d['consol']) $rows[] = ['icon' => 'layers', 'label' => 'Consolidation ' . $d['consol']['code'], 'href' => sl_route('ConsolidationDetail', ['id' => $d['consol']['id']])];
$rows[] = ['icon' => 'eye', 'label' => 'Public tracking page', 'href' => $d['publicUrl'], 'attrs' => 'target="_blank" rel="noopener"'];
if ($canHand) $rows[] = ['icon' => 'check', 'label' => 'Deliver package', 'href' => $hand];
if (isset($acts['cancel'])) $rows[] = ['icon' => 'x', 'label' => 'Cancel shipment', 'attrs' => 'data-sheet="cancel"', 'bad' => true];
if (isset($acts['delete'])) $rows[] = ['icon' => 'trash', 'label' => 'Remove shipment', 'attrs' => 'data-sheet="delete"', 'bad' => true];
$meta = array_filter([trim($d['carrier'] . ' ' . $d['carrierNo']), $done || $d['eta'] === 'Not set' ? '' : 'due ' . $d['eta'], $d['consol'] ? 'in ' . $d['consol']['code'] : '', 'step ' . $d['step'] . ' of ' . $steps]);
?>
<?= sl_eTop($d['track'], '', sl_route('AirShipments'), $rows, '', false) ?>
<main class="mx-body">
<section class="mx-hero <?= sl_eHero($d['stCls']) ?>"><div class="mx-hk"><?= h($d['mode'] . ' · ' . explode(',', $d['from'])[0] . ' → ' . explode(',', $d['to'])[0]) ?><span class="mx-tag<?= $d['payCls'] === 'paid' ? ' ok' : '' ?>"><?= h($d['pay']) ?></span></div><b class="mx-hv"><?= h(sl_eSt($d['status'])) ?></b><small><?= h(implode(' · ', $meta)) ?></small><div class="mx-prog" role="img" aria-label="Step <?= (int) $d['step'] ?> of <?= $steps ?>: <?= h($d['steps'][$d['step'] - 1] ?? '') ?>"><i style="width:<?= max(4, $pct) ?>%"></i></div></section>
<?php if ($d['dangerous']): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>Dangerous goods: handle and declare accordingly.</span></div><?php if (($d['dgTags'] ?? '') !== ''): ?><div class="sl-dgbs"><?= cdp_dgBadges($d['dgTags']) ?></div><?php endif; ?><?php endif; ?>
<section class="mx-act c4">
<?php if ($canCode): ?><button type="button" data-sheet="code" aria-haspopup="dialog"><span><i class="ic i-key" aria-hidden="true"></i></span><small>Pickup code</small></button><?php endif; ?>
<?php if ($d['canLabel']): ?><a href="<?= h(sl_route('Label4x6', ['id' => $id])) ?>" target="_blank" rel="noopener"><span><i class="ic i-print" aria-hidden="true"></i></span><small>Label</small></a><?php endif; ?>
<?php if (isset($acts['driver'])): ?><button type="button" data-sheet="rider" aria-haspopup="dialog"><span><i class="ic i-wheel" aria-hidden="true"></i></span><small><?= $d['driver'] ? 'Change rider' : 'Assign rider' ?></small></button><?php elseif ($d['canTrack']): ?><a href="<?= h($track) ?>"><span><i class="ic i-route" aria-hidden="true"></i></span><small>Update</small></a><?php endif; ?>
<?php if ($phone !== ''): ?><a href="https://wa.me/<?= h($phone) ?>" target="_blank" rel="noopener"><span><i class="ic i-whatsapp" aria-hidden="true"></i></span><small>WhatsApp</small></a><?php endif; ?>
</section>
<?= sl_mxSec('Details') ?>
<section class="mx-card mx-kv">
<?= sl_eKv('user', 'Customer', '<a href="' . h(sl_route('CustomerProfile', ['id' => $d['sender']['id']])) . '">' . h($d['sender']['name'] . ($d['sender']['locker'] !== '' ? ' · ' . $d['sender']['locker'] : '')) . '</a>') ?>
<?= sl_eKv('user', 'Recipient', h($d['recip']['name'] . (!in_array($d['recip']['addr'], ['—', ''], true) ? ', ' . $d['recip']['addr'] : ''))) ?>
<?php if (!in_array($d['recip']['phone'], ['—', ''], true)): ?><?= sl_eKv('phone', 'Phone', '<a href="tel:' . h($d['recip']['phone']) . '">' . h($d['recip']['phone']) . '</a>') ?><?php endif; ?>
<?= sl_eKv('box', 'Weight', h($d['kg'])) ?>
<?php if ($items !== ''): ?><?= sl_eKv('box', 'Contents', h($items)) ?><?php endif; ?>
<?php if ($declared > 0): ?><?= sl_eKv('tag', 'Declared value', h(sl_money($declared))) ?><?php endif; ?>
<?php if ($insured > 0): ?><?= sl_eKv('shield', 'Insurance', h('Yes · ' . sl_money($insured))) ?><?php endif; ?>
<?= sl_eKv('dollar', 'Charges', h($d['total'] . ' · ' . strtolower($d['pay']))) ?>
<?php if ($d['payMethod'] !== '—'): ?><?= sl_eKv('card', 'Payment', h(str_replace('_', ' ', $d['payMethod']) . ($d['paidOn'] !== '—' ? ' · ' . $d['paidOn'] : ''))) ?><?php endif; ?>
<?php if ($d['driver']): ?><?= sl_eKv('wheel', 'Rider', $d['driver']['phone'] ? '<a href="tel:' . h($d['driver']['phone']) . '">' . h($d['driver']['name']) . '</a>' : h($d['driver']['name'])) ?><?php endif; ?>
<?php if ($d['notes'] !== ''): ?><?= sl_eKv('file', 'Notes', h($d['notes'])) ?><?php endif; ?>
</section>
<?= sl_mxSec('Tracking') ?>
<section class="mx-card">
<?php if ($d['events']): ?><?= sl_eTimeline($d['events'], !$done && $d['step'] < $steps - 1 ? [$d['steps'][$d['step']], $d['eta'] !== 'Not set' ? 'Next · due ' . $d['eta'] : 'Next step', sl_eEvIcon($d['steps'][$d['step']])] : [], $done, $d['mode'] === 'Sea') ?><?php else: ?><?= sl_mxEmpty('route', 'No tracking events yet') ?><?php endif; ?>
</section>
<?php if ($d['files']): ?>
<?= sl_mxSec('Photos and files') ?>
<section class="mx-ph"><?php foreach (array_slice($d['files'], 0, 6) as $f): ?><a href="<?= h($f['url']) ?>" target="_blank" rel="noopener"><span><?php if ($f['img']): ?><img src="<?= h($f['url']) ?>" alt="" loading="lazy"><?php else: ?><i class="ic i-file" aria-hidden="true"></i><?php endif; ?></span><small><?= h($f['name']) ?></small></a><?php endforeach; ?></section>
<?php endif; ?>
</main>
<?php
if ($canCode) {
    $st = empty($pk['assigned']) ? 'No code yet. It is made when the shipment is created.' : (!empty($pk['verified']) ? 'Checked ' . $pk['verified'] . '.' : ($pk['sent'] !== '' ? 'Sent ' . $pk['sent'] . ($pk['channels'] !== '' ? ' by ' . $pk['channels'] : '') . '.' : 'Not sent yet. It goes out when the shipment is ready for pickup.'));
    sl_phoneSheet('code', 'Pickup code', '<div class="v2-shb">' . (!empty($pk['assigned']) ? '<b class="cd-code mono" style="font-size:calc(28px*var(--ts,1));letter-spacing:.12em">' . h($pk['code']) . '</b>' : '') . '<p class="mx-note">' . h($st) . '</p>' . ($canHand ? '<a class="mx-btn" href="' . h($hand) . '">Hand out with pickup code</a>' : '') . '</div>');
}
if (isset($acts['driver'])) sl_phoneSheet('rider', $d['driver'] ? 'Change rider' : 'Assign rider', '<form class="v2-shb" data-sl-form data-sl-reload action="ajax/sl/shipment_action_ajax.php" method="post"><input type="hidden" name="op" value="driver"><input type="hidden" name="ids" value="' . $id . '">'
    . sl_eSel('Rider', 'driver_id', '<option value="">Choose a rider</option>' . implode('', array_map(fn($r) => '<option value="' . (int) $r->id . '"' . ($d['driver'] && (int) $r->id === $d['driver']['id'] ? ' selected' : '') . '>' . h(trim($r->fname . ' ' . $r->lname)) . '</option>', $d['drivers'])), true) . '<button type="submit" class="mx-btn">Assign</button></form>');
foreach ([['cancel', 'Cancel this shipment?', 'It stops moving and the customer sees it as cancelled.', 'Cancel shipment'], ['delete', 'Remove this shipment?', 'It leaves every list. An administrator can bring it back from the recycle bin.', 'Remove shipment']] as [$k, $t, $x, $b])
    if (isset($acts[$k])) sl_phoneSheet($k, $t, '<form class="v2-shb" data-sl-form' . ($k === 'delete' ? ' data-e-go="' . h(sl_route('AirShipments')) . '"' : ' data-sl-reload') . ' action="ajax/sl/shipment_action_ajax.php" method="post"><input type="hidden" name="op" value="' . $k . '"><input type="hidden" name="id" value="' . $id . '"><p class="mx-note">' . h($d['track'] . ': ' . $x) . '</p><label class="mx-f"><small>Reason</small><input class="mx-in" name="reason" maxlength="250" required placeholder="Why?"></label><button type="submit" class="mx-btn bad">' . $b . '</button><button type="button" class="mx-btn sec" data-sheet-close>Keep it</button></form>');
if (isset($acts['delete'])): ?>
<script>document.addEventListener('sl:done', function (e) { var u = e.target.getAttribute && e.target.getAttribute('data-e-go'); if (u && e.detail && e.detail.success) location.href = u; }, true);</script>
<?php endif; ?>
