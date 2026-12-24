<?php
/** M-PkgDetail: one sea package on a staff phone. $d = views/sl/data/packages.php sl_packageDetailData(). Forms post to ajax/sl/package_ajax.php. */
require_once __DIR__ . '/_e.php';
require_once CDP_ROOT . '/helpers/delivery_service.php';
$slPhone['tab'] = 'Menu'; $slPhone['nav'] = 'staff';
include __DIR__ . '/_pkg_detail.php';
if ($canVerify) array_unshift($rows, ['icon' => 'check', 'label' => 'Confirm payment', 'attrs' => 'data-sheet="paid"']);
elseif ($canPay) array_unshift($rows, ['icon' => 'card', 'label' => 'Record payment', 'href' => sl_route('Payments', ['q' => $d['trk']])]);
if ($canHand && !$can['deliver']) array_unshift($rows, ['icon' => 'key', 'label' => 'Hand out', 'href' => $hand]);
?>
<?= sl_eTop($d['trk'], '', sl_route('SeaPackages'), $rows, '', !$rows, ['copy' => $d['trk']]) ?>
<main class="mx-body">
<section class="mx-hero <?= $d['done'] ? 'h-ok' : sl_eHero($d['stCls']) ?>"><div class="mx-hk">Sea · New York → Tema<?php if (cdp_financeEnabled()): ?><span class="mx-tag<?= $d['payCls'] === 'paid' ? ' ok' : '' ?>"><?= h($d['pay']) ?></span><?php endif; ?></div><b class="mx-hv"><?= h($d['done'] ? $d['handLabel'] : sl_eSt($d['st'])) ?></b><small><?= h(implode(' · ', $meta)) ?></small><div class="mx-prog" role="img" aria-label="Step <?= (int) $d['stage'] ?> of 5: <?= h($d['steps'][$d['stage'] - 1] ?? '') ?>"><i style="width:<?= max(4, $pct) ?>%"></i></div></section>
<?= sl_mxSec('Details') ?>
<section class="mx-card mx-kv">
<?= sl_eKv('user', 'Customer', '<a href="' . h(sl_route('CustomerProfile', ['id' => $d['owner']['id']])) . '">' . h($d['owner']['name'] . ($d['owner']['locker'] !== '' ? ' · ' . $d['owner']['locker'] : '')) . '</a>') ?>
<?php if ($d['owner']['phone'] !== ''): ?><?= sl_eKv('phone', 'Phone', '<a href="tel:' . h($d['owner']['phone']) . '">' . h($d['owner']['phone']) . '</a>') ?><?php endif; ?>
<?= sl_eKv('box', 'Boxes', h(($d['boxN'] ? $d['boxN'] . ' · ' : '') . $d['weight'])) ?>
<?php foreach (array_slice($d['boxes'], 0, 8) as $b): ?><?= sl_eKv('tag', $b['what'] ?: 'Box ' . $b['n'], h(($b['qty'] > 1 ? $b['qty'] . '× · ' : '') . $b['dims'] . ' · ' . $b['w'])) ?><?php endforeach; ?>
<?= sl_eKv('ship', 'Container', $d['con'] ? '<a href="' . h(sl_route('ConsolidationDetail', ['id' => $d['con']['id'], 'type' => 'sea'])) . '">' . h($d['con']['code'] . ' · ' . sl_eSt($d['con']['st'])) . '</a>' : 'Not in a container yet') ?>
<?php if ($d['supplier'] !== '—'): ?><?= sl_eKv('tag', 'Store', h($d['supplier'])) ?><?php endif; ?>
<?php if ($d['postal'] !== '—'): ?><?= sl_eKv('track', 'Postal tracking', '<span class="mono">' . h($d['postal']) . '</span>') ?><?php endif; ?>
<?php if ($d['courier'] !== '—'): ?><?= sl_eKv('truck', 'Courier', h($d['courier'])) ?><?php endif; ?>
<?= sl_eKv('clock', 'Registered', h($d['registered'])) ?>
<?php if (cdp_financeEnabled()): ?><?= sl_eKv('dollar', 'Charges', h($d['total'] . ' · ' . strtolower($d['pay']))) ?>
<?php if ($d['method'] !== '—'): ?><?= sl_eKv('card', 'Payment', h($d['method'] . ($d['paidOn'] !== '—' ? ' · ' . $d['paidOn'] : ''))) ?><?php endif; ?><?php endif; ?>
<?php if ($d['deliverTo'] !== '—' && $d['deliverTo'] !== ''): ?><?= sl_eKv('pin', 'Deliver to', h($d['deliverTo'])) ?><?php endif; ?>
</section>
<?php if ($d['files']): ?>
<section class="mx-ph"><?php foreach (array_slice($d['files'], 0, 6) as $f): $img = preg_match('/\.(jpe?g|png|gif|webp)$/i', (string) $f['url']); ?><a href="<?= h(preg_match('#^(?:https?:|/)#i', (string) $f['url']) ? $f['url'] : cdp_asset($f['url'])) ?>" target="_blank" rel="noopener"><span><?php if ($img): ?><img src="<?= h(preg_match('#^(?:https?:|/)#i', (string) $f['url']) ? $f['url'] : cdp_asset($f['url'])) ?>" alt="" loading="lazy"><?php else: ?><i class="ic i-file" aria-hidden="true"></i><?php endif; ?></span><small><?= h($f['name']) ?></small></a><?php endforeach; ?></section>
<?php endif; ?>
<section class="mx-card"><?php if ($d['events']): ?><?= sl_eTimeline($d['events'], !$d['done'] && $d['stage'] < 5 ? [$d['steps'][$d['stage']], $d['eta'] !== 'Not set' ? 'Next · due ' . $d['eta'] : 'Next step', $d['stage'] < 3 ? 'ship' : 'warehouse'] : [], (bool) $d['done'], true) ?><?php else: ?><?= sl_mxEmpty('route', 'No tracking events yet') ?><?php endif; ?></section>
</main>
<?php if ($next): // one next step; every other action is behind the three dots ?><div class="mx-foot"><div class="nx-foot"><?php if (!empty($next['href'])): ?><a class="mx-btn" href="<?= h($next['href']) ?>" <?= $next['attrs'] ?>><?php else: ?><button type="button" class="mx-btn" <?= $next['attrs'] ?>><?php endif; ?><i class="ic ic-sm i-<?= h($next['icon']) ?>" aria-hidden="true"></i><?= h($next['label']) ?><?= !empty($next['href']) ? '</a>' : '</button>' ?></div></div><?php endif; ?>
<?php include __DIR__ . '/_pkg_sheets.php';
