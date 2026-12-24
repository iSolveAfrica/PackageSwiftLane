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
include __DIR__ . '/_ship_detail.php';
?>
<?= sl_eTop($d['track'], '', sl_route('AirShipments'), $rows, '', false, ['copy' => $d['track']]) ?>
<main class="mx-body">
<section class="mx-hero <?= sl_eHero($d['stCls']) ?>"><div class="mx-hk"><?= h($d['mode'] . ' · ' . explode(',', $d['from'])[0] . ' → ' . explode(',', $d['to'])[0]) ?><?php if (cdp_financeEnabled()): ?><span class="mx-tag<?= $d['payCls'] === 'paid' ? ' ok' : '' ?>"><?= h($d['pay']) ?></span><?php endif; ?></div><b class="mx-hv"><?= h(sl_eSt($d['status'])) ?></b><small><?= h(implode(' · ', $meta)) ?></small><div class="mx-prog" role="img" aria-label="Step <?= (int) $d['step'] ?> of <?= $steps ?>: <?= h($d['steps'][$d['step'] - 1] ?? '') ?>"><i style="width:<?= max(4, $pct) ?>%"></i></div></section>
<?php if ($d['dangerous']): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>Dangerous goods: handle and declare accordingly.</span></div><?php if (($d['dgTags'] ?? '') !== ''): ?><div class="sl-dgbs"><?= cdp_dgBadges($d['dgTags']) ?></div><?php endif; ?><?php endif; ?>
<?= sl_postalRow($d['postal'], $d['canEdit'] ? 'courier_edit.php?id=' . $d['id'] : '') ?>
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
<?php if (cdp_financeEnabled()): ?><?= sl_eKv('dollar', 'Charges', h($d['total'] . ' · ' . strtolower($d['pay']))) ?>
<?php if ($d['payMethod'] !== '—'): ?><?= sl_eKv('card', 'Payment', h(str_replace('_', ' ', $d['payMethod']) . ($d['paidOn'] !== '—' ? ' · ' . $d['paidOn'] : ''))) ?><?php endif; ?><?php endif; ?>
<?php if ($d['driver']): ?><?= sl_eKv('wheel', 'Rider', $d['driver']['phone'] ? '<a href="tel:' . h($d['driver']['phone']) . '">' . h($d['driver']['name']) . '</a>' : h($d['driver']['name'])) ?><?php endif; ?>
<?php if ($d['notes'] !== ''): ?><?= sl_eKv('file', 'Notes', h($d['notes'])) ?><?php endif; ?>
</section>
<?= sl_mxSec('Tracking') ?>
<section class="mx-card">
<?php if ($d['events']): ?><?= sl_eTimeline($d['events'], !$done && $d['step'] < $steps - 1 ? [$d['steps'][$d['step']], $d['eta'] !== 'Not set' ? 'Next · due ' . $d['eta'] : 'Next step', sl_eEvIcon($d['steps'][$d['step']])] : [], $done, $d['mode'] === 'Sea') ?><?php else: ?><?= sl_mxEmpty('route', 'No tracking events yet') ?><?php endif; ?>
</section>
<?php if ($d['files']): ?>
<?= sl_mxSec('Photos and files') ?>
<section class="mx-ph"><?php foreach (array_slice($d['files'], 0, 6) as $f): ?><a href="<?= h(preg_match('#^(?:https?:|/)#i', (string) $f['url']) ? $f['url'] : cdp_asset($f['url'])) ?>" target="_blank" rel="noopener"><span><?php if ($f['img']): ?><img src="<?= h(preg_match('#^(?:https?:|/)#i', (string) $f['url']) ? $f['url'] : cdp_asset($f['url'])) ?>" alt="" loading="lazy"><?php else: ?><i class="ic i-file" aria-hidden="true"></i><?php endif; ?></span><small><?= h($f['name']) ?></small></a><?php endforeach; ?></section>
<?php endif; ?>
</main>
<?php if ($next): // one next step; every other action is behind the three dots ?><div class="mx-foot"><div class="nx-foot"><?php if (!empty($next['href'])): ?><a class="mx-btn" href="<?= h($next['href']) ?>" <?= $next['attrs'] ?>><?php else: ?><button type="button" class="mx-btn" <?= $next['attrs'] ?>><?php endif; ?><i class="ic ic-sm i-<?= h($next['icon']) ?>" aria-hidden="true"></i><?= h($next['label']) ?><?= !empty($next['href']) ? '</a>' : '</button>' ?></div></div><?php endif; ?>
<?php include __DIR__ . '/_ship_sheets.php'; ?>
