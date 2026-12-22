<?php
/**
 * M-Custody: who held one parcel. $d['c'] = sl_wpCustody() (views/sl/data/wh_phone.php): tracking events, warehouse scans
 * and the hand-out log; null when the parcel does not exist or belongs to another branch.
 */
require_once __DIR__ . '/_wh.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Queue';
$c = $d['c'];
if (!$c): ?>
<?= sl_eTop('Custody trail', '', 'scan.php') ?><main class="mx-body"><?= sl_phoneState('route', 'No parcel to show', 'It does not exist, or it belongs to another branch.', [['Scan a parcel', 'scan.php']]) ?></main>
<?php return; endif;
$when = fn($t) => date('Y-m-d') === substr((string) $t, 0, 10) ? 'today ' . sl_date($t, 'H:i') : sl_date($t, date('Y') === substr((string) $t, 0, 4) ? 'D j M, H:i' : 'j M Y, H:i');
$now = $c['chain'][0] ?? null;
$say = [$c['id'] . ' · custody trail'];
foreach (array_reverse($c['chain']) as $e) $say[] = sl_date($e['at'], 'j M Y H:i') . ' ' . $e['who'] . ' (' . $e['kind'] . ')';
?>
<?= sl_eTop('Custody trail', $c['id'], $c['href'] !== '' ? $c['href'] : 'scan.php', [$c['href'] !== '' ? ['icon' => 'box', 'label' => 'Open the parcel', 'href' => $c['href']] : null, sl_wpMay('handover_log.php') ? ['icon' => 'key', 'label' => 'Hand-out log', 'href' => sl_route('HandoverLog')] : null]) ?>
<?= sl_wmCss() ?>
<main class="mx-body">
<?php if (!$now): ?><?= sl_phoneState('route', 'Nothing recorded yet', 'Nobody has scanned or updated this parcel.') ?>
<?php else: ?>
<section class="mx-card v2-next"><div class="v2-nh"><span class="mx-li"><i class="ic i-<?= h($now['icon']) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($c['over'] ? 'With ' . $now['who'] : ($now['kind'] === 'warehouse' && strpos($now['who'], 'Bay') !== 0 ? 'At ' . $now['who'] : $now['who'])) ?></b><small><?= h($c['id'] . ' · since ' . $when($now['at']) . ($c['bay'] !== '' && !$c['over'] ? ' · bay ' . $c['bay'] : '')) ?></small></span><span class="sl-pill <?= h($c['pc']) ?>"><?= h(sl_eSt($c['st'])) ?></span></div></section>
<?= sl_mxSec('Who held it') ?>
<section class="mx-card"><ol class="mx-tl"><?php foreach ($c['chain'] as $i => $e): ?><li class="<?= $i === 0 && !$c['over'] ? 'cur' : 'done' ?>"><span class="mx-td"><i class="ic ic-sm i-<?= h($e['icon']) ?>" aria-hidden="true"></i></span><div><b><?= h($e['who'] . ' · ' . $e['kind']) ?></b><small><?= h(implode(' · ', array_filter([ucfirst($when($e['at'])), $e['by'] !== '' ? ($e['src'] === 'x' ? 'from ' : 'recorded by ') . $e['by'] : '', $e['note'], $e['n'] > 1 ? $e['n'] . ' updates' : '']))) ?></small></div></li><?php endforeach; ?></ol></section>
<?php if ($c['ho']): $h = $c['ho']; ?>
<div class="mx-ban <?= $h->code_method === 'code' ? 'info' : 'warn' ?>"><i class="ic ic-sm i-shield" aria-hidden="true"></i><span>Handed over <?= h($when($h->created_at)) ?><?= trim((string) $h->who) !== '' ? ' by ' . h($h->who) : '' ?>, <?= $h->code_method === 'code' ? 'pickup code checked' : 'without the customer’s code' . ($h->skip_reason ? ': ' . h($h->skip_reason) : '') ?>.<?= $c['over'] ? ' A second hand-over is refused.' : '' ?></span></div>
<?php endif; ?>
<?php endif; ?>
<section class="mx-card mx-kv"><?= sl_eKv('box', 'Weight', h($c['w'])) ?><?= sl_eKv('warehouse', 'Bay', h($c['bay'] !== '' ? $c['bay'] : 'None')) ?></section>
<?php if ($now): ?><div class="mx-btns"><button type="button" class="mx-btn sec" data-mx-share="" data-title="<?= h('Custody trail ' . $c['id']) ?>" data-text="<?= h(implode("\n", $say)) ?>"><i class="ic ic-sm i-send" aria-hidden="true"></i>Share this record</button></div>
<p class="mx-note">Built from tracking updates, warehouse scans and the hand-out log. Times are when each step was recorded.</p><?php endif; ?>
</main>
